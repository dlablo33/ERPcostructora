<?php

namespace App\Services\Contratistas;

use App\Services\Notificaciones\Notificador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Acceso del contratista a su portal por enlace personal: el token solo se muestra al generarlo; se guarda su
 * sha256, tiene vigencia y se puede revocar. Cada acceso queda registrado (fecha, IP, número de entradas).
 */
class PortalAcceso
{
    public const SESION = 'portal_contratista';

    /** @return array{id:int, url:string, expira:string, enviado:?bool} */
    public static function generar(int $contratistaId, array $d): array
    {
        $con = Cumplimiento::contratista($contratistaId);
        $nombre = mb_substr(trim((string) ($d['nombre'] ?? '')), 0, 150);
        if ($nombre === '') throw new RuntimeException('Indica a quién se le da el acceso');
        $email = trim((string) ($d['email'] ?? '')) ?: null;
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('El correo no es válido');
        $dias = (int) ($d['dias'] ?? 90);
        if ($dias < 1 || $dias > 365) throw new RuntimeException('La vigencia va de 1 a 365 días');

        $token = Str::random(48);
        $id = DB::table('contratista_portal_accesos')->insertGetId([
            'contratista_id' => $con->id, 'nombre' => $nombre, 'email' => $email, 'token_hash' => hash('sha256', $token),
            'expira_at' => now()->addDays($dias), 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $url = route('portal-contratista.entrar', $token);
        $enviado = null;
        if ($email && filter_var($d['enviar'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $info = \App\Models\Config\CompanyInfo::first();
            $empresa = $info?->nombre_comercial ?: ($info?->razon_social ?: config('app.name'));   // quien contrata, no el contratista
            $enviado = self::enviar($email, $nombre, $empresa, $url, $dias);
        }
        return ['id' => $id, 'url' => $url, 'expira' => now()->addDays($dias)->toDateString(), 'enviado' => $enviado];
    }

    private static function enviar(string $email, string $nombre, string $empresa, string $url, int $dias): bool
    {
        try {
            [$mailer, $from, $fromName] = Notificador::mailer();
            $cuerpo = "Hola {$nombre}:\n\nTe compartimos el acceso al portal de contratistas de {$empresa}. Desde ahí puedes capturar tus estimaciones, "
                . "cargar tus facturas (XML) y tus documentos de cumplimiento (REPSE, opiniones, cuotas), atender las órdenes de trabajo y escribir en la bitácora del contrato.\n\n"
                . "{$url}\n\nEl enlace es personal y vence en {$dias} días. No lo compartas.\n";
            $mailer->raw($cuerpo, function ($m) use ($email, $from, $fromName) {
                $m->to($email)->subject('Acceso al portal de contratistas');
                if ($from) $m->from($from, $fromName);
            });
            return true;
        } catch (\Throwable $e) {
            Log::warning('Portal contratista: no se envió el enlace: ' . $e->getMessage());
            return false;
        }
    }

    public static function revocar(int $accesoId): void
    {
        $a = DB::table('contratista_portal_accesos')->where('id', $accesoId)->first();
        if (!$a) throw new RuntimeException('Acceso no encontrado');
        if ($a->revocado_at) throw new RuntimeException('El acceso ya estaba revocado');
        DB::table('contratista_portal_accesos')->where('id', $accesoId)->update(['revocado_at' => now(), 'updated_at' => now()]);
    }

    public static function lista(int $contratistaId): array
    {
        $usuarios = DB::table('users')->pluck('name', 'id');
        return DB::table('contratista_portal_accesos')->where('contratista_id', $contratistaId)->orderByDesc('id')
            ->get(['id', 'nombre', 'email', 'expira_at', 'revocado_at', 'ultimo_acceso_at', 'ultimo_ip', 'accesos', 'created_by', 'created_at'])
            ->map(fn ($a) => (array) $a + ['genero' => $usuarios[$a->created_by] ?? null,
                'vigente' => !$a->revocado_at && $a->expira_at > now()->toDateTimeString()])->all();
    }

    /** Valida el token del enlace y registra la entrada. */
    public static function entrar(string $token, ?string $ip): ?object
    {
        if (strlen($token) < 40 || strlen($token) > 64) return null;
        $a = DB::table('contratista_portal_accesos')->where('token_hash', hash('sha256', $token))->first();
        if (!$a || $a->revocado_at || $a->expira_at <= now()->toDateTimeString()) return null;
        if (!DB::table('contratistas')->where('id', $a->contratista_id)->whereNull('deleted_at')->exists()) return null;
        DB::table('contratista_portal_accesos')->where('id', $a->id)->update([
            'ultimo_acceso_at' => now(), 'ultimo_ip' => $ip, 'accesos' => DB::raw('accesos + 1'), 'updated_at' => now(),
        ]);
        return $a;
    }

    /** Acceso vigente de la sesión actual (se revalida en cada petición para que revocar surta efecto de inmediato). */
    public static function actual(): ?object
    {
        $s = session(self::SESION);
        if (!is_array($s) || empty($s['acceso_id'])) return null;
        $a = DB::table('contratista_portal_accesos')->where('id', (int) $s['acceso_id'])->first();
        if (!$a || $a->revocado_at || $a->expira_at <= now()->toDateTimeString() || (int) $a->contratista_id !== (int) ($s['contratista_id'] ?? 0)) return null;
        return $a;
    }

    /**
     * Avisa por correo al contratista que tiene una orden de trabajo por responder. Va a los correos de sus
     * accesos vigentes; el enlace no se puede reenviar (solo guardamos su hash), así que entra con el que ya tiene.
     * @return int correos enviados
     */
    public static function avisarOrden(int $otId, bool $reemitida = false): int
    {
        $ot = DB::table('ordenes_trabajo_contratista as o')->join('subcontratos as s', 's.id', '=', 'o.subcontrato_id')
            ->leftJoin('proyectos as p', 'p.id', '=', 's.proyecto_id')->where('o.id', $otId)
            ->first(['o.*', 's.folio as contrato', 'p.nombre as proyecto']);
        if (!$ot) return 0;
        $correos = DB::table('contratista_portal_accesos')->where('contratista_id', $ot->contratista_id)->whereNull('revocado_at')
            ->where('expira_at', '>', now())->whereNotNull('email')->get(['nombre', 'email'])->unique('email');
        if ($correos->isEmpty()) return 0;
        $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : 'sin fecha';
        $enviados = 0;
        try {
            [$mailer, $from, $fromName] = Notificador::mailer();
            foreach ($correos as $c) {
                $cuerpo = "Hola {$c->nombre}:\n\n" . ($reemitida ? 'Se corrigió y se te volvió a enviar' : 'Tienes una nueva') . " orden de trabajo por responder:\n\n"
                    . "  {$ot->folio} · {$ot->titulo}\n  Proyecto: {$ot->proyecto} · contrato {$ot->contrato}\n"
                    . ($ot->ubicacion ? "  Ubicación: {$ot->ubicacion}\n" : '') . "  Prioridad: {$ot->prioridad} · Inicio: {$f($ot->fecha_inicio)} · Compromiso: {$f($ot->fecha_fin)}\n\n"
                    . "Entra a tu portal de contratistas con tu enlace personal para aceptarla o rechazarla.\n";
                $mailer->raw($cuerpo, function ($m) use ($c, $from, $fromName, $ot) {
                    $m->to($c->email)->subject("Orden de trabajo {$ot->folio}: {$ot->titulo}");
                    if ($from) $m->from($from, $fromName);
                });
                $enviados++;
            }
        } catch (\Throwable $e) {
            Log::warning('Portal contratista: no se avisó la orden ' . $ot->folio . ': ' . $e->getMessage());
        }
        return $enviados;
    }

    /** Aviso al ERP de lo que hizo el contratista en su portal. */
    public static function avisar(int $contratistaId, string $accion, string $detalle, string $url): void
    {
        $nombre = (string) DB::table('contratistas')->where('id', $contratistaId)->value('nombre_comercial');
        Notificador::disparar('contratista.portal', [
            'vars' => ['contratista' => $nombre, 'accion' => $accion, 'detalle' => $detalle], 'url' => $url,
        ]);
    }
}

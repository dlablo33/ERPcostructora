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
            $enviado = self::enviar($email, $nombre, $con->nombre_comercial, $url, $dias);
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

    /** Aviso al ERP de lo que hizo el contratista en su portal. */
    public static function avisar(int $contratistaId, string $accion, string $detalle, string $url): void
    {
        $nombre = (string) DB::table('contratistas')->where('id', $contratistaId)->value('nombre_comercial');
        Notificador::disparar('contratista.portal', [
            'vars' => ['contratista' => $nombre, 'accion' => $accion, 'detalle' => $detalle], 'url' => $url,
        ]);
    }
}

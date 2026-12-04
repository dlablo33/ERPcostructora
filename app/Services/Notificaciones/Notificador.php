<?php

namespace App\Services\Notificaciones;

use App\Events\PushNotificationEvent;
use App\Jobs\EnviarCorreoNotificacion;
use App\Jobs\EnviarPushNotificacion;
use App\Models\Config\EmailConfig;
use App\Models\Config\NotificationTemplate;
use App\Models\Notification;
use App\Models\NotificacionPreferencia;
use App\Models\NotificacionRegla;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notificaciones\Catalogo;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Punto único para notificar. Uso:
 *
 *   Notificador::disparar('factura.vencida', [
 *       'vars' => ['folio' => 'A-12', ...],      // variables de la plantilla
 *       'url' => '/cuentas-por-cobrar',          // a dónde lleva el aviso
 *       'involucrados' => [$userId, ...],        // responsable / asignado / creador
 *       'clave' => 'factura.vencida:12:s3',      // evita repetir el mismo aviso al mismo usuario
 *   ]);
 *
 * La regla del evento decide los roles destinatarios y los canales (campana siempre; push y
 * correo opcionales); las preferencias de cada usuario pueden silenciar o apagar canales.
 * Nunca lanza excepciones: un fallo al notificar no debe romper la operación que lo originó.
 */
class Notificador
{
    public static function disparar(string $evento, array $ctx = []): int
    {
        try {
            return (new self())->procesar($evento, $ctx);
        } catch (\Throwable $e) {
            Log::error("Notificador [$evento]: " . $e->getMessage());
            return 0;
        }
    }

    public static function dinero($v): string
    {
        return '$' . number_format((float) $v, 2);
    }

    public static function fecha($v): string
    {
        return $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '—';
    }

    /** Usuarios que recibirían el evento según su regla (sin aplicar preferencias). */
    public static function destinatarios(NotificacionRegla $regla, array $involucrados = []): \Illuminate\Support\Collection
    {
        $ids = collect($regla->usuarios ?? [])
            ->merge($regla->incluir_involucrados ? $involucrados : [])
            ->filter()->map(fn ($i) => (int) $i)->unique();
        $roles = collect($regla->roles ?? [])->filter()->values();

        if ($ids->isEmpty() && $roles->isEmpty()) return collect();

        return User::query()
            ->whereNull('deleted_at')
            ->where('estatus', 'Activo')
            ->where(fn ($q) => $q->whereIn('id', $ids->all() ?: [0])->orWhereIn('rol', $roles->all() ?: ['__ninguno__']))
            ->get(['id', 'name', 'email', 'rol']);
    }

    /** Correo saliente: el SMTP de Configuración › Correo si está activo; si no, el de .env. */
    public static function mailer(): array
    {
        $cfg = EmailConfig::query()->where('is_active', true)->first();
        if ($cfg && $cfg->host) {
            return [Mail::build([
                'transport' => 'smtp',
                'scheme' => $cfg->encryption === 'ssl' ? 'smtps' : 'smtp',
                'host' => $cfg->host, 'port' => $cfg->port,
                'username' => $cfg->username, 'password' => $cfg->password, 'timeout' => 15,
            ]), $cfg->from_address, $cfg->from_name ?: config('app.name')];
        }
        return [Mail::mailer(), config('mail.from.address'), config('mail.from.name')];
    }

    private function procesar(string $evento, array $ctx): int
    {
        $def = Catalogo::evento($evento);
        if (!$def) {
            Log::warning("Notificador: evento desconocido $evento");
            return 0;
        }
        $regla = NotificacionRegla::paraEvento($evento);
        if (!$regla || !$regla->activo) return 0;

        // 'solo_para' fija los destinatarios exactos (p. ej. la prueba de la campana), ignorando roles
        $usuarios = isset($ctx['solo_para'])
            ? User::whereIn('id', (array) $ctx['solo_para'])->get(['id', 'name', 'email', 'rol'])
            : self::destinatarios($regla, $ctx['involucrados'] ?? []);
        $actor = array_key_exists('actor', $ctx) ? $ctx['actor'] : auth()->id();
        if ($actor && ($ctx['excluir_actor'] ?? true)) $usuarios = $usuarios->where('id', '!=', (int) $actor);
        if ($usuarios->isEmpty()) return 0;

        [$titulo, $cuerpo] = $this->textos($evento, $def, $ctx['vars'] ?? []);
        $url = $ctx['url'] ?? null;
        $clave = $ctx['clave'] ?? null;

        $prefs = NotificacionPreferencia::whereIn('user_id', $usuarios->pluck('id'))
            ->whereIn('evento', ['*', $evento])->get()->groupBy('user_id');
        $conPush = PushSubscription::whereIn('user_id', $usuarios->pluck('id'))->distinct()->pluck('user_id')->flip();

        $enviados = 0;
        foreach ($usuarios as $u) {
            $p = $prefs->get($u->id, collect());
            $general = $p->firstWhere('evento', '*');
            $propia = $p->firstWhere('evento', $evento);
            if (($propia && $propia->silenciar) || ($general && $general->silenciar)) continue;
            if ($clave && Notification::where('user_id', $u->id)->where('clave', $clave)->exists()) continue;

            $quierePush = $regla->canal_push && ($propia->push ?? $general->push ?? true);
            $quiereEmail = $regla->canal_email && ($propia->email ?? $general->email ?? true) && $u->email;
            $resumen = $quiereEmail && $general && $general->resumen_diario;

            $n = Notification::create([
                'user_id' => $u->id,
                'type' => $ctx['nivel'] ?? $def['nivel'] ?? 'info',
                'title' => mb_substr($titulo, 0, 250),
                'body' => $cuerpo,
                'data' => ['url' => $url, 'evento' => $evento, 'modulo' => $def['modulo'], 'vars' => $ctx['vars'] ?? []],
                'evento' => $evento,
                'modulo' => $def['modulo'],
                'url' => $url,
                'clave' => $clave,
                'prioridad' => $regla->prioridad,
                'sent_at' => now(),
                'para_resumen' => $resumen,
            ]);
            $enviados++;

            try {
                broadcast(new PushNotificationEvent($u->id, [
                    'id' => $n->id, 'title' => $n->title, 'message' => $n->body, 'type' => $n->type,
                    'timestamp' => $n->created_at->toISOString(), 'url' => $url, 'modulo' => $n->modulo, 'modulo_nombre' => Catalogo::MODULOS[$n->modulo] ?? null,
                    'data' => $n->data, 'read' => false,
                ]));
            } catch (\Throwable $e) {
                Log::warning('Notificador broadcast: ' . $e->getMessage());
            }
            if ($quierePush && isset($conPush[$u->id])) EnviarPushNotificacion::dispatch($n->id);
            if ($quiereEmail && !$resumen) EnviarCorreoNotificacion::dispatch($n->id);
        }

        return $enviados;
    }

    /** Título y cuerpo: plantilla editable (notif.<evento>) o los textos del catálogo. */
    private function textos(string $evento, array $def, array $vars): array
    {
        $tpl = NotificationTemplate::where('code', 'notif.' . $evento)->where('is_active', true)->first();
        $titulo = ($tpl->subject ?? null) ?: $def['titulo'];
        // La pestaña Configuración › Plantillas guarda en html_body; la campana y el push usan texto plano
        $cuerpo = trim(strip_tags(html_entity_decode(($tpl->html_body ?? null) ?: ($tpl->body ?? null) ?: $def['cuerpo'])));
        $reemplazar = fn ($t) => trim(preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $vars)
            ? (string) ($vars[$m[1]] ?? '') : $m[0], (string) $t));

        return [$reemplazar($titulo), $reemplazar($cuerpo)];
    }
}

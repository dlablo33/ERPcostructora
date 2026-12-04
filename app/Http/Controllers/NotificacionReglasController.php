<?php

namespace App\Http\Controllers;

use App\Models\Config\EmailConfig;
use App\Models\Config\NotificationTemplate;
use App\Models\NotificacionRegla;
use App\Models\User;
use App\Notificaciones\Catalogo;
use App\Services\Notificaciones\Notificador;
use App\Services\Notificaciones\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Configuración › Notificaciones: quién recibe cada evento, por qué canal y con qué texto. */
class NotificacionReglasController extends Controller
{
    public function index()
    {
        $plantillas = NotificationTemplate::where('code', 'like', 'notif.%')->get()->keyBy('code');
        $eventos = collect(Catalogo::eventos())->map(function ($def, $clave) use ($plantillas) {
            $r = NotificacionRegla::paraEvento($clave);
            $tpl = $plantillas['notif.' . $clave] ?? null;
            return [
                'clave' => $clave, 'nombre' => $def['nombre'], 'modulo' => $def['modulo'], 'tipo' => $def['tipo'],
                'descripcion' => $def['descripcion'], 'variables' => $def['variables'],
                'titulo_def' => $def['titulo'], 'cuerpo_def' => $def['cuerpo'],
                'titulo' => ($tpl->subject ?? null) ?: $def['titulo'],
                'cuerpo' => trim(strip_tags(html_entity_decode(($tpl->html_body ?? null) ?: ($tpl->body ?? null) ?: $def['cuerpo']))),
                'roles' => array_values($r->roles ?? []), 'usuarios' => array_map('intval', $r->usuarios ?? []),
                'incluir_involucrados' => $r->incluir_involucrados, 'canal_push' => $r->canal_push,
                'canal_email' => $r->canal_email, 'prioridad' => $r->prioridad, 'activo' => $r->activo,
                'enviadas_30d' => 0,
            ];
        });

        $conteos = DB::table('notifications')->where('created_at', '>=', now()->subDays(30))->whereNotNull('evento')
            ->selectRaw('evento, count(*) c')->groupBy('evento')->pluck('c', 'evento');
        $eventos = $eventos->map(fn ($e) => ['enviadas_30d' => (int) ($conteos[$e['clave']] ?? 0)] + $e);

        $usuarios = User::whereNull('deleted_at')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name', 'rol']);

        return view('config.notificaciones', [
            'eventos' => $eventos->values(),
            'modulos' => Catalogo::MODULOS,
            'roles' => $usuarios->pluck('rol')->filter()->unique()->sort()->values(),
            'usuarios' => $usuarios,
            'estado' => [
                'push' => app(WebPushService::class)->configurado(),
                'correo' => EmailConfig::where('is_active', true)->whereNotNull('host')->exists()
                    ? 'SMTP de Configuración › Correo' : (config('mail.default') . ' (' . config('mail.mailers.' . config('mail.default') . '.host', 'sin host') . ')'),
                'cola_pendientes' => DB::table('jobs')->count(),
                'cola_fallidos' => DB::table('failed_jobs')->count(),
                'suscripciones' => DB::table('push_subscriptions')->count(),
            ],
        ]);
    }

    public function update(Request $request, string $evento)
    {
        $def = Catalogo::evento($evento);
        abort_unless($def, 404);
        $data = $request->validate([
            'roles' => 'nullable|array', 'roles.*' => 'string|max:60',
            'usuarios' => 'nullable|array', 'usuarios.*' => 'integer',
            'incluir_involucrados' => 'boolean', 'canal_push' => 'boolean', 'canal_email' => 'boolean',
            'prioridad' => 'in:baja,normal,alta', 'activo' => 'boolean',
            'titulo' => 'nullable|string|max:250', 'cuerpo' => 'nullable|string|max:2000',
        ]);

        $regla = NotificacionRegla::paraEvento($evento);
        $regla->update([
            'roles' => array_values(array_unique($data['roles'] ?? [])),
            'usuarios' => array_values(array_unique(array_map('intval', $data['usuarios'] ?? []))),
            'incluir_involucrados' => $data['incluir_involucrados'] ?? true,
            'canal_sistema' => true,
            'canal_push' => $data['canal_push'] ?? false,
            'canal_email' => $data['canal_email'] ?? false,
            'prioridad' => $data['prioridad'] ?? 'normal',
            'activo' => $data['activo'] ?? true,
            'updated_by' => Auth::id(),
        ]);

        $titulo = trim($data['titulo'] ?? '') ?: $def['titulo'];
        $cuerpo = trim($data['cuerpo'] ?? '') ?: $def['cuerpo'];
        NotificationTemplate::updateOrCreate(['code' => 'notif.' . $evento], [
            'name' => 'Aviso: ' . $def['nombre'], 'type' => 'notification',
            'category' => Catalogo::MODULOS[$def['modulo']] ?? 'Sistema',
            'subject' => $titulo, 'body' => $cuerpo, 'html_body' => null,
            'available_variables' => array_map(fn ($v) => '{' . $v . '}', $def['variables']),
            'is_active' => true, 'is_default' => $titulo === $def['titulo'] && $cuerpo === $def['cuerpo'],
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Guardado',
            'destinatarios' => Notificador::destinatarios($regla->fresh())->count(),
        ]);
    }

    /** Envía el evento (con datos de ejemplo) solo al administrador que lo prueba. */
    public function probar(string $evento)
    {
        $def = Catalogo::evento($evento);
        abort_unless($def, 404);
        $vars = collect($def['variables'])->mapWithKeys(fn ($v) => [$v => '[' . $v . ']'])->all();
        $n = Notificador::disparar($evento, [
            'vars' => $vars, 'url' => '/config/notificaciones', 'solo_para' => [Auth::id()], 'actor' => null,
            'clave' => null,
        ]);
        return response()->json([
            'success' => $n > 0,
            'message' => $n > 0 ? 'Te enviamos un ejemplo; revisa tu campana' : 'No se envió: el evento está inactivo o lo tienes silenciado',
        ], $n > 0 ? 200 : 422);
    }
}

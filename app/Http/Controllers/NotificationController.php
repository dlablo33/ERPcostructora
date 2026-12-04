<?php
// app/Http/Controllers/NotificationController.php
namespace App\Http\Controllers;

use App\Models\NotificacionPreferencia;
use App\Models\NotificacionRegla;
use App\Models\Notification;
use App\Models\PushSubscription;
use App\Notificaciones\Catalogo;
use App\Services\Notificaciones\Notificador;
use App\Services\Notificaciones\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Notificaciones del usuario: API de la campana, página "Ver todas" (historial) y preferencias.
 * Todo opera solo sobre las notificaciones del usuario en sesión.
 */
class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function formato(Notification $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'message' => $n->body,
            'type' => $n->type,
            'read' => !is_null($n->read_at),
            'timestamp' => $n->created_at->toISOString(),
            'created_at' => $n->created_at->toISOString(),
            'data' => $n->data,
            'url' => $n->url ?: ($n->data['url'] ?? null),
            'modulo' => $n->modulo,
            'modulo_nombre' => Catalogo::MODULOS[$n->modulo] ?? null,
            'evento' => $n->evento,
            'prioridad' => $n->prioridad,
        ];
    }

    /** Campana: no leídas (hasta 50) y el total real de no leídas. */
    public function unread()
    {
        try {
            $q = Notification::where('user_id', Auth::id())->whereNull('read_at');
            $total = (clone $q)->count();
            $lista = $q->orderByDesc('created_at')->limit(50)->get()->map(fn ($n) => $this->formato($n));

            return response()->json(['success' => true, 'notifications' => $lista, 'unread' => $total]);
        } catch (\Throwable $e) {
            Log::error('Error en unread notifications: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al cargar notificaciones', 'notifications' => [], 'unread' => 0], 500);
        }
    }

    /** Historial paginado con filtros: estado (todas|no_leidas|leidas), modulo, q, page, per_page. */
    public function index(Request $request)
    {
        try {
            $userId = Auth::id();
            $q = Notification::where('user_id', $userId);
            if ($request->estado === 'no_leidas') $q->whereNull('read_at');
            if ($request->estado === 'leidas') $q->whereNotNull('read_at');
            if ($request->filled('modulo')) {
                $request->modulo === 'sistema'
                    ? $q->where(fn ($w) => $w->where('modulo', 'sistema')->orWhereNull('modulo'))
                    : $q->where('modulo', $request->modulo);
            }
            if ($request->filled('q')) {
                $t = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->q) . '%';
                $q->where(fn ($w) => $w->where('title', 'ILIKE', $t)->orWhere('body', 'ILIKE', $t));
            }
            $porPagina = min(100, max(5, (int) $request->get('per_page', $request->get('limit', 25))));
            $pag = $q->orderByDesc('created_at')->paginate($porPagina);

            $porModulo = Notification::where('user_id', $userId)->whereNull('read_at')
                ->selectRaw("coalesce(modulo, 'sistema') as m, count(*) as c")->groupBy('m')->pluck('c', 'm');

            return response()->json([
                'success' => true,
                'notifications' => collect($pag->items())->map(fn ($n) => $this->formato($n)),
                'unread' => Notification::where('user_id', $userId)->whereNull('read_at')->count(),
                'unread_por_modulo' => $porModulo,
                'total' => $pag->total(),
                'page' => $pag->currentPage(),
                'last_page' => $pag->lastPage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en index notifications: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al cargar notificaciones', 'notifications' => [], 'unread' => 0], 500);
        }
    }

    public function markAsRead($id)
    {
        $n = Notification::where('id', $id)->where('user_id', Auth::id())->first();
        if (!$n) return response()->json(['success' => false, 'message' => 'Notificación no encontrada'], 404);
        if (!$n->read_at) $n->update(['read_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Notificación marcada como leída']);
    }

    /** Marca como leídas todas (o solo las de un módulo con ?modulo=). */
    public function markAllRead(Request $request)
    {
        $q = Notification::where('user_id', Auth::id())->whereNull('read_at');
        if ($request->filled('modulo')) $q->where('modulo', $request->modulo);
        $count = $q->update(['read_at' => now()]);
        return response()->json(['success' => true, 'message' => "{$count} notificaciones marcadas como leídas", 'count' => $count]);
    }

    /** Elimina las leídas (o todas con ?todas=1). */
    public function clearAll(Request $request)
    {
        $q = Notification::where('user_id', Auth::id());
        if (!$request->boolean('todas')) $q->whereNotNull('read_at');
        $count = $q->delete();
        return response()->json(['success' => true, 'message' => "{$count} notificaciones eliminadas", 'count' => $count]);
    }

    public function destroy($id)
    {
        $n = Notification::where('id', $id)->where('user_id', Auth::id())->first();
        if (!$n) return response()->json(['success' => false, 'message' => 'Notificación no encontrada'], 404);
        $n->delete();
        return response()->json(['success' => true, 'message' => 'Notificación eliminada']);
    }

    /** Prueba de la campana: solo al usuario en sesión, por todos los canales que tenga activos. */
    public function demo()
    {
        $userId = Auth::id();
        $canales = [];
        if (PushSubscription::where('user_id', $userId)->exists() && app(WebPushService::class)->configurado()) {
            $canales[] = 'notificación del navegador';
        }
        $n = Notificador::disparar('sistema.prueba', [
            'vars' => ['canales' => $canales ? ' y también como ' . implode(', ', $canales) : ''],
            'url' => '/notificaciones',
            'solo_para' => [$userId],
            'actor' => null,
        ]);
        return response()->json([
            'success' => $n > 0,
            'message' => $n > 0 ? 'Notificación de prueba enviada' : 'Tienes silenciadas las notificaciones de prueba',
        ], $n > 0 ? 200 : 422);
    }

    // ------------------------------------------------------------------ Páginas

    public function historial()
    {
        return view('notificaciones.index', ['modulos' => Catalogo::MODULOS]);
    }

    public function preferencias()
    {
        $userId = Auth::id();
        $prefs = NotificacionPreferencia::where('user_id', $userId)->get()->keyBy('evento');
        $reglas = NotificacionRegla::all()->keyBy('evento');
        $user = Auth::user();

        // Solo los eventos que le pueden llegar: por su rol, por estar en la lista, o por ser involucrado
        $eventos = collect(Catalogo::eventos())->map(function ($def, $clave) use ($reglas, $user) {
            $r = $reglas[$clave] ?? null;
            $roles = $r ? ($r->roles ?? []) : ($def['regla']['roles'] ?? []);
            $porRol = in_array($user->rol, $roles, true) || in_array($user->id, array_map('intval', $r->usuarios ?? []), true);
            return $def + [
                'clave' => $clave,
                'por_rol' => $porRol,
                'activo' => $r ? $r->activo : true,
                'canal_push' => $r ? $r->canal_push : ($def['regla']['push'] ?? false),
                'canal_email' => $r ? $r->canal_email : ($def['regla']['email'] ?? false),
            ];
        })->filter(fn ($e) => $e['clave'] !== 'sistema.prueba')->groupBy('modulo');

        return view('notificaciones.preferencias', [
            'eventos' => $eventos,
            'modulos' => Catalogo::MODULOS,
            'prefs' => $prefs,
            'general' => $prefs['*'] ?? null,
            'vapidPublica' => config('services.webpush.public_key'),
            'dispositivos' => PushSubscription::where('user_id', $userId)->count(),
        ]);
    }

    public function guardarPreferencias(Request $request)
    {
        $userId = Auth::id();
        $data = $request->validate([
            'general.email' => 'nullable|boolean',
            'general.push' => 'nullable|boolean',
            'general.resumen_diario' => 'nullable|boolean',
            'eventos' => 'nullable|array',
            'eventos.*.silenciar' => 'nullable|boolean',
            'eventos.*.push' => 'nullable|boolean',
            'eventos.*.email' => 'nullable|boolean',
        ]);

        $g = $data['general'] ?? [];
        NotificacionPreferencia::updateOrCreate(['user_id' => $userId, 'evento' => '*'], [
            'silenciar' => false,
            'email' => (bool) ($g['email'] ?? true),
            'push' => (bool) ($g['push'] ?? true),
            'resumen_diario' => (bool) ($g['resumen_diario'] ?? false),
        ]);

        $validos = array_keys(Catalogo::eventos());
        foreach ($data['eventos'] ?? [] as $evento => $p) {
            if (!in_array($evento, $validos, true)) continue;
            $silenciar = (bool) ($p['silenciar'] ?? false);
            $push = array_key_exists('push', $p) ? (bool) $p['push'] : null;
            $email = array_key_exists('email', $p) ? (bool) $p['email'] : null;
            // Sin cambios respecto a lo general: no se guarda fila
            if (!$silenciar && $push !== false && $email !== false) {
                NotificacionPreferencia::where('user_id', $userId)->where('evento', $evento)->delete();
                continue;
            }
            NotificacionPreferencia::updateOrCreate(['user_id' => $userId, 'evento' => $evento], [
                'silenciar' => $silenciar,
                'push' => $push === false ? false : null,
                'email' => $email === false ? false : null,
                'resumen_diario' => false,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Preferencias guardadas']);
    }
}

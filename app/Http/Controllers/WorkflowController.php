<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkflowLog;
use App\Models\WorkflowTask;
use App\Services\Notificaciones\Notificador;
use App\Services\Tareas\Tareas;
use App\Tareas\TiposTarea;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Bandeja de tareas: las generadas por el sistema (se abren y cierran solas según el estado del
 * registro) y las manuales entre personas. Una tarea puede estar asignada a una persona o a un rol;
 * en ese caso cualquiera del rol la ve y la puede tomar.
 */
class WorkflowController extends Controller
{
    private const PRIORIDADES = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta'];
    private const ESTADOS = ['pending' => 'Pendiente', 'in_progress' => 'En progreso', 'completed' => 'Completada',
        'approved' => 'Aprobada', 'rejected' => 'Rechazada'];
    private const ACCIONES = [
        'creada' => 'Creó la tarea', 'in_progress' => 'La inició', 'completed' => 'La completó', 'approved' => 'La aprobó',
        'rejected' => 'La rechazó', 'reassigned' => 'Reasignó', 'tomada' => 'La tomó', 'reabierta' => 'La reabrió',
        'priority_changed' => 'Cambió la prioridad', 'editada' => 'Editó la tarea', 'comentario' => 'Comentó',
        'auto_cerrada' => 'Sistema',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    // ------------------------------------------------------------------ página

    public function index(Request $request)
    {
        $u = Auth::user();
        $usuarios = User::whereNull('deleted_at')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name', 'rol']);

        return view('tareas.index', [
            'usuarios' => $usuarios->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'rol' => $x->rol])->values(),
            'roles' => $usuarios->pluck('rol')->filter()->unique()->sort()->values(),
            'modulos' => collect(TiposTarea::MODULOS)->except('requisiciones'),
            'veTodo' => Tareas::veTodo($u),
            'esAdmin' => Tareas::esAdmin($u),
            'verId' => (int) $request->get('ver') ?: null,
        ]);
    }

    // ------------------------------------------------------------------ API

    /** Listado con filtros: vista (mias|creadas|todas), estado, prioridad, modulo, q, vencidas, origen, page. */
    public function listado(Request $request)
    {
        $u = Auth::user();
        $vista = $request->get('vista', 'mias');
        if ($vista === 'todas' && !Tareas::veTodo($u)) $vista = 'mias';

        $q = $this->consultaVista($vista, $u);
        $estado = $request->get('estado', $request->get('status', 'abiertas'));
        if ($estado === 'abiertas') $q->whereIn('status', Tareas::ABIERTAS);
        elseif ($estado && $estado !== 'todas' && $estado !== 'all') $q->where('status', $estado);
        if ($request->filled('prioridad') || $request->filled('priority')) $q->where('priority', $request->get('prioridad', $request->priority));
        if ($request->filled('modulo') || $request->filled('module')) {
            $m = $request->get('modulo', $request->module);
            $m === 'compras' ? $q->whereIn('module', ['compras', 'requisiciones', 'cotizaciones']) : $q->where('module', $m);
        }
        if ($request->filled('origen')) $q->where('origen', $request->origen);
        if ($request->boolean('vencidas')) $q->whereIn('status', Tareas::ABIERTAS)->where('due_date', '<', now());
        if ($request->filled('q') || $request->filled('search')) {
            $t = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->get('q', $request->search)) . '%';
            $q->where(fn ($w) => $w->where('title', 'ILIKE', $t)->orWhere('description', 'ILIKE', $t));
        }

        // Abiertas primero; entre ellas, lo vencido / más próximo y lo más prioritario
        $q->orderByRaw("case when status in ('pending','in_progress') then 0 else 1 end")
            ->orderByRaw("case when status in ('pending','in_progress') then due_date end asc nulls last")
            ->orderByRaw("case priority when 'high' then 0 when 'medium' then 1 else 2 end")
            ->orderByDesc('completed_at')->orderByDesc('id');

        $pag = $q->paginate(min(100, max(5, (int) $request->get('per_page', 20))));
        $nombres = $this->nombres(collect($pag->items()));

        return response()->json([
            'success' => true,
            'tasks' => collect($pag->items())->map(fn ($t) => $this->formato($t, $u, $nombres)),
            'total' => $pag->total(),
            'page' => $pag->currentPage(),
            'last_page' => $pag->lastPage(),
            'stats' => $this->estadisticas($u),
        ]);
    }

    public function productividad(Request $request)
    {
        $filters = $request->validate([
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
            'usuario' => 'nullable|integer|min:1',
            'modulo' => 'nullable|string|max:60',
            'origen' => 'nullable|in:manual,auto',
            'indicador' => 'nullable|in:completadas,a_tiempo,tardias,sin_plazo,pendientes,vencidas,sistema,sin_atribucion,reabiertas',
            'page' => 'nullable|integer|min:1',
        ]);
        $viewer = $request->user();
        $person = (int) ($filters['usuario'] ?? $viewer->id);
        abort_if($person !== (int) $viewer->id && !Tareas::veTodo($viewer), 403);
        $owner = User::withTrashed()->findOrFail($person);
        $start = Carbon::parse($filters['desde'], 'America/Mexico_City')->startOfDay();
        $end = Carbon::parse($filters['hasta'], 'America/Mexico_City')->addDay()->startOfDay();
        if ($start->diffInDays($end) > 366) {
            throw \Illuminate\Validation\ValidationException::withMessages(['hasta' => 'El periodo admite hasta 366 días.']);
        }
        $start = $start->utc();
        $end = $end->utc();

        $base = WorkflowTask::query();
        if (!empty($filters['modulo'])) {
            $module = $filters['modulo'];
            $base->whereIn('module', $module === 'compras' ? ['compras', 'requisiciones', 'cotizaciones'] : [$module]);
        }
        if (!empty($filters['origen'])) {
            $base->where('origen', $filters['origen']);
        }

        $closed = (clone $base)->whereIn('status', ['completed', 'approved'])
            ->where('completed_at', '>=', $start)->where('completed_at', '<', $end);
        $completed = (clone $closed)->where('completed_by', $person);
        $open = (clone $base)->where('assigned_to', $person)->whereIn('status', Tareas::ABIERTAS);
        $unattributed = (clone $closed)->where('assigned_to', $person)->whereNull('completed_by');
        $systemLog = fn ($query) => $query->where('action', 'auto_cerrada')->whereNull('user_id');
        $reopenLog = fn ($query) => $query->where('action', 'reabierta')->where('user_id', $person)
            ->where('created_at', '>=', $start)->where('created_at', '<', $end);
        $queries = [
            'completadas' => $completed,
            'a_tiempo' => (clone $completed)->whereColumn('completed_at', '<=', 'due_date'),
            'tardias' => (clone $completed)->whereColumn('completed_at', '>', 'due_date'),
            'sin_plazo' => (clone $completed)->whereNull('due_date'),
            'pendientes' => $open,
            'vencidas' => (clone $open)->where('due_date', '<', now()),
            'sistema' => (clone $unattributed)->whereHas('logs', $systemLog),
            'sin_atribucion' => (clone $unattributed)->whereDoesntHave('logs', $systemLog),
            'reabiertas' => (clone $base)->whereHas('logs', $reopenLog),
        ];
        $counts = collect($queries)->map(fn ($query) => (clone $query)->count());
        $denominator = $counts['a_tiempo'] + $counts['tardias'];
        $moduleName = fn ($module) => TiposTarea::MODULOS[$module] ?? $module ?? 'Sin módulo';
        $modules = (clone $completed)->selectRaw('module, count(*) as total')->groupBy('module')->get()
            ->groupBy(fn ($row) => $moduleName($row->module))
            ->map(fn ($rows, $name) => ['nombre' => $name, 'total' => $rows->sum('total')])
            ->sortByDesc('total')->values();

        $indicator = $filters['indicador'] ?? 'completadas';
        $detail = clone $queries[$indicator];
        if (in_array($indicator, ['pendientes', 'vencidas'], true)) {
            $detail->orderByRaw('due_date asc nulls last');
        } elseif ($indicator === 'reabiertas') {
            $detail->withMax(['logs as ultimo_evento' => $reopenLog], 'created_at')->orderByDesc('ultimo_evento');
        } else {
            $detail->orderByDesc('completed_at');
        }
        $page = $detail->orderByDesc('id')->paginate(15);

        return response()->json([
            'usuario' => $owner->name,
            'indicadores' => $counts,
            'cumplimiento' => $denominator ? round(100 * $counts['a_tiempo'] / $denominator, 1) : null,
            'modulos' => $modules,
            'detalle' => $page->getCollection()->map(fn (WorkflowTask $task) => [
                'id' => $task->id,
                'titulo' => $task->title,
                'modulo' => $moduleName($task->module),
                'estado' => self::ESTADOS[$task->status] ?? $task->status,
                'fecha' => $indicator === 'reabiertas' ? $task->ultimo_evento
                    : ($task->completed_at ?? $task->due_date)?->toISOString(),
                'puede_ver' => Tareas::puedeVer($task, $viewer),
            ]),
            'pagina' => $page->currentPage(),
            'ultima' => $page->lastPage(),
            'total' => $page->total(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show($id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        abort_unless(Tareas::puedeVer($t, $u), 403, 'No tienes permiso para ver esta tarea');

        $logs = WorkflowLog::where('workflow_task_id', $t->id)->orderBy('created_at')->orderBy('id')->get();
        $nombres = $this->nombres(collect([$t]), $logs->pluck('user_id'));

        return response()->json([
            'success' => true,
            'task' => $this->formato($t, $u, $nombres),
            'historial' => $logs->map(fn ($l) => [
                'id' => $l->id,
                'accion' => $l->action,
                'accion_label' => self::ACCIONES[$l->action] ?? ucfirst(str_replace('_', ' ', $l->action)),
                'comentario' => $l->comments,
                'usuario' => $l->user_id ? ($nombres[$l->user_id] ?? 'Usuario #' . $l->user_id) : 'Sistema',
                'es_comentario' => $l->action === 'comentario',
                'fecha' => optional($l->created_at)->toISOString(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $u = Auth::user();
        $data = $this->validar($request, true);
        $asignado = $data['assigned_to'] ?? null;
        $rol = $asignado ? null : ($data['assigned_role'] ?? null);
        if (!$asignado && !$rol) $asignado = $u->id;

        $t = WorkflowTask::create([
            'module' => $data['module'] ?? 'general',
            'record_id' => null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'created_by' => $u->id,
            'assigned_to' => $asignado,
            'assigned_role' => $rol,
            'status' => 'pending',
            'priority' => $data['priority'] ?? 'medium',
            'due_date' => !empty($data['due_date']) ? Carbon::parse($data['due_date'])->endOfDay() : null,
            'origen' => 'manual',
            'url' => $data['url'] ?? null,
            'tags' => $data['tags'] ?? [],
        ]);
        Tareas::registrar($t, 'creada', null);

        return response()->json(['success' => true, 'message' => 'Tarea creada', 'task' => $this->formato($t, $u, $this->nombres(collect([$t])))]);
    }

    public function update(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeAdministrar($t, $u)) return $this->prohibido('Solo quien creó la tarea o un administrador puede editarla');
        $data = $this->validar($request, false);

        $cambios = array_filter([
            'title' => $data['title'] ?? null,
            'description' => array_key_exists('description', $data) ? ($data['description'] ?? '') : null,
            'priority' => $data['priority'] ?? null,
            'url' => array_key_exists('url', $data) ? ($data['url'] ?? '') : null,
        ], fn ($v) => $v !== null);
        if (array_key_exists('due_date', $data)) $cambios['due_date'] = $data['due_date'] ? Carbon::parse($data['due_date'])->endOfDay() : null;
        if (array_key_exists('tags', $data)) $cambios['tags'] = $data['tags'] ?? [];
        $t->update($cambios);
        Tareas::registrar($t, 'editada', null);

        return response()->json(['success' => true, 'message' => 'Tarea actualizada']);
    }

    public function start($id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u)) return $this->prohibido('No tienes permiso para modificar esta tarea');

        $cambios = ['status' => 'in_progress'];
        if (!$t->assigned_to) $cambios['assigned_to'] = $u->id; // al iniciar una tarea del rol, la toma
        $t->update($cambios);
        Tareas::registrar($t, 'in_progress');

        return response()->json(['success' => true, 'message' => 'Tarea en progreso']);
    }

    public function complete(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u)) return $this->prohibido('No tienes permiso para completar esta tarea');

        $t->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => $u->id,
            'assigned_to' => $t->assigned_to ?: $u->id]);
        Tareas::registrar($t, 'completed', trim((string) $request->get('comentario')) ?: null);

        if ($t->origen !== 'auto' && $t->created_by && (int) $t->created_by !== $u->id) {
            Notificador::disparar('tarea.completada', [
                'vars' => ['titulo' => $t->title, 'usuario' => $u->name, 'comentario' => trim((string) $request->get('comentario'))],
                'url' => '/tareas?ver=' . $t->id,
                'solo_para' => [$t->created_by],
                'clave' => 'tarea.completada:' . $t->id . ':' . now()->timestamp,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Tarea completada']);
    }

    public function reabrir($id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u) && !Tareas::puedeAdministrar($t, $u)) return $this->prohibido('No tienes permiso para reabrir esta tarea');

        $t->update(['status' => 'pending', 'completed_at' => null, 'completed_by' => null]);
        Tareas::registrar($t, 'reabierta');

        return response()->json(['success' => true, 'message' => 'Tarea reabierta']);
    }

    /** Una tarea del rol pasa a ser de quien la toma. */
    public function tomar($id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::esDeMiRol($t, $u) && !Tareas::esAdmin($u)) return $this->prohibido('Esta tarea no es de tu rol');

        $t->update(['assigned_to' => $u->id]);
        Tareas::registrar($t, 'tomada');

        return response()->json(['success' => true, 'message' => 'La tarea ahora es tuya']);
    }

    /** Reasigna a una persona (assigned_to) o a un rol (assigned_role). */
    public function reassign(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u) && !Tareas::puedeAdministrar($t, $u)) return $this->prohibido('No tienes permiso para reasignar esta tarea');

        $data = $request->validate([
            'assigned_to' => 'nullable|integer|exists:users,id',
            'assigned_role' => 'nullable|string|max:60',
            'comentario' => 'nullable|string|max:1000',
        ]);
        abort_if(empty($data['assigned_to']) && empty($data['assigned_role']), 422, 'Elige una persona o un rol');

        $antes = $this->responsable($t);
        $t->update(!empty($data['assigned_to'])
            ? ['assigned_to' => (int) $data['assigned_to'], 'assigned_role' => null]
            : ['assigned_to' => null, 'assigned_role' => $data['assigned_role']]);
        $t->refresh();
        Tareas::registrar($t, 'reassigned', "De $antes a " . $this->responsable($t)
            . (!empty($data['comentario']) ? ". {$data['comentario']}" : ''));

        return response()->json(['success' => true, 'message' => 'Tarea reasignada a ' . $this->responsable($t)]);
    }

    public function updatePriority(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u) && !Tareas::puedeAdministrar($t, $u)) return $this->prohibido('No tienes permiso para modificar esta tarea');
        $request->validate(['priority' => 'required|in:low,medium,high']);

        $t->update(['priority' => $request->priority]);
        Tareas::registrar($t, 'priority_changed', 'Prioridad: ' . self::PRIORIDADES[$request->priority]);

        return response()->json(['success' => true, 'message' => 'Prioridad actualizada']);
    }

    public function comentar(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeVer($t, $u)) return $this->prohibido('No tienes permiso para comentar esta tarea');
        $data = $request->validate(['texto' => 'required|string|max:2000']);

        Tareas::registrar($t, 'comentario', $data['texto']);

        $para = collect([$t->assigned_to, $t->created_by])->filter();
        if (!$t->assigned_to && $t->assigned_role) {
            $para = $para->merge(User::where('rol', $t->assigned_role)->where('estatus', 'Activo')->whereNull('deleted_at')->pluck('id'));
        }
        $para = $para->map(fn ($i) => (int) $i)->unique()->reject(fn ($i) => $i === $u->id)->values();
        if ($para->isNotEmpty()) {
            Notificador::disparar('tarea.comentario', [
                'vars' => ['titulo' => $t->title, 'usuario' => $u->name, 'comentario' => mb_strimwidth($data['texto'], 0, 200, '…')],
                'url' => '/tareas?ver=' . $t->id,
                'solo_para' => $para->all(),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Comentario agregado']);
    }

    public function destroy($id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if ($t->origen === 'auto') {
            return response()->json(['success' => false, 'message' => 'Las tareas automáticas se cierran solas al resolver el registro; si ya no aplica, márcala como completada.'], 422);
        }
        if (!Tareas::puedeAdministrar($t, $u)) return $this->prohibido('Solo quien creó la tarea o un administrador puede eliminarla');

        $t->delete();
        return response()->json(['success' => true, 'message' => 'Tarea eliminada']);
    }

    /** Compatibilidad: aprobar = completar. */
    public function approve(Request $request, $id)
    {
        return $this->complete($request, $id);
    }

    public function reject(Request $request, $id)
    {
        $u = Auth::user();
        $t = WorkflowTask::findOrFail($id);
        if (!Tareas::puedeTrabajar($t, $u)) return $this->prohibido('No tienes permiso para rechazar esta tarea');
        $request->validate(['reason' => 'required|string|min:5']);

        $t->update(['status' => 'rejected', 'completed_at' => now(), 'completed_by' => $u->id]);
        Tareas::registrar($t, 'rejected', 'Motivo: ' . $request->reason);

        return response()->json(['success' => true, 'message' => 'Tarea rechazada']);
    }

    public function history($id)
    {
        return $this->show($id);
    }

    public function getPendingCount()
    {
        return response()->json(['count' => Tareas::pendientesDe(Auth::user())]);
    }

    public function getAvailableUsers(Request $request)
    {
        $t = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $request->get('search', '')) . '%';
        $users = User::whereNull('deleted_at')->where('estatus', 'Activo')
            ->where(fn ($q) => $q->where('name', 'ILIKE', $t)->orWhere('email', 'ILIKE', $t))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'email', 'rol']);

        return response()->json(['success' => true, 'users' => $users]);
    }

    /** Compatibilidad con las rutas anteriores. */
    public function getTasksJson(Request $request)
    {
        return $this->listado($request);
    }

    public function getFilteredTasks(Request $request)
    {
        return $this->listado($request);
    }

    // ------------------------------------------------------------------ apoyo

    private function consultaVista(string $vista, User $u)
    {
        $q = WorkflowTask::query();
        return match ($vista) {
            'creadas' => $q->where('created_by', $u->id),
            'todas' => $q,
            default => Tareas::scopeMias($q, $u),
        };
    }

    private function estadisticas(User $u): array
    {
        $abiertas = fn () => Tareas::scopeMias(WorkflowTask::query(), $u)->whereIn('status', Tareas::ABIERTAS);
        return [
            'pendientes' => $abiertas()->where('status', 'pending')->count(),
            'en_progreso' => $abiertas()->where('status', 'in_progress')->count(),
            'vencidas' => $abiertas()->where('due_date', '<', now())->count(),
            'de_mi_rol' => $abiertas()->whereNull('assigned_to')->count(),
            'completadas_7d' => WorkflowTask::where('completed_by', $u->id)->whereIn('status', ['completed', 'approved'])->where('completed_at', '>=', now()->subDays(7))->count(),
            'creadas_abiertas' => WorkflowTask::where('created_by', $u->id)->whereIn('status', Tareas::ABIERTAS)->count(),
            'equipo_abiertas' => Tareas::veTodo($u) ? WorkflowTask::whereIn('status', Tareas::ABIERTAS)->count() : null,
            'equipo_vencidas' => Tareas::veTodo($u) ? WorkflowTask::whereIn('status', Tareas::ABIERTAS)->where('due_date', '<', now())->count() : null,
        ];
    }

    private function nombres($tareas, $extra = null): array
    {
        $ids = $tareas->flatMap(fn ($t) => [$t->assigned_to, $t->created_by, $t->completed_by])
            ->merge($extra ?? [])->filter()->unique()->values();
        return $ids->isEmpty() ? [] : User::whereIn('id', $ids)->pluck('name', 'id')->all();
    }

    private function responsable(WorkflowTask $t): string
    {
        if ($t->assigned_to) return User::where('id', $t->assigned_to)->value('name') ?? ('Usuario #' . $t->assigned_to);
        return $t->assigned_role ? 'rol ' . $t->assigned_role : 'nadie';
    }

    private function formato(WorkflowTask $t, User $u, array $nombres): array
    {
        $abierta = in_array($t->status, Tareas::ABIERTAS, true);
        $tipo = $t->metadata['tipo'] ?? null;
        $vence = $t->due_date;
        $dias = $vence ? (int) now()->startOfDay()->diffInDays($vence->copy()->startOfDay(), false) : null;

        return [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description,
            'status' => $t->status,
            'status_label' => self::ESTADOS[$t->status] ?? ucfirst($t->status),
            'priority' => $t->priority,
            'priority_label' => self::PRIORIDADES[$t->priority] ?? ucfirst((string) $t->priority),
            'module' => $t->module,
            'module_label' => TiposTarea::nombreModulo($t->module),
            'origen' => $t->origen ?: 'manual',
            'tipo_nombre' => $tipo ? (TiposTarea::tipo($tipo)['nombre'] ?? null) : null,
            'assigned_to' => $t->assigned_to,
            'assigned_name' => $t->assigned_to ? ($nombres[$t->assigned_to] ?? 'Usuario #' . $t->assigned_to) : null,
            'assigned_role' => $t->assigned_role,
            'created_name' => $t->created_by ? ($nombres[$t->created_by] ?? 'Usuario #' . $t->created_by) : 'Sistema',
            'completed_name' => $t->completed_by ? ($nombres[$t->completed_by] ?? null) : ($t->completed_at && $t->origen === 'auto' ? 'Sistema' : null),
            'due_date' => $vence?->toDateString(),
            'dias_restantes' => $abierta ? $dias : null,
            'vencida' => $abierta && $vence && $vence->isPast(),
            'completed_at' => $t->completed_at?->toISOString(),
            'created_at' => $t->created_at?->toISOString(),
            'url' => $t->getActionUrl(),
            'tags' => $t->tags ?? [],
            'puede' => [
                'trabajar' => Tareas::puedeTrabajar($t, $u),
                'administrar' => Tareas::puedeAdministrar($t, $u),
                'tomar' => !$t->assigned_to && (Tareas::esDeMiRol($t, $u) || Tareas::esAdmin($u)) && $abierta,
                'eliminar' => $t->origen !== 'auto' && Tareas::puedeAdministrar($t, $u),
            ],
        ];
    }

    private function validar(Request $request, bool $nueva): array
    {
        return $request->validate([
            'title' => ($nueva ? 'required' : 'sometimes') . '|string|max:250',
            'description' => 'nullable|string|max:5000',
            'priority' => 'nullable|in:low,medium,high',
            'due_date' => 'nullable|date',
            'assigned_to' => 'nullable|integer|exists:users,id',
            'assigned_role' => 'nullable|string|max:60',
            'module' => 'nullable|string|max:40',
            'url' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https?:\/\/)/'],
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:40',
        ]);
    }

    private function prohibido(string $msg)
    {
        return response()->json(['success' => false, 'message' => $msg], 403);
    }
}

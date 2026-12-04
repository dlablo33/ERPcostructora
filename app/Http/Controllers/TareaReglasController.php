<?php

namespace App\Http\Controllers;

use App\Models\TareaRegla;
use App\Models\User;
use App\Models\WorkflowTask;
use App\Services\Tareas\Tareas;
use App\Tareas\TiposTarea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Configuración › Tareas: responsable, plazo y activación de cada tarea automática. */
class TareaReglasController extends Controller
{
    public function index()
    {
        $abiertas = WorkflowTask::where('origen', 'auto')->whereIn('status', Tareas::ABIERTAS)
            ->selectRaw("split_part(clave, ':', 1) as tipo, count(*) as total, sum(case when due_date < now() then 1 else 0 end) as vencidas")
            ->groupBy('tipo')->get()->keyBy('tipo');
        $cerradas30 = WorkflowTask::where('origen', 'auto')->where('completed_at', '>=', now()->subDays(30))
            ->selectRaw("split_part(clave, ':', 1) as tipo, count(*) as total")
            ->groupBy('tipo')->pluck('total', 'tipo');

        $tipos = collect(TiposTarea::todos())->map(function ($def, $tipo) use ($abiertas, $cerradas30) {
            $r = TareaRegla::paraTipo($tipo);
            return [
                'tipo' => $tipo, 'nombre' => $def['nombre'], 'modulo' => $def['modulo'], 'descripcion' => $def['descripcion'],
                'url' => $def['url'], 'rol' => $r->rol, 'usuario_id' => $r->usuario_id, 'dias' => $r->dias,
                'prioridad' => $r->prioridad, 'activo' => $r->activo,
                'abiertas' => (int) ($abiertas[$tipo]->total ?? 0), 'vencidas' => (int) ($abiertas[$tipo]->vencidas ?? 0),
                'cerradas_30d' => (int) ($cerradas30[$tipo] ?? 0),
            ];
        })->values();

        $usuarios = User::whereNull('deleted_at')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name', 'rol']);

        return view('config.tareas', [
            'tipos' => $tipos,
            'modulos' => collect(TiposTarea::MODULOS)->except('requisiciones'),
            'roles' => $usuarios->pluck('rol')->filter()->unique()->sort()->values(),
            'usuarios' => $usuarios->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'rol' => $u->rol])->values(),
            'ultimaSync' => DB::table('workflow_logs')->where('action', 'creada')->whereNull('user_id')->max('created_at'),
        ]);
    }

    public function update(Request $request, string $tipo)
    {
        abort_unless(TiposTarea::tipo($tipo), 404);
        $data = $request->validate([
            'rol' => 'nullable|string|max:60',
            'usuario_id' => 'nullable|integer|exists:users,id',
            'dias' => 'required|integer|min:1|max:90',
            'prioridad' => 'required|in:low,medium,high',
            'activo' => 'boolean',
        ]);
        if (empty($data['rol']) && empty($data['usuario_id'])) $data['rol'] = 'Administrador';

        $regla = TareaRegla::paraTipo($tipo);
        $antes = [$regla->rol, $regla->usuario_id];
        $regla->update($data + ['updated_by' => Auth::id()]);

        // Las tareas abiertas de este tipo que nadie ha tomado pasan al nuevo responsable
        $movidas = 0;
        if ($antes !== [$regla->rol, $regla->usuario_id]) {
            $movidas = WorkflowTask::where('clave', 'like', "$tipo:%")->whereIn('status', Tareas::ABIERTAS)
                ->where(fn ($q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $antes[1] ?: 0))
                ->get()->each(fn ($t) => $t->update($regla->usuario_id
                    ? ['assigned_to' => $regla->usuario_id, 'assigned_role' => null]
                    : ['assigned_to' => null, 'assigned_role' => $regla->rol]))->count();
        }
        $r = Tareas::sincronizar([$tipo]);

        return response()->json(['success' => true, 'message' => 'Guardado' . ($movidas ? " · $movidas tarea(s) pasaron al nuevo responsable" : ''),
            'abiertas' => $r['abiertas'], 'cerradas' => $r['cerradas']]);
    }

    public function sincronizar()
    {
        $r = Tareas::sincronizar();
        return response()->json(['success' => true,
            'message' => "Sincronizado: {$r['abiertas']} tarea(s) nuevas, {$r['cerradas']} cerrada(s) porque ya se resolvieron"]);
    }
}

<?php

namespace App\Services\Tareas;

use App\Models\TareaRegla;
use App\Models\User;
use App\Models\WorkflowLog;
use App\Models\WorkflowTask;
use App\Tareas\TiposTarea;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Reglas de visibilidad/permisos de las tareas y sincronización de las tareas automáticas.
 *
 * Sincronizar un tipo: abre una tarea por cada registro que requiere acción (si no hay una abierta
 * y no se cerró a mano después del último cambio del registro) y cierra las abiertas cuyo registro
 * ya no la requiere. Es idempotente: se puede correr cuantas veces se quiera.
 */
class Tareas
{
    public const ABIERTAS = ['pending', 'in_progress'];

    /** Si es true no se envían avisos de "tarea asignada" (carga inicial). */
    public static bool $silencioso = false;

    private static array $porSincronizar = [];
    private static bool $programado = false;

    // ------------------------------------------------------------------ permisos

    public static function esAdmin(?User $u): bool
    {
        return $u && in_array($u->rol, ['Administrador', 'admin', 'super_admin'], true);
    }

    /** Administradores y PM ven las tareas de todo el equipo. */
    public static function veTodo(?User $u): bool
    {
        return self::esAdmin($u) || ($u && $u->rol === 'PM');
    }

    /** Tareas que le tocan: asignadas a la persona o a su rol sin persona asignada. */
    public static function scopeMias($query, User $u)
    {
        return $query->where(fn ($q) => $q->where('assigned_to', $u->id)
            ->orWhere(fn ($q2) => $q2->whereNull('assigned_to')->where('assigned_role', $u->rol)));
    }

    public static function pendientesDe(?User $u): int
    {
        if (!$u) return 0;
        return self::scopeMias(WorkflowTask::query(), $u)->whereIn('status', self::ABIERTAS)->count();
    }

    public static function esDeMiRol(WorkflowTask $t, User $u): bool
    {
        return !$t->assigned_to && $t->assigned_role && $t->assigned_role === $u->rol;
    }

    public static function puedeVer(WorkflowTask $t, ?User $u): bool
    {
        return $u && (self::veTodo($u) || (int) $t->assigned_to === $u->id || (int) $t->created_by === $u->id || self::esDeMiRol($t, $u));
    }

    /** Iniciar, completar, tomar, reasignar a otra persona. */
    public static function puedeTrabajar(WorkflowTask $t, ?User $u): bool
    {
        return $u && (self::esAdmin($u) || (int) $t->assigned_to === $u->id || self::esDeMiRol($t, $u)
            || ($t->origen !== 'auto' && (int) $t->created_by === $u->id));
    }

    /** Editar textos, fechas o eliminar: el creador de una tarea manual o un administrador. */
    public static function puedeAdministrar(WorkflowTask $t, ?User $u): bool
    {
        return $u && (self::esAdmin($u) || ($t->origen !== 'auto' && (int) $t->created_by === $u->id));
    }

    public static function registrar(WorkflowTask $t, string $accion, ?string $comentario = null, $userId = 'auth'): void
    {
        try {
            WorkflowLog::create([
                'workflow_task_id' => $t->id,
                'user_id' => $userId === 'auth' ? auth()->id() : $userId,
                'action' => $accion,
                'comments' => $comentario,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Tareas::registrar: ' . $e->getMessage());
        }
    }

    private static array $activos = [];

    private static function activo(int $id): bool
    {
        return self::$activos[$id] ??= User::where('id', $id)->whereNull('deleted_at')->where('estatus', 'Activo')->exists();
    }

    // ------------------------------------------------------------------ sincronización

    /**
     * Pide sincronizar al terminar la petición (una sola vez aunque se pida varias veces), así lee
     * el estado ya guardado y no retrasa la respuesta.
     */
    public static function sincronizarLuego(array|string|null $tipos = null): void
    {
        $tipos = $tipos === null ? array_keys(TiposTarea::todos()) : (array) $tipos;
        $tipos = array_merge(...array_map(fn ($t) => str_ends_with($t, '.*')
            ? array_values(array_filter(array_keys(TiposTarea::todos()), fn ($k) => str_starts_with($k, substr($t, 0, -1))))
            : [$t], $tipos));
        self::$porSincronizar = array_values(array_unique(array_merge(self::$porSincronizar, $tipos)));
        if (!self::$programado) {
            self::$programado = true;
            app()->terminating(function () {
                $tipos = self::$porSincronizar;
                self::$porSincronizar = [];
                self::$programado = false;
                if ($tipos) self::sincronizar($tipos);
            });
        }
    }

    /** @return array{abiertas:int, cerradas:int} */
    public static function sincronizar(?array $tipos = null): array
    {
        $tot = ['abiertas' => 0, 'cerradas' => 0];
        foreach ($tipos ?? array_keys(TiposTarea::todos()) as $tipo) {
            try {
                $r = self::sincronizarTipo($tipo);
                $tot['abiertas'] += $r['abiertas'];
                $tot['cerradas'] += $r['cerradas'];
            } catch (\Throwable $e) {
                Log::error("Tareas::sincronizar [$tipo]: " . $e->getMessage());
            }
        }
        return $tot;
    }

    public static function sincronizarTipo(string $tipo): array
    {
        $def = TiposTarea::tipo($tipo);
        if (!$def) return ['abiertas' => 0, 'cerradas' => 0];
        $regla = TareaRegla::paraTipo($tipo);
        $filas = collect(($def['pendientes'])())->keyBy(fn ($f) => (string) $f['id']);

        $abiertas = WorkflowTask::where('clave', 'like', $tipo . ':%')->whereIn('status', self::ABIERTAS)->get()->keyBy('clave');
        $cerradas = 0;
        foreach ($abiertas as $clave => $t) {
            $id = substr($clave, strlen($tipo) + 1);
            if ($filas->has($id)) continue;
            $t->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => null]);
            self::registrar($t, 'auto_cerrada', 'Se cerró sola: el registro ya no requiere esta acción.', null);
            $cerradas++;
        }

        $nuevas = 0;
        if ($regla->activo) {
            foreach ($filas as $id => $f) {
                $clave = "$tipo:$id";
                if ($abiertas->has($clave)) continue;
                // No reabrir lo que alguien cerró después del último cambio del registro
                $ultimaCerrada = WorkflowTask::where('clave', $clave)->max('completed_at');
                if ($ultimaCerrada && (!$f['cambio'] || Carbon::parse($ultimaCerrada)->gte(Carbon::parse($f['cambio'])))) continue;

                // Responsable: la persona fija de la regla; si no, el responsable del propio registro (si está activo); si no, el rol
                $asignado = $regla->usuario_id ?: (!empty($f['asignar']) && self::activo((int) $f['asignar']) ? (int) $f['asignar'] : null);
                $t = WorkflowTask::create([
                    'module' => $def['modulo'],
                    'record_id' => (int) $id,
                    'title' => mb_substr($f['titulo'], 0, 250),
                    'description' => $f['descripcion'] ?? null,
                    'created_by' => null,
                    'assigned_to' => $asignado,
                    'assigned_role' => $asignado ? null : ($regla->rol ?: 'Administrador'),
                    'status' => 'pending',
                    'priority' => $f['prioridad'] ?? $regla->prioridad,
                    'due_date' => !empty($f['vence']) ? Carbon::parse($f['vence'])->endOfDay() : now()->addDays(max(1, $regla->dias)),
                    'origen' => 'auto',
                    'clave' => $clave,
                    'url' => $f['url'] ?? $def['url'],
                    'metadata' => ['tipo' => $tipo, 'involucrados' => array_values(array_filter($f['involucrados'] ?? []))],
                ]);
                self::registrar($t, 'creada', 'Generada automáticamente: ' . $def['nombre'] . '.', null);
                $nuevas++;
            }
        }

        return ['abiertas' => $nuevas, 'cerradas' => $cerradas];
    }
}

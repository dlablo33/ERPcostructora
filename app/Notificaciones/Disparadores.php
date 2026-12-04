<?php

namespace App\Notificaciones;

use App\Models\AlertaContratista;
use App\Models\BitacoraIncidencia;
use App\Models\Deposito;
use App\Models\Facturacion\Factura;
use App\Models\Licitacion;
use App\Models\NoConformidad;
use App\Models\ProgramacionPago;
use App\Models\WorkflowTask;
use App\Services\Notificaciones\Notificador as N;
use Illuminate\Support\Facades\DB;

/**
 * Eventos inmediatos: se enganchan a los modelos (created/updated), así que cualquier pantalla o
 * proceso que cree o cambie el registro dispara el aviso sin tocar los controladores.
 * Si la operación se revierte (rollback), el aviso y sus trabajos en cola se revierten con ella.
 */
class Disparadores
{
    public static function registrar(): void
    {
        WorkflowTask::created(fn ($t) => self::tarea($t));
        WorkflowTask::updated(fn ($t) => $t->wasChanged('assigned_to') || ($t->wasChanged('assigned_role') && !$t->assigned_to)
            ? self::tarea($t) : null);

        Licitacion::updated(function ($l) {
            if (!$l->wasChanged('estado') || !$l->estado) return;
            N::disparar('licitacion.estado', [
                'vars' => ['folio' => $l->no_licitacion, 'estado' => $l->estado, 'nombre' => $l->nombre,
                    'cliente' => self::valor('contactos', 'contacto_id', $l->cliente_id, 'razon_social') ?? 'Sin cliente',
                    'monto' => N::dinero($l->monto_estimado)],
                'url' => '/proyectos/activas?ver=' . $l->id,
                'involucrados' => [$l->created_by],
                'clave' => "licitacion.estado:{$l->id}:{$l->estado}:" . now()->format('YmdHi'),
                'nivel' => ['Adjudicada' => 'success', 'No Adjudicada' => 'danger', 'Por Vencer' => 'warning'][$l->estado] ?? 'info',
            ]);
        });

        Factura::updated(function ($f) {
            if (!$f->wasChanged('estatus') || ($f->tipo_factura ?? 'cliente') !== 'cliente') return;
            $evento = ['19' => 'factura.timbrada', '21' => 'factura.cancelada'][(string) $f->estatus] ?? null;
            if (!$evento) return;
            N::disparar($evento, [
                'vars' => ['folio' => self::folioFactura($f), 'total' => N::dinero($f->total),
                    'cliente' => self::valor('contactos', 'contacto_id', $f->contacto_id, 'razon_social') ?? 'Sin cliente',
                    'proyecto' => self::valor('proyectos', 'id', $f->proyecto_id, 'nombre') ?? 'Sin proyecto'],
                'url' => '/facturacion',
                'involucrados' => [$f->created_by],
                'clave' => "$evento:{$f->factura_id}",
            ]);
        });

        Deposito::created(fn ($d) => N::disparar('deposito.registrado', [
            'vars' => ['folio' => $d->folio, 'monto' => N::dinero($d->monto), 'concepto' => $d->concepto ?: 'Sin concepto',
                'proyecto' => self::valor('proyectos', 'id', $d->proyecto_id, 'nombre') ?? 'Sin proyecto',
                'fecha' => N::fecha($d->fecha)],
            'url' => '/admin/depositos',
            'clave' => "deposito.registrado:{$d->id}",
        ]));

        ProgramacionPago::created(fn ($p) => N::disparar('pago.programado', [
            'vars' => ['folio' => $p->folio, 'monto' => N::dinero($p->monto),
                'proveedor' => self::valor('proveedores', 'id', $p->proveedor_id, 'nombre') ?? 'Sin proveedor',
                'fecha' => N::fecha($p->fecha_estimada_pago ?: $p->fecha), 'descripcion' => $p->descripcion ?: '',
                'proyecto' => self::valor('proyectos', 'id', $p->proyecto_id, 'nombre') ?? 'Sin proyecto'],
            'url' => '/admin/programacion',
            'involucrados' => [$p->created_by],
            'clave' => "pago.programado:{$p->id}",
        ]));

        BitacoraIncidencia::created(function ($i) {
            $e = DB::table('bitacora_entries as b')->leftJoin('proyectos as p', 'b.proyecto_id', '=', 'p.id')
                ->where('b.id', $i->bitacora_entry_id)->first(['b.titulo', 'b.created_by', 'p.nombre', 'p.responsable_id']);
            N::disparar('bitacora.incidencia', [
                'vars' => ['proyecto' => $e->nombre ?? 'Sin proyecto', 'tipo' => $i->tipo_incidencia ?: 'Incidencia',
                    'prioridad' => $i->prioridad ?: 'normal', 'titulo' => $e->titulo ?? ''],
                'url' => '/proyectos/bitacora',
                'involucrados' => [$e->responsable_id ?? null, $e->created_by ?? null],
                'clave' => "bitacora.incidencia:{$i->id}",
                'nivel' => in_array(mb_strtolower((string) $i->prioridad), ['alta', 'critica', 'crítica', 'urgente']) ? 'danger' : 'warning',
            ]);
        });

        NoConformidad::created(function ($nc) {
            $p = DB::table('proyectos')->where('id', $nc->proyecto_id)->first(['nombre', 'responsable_id']);
            N::disparar('calidad.no_conformidad', [
                'vars' => ['folio' => $nc->no_nc, 'proyecto' => $p->nombre ?? 'Sin proyecto', 'gravedad' => $nc->gravedad ?: '—',
                    'fecha_limite' => N::fecha($nc->fecha_limite), 'descripcion' => $nc->descripcion],
                'url' => '/proyectos/control_proyectos',
                'involucrados' => [$p->responsable_id ?? null, $nc->created_by],
                'clave' => "calidad.no_conformidad:{$nc->id}",
            ]);
        });

        AlertaContratista::created(fn ($a) => N::disparar('contratista.alerta', [
            'vars' => ['titulo' => $a->titulo, 'descripcion' => $a->descripcion, 'nivel' => $a->nivel,
                'contratista' => self::valor('contratistas', 'id', $a->contratista_id, 'nombre_comercial') ?? 'Contratista'],
            'url' => '/proyectos/contratistas',
            'involucrados' => [$a->generada_por],
            'clave' => "contratista.alerta:{$a->id}",
            'nivel' => ['critica' => 'danger', 'alta' => 'danger', 'danger' => 'danger', 'warning' => 'warning', 'media' => 'warning'][$a->nivel] ?? 'info',
        ]));
    }

    /** Aviso a quien recibe la tarea; si es de un rol sin persona, a todos los del rol. */
    private static function tarea($t): void
    {
        if (!in_array($t->status, ['pending', 'in_progress'], true) || \App\Services\Tareas\Tareas::$silencioso) return;
        $para = $t->assigned_to ? [(int) $t->assigned_to]
            : ($t->assigned_role ? \App\Models\User::where('rol', $t->assigned_role)->where('estatus', 'Activo')
                ->whereNull('deleted_at')->pluck('id')->all() : []);
        if (!$para) return;

        $prioridad = ['high' => 'alta', 'medium' => 'media', 'low' => 'baja'][$t->priority] ?? ($t->priority ?: 'normal');
        N::disparar('tarea.asignada', [
            'vars' => ['titulo' => $t->title,
                'descripcion' => trim(strtok((string) $t->description, "\n") ?: '') ?: 'Revisa la tarea en tu bandeja.',
                'prioridad' => $prioridad, 'vence' => N::fecha($t->due_date),
                'asigno' => $t->created_by ? (\App\Models\User::where('id', $t->created_by)->value('name') ?? '') : 'Sistema'],
            'url' => '/tareas?ver=' . $t->id,
            'solo_para' => $para,
            'clave' => 'tarea.asignada:' . $t->id . ':' . ($t->assigned_to ?: 'r-' . $t->assigned_role),
            'nivel' => $t->priority === 'high' ? 'warning' : 'info',
        ]);
    }

    public static function folioFactura($f): string
    {
        $serie = self::valor('cat_series', 'cat_serie_id', $f->cat_serie_id, 'serie');
        return trim(($serie ? $serie . '-' : '') . $f->folio);
    }

    private static function valor(string $tabla, string $pk, $id, string $campo)
    {
        return $id ? DB::table($tabla)->where($pk, $id)->value($campo) : null;
    }
}

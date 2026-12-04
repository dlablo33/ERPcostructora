<?php

namespace App\Tareas;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tareas automáticas. Cada tipo describe qué registros "requieren acción" en este momento: mientras un
 * registro esté en ese estado tendrá una tarea abierta; en cuanto sale de él (se autoriza, se rechaza,
 * se surte, se paga…) la tarea se cierra sola. El responsable, los días para vencer y si el tipo está
 * activo se configuran en Configuración › Tareas (tabla tarea_reglas).
 *
 * pendientes(): filas con id, titulo, descripcion, cambio (updated_at del registro) y opcionalmente
 * url, vence (fecha límite propia del registro), prioridad e involucrados (ids de usuario).
 */
class TiposTarea
{
    public const MODULOS = [
        'compras' => 'Compras',
        'almacen' => 'Almacén',
        'tesoreria' => 'Tesorería',
        'proyectos' => 'Proyectos',
        'general' => 'General',
        'requisiciones' => 'Compras',
    ];

    public static function todos(): array
    {
        return [
            'compras.autorizar_requisicion' => [
                'nombre' => 'Autorizar requisición de compra', 'modulo' => 'compras',
                'descripcion' => 'Requisición de compra en estatus Pendiente: hay que autorizarla o rechazarla.',
                'url' => '/compras/autorizacion', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'high',
                'pendientes' => fn () => self::requisiciones()->where('r.estatus', 'Pendiente')->get()
                    ->map(fn ($r) => self::filaRequisicion($r, "Autorizar requisición {$r->folio}",
                        'Revisa los artículos y autoriza o rechaza la requisición.')),
            ],
            'compras.cotizar' => [
                'nombre' => 'Cotizar requisición', 'modulo' => 'compras',
                'descripcion' => 'Requisición autorizada que aún no tiene cotizaciones.',
                'url' => '/compras/ordenes', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::requisiciones()->where('r.estatus', 'Activo')->where('r.estatus_cotizacion', 'Pendiente')->get()
                    ->map(fn ($r) => self::filaRequisicion($r, "Cotizar requisición {$r->folio}",
                        'Solicita y captura las cotizaciones de los proveedores para cada artículo.')),
            ],
            'compras.autorizar_cotizacion' => [
                'nombre' => 'Autorizar cotizaciones', 'modulo' => 'compras',
                'descripcion' => 'Requisición en cotización: hay que elegir y autorizar las cotizaciones.',
                'url' => '/compras/autorizacion-cotizaciones', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'high',
                'pendientes' => fn () => self::requisiciones()->where('r.estatus', 'Activo')->where('r.estatus_cotizacion', 'En_Cotizacion')->get()
                    ->map(fn ($r) => self::filaRequisicion($r, "Autorizar cotizaciones de {$r->folio}",
                        'Compara las cotizaciones capturadas y autoriza las seleccionadas.')),
            ],
            'compras.surtir' => [
                'nombre' => 'Recibir y surtir compra', 'modulo' => 'compras',
                'descripcion' => 'Requisición con cotizaciones autorizadas: dar seguimiento a la compra y surtir el material.',
                'url' => '/compras/ordenes', 'rol' => 'Administrador', 'dias' => 7, 'prioridad' => 'medium',
                'pendientes' => fn () => self::requisiciones()->where('r.estatus', 'Activo')->where('r.estatus_cotizacion', 'Cotizada')->get()
                    ->map(fn ($r) => self::filaRequisicion($r, "Recibir y surtir {$r->folio}",
                        'Cotizaciones autorizadas: confirma la compra con el proveedor y registra la salida al surtir.')),
            ],
            'almacen.autorizar_material' => [
                'nombre' => 'Autorizar requisición de material', 'modulo' => 'almacen',
                'descripcion' => 'Requisición de material de almacén en estatus Pendiente.',
                'url' => '/almacen/requisicion', 'rol' => 'Administrador', 'dias' => 1, 'prioridad' => 'high',
                'pendientes' => fn () => self::material('Pendiente', 'Autorizar requisición de material',
                    'Autoriza o rechaza la salida de material solicitada.'),
            ],
            'almacen.surtir_material' => [
                'nombre' => 'Surtir requisición de material', 'modulo' => 'almacen',
                'descripcion' => 'Requisición de material autorizada que falta surtir.',
                'url' => '/almacen/requisicion', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'medium',
                'pendientes' => fn () => self::material('Autorizada', 'Surtir requisición de material',
                    'Prepara y entrega el material autorizado y registra el surtido.'),
            ],
            'almacen.autorizar_equipo' => [
                'nombre' => 'Autorizar requisición de equipo', 'modulo' => 'almacen',
                'descripcion' => 'Solicitud de maquinaria o equipo en estatus Pendiente.',
                'url' => '/almacen/requisiciones-devoluciones-equipo', 'rol' => 'Administrador', 'dias' => 1, 'prioridad' => 'high',
                'pendientes' => fn () => self::equipo()->where('ra.estatus', 'Pendiente')->get()
                    ->map(fn ($r) => self::filaEquipo($r, "Autorizar equipo {$r->folio}", 'Autoriza o rechaza la solicitud de equipo.')),
            ],
            'almacen.entregar_equipo' => [
                'nombre' => 'Entregar equipo autorizado', 'modulo' => 'almacen',
                'descripcion' => 'Solicitud de equipo aprobada que falta asignar y entregar.',
                'url' => '/almacen/requisiciones-devoluciones-equipo', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'medium',
                'pendientes' => fn () => self::equipo()->where('ra.estatus', 'Aprobada')->get()
                    ->map(fn ($r) => self::filaEquipo($r, "Entregar equipo {$r->folio}", 'Asigna el equipo y regístralo como entregado.', $r->fecha_requerida)),
            ],
            'almacen.recuperar_equipo' => [
                'nombre' => 'Recuperar equipo con devolución vencida', 'modulo' => 'almacen',
                'descripcion' => 'Equipo asignado cuya fecha estimada de devolución ya pasó.',
                'url' => '/almacen/requisiciones-devoluciones-equipo', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'medium',
                'pendientes' => fn () => self::equipo()->where('ra.estatus', 'Asignada')
                    ->whereNotNull('ra.fecha_estimada_devolucion')->where('ra.fecha_estimada_devolucion', '<', now()->toDateString())->get()
                    ->map(fn ($r) => self::filaEquipo($r, "Recuperar equipo {$r->folio}",
                        'La devolución estaba prevista para el ' . self::fecha($r->fecha_estimada_devolucion) . '. Registra la devolución o actualiza la fecha.')),
            ],
            'tesoreria.aplicar_pago' => [
                'nombre' => 'Aplicar pago programado', 'modulo' => 'tesoreria',
                'descripcion' => 'Pago a proveedor programado para hoy o mañana que sigue pendiente.',
                'url' => '/admin/programacion', 'rol' => 'Administrador', 'dias' => 1, 'prioridad' => 'high',
                'pendientes' => fn () => DB::table('programacion_pagos as p')
                    ->leftJoin('proveedores as pr', 'p.proveedor_id', '=', 'pr.id')
                    ->whereNull('p.deleted_at')
                    ->whereNotIn(DB::raw('lower(p.estatus)'), ['pagado', 'cancelado', 'cancelada'])
                    ->whereRaw('coalesce(p.fecha_estimada_pago, p.fecha) <= ?', [now()->addDay()->toDateString()])
                    ->get(['p.id', 'p.folio', 'p.monto', 'p.saldo', 'p.descripcion', 'p.created_by', 'p.updated_at',
                        DB::raw('coalesce(p.fecha_estimada_pago, p.fecha) as vence'), 'pr.nombre as proveedor'])
                    ->map(fn ($p) => [
                        'id' => $p->id,
                        'titulo' => "Pagar {$p->folio} a " . ($p->proveedor ?? 'proveedor') . ' · $' . number_format((float) ($p->saldo > 0 ? $p->saldo : $p->monto), 2),
                        'descripcion' => trim(($p->descripcion ?: 'Pago programado') . "\nFecha programada: " . self::fecha($p->vence)),
                        'vence' => $p->vence,
                        'cambio' => $p->updated_at,
                        'involucrados' => [$p->created_by],
                    ]),
            ],
        ];
    }

    public static function tipo(string $tipo): ?array
    {
        return self::todos()[$tipo] ?? null;
    }

    public static function nombreModulo(?string $modulo): string
    {
        return self::MODULOS[$modulo] ?? ($modulo ? ucfirst($modulo) : 'General');
    }

    // ------------------------------------------------------------------ consultas

    private static function requisiciones()
    {
        return DB::table('requisiciones as r')
            ->leftJoin('proyectos as p', 'r.proyecto_id', '=', 'p.id')
            ->whereNull('r.deleted_at')
            ->select('r.id', 'r.folio', 'r.solicitante', 'r.area', 'r.fecha_requerimiento', 'r.creado_por', 'r.updated_at',
                'p.nombre as proyecto',
                DB::raw('(select count(*) from requisicion_articulos a where a.requisicion_id = r.id and a.deleted_at is null) as articulos'));
    }

    private static function filaRequisicion($r, string $titulo, string $accion): array
    {
        return [
            'id' => $r->id,
            'titulo' => $titulo,
            'descripcion' => $accion . "\n" . implode(' · ', array_filter([
                $r->proyecto ? "Proyecto: {$r->proyecto}" : null,
                $r->solicitante ? "Solicita: {$r->solicitante}" : null,
                "{$r->articulos} artículo(s)",
                $r->fecha_requerimiento ? 'Requerida: ' . self::fecha($r->fecha_requerimiento) : null,
            ])),
            'cambio' => $r->updated_at,
            'involucrados' => [$r->creado_por],
        ];
    }

    private static function material(string $estatus, string $titulo, string $accion): Collection
    {
        return DB::table('requisiciones_material as m')
            ->leftJoin('proyectos as p', 'm.proyecto_id', '=', 'p.id')
            ->whereNull('m.deleted_at')->where('m.estatus', $estatus)
            ->get(['m.id', 'm.folio', 'm.solicitante', 'm.area', 'm.prioridad', 'm.creado_por', 'm.updated_at', 'p.nombre as proyecto',
                DB::raw('(select count(*) from requisicion_material_detalle d where d.requisicion_id = m.id) as articulos')])
            ->map(fn ($m) => [
                'id' => $m->id,
                'titulo' => "$titulo {$m->folio}",
                'descripcion' => $accion . "\n" . implode(' · ', array_filter([
                    $m->proyecto ? "Proyecto: {$m->proyecto}" : null,
                    $m->solicitante ? "Solicita: {$m->solicitante}" : null,
                    "{$m->articulos} artículo(s)",
                ])),
                'prioridad' => self::prioridad($m->prioridad),
                'cambio' => $m->updated_at,
                'involucrados' => [$m->creado_por],
            ]);
    }

    private static function equipo()
    {
        return DB::table('requisiciones_activos as ra')
            ->leftJoin('activos as a', 'ra.activo_id', '=', 'a.id')
            ->leftJoin('proyectos as p', 'ra.proyecto_id', '=', 'p.id')
            ->whereNull('ra.deleted_at')
            ->select('ra.id', 'ra.folio', 'ra.cantidad', 'ra.solicitante', 'ra.prioridad', 'ra.fecha_requerida',
                'ra.fecha_estimada_devolucion', 'ra.creado_por', 'ra.updated_at', 'a.nombre as equipo', 'a.codigo', 'p.nombre as proyecto');
    }

    private static function filaEquipo($r, string $titulo, string $accion, $vence = null): array
    {
        return [
            'id' => $r->id,
            'titulo' => $titulo . ($r->equipo ? " · {$r->equipo}" : ''),
            'descripcion' => $accion . "\n" . implode(' · ', array_filter([
                $r->proyecto ? "Proyecto: {$r->proyecto}" : null,
                $r->solicitante ? "Solicita: {$r->solicitante}" : null,
                $r->fecha_requerida ? 'Requerido: ' . self::fecha($r->fecha_requerida) : null,
            ])),
            'vence' => $vence,
            'prioridad' => self::prioridad($r->prioridad),
            'cambio' => $r->updated_at,
            'involucrados' => [$r->creado_por],
        ];
    }

    private static function prioridad($p): ?string
    {
        $p = mb_strtolower((string) $p);
        return match (true) {
            in_array($p, ['alta', 'urgente', 'high', 'critica', 'crítica'], true) => 'high',
            in_array($p, ['baja', 'low'], true) => 'low',
            in_array($p, ['media', 'normal', 'medium'], true) => 'medium',
            default => null,
        };
    }

    private static function fecha($v): string
    {
        return $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '—';
    }
}

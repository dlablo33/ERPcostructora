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
 * url, vence (fecha límite propia del registro), prioridad, involucrados (ids de usuario) y asignar (usuario
 * responsable del propio registro: recibe la tarea salvo que la regla fije una persona).
 */
class TiposTarea
{
    public const MODULOS = [
        'compras' => 'Compras',
        'almacen' => 'Almacén',
        'tesoreria' => 'Tesorería',
        'proyectos' => 'Proyectos',
        'remates' => 'Remates',
        'inmobiliaria' => 'Ventas inmobiliarias',
        'rentas' => 'Rentas',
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
            'proyectos.completar_borrador' => [
                'nombre' => 'Completar alta de proyecto', 'modulo' => 'proyectos',
                'descripcion' => 'Proyecto guardado como borrador: hay que completar sus datos y activarlo. Se asigna a quien lo capturó.',
                'url' => '/proyectos/cartera', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::proyectos()->where('p.status', 'borrador')->get()
                    ->map(fn ($p) => self::filaProyecto($p, "Completar alta del proyecto " . ($p->nombre ?: $p->codigo),
                        'El proyecto está en borrador. Completa cliente, contrato, responsable y presupuesto, y actívalo.',
                        "/proyectos/{$p->id}/edit", $p->created_by)),
            ],
            'proyectos.cargar_presupuesto' => [
                'nombre' => 'Capturar presupuesto del proyecto', 'modulo' => 'proyectos',
                'descripcion' => 'Proyecto activo sin partidas de presupuesto. Se asigna al responsable del proyecto.',
                'url' => '/proyectos/presupuesto', 'rol' => 'Administrador', 'dias' => 5, 'prioridad' => 'medium',
                'pendientes' => fn () => self::proyectos()->where('p.status', 'activo')
                    ->whereNotExists(fn ($q) => $q->from('proyecto_partidas as pp')->whereColumn('pp.proyecto_id', 'p.id')->whereNull('pp.deleted_at'))
                    ->get()->map(fn ($p) => self::filaProyecto($p, "Capturar presupuesto de {$p->codigo} " . $p->nombre,
                        'El proyecto no tiene partidas de presupuesto. Captúralas para controlar costos, compras y avance.',
                        "/proyectos/presupuesto?proyecto={$p->id}", $p->responsable_id)),
            ],
            'proyectos.subir_contrato' => [
                'nombre' => 'Subir contrato del proyecto', 'modulo' => 'proyectos',
                'descripcion' => 'Proyecto de obra para cliente sin el documento del contrato. Se asigna al responsable del proyecto.',
                'url' => '/proyectos/cartera', 'rol' => 'Administrador', 'dias' => 5, 'prioridad' => 'low',
                'pendientes' => fn () => self::proyectos()->where('p.status', 'activo')
                    ->whereRaw("coalesce(p.modalidad, 'obra_terceros') = 'obra_terceros'") // los propios no tienen contrato de obra
                    ->whereNotExists(fn ($q) => $q->from('proyecto_documentos as d')->whereColumn('d.proyecto_id', 'p.id')->where('d.tipo', 'contrato'))
                    ->get()->map(fn ($p) => self::filaProyecto($p, "Subir contrato de {$p->codigo} " . $p->nombre,
                        'Sube el contrato firmado' . ($p->numero_contrato ? " ({$p->numero_contrato})" : '') . ' en la sección Documentos del proyecto.',
                        "/proyectos/{$p->id}/edit#documentos", $p->responsable_id)),
            ],
            'remates.audiencia' => [
                'nombre' => 'Audiencia o subasta de remate', 'modulo' => 'remates',
                'descripcion' => 'Remate en etapa de oferta con la subasta o audiencia en los próximos 3 días. Se asigna al responsable del remate.',
                'url' => '/remates', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'high',
                'pendientes' => fn () => self::remates()->where('r.etapa', 'oferta')->whereNotNull('r.fecha_subasta')
                    ->where('r.fecha_subasta', '<=', now()->addDays(3)->endOfDay())->get()
                    ->map(fn ($r) => self::filaRemate($r, "Subasta del remate {$r->folio}: {$r->titulo}",
                        'Audiencia o subasta el ' . \Carbon\Carbon::parse($r->fecha_subasta)->format('d/m/Y H:i')
                        . ($r->oferta_maxima ? '. Oferta máxima calculada: $' . number_format((float) $r->oferta_maxima, 2) : '')
                        . '. Registra el resultado: adquirida o descartada.', $r->fecha_subasta)),
            ],
            'remates.paso_vencido' => [
                'nombre' => 'Trámite de remate vencido', 'modulo' => 'remates',
                'descripcion' => 'Paso de la lista legal de un remate (gravamen, escritura, posesión…) con fecha límite vencida. Se asigna al responsable del remate.',
                'url' => '/remates', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'high',
                'pendientes' => fn () => DB::table('remate_checklist as c')->join('remates as r', 'c.remate_id', '=', 'r.id')
                    ->whereNull('r.deleted_at')->whereNotIn('r.etapa', ['vendida', 'descartada'])
                    ->whereNull('c.completado_at')->whereNotNull('c.fecha_limite')->where('c.fecha_limite', '<', now()->toDateString())
                    ->get(['c.id', 'c.nombre', 'c.fecha_limite', 'c.updated_at', 'r.id as remate_id', 'r.folio', 'r.titulo', 'r.responsable_id', 'r.created_by'])
                    ->map(fn ($c) => [
                        'id' => $c->id,
                        'titulo' => "{$c->nombre} · remate {$c->folio}",
                        'descripcion' => "{$c->titulo}\nFecha límite: " . self::fecha($c->fecha_limite) . '. Márcalo como hecho en la lista legal o cambia la fecha.',
                        'url' => "/remates/{$c->remate_id}#lista",
                        'cambio' => $c->updated_at,
                        'asignar' => $c->responsable_id,
                        'involucrados' => [$c->responsable_id, $c->created_by],
                    ]),
            ],
            'desarrollos.tramite' => [
                'nombre' => 'Trámite de desarrollo por vencer', 'modulo' => 'inmobiliaria',
                'descripcion' => 'Licencia, factibilidad o permiso de un desarrollo con fecha límite en 7 días o vencida, sin aprobar. Se asigna al responsable del trámite o del proyecto.',
                'url' => '/desarrollos', 'rol' => 'Administrador', 'dias' => 7, 'prioridad' => 'high',
                'pendientes' => fn () => DB::table('desarrollo_tramites as t')->join('desarrollos as d', 't.desarrollo_id', '=', 'd.id')
                    ->join('proyectos as p', 'd.proyecto_id', '=', 'p.id')->whereNull('d.deleted_at')->whereNull('p.deleted_at')
                    ->whereNotIn('t.estatus', ['aprobado', 'no_aplica'])->whereNotNull('t.fecha_limite')->where('t.fecha_limite', '<=', now()->addDays(7)->toDateString())
                    ->get(['t.id', 't.nombre', 't.estatus', 't.dependencia', 't.fecha_limite', 't.updated_at', 't.responsable_id', 'p.id as proyecto_id',
                        'p.responsable_id as resp_proyecto', DB::raw('coalesce(d.nombre_comercial, p.nombre) as desarrollo')])
                    ->map(fn ($t) => [
                        'id' => $t->id,
                        'titulo' => "{$t->nombre} · {$t->desarrollo}",
                        'descripcion' => ($t->dependencia ? "{$t->dependencia}. " : '') . 'Fecha límite: ' . self::fecha($t->fecha_limite)
                            . (\Carbon\Carbon::parse($t->fecha_limite)->lt(today()) ? ' (vencida)' : '') . '. Actualiza el trámite (en trámite, aprobado) o su fecha.',
                        'url' => "/desarrollos/{$t->proyecto_id}#tramites",
                        'vence' => $t->fecha_limite,
                        'cambio' => $t->updated_at,
                        'asignar' => $t->responsable_id ?: $t->resp_proyecto,
                        'involucrados' => [$t->responsable_id, $t->resp_proyecto],
                    ]),
            ],
            'desarrollos.obra_detenida' => [
                'nombre' => 'Vivienda sin avance de obra', 'modulo' => 'inmobiliaria',
                'descripcion' => 'Casa de un desarrollo con obra iniciada y sin terminar que no registra avance en 21 días. Se asigna al responsable del proyecto.',
                'url' => '/desarrollos', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => DB::table('inmuebles as i')->join('proyectos as p', 'i.proyecto_id', '=', 'p.id')
                    ->join('inm_obra_avance as a', 'a.inmueble_id', '=', 'i.id')
                    ->whereNull('i.deleted_at')->whereNull('p.deleted_at')->where('p.modalidad', 'desarrollo_propio')->whereNull('i.obra_terminada')
                    ->groupBy('i.id', 'i.clave', 'p.id', 'p.nombre', 'p.responsable_id', 'i.responsable_id')
                    ->havingRaw('sum(a.porcentaje) > 0 and max(a.updated_at) < ?', [now()->subDays(21)])
                    ->get(['i.id', 'i.clave', 'p.id as proyecto_id', 'p.nombre as proyecto', 'p.responsable_id as resp_proyecto', 'i.responsable_id',
                        DB::raw('max(a.updated_at) as ultimo')])
                    ->map(fn ($i) => [
                        'id' => $i->id,
                        'titulo' => "Obra detenida: {$i->clave}",
                        'descripcion' => "{$i->proyecto}\nÚltimo avance registrado el " . self::fecha($i->ultimo) . '. Registra el avance en el desarrollo o explica el motivo.',
                        'url' => "/desarrollos/{$i->proyecto_id}#obra",
                        'cambio' => $i->ultimo,
                        'asignar' => $i->resp_proyecto ?: $i->responsable_id,
                        'involucrados' => [$i->resp_proyecto, $i->responsable_id],
                    ]),
            ],
            'ventas_inm.apartado' => [
                'nombre' => 'Apartado por vencer', 'modulo' => 'inmobiliaria',
                'descripcion' => 'Apartado de inmueble que vence en 2 días o menos sin contrato firmado. Al vencer se libera solo. Se asigna al asesor.',
                'url' => '/inmobiliaria/ventas', 'rol' => 'Administrador', 'dias' => 2, 'prioridad' => 'high',
                'pendientes' => fn () => self::ventasInm()->where('v.estatus', 'apartado')->whereNotNull('v.vence_apartado')
                    ->where('v.vence_apartado', '<=', now()->addDays(2)->toDateString())->get()
                    ->map(fn ($v) => self::filaVentaInm($v, "Cerrar apartado {$v->folio}: {$v->comprador} · {$v->inmueble}",
                        'El apartado vence el ' . self::fecha($v->vence_apartado) . '. Firma el contrato (expediente y plan de pagos) o se liberará el inmueble.', $v->vence_apartado)),
            ],
            'ventas_inm.cobranza' => [
                'nombre' => 'Cobranza vencida de inmueble', 'modulo' => 'inmobiliaria',
                'descripcion' => 'Venta de inmueble con pagos del plan vencidos sin cubrir. Se asigna al asesor; se cierra sola al registrar el cobro.',
                'url' => '/inmobiliaria/ventas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'high',
                'pendientes' => fn () => \App\Models\VentaInmueble::with(['plan', 'cobros', 'comprador:id,nombre,telefono', 'inmueble:id,clave,nombre'])
                    ->whereIn('estatus', ['apartado', 'contrato', 'escriturada'])->get()
                    ->map(fn ($v) => [$v, \App\Services\Ventas\EstadoCuenta::calcular($v)])->filter(fn ($x) => $x[1]['vencido'] > 0.009)
                    ->map(fn ($x) => [
                        'id' => $x[0]->id,
                        'titulo' => "Cobrar $" . number_format($x[1]['vencido'], 2) . " vencido · {$x[0]->comprador->nombre} ({$x[0]->folio})",
                        'descripcion' => ($x[0]->inmueble->nombre ?: $x[0]->inmueble->clave) . "\n{$x[1]['pagos_vencidos']} pago(s) vencido(s), el más antiguo hace {$x[1]['dias_atraso']} días."
                            . ($x[0]->comprador->telefono ? "\nTeléfono: {$x[0]->comprador->telefono}" : ''),
                        'url' => "/inmobiliaria/ventas/{$x[0]->id}",
                        'cambio' => $x[0]->updated_at,
                        'asignar' => $x[0]->asesor_id,
                        'involucrados' => [$x[0]->asesor_id, $x[0]->created_by],
                    ])->values(),
            ],
            'ventas_inm.expediente' => [
                'nombre' => 'Completar expediente del comprador', 'modulo' => 'inmobiliaria',
                'descripcion' => 'Venta con contrato o escritura sin identificación, comprobante de domicilio o constancia fiscal del comprador (Ley Antilavado).',
                'url' => '/inmobiliaria/ventas', 'rol' => 'Administrador', 'dias' => 5, 'prioridad' => 'medium',
                'pendientes' => fn () => self::ventasInm()->whereIn('v.estatus', ['contrato', 'escriturada', 'entregada'])
                    ->whereRaw("(select count(distinct d.tipo) from inm_venta_documentos d where d.venta_id = v.id and d.tipo in ('identificacion', 'comprobante_domicilio', 'csf')) < 3")
                    ->get()->map(fn ($v) => self::filaVentaInm($v, "Completar expediente de {$v->comprador} ({$v->folio})",
                        'Sube identificación oficial, comprobante de domicilio y constancia de situación fiscal del comprador.')),
            ],
            'rentas.por_vencer' => [
                'nombre' => 'Contrato de renta por vencer', 'modulo' => 'rentas',
                'descripcion' => 'Contrato de arrendamiento vigente que vence en 60 días o menos: renovar o preparar la desocupación. Se asigna al responsable del contrato.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 15, 'prioridad' => 'medium',
                'pendientes' => fn () => self::rentas()->where('a.estatus', 'vigente')->where('a.fecha_fin', '<=', now()->addDays(60)->toDateString())->get()
                    ->map(fn ($a) => self::filaRenta($a, "Renovar o desocupar: {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nEl contrato vence el " . self::fecha($a->fecha_fin) . '. Acuerda la renovación con el nuevo monto o la fecha de desocupación.', $a->fecha_fin)),
            ],
            'rentas.entrega' => [
                'nombre' => 'Registrar entrega del inmueble rentado', 'modulo' => 'rentas',
                'descripcion' => 'Contrato de arrendamiento vigente que ya inició y no tiene registrada la entrega con inventario. Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::rentas()->where('a.estatus', 'vigente')->whereNull('a.fecha_entrega')->where('a.fecha_inicio', '<=', now()->toDateString())->get()
                    ->map(fn ($a) => self::filaRenta($a, "Registrar la entrega de {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nEl contrato inició el " . self::fecha($a->fecha_inicio) . '. Captura el inventario, sube el acta firmada y las fotos, y registra la entrega.')),
            ],
            'rentas.cobro_vencido' => [
                'nombre' => 'Renta vencida sin cobrar', 'modulo' => 'rentas',
                'descripcion' => 'Contrato de arrendamiento con cargos vencidos (pasados los días de gracia) y saldo pendiente: cobrar o cargar moratorios. Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'high',
                'pendientes' => fn () => self::rentas()->whereIn('a.estatus', ['vigente', 'terminado'])
                    ->whereExists(fn ($q) => self::cargoConSaldo($q)->where('c.tipo', '!=', 'deposito')->whereRaw("c.fecha_vencimiento + a.dias_gracia < current_date"))->get()
                    ->map(fn ($a) => self::filaRenta($a, "Cobrar renta vencida: {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nTiene cargos vencidos sin pagar. Registra el cobro o carga los intereses moratorios en la pestaña Cobranza.")),
            ],
            'rentas.deposito' => [
                'nombre' => 'Cobrar depósito en garantía', 'modulo' => 'rentas',
                'descripcion' => 'Contrato de arrendamiento vigente cuyo depósito en garantía no se ha cobrado completo. Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::rentas()->where('a.estatus', 'vigente')
                    ->whereExists(fn ($q) => self::cargoConSaldo($q)->where('c.tipo', 'deposito'))->get()
                    ->map(fn ($a) => self::filaRenta($a, "Cobrar el depósito de {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nEl depósito en garantía pactado no está cobrado completo.")),
            ],
            'rentas.facturar' => [
                'nombre' => 'Facturar renta', 'modulo' => 'rentas',
                'descripcion' => 'Contrato de arrendamiento con rentas o cargos ya exigibles sin factura (CFDI). Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::rentas()->whereIn('a.estatus', ['vigente', 'terminado'])
                    ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('arrendamiento_cargos as c')->whereColumn('c.arrendamiento_id', 'a.id')
                        ->whereNull('c.cancelado_at')->where('c.tipo', '!=', 'deposito')->where('c.fecha_vencimiento', '<=', now()->toDateString())
                        ->whereNotExists(fn ($f) => $f->select(DB::raw(1))->from('facturas as f')->whereColumn('f.factura_id', 'c.factura_id')
                            ->whereNull('f.deleted_at')->where('f.estatus', '!=', 21)))->get()
                    ->map(fn ($a) => self::filaRenta($a, "Facturar renta de {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nHay cargos exigibles sin CFDI. Factúralos y timbra en la pestaña Cobranza.")),
            ],
            'rentas.ajuste_inpc' => [
                'nombre' => 'Ajustar renta por INPC', 'modulo' => 'rentas',
                'descripcion' => 'Contrato vigente con incremento por INPC cuyo aniversario llega en 15 días o menos (o ya pasó) sin ajuste registrado. Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 5, 'prioridad' => 'medium',
                'pendientes' => function () {
                    $ids = []; $fechas = [];
                    foreach (\App\Models\Arrendamiento::where('estatus', 'vigente')->where('incremento_tipo', 'inpc')->get() as $x) {
                        $s = \App\Services\Rentas\Operacion::sugerenciaInpc($x);
                        if ($s && $s['dias'] <= 15) { $ids[] = $x->id; $fechas[$x->id] = $s['fecha_aplica']; }
                    }
                    return self::rentas()->whereIn('a.id', $ids)->get()->map(fn ($a) => self::filaRenta($a, "Ajustar renta por INPC: {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nEl aniversario es el " . self::fecha($fechas[$a->id]) . '. Captura el INPC del INEGI en la pestaña Operación para recalcular las rentas.', $fechas[$a->id]));
                },
            ],
            'rentas.incidencia' => [
                'nombre' => 'Atender incidencia de mantenimiento', 'modulo' => 'rentas',
                'descripcion' => 'Incidencia de mantenimiento de un inmueble rentado abierta o en proceso. Vence según la prioridad. Se asigna al responsable de la incidencia.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'high',
                'pendientes' => fn () => DB::table('arrendamiento_incidencias as n')->join('arrendamientos as a', 'a.id', '=', 'n.arrendamiento_id')
                    ->join('inquilinos as q', 'a.inquilino_id', '=', 'q.id')->join('inmuebles as i', 'a.inmueble_id', '=', 'i.id')
                    ->whereIn('n.estatus', ['abierta', 'en_proceso'])->whereNull('a.deleted_at')
                    ->get(['n.id', 'n.categoria', 'n.descripcion', 'n.prioridad', 'n.fecha_reporte', 'n.responsable_id', 'n.created_by', 'n.updated_at', 'a.id as arrendamiento_id',
                        'a.folio', 'a.responsable_id as responsable_contrato', 'q.nombre as inquilino', DB::raw('coalesce(i.nombre, i.clave) as inmueble')])
                    ->map(fn ($n) => ['id' => $n->id, 'titulo' => "Incidencia: {$n->inmueble} · " . (\App\Models\ArrendamientoIncidencia::CATEGORIAS[$n->categoria] ?? $n->categoria),
                        'descripcion' => "{$n->inquilino} ({$n->folio})\n" . mb_strimwidth($n->descripcion, 0, 300, '…'),
                        'url' => "/inmobiliaria/rentas/{$n->arrendamiento_id}?tab=mantenimiento",
                        'vence' => \Carbon\Carbon::parse($n->fecha_reporte)->addDays(\App\Models\ArrendamientoIncidencia::PRIORIDADES[$n->prioridad]['dias'] ?? 7)->toDateString(),
                        'cambio' => $n->updated_at, 'asignar' => $n->responsable_id ?? $n->responsable_contrato,
                        'involucrados' => [$n->responsable_id, $n->responsable_contrato, $n->created_by]]),
            ],
            'rentas.desocupacion' => [
                'nombre' => 'Cerrar desocupación y depósito', 'modulo' => 'rentas',
                'descripcion' => 'Contrato terminado sin recepción del inmueble registrada o con depósito en garantía sin aplicar ni devolver. Se asigna al responsable.',
                'url' => '/inmobiliaria/rentas', 'rol' => 'Administrador', 'dias' => 10, 'prioridad' => 'medium',
                'pendientes' => fn () => self::rentas()->whereIn('a.id', \App\Services\Rentas\Operacion::desocupacionesPendientes())->get()
                    ->map(fn ($a) => self::filaRenta($a, "Cerrar desocupación de {$a->inmueble} ({$a->folio})",
                        "{$a->inquilino}\nRecibe el inmueble con su inventario, carga los daños, aplica el depósito a lo que se debe y devuelve el resto.")),
            ],
            'remates.decidir' => [
                'nombre' => 'Decidir sobre oportunidad de remate', 'modulo' => 'remates',
                'descripcion' => 'Oportunidad detectada o en análisis desde hace más de 7 días: hay que ofertar o descartarla. Se asigna al responsable.',
                'url' => '/remates', 'rol' => 'Administrador', 'dias' => 3, 'prioridad' => 'medium',
                'pendientes' => fn () => self::remates()->whereIn('r.etapa', ['detectada', 'analisis'])
                    ->where('r.etapa_desde', '<', now()->subDays(7))->get()
                    ->map(fn ($r) => self::filaRemate($r, "Ofertar o descartar el remate {$r->folio}: {$r->titulo}",
                        'Lleva ' . (int) \Carbon\Carbon::parse($r->etapa_desde)->diffInDays(now()) . ' días sin avanzar. Completa el análisis y decide.')),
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

    /** Proyectos vigentes (no eliminados, no terminados ni cancelados). */
    private static function proyectos()
    {
        return DB::table('proyectos as p')->whereNull('p.deleted_at')
            ->whereRaw("lower(coalesce(p.estado, '')) not in ('terminado', 'finalizado', 'cancelado', 'cerrado', 'concluido')")
            ->select('p.id', 'p.codigo', 'p.nombre', 'p.numero_contrato', 'p.responsable_id', 'p.created_by', 'p.updated_at');
    }

    private static function filaProyecto($p, string $titulo, string $descripcion, string $url, $asignar): array
    {
        return [
            'id' => $p->id,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'url' => $url,
            'cambio' => $p->updated_at,
            'asignar' => $asignar,
            'involucrados' => [$p->responsable_id, $p->created_by],
        ];
    }

    private static function ventasInm()
    {
        return DB::table('inm_ventas as v')->join('compradores as c', 'v.comprador_id', '=', 'c.id')->join('inmuebles as i', 'v.inmueble_id', '=', 'i.id')
            ->whereNull('v.deleted_at')
            ->select('v.id', 'v.folio', 'v.vence_apartado', 'v.asesor_id', 'v.created_by', 'v.updated_at', 'c.nombre as comprador',
                DB::raw('coalesce(i.nombre, i.clave) as inmueble'));
    }

    private static function filaVentaInm($v, string $titulo, string $descripcion, $vence = null): array
    {
        return ['id' => $v->id, 'titulo' => $titulo, 'descripcion' => $descripcion, 'url' => "/inmobiliaria/ventas/{$v->id}", 'vence' => $vence,
            'cambio' => $v->updated_at, 'asignar' => $v->asesor_id, 'involucrados' => [$v->asesor_id, $v->created_by]];
    }

    private static function rentas()
    {
        return DB::table('arrendamientos as a')->join('inquilinos as q', 'a.inquilino_id', '=', 'q.id')->join('inmuebles as i', 'a.inmueble_id', '=', 'i.id')
            ->whereNull('a.deleted_at')
            ->select('a.id', 'a.folio', 'a.fecha_inicio', 'a.fecha_fin', 'a.responsable_id', 'a.created_by', 'a.updated_at', 'q.nombre as inquilino',
                DB::raw('coalesce(i.nombre, i.clave) as inmueble'));
    }

    /** Cargo vivo del contrato con saldo (total mayor a lo cobrado sin anular). */
    private static function cargoConSaldo($q)
    {
        return $q->select(DB::raw(1))->from('arrendamiento_cargos as c')->whereColumn('c.arrendamiento_id', 'a.id')->whereNull('c.cancelado_at')
            ->whereRaw('c.total > (select coalesce(sum(ap.monto), 0) from arrendamiento_aplicaciones ap join arrendamiento_cobros k on k.id = ap.cobro_id'
                . ' where ap.cargo_id = c.id and k.anulado_at is null) + 0.009');
    }

    private static function filaRenta($a, string $titulo, string $descripcion, $vence = null): array
    {
        return ['id' => $a->id, 'titulo' => $titulo, 'descripcion' => $descripcion, 'url' => "/inmobiliaria/rentas/{$a->id}", 'vence' => $vence,
            'cambio' => $a->updated_at, 'asignar' => $a->responsable_id, 'involucrados' => [$a->responsable_id, $a->created_by]];
    }

    private static function remates()
    {
        return DB::table('remates as r')->whereNull('r.deleted_at')
            ->select('r.id', 'r.folio', 'r.titulo', 'r.fecha_subasta', 'r.etapa_desde', 'r.oferta_maxima', 'r.responsable_id', 'r.created_by', 'r.updated_at');
    }

    private static function filaRemate($r, string $titulo, string $descripcion, $vence = null): array
    {
        return [
            'id' => $r->id,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'url' => "/remates/{$r->id}",
            'vence' => $vence,
            'cambio' => $r->updated_at,
            'asignar' => $r->responsable_id,
            'involucrados' => [$r->responsable_id, $r->created_by],
        ];
    }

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

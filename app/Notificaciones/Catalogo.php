<?php

namespace App\Notificaciones;

/**
 * Catálogo de eventos que pueden notificarse. Cada evento define sus textos por defecto
 * (editables en Configuración › Plantillas), las variables disponibles y la regla inicial
 * (editable en Configuración › Notificaciones).
 *
 * tipo: 'inmediato' (se dispara al ocurrir) o 'diario' (lo revisa notificaciones:diarias a las 8:00).
 */
class Catalogo
{
    public const MODULOS = [
        'tareas' => 'Tareas',
        'compras' => 'Compras y requisiciones',
        'ventas' => 'Ventas y licitaciones',
        'facturacion' => 'Facturación y cobranza',
        'tesoreria' => 'Tesorería y pagos',
        'obra' => 'Obra y proyectos',
        'inmobiliario' => 'Inmobiliario (remates y desarrollos)',
        'contratistas' => 'Contratistas',
        'maquinaria' => 'Maquinaria',
        'inventario' => 'Inventario',
        'sistema' => 'Sistema',
    ];

    public static function eventos(): array
    {
        $admin = ['Administrador'];
        $adminPm = ['Administrador', 'PM'];

        return [
            // ---------------- Inmediatos ----------------
            'tarea.asignada' => [
                'nombre' => 'Tarea asignada', 'modulo' => 'tareas', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'Te asignan una tarea (o le llega a tu rol): autorizar, cotizar, surtir, pagar o una tarea manual.',
                'titulo' => 'Nueva tarea: {titulo}',
                'cuerpo' => '{descripcion}',
                'variables' => ['titulo', 'descripcion', 'prioridad', 'vence', 'asigno'],
                'regla' => ['roles' => [], 'push' => true, 'email' => true, 'prioridad' => 'alta'],
            ],
            'tarea.comentario' => [
                'nombre' => 'Comentario en una tarea', 'modulo' => 'tareas', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'Alguien comenta una tarea que tienes asignada o que creaste.',
                'titulo' => '{usuario} comentó: {titulo}',
                'cuerpo' => '{comentario}',
                'variables' => ['titulo', 'usuario', 'comentario'],
                'regla' => ['roles' => [], 'push' => true],
            ],
            'tarea.completada' => [
                'nombre' => 'Tarea completada', 'modulo' => 'tareas', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Completan una tarea que tú creaste.',
                'titulo' => '{usuario} completó: {titulo}',
                'cuerpo' => '{comentario}',
                'variables' => ['titulo', 'usuario', 'comentario'],
                'regla' => ['roles' => []],
            ],
            'licitacion.estado' => [
                'nombre' => 'Cambio de estado de licitación', 'modulo' => 'ventas', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'Una licitación pasa a Adjudicada, No adjudicada, Por vencer, etc.',
                'titulo' => 'Licitación {folio}: {estado}',
                'cuerpo' => '{nombre} · {cliente} · {monto}',
                'variables' => ['folio', 'estado', 'nombre', 'cliente', 'monto'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'factura.timbrada' => [
                'nombre' => 'Factura timbrada', 'modulo' => 'facturacion', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se timbra una factura de cliente.',
                'titulo' => 'Factura {folio} timbrada',
                'cuerpo' => '{cliente} · {total}',
                'variables' => ['folio', 'cliente', 'total', 'proyecto'],
                'regla' => ['roles' => $admin],
            ],
            'factura.cancelada' => [
                'nombre' => 'Factura cancelada', 'modulo' => 'facturacion', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'Se cancela una factura ante el SAT.',
                'titulo' => 'Factura {folio} cancelada',
                'cuerpo' => '{cliente} · {total}',
                'variables' => ['folio', 'cliente', 'total', 'proyecto'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'deposito.registrado' => [
                'nombre' => 'Depósito registrado', 'modulo' => 'tesoreria', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se registra un depósito (ingreso) en una cuenta bancaria.',
                'titulo' => 'Depósito {folio} por {monto}',
                'cuerpo' => '{concepto} · {proyecto}',
                'variables' => ['folio', 'monto', 'concepto', 'proyecto', 'fecha'],
                'regla' => ['roles' => $admin],
            ],
            'pago.programado' => [
                'nombre' => 'Pago programado', 'modulo' => 'tesoreria', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'Se crea una programación de pago a proveedor.',
                'titulo' => 'Pago programado {folio}: {monto}',
                'cuerpo' => '{proveedor} · se pagará el {fecha} · {descripcion}',
                'variables' => ['folio', 'monto', 'proveedor', 'fecha', 'descripcion', 'proyecto'],
                'regla' => ['roles' => $admin],
            ],
            'bitacora.incidencia' => [
                'nombre' => 'Incidencia en bitácora de obra', 'modulo' => 'obra', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'Se registra una incidencia en la bitácora de un proyecto. Avisa también al responsable del proyecto.',
                'titulo' => 'Incidencia en {proyecto}',
                'cuerpo' => '{tipo} · prioridad {prioridad}: {titulo}',
                'variables' => ['proyecto', 'tipo', 'prioridad', 'titulo'],
                'regla' => ['roles' => $adminPm, 'push' => true, 'prioridad' => 'alta'],
            ],
            'remate.adquirido' => [
                'nombre' => 'Remate adquirido', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se gana una subasta o se compra un remate: se crean su proyecto de remodelación y su inmueble.',
                'titulo' => 'Remate adquirido: {titulo}',
                'cuerpo' => '{folio} por {monto}. Proyecto de remodelación {proyecto}.',
                'variables' => ['folio', 'titulo', 'monto', 'proyecto'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'remate.vendido' => [
                'nombre' => 'Remate vendido', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se vende una casa de remate: precio, utilidad y margen reales.',
                'titulo' => 'Remate vendido: {titulo}',
                'cuerpo' => '{folio} en {precio}. Utilidad {utilidad} ({margen}).',
                'variables' => ['folio', 'titulo', 'precio', 'utilidad', 'margen'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'venta.apartado' => [
                'nombre' => 'Inmueble apartado', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se aparta una casa, lote o departamento para un comprador.',
                'titulo' => 'Apartado: {inmueble}',
                'cuerpo' => '{folio} para {comprador} en {precio}. Vence el {vence}.',
                'variables' => ['folio', 'inmueble', 'comprador', 'precio', 'vence'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'venta.cobro' => [
                'nombre' => 'Cobro de venta de inmueble', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se registra un pago de un comprador (apartado, enganche, mensualidad o crédito).',
                'titulo' => 'Cobro {monto}: {comprador}',
                'cuerpo' => '{folio} · {inmueble}. Saldo pendiente {saldo}.',
                'variables' => ['folio', 'monto', 'comprador', 'inmueble', 'saldo'],
                'regla' => ['roles' => $admin],
            ],
            'venta.cancelada' => [
                'nombre' => 'Venta de inmueble cancelada', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'Se cancela una venta o vence un apartado: el inmueble vuelve a estar disponible.',
                'titulo' => 'Venta cancelada: {inmueble}',
                'cuerpo' => '{folio}: {motivo}',
                'variables' => ['folio', 'inmueble', 'motivo'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'renta.contrato_firmado' => [
                'nombre' => 'Contrato de renta firmado', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se firma un contrato de arrendamiento: el inmueble queda rentado.',
                'titulo' => 'Rentado: {inmueble}',
                'cuerpo' => '{folio} con {inquilino} por {renta} al mes, del {inicio} al {fin}.',
                'variables' => ['folio', 'inmueble', 'inquilino', 'renta', 'inicio', 'fin'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'renta.contrato_terminado' => [
                'nombre' => 'Contrato de renta terminado', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'Termina un contrato de arrendamiento: el inmueble vuelve a estar disponible para renta.',
                'titulo' => 'Contrato terminado: {inmueble}',
                'cuerpo' => '{folio} con {inquilino}: {motivo}.',
                'variables' => ['folio', 'inmueble', 'inquilino', 'motivo'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'renta.cobro' => [
                'nombre' => 'Cobro de renta', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Se registra un cobro de un contrato de arrendamiento (renta, depósito o cargos).',
                'titulo' => 'Cobro de renta: {inmueble}',
                'cuerpo' => '{recibo} por {monto} de {inquilino} ({folio}). Saldo vencido: {saldo}.',
                'variables' => ['folio', 'recibo', 'monto', 'inquilino', 'inmueble', 'saldo'],
                'regla' => ['roles' => $admin, 'push' => false],
            ],
            'renta.incidencia' => [
                'nombre' => 'Incidencia en inmueble rentado', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'Se reporta una incidencia de mantenimiento en un inmueble rentado.',
                'titulo' => 'Incidencia {prioridad}: {inmueble}',
                'cuerpo' => '{categoria} ({folio}, {inquilino}): {descripcion}',
                'variables' => ['folio', 'inmueble', 'inquilino', 'categoria', 'prioridad', 'descripcion'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'desarrollo.vivienda_terminada' => [
                'nombre' => 'Vivienda terminada', 'modulo' => 'inmobiliario', 'tipo' => 'inmediato', 'nivel' => 'success',
                'descripcion' => 'Una casa de un desarrollo llega al 100 % de obra: queda lista para venta o entrega.',
                'titulo' => 'Vivienda terminada: {inmueble}',
                'cuerpo' => '{desarrollo}. Estatus: {estatus}.',
                'variables' => ['inmueble', 'desarrollo', 'estatus'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'calidad.no_conformidad' => [
                'nombre' => 'No conformidad de calidad', 'modulo' => 'obra', 'tipo' => 'inmediato', 'nivel' => 'danger',
                'descripcion' => 'Se levanta una no conformidad. Avisa al responsable asignado y al del proyecto.',
                'titulo' => 'No conformidad {folio} en {proyecto}',
                'cuerpo' => 'Gravedad {gravedad} · límite {fecha_limite}: {descripcion}',
                'variables' => ['folio', 'proyecto', 'gravedad', 'fecha_limite', 'descripcion'],
                'regla' => ['roles' => $adminPm, 'push' => true, 'email' => true, 'prioridad' => 'alta'],
            ],
            'contratista.alerta' => [
                'nombre' => 'Alerta de contratista', 'modulo' => 'contratistas', 'tipo' => 'inmediato', 'nivel' => 'warning',
                'descripcion' => 'El módulo de contratistas genera una alerta (pagos, avances, documentos).',
                'titulo' => 'Contratista: {titulo}',
                'cuerpo' => '{contratista} · {descripcion}',
                'variables' => ['titulo', 'contratista', 'descripcion', 'nivel'],
                'regla' => ['roles' => $adminPm],
            ],

            // ---------------- Diarios (8:00) ----------------
            'factura.por_vencer' => [
                'nombre' => 'Factura por vencer', 'modulo' => 'facturacion', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Factura de cliente con saldo que vence en 7 o en 3 días.',
                'titulo' => 'Factura {folio} vence en {dias} días',
                'cuerpo' => '{cliente} · saldo {saldo} · vence el {vence}',
                'variables' => ['folio', 'cliente', 'saldo', 'vence', 'dias'],
                'regla' => ['roles' => $admin, 'email' => true],
            ],
            'factura.vencida' => [
                'nombre' => 'Factura vencida', 'modulo' => 'facturacion', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Factura de cliente con saldo y vencida. Se avisa al vencer y luego una vez por semana.',
                'titulo' => 'Factura {folio} vencida hace {dias} días',
                'cuerpo' => '{cliente} · saldo {saldo} · venció el {vence}',
                'variables' => ['folio', 'cliente', 'saldo', 'vence', 'dias'],
                'regla' => ['roles' => $admin, 'email' => true],
            ],
            'cxp.por_vencer' => [
                'nombre' => 'Factura de proveedor por vencer', 'modulo' => 'tesoreria', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Factura de proveedor con saldo que vence en los próximos 3 días.',
                'titulo' => 'Pagar factura {folio} de {proveedor}',
                'cuerpo' => 'Saldo {saldo} · vence el {vence}',
                'variables' => ['folio', 'proveedor', 'saldo', 'vence', 'dias'],
                'regla' => ['roles' => $admin],
            ],
            'pago.programado_hoy' => [
                'nombre' => 'Pagos programados del día', 'modulo' => 'tesoreria', 'tipo' => 'diario', 'nivel' => 'info',
                'descripcion' => 'Pagos programados con fecha de hoy que siguen pendientes.',
                'titulo' => 'Hoy: pago {folio} por {monto}',
                'cuerpo' => '{proveedor} · {descripcion}',
                'variables' => ['folio', 'monto', 'proveedor', 'descripcion'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'licitacion.cierre_proximo' => [
                'nombre' => 'Licitación por cerrar', 'modulo' => 'ventas', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Licitación activa cuya fecha de cierre es en 3 días o menos.',
                'titulo' => 'Licitación {folio} cierra {cuando}',
                'cuerpo' => '{nombre} · {cliente} · {monto}',
                'variables' => ['folio', 'nombre', 'cliente', 'monto', 'cuando', 'cierre'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'licitacion.evento_proximo' => [
                'nombre' => 'Evento de licitación próximo', 'modulo' => 'ventas', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Visita al sitio, junta de aclaraciones, presentación, fallo o firma de una licitación en los próximos 2 días.',
                'titulo' => '{evento} de {folio} {cuando}',
                'cuerpo' => '{nombre} · {fecha}{lugar}',
                'variables' => ['folio', 'nombre', 'evento', 'fecha', 'lugar', 'cuando'],
                'regla' => ['roles' => $admin, 'push' => true],
            ],
            'licitacion.garantia_por_vencer' => [
                'nombre' => 'Garantía de licitación por vencer', 'modulo' => 'ventas', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Fianza o garantía vigente (seriedad, anticipo, cumplimiento, vicios ocultos) que vence en 15 días o menos.',
                'titulo' => 'Garantía de {tipo} de {folio} vence {cuando}',
                'cuerpo' => '{emisor} {numero} · {monto} · vence {vigencia}',
                'variables' => ['folio', 'tipo', 'emisor', 'numero', 'monto', 'vigencia', 'cuando'],
                'regla' => ['roles' => $admin],
            ],
            'maquinaria.mantenimiento_proximo' => [
                'nombre' => 'Mantenimiento de maquinaria próximo', 'modulo' => 'maquinaria', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Equipo con servicio programado en los próximos 7 días o mantenimiento pendiente por iniciar.',
                'titulo' => 'Mantenimiento: {equipo}',
                'cuerpo' => '{detalle} · {fecha}',
                'variables' => ['equipo', 'detalle', 'fecha'],
                'regla' => ['roles' => $adminPm],
            ],
            'inventario.stock_bajo' => [
                'nombre' => 'Stock bajo', 'modulo' => 'inventario', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Artículos de un proyecto en o por debajo de su cantidad mínima (un aviso por proyecto, semanal).',
                'titulo' => '{cantidad} artículo(s) con stock bajo en {proyecto}',
                'cuerpo' => '{articulos}',
                'variables' => ['cantidad', 'proyecto', 'articulos'],
                'regla' => ['roles' => $adminPm],
            ],
            'proyecto.creado' => [
                'nombre' => 'Proyecto nuevo', 'modulo' => 'obra', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'Se da de alta (o se activa un borrador de) un proyecto. Avisa también al responsable y al equipo.',
                'titulo' => 'Nuevo proyecto {codigo}: {proyecto}',
                'cuerpo' => 'Cliente {cliente} · responsable {responsable} · del {inicio} al {fin} · presupuesto {presupuesto}',
                'variables' => ['codigo', 'proyecto', 'cliente', 'responsable', 'inicio', 'fin', 'presupuesto'],
                'regla' => ['roles' => $adminPm, 'push' => true],
            ],
            'proyecto.atrasado' => [
                'nombre' => 'Proyecto atrasado', 'modulo' => 'obra', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Proyecto activo cuya fecha de fin ya pasó (aviso semanal). Incluye al responsable del proyecto.',
                'titulo' => 'Proyecto {proyecto} atrasado {dias} días',
                'cuerpo' => 'Fecha fin {fecha_fin} · estado {estado}',
                'variables' => ['proyecto', 'dias', 'fecha_fin', 'estado'],
                'regla' => ['roles' => $adminPm],
            ],
            'proyecto.sobre_presupuesto' => [
                'nombre' => 'Proyecto sobre presupuesto', 'modulo' => 'obra', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'El costo acumulado del proyecto supera su presupuesto (aviso mensual).',
                'titulo' => '{proyecto} supera su presupuesto en {porcentaje}',
                'cuerpo' => 'Costo {costo} vs presupuesto {presupuesto}',
                'variables' => ['proyecto', 'porcentaje', 'costo', 'presupuesto'],
                'regla' => ['roles' => $adminPm, 'email' => true, 'prioridad' => 'alta'],
            ],
            'contratista.documento_por_vencer' => [
                'nombre' => 'Documento de contratista por vencer', 'modulo' => 'contratistas', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Documento de un contratista (IMSS, póliza, licencia…) que vence en 15 días o menos.',
                'titulo' => 'Vence {documento} de {contratista}',
                'cuerpo' => 'Vence el {vence} ({dias} días)',
                'variables' => ['documento', 'contratista', 'vence', 'dias'],
                'regla' => ['roles' => $adminPm],
            ],
            'contratista.cumplimiento_pendiente' => [
                'nombre' => 'Contratista no está al corriente', 'modulo' => 'contratistas', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Contratista con trabajo en curso al que le falta o se le venció un requisito (REPSE, opinión 32-D/IMSS/Infonavit, cuotas, ICSOE/SISUB, SIROC); sus pagos quedan bloqueados.',
                'titulo' => '{contratista} no está al corriente',
                'cuerpo' => '{pendientes}',
                'variables' => ['contratista', 'pendientes', 'total'],
                'regla' => ['roles' => $adminPm],
            ],
            'contratista.portal' => [
                'nombre' => 'Movimiento del contratista en su portal', 'modulo' => 'contratistas', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'El contratista capturó una estimación, cargó una factura o un documento de cumplimiento, respondió una orden de trabajo o escribió en la bitácora desde su portal.',
                'titulo' => '{contratista}: {accion}',
                'cuerpo' => '{detalle}',
                'variables' => ['contratista', 'accion', 'detalle'],
                'regla' => ['roles' => $adminPm],
            ],
            'tesoreria.saldo_negativo' => [
                'nombre' => 'Cuenta bancaria en negativo', 'modulo' => 'tesoreria', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Una cuenta bancaria tiene saldo actual negativo.',
                'titulo' => 'Saldo negativo en {cuenta}',
                'cuerpo' => 'Saldo actual {saldo}',
                'variables' => ['cuenta', 'saldo'],
                'regla' => ['roles' => $admin, 'push' => true, 'email' => true, 'prioridad' => 'alta'],
            ],

            'tarea.por_vencer' => [
                'nombre' => 'Tarea por vencer', 'modulo' => 'tareas', 'tipo' => 'diario', 'nivel' => 'warning',
                'descripcion' => 'Tareas abiertas que vencen hoy o mañana (al responsable o a su rol).',
                'titulo' => '{cantidad} tarea(s) vencen {cuando}',
                'cuerpo' => '{tareas}',
                'variables' => ['cantidad', 'cuando', 'tareas'],
                'regla' => ['roles' => [], 'push' => true],
            ],
            'tarea.vencida' => [
                'nombre' => 'Tareas vencidas', 'modulo' => 'tareas', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Resumen diario de tus tareas abiertas que ya vencieron.',
                'titulo' => 'Tienes {cantidad} tarea(s) vencida(s)',
                'cuerpo' => '{tareas}',
                'variables' => ['cantidad', 'tareas'],
                'regla' => ['roles' => [], 'push' => true, 'email' => true],
            ],
            'tarea.escalada' => [
                'nombre' => 'Tareas vencidas del equipo (escalamiento)', 'modulo' => 'tareas', 'tipo' => 'diario', 'nivel' => 'danger',
                'descripcion' => 'Tareas con 3 días o más de vencidas, para quien supervisa (aviso semanal por tarea).',
                'titulo' => '{cantidad} tarea(s) con más de {dias} días de retraso',
                'cuerpo' => '{tareas}',
                'variables' => ['cantidad', 'dias', 'tareas'],
                'regla' => ['roles' => ['Administrador'], 'email' => true, 'prioridad' => 'alta'],
            ],

            // ---------------- Sistema ----------------
            'sistema.prueba' => [
                'nombre' => 'Notificación de prueba', 'modulo' => 'sistema', 'tipo' => 'inmediato', 'nivel' => 'info',
                'descripcion' => 'El botón de prueba de la campana. Solo llega a quien la pide.',
                'titulo' => 'Notificación de prueba',
                'cuerpo' => 'Si ves esto, las notificaciones llegan a tu campana{canales}.',
                'variables' => ['canales'],
                'regla' => ['roles' => [], 'push' => true],
            ],
        ];
    }

    public static function evento(string $clave): ?array
    {
        return self::eventos()[$clave] ?? null;
    }
}

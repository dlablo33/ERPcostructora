<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\RH\RolController;
use App\Http\Controllers\RH\PuestoController;
use App\Http\Controllers\RH\AreaController;
use App\Http\Controllers\RH\PlantillaController;
use App\Http\Controllers\RH\IncidenciaController;
use App\Http\Controllers\InventarioProyectoController;
use App\Http\Controllers\RH\CatTipoIncidenciaController;
use App\Http\Controllers\RH\AsistenciaController;
use App\Http\Controllers\RH\UserController;
use App\Http\Controllers\JustificacionPermisoController;
use App\Http\Controllers\ListaAsistenciaController;
use App\Http\Controllers\ControlHorariosController;
use App\Http\Controllers\NominaController;
use App\Http\Controllers\PrestamoController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\FiniquitoController;
use App\Http\Controllers\TablaSueldoController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\MonedaController;
use App\Http\Controllers\TipoCambioController;
use App\Http\Controllers\BancoController;
use App\Http\Controllers\CuentaBancariaController;
use App\Http\Controllers\MetodoPagoController;
use App\Http\Controllers\TipoIngresoController;
use App\Http\Controllers\TipoEgresoController;
use App\Http\Controllers\CategoriaGastoController;
use App\Http\Controllers\MovimientoBancarioController;
use App\Http\Controllers\CuentaContableController;
use App\Http\Controllers\DepositoController;
use App\Http\Controllers\ChequeTransferenciaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\TraspasoController;
use App\Http\Controllers\FlujoDineroController;
use App\Http\Controllers\FlujoMensualController;
use App\Http\Controllers\PresupuestoProyectoController;
use App\Http\Controllers\EstimacionesPartidaController;
use App\Models\Proyecto;
use App\Models\ProyectoPartida;
use App\Http\Controllers\RequisicionController;
use App\Http\Controllers\FamiliaController;
use App\Http\Controllers\RequisicionMaterialController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\TraspasoAlmacenController;
use App\Http\Controllers\AutorizacionRequisicionController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\CompraRecepcionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HitoController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\Facturacion\DatosGeneralesController;
use App\Http\Controllers\Facturacion\FacturaController;
use App\Http\Controllers\Facturacion\ReporteFacturasController;
use App\Http\Controllers\Facturacion\TimbradoController;
use App\Http\Controllers\ContrareciboController;
use App\Http\Controllers\FactorajeController;
use App\Http\Controllers\CuentasPorCobrarController;
use App\Http\Controllers\CuentasPorPagarController;
use App\Http\Controllers\FacturaProveedorController;
use App\Http\Controllers\GastoFijoController;
use App\Http\Controllers\ConciliacionBancariaController;
use App\Http\Controllers\EstadoResultadosController;
use App\Http\Controllers\BalanceGeneralController;
use App\Http\Controllers\BalanzaComprobacionController;
use App\Http\Controllers\FlujoEfectivoController;
use App\Http\Controllers\EstadoResultadosUnidadController;
use App\Http\Controllers\PolizaContableController;
use App\Http\Controllers\PolizaController;
use App\Http\Controllers\LicitacionController;
use App\Http\Controllers\APUController;
use App\Http\Controllers\CostoDirectoController;
use App\Http\Controllers\CostoIndirectoController;
use App\Http\Controllers\ReporteFotograficoController;
use App\Http\Controllers\AsignacionPersonalController;
use App\Http\Controllers\AsistenciaCuadrillaController;
use App\Http\Controllers\MaquinariaController;
use App\Http\Controllers\DesviacionesController;   
use App\Http\Controllers\EvidenciaController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\RH\ReciboNominaController;
use App\Http\Controllers\ContratistaController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Api\PushController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\PrepagoController;
use App\Http\Controllers\CreditoController;
use App\Http\Controllers\AnticipoController;
use App\Http\Controllers\PresupuestoMensualController;
use App\Http\Controllers\Facturacion\PendienteFacturacionController;
use App\Http\Controllers\AlmacenController;   
use App\Http\Controllers\CalidadController;
use App\Http\Controllers\ReasignacionGastosController;

// ============================================
// RUTAS PÚBLICAS
// ============================================

Route::get('/home', function () {
    return view('home');
})->middleware(['auth'])->name('home');

// ========== PERFIL DE USUARIO ==========
Route::prefix('profile')->middleware(['auth'])->group(function () {
    Route::get('/', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::put('/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences.update');
    Route::get('/notifications', [ProfileController::class, 'getNotifications'])->name('profile.notifications');
    Route::put('/notifications/{id}/read', [ProfileController::class, 'markNotificationRead'])->name('profile.notifications.read');
    Route::put('/notifications/read-all', [ProfileController::class, 'markAllNotificationsRead'])->name('profile.notifications.read-all');
    Route::delete('/notifications/{id}', [ProfileController::class, 'dismissNotification'])->name('profile.notifications.dismiss');
    Route::get('/sessions', [ProfileController::class, 'getSessions'])->name('profile.sessions');
    Route::delete('/sessions/{id}', [ProfileController::class, 'terminateSession'])->name('profile.sessions.terminate');
    Route::delete('/sessions/terminate-all', [ProfileController::class, 'terminateAllSessions'])->name('profile.sessions.terminate-all');
    Route::get('/api-tokens', [ProfileController::class, 'getApiTokens'])->name('profile.api-tokens');
    Route::post('/api-tokens', [ProfileController::class, 'createApiToken'])->name('profile.api-tokens.create');
    Route::delete('/api-tokens/{id}', [ProfileController::class, 'revokeApiToken'])->name('profile.api-tokens.revoke');
    Route::get('/activity', [ProfileController::class, 'getActivity'])->name('profile.activity');
    Route::get('/projects', [ProfileController::class, 'getProjects'])->name('profile.projects');
    Route::get('/tasks', [ProfileController::class, 'getTasks'])->name('profile.tasks');
});

// ============================================
// RUTAS PARA SOPORTE TÉCNICO
// ============================================
Route::middleware(['auth'])->prefix('soporte')->name('soporte.')->group(function () {
    Route::get('/', [App\Http\Controllers\SoporteController::class, 'index'])->name('index');
    Route::get('/faq', [App\Http\Controllers\SoporteController::class, 'faq'])->name('faq');
    Route::get('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [App\Http\Controllers\ClienteTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{id}', [App\Http\Controllers\ClienteTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/comment', [App\Http\Controllers\ClienteTicketController::class, 'addComment'])->name('tickets.comment');
});

// ============================================
// RUTAS CON AUTENTICACIÓN
// ============================================
Route::middleware('auth')->group(function () {

    Route::get('/api/proyectos', function() {
        $proyectos = Proyecto::where('status', 'activo')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'cliente_nombre', 'fecha_inicio', 'fecha_fin', 'ubicacion']);
        return response()->json(['success' => true, 'data' => $proyectos]);
    });

    Route::get('/api/unidades', [PresupuestoProyectoController::class, 'getUnidades']);
    Route::get('/api/categorias', [PresupuestoProyectoController::class, 'getCategorias']);

    Route::get('/api/proyectos/{proyecto}/presupuesto', [PresupuestoProyectoController::class, 'getPresupuesto']);
    Route::get('/api/proyectos/{proyecto}/partidas', [PresupuestoProyectoController::class, 'getPartidas']);
    Route::get('/api/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'getPartida']);
    Route::post('/api/proyectos/{proyecto}/partidas', [PresupuestoProyectoController::class, 'storePartida']);
    Route::put('/api/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'updatePartida']);
    Route::delete('/api/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'destroyPartida']);
    Route::get('/api/proyectos/{proyecto}/resumen-seccion', [PresupuestoProyectoController::class, 'getResumenPorSeccion']);
    Route::get('/api/proyectos/{proyecto}/exportar-excel', [PresupuestoProyectoController::class, 'exportarExcel']);
    Route::get('/api/proyectos/{proyecto}/partidas-por-seccion/{seccion}', [PresupuestoProyectoController::class, 'getPartidasPorSeccion']);

    Route::prefix('estimaciones')->name('estimaciones.')->group(function () {
        Route::get('/', [EstimacionesPartidaController::class, 'index'])->name('index');
        Route::get('/api/resumen', [EstimacionesPartidaController::class, 'getResumen']);
        Route::get('/api/detalle', [EstimacionesPartidaController::class, 'getDetalle']);
        Route::get('/api/proyectos', [EstimacionesPartidaController::class, 'getProyectos']);
        Route::get('/api/partidas/{proyectoId}', [EstimacionesPartidaController::class, 'getPartidasPorProyecto']);
        Route::get('/api/pendientes-facturar/{proyectoId}', [EstimacionesPartidaController::class, 'getPendientesFacturar'])->name('pendientes-facturar');
        Route::get('/api/historial/{partidaId}', [EstimacionesPartidaController::class, 'getHistorialPartida']);
        Route::get('/exportar', [EstimacionesPartidaController::class, 'exportarResumen']);
        Route::get('/api/{id}', [EstimacionesPartidaController::class, 'show']);
        Route::post('/api', [EstimacionesPartidaController::class, 'store']);
        Route::put('/api/{id}', [EstimacionesPartidaController::class, 'update']);
        Route::delete('/api/{id}', [EstimacionesPartidaController::class, 'destroy']);
    });
});

// ============================================
// WORKFLOW
// ============================================
Route::middleware('auth')->prefix('workflow')->name('workflow.')->group(function () {
    Route::get('/tareas', [WorkflowController::class, 'index'])->name('tareas.index');
    Route::get('/tareas/{id}', [WorkflowController::class, 'show'])->name('tareas.show');
    Route::post('/tareas/{id}/complete', [WorkflowController::class, 'complete'])->name('tareas.complete');
    Route::post('/tareas/{id}/start', [WorkflowController::class, 'start'])->name('tareas.start');
    Route::put('/tareas/{id}/reassign', [WorkflowController::class, 'reassign'])->name('tareas.reassign');
    Route::put('/tareas/{id}/priority', [WorkflowController::class, 'updatePriority'])->name('tareas.priority');
    Route::delete('/tareas/{id}', [WorkflowController::class, 'destroy'])->name('tareas.destroy');
    Route::post('/tareas', [WorkflowController::class, 'store'])->name('tareas.store');
    Route::put('/tareas/{id}', [WorkflowController::class, 'update'])->name('tareas.update')->where('id', '[0-9]+');
    Route::post('/tareas/{id}/reabrir', [WorkflowController::class, 'reabrir'])->name('tareas.reabrir')->where('id', '[0-9]+');
    Route::post('/tareas/{id}/tomar', [WorkflowController::class, 'tomar'])->name('tareas.tomar')->where('id', '[0-9]+');
    Route::post('/tareas/{id}/comentarios', [WorkflowController::class, 'comentar'])->name('tareas.comentar')->where('id', '[0-9]+');
    Route::get('/api/tareas', [WorkflowController::class, 'listado'])->name('api.tareas');
    Route::get('/api/tareas/productividad', [WorkflowController::class, 'productividad'])->name('api.tareas.productividad');
    Route::post('/{id}/approve', [WorkflowController::class, 'approve'])->name('approve');
    Route::post('/{id}/reject', [WorkflowController::class, 'reject'])->name('reject');
    Route::get('/{id}/history', [WorkflowController::class, 'history'])->name('history');
    Route::get('/api/tasks', [WorkflowController::class, 'getTasksJson'])->name('api.tasks');
    Route::get('/api/tasks/filtered', [WorkflowController::class, 'getFilteredTasks'])->name('api.tasks.filtered');
    Route::get('/api/pending-count', [WorkflowController::class, 'getPendingCount'])->name('api.pending-count');
    Route::get('/api/users', [WorkflowController::class, 'getAvailableUsers'])->name('api.users');
});

Route::middleware('auth')->get('/tareas', [WorkflowController::class, 'index'])->name('tareas.index');

// ============================================
// GRUPO BI
// ============================================
Route::prefix('bi')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('bi.dashboard');
    Route::get('/licitaciones', function () { return view('bi.dashboard.licitaciones'); })->name('bi.licitaciones');
    // Análisis de licitaciones (fase 4): embudo, éxito, competencia, margen contra el ganador, cartera de contratos
    Route::middleware('auth')->prefix('licitaciones/analisis')->controller(\App\Http\Controllers\LicitacionesBiController::class)->group(function () {
        Route::get('/', 'vista')->name('bi.licitaciones.analisis');
        Route::get('/datos', 'datos')->name('bi.licitaciones.analisis.datos');
        Route::get('/excel', 'excel')->name('bi.licitaciones.analisis.excel');
    });
    Route::get('/finanzas', function () { return view('bi.dashboard.finanzas'); })->name('bi.finanzas');
    Route::get('/papeline', [App\Http\Controllers\PipelineVentasController::class, 'index'])->middleware('auth')->name('ventas.papeline');
    Route::get('/papeline/data', [App\Http\Controllers\PipelineVentasController::class, 'data'])->middleware('auth')->name('ventas.papeline.data');
    Route::get('/papeline/excel', [App\Http\Controllers\PipelineVentasController::class, 'excel'])->middleware('auth')->name('ventas.papeline.excel');
    Route::get('/propuestas', function () { return view('bi.ventas.propuestas'); })->name('ventas.propuestas');
    Route::get('/analisis', function () { return view('bi.ventas.analisis'); })->name('ventas.analisis');
    Route::get('/seguimientofacturacion', [App\Http\Controllers\SeguimientoFacturacionController::class, 'index'])->middleware('auth')->name('facturacion.seguimiento');
    Route::get('/seguimientofacturacion/data', [App\Http\Controllers\SeguimientoFacturacionController::class, 'data'])->middleware('auth')->name('facturacion.seguimiento.data');
    Route::get('/seguimientofacturacion/excel', [App\Http\Controllers\SeguimientoFacturacionController::class, 'excel'])->middleware('auth')->name('facturacion.seguimiento.excel');
    Route::get('/seguimientofacturacion/pdf', [App\Http\Controllers\SeguimientoFacturacionController::class, 'pdf'])->middleware('auth')->name('facturacion.seguimiento.pdf');
    Route::get('/pendientefacturacion', function () { return view('bi.facturacion.pendiente'); })->name('facturacion.pendiente');
    Route::get('/facturacion', function () { return view('bi.facturacion.facturacion'); })->name('facturacion.facturacion');
    Route::get('/historial', [App\Http\Controllers\HistorialPagosController::class, 'index'])->middleware('auth')->name('cobranza.historial');
    Route::get('/historial/data', [App\Http\Controllers\HistorialPagosController::class, 'data'])->middleware('auth')->name('cobranza.historial.data');
    Route::get('/proyecciones', [App\Http\Controllers\ProyeccionFlujoController::class, 'index'])->middleware('auth')->name('cobranza.proyecciones');
    Route::get('/proyecciones/data', [App\Http\Controllers\ProyeccionFlujoController::class, 'data'])->middleware('auth')->name('cobranza.proyecciones.data');
});

Route::middleware(['auth'])->prefix('api/ventas')->group(function () {
    Route::get('/analisis',  [FacturaController::class, 'getAnalisisVentas'])->name('api.ventas.analisis');
    Route::get('/analisis/exportar', [FacturaController::class, 'exportarAnalisisVentas'])->name('api.ventas.analisis.export');
});

// ============================================================
// BI FINANZAS - Dashboard (NUEVO)
// ============================================================
Route::middleware(['auth'])->prefix('api/bi-finanzas')->group(function () {
    Route::get('/data',     [DashboardController::class, 'getDashboardFinanzas'])->name('api.bi-finanzas.data');
    Route::get('/exportar', [DashboardController::class, 'exportarFinanzas'])->name('api.bi-finanzas.export');
});

// ============================================
// GRUPO ADMINISTRACIÓN
// ============================================
Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/facturacion', function () { return view('administracion.facturacion.facturacion'); })->name('admin.facturacion');
    Route::get('/cuentasporcobrar', [CuentasPorCobrarController::class, 'saldos'])->name('admin.saldos');
    Route::get('/cuentasporpagar', [CuentasPorPagarController::class, 'index'])->name('admin.pagos');
    Route::get('/cfdi', function () { return view('administracion.facturacion.cfdi'); })->name('admin.cfdi');
    Route::get('/notadecredito', function () { return view('administracion.facturacion.nota'); })->name('admin.nota');
    Route::get('/bitacora', function () { return view('administracion.facturacion.bitacora', [
        'tiposIncidencia' => App\Models\CatalogoAdministracion::opciones('incidencia'),
    ]); })->name('admin.bitacora');
    Route::get('/comiciones', function () { return view('administracion.facturacion.comiciones'); })->name('admin.comiciones');
    Route::get('/contrarecibo', function () { return view('administracion.facturacion.contrarecibo'); })->name('admin.contrarecibo');
    Route::get('/factoraje', function () { return view('administracion.facturacion.factoraje'); })->name('admin.factoraje');
    Route::get('/notadeventas', function () { return view('administracion.facturacion.ventas'); })->name('admin.ventas');
    Route::get('/conciliacion', function () { return view('administracion.tesoreria.conciliacion'); })->name('tesoreria.conciliacion');
    Route::get('/api/categorias-por-tipo-egreso/{tipoEgresoId}', [PagoController::class, 'getCategoriasPorTipoEgreso']);

    Route::get('/facturacionproveedores', [FacturaProveedorController::class, 'index'])->name('presupuestos.facturacion');
    Route::get('/facturacionproveedores/data', [FacturaProveedorController::class, 'getData']);
    Route::post('/facturacionproveedores', [FacturaProveedorController::class, 'store']);
    Route::get('/facturacionproveedores/{id}', [FacturaProveedorController::class, 'show']);
    Route::delete('/facturacionproveedores/{id}', [FacturaProveedorController::class, 'destroy']);

    Route::get('/proveedores-lista', [FacturaProveedorController::class, 'getProveedores']);
    Route::post('/proveedores-guardar', [FacturaProveedorController::class, 'storeProveedor']);

    Route::get('/gastosfijos/data', [GastoFijoController::class, 'getData']);
    Route::post('/gastosfijos', [GastoFijoController::class, 'store']);
    Route::get('/gastosfijos/{id}', [GastoFijoController::class, 'show']);
    Route::put('/gastosfijos/{id}', [GastoFijoController::class, 'update']);
    Route::delete('/gastosfijos/{id}', [GastoFijoController::class, 'destroy']);

    Route::get('/conciliacion', [ConciliacionBancariaController::class, 'index'])->name('admin.conciliacion');
    Route::get('/conciliacion/movimientos', [ConciliacionBancariaController::class, 'getMovimientosSistema'])->name('admin.conciliacion.movimientos');
    Route::post('/conciliacion/upload', [ConciliacionBancariaController::class, 'uploadExcel'])->name('admin.conciliacion.upload');
    Route::post('/conciliacion/guardar', [ConciliacionBancariaController::class, 'guardarConciliacion'])->name('admin.conciliacion.guardar');
    Route::get('/conciliacion/plantilla', [ConciliacionBancariaController::class, 'downloadTemplate'])->name('admin.conciliacion.template');
    Route::get('/conciliacion/lista', [ConciliacionBancariaController::class, 'getConciliaciones'])->name('admin.conciliacion.lista');
    Route::get('/conciliacion/detalle/{id}', [ConciliacionBancariaController::class, 'getDetalleConciliacion'])->name('admin.conciliacion.detalle');
    Route::delete('/conciliacion/{id}', [ConciliacionBancariaController::class, 'destroy'])->name('admin.conciliacion.delete');

    Route::get('/traspasos', [TraspasoController::class, 'index'])->name('traspasos.index');
    Route::get('/api/traspasos', [TraspasoController::class, 'getData']);
    Route::post('/api/traspasos', [TraspasoController::class, 'store']);
    Route::get('/api/traspasos/{id}', [TraspasoController::class, 'show']);
    Route::put('/api/traspasos/{id}', [TraspasoController::class, 'update']);
    Route::delete('/api/traspasos/{id}', [TraspasoController::class, 'destroy']);
    Route::post('/api/traspasos/{id}/aplicar', [TraspasoController::class, 'aplicar']);
    Route::get('/api/traspasos-estadisticas', [TraspasoController::class, 'getEstadisticas']);
    Route::get('/api/tipo-cambio', [TraspasoController::class, 'getTipoCambio']);

    Route::get('/flujos', [FlujoDineroController::class, 'index'])->name('tesoreria.flujos');
    Route::get('/api/flujo-dinero', [FlujoDineroController::class, 'getData']);
    Route::get('/api/flujo-dinero/semanas', [FlujoDineroController::class, 'getSemanas']);
    Route::get('/api/flujo-dinero/exportar-excel', [FlujoDineroController::class, 'exportarExcel']);

    Route::get('/flujo-mensual', [FlujoMensualController::class, 'index'])->name('tesoreria.flujo_mensual');
    Route::get('/api/flujo-mensual', [FlujoMensualController::class, 'getData']);
    Route::get('/api/flujo-mensual/exportar-excel', [FlujoMensualController::class, 'exportarExcel']);

    Route::get('/depositos', [DepositoController::class, 'index'])->name('depositos.index');
    Route::get('/api/depositos', [DepositoController::class, 'getData']);
    Route::post('/api/depositos', [DepositoController::class, 'store']);
    Route::get('/api/depositos/{id}', [DepositoController::class, 'show'])->where('id', '[0-9]+');
    Route::put('/api/depositos/{id}', [DepositoController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('/api/depositos/{id}', [DepositoController::class, 'destroy'])->where('id', '[0-9]+');
    Route::post('/api/depositos/{id}/aplicar', [DepositoController::class, 'aplicar'])->where('id', '[0-9]+');
    Route::get('/api/depositos/{id}/detalle', [DepositoController::class, 'detalle'])->where('id', '[0-9]+');
    Route::get('/api/depositos/{id}/pdf', [DepositoController::class, 'getDatosPDF'])->where('id', '[0-9]+');
    Route::get('/api/depositos/clientes/{clienteId}/facturas-pendientes', [DepositoController::class, 'getFacturasCliente'])->where('clienteId', '[0-9]+');

    Route::get('/api/cheques-transferencias', [ChequeTransferenciaController::class, 'getData']);
    Route::post('/api/cheques-transferencias', [ChequeTransferenciaController::class, 'store']);
    Route::get('/api/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'show']);
    Route::put('/api/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'update']);
    Route::delete('/api/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'destroy']);
    Route::post('/api/cheques-transferencias/{id}/aplicar', [ChequeTransferenciaController::class, 'aplicar']);
    Route::get('/test-datos', [ChequeTransferenciaController::class, 'test'])->name('test.datos');
    Route::get('/trasferencia', [ChequeTransferenciaController::class, 'index'])->name('tesoreria.trasferencia');

    Route::get('/conciliacion', [ConciliacionBancariaController::class, 'index'])->name('tesoreria.conciliacion');

    Route::get('/estadosdecuenta', function () { return view('administracion.tesoreria.estadosdecuenta'); })->name('tesoreria.estadosdecuenta');

    Route::get('/flujomensual', function () { return view('administracion.tesoreria.flujomensual'); })->name('tesoreria.flujomensual');
    Route::get('/flujos', function () { return view('administracion.tesoreria.flujos'); })->name('tesoreria.flujos');
    Route::get('/pagos', function () { return view('administracion.tesoreria.pagos'); })->name('tesoreria.pagos');
    Route::get('/gastosfijos', [GastoFijoController::class, 'index'])->name('presupuestos.gastos');
    Route::get('/presupuestomensual', function () { return view('administracion.presupuestos.mensual'); })->name('presupuestos.mensual');

    Route::get('/reasignacion',         [ReasignacionGastosController::class, 'index'])->name('presupuestos.reasignacion');
    Route::post('/reasignacion',        [ReasignacionGastosController::class, 'store'])->name('presupuestos.reasignacion.store');
    Route::put('/reasignacion/{id}',    [ReasignacionGastosController::class, 'update'])->name('presupuestos.reasignacion.update');
    Route::delete('/reasignacion/{id}', [ReasignacionGastosController::class, 'destroy'])->name('presupuestos.reasignacion.destroy');



    Route::get('/anticipo', function () { return view('administracion.operaciones.anticipo'); })->name('operaciones.anticipo');
    Route::get('/credito', function () { return view('administracion.operaciones.credito'); })->name('operaciones.credito');
    Route::get('/prepago', function () { return view('administracion.operaciones.prepago'); })->name('operaciones.prepago');
    Route::get('/cuentasavanzadas', [App\Http\Controllers\CatalogoAdministracionController::class, 'pantalla'])->name('cuentasavanzadas.cuentasavanzadas');
    Route::prefix('catalogos')->name('admin.catalogos.')->middleware('admin')->group(function () {
        Route::get('/', [App\Http\Controllers\CatalogoAdministracionController::class, 'pantalla'])->name('index');
        Route::get('/internos', [App\Http\Controllers\CatalogoAdministracionController::class, 'index'])->name('internos');
        Route::post('/internos/{grupo}', [App\Http\Controllers\CatalogoAdministracionController::class, 'store'])->name('store');
        Route::put('/internos/{opcion}', [App\Http\Controllers\CatalogoAdministracionController::class, 'update'])->name('update');
    });

    Route::get('/api/clientes/{clienteId}/facturas-pendientes', [ChequeTransferenciaController::class, 'getFacturasCliente'])->name('api.clientes.facturas-pendientes');
    Route::get('/api/codigos-sat', [ChequeTransferenciaController::class, 'getCodigosSat'])->name('api.codigos-sat');
    Route::get('/api/cheques-transferencias-estadisticas', [ChequeTransferenciaController::class, 'getEstadisticas'])->name('api.cheques-transferencias.estadisticas');
    Route::get('/api/clientes-lista', [ChequeTransferenciaController::class, 'getClientes'])->name('api.clientes.lista');

    Route::get('/api/proveedores/{proveedorId}/facturas-pendientes', [ChequeTransferenciaController::class, 'getFacturasProveedor'])->name('api.proveedores.facturas-pendientes');
    Route::get('/api/proveedores-lista', [ChequeTransferenciaController::class, 'getProveedores'])->name('api.proveedores.lista');
    Route::get('/api/pagos-proveedores-estadisticas', [ChequeTransferenciaController::class, 'getEstadisticas'])->name('api.pagos-proveedores.estadisticas');

    Route::get('/api/clientes/{clienteId}/facturas-pendientes', [DepositoController::class, 'getFacturasCliente'])->name('api.clientes.facturas-pendientes');

    Route::get('/programacion', [App\Http\Controllers\ProgramacionPagoController::class, 'index'])->name('tesoreria.programacion');
    Route::get('/programacion/data', [App\Http\Controllers\ProgramacionPagoController::class, 'getData']);
    Route::get('/programacion/excel', [App\Http\Controllers\ProgramacionPagoController::class, 'exportarExcel'])->name('tesoreria.programacion.excel');
    Route::post('/programacion', [App\Http\Controllers\ProgramacionPagoController::class, 'store']);
    Route::get('/programacion/{id}', [App\Http\Controllers\ProgramacionPagoController::class, 'show']);
    Route::put('/programacion/{id}', [App\Http\Controllers\ProgramacionPagoController::class, 'update']);
    Route::delete('/programacion/{id}', [App\Http\Controllers\ProgramacionPagoController::class, 'destroy']);
    Route::post('/programacion/{id}/pagar', [App\Http\Controllers\ProgramacionPagoController::class, 'registrarPago']);

    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::get('/api/proveedores', [ProveedorController::class, 'getData']);
    Route::post('/api/proveedores', [ProveedorController::class, 'store']);
    Route::get('/api/proveedores/{id}', [ProveedorController::class, 'show']);
    Route::put('/api/proveedores/{id}', [ProveedorController::class, 'update']);
    Route::delete('/api/proveedores/{id}', [ProveedorController::class, 'destroy']);

    Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
    Route::get('/api/pagos', [PagoController::class, 'getData']);
    Route::get('/api/pagos-estadisticas', [PagoController::class, 'getEstadisticas']);
    Route::get('/api/pagos/proveedores/{proveedorId}/facturas', [PagoController::class, 'getFacturasProveedor'])
        ->whereNumber('proveedorId')->name('pagos.facturas-proveedor');
    Route::get('/api/pagos/codigo-sat-sugerido/{proveedorId}', [PagoController::class, 'getCodigoSatSugerido'])->where('proveedorId', '[0-9]+');
    Route::get('/api/categorias-por-tipo-egreso/{tipoEgresoId}', [PagoController::class, 'getCategoriasPorTipoEgreso'])->where('tipoEgresoId', '[0-9]+');
    Route::post('/api/pagos', [PagoController::class, 'store']);
    Route::get('/api/pagos/{id}', [PagoController::class, 'show'])->where('id', '[0-9]+');
    Route::put('/api/pagos/{id}', [PagoController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('/api/pagos/{id}', [PagoController::class, 'destroy'])->where('id', '[0-9]+');
    Route::post('/api/pagos/{id}/aplicar', [PagoController::class, 'aplicar'])->where('id', '[0-9]+');
    Route::get('/api/pagos/{id}/pdf', [PagoController::class, 'pdf'])->where('id', '[0-9]+')->name('pagos.pdf');
    Route::get('/api/pagos/{id}/print', [PagoController::class, 'printView'])->where('id', '[0-9]+')->name('pagos.print');

    Route::get('/api/layouts', [PagoController::class, 'getLayouts'])->name('layouts.index');
    Route::post('/api/layouts/generar', [PagoController::class, 'generarLayout'])->name('layouts.generar');
    Route::get('/api/layouts/{id}', [PagoController::class, 'verLayout'])->where('id', '[0-9]+')->name('layouts.show');
    Route::get('/layouts/{id}/ver', [PagoController::class, 'verLayoutHtml'])->where('id', '[0-9]+')->name('layouts.ver');
});

// ============================================
// CONFIGURACIÓN DEL SISTEMA
// ============================================
Route::prefix('config')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [ConfigController::class, 'index'])->name('config.index');
    Route::get('/general', [ConfigController::class, 'general'])->name('config.general');
    Route::put('/general', [ConfigController::class, 'updateGeneral'])->name('config.general.update');
    Route::get('/company', [ConfigController::class, 'company'])->name('config.company');
    Route::put('/company', [ConfigController::class, 'updateCompany'])->name('config.company.update');
    // Facturación electrónica del emisor (CSD y PAC)
    Route::get('/cfdi', [\App\Http\Controllers\Facturacion\EmisorCfdiController::class, 'estado'])->name('config.cfdi');
    Route::post('/cfdi/datos', [\App\Http\Controllers\Facturacion\EmisorCfdiController::class, 'guardarDatos'])->name('config.cfdi.datos');
    Route::post('/cfdi/csd', [\App\Http\Controllers\Facturacion\EmisorCfdiController::class, 'subirCsd'])->name('config.cfdi.csd');
    Route::post('/cfdi/probar', [\App\Http\Controllers\Facturacion\EmisorCfdiController::class, 'probar'])->name('config.cfdi.probar');
    Route::get('/email', [ConfigController::class, 'email'])->name('config.email');
    Route::put('/email', [ConfigController::class, 'updateEmail'])->name('config.email.update');
    Route::post('/email/test', [ConfigController::class, 'testEmail'])->name('config.email.test');
    Route::get('/security', [ConfigController::class, 'security'])->name('config.security');
    Route::put('/security', [ConfigController::class, 'updateSecurity'])->name('config.security.update');
    Route::get('/modules', [ConfigController::class, 'modules'])->name('config.modules');
    Route::post('/modules/{id}/toggle', [ConfigController::class, 'toggleModule'])->name('config.modules.toggle');
    Route::put('/modules/order', [ConfigController::class, 'updateModuleOrder'])->name('config.modules.order');
    Route::get('/templates', [ConfigController::class, 'templates'])->name('config.templates');
    Route::put('/templates/{id}', [ConfigController::class, 'updateTemplate'])->name('config.templates.update');
    Route::get('/notificaciones', [App\Http\Controllers\NotificacionReglasController::class, 'index'])->name('config.notificaciones');
    Route::put('/notificaciones/{evento}', [App\Http\Controllers\NotificacionReglasController::class, 'update'])->name('config.notificaciones.update');
    Route::post('/notificaciones/{evento}/probar', [App\Http\Controllers\NotificacionReglasController::class, 'probar'])->name('config.notificaciones.probar');
    Route::get('/tareas', [App\Http\Controllers\TareaReglasController::class, 'index'])->name('config.tareas');
    Route::put('/tareas/{tipo}', [App\Http\Controllers\TareaReglasController::class, 'update'])->name('config.tareas.update');
    Route::post('/tareas/sincronizar', [App\Http\Controllers\TareaReglasController::class, 'sincronizar'])->name('config.tareas.sincronizar');
    Route::get('/giro', [App\Http\Controllers\GiroController::class, 'index'])->name('config.giro');
    Route::put('/giro', [App\Http\Controllers\GiroController::class, 'update'])->name('config.giro.update');
    Route::get('/audit', [ConfigController::class, 'audit'])->name('config.audit');
    Route::delete('/audit/clear', [ConfigController::class, 'clearAudit'])->name('config.audit.clear');
    Route::get('/backups', [ConfigController::class, 'backups'])->name('config.backups');
    Route::post('/backups', [ConfigController::class, 'createBackup'])->name('config.backups.create');
    Route::get('/backups/{id}/download', [ConfigController::class, 'downloadBackup'])->name('config.backups.download');
    Route::delete('/backups/{id}', [ConfigController::class, 'deleteBackup'])->name('config.backups.delete');
});

// ============================================
// GRUPO CONTA
// ============================================
Route::prefix('conta')->group(function () {
    Route::get('/flujo', [FlujoEfectivoController::class, 'index'])->name('conta.flujo');
    Route::get('/flujo/excel', [FlujoEfectivoController::class, 'exportarExcel'])->name('conta.flujo.excel');
    Route::get('/flujo/pdf', [FlujoEfectivoController::class, 'exportarPDF'])->name('conta.flujo.pdf');
    Route::get('/unidad', [EstadoResultadosUnidadController::class, 'index'])->name('conta.unidad');
    Route::get('/unidad/data', [EstadoResultadosUnidadController::class, 'getData'])->name('conta.unidad.data');
    Route::get('/unidad/excel', [EstadoResultadosUnidadController::class, 'exportarExcel'])->name('conta.unidad.excel');
    Route::get('/unidad/config', [EstadoResultadosUnidadController::class, 'getConfiguracion'])->name('conta.unidad.config');
    Route::post('/unidad/config/guardar', [EstadoResultadosUnidadController::class, 'guardarConfiguracion'])->name('conta.unidad.config.guardar');
    Route::post('/unidad/concepto/guardar', [EstadoResultadosUnidadController::class, 'guardarConcepto'])->name('conta.unidad.concepto.guardar');
    Route::delete('/unidad/concepto/{id}', [EstadoResultadosUnidadController::class, 'eliminarConcepto'])->name('conta.unidad.concepto.eliminar');
    Route::get('/poliza/data', [PolizaController::class, 'getData']);
    Route::get('/poliza/excel', [PolizaController::class, 'exportExcel']); // antes de /poliza/{id}
    Route::get('/poliza/{id}', [PolizaController::class, 'show'])->where('id', '[0-9]+');
    Route::post('/poliza', [PolizaController::class, 'store']);
    Route::put('/poliza/{id}', [PolizaController::class, 'update']);
    Route::delete('/poliza/{id}', [PolizaController::class, 'destroy']);
    Route::get('/diariogeneral/data', [App\Http\Controllers\DiarioGeneralController::class, 'index'])->name('conta.diario.data');
    Route::get('/diariogeneral/exportar-excel', [App\Http\Controllers\DiarioGeneralController::class, 'exportarExcel'])->name('conta.diario.exportar');
    Route::get('/diariogeneral/movimiento/{id}', [App\Http\Controllers\DiarioGeneralController::class, 'show'])->name('conta.diario.show');
    Route::get('/diariogeneral/estadisticas', [App\Http\Controllers\DiarioGeneralController::class, 'estadisticas'])->name('conta.diario.estadisticas');
    Route::get('/analisis', function () { return view('conta.analisis.analisis'); })->name('conta.analisis');
    Route::get('/comparativos', function () { return view('conta.analisis.comparativos'); })->name('conta.comparativos');
    Route::get('/razones', function () { return view('conta.analisis.razones'); })->name('conta.razones');
    Route::get('/reportes', function () { return view('conta.analisis.reportes'); })->name('conta.reportes');
    Route::get('/auxiliar', [App\Http\Controllers\AuxiliarContableController::class, 'index'])->name('conta.auxiliar');
    Route::get('/auxiliar/exportar-excel', [App\Http\Controllers\AuxiliarContableController::class, 'exportarExcel'])->name('conta.auxiliar.exportar');
    Route::get('/auxiliar/datos-cuenta', [App\Http\Controllers\AuxiliarContableController::class, 'getDatosCuenta'])->name('conta.auxiliar.datos-cuenta');
    Route::get('/centros', [App\Http\Controllers\ProyectoDashboardController::class, 'index'])->name('conta.centros');
    Route::get('/centros/exportar-excel', [App\Http\Controllers\ProyectoDashboardController::class, 'exportarExcel'])->name('conta.centros.exportar');
    Route::get('/centros/{id}/detalle', [App\Http\Controllers\ProyectoDashboardController::class, 'detalle'])->where('id', '[0-9]+')->name('conta.centros.detalle');
    Route::get('/configuracion', function () { return view('conta.catalogo.configuracion'); })->name('conta.configuraciones');
    Route::get('/cuentas', function () { return view('conta.catalogo.cuentas'); })->name('conta.cuentas');
    Route::get('/amortizacion', function () { return view('conta.cierre.amortizacion'); })->name('conta.amortizacion');
    Route::get('/anual', function () { return view('conta.cierre.anual'); })->name('conta.anual');
    Route::get('/depreciaciones', function () { return view('conta.cierre.depreciaciones'); })->name('conta.depreciaciones');
    Route::get('/mensual', function () { return view('conta.cierre.mensual'); })->name('conta.mensual');
    Route::get('/estados', [EstadoResultadosController::class, 'index'])->name('conta.estados');
    Route::get('/estados/excel', [EstadoResultadosController::class, 'exportarExcel'])->name('conta.estados.excel');
    Route::get('/estados/pdf', [EstadoResultadosController::class, 'exportarPdf'])->name('conta.estados.pdf');
    Route::get('/balance', [BalanceGeneralController::class, 'index'])->name('conta.balance');
    Route::get('/balance/excel', [BalanceGeneralController::class, 'exportarExcel'])->name('conta.balance.excel');
    Route::get('/comprobacion', [BalanzaComprobacionController::class, 'index'])->name('conta.comprobacion');
    Route::get('/comprobacion/excel', [BalanzaComprobacionController::class, 'exportarExcel'])->name('conta.comprobacion.excel');
    Route::get('/capital', function () { return view('conta.estados.capital'); })->name('conta.capital');
    Route::get('/liquidacion', function () { return view('conta.estados.liquidacion'); })->name('conta.liquidacion');
    Route::get('/general', function () { return view('conta.estados.general'); })->name('conta.general');
    Route::get('/complementos', [App\Http\Controllers\ComplementoPagoController::class, 'vista'])->name('conta.complementos');
    Route::get('/complementos/exportar-excel', [App\Http\Controllers\ComplementoPagoController::class, 'exportarExcel'])->name('conta.complementos.exportar');
    Route::get('/contabilidad', function () { return view('conta.fiscal.contabilidad'); })->name('conta.contabilidad');
    Route::get('/declaraciones', function () { return view('conta.fiscal.declaraciones'); })->name('conta.declaraciones');
    Route::get('/diot', [App\Http\Controllers\DiotController::class, 'vista'])->name('conta.diot');
    Route::get('/retenciones', [App\Http\Controllers\RetencionController::class, 'vista'])->name('conta.retenciones');
    Route::get('/asignaciones', [App\Http\Controllers\GastoProyectoController::class, 'vista'])->name('conta.asignacion');
    Route::get('/cierre', function () { return view('conta.porproyecto.cierre'); })->name('conta.cierre');
    Route::get('/costo', [App\Http\Controllers\CostoObraController::class, 'index'])->name('conta.costo');
    Route::get('/costoobras', [App\Http\Controllers\CostoObraController::class, 'index'])->name('conta.costoobras');
    Route::get('/costo/exportar-excel', [App\Http\Controllers\CostoObraController::class, 'exportarExcel'])->name('conta.costo.exportar');
    Route::get('/costo/exportar-pdf', [App\Http\Controllers\CostoObraController::class, 'exportarPdf'])->name('conta.costo.pdf');
    Route::get('/costo/programa-suministros', [App\Http\Controllers\CostoObraController::class, 'programaSuministros'])->name('conta.costo.programa');
    Route::get('/gastos', [App\Http\Controllers\GastoIndirectoController::class, 'vista'])->name('conta.gastos');
    Route::get('/gastos/exportar-excel', [App\Http\Controllers\GastoIndirectoController::class, 'exportarExcel'])->name('conta.gastos.exportar');
    Route::get('/rentabilidad', function () { return view('conta.porproyecto.rentabilidad'); })->name('conta.rentabilidad');
    Route::get('/ajustes', function () { return view('conta.registros.ajustes'); })->name('conta.ajustes');
    Route::get('/auxliar', function () { return view('conta.registros.auxiliar'); })->name('conta.regaux');
    Route::get('/diario', [App\Http\Controllers\DiarioGeneralController::class, 'index'])->name('conta.diario');
    Route::get('/libro', function () { return view('conta.registros.libro'); })->name('conta.libro');
    Route::get('/poliza', function () { return view('conta.registros.polizas'); })->name('conta.polizas');
    Route::get('/centro', [App\Http\Controllers\ProyectoDashboardController::class, 'index'])->name('conta.centro');
    Route::get('/asignacion', function () { return view('conta.porproyecto.asignacion'); })->name('conta.asignacion');
    Route::get('/asignaciones/exportar-excel', [App\Http\Controllers\GastoProyectoController::class, 'exportarExcel'])->name('conta.asignacion.exportar');
    Route::get('/cobranza', [App\Http\Controllers\CobranzaController::class, 'index'])->name('conta.cobranza');
    Route::get('/cobranza/exportar-excel', [App\Http\Controllers\CobranzaController::class, 'exportarExcel'])->name('conta.cobranza.exportar');
    Route::get('/cobranza/detalle-dia', [App\Http\Controllers\CobranzaController::class, 'getDetalleDia'])->name('conta.cobranza.detalle');
    Route::get('/diariogeneral', [App\Http\Controllers\DiarioGeneralController::class, 'index'])->name('conta.diario');
    Route::get('/mensuales', function () { return view('conta.fiscal.declaraciones'); })->name('conta.declaraciones');
    Route::get('/complemento', function () { return view('conta.fiscal.complementos'); })->name('conta.complemento');
});

Route::prefix('api')->group(function () {
    Route::get('/estado-resultados/construccion/periodos', [App\Http\Controllers\Conta\EstadoResultadosConstruccionController::class, 'getPeriodos']);
    Route::get('/estado-resultados/construccion', [App\Http\Controllers\Conta\EstadoResultadosConstruccionController::class, 'getData']);
});

// ============================================
// RH
// ============================================
Route::prefix('rh')->name('rh.')->group(function () {
    
    // ==================================================
    // 📌 SECCIÓN 1: RUTAS ESTÁTICAS (SIN {id})
    // ==================================================
    
    Route::get('/plantilla', [PlantillaController::class, 'index'])->name('plantilla');
    Route::get('/alta', function () { return view('rh.gestion.alta'); })->name('alta');
    Route::get('/expediente', function () { return view('rh.gestion.expediente'); })->name('expediente');
    Route::get('/historial-gestion', function () { return view('rh.gestion.historial'); })->name('historial_gestion');
    Route::get('/semaforo', function () { return view('rh.gestion.semaforo'); })->name('semaforo');
    Route::get('/asistencia', function () { return view('rh.asistencia.asistencia'); })->name('asistencia');

    // ---------- INCIDENCIAS ----------
    Route::prefix('incidencias')->name('incidencias.')->group(function () {
        Route::get('/tipos', [IncidenciaController::class, 'getTiposIncidencia'])->name('tipos');
        Route::post('/tipos', [IncidenciaController::class, 'storeTipoIncidencia'])->name('tipos.store');
        Route::get('/estadisticas', [IncidenciaController::class, 'getEstadisticas'])->name('estadisticas');
        Route::get('/datagrid', [IncidenciaController::class, 'getDataGrid'])->name('datagrid');
        Route::get('/', [IncidenciaController::class, 'index'])->name('index');
        Route::post('/', [IncidenciaController::class, 'store'])->name('store');
        Route::get('/{id}', [IncidenciaController::class, 'show'])->where('id', '[0-9]+')->name('show');
        Route::put('/{id}', [IncidenciaController::class, 'update'])->where('id', '[0-9]+')->name('update');
        Route::delete('/{id}', [IncidenciaController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
        Route::patch('/{id}/estatus', [IncidenciaController::class, 'cambiarEstatus'])->where('id', '[0-9]+')->name('estatus');
    });

    Route::get('/incidencias', [IncidenciaController::class, 'index'])->name('incidencias');

    // ---------- JUSTIFICANTES ----------
    Route::get('/justificantes', [JustificacionPermisoController::class, 'index'])->name('justificantes');
    Route::post('/justificantes', [JustificacionPermisoController::class, 'store'])->name('justificantes.store');
    Route::get('/justificantes/{id}', [JustificacionPermisoController::class, 'show'])->where('id', '[0-9]+');
    Route::put('/justificantes/{id}', [JustificacionPermisoController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('/justificantes/{id}', [JustificacionPermisoController::class, 'destroy'])->where('id', '[0-9]+');
    Route::get('/justificantes/{id}/print', [JustificacionPermisoController::class, 'print'])->where('id', '[0-9]+');
    Route::get('/justificantes/{id}/justificante', [JustificacionPermisoController::class, 'downloadJustificante'])->where('id', '[0-9]+');

    // ---------- LISTA DE ASISTENCIA ----------
    Route::get('/lista', [ListaAsistenciaController::class, 'index'])->name('lista');
    Route::post('/lista', [ListaAsistenciaController::class, 'store']);
    Route::post('/lista/generar', [ListaAsistenciaController::class, 'generarListaDiaria']);
    
    // ⚠️ Rutas estáticas PRIMERO
    Route::get('/lista/exportar/excel', [ListaAsistenciaController::class, 'exportarExcel'])->name('lista.excel');
    Route::get('/lista/{fecha}/pdf', [ListaAsistenciaController::class, 'generarPDFDia'])->name('lista.dia.pdf');
    Route::get('/lista/{fecha}/excel', [ListaAsistenciaController::class, 'exportarExcelDia'])->name('lista.dia.excel');
    Route::get('/empleados-lista', [ListaAsistenciaController::class, 'getEmpleados']);
    
    // ⚠️ Rutas con {fecha} al final
    Route::get('/lista/{fecha}', [ListaAsistenciaController::class, 'show'])->name('lista.show');
    Route::put('/lista/detalle/{id}', [ListaAsistenciaController::class, 'updateDetalle']);
    Route::delete('/lista/{fecha}', [ListaAsistenciaController::class, 'destroy']);

    // ---------- CONTROL DE HORARIOS ----------
    Route::get('/control', [ControlHorariosController::class, 'index'])->name('control');
    Route::post('/control/registrar', [ControlHorariosController::class, 'registrar']);
    Route::get('/control/resumen', [ControlHorariosController::class, 'getResumen']);
    Route::put('/control/{id}', [ControlHorariosController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('/control/{id}', [ControlHorariosController::class, 'destroy'])->where('id', '[0-9]+');

// ---------- RECIBOS DE NÓMINA ----------
// ✅ Rutas ESTÁTICAS primero (sin {id}) — todas apuntan a métodos que SÍ existen
Route::get('/recibos',                  [ReciboNominaController::class, 'index'])              ->name('recibos');
Route::get('/recibos/exportar',         [ReciboNominaController::class, 'exportar'])           ->name('recibos.exportar');
Route::get('/recibos/nominas',          [ReciboNominaController::class, 'nominasDisponibles']) ->name('recibos.nominas');
Route::post('/recibos/generar',         [ReciboNominaController::class, 'generar'])            ->name('recibos.generar');
Route::post('/recibos/timbrar',         [ReciboNominaController::class, 'timbrar'])            ->name('recibos.timbrar');

// ✅ Rutas DINÁMICAS con {id} al final y restringidas a numéricos
Route::get('/recibos/{id}',             [ReciboNominaController::class, 'show'])       ->where('id', '[0-9]+')->name('recibos.show');
Route::put('/recibos/{id}',             [ReciboNominaController::class, 'update'])     ->where('id', '[0-9]+')->name('recibos.update');
Route::patch('/recibos/{id}',           [ReciboNominaController::class, 'update'])     ->where('id', '[0-9]+')->name('recibos.update.patch');
Route::delete('/recibos/{id}',          [ReciboNominaController::class, 'destroy'])    ->where('id', '[0-9]+')->name('recibos.destroy');
Route::get('/recibos/{id}/pdf',         [ReciboNominaController::class, 'pdf'])        ->where('id', '[0-9]+')->name('recibos.pdf');
Route::post('/recibos/{id}/cancelar',   [ReciboNominaController::class, 'cancelar'])   ->where('id', '[0-9]+')->name('recibos.cancelar');
Route::post('/recibos/{id}/retimbrar',  [ReciboNominaController::class, 'retimbrar'])  ->where('id', '[0-9]+')->name('recibos.retimbrar');
Route::post('/recibos/{id}/enviar',     [ReciboNominaController::class, 'enviarCorreo'])->where('id', '[0-9]+')->name('recibos.enviar');

    // ---------- NÓMINA (VISTAS Y ACCIONES) ----------
    Route::get('/nomina', [NominaController::class, 'indexView'])->name('nomina');
    Route::get('/calculo', [NominaController::class, 'indexView'])->name('calculo');
    Route::get('/nomina/costo-personal', \App\Http\Controllers\EmployeePayrollCostController::class)->middleware('auth')->name('nomina.costo-personal');
    Route::post('/calcular', [NominaController::class, 'calcular'])->name('calcular');
    Route::post('/timbrar', [NominaController::class, 'timbrar'])->name('nomina.timbrar');
    Route::post('/{id}/cancelar-cfdi', [NominaController::class, 'cancelarTimbre'])->where('id', '[0-9]+')->name('nomina.cancelar-cfdi');
    Route::get('/{id}/xml', [NominaController::class, 'xml'])->where('id', '[0-9]+')->name('nomina.xml');
    Route::get('/exportar', [NominaController::class, 'exportar'])->name('exportar');
    Route::post('/exportar', [NominaController::class, 'exportar'])->name('exportar.post');
    Route::get('/resumen', [NominaController::class, 'resumen'])->name('resumen');
    Route::get('/empleados/disponibles', [NominaController::class, 'getEmpleadosDisponibles'])->name('empleados.disponibles');
    Route::get('/empleados-por-proyecto/{proyectoId}', [NominaController::class, 'getEmpleadosPorProyecto'])->name('empleados.por-proyecto');

    // ---------- PAGOS DE NÓMINA ----------
    Route::get('/pagos', [NominaController::class, 'pagosIndex'])->name('pagos');
    Route::get('/pagos/datatable', [NominaController::class, 'pagosDatatable'])->name('pagos.datatable');

    // ⚠️ ÚNICO BLOQUE pagos-api - CON showPago
    Route::prefix('pagos-api')->name('pagos.')->group(function () {
        Route::post('/', [NominaController::class, 'storePago'])->name('store');
        Route::put('/{id}', [NominaController::class, 'updatePago'])->where('id', '[0-9]+')->name('update');
        Route::patch('/{id}', [NominaController::class, 'updatePago'])->where('id', '[0-9]+')->name('update.patch');
        Route::delete('/{id}', [NominaController::class, 'destroyPago'])->where('id', '[0-9]+')->name('destroy');
        Route::get('/{id}/pdf', [NominaController::class, 'generarPdfPago'])->where('id', '[0-9]+')->name('pdf');
        Route::get('/{id}', [NominaController::class, 'showPago'])->where('id', '[0-9]+')->name('show'); // ✅ showPago
    });

    // ---------- TABLA DE SUELDOS ----------
    Route::prefix('nomina/sueldos')->name('nomina.sueldos.')->group(function () {
        Route::get('/', [TablaSueldoController::class, 'index'])->name('index');
        Route::post('/', [TablaSueldoController::class, 'store'])->name('store');
        Route::get('/export', [TablaSueldoController::class, 'export'])->name('export');
        Route::get('/{id}', [TablaSueldoController::class, 'show'])->where('id', '[0-9]+')->name('show');
        Route::put('/{id}', [TablaSueldoController::class, 'update'])->where('id', '[0-9]+')->name('update');
        Route::delete('/{id}', [TablaSueldoController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
    });

    // ---------- PRESTACIONES ----------
    Route::get('/aguinaldo', function () { return view('rh.prestaciones.aguinaldo'); })->name('aguinaldo');
    Route::get('/descuentos', function () { return view('rh.prestaciones.descuentos'); })->name('descuentos');
    Route::get('/finiquito', function () { return view('rh.prestaciones.finequito'); })->name('finiquito');
    Route::get('/vacaciones', function () { return view('rh.prestaciones.vacaciones'); })->name('vacaciones');

    // ---------- PRÉSTAMOS ----------
    Route::prefix('prestamos')->name('prestamos.')->group(function () {
        Route::get('/export/excel', [PrestamoController::class, 'exportExcel'])->name('export');
        Route::get('/create', function() { return view('rh.prestaciones.prestamos_create'); })->name('create');
        Route::get('/', [PrestamoController::class, 'index'])->name('index');
        Route::post('/', [PrestamoController::class, 'store'])->name('store');
        Route::get('/{id}', [PrestamoController::class, 'show'])->where('id', '[0-9]+')->name('show');
        Route::put('/{id}', [PrestamoController::class, 'update'])->where('id', '[0-9]+')->name('update');
        Route::delete('/{id}', [PrestamoController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
        Route::get('/{id}/pdf', [PrestamoController::class, 'exportPdf'])->where('id', '[0-9]+')->name('prestamos.pdf');
    });

    // ---------- VACACIONES ----------
    Route::prefix('vacaciones')->name('vacaciones.')->group(function () {
        Route::get('/export/excel', [VacacionController::class, 'exportExcel'])->name('export');
        Route::get('/', [VacacionController::class, 'index'])->name('index');
        Route::post('/', [VacacionController::class, 'store'])->name('store');
        Route::get('/{id}', [VacacionController::class, 'show'])->where('id', '[0-9]+')->name('show');
        Route::put('/{id}', [VacacionController::class, 'update'])->where('id', '[0-9]+')->name('update');
        Route::delete('/{id}', [VacacionController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
        Route::get('/{id}/pdf', [VacacionController::class, 'pdf'])->where('id', '[0-9]+')->name('rh.vacaciones.pdf');
    });

    // ---------- FINIQUITO ----------
    Route::prefix('finiquito')->name('finiquito.')->group(function () {
        Route::get('/export/excel', [FiniquitoController::class, 'exportExcel'])->name('export');
        Route::get('/', [FiniquitoController::class, 'index'])->name('index');
        Route::post('/', [FiniquitoController::class, 'store'])->name('store');
        Route::get('/{id}', [FiniquitoController::class, 'show'])->where('id', '[0-9]+')->name('show');
        Route::put('/{id}', [FiniquitoController::class, 'update'])->where('id', '[0-9]+')->name('update');
        Route::delete('/{id}', [FiniquitoController::class, 'destroy'])->where('id', '[0-9]+')->name('destroy');
        Route::post('/{id}/autorizar', [FiniquitoController::class, 'autorizar'])->where('id', '[0-9]+')->name('autorizar');
        Route::post('/{id}/pago', [FiniquitoController::class, 'registrarPago'])->where('id', '[0-9]+')->name('pago');
    });

    // ---------- UNIDADES ----------
    Route::get('/bitacora', function () { return view('rh.unidades.bitacora'); })->name('bitacora');
    Route::get('/carros', function () { return view('rh.unidades.carros'); })->name('carros');
    Route::get('/flotillas', function () { return view('rh.unidades.flotillas'); })->name('flotillas');
    Route::get('/semaforos-unidades', function () { return view('rh.unidades.semaforos'); })->name('semaforos_unidades');

    // ---------- CATÁLOGOS ----------
    Route::get('/imss-catalogo', function () { return view('rh.catalogos.imss'); })->name('imss_catalogo');
    Route::get('/areas', [AreaController::class, 'index'])->name('areas');
    Route::get('/deducciones', function () { return view('rh.catalogos.deducciones'); })->name('deducciones');
    Route::get('/percepciones', function () { return view('rh.catalogos.percepciones'); })->name('percepciones');
    Route::get('/roles', [RolController::class, 'index'])->name('roles');
    Route::get('/turnos', function () { return view('rh.catalogos.turnos'); })->name('turnos');
    Route::get('/tipos-incidencias', [CatTipoIncidenciaController::class, 'index'])->name('tipos_incidencias');

    // ---------- REPORTES ----------
    Route::get('/costos', function () { return view('rh.reportes.costos'); })->name('costos');
    Route::get('/sat', function () { return view('rh.reportes.sat'); })->name('sat');
    Route::get('/imss-reporte', function () { return view('rh.reportes.imss'); })->name('imss_reporte');

    // ---------- ASISTENCIA API ----------
    Route::prefix('asistencia-api')->name('asistencia.api.')->group(function () {
        Route::get('/', [AsistenciaController::class, 'index']);
        Route::post('/', [AsistenciaController::class, 'store']);
        Route::get('/exportar-excel', [AsistenciaController::class, 'exportExcel'])->name('export');
        Route::post('/entrada', [AsistenciaController::class, 'registrarEntrada']);
        Route::get('/{id}', [AsistenciaController::class, 'show'])->where('id', '[0-9]+');
        Route::put('/{id}', [AsistenciaController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/{id}', [AsistenciaController::class, 'destroy'])->where('id', '[0-9]+');
        Route::post('/{id}/salida', [AsistenciaController::class, 'registrarSalida'])->where('id', '[0-9]+');
    });

    // ==================================================
    // 📌 SECCIÓN 2: RUTAS DINÁMICAS CON {id} - SIEMPRE AL FINAL
    // ==================================================
    // ⚠️ IMPORTANTE: Estas rutas deben ir AL FINAL del prefix rh
    // para no capturar las rutas estáticas de arriba
    
    // Ruta específica de nómina por ID
    Route::get('/nomina/{id}', [NominaController::class, 'show'])
        ->where('id', '[0-9]+')->name('nomina.show');
    
    // Estatus, cancelar, recalcular
    Route::put('/{id}/estatus', [NominaController::class, 'actualizarEstatus'])
        ->where('id', '[0-9]+')->name('estatus');
    
    Route::delete('/{id}/cancelar', [NominaController::class, 'cancelar'])
        ->where('id', '[0-9]+')->name('cancelar');
    
    Route::put('/{id}/recalcular', [NominaController::class, 'recalcular'])
        ->where('id', '[0-9]+')->name('recalcular');
    
    // Print y PDF
    Route::get('/{id}/print', [NominaController::class, 'imprimirRecibo'])
        ->where('id', '[0-9]+')->name('print');
    
    Route::get('/{id}/pdf', [NominaController::class, 'generarPDF'])
        ->where('id', '[0-9]+')->name('pdf');
    
    // ⚠️ ESTA DEBE SER LA ÚLTIMA RUTA - Es la más genérica
    Route::get('/{id}', [NominaController::class, 'show'])
        ->where('id', '[0-9]+')->name('show');
});

// ============================================
// ALMACEN
// ============================================
Route::prefix('almacen')->name('almacen.')->middleware('auth')->group(function () {
    Route::get('/entrada', [App\Http\Controllers\MovimientoInventarioController::class, 'index'])->name('entrada');
    Route::get('/traspasos', [App\Http\Controllers\TraspasoAlmacenController::class, 'index'])->name('traspasos');
    Route::get('/vales', [App\Http\Controllers\MovimientoInventarioController::class, 'index'])->name('vales');
    Route::get('/requisicion', [App\Http\Controllers\RequisicionMaterialController::class, 'index'])->name('requisicion');
    Route::get('/requisiciones-devoluciones-equipo', [App\Http\Controllers\EquipoRequisicionController::class, 'index'])->name('requisiciones_devoluciones_equipo');
    
    Route::get('/inventariofisico', [App\Http\Controllers\InventarioFisicoController::class, 'index'])->name('inventario');
   

    Route::get('/api/inventario-fisico', [App\Http\Controllers\InventarioFisicoController::class, 'getInventario'])->name('api.inventario-fisico');

// ⚠️ Ruta estática PRIMERO (antes que {id})
Route::get('/api/inventario-fisico/exportar', [App\Http\Controllers\InventarioFisicoController::class, 'exportar'])->name('api.inventario-fisico.exportar');

// ⚠️ Ruta dinámica AL FINAL y restringida a numéricos
Route::get('/api/inventario-fisico/{id}', [App\Http\Controllers\InventarioFisicoController::class, 'show'])
    ->where('id', '[0-9]+')
    ->name('api.inventario-fisico.show');

    Route::get('/almacenes', [App\Http\Controllers\AlmacenController::class, 'index'])->name('almacen');
    Route::get('/articulos', [App\Http\Controllers\ArticuloController::class, 'index'])->name('articulo');
    Route::get('/familias', [FamiliaController::class, 'index'])->name('familias');
    Route::get('/activos', [App\Http\Controllers\ActivoController::class, 'index'])->name('activos');

  // ⚠️ RUTAS ESPECÍFICAS PRIMERO
Route::get('/api/articulos/exportar', [App\Http\Controllers\ArticuloController::class, 'exportar'])->name('api.articulos.exportar');
Route::get('/api/subfamilias-por-familia/{familiaId}', [App\Http\Controllers\ArticuloController::class, 'getSubfamiliasByFamilia'])->name('api.subfamilias-por-familia');

// Rutas base
Route::get('/api/articulos', [App\Http\Controllers\ArticuloController::class, 'getArticulos'])->name('api.articulos');
Route::post('/api/articulos', [App\Http\Controllers\ArticuloController::class, 'store'])->name('api.articulos.store');

// ⚠️ Rutas con {id} AL FINAL y restringidas a numéricos
Route::get('/api/articulos/{id}', [App\Http\Controllers\ArticuloController::class, 'show'])
    ->where('id', '[0-9]+')->name('api.articulos.show');
Route::put('/api/articulos/{id}', [App\Http\Controllers\ArticuloController::class, 'update'])
    ->where('id', '[0-9]+')->name('api.articulos.update');
Route::delete('/api/articulos/{id}', [App\Http\Controllers\ArticuloController::class, 'destroy'])
    ->where('id', '[0-9]+')->name('api.articulos.destroy');


 // ✅ FIJAS PRIMERO (sin {id})
Route::get('/api/almacenes/exportar',     [App\Http\Controllers\AlmacenController::class, 'exportar'])->name('api.almacenes.exportar');
Route::get('/api/almacenes/tipos',        [App\Http\Controllers\AlmacenController::class, 'getTipos'])->name('api.almacenes.tipos');
Route::get('/api/almacenes/estadisticas', [App\Http\Controllers\AlmacenController::class, 'getEstadisticas'])->name('api.almacenes.estadisticas');

// ✅ LISTADO Y CREACIÓN
Route::get('/api/almacenes',  [App\Http\Controllers\AlmacenController::class, 'getAlmacenes'])->name('api.almacenes');
Route::post('/api/almacenes', [App\Http\Controllers\AlmacenController::class, 'store'])->name('api.almacenes.store');

// ❌ DINÁMICAS AL FINAL (con {id} restringido a numérico)
Route::get('/api/almacenes/{id}', [App\Http\Controllers\AlmacenController::class, 'show'])
    ->where('id', '[0-9]+')->name('api.almacenes.show');
Route::put('/api/almacenes/{id}', [App\Http\Controllers\AlmacenController::class, 'update'])
    ->where('id', '[0-9]+')->name('api.almacenes.update');
Route::delete('/api/almacenes/{id}', [App\Http\Controllers\AlmacenController::class, 'destroy'])
    ->where('id', '[0-9]+')->name('api.almacenes.destroy');
Route::post('/api/almacenes/{id}/reactivar', [App\Http\Controllers\AlmacenController::class, 'reactivar'])
    ->where('id', '[0-9]+')->name('api.almacenes.reactivar');

    Route::get('/api/familias', [FamiliaController::class, 'getFamilias'])->name('api.familias');
    Route::get('/api/subfamilias', [FamiliaController::class, 'getSubfamilias'])->name('api.subfamilias');
    Route::get('/api/familias-select', [FamiliaController::class, 'getFamiliasSelect'])->name('api.familias-select');
    Route::post('/api/familias', [FamiliaController::class, 'storeFamilia'])->name('api.familias.store');
    Route::put('/api/familias/{id}', [FamiliaController::class, 'updateFamilia'])->name('api.familias.update');
    Route::delete('/api/familias/{id}', [FamiliaController::class, 'destroyFamilia'])->name('api.familias.destroy');
    Route::post('/api/subfamilias', [FamiliaController::class, 'storeSubfamilia'])->name('api.subfamilias.store');
    Route::put('/api/subfamilias/{id}', [FamiliaController::class, 'updateSubfamilia'])->name('api.subfamilias.update');
    Route::delete('/api/subfamilias/{id}', [FamiliaController::class, 'destroySubfamilia'])->name('api.subfamilias.destroy');
    Route::get('/api/familias/exportar', [FamiliaController::class, 'exportarFamilias'])->name('api.familias.exportar');
    Route::get('/api/subfamilias/exportar', [FamiliaController::class, 'exportarSubfamilias'])->name('api.subfamilias.exportar');

    Route::get('/api/activos', [App\Http\Controllers\ActivoController::class, 'getActivos'])->name('api.activos');
    Route::get('/api/activos/{id}', [App\Http\Controllers\ActivoController::class, 'show'])->name('api.activos.show');
    Route::post('/api/activos', [App\Http\Controllers\ActivoController::class, 'store'])->name('api.activos.store');
    Route::put('/api/activos/{id}', [App\Http\Controllers\ActivoController::class, 'update'])->name('api.activos.update');
    Route::delete('/api/activos/{id}', [App\Http\Controllers\ActivoController::class, 'destroy'])->name('api.activos.destroy');
    Route::post('/api/activos/{id}/asignar', [App\Http\Controllers\ActivoController::class, 'asignar'])->name('api.activos.asignar');
    Route::get('/api/activos/disponibles', [App\Http\Controllers\ActivoController::class, 'getDisponibles'])->name('api.activos.disponibles');
    Route::get('/api/activos/exportar', [App\Http\Controllers\ActivoController::class, 'exportar'])->name('api.activos.exportar');

    Route::get('/api/requisiciones-activos', [App\Http\Controllers\RequisicionActivoController::class, 'getRequisiciones'])->name('api.requisiciones-activos');
    Route::get('/api/requisiciones-activos/{id}', [App\Http\Controllers\RequisicionActivoController::class, 'show'])->name('api.requisiciones-activos.show');
    Route::post('/api/requisiciones-activos', [App\Http\Controllers\RequisicionActivoController::class, 'store'])->name('api.requisiciones-activos.store');
    Route::post('/api/requisiciones-activos/{id}/autorizar', [App\Http\Controllers\RequisicionActivoController::class, 'autorizar'])->name('api.requisiciones-activos.autorizar');
    Route::post('/api/requisiciones-activos/{id}/rechazar', [App\Http\Controllers\RequisicionActivoController::class, 'rechazar'])->name('api.requisiciones-activos.rechazar');
    Route::delete('/api/requisiciones-activos/{id}', [App\Http\Controllers\RequisicionActivoController::class, 'destroy'])->name('api.requisiciones-activos.destroy');

    Route::get('/api/devoluciones-activos', [App\Http\Controllers\DevolucionActivoController::class, 'getDevoluciones'])->name('api.devoluciones-activos');
    Route::post('/api/devoluciones-activos/salida', [App\Http\Controllers\DevolucionActivoController::class, 'registrarSalida'])->name('api.devoluciones-activos.salida');
    Route::post('/api/devoluciones-activos/{id}/devolver', [App\Http\Controllers\DevolucionActivoController::class, 'registrarDevolucion'])->name('api.devoluciones-activos.devolver');
    Route::get('/api/devoluciones-activos/asignaciones-activas', [App\Http\Controllers\DevolucionActivoController::class, 'getAsignacionesActivas'])->name('api.devoluciones-activos.asignaciones-activas');

    Route::get('/api/proyectos/{proyectoId}/personas', [App\Http\Controllers\EquipoRequisicionController::class, 'personasProyecto'])->name('api.proyectos.personas');
    Route::get('/api/devoluciones-activos/{id}', [App\Http\Controllers\DevolucionActivoController::class, 'show'])->name('api.devoluciones-activos.show');
    Route::get('api/cuentas-contables', [App\Http\Controllers\AlmacenController::class, 'getCuentasContables'])->name('api.cuentas-contables');
    Route::get('api/usuarios', [App\Http\Controllers\AlmacenController::class, 'getUsuarios'])->name('api.usuarios');
});

// ============================================
// INVENTARIO
// ============================================
Route::prefix('inventario')->name('inventario.')->middleware(['auth'])->group(function () {
    Route::get('/api/inventario-por-obra', [InventarioProyectoController::class, 'getInventarioPorObra'])->name('api.inventario-por-obra');
    Route::get('/api/filtros-catalogos', [InventarioProyectoController::class, 'getFiltrosCatalogos'])->name('api.filtros-catalogos');
    Route::get('/api/movimientos', [MovimientoInventarioController::class, 'getMovimientos'])->name('api.movimientos');
    Route::get('/api/movimientos/saldo', [MovimientoInventarioController::class, 'getSaldo'])->name('api.movimientos.saldo');
    Route::get('/api/movimientos/resumen', [MovimientoInventarioController::class, 'getResumen'])->name('api.movimientos.resumen');
    Route::get('/api/movimientos/exportar', [MovimientoInventarioController::class, 'exportar'])->name('api.movimientos.exportar');
    Route::get('/api/movimientos/verificar-stock', [MovimientoInventarioController::class, 'verificarStock'])->name('api.movimientos.verificar-stock');
    Route::post('/api/movimientos/entrada', [MovimientoInventarioController::class, 'registrarEntrada'])->name('api.movimientos.entrada');
    Route::post('/api/movimientos/salida', [MovimientoInventarioController::class, 'registrarSalida'])->name('api.movimientos.salida');
    Route::post('/api/movimientos/transferencia', [MovimientoInventarioController::class, 'transferir'])->name('api.movimientos.transferencia');
    Route::post('/api/movimientos/ajuste', [MovimientoInventarioController::class, 'ajustar'])->name('api.movimientos.ajuste');
    Route::post('/api/movimientos/recepcion-multiple', [MovimientoInventarioController::class, 'recepcionMultiple'])->name('api.movimientos.recepcion-multiple');
    Route::get('/api/inventario', [InventarioProyectoController::class, 'getInventario'])->name('api.inventario');
    Route::get('/api/inventario/exportar', [InventarioProyectoController::class, 'exportar'])->name('api.inventario.exportar');
    Route::get('/api/inventario/resumen/{proyectoId}', [InventarioProyectoController::class, 'getResumenPorProyecto'])->name('api.inventario.resumen')->where('proyectoId', '[0-9]+');
    Route::get('/api/requisiciones', [RequisicionMaterialController::class, 'getRequisiciones'])->name('api.requisiciones');
    Route::post('/api/articulos/crear-temporal', [App\Http\Controllers\ArticuloController::class, 'crearTemporal'])->name('api.articulos.crear-temporal');
    Route::post('/api/articulos/buscar-o-crear', [App\Http\Controllers\ArticuloController::class, 'buscarOCrear'])->name('api.articulos.buscar-o-crear');
    Route::get('/api/movimientos/{id}', [MovimientoInventarioController::class, 'show'])->name('api.movimientos.show')->where('id', '[0-9]+');
    Route::get('/api/inventario/{id}', [InventarioProyectoController::class, 'show'])->name('api.inventario.show')->where('id', '[0-9]+');
    Route::post('/api/inventario', [InventarioProyectoController::class, 'store'])->name('api.inventario.store');
    Route::put('/api/inventario/{id}', [InventarioProyectoController::class, 'update'])->name('api.inventario.update')->where('id', '[0-9]+');
    Route::post('/api/inventario/{id}/agregar-stock', [InventarioProyectoController::class, 'agregarStock'])->name('api.inventario.agregar-stock')->where('id', '[0-9]+');
    Route::post('/api/inventario/{id}/retirar-stock', [InventarioProyectoController::class, 'retirarStock'])->name('api.inventario.retirar-stock')->where('id', '[0-9]+');
    Route::post('/api/inventario/{id}/transferir-stock', [InventarioProyectoController::class, 'transferirStock'])->name('api.inventario.transferir-stock')->where('id', '[0-9]+');
    Route::get('/api/requisiciones/{id}', [RequisicionMaterialController::class, 'show'])->name('api.requisiciones.show')->where('id', '[0-9]+');
    Route::post('/api/requisiciones', [RequisicionMaterialController::class, 'store'])->name('api.requisiciones.store');
    Route::post('/api/requisiciones/{id}/autorizar', [RequisicionMaterialController::class, 'autorizar'])->name('api.requisiciones.autorizar')->where('id', '[0-9]+');
    Route::post('/api/requisiciones/{id}/rechazar', [RequisicionMaterialController::class, 'rechazar'])->name('api.requisiciones.rechazar')->where('id', '[0-9]+');
    Route::get('/api/requisiciones/{id}/generar-surtido', [RequisicionMaterialController::class, 'generarSurtido'])->name('api.requisiciones.generar-surtido')->where('id', '[0-9]+');
    Route::post('/api/requisiciones/{id}/ejecutar-surtido', [RequisicionMaterialController::class, 'ejecutarSurtido'])->name('api.requisiciones.ejecutar-surtido')->where('id', '[0-9]+');
    Route::delete('/api/requisiciones/{id}', [RequisicionMaterialController::class, 'destroy'])->name('api.requisiciones.destroy')->where('id', '[0-9]+');
});

// ============================================
// COMPRAS
// ============================================
Route::prefix('compras')->name('compras.')->middleware('auth')->group(function () {
    Route::get('/requisicion', [RequisicionController::class, 'index'])->name('requisicion');
    Route::get('/autorizacion', function () { return view('compras.requisicion.autorizacion'); })->name('autorizacion');
    Route::get('/autorizaciones', function () { return view('compras.compras.autorizacion'); })->name('autorizaciones');
    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('gestion');
    Route::get('/almacenobra', function () {
        $proyectos = Proyecto::where('status', 'activo')->orderBy('nombre')->get();
        return view('compras.almacen.almacen', compact('proyectos'));
    })->name('almacen');

    Route::get('/api/proveedores', [ProveedorController::class, 'getData'])->name('api.proveedores');
    Route::post('/api/proveedores', [ProveedorController::class, 'store'])->name('api.proveedores.store');
    Route::get('/api/proveedores/exportar', [ProveedorController::class, 'exportar'])->name('api.proveedores.exportar');
    Route::get('/api/cuentas-contables', [ProveedorController::class, 'getCuentasContables'])->name('api.cuentas-contables');
    Route::get('/api/proveedores/{id}', [ProveedorController::class, 'show'])->name('api.proveedores.show')->where('id', '[0-9]+');
    Route::put('/api/proveedores/{id}', [ProveedorController::class, 'update'])->name('api.proveedores.update')->where('id', '[0-9]+');
    Route::delete('/api/proveedores/{id}', [ProveedorController::class, 'destroy'])->name('api.proveedores.destroy')->where('id', '[0-9]+');

    Route::get('/autorizaciones', [CotizacionController::class, 'autorizacionCotizaciones'])->name('autorizaciones.cotizaciones');

    Route::prefix('requisiciones')->name('requisiciones.')->group(function () {
        Route::get('/', [RequisicionController::class, 'index'])->name('index');
        Route::get('/generar-folio', [RequisicionController::class, 'generarFolio'])->name('generar-folio');
        Route::get('/proyectos', [RequisicionController::class, 'getProyectos'])->name('proyectos');
        Route::get('/areas', [RequisicionController::class, 'getAreas'])->name('areas');
        Route::get('/exportar/excel', [RequisicionController::class, 'exportar'])->name('exportar');
        Route::get('/articulos', [RequisicionController::class, 'getArticulos'])->name('articulos');
        Route::get('/personal', [RequisicionController::class, 'getPersonal'])->name('personal');
        Route::get('/personal-proyecto/{proyectoId}', [RequisicionController::class, 'getPersonalProyecto'])->name('personal.proyecto');
        Route::get('/{id}/validar-stock', [RequisicionController::class, 'validarStock'])->name('validar-stock')->where('id', '[0-9]+');
        Route::post('/{id}/generar-salida', [RequisicionController::class, 'generarSalida'])->name('generar-salida')->where('id', '[0-9]+');
        Route::post('/{id}/aprobar', [RequisicionController::class, 'aprobar'])->name('aprobar')->where('id', '[0-9]+');
        Route::post('/{id}/rechazar', [RequisicionController::class, 'rechazar'])->name('rechazar')->where('id', '[0-9]+');
        Route::post('/', [RequisicionController::class, 'store'])->name('store');
        Route::get('/{id}', [RequisicionController::class, 'show'])->name('show')->where('id', '[0-9]+');
        Route::put('/{id}', [RequisicionController::class, 'update'])->name('update')->where('id', '[0-9]+');
        Route::delete('/{id}', [RequisicionController::class, 'destroy'])->name('destroy')->where('id', '[0-9]+');
    });

    Route::prefix('autorizacion-requisiciones')->name('autorizacion.')->group(function () {
        Route::get('/get-data', [AutorizacionRequisicionController::class, 'getRequisiciones'])->name('get-data');
        Route::post('/{id}/autorizar', [AutorizacionRequisicionController::class, 'autorizar'])->name('autorizar');
        Route::post('/{id}/rechazar', [AutorizacionRequisicionController::class, 'rechazar'])->name('rechazar');
        Route::post('/{id}/revertir', [AutorizacionRequisicionController::class, 'revertirAutorizacion'])->name('revertir');
        Route::post('/{id}/reabrir', [AutorizacionRequisicionController::class, 'reabrir'])->name('reabrir');
        Route::get('/{id}/detalle', [AutorizacionRequisicionController::class, 'detalle'])->name('detalle');
        Route::get('/exportar', [AutorizacionRequisicionController::class, 'exportar'])->name('exportar');
    });

    Route::get('/ordenes', [CotizacionController::class, 'ordenesPendientes'])->name('ordenes');
    Route::get('/autorizacion-cotizaciones', [CotizacionController::class, 'autorizacionCotizaciones'])->name('autorizacion-cotizaciones');

    Route::prefix('cotizaciones')->name('cotizaciones.')->group(function () {
        Route::get('/', [CotizacionController::class, 'index'])->name('index');
        Route::get('/solicitar/{requisicionId}', [CotizacionController::class, 'solicitar'])->name('solicitar');
        Route::post('/', [CotizacionController::class, 'store'])->name('store');
        Route::get('/comparativo/{requisicionId}', [CotizacionController::class, 'comparativo'])->name('comparativo');
        Route::get('/comparativo-json/{requisicionId}', [CotizacionController::class, 'getComparativo'])->name('comparativo-json');
        Route::post('/seleccionar/{cotizacionId}', [CotizacionController::class, 'seleccionar'])->name('seleccionar');
        Route::get('/articulos/{requisicionId}', [CotizacionController::class, 'getArticulos'])->name('get-articulos');
        Route::get('/requisiciones-para-autorizar', [CotizacionController::class, 'requisicionesParaAutorizar'])->name('requisiciones-para-autorizar');
        Route::post('/autorizar-todas/{requisicionId}', [CotizacionController::class, 'autorizarTodasCotizaciones'])->name('autorizar-todas');
        Route::get('/{id}', [CotizacionController::class, 'show'])->name('show');
    });

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/pendientes-recepcion', [CompraRecepcionController::class, 'pendientes'])->name('pendientes-recepcion');
        Route::get('/pendientes-recepcion/{id}/detalle', [CompraRecepcionController::class, 'detalleCompra'])->name('pendientes-recepcion.detalle');
    });
});

// ============================================
// PROYECTOS
// ============================================
// Inmuebles (giro inmobiliario: remates y desarrollos)
Route::prefix('inmuebles')->name('inmuebles.')->middleware(['auth'])->group(function () {
    Route::get('/', [App\Http\Controllers\InmuebleController::class, 'index'])->name('index');
    Route::get('/nuevo', [App\Http\Controllers\InmuebleController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\InmuebleController::class, 'store'])->name('store');
    Route::post('/generar-lotes', [App\Http\Controllers\InmuebleController::class, 'generarLotes'])->name('generar-lotes');
    Route::get('/archivos/{archivo}', [App\Http\Controllers\InmuebleController::class, 'verArchivo'])->whereNumber('archivo')->name('archivo');
    Route::delete('/archivos/{archivo}', [App\Http\Controllers\InmuebleController::class, 'eliminarArchivo'])->whereNumber('archivo')->name('archivo.eliminar');
    Route::get('/{id}', [App\Http\Controllers\InmuebleController::class, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [App\Http\Controllers\InmuebleController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [App\Http\Controllers\InmuebleController::class, 'destroy'])->whereNumber('id')->name('destroy');
    Route::put('/{id}/plano-3d', [App\Http\Controllers\InmuebleController::class, 'guardarPlano3d'])->whereNumber('id')->name('plano3d');
    Route::post('/{id}/estatus', [App\Http\Controllers\InmuebleController::class, 'cambiarEstatus'])->whereNumber('id')->name('estatus');
    Route::post('/{id}/costos', [App\Http\Controllers\InmuebleController::class, 'guardarCosto'])->whereNumber('id')->name('costos.store');
    Route::delete('/{id}/costos/{costo}', [App\Http\Controllers\InmuebleController::class, 'eliminarCosto'])->whereNumber('id')->whereNumber('costo')->name('costos.destroy');
    Route::post('/{id}/archivos', [App\Http\Controllers\InmuebleController::class, 'subirArchivos'])->whereNumber('id')->name('archivos.store');
});

// Remates: embudo de oportunidades, análisis, calculadora de oferta, lista legal e inversionistas (fase 2 inmobiliaria)
Route::prefix('remates')->name('remates.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\RemateController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::get('/nuevo', [$c, 'create'])->name('create');
    Route::post('/', [$c, 'store'])->name('store');
    Route::get('/inversionistas', [$c, 'inversionistas'])->name('inversionistas');
    Route::post('/inversionistas', [$c, 'guardarInversionista'])->name('inversionistas.store');
    Route::put('/inversionistas/{inversionista}', [$c, 'guardarInversionista'])->whereNumber('inversionista')->name('inversionistas.update');
    Route::get('/archivos/{archivo}', [$c, 'verArchivo'])->whereNumber('archivo')->name('archivo');
    Route::delete('/archivos/{archivo}', [$c, 'eliminarArchivo'])->whereNumber('archivo')->name('archivo.eliminar');
    Route::get('/{id}', [$c, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [$c, 'destroy'])->whereNumber('id')->name('destroy');
    Route::post('/{id}/etapa', [$c, 'cambiarEtapa'])->whereNumber('id')->name('etapa');
    Route::post('/{id}/comparables', [$c, 'guardarComparable'])->whereNumber('id')->name('comparables.store');
    Route::delete('/{id}/comparables/{comparable}', [$c, 'eliminarComparable'])->whereNumber('id')->whereNumber('comparable')->name('comparables.destroy');
    Route::post('/{id}/lista', [$c, 'agregarPaso'])->whereNumber('id')->name('lista.store');
    Route::put('/{id}/lista/{paso}', [$c, 'actualizarPaso'])->whereNumber('id')->whereNumber('paso')->name('lista.update');
    Route::delete('/{id}/lista/{paso}', [$c, 'eliminarPaso'])->whereNumber('id')->whereNumber('paso')->name('lista.destroy');
    Route::post('/{id}/inversiones', [$c, 'guardarInversion'])->whereNumber('id')->name('inversiones.store');
    Route::delete('/{id}/inversiones/{inversion}', [$c, 'eliminarInversion'])->whereNumber('id')->whereNumber('inversion')->name('inversiones.destroy');
    Route::post('/{id}/archivos', [$c, 'subirArchivos'])->whereNumber('id')->name('archivos.store');
});

// Venta y cobranza de inmuebles: prospectos, apartados, plan de pagos, cobros, expediente, comisiones y postventa (fase 3 inmobiliaria)
Route::prefix('inmobiliaria')->name('inmobiliaria.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\VentaInmuebleController::class;
    Route::get('/ventas', [$c, 'index'])->name('ventas.index');
    Route::get('/ventas/nueva', [$c, 'create'])->name('ventas.create');
    Route::post('/ventas', [$c, 'store'])->name('ventas.store');
    Route::get('/ventas/{id}', [$c, 'show'])->whereNumber('id')->name('ventas.show');
    Route::put('/ventas/{id}', [$c, 'update'])->whereNumber('id')->name('ventas.update');
    Route::post('/ventas/{id}/estatus', [$c, 'cambiarEstatus'])->whereNumber('id')->name('ventas.estatus');
    Route::put('/ventas/{id}/plan', [$c, 'guardarPlan'])->whereNumber('id')->name('ventas.plan');
    Route::post('/ventas/{id}/cobros', [$c, 'cobrar'])->whereNumber('id')->name('ventas.cobrar');
    Route::post('/ventas/{id}/comision', [$c, 'programarComision'])->whereNumber('id')->name('ventas.comision');
    Route::get('/ventas/{id}/estado-cuenta', [$c, 'estadoCuenta'])->whereNumber('id')->name('ventas.estado-cuenta');
    Route::post('/ventas/{id}/documentos', [$c, 'subirDocumentos'])->whereNumber('id')->name('ventas.documentos');
    Route::post('/ventas/{id}/postventa', [$c, 'guardarPostventa'])->whereNumber('id')->name('ventas.postventa');
    Route::put('/ventas/{id}/postventa/{reporte}', [$c, 'guardarPostventa'])->whereNumber('id')->whereNumber('reporte')->name('ventas.postventa.update');
    Route::post('/cobros/{cobro}/anular', [$c, 'anularCobro'])->whereNumber('cobro')->name('ventas.cobro.anular');
    Route::get('/cobros/{cobro}/recibo', [$c, 'recibo'])->whereNumber('cobro')->name('ventas.recibo');
    Route::get('/documentos/{doc}', [$c, 'verDocumento'])->whereNumber('doc')->name('ventas.documento');
    Route::delete('/documentos/{doc}', [$c, 'eliminarDocumento'])->whereNumber('doc')->name('ventas.documento.eliminar');
    Route::post('/compradores', [$c, 'guardarComprador'])->name('compradores.store');
    Route::put('/compradores/{id}', [$c, 'guardarComprador'])->whereNumber('id')->name('compradores.update');
});

// Rentas: contratos de arrendamiento, inquilinos, expediente, inventario de entrega y terminación (fase 1 de rentas)
Route::prefix('inmobiliaria/rentas')->name('inmobiliaria.rentas.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\ArrendamientoController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::get('/nuevo', [$c, 'create'])->name('create');
    Route::post('/', [$c, 'store'])->name('store');
    Route::post('/inquilinos', [$c, 'guardarInquilino'])->name('inquilinos.store');
    Route::put('/inquilinos/{id}', [$c, 'guardarInquilino'])->whereNumber('id')->name('inquilinos.update');
    Route::get('/documentos/{doc}', [$c, 'verDocumento'])->whereNumber('doc')->name('documento');
    Route::delete('/documentos/{doc}', [$c, 'eliminarDocumento'])->whereNumber('doc')->name('documento.eliminar');
    Route::get('/{id}', [$c, 'show'])->whereNumber('id')->name('show');
    Route::put('/{id}', [$c, 'update'])->whereNumber('id')->name('update');
    Route::post('/{id}/firmar', [$c, 'firmar'])->whereNumber('id')->name('firmar');
    Route::post('/{id}/terminar', [$c, 'terminar'])->whereNumber('id')->name('terminar');
    Route::post('/{id}/cancelar', [$c, 'cancelar'])->whereNumber('id')->name('cancelar');
    Route::post('/{id}/entrega', [$c, 'entrega'])->whereNumber('id')->name('entrega');
    Route::put('/{id}/inventario', [$c, 'inventario'])->whereNumber('id')->name('inventario');
    Route::post('/{id}/documentos', [$c, 'subirDocumentos'])->whereNumber('id')->name('documentos');
    Route::get('/{id}/imprimir', [$c, 'imprimir'])->whereNumber('id')->name('imprimir');
    // Cobranza y CFDI (fase 2)
    Route::post('/{id}/cargos', [$c, 'cargoExtra'])->whereNumber('id')->name('cargos');
    Route::post('/{id}/cargos/generar', [$c, 'generarCargos'])->whereNumber('id')->name('cargos.generar');
    Route::post('/{id}/moratorios', [$c, 'cargarMoratorios'])->whereNumber('id')->name('moratorios');
    Route::post('/{id}/cobros', [$c, 'cobrar'])->whereNumber('id')->name('cobros');
    Route::put('/{id}/serie', [$c, 'serie'])->whereNumber('id')->name('serie');
    Route::post('/cargos/{cargo}/cancelar', [$c, 'cancelarCargo'])->whereNumber('cargo')->name('cargos.cancelar');
    Route::post('/cargos/{cargo}/facturar', [$c, 'facturar'])->whereNumber('cargo')->name('cargos.facturar');
    Route::post('/facturas/{factura}/timbrar', [$c, 'timbrar'])->whereNumber('factura')->name('facturas.timbrar');
    Route::post('/cobros/{cobro}/anular', [$c, 'anularCobro'])->whereNumber('cobro')->name('cobros.anular');
    Route::post('/cobros/{cobro}/complemento', [$c, 'complemento'])->whereNumber('cobro')->name('cobros.complemento');
    Route::get('/cobros/{cobro}/recibo', [$c, 'recibo'])->whereNumber('cobro')->name('cobros.recibo');
    Route::get('/{id}/estado-cuenta', [$c, 'estadoCuenta'])->whereNumber('id')->name('estado_cuenta');
    // Operación: ajustes, renovación, mantenimiento, gastos y desocupación (fase 3)
    Route::post('/{id}/ajustes', [$c, 'ajustar'])->whereNumber('id')->name('ajustes');
    Route::post('/{id}/renovar', [$c, 'renovar'])->whereNumber('id')->name('renovar');
    Route::delete('/ajustes/{ajuste}', [$c, 'eliminarAjuste'])->whereNumber('ajuste')->name('ajustes.eliminar');
    Route::post('/{id}/incidencias', [$c, 'guardarIncidencia'])->whereNumber('id')->name('incidencias');
    Route::put('/incidencias/{incidencia}', [$c, 'actualizarIncidencia'])->whereNumber('incidencia')->name('incidencias.update');
    Route::post('/incidencias/{incidencia}/cargar', [$c, 'cargarIncidencia'])->whereNumber('incidencia')->name('incidencias.cargar');
    Route::post('/incidencias/{incidencia}/gasto', [$c, 'gastoIncidencia'])->whereNumber('incidencia')->name('incidencias.gasto');
    Route::post('/{id}/gastos', [$c, 'registrarGasto'])->whereNumber('id')->name('gastos');
    Route::delete('/gastos/{gasto}', [$c, 'eliminarGasto'])->whereNumber('gasto')->name('gastos.eliminar');
    Route::post('/{id}/desocupacion', [$c, 'recibir'])->whereNumber('id')->name('desocupacion');
    Route::post('/{id}/deposito/aplicar', [$c, 'aplicarDeposito'])->whereNumber('id')->name('deposito.aplicar');
    Route::post('/{id}/deposito/devolver', [$c, 'devolverDeposito'])->whereNumber('id')->name('deposito.devolver');
    Route::post('/{id}/deposito/anular-devolucion', [$c, 'anularDevolucion'])->whereNumber('id')->name('deposito.anular');
});

// Rentas, fase 4: tablero de rentas y cierre contable del arrendamiento (activo fijo, depreciación, depósitos)
Route::prefix('inmobiliaria/rentas')->name('inmobiliaria.rentas.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\RentasAnalisisController::class;
    Route::get('/tablero', [$c, 'tablero'])->name('tablero');
    Route::get('/contabilidad', [$c, 'contabilidad'])->name('contabilidad');
    Route::get('/contabilidad/vista', [$c, 'vistaPrevia'])->name('contabilidad.vista');
    Route::put('/contabilidad/cuentas', [$c, 'guardarCuentas'])->name('contabilidad.cuentas');
    Route::post('/contabilidad/cuentas/crear', [$c, 'crearCuentas'])->name('contabilidad.cuentas.crear');
    Route::put('/contabilidad/parametros', [$c, 'parametros'])->name('contabilidad.parametros');
    Route::put('/contabilidad/terreno/{inmueble}', [$c, 'terreno'])->whereNumber('inmueble')->name('contabilidad.terreno');
    Route::post('/contabilidad/generar', [$c, 'generar'])->name('contabilidad.generar');
    Route::delete('/contabilidad/polizas/{poliza}', [$c, 'deshacer'])->whereNumber('poliza')->name('contabilidad.deshacer');
});

// Desarrollos con lotes: terreno y trámites, prototipos, plano, avance de obra por vivienda y reparto de costos (fase 4 inmobiliaria)
Route::prefix('desarrollos')->name('desarrollos.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\DesarrolloController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::get('/tramites/{tramite}/archivo', [$c, 'verArchivoTramite'])->whereNumber('tramite')->name('tramites.archivo');
    Route::get('/prototipos/{prototipo}/modelo', [$c, 'verModelo'])->whereNumber('prototipo')->name('prototipos.modelo');
    Route::get('/{proyecto}', [$c, 'show'])->whereNumber('proyecto')->name('show');
    Route::put('/{proyecto}', [$c, 'guardar'])->whereNumber('proyecto')->name('guardar');
    Route::post('/{proyecto}/tramites', [$c, 'guardarTramite'])->whereNumber('proyecto')->name('tramites.store');
    Route::put('/{proyecto}/tramites/{tramite}', [$c, 'guardarTramite'])->whereNumber('proyecto')->whereNumber('tramite')->name('tramites.update');
    Route::delete('/{proyecto}/tramites/{tramite}', [$c, 'eliminarTramite'])->whereNumber('proyecto')->whereNumber('tramite')->name('tramites.destroy');
    Route::post('/{proyecto}/tramites/{tramite}/archivo', [$c, 'archivoTramite'])->whereNumber('proyecto')->whereNumber('tramite')->name('tramites.subir');
    Route::post('/{proyecto}/prototipos', [$c, 'guardarPrototipo'])->whereNumber('proyecto')->name('prototipos.store');
    Route::put('/{proyecto}/prototipos/{prototipo}', [$c, 'guardarPrototipo'])->whereNumber('proyecto')->whereNumber('prototipo')->name('prototipos.update');
    Route::delete('/{proyecto}/prototipos/{prototipo}', [$c, 'eliminarPrototipo'])->whereNumber('proyecto')->whereNumber('prototipo')->name('prototipos.destroy');
    Route::post('/{proyecto}/prototipos/{prototipo}/modelo', [$c, 'subirModelo'])->whereNumber('proyecto')->whereNumber('prototipo')->name('prototipos.modelo.subir');
    Route::put('/{proyecto}/prototipos/{prototipo}/modelo', [$c, 'girarModelo'])->whereNumber('proyecto')->whereNumber('prototipo')->name('prototipos.modelo.girar');
    Route::put('/{proyecto}/acomodo-3d', [$c, 'guardarAcomodo3d'])->whereNumber('proyecto')->name('acomodo3d');
    Route::delete('/{proyecto}/prototipos/{prototipo}/modelo', [$c, 'quitarModelo'])->whereNumber('proyecto')->whereNumber('prototipo')->name('prototipos.modelo.quitar');
    Route::post('/{proyecto}/asignar-prototipo', [$c, 'asignarPrototipo'])->whereNumber('proyecto')->name('asignar-prototipo');
    Route::post('/{proyecto}/avance', [$c, 'avance'])->whereNumber('proyecto')->name('avance');
    Route::post('/{proyecto}/precios', [$c, 'precios'])->whereNumber('proyecto')->name('precios');
    Route::put('/{proyecto}/costos', [$c, 'clasificarCostos'])->whereNumber('proyecto')->name('costos');
});

// BI y contabilidad inmobiliaria: tablero de indicadores y cierre contable mensual de obra propia (fase 5 inmobiliaria)
Route::prefix('inmobiliaria')->name('inmobiliaria.')->middleware(['auth'])->group(function () {
    $c = App\Http\Controllers\InmobiliariaController::class;
    Route::get('/tablero', [$c, 'bi'])->name('bi');
    Route::get('/contabilidad', [$c, 'contabilidad'])->name('contabilidad');
    Route::get('/contabilidad/vista', [$c, 'vistaPrevia'])->name('contabilidad.vista');
    Route::put('/contabilidad/cuentas', [$c, 'guardarCuentas'])->name('contabilidad.cuentas');
    Route::post('/contabilidad/cuentas/crear', [$c, 'crearCuentas'])->name('contabilidad.cuentas.crear');
    Route::post('/contabilidad/generar', [$c, 'generar'])->name('contabilidad.generar');
    Route::delete('/contabilidad/polizas/{poliza}', [$c, 'deshacer'])->whereNumber('poliza')->name('contabilidad.deshacer');
});

Route::prefix('proyectos')->name('proyectos.')->middleware(['auth'])->group(function () {


    // API Contratistas
    Route::prefix('api')->group(function () {
        Route::get('/contratistas/dashboard', [App\Http\Controllers\ContratistaController::class, 'dashboard'])->name('api.contratistas.dashboard');
        Route::get('/contratistas/estadisticas', [App\Http\Controllers\ContratistaController::class, 'estadisticasGlobales'])->name('api.contratistas.estadisticas');
        Route::get('/contratistas/top', [App\Http\Controllers\ContratistaController::class, 'topContratistas'])->name('api.contratistas.top');
        Route::get('/contratistas', [App\Http\Controllers\ContratistaController::class, 'indexContratistas'])->name('api.contratistas.index');
        Route::post('/contratistas', [App\Http\Controllers\ContratistaController::class, 'storeContratista'])->name('api.contratistas.store');
        Route::get('/asignaciones', [App\Http\Controllers\ContratistaController::class, 'indexAsignaciones'])->name('api.asignaciones.index');
        Route::post('/asignaciones', [App\Http\Controllers\ContratistaController::class, 'storeAsignacion'])->name('api.asignaciones.store');
        Route::get('/gastos', [App\Http\Controllers\ContratistaController::class, 'indexGastos'])->name('api.gastos.index');
        Route::post('/gastos', [App\Http\Controllers\ContratistaController::class, 'storeGasto'])->name('api.gastos.store');
        Route::get('/pagos', [App\Http\Controllers\ContratistaController::class, 'indexPagos'])->name('api.pagos.index');
        Route::post('/pagos', [App\Http\Controllers\ContratistaController::class, 'storePago'])->name('api.pagos.store');
        Route::get('/alertas', [App\Http\Controllers\ContratistaController::class, 'indexAlertas'])->name('api.alertas.index');
        Route::post('/alertas/leer-todas', [App\Http\Controllers\ContratistaController::class, 'marcarTodasAlertasLeidas'])->name('api.alertas.leer-todas');
        Route::get('/catalogos/proyectos', [App\Http\Controllers\ContratistaController::class, 'proyectosDisponibles'])->name('api.catalogos.proyectos');
        Route::get('/asignaciones/{id}', [App\Http\Controllers\ContratistaController::class, 'showAsignacion'])->where('id', '[0-9]+')->name('api.asignaciones.show');
        Route::put('/asignaciones/{id}', [App\Http\Controllers\ContratistaController::class, 'updateAsignacion'])->where('id', '[0-9]+')->name('api.asignaciones.update');
        Route::delete('/asignaciones/{id}', [App\Http\Controllers\ContratistaController::class, 'destroyAsignacion'])->where('id', '[0-9]+')->name('api.asignaciones.destroy');
        Route::get('/gastos/{id}', [App\Http\Controllers\ContratistaController::class, 'showGasto'])->where('id', '[0-9]+')->name('api.gastos.show');
        Route::put('/gastos/{id}', [App\Http\Controllers\ContratistaController::class, 'updateGasto'])->where('id', '[0-9]+')->name('api.gastos.update');
        Route::delete('/gastos/{id}', [App\Http\Controllers\ContratistaController::class, 'destroyGasto'])->where('id', '[0-9]+')->name('api.gastos.destroy');
        Route::post('/gastos/{id}/pagar', [App\Http\Controllers\ContratistaController::class, 'marcarGastoPagado'])->where('id', '[0-9]+')->name('api.gastos.pagar');
        Route::get('/pagos/{id}', [App\Http\Controllers\ContratistaController::class, 'showPago'])->where('id', '[0-9]+')->name('api.pagos.show');
        Route::delete('/pagos/{id}', [App\Http\Controllers\ContratistaController::class, 'destroyPago'])->where('id', '[0-9]+')->name('api.pagos.destroy');
        Route::post('/alertas/{id}/leer', [App\Http\Controllers\ContratistaController::class, 'marcarAlertaLeida'])->where('id', '[0-9]+')->name('api.alertas.leer');
        Route::get('/contratistas/{id}', [App\Http\Controllers\ContratistaController::class, 'showContratista'])->where('id', '[0-9]+')->name('api.contratistas.show');
        Route::put('/contratistas/{id}', [App\Http\Controllers\ContratistaController::class, 'updateContratista'])->where('id', '[0-9]+')->name('api.contratistas.update');
        Route::delete('/contratistas/{id}', [App\Http\Controllers\ContratistaController::class, 'destroyContratista'])->where('id', '[0-9]+')->name('api.contratistas.destroy');
        Route::get('/catalogos/proyectos/{id}/partidas', [App\Http\Controllers\ContratistaController::class, 'partidasProyecto'])->where('id', '[0-9]+')->name('api.catalogos.partidas');
        Route::get('/contratistas/{id}/documentos', [App\Http\Controllers\ContratistaController::class, 'getDocumentos'])->where('id', '[0-9]+')->name('api.contratistas.documentos');
        Route::delete('/documentos-contratista/{id}', [App\Http\Controllers\ContratistaController::class, 'eliminarDocumento'])->where('id', '[0-9]+')->name('api.documentos-contratista.eliminar');
        Route::get('/documentos-contratista/{id}/descargar', [App\Http\Controllers\ContratistaController::class, 'descargarDocumento'])->where('id', '[0-9]+')->name('api.documentos-contratista.descargar');
        // Subcontratos: contrato, catálogo, convenios, estimaciones y pagos
        Route::get('/asignaciones/{id}/subcontrato', [App\Http\Controllers\SubcontratoController::class, 'estado'])->where('id', '[0-9]+')->name('api.subcontratos.estado');
        Route::post('/asignaciones/{id}/subcontrato', [App\Http\Controllers\SubcontratoController::class, 'crear'])->where('id', '[0-9]+')->name('api.subcontratos.crear');
        Route::put('/subcontratos/{id}', [App\Http\Controllers\SubcontratoController::class, 'actualizar'])->where('id', '[0-9]+')->name('api.subcontratos.actualizar');
        Route::put('/subcontratos/{id}/conceptos', [App\Http\Controllers\SubcontratoController::class, 'conceptos'])->where('id', '[0-9]+')->name('api.subcontratos.conceptos');
        Route::post('/subcontratos/{id}/activar', [App\Http\Controllers\SubcontratoController::class, 'activar'])->where('id', '[0-9]+')->name('api.subcontratos.activar');
        Route::post('/subcontratos/{id}/estatus', [App\Http\Controllers\SubcontratoController::class, 'estatus'])->where('id', '[0-9]+')->name('api.subcontratos.estatus');
        Route::post('/subcontratos/{id}/convenios', [App\Http\Controllers\SubcontratoController::class, 'convenio'])->where('id', '[0-9]+')->name('api.subcontratos.convenio');
        Route::post('/subcontratos/{id}/estimaciones/preview', [App\Http\Controllers\SubcontratoController::class, 'previsualizar'])->where('id', '[0-9]+')->name('api.subcontratos.preview');
        Route::post('/subcontratos/{id}/estimaciones', [App\Http\Controllers\SubcontratoController::class, 'guardarEstimacion'])->where('id', '[0-9]+')->name('api.subcontratos.estimaciones.store');
        Route::post('/subcontratos/{id}/pagos', [App\Http\Controllers\SubcontratoController::class, 'pago'])->where('id', '[0-9]+')->name('api.subcontratos.pagos.store');
        Route::put('/estimaciones-subcontrato/{estimacion}', [App\Http\Controllers\SubcontratoController::class, 'actualizarEstimacion'])->where('estimacion', '[0-9]+')->name('api.estimaciones-subcontrato.update');
        Route::get('/estimaciones-subcontrato/{estimacion}/pdf', [App\Http\Controllers\SubcontratoController::class, 'pdfEstimacion'])->where('estimacion', '[0-9]+')->name('api.estimaciones-subcontrato.pdf');
        Route::post('/estimaciones-subcontrato/{estimacion}/{accion}', [App\Http\Controllers\SubcontratoController::class, 'accionEstimacion'])->where(['estimacion' => '[0-9]+', 'accion' => 'revisar|autorizar|rechazar|cancelar'])->name('api.estimaciones-subcontrato.accion');
        Route::delete('/pagos-subcontrato/{id}', [App\Http\Controllers\SubcontratoController::class, 'eliminarPago'])->where('id', '[0-9]+')->name('api.pagos-subcontrato.destroy');
        Route::post('/subcontratos/{id}/facturas', [App\Http\Controllers\SubcontratoController::class, 'cargarFactura'])->where('id', '[0-9]+')->name('api.subcontratos.facturas.store');
        Route::delete('/facturas-subcontrato/{id}', [App\Http\Controllers\SubcontratoController::class, 'eliminarFactura'])->where('id', '[0-9]+')->name('api.facturas-subcontrato.destroy');
        Route::post('/facturas-subcontrato/{id}/sat', [App\Http\Controllers\SubcontratoController::class, 'reconsultarFactura'])->where('id', '[0-9]+')->name('api.facturas-subcontrato.sat');
        Route::get('/facturas-subcontrato/{id}/xml', [App\Http\Controllers\SubcontratoController::class, 'xmlFactura'])->where('id', '[0-9]+')->name('api.facturas-subcontrato.xml');
        Route::delete('/solicitudes-subcontrato/{id}', [App\Http\Controllers\SubcontratoController::class, 'cancelarSolicitud'])->where('id', '[0-9]+')->name('api.solicitudes-subcontrato.destroy');
        Route::post('/solicitudes-subcontrato/{id}/aplicar', [App\Http\Controllers\SubcontratoController::class, 'aplicarSolicitud'])->where('id', '[0-9]+')->name('api.solicitudes-subcontrato.aplicar');
        Route::get('/subcontratos/{id}/finiquito', [App\Http\Controllers\SubcontratoController::class, 'finiquito'])->where('id', '[0-9]+')->name('api.subcontratos.finiquito');
        // Cumplimiento de contratistas (REPSE, opiniones, cuotas, SIROC)
        Route::get('/cumplimiento/semaforos', [App\Http\Controllers\CumplimientoContratistaController::class, 'semaforos'])->name('api.cumplimiento.semaforos');
        Route::get('/contratistas/{id}/cumplimiento', [App\Http\Controllers\CumplimientoContratistaController::class, 'estado'])->where('id', '[0-9]+')->name('api.cumplimiento.estado');
        Route::put('/contratistas/{id}/cumplimiento', [App\Http\Controllers\CumplimientoContratistaController::class, 'configurar'])->where('id', '[0-9]+')->name('api.cumplimiento.configurar');
        Route::post('/contratistas/{id}/cumplimiento/documentos', [App\Http\Controllers\CumplimientoContratistaController::class, 'subir'])->where('id', '[0-9]+')->name('api.cumplimiento.subir');
        Route::get('/documentos-cumplimiento/{id}/archivo', [App\Http\Controllers\CumplimientoContratistaController::class, 'descargar'])->where('id', '[0-9]+')->name('api.cumplimiento.descargar');
        Route::delete('/documentos-cumplimiento/{id}', [App\Http\Controllers\CumplimientoContratistaController::class, 'eliminar'])->where('id', '[0-9]+')->name('api.cumplimiento.eliminar');
        Route::post('/documentos-cumplimiento/{id}/{accion}', [App\Http\Controllers\CumplimientoContratistaController::class, 'revisar'])->where(['id' => '[0-9]+', 'accion' => 'aprobar|rechazar'])->name('api.cumplimiento.revisar');
        // Contratistas fase 4: órdenes de trabajo, bitácora del contrato, desempeño y accesos al portal
        Route::get('/subcontratos/{id}/ordenes', [App\Http\Controllers\ContratistaOperacionController::class, 'ordenes'])->where('id', '[0-9]+')->name('api.subcontratos.ordenes');
        Route::post('/subcontratos/{id}/ordenes', [App\Http\Controllers\ContratistaOperacionController::class, 'crearOrden'])->where('id', '[0-9]+')->name('api.subcontratos.ordenes.store');
        Route::put('/ordenes-contratista/{id}', [App\Http\Controllers\ContratistaOperacionController::class, 'actualizarOrden'])->where('id', '[0-9]+')->name('api.ordenes-contratista.update');
        Route::get('/ordenes-contratista/{id}/pdf', [App\Http\Controllers\ContratistaOperacionController::class, 'pdfOrden'])->where('id', '[0-9]+')->name('api.ordenes-contratista.pdf');
        Route::post('/ordenes-contratista/{id}/{accion}', [App\Http\Controllers\ContratistaOperacionController::class, 'accionOrden'])->where(['id' => '[0-9]+', 'accion' => 'aceptar|rechazar|avance|terminar|verificar|regresar|cancelar'])->name('api.ordenes-contratista.accion');
        Route::get('/subcontratos/{id}/bitacora', [App\Http\Controllers\ContratistaOperacionController::class, 'bitacora'])->where('id', '[0-9]+')->name('api.subcontratos.bitacora');
        Route::post('/subcontratos/{id}/bitacora', [App\Http\Controllers\ContratistaOperacionController::class, 'registrarBitacora'])->where('id', '[0-9]+')->name('api.subcontratos.bitacora.store');
        Route::post('/bitacora-contrato/{id}/estado', [App\Http\Controllers\ContratistaOperacionController::class, 'estadoBitacora'])->where('id', '[0-9]+')->name('api.bitacora-contrato.estado');
        Route::get('/contratistas/{id}/desempeno', [App\Http\Controllers\ContratistaOperacionController::class, 'desempeno'])->where('id', '[0-9]+')->name('api.contratistas.desempeno');
        Route::post('/contratistas/{id}/evaluaciones', [App\Http\Controllers\ContratistaOperacionController::class, 'evaluar'])->where('id', '[0-9]+')->name('api.contratistas.evaluaciones.store');
        Route::delete('/evaluaciones-contratista/{id}', [App\Http\Controllers\ContratistaOperacionController::class, 'eliminarEvaluacion'])->where('id', '[0-9]+')->name('api.evaluaciones-contratista.destroy');
        Route::get('/contratistas/{id}/portal-accesos', [App\Http\Controllers\ContratistaOperacionController::class, 'accesos'])->where('id', '[0-9]+')->name('api.contratistas.portal-accesos');
        Route::post('/contratistas/{id}/portal-accesos', [App\Http\Controllers\ContratistaOperacionController::class, 'generarAcceso'])->where('id', '[0-9]+')->name('api.contratistas.portal-accesos.store');
        Route::delete('/portal-accesos/{id}', [App\Http\Controllers\ContratistaOperacionController::class, 'revocarAcceso'])->where('id', '[0-9]+')->name('api.portal-accesos.destroy');
    });

    Route::get('/contratistas', [App\Http\Controllers\ContratistaController::class, 'indexContratistasView'])->name('contratistas.index');
    Route::get('/contratistas/create', [App\Http\Controllers\ContratistaController::class, 'create'])->name('contratistas.create');
    Route::get('/contratistas/{id}/edit', [App\Http\Controllers\ContratistaController::class, 'edit'])->where('id', '[0-9]+')->name('contratistas.edit');
    Route::get('/contratistas/{id}', [App\Http\Controllers\ContratistaController::class, 'showContratistaView'])->where('id', '[0-9]+')->name('contratistas.show');
    Route::get('/contratistas/asignaciones/{id}/contrato', [App\Http\Controllers\SubcontratoController::class, 'vista'])->where('id', '[0-9]+')->name('contratistas.contrato');
    Route::get('/contratistas/{id}/estado-cuenta', [App\Http\Controllers\SubcontratoController::class, 'estadoCuenta'])->where('id', '[0-9]+')->name('contratistas.estado-cuenta');
    Route::get('/contratistas/{id}/cumplimiento', [App\Http\Controllers\CumplimientoContratistaController::class, 'vista'])->where('id', '[0-9]+')->name('contratistas.cumplimiento');
    Route::get('/contratistas/{id}/desempeno', [App\Http\Controllers\ContratistaOperacionController::class, 'vistaDesempeno'])->where('id', '[0-9]+')->name('contratistas.desempeno');

    Route::get('/cartera', [ProyectoController::class, 'index'])->name('cartera');
    Route::get('/dashboard', [ProyectoController::class, 'dashboard'])->name('dashboard');
    Route::get('/alta', [ProyectoController::class, 'create'])->name('alta');
    Route::get('/create', [ProyectoController::class, 'create'])->name('create');
    Route::post('/', [ProyectoController::class, 'store'])->name('store');
    Route::get('/buscar/cliente', [ProyectoController::class, 'buscarCliente'])->name('buscar-cliente');

    Route::get('/presupuestos', function () { return view('proyectos.presupuestos.presupuestos'); })->name('presupuestos');
    Route::get('/presupuesto', function () { return view('proyectos.presupuestos.presupuesto'); })->name('presupuesto_proyecto');
    Route::get('/real', function () { return view('proyectos.presupuestos.real'); })->name('real');

    Route::get('/hitos', [HitoController::class, 'index'])->name('hitos');
    Route::get('/hitos/data', [HitoController::class, 'getHitos'])->name('hitos.data');
    Route::get('/hitos/estadisticas', [HitoController::class, 'estadisticas'])->name('hitos.stats');
    Route::get('/hitos/{id}', [HitoController::class, 'show'])->name('hitos.show');
    Route::post('/hitos', [HitoController::class, 'store'])->name('hitos.store');
    Route::put('/hitos/{id}', [HitoController::class, 'update'])->name('hitos.update');
    Route::put('/hitos/{id}/estado', [HitoController::class, 'cambiarEstado'])->name('hitos.estado');
    Route::delete('/hitos/{id}', [HitoController::class, 'destroy'])->name('hitos.destroy');

    Route::get('/bitacora', [BitacoraController::class, 'index'])->name('bitacora');
    Route::get('/asignacion', [AsignacionPersonalController::class, 'asignada'])->name('asignada');

    Route::prefix('personal-asignado')->name('personal-asignado.')->group(function () {
        Route::get('/', [AsignacionPersonalController::class, 'index'])->name('index');
        Route::get('/estadisticas', [AsignacionPersonalController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [AsignacionPersonalController::class, 'exportar'])->name('exportar');
        Route::get('/catalogos/empleados', [AsignacionPersonalController::class, 'empleados'])->name('catalogos.empleados');
        Route::get('/catalogos/proyectos', [AsignacionPersonalController::class, 'proyectos'])->name('catalogos.proyectos');
        Route::get('/catalogos/puestos', [AsignacionPersonalController::class, 'puestos'])->name('catalogos.puestos');
        Route::get('/{id}/proyectos-reasignar', [AsignacionPersonalController::class, 'proyectosParaReasignar'])->name('proyectos-reasignar')->where('id', '[0-9]+');
        Route::post('/', [AsignacionPersonalController::class, 'store'])->name('store');
        Route::post('/{id}/reasignar', [AsignacionPersonalController::class, 'reasignar'])->name('reasignar')->where('id', '[0-9]+');
        Route::put('/{id}', [AsignacionPersonalController::class, 'update'])->name('update')->where('id', '[0-9]+');
        Route::delete('/{id}', [AsignacionPersonalController::class, 'destroy'])->name('destroy')->where('id', '[0-9]+');
        Route::patch('/{id}/status', [AsignacionPersonalController::class, 'cambiarStatus'])->name('cambiar-status')->where('id', '[0-9]+');
        Route::get('/{id}', [AsignacionPersonalController::class, 'show'])->name('show')->where('id', '[0-9]+');

        Route::get('/exportar-pdf', [AsignacionPersonalController::class, 'exportarPdf'])->name('exportar-pdf');
    });

    Route::get('/flotillas', [AsistenciaCuadrillaController::class, 'flotillas'])->name('flotillas');

    Route::prefix('asistencia-cuadrillas')->name('asistencia-cuadrillas.')->group(function () {
        Route::post('/asistencias/tomar', [AsistenciaCuadrillaController::class, 'tomarAsistencia'])->name('asistencias.tomar');
        Route::get('/asistencias/exportar', [AsistenciaCuadrillaController::class, 'exportarAsistencia'])->name('asistencias.exportar');
        Route::get('/cuadrillas/asignaciones', [AsistenciaCuadrillaController::class, 'getAsignaciones'])->name('cuadrillas.asignaciones');
        Route::post('/cuadrillas/asignar', [AsistenciaCuadrillaController::class, 'asignarEmpleado'])->name('cuadrillas.asignar');
        Route::delete('/cuadrillas/asignaciones/{empleadoId}', [AsistenciaCuadrillaController::class, 'removerAsignacion'])->name('cuadrillas.asignaciones.remover');
        Route::get('/estadisticas', [AsistenciaCuadrillaController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/reporte-mensual', [AsistenciaCuadrillaController::class, 'reporteMensual'])->name('reporte-mensual');
        Route::get('/catalogos', [AsistenciaCuadrillaController::class, 'catalogos'])->name('catalogos');
        Route::get('/asistencias', [AsistenciaCuadrillaController::class, 'indexAsistencia'])->name('asistencias.index');
        Route::post('/asistencias', [AsistenciaCuadrillaController::class, 'storeAsistencia'])->name('asistencias.store');
        Route::get('/cuadrillas', [AsistenciaCuadrillaController::class, 'indexCuadrillas'])->name('cuadrillas.index');
        Route::post('/cuadrillas', [AsistenciaCuadrillaController::class, 'storeCuadrilla'])->name('cuadrillas.store');
        Route::get('/asistencias/{id}', [AsistenciaCuadrillaController::class, 'showAsistencia'])->name('asistencias.show');
        Route::put('/asistencias/{id}', [AsistenciaCuadrillaController::class, 'updateAsistencia'])->name('asistencias.update');
        Route::get('/cuadrillas/{id}', [AsistenciaCuadrillaController::class, 'showCuadrilla'])->name('cuadrillas.show');
        Route::put('/cuadrillas/{id}', [AsistenciaCuadrillaController::class, 'updateCuadrilla'])->name('cuadrillas.update');
        Route::delete('/cuadrillas/{id}', [AsistenciaCuadrillaController::class, 'destroyCuadrilla'])->name('cuadrillas.destroy');
        Route::get('/cuadrillas/{id}/personal', [AsistenciaCuadrillaController::class, 'personalPorCuadrilla'])->name('cuadrillas.personal');

       
    });

    Route::get('/maquinas', [MaquinariaController::class, 'maquinas'])->name('asignacion');

    Route::prefix('maquinaria')->name('maquinaria.')->group(function () {
        Route::get('/catalogos', [MaquinariaController::class, 'catalogos'])->name('catalogos');
        Route::get('/estadisticas', [MaquinariaController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [MaquinariaController::class, 'exportar'])->name('exportar');
        Route::get('/asignaciones/activas', [MaquinariaController::class, 'asignacionesActivas'])->name('asignaciones.activas');
        Route::post('/asignar', [MaquinariaController::class, 'asignar'])->name('asignar');
        Route::post('/mantenimientos', [MaquinariaController::class, 'registrarMantenimiento'])->name('mantenimientos.store');
        Route::post('/combustible/consumo', [MaquinariaController::class, 'registrarConsumo'])->name('combustible.consumo');
        Route::get('/mantenimientos/list', [MaquinariaController::class, 'getMantenimientos'])->name('mantenimientos.list');
        Route::get('/combustible/historial', [MaquinariaController::class, 'historialCombustible'])->name('combustible.historial');
        Route::get('/asignaciones/{id}', [MaquinariaController::class, 'showAsignacion'])->name('asignaciones.show');
        Route::put('/asignaciones/{id}', [MaquinariaController::class, 'updateAsignacion'])->name('asignaciones.update');
        Route::get('/combustible/{id}', [MaquinariaController::class, 'showCombustible'])->name('combustible.show');
        Route::put('/combustible/{id}', [MaquinariaController::class, 'updateCombustible'])->name('combustible.update');
        Route::post('/{id}/devolver', [MaquinariaController::class, 'devolver'])->name('devolver');
        Route::get('/{activoId}/mantenimientos', [MaquinariaController::class, 'mantenimientos'])->name('mantenimientos.index');
        Route::get('/{activoId}/combustible', [MaquinariaController::class, 'combustible'])->name('combustible.index');
        Route::get('/', [MaquinariaController::class, 'index'])->name('index');
        Route::post('/', [MaquinariaController::class, 'store'])->name('store');
        Route::get('/{id}', [MaquinariaController::class, 'show'])->name('show');
        Route::put('/{id}', [MaquinariaController::class, 'update'])->name('update');
        Route::delete('/{id}', [MaquinariaController::class, 'destroy'])->name('destroy');
    });

    Route::get('/control', function () { return view('proyectos.maquinaria.control'); })->name('control');
    Route::get('/bitaherramienta', function () { return view('proyectos.maquinaria.bitacora'); })->name('bita');
    Route::get('/mantenimiento', function () { return view('proyectos.maquinaria.mantenimiento'); })->name('mantenimiento');

    Route::prefix('maquinaria/mantenimiento')->name('maquinaria.mantenimiento.')->group(function () {
        Route::get('/estadisticas', [MaquinariaController::class, 'getEstadisticasMantenimiento'])->name('estadisticas');
        Route::get('/list', [MaquinariaController::class, 'getListadoMantenimientos'])->name('list');
        Route::get('/activos', [MaquinariaController::class, 'getMantenimientosActivos'])->name('activos');
        Route::get('/programados', [MaquinariaController::class, 'getMantenimientosProgramados'])->name('programados');
        Route::get('/historial', [MaquinariaController::class, 'getHistorialMantenimientos'])->name('historial');
        Route::get('/costos', [MaquinariaController::class, 'getCostosMantenimiento'])->name('costos');
        Route::get('/alertas', [MaquinariaController::class, 'getAlertasMantenimiento'])->name('alertas');
        Route::post('/registrar', [MaquinariaController::class, 'storeMantenimiento'])->name('registrar');
        Route::post('/{id}/completar', [MaquinariaController::class, 'completarMantenimiento'])->name('completar');
        Route::post('/{id}/iniciar', [MaquinariaController::class, 'iniciarMantenimiento'])->name('iniciar');
        Route::post('/{id}/cerrar', [MaquinariaController::class, 'cerrarMantenimiento'])->name('cerrar');
        Route::get('/{id}', [MaquinariaController::class, 'getDetalleMantenimiento'])->name('detalle');
        Route::put('/{id}', [MaquinariaController::class, 'updateMantenimiento'])->name('update');
        Route::get('/exportar/excel', [MaquinariaController::class, 'exportarMantenimientosExcel'])->name('exportar.excel');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/planos', [App\Http\Controllers\DocumentosController::class, 'index'])->name('planos');
        Route::prefix('documentos-api')->group(function () {
            Route::get('/resumen', [App\Http\Controllers\DocumentosController::class, 'resumen']);
            Route::get('/contratos', [App\Http\Controllers\DocumentosController::class, 'contratos']);
            Route::get('/contrato/{id}', [App\Http\Controllers\DocumentosController::class, 'contratoDetalle']);
            Route::post('/contrato', [App\Http\Controllers\DocumentosController::class, 'storeContrato']);
            Route::put('/contrato/{id}', [App\Http\Controllers\DocumentosController::class, 'updateContrato']);
            Route::delete('/contrato/{id}', [App\Http\Controllers\DocumentosController::class, 'deleteContrato']);
            Route::get('/planos', [App\Http\Controllers\DocumentosController::class, 'planos']);
            Route::get('/plano/{id}', [App\Http\Controllers\DocumentosController::class, 'planoDetalle']);
            Route::post('/plano', [App\Http\Controllers\DocumentosController::class, 'storePlano']);
            Route::put('/plano/{id}', [App\Http\Controllers\DocumentosController::class, 'updatePlano']);
            Route::delete('/plano/{id}', [App\Http\Controllers\DocumentosController::class, 'deletePlano']);
            Route::get('/versiones', [App\Http\Controllers\DocumentosController::class, 'historialVersiones']);
            Route::get('/version/{id}/descargar', [App\Http\Controllers\DocumentosController::class, 'descargarVersion']);
            Route::post('/subir', [App\Http\Controllers\DocumentosController::class, 'subirDocumento']);
            Route::get('/descargar/{id}', [App\Http\Controllers\DocumentosController::class, 'descargarDocumento']);
            Route::get('/exportar/excel', [App\Http\Controllers\DocumentosController::class, 'exportarExcel']);
            Route::get('/reporte/pdf', [App\Http\Controllers\DocumentosController::class, 'reportePdf']);
        });
    });

    Route::get('/permisos', function () { return view('proyectos.documentacion.permisos'); })->name('permisos');
    Route::get('/evidencia', [EvidenciaController::class, 'index'])->name('evidencia');

    Route::prefix('evidencias-api')->group(function () {
        Route::get('/resumen', [EvidenciaController::class, 'resumen']);
        Route::get('/listar', [EvidenciaController::class, 'listar']);
        Route::get('/galeria', [EvidenciaController::class, 'galeria']);
        Route::get('/{id}', [EvidenciaController::class, 'detalle']);
        Route::post('/subir', [EvidenciaController::class, 'subir']);
        Route::delete('/{id}', [EvidenciaController::class, 'eliminar']);
        Route::get('/descargar/{id}', [EvidenciaController::class, 'descargar']);
        Route::get('/categorias', [EvidenciaController::class, 'categorias']);
        Route::get('/exportar/excel', [EvidenciaController::class, 'exportarExcel']);
    });

    Route::get('/activas', [LicitacionController::class, 'activas'])->name('activas');

    Route::prefix('licitaciones')->name('licitaciones.')->group(function () {
        Route::get('/', [LicitacionController::class, 'index'])->name('index');
        Route::get('/clientes', [LicitacionController::class, 'clientes'])->name('clientes');
        Route::get('/responsables', [LicitacionController::class, 'responsables'])->name('responsables');
        Route::get('/estadisticas', [LicitacionController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [LicitacionController::class, 'exportar'])->name('exportar');
        Route::get('/data', [LicitacionController::class, 'getData'])->name('data');
        Route::get('/dashboard-data', [LicitacionController::class, 'getDashboardData'])->name('dashboard-data');
        Route::post('/', [LicitacionController::class, 'store'])->name('store');
        Route::post('/{id}/participar', [LicitacionController::class, 'participar'])->where('id','[0-9]+')->name('participar');
        Route::post('/{id}/ganar', [LicitacionController::class, 'ganar'])->where('id','[0-9]+')->name('ganar');
        Route::post('/{id}/rechazar', [LicitacionController::class, 'rechazar'])->where('id','[0-9]+')->name('rechazar');
        Route::post('/{id}/cambiar-estado', [LicitacionController::class, 'cambiarEstado'])->where('id','[0-9]+')->name('cambiar-estado');
        Route::get('/{id}/pdf', [LicitacionController::class, 'pdf'])->where('id','[0-9]+')->name('pdf');
        Route::get('/{id}/editar', [LicitacionController::class, 'edit'])->where('id','[0-9]+')->name('editar');
        Route::put('/{id}', [LicitacionController::class, 'update'])->where('id','[0-9]+')->name('update');
        Route::delete('/{id}', [LicitacionController::class, 'destroy'])->where('id','[0-9]+')->name('destroy');
        Route::delete('/{id}/documentos/{index}', [LicitacionController::class, 'eliminarDocumento'])->where('id','[0-9]+')->name('documentos.destroy');
        Route::get('/{id}', [LicitacionController::class, 'show'])->where('id','[0-9]+')->name('show');
    });

    Route::get('/cotizaciones', [\App\Http\Controllers\LicitacionOfertaController::class, 'index'])->name('presupuestos_licitacion');
    Route::prefix('licitaciones/{licitacion}/ofertas')->name('licitaciones.ofertas.')->controller(\App\Http\Controllers\LicitacionOfertaController::class)->group(function () {
        Route::get('/plantilla', 'plantilla')->name('plantilla');
        Route::post('/importar', 'importar')->name('importar');
        Route::post('/', 'store')->name('store');
        Route::post('/{oferta}/presentar', 'presentar')->whereNumber('oferta')->name('presentar');
        Route::post('/{oferta}/adjudicar', 'adjudicar')->whereNumber('oferta')->name('adjudicar');
    });
    Route::prefix('licitaciones/{licitacion}/expediente')->name('licitaciones.expediente.')->controller(\App\Http\Controllers\LicitacionDocumentoController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::get('/{documento}', 'descargar')->whereUuid('documento')->name('descargar');
    });
    // Proceso de la licitación conforme a la ley (NL por omisión): calendario, aclaraciones, requisitos, garantías, apertura y fallo
    Route::prefix('licitaciones/{licitacion}/proceso')->name('licitaciones.proceso.')->controller(\App\Http\Controllers\LicitacionProcesoController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/datos', 'datos')->name('datos');
        Route::put('/', 'actualizar')->name('actualizar');
        Route::post('/calendario-sugerido', 'calendarioSugerido')->name('calendario');
        Route::post('/requisitos/plantilla', 'plantillaRequisitos')->name('plantilla');
        Route::post('/fallo', 'fallo')->name('fallo');
        Route::post('/{recurso}', 'guardar')->whereIn('recurso', ['eventos', 'aclaraciones', 'requisitos', 'garantias', 'participantes'])->name('crear');
        Route::put('/{recurso}/{id}', 'guardar')->whereIn('recurso', ['eventos', 'aclaraciones', 'requisitos', 'garantias', 'participantes'])->whereNumber('id')->name('editar');
        Route::delete('/{recurso}/{id}', 'eliminar')->whereIn('recurso', ['eventos', 'aclaraciones', 'requisitos', 'garantias', 'participantes'])->whereNumber('id')->name('eliminar');
    });
    // Precios unitarios (propuesta económica): insumos, FSR, costo horario, matrices, sobrecosto, explosión, programa y formatos
    Route::prefix('precios-unitarios')->name('precios_unitarios.')->controller(\App\Http\Controllers\PreciosUnitariosController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/lista', 'lista')->name('lista');
        Route::post('/', 'store')->name('store');
        Route::get('/{presupuesto}', 'show')->whereNumber('presupuesto')->name('show');
        Route::get('/{presupuesto}/datos', 'datos')->whereNumber('presupuesto')->name('datos');
        Route::get('/{presupuesto}/formato', 'formato')->whereNumber('presupuesto')->name('formato');
        Route::put('/{presupuesto}', 'update')->whereNumber('presupuesto')->name('update');
        Route::delete('/{presupuesto}', 'destroy')->whereNumber('presupuesto')->name('destroy');
        Route::post('/{presupuesto}/insumos', 'guardarInsumo')->whereNumber('presupuesto')->name('insumos.store');
        Route::post('/{presupuesto}/insumos/pegar', 'pegarInsumos')->whereNumber('presupuesto')->name('insumos.pegar');
        Route::post('/{presupuesto}/insumos/copiar', 'copiarInsumos')->whereNumber('presupuesto')->name('insumos.copiar');
        Route::put('/{presupuesto}/insumos/{insumo}', 'guardarInsumo')->whereNumber(['presupuesto', 'insumo'])->name('insumos.update');
        Route::delete('/{presupuesto}/insumos/{insumo}', 'eliminarInsumo')->whereNumber(['presupuesto', 'insumo'])->name('insumos.destroy');
        Route::post('/{presupuesto}/conceptos', 'guardarConcepto')->whereNumber('presupuesto')->name('conceptos.store');
        Route::post('/{presupuesto}/conceptos/pegar', 'pegarConceptos')->whereNumber('presupuesto')->name('conceptos.pegar');
        Route::post('/{presupuesto}/conceptos/importar-oferta', 'importarOferta')->whereNumber('presupuesto')->name('conceptos.importar');
        Route::put('/{presupuesto}/conceptos/{concepto}', 'guardarConcepto')->whereNumber(['presupuesto', 'concepto'])->name('conceptos.update');
        Route::delete('/{presupuesto}/conceptos/{concepto}', 'eliminarConcepto')->whereNumber(['presupuesto', 'concepto'])->name('conceptos.destroy');
        Route::put('/{presupuesto}/conceptos/{concepto}/matriz', 'guardarMatriz')->whereNumber(['presupuesto', 'concepto'])->name('matriz.update');
        Route::post('/{presupuesto}/conceptos/{concepto}/copiar-matriz', 'copiarMatriz')->whereNumber(['presupuesto', 'concepto'])->name('matriz.copiar');
        Route::put('/{presupuesto}/programa', 'guardarPrograma')->whereNumber('presupuesto')->name('programa.update');
        Route::post('/{presupuesto}/programa/uniforme', 'programaUniforme')->whereNumber('presupuesto')->name('programa.uniforme');
        Route::post('/{presupuesto}/generar-oferta', 'generarOferta')->whereNumber('presupuesto')->name('oferta');
    });
    // Contrato de obra con la dependencia (cliente): catálogo, anticipo, estimaciones, convenios, ajuste de costos, CFDI y finiquito
    Route::prefix('contratos-obra')->name('contratos_obra.')->controller(\App\Http\Controllers\ContratoObraController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/lista', 'lista')->name('lista');
        Route::post('/', 'crear')->name('crear');
        Route::get('/{id}', 'vista')->whereNumber('id')->name('vista');
        Route::get('/{id}/datos', 'datos')->whereNumber('id')->name('datos');
        Route::put('/{id}', 'actualizar')->whereNumber('id')->name('actualizar');
        Route::post('/{id}/conceptos', 'conceptos')->whereNumber('id')->name('conceptos');
        Route::post('/{id}/catalogo-sugerido', 'catalogoSugerido')->whereNumber('id')->name('catalogo');
        Route::post('/{id}/activar', 'activar')->whereNumber('id')->name('activar');
        Route::post('/{id}/estatus', 'estatus')->whereNumber('id')->name('estatus');
        Route::post('/{id}/anticipo', 'anticipo')->whereNumber('id')->name('anticipo');
        Route::post('/{id}/convenios', 'convenio')->whereNumber('id')->name('convenio');
        Route::post('/{id}/ajustes', 'guardarAjuste')->whereNumber('id')->name('ajustes.store');
        Route::put('/{id}/ajustes/{ajuste}', 'guardarAjuste')->whereNumber(['id', 'ajuste'])->name('ajustes.update');
        Route::post('/ajustes/{ajuste}/{accion}', 'resolverAjuste')->whereNumber('ajuste')->whereIn('accion', ['autorizar', 'rechazar', 'eliminar'])->name('ajustes.resolver');
        Route::post('/{id}/preview', 'preview')->whereNumber('id')->name('preview');
        Route::post('/{id}/estimaciones', 'guardarEstimacion')->whereNumber('id')->name('estimaciones.store');
        Route::put('/{id}/estimaciones/{estimacion}', 'guardarEstimacion')->whereNumber(['id', 'estimacion'])->name('estimaciones.update');
        Route::post('/{id}/estimacion-ajuste', 'estimacionAjuste')->whereNumber('id')->name('estimaciones.ajuste');
        Route::post('/estimaciones/{estimacion}/facturar', 'facturarEstimacion')->whereNumber('estimacion')->name('estimaciones.facturar');
        Route::post('/estimaciones/{estimacion}/nota-anticipo', 'notaAnticipo')->whereNumber('estimacion')->name('estimaciones.nota');
        Route::get('/estimaciones/{estimacion}/imprimir', 'imprimir')->whereNumber('estimacion')->name('estimaciones.imprimir');
        Route::post('/estimaciones/{estimacion}/{accion}', 'transicion')->whereNumber('estimacion')
            ->whereIn('accion', ['presentar', 'autorizar', 'rechazar', 'cancelar', 'cobrar', 'descobrar'])->name('estimaciones.transicion');
        Route::post('/{id}/facturar-anticipo', 'facturarAnticipo')->whereNumber('id')->name('anticipo.facturar');
        Route::post('/facturas/{factura}/timbrar', 'timbrar')->whereNumber('factura')->name('timbrar');
        Route::get('/{id}/finiquito', 'finiquito')->whereNumber('id')->name('finiquito.preview');
        Route::post('/{id}/finiquito', 'finiquito')->whereNumber('id')->name('finiquito');
    });
    Route::get('/analisis', [APUController::class, 'analisis'])->name('analisis');

    Route::prefix('apu')->name('apu.')->group(function () {
        Route::get('/', [APUController::class, 'index'])->name('index');
        Route::get('/estadisticas', [APUController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [APUController::class, 'exportar'])->name('exportar');
        Route::get('/materiales', [APUController::class, 'materiales'])->name('catalogos.materiales');
        Route::get('/maquinaria', [APUController::class, 'maquinaria'])->name('catalogos.maquinaria');
        Route::get('/puestos', [APUController::class, 'puestos'])->name('catalogos.puestos');
        Route::get('/proveedores', [APUController::class, 'proveedores'])->name('catalogos.proveedores');
        Route::get('/unidades', [APUController::class, 'unidades'])->name('catalogos.unidades');
        Route::get('/catalogos/materiales', [APUController::class, 'materiales']);
        Route::get('/catalogos/maquinaria', [APUController::class, 'maquinaria']);
        Route::get('/catalogos/puestos', [APUController::class, 'puestos']);
        Route::get('/catalogos/proveedores', [APUController::class, 'proveedores']);
        Route::get('/catalogos/unidades', [APUController::class, 'unidades']);
        Route::post('/', [APUController::class, 'store'])->name('store');
        Route::post('/{id}/duplicar', [APUController::class, 'duplicar'])->name('duplicar');
        Route::patch('/{id}/estado', [APUController::class, 'cambiarEstado'])->name('cambiar-estado');
        Route::get('/{id}', [APUController::class, 'show'])->name('show');
        Route::put('/{id}', [APUController::class, 'update'])->name('update');
        Route::delete('/{id}', [APUController::class, 'destroy'])->name('destroy');
    });

    Route::get('/analisisrentabilidad', function () { return view('proyectos.costos.rentabilidad'); })->name('rentabilidad');
    Route::get('/indirectos', [CostoIndirectoController::class, 'indirectos'])->name('indirectos');

    Route::prefix('costos-indirectos')->name('costos-indirectos.')->group(function () {
        Route::get('/', [CostoIndirectoController::class, 'index'])->name('index');
        Route::get('/estadisticas', [CostoIndirectoController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [CostoIndirectoController::class, 'exportar'])->name('exportar');
        Route::get('/{id}', [CostoIndirectoController::class, 'show'])->name('show');
        Route::get('/catalogos/proyectos', [CostoIndirectoController::class, 'proyectos'])->name('catalogos.proyectos');
        Route::get('/catalogos/proveedores', [CostoIndirectoController::class, 'proveedores'])->name('catalogos.proveedores');
        Route::post('/', [CostoIndirectoController::class, 'store'])->name('store');
        Route::put('/{id}', [CostoIndirectoController::class, 'update'])->name('update');
        Route::delete('/{id}', [CostoIndirectoController::class, 'destroy'])->name('destroy');
        Route::patch('/{id}/estatus-pago', [CostoIndirectoController::class, 'cambiarEstatusPago'])->name('cambiar-estatus');
        Route::post('/{id}/documentos', [CostoIndirectoController::class, 'subirDocumento'])->name('documentos.subir');
        Route::delete('/{id}/documentos/{documentoId}', [CostoIndirectoController::class, 'eliminarDocumento'])->name('documentos.eliminar');
        Route::get('/{id}/documentos/{documentoId}/descargar', [CostoIndirectoController::class, 'descargarDocumento'])->name('documentos.descargar');
    });

    Route::get('/directos', [CostoDirectoController::class, 'directos'])->name('directos');

    Route::prefix('costos-directos')->name('costos-directos.')->group(function () {
        Route::get('/', [CostoDirectoController::class, 'index'])->name('index');
        Route::get('/estadisticas', [CostoDirectoController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [CostoDirectoController::class, 'exportar'])->name('exportar');
        Route::get('/{id}', [CostoDirectoController::class, 'show'])->name('show');
        Route::get('/catalogos/proyectos', [CostoDirectoController::class, 'proyectos'])->name('catalogos.proyectos');
        Route::get('/catalogos/proveedores', [CostoDirectoController::class, 'proveedores'])->name('catalogos.proveedores');
        Route::get('/catalogos/empleados', [CostoDirectoController::class, 'empleados'])->name('catalogos.empleados');
        Route::post('/', [CostoDirectoController::class, 'store'])->name('store');
        Route::put('/{id}', [CostoDirectoController::class, 'update'])->name('update');
        Route::delete('/{id}', [CostoDirectoController::class, 'destroy'])->name('destroy');
        Route::patch('/{id}/estatus-pago', [CostoDirectoController::class, 'cambiarEstatusPago'])->name('cambiar-estatus');
        Route::post('/{id}/documentos', [CostoDirectoController::class, 'subirDocumento'])->name('documentos.subir');
        Route::delete('/{id}/documentos/{documentoId}', [CostoDirectoController::class, 'eliminarDocumento'])->name('documentos.eliminar');
        Route::get('/{id}/documentos/{documentoId}/descargar', [CostoDirectoController::class, 'descargarDocumento'])->name('documentos.descargar');
    });

    Route::get('/estimaciones', function () { return view('proyectos.avances.estimaciones'); })->name('estimaciones');
    Route::get('/reportes', [ReporteFotograficoController::class, 'reportes'])->name('reportes');

    Route::prefix('reportes-fotograficos')->name('reportes-fotograficos.')->group(function () {
        Route::get('/', [ReporteFotograficoController::class, 'index'])->name('index');
        Route::get('/estadisticas', [ReporteFotograficoController::class, 'estadisticas'])->name('estadisticas');
        Route::get('/exportar', [ReporteFotograficoController::class, 'exportar'])->name('exportar');
        Route::get('/{id}', [ReporteFotograficoController::class, 'show'])->name('show');
        Route::get('/{id}/descargar', [ReporteFotograficoController::class, 'descargar'])->name('descargar');
        Route::get('/catalogos/proyectos', [ReporteFotograficoController::class, 'proyectos'])->name('catalogos.proyectos');
        Route::get('/catalogos/responsables', [ReporteFotograficoController::class, 'responsables'])->name('catalogos.responsables');
        Route::post('/', [ReporteFotograficoController::class, 'store'])->name('store');
        Route::put('/{id}', [ReporteFotograficoController::class, 'update'])->name('update');
        Route::delete('/{id}', [ReporteFotograficoController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/archivar', [ReporteFotograficoController::class, 'archivar'])->name('archivar');
        Route::post('/{id}/restaurar', [ReporteFotograficoController::class, 'restaurar'])->name('restaurar');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/control_proyectos', [App\Http\Controllers\CalidadController::class, 'index'])->name('control');

        Route::prefix('calidad-api')->group(function () {
            Route::get('/resumen', [App\Http\Controllers\CalidadController::class, 'resumen']);
            Route::get('/pruebas', [App\Http\Controllers\CalidadController::class, 'pruebas']);
            Route::get('/prueba/{noPrueba}', [App\Http\Controllers\CalidadController::class, 'pruebaDetalle']);
            Route::post('/prueba', [App\Http\Controllers\CalidadController::class, 'storePrueba']);
            Route::get('/indicadores', [App\Http\Controllers\CalidadController::class, 'indicadores']);
            Route::get('/no-conformidades', [App\Http\Controllers\CalidadController::class, 'noConformidades']);
            Route::get('/nc/{noNc}', [App\Http\Controllers\CalidadController::class, 'ncDetalle']);
            Route::post('/nc', [App\Http\Controllers\CalidadController::class, 'storeNC']);
            Route::post('/nc/{noNc}/cerrar', [App\Http\Controllers\CalidadController::class, 'cerrarNC']);
            Route::get('/exportar/excel', [App\Http\Controllers\CalidadController::class, 'exportarExcel']);
            Route::get('/reporte/pdf', [App\Http\Controllers\CalidadController::class, 'reportePdf']);
        });
    });

   Route::get('/desviaciones', [DesviacionesController::class, 'index'])->name('desviaciones');

    Route::get('/{id}/edit-data', [ProyectoController::class, 'editData'])->name('edit-data');
    Route::get('/{id}/detalle', [ProyectoController::class, 'getDetalle'])->name('detalle');
    Route::get('/{id}/edit', [ProyectoController::class, 'edit'])->name('edit');
    Route::put('/{id}', [ProyectoController::class, 'update'])->name('update');
    Route::delete('/{id}', [ProyectoController::class, 'destroy'])->name('destroy');
    Route::post('/{proyecto_id}/documentos', [ProyectoController::class, 'subirDocumento'])->name('subir-documento');
    Route::get('/documentos/{id}/descargar', [ProyectoController::class, 'descargarDocumento'])->name('descargar-documento');
    Route::delete('/documentos/{id}', [ProyectoController::class, 'eliminarDocumento'])->name('eliminar-documento');

    Route::get('/{id}', [ProyectoController::class, 'show'])->name('show');
});

Route::get('/api/empleados-disponibles', function() {
    $empleados = App\Models\Plantilla::where('estatus', 'Activo')
        ->select('plantilla_id as id', 'nombre', 'apellido_paterno', 'apellido_materno')
        ->get()
        ->map(function($item) {
            return [
                'id' => $item->id,
                'nombre_completo' => trim($item->nombre . ' ' . ($item->apellido_paterno ?? '') . ' ' . ($item->apellido_materno ?? ''))
            ];
        });

    return response()->json([
        'success' => true,
        'data' => $empleados
    ]);
})->middleware('auth');

// ============================================
// BITÁCORA DE OBRA
// ============================================
Route::prefix('bitacora')->name('bitacora.')->middleware(['auth'])->group(function () {
    Route::get('/', [BitacoraController::class, 'index'])->name('index');
    Route::get('/export-pdf', [BitacoraController::class, 'exportPDF'])->name('export-pdf');
    Route::get('/print', [BitacoraController::class, 'printView'])->name('print');
});

Route::prefix('api/bitacora')->middleware(['auth'])->group(function () {
    Route::get('/entries', [BitacoraController::class, 'getEntries'])->name('api.bitacora.entries');
    Route::post('/entries', [BitacoraController::class, 'store'])->name('api.bitacora.store');
    Route::get('/entries/{id}', [BitacoraController::class, 'show'])->name('api.bitacora.show');
    Route::put('/entries/{id}', [BitacoraController::class, 'update'])->name('api.bitacora.update');
    Route::delete('/entries/{id}', [BitacoraController::class, 'destroy'])->name('api.bitacora.destroy');
    Route::post('/entries/{entryId}/comments', [BitacoraController::class, 'addComment'])->name('api.bitacora.comments.store');
    Route::delete('/comments/{id}', [BitacoraController::class, 'deleteComment'])->name('api.bitacora.comments.destroy');
    Route::post('/entries/{entryId}/upload-image', [BitacoraController::class, 'uploadImage'])->name('api.bitacora.images.upload');
    Route::delete('/images/{id}', [BitacoraController::class, 'deleteImage'])->name('api.bitacora.images.destroy');
    Route::get('/evidencias', [BitacoraController::class, 'getEvidencias'])->name('api.bitacora.evidencias');
    Route::get('/incidencias', [BitacoraController::class, 'getIncidencias'])->name('api.bitacora.incidencias');
    Route::get('/incidencias/{id}', [BitacoraController::class, 'getIncidencia'])->name('api.bitacora.incidencias.show');
    Route::match(['put', 'post'], '/incidencias/{id}/resolve', [BitacoraController::class, 'resolveIncidencia'])->name('api.bitacora.incidencias.resolve');
    Route::put('/incidencias/{id}/prioridad', [BitacoraController::class, 'updatePrioridad'])->name('api.bitacora.incidencias.prioridad');
    Route::get('/estadisticas', [BitacoraController::class, 'getEstadisticas'])->name('api.bitacora.estadisticas');
    Route::get('/stats', [BitacoraController::class, 'getStats'])->name('api.bitacora.stats');
    Route::get('/reportes', [BitacoraController::class, 'getReportes'])->name('api.bitacora.reportes');
    Route::get('/reportes/resumen', [BitacoraController::class, 'getResumenReporte'])->name('api.bitacora.reportes.resumen');
    Route::post('/reportes/generar', [BitacoraController::class, 'generarReporte'])->name('api.bitacora.reportes.generar');
    Route::get('/proyectos', [BitacoraController::class, 'getProyectosList'])->name('api.bitacora.proyectos');
    Route::get('/responsables', [BitacoraController::class, 'getResponsablesList'])->name('api.bitacora.responsables');
});

// ============================================
// RUTAS WEB CRUD
// ============================================
Route::resource('roles', RolController::class);
Route::resource('puestos', PuestoController::class);
Route::resource('areas', AreaController::class);
Route::resource('plantilla', PlantillaController::class)->parameters(['plantilla' => 'id']);
Route::resource('usuarios', UserController::class);

Route::post('roles/exportar-excel', [RolController::class, 'exportExcel'])->name('roles.export');
Route::post('puestos/exportar-excel', [PuestoController::class, 'exportExcel'])->name('puestos.export');
Route::post('areas/exportar-excel', [AreaController::class, 'exportExcel'])->name('areas.export');
Route::post('plantilla/exportar-excel', [PlantillaController::class, 'exportExcel'])->name('plantilla.export');
Route::post('usuarios/exportar-excel', [UserController::class, 'exportExcel'])->name('usuarios.export');

Route::get('roles/descargar-excel', [RolController::class, 'downloadExcel'])->name('roles.export.download');
Route::get('puestos/descargar-excel', [PuestoController::class, 'downloadExcel'])->name('puestos.export.download');
Route::get('areas/descargar-excel', [AreaController::class, 'downloadExcel'])->name('areas.export.download');
Route::get('plantilla/descargar-excel', [PlantillaController::class, 'downloadExcel'])->name('plantilla.export.download');
Route::get('usuarios/download-excel', [UserController::class, 'downloadExcel'])->name('usuarios.export.download');

// ============================================
// RUTAS API GENERALES
// ============================================
Route::prefix('api')->group(function () {
    Route::apiResource('roles', RolController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('roles/exportar-excel', [RolController::class, 'exportExcel']);
    Route::apiResource('puestos', PuestoController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('puestos/exportar-excel', [PuestoController::class, 'exportExcel']);
    Route::apiResource('areas', AreaController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('areas/exportar-excel', [AreaController::class, 'exportExcel']);
    Route::apiResource('usuarios', UserController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('usuarios/exportar-excel', [UserController::class, 'exportExcel']);
    Route::post('usuarios/{id}/reset-password', [UserController::class, 'resetPassword']);
    Route::get('roles-activos', [UserController::class, 'getRoles']);

    Route::get('plantilla', [PlantillaController::class, 'index']);
    Route::get('plantilla/datagrid', [PlantillaController::class, 'getDataGrid']);
    Route::post('plantilla', [PlantillaController::class, 'store']);
    Route::get('plantilla/{id}', [PlantillaController::class, 'show']);
    Route::put('plantilla/{id}', [PlantillaController::class, 'update']);
    Route::delete('plantilla/{id}', [PlantillaController::class, 'destroy']);
    Route::post('plantilla/exportar-excel', [PlantillaController::class, 'exportExcel']);
    Route::get('puestos-por-area', [PlantillaController::class, 'getPuestosByArea']);

    Route::prefix('plantilla/{id}')->group(function () {
        Route::get('documentos', [PlantillaController::class, 'getDocumentos']);
        Route::post('documentos/archivo', [PlantillaController::class, 'subirArchivoDocumento']);
        Route::delete('documentos/{documentoId}', [PlantillaController::class, 'eliminarDocumento']);
        Route::get('documentos/{documentoId}/descargar', [PlantillaController::class, 'descargarDocumento']);
    });

    Route::get('cat-tipos-incidencias', [CatTipoIncidenciaController::class, 'index']);
    Route::get('cat-tipos-incidencias/activos', [CatTipoIncidenciaController::class, 'getActivos']);
    Route::get('cat-tipos-incidencias/stats', [CatTipoIncidenciaController::class, 'getStats']);
    Route::post('cat-tipos-incidencias', [CatTipoIncidenciaController::class, 'store']);
    Route::get('cat-tipos-incidencias/{id}', [CatTipoIncidenciaController::class, 'show'])->where('id', '[0-9]+');
    Route::put('cat-tipos-incidencias/{id}', [CatTipoIncidenciaController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('cat-tipos-incidencias/{id}', [CatTipoIncidenciaController::class, 'destroy'])->where('id', '[0-9]+');
    Route::patch('cat-tipos-incidencias/{id}/toggle-active', [CatTipoIncidenciaController::class, 'toggleActive'])->where('id', '[0-9]+');

    Route::get('incidencias/datagrid', [IncidenciaController::class, 'getDataGrid'])->name('api.incidencias.datagrid');
    Route::get('incidencias/estadisticas', [IncidenciaController::class, 'getEstadisticas'])->name('api.incidencias.estadisticas');
    Route::get('incidencias/tipos', [IncidenciaController::class, 'getTiposIncidencia'])->name('api.incidencias.tipos.index');
    Route::post('incidencias/tipos', [IncidenciaController::class, 'storeTipoIncidencia'])->name('api.incidencias.tipos.store');
    Route::get('incidencias', [IncidenciaController::class, 'index'])->name('api.incidencias.index');
    Route::post('incidencias', [IncidenciaController::class, 'store'])->name('api.incidencias.store');
    Route::get('incidencias/{id}', [IncidenciaController::class, 'show'])->where('id', '[0-9]+')->name('api.incidencias.show');
    Route::put('incidencias/{id}', [IncidenciaController::class, 'update'])->where('id', '[0-9]+')->name('api.incidencias.update');
    Route::delete('incidencias/{id}', [IncidenciaController::class, 'destroy'])->where('id', '[0-9]+')->name('api.incidencias.destroy');
    Route::patch('incidencias/{id}/estatus', [IncidenciaController::class, 'cambiarEstatus'])->where('id', '[0-9]+')->name('api.incidencias.estatus');

    Route::get('asistencias/empleados-a-cargo', [AsistenciaController::class, 'getEmpleadosACargo']);
    Route::post('asistencias/masivo', [AsistenciaController::class, 'storeMasivo']);
    Route::post('asistencias/entrada', [AsistenciaController::class, 'registrarEntrada']);
    Route::post('asistencias/exportar-excel', [AsistenciaController::class, 'exportExcel']);
    Route::get('asistencias/debug', [AsistenciaController::class, 'debugEmpleados']);
    Route::get('asistencias/test-empleados', [AsistenciaController::class, 'testEmpleados']);
    Route::get('asistencias', [AsistenciaController::class, 'index']);
    Route::post('asistencias', [AsistenciaController::class, 'store']);
    Route::get('asistencias/{id}', [AsistenciaController::class, 'show']);
    Route::put('asistencias/{id}', [AsistenciaController::class, 'update']);
    Route::delete('asistencias/{id}', [AsistenciaController::class, 'destroy']);
    Route::post('asistencias/{id}/salida', [AsistenciaController::class, 'registrarSalida']);

    Route::resource('justificaciones-permisos', JustificacionPermisoController::class)->except(['create', 'edit']);
    Route::get('justificaciones-permisos/{id}/print', [JustificacionPermisoController::class, 'print']);
    Route::get('justificaciones-permisos/{id}/justificante', [JustificacionPermisoController::class, 'downloadJustificante']);
});

// ============================================
// CHAT
// ============================================
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/chat/conversations', [ChatController::class, 'getConversations']);
    Route::get('/chat/users', [ChatController::class, 'getUsers']);
    Route::get('/chat/messages/{userId}', [ChatController::class, 'getMessages']);
    Route::post('/chat/send', [ChatController::class, 'sendMessage']);
    Route::get('/chat/attachments/{messageId}', [ChatController::class, 'attachment'])->whereNumber('messageId');
    Route::match(['get', 'put'], '/chat/window', [ChatController::class, 'windowPreference'])->name('chat.window');
    Route::post('/chat/mark-read/{userId}', [ChatController::class, 'markAsRead']);
    Route::get('/chat/unread-count', [ChatController::class, 'getTotalUnreadCount'])->middleware('auth');
});

// ============================================
// RUTAS PARA CATÁLOGOS
// ============================================
Route::middleware(['auth'])->group(function () {
    Route::get('/administracion/cuentasavanzadas', [App\Http\Controllers\CatalogoAdministracionController::class, 'pantalla'])->name('cuentasavanzadas');

    Route::get('/monedas', [MonedaController::class, 'index'])->name('monedas.index');
    Route::get('/monedas/create', [MonedaController::class, 'create'])->name('monedas.create');
    Route::post('/monedas', [MonedaController::class, 'store'])->middleware('admin')->name('monedas.store');
    Route::get('/monedas/{id}/edit', [MonedaController::class, 'edit'])->name('monedas.edit');
    Route::put('/monedas/{id}', [MonedaController::class, 'update'])->middleware('admin')->name('monedas.update');
    Route::delete('/monedas/{id}', [MonedaController::class, 'destroy'])->middleware('admin')->name('monedas.destroy');

    Route::get('/tipos-cambio', [TipoCambioController::class, 'index'])->name('tipos-cambio.index');
    Route::get('/tipos-cambio/create', [TipoCambioController::class, 'create'])->name('tipos-cambio.create');
    Route::post('/tipos-cambio', [TipoCambioController::class, 'store'])->middleware('admin')->name('tipos-cambio.store');
    Route::get('/tipos-cambio/{id}/edit', [TipoCambioController::class, 'edit'])->name('tipos-cambio.edit');
    Route::put('/tipos-cambio/{id}', [TipoCambioController::class, 'update'])->middleware('admin')->name('tipos-cambio.update');
    Route::delete('/tipos-cambio/{id}', [TipoCambioController::class, 'destroy'])->middleware('admin')->name('tipos-cambio.destroy');

    Route::get('/bancos', [BancoController::class, 'index'])->name('bancos.index');
    Route::get('/bancos/create', [BancoController::class, 'create'])->name('bancos.create');
    Route::post('/bancos', [BancoController::class, 'store'])->middleware('admin')->name('bancos.store');
    Route::get('/bancos/{id}/edit', [BancoController::class, 'edit'])->name('bancos.edit');
    Route::put('/bancos/{id}', [BancoController::class, 'update'])->middleware('admin')->name('bancos.update');
    Route::delete('/bancos/{id}', [BancoController::class, 'destroy'])->middleware('admin')->name('bancos.destroy');

    Route::get('/cuentas-bancarias', [CuentaBancariaController::class, 'index'])->name('cuentas-bancarias.index');
    Route::get('/cuentas-bancarias/create', [CuentaBancariaController::class, 'create'])->name('cuentas-bancarias.create');
    Route::post('/cuentas-bancarias', [CuentaBancariaController::class, 'store'])->name('cuentas-bancarias.store');
    Route::get('/cuentas-bancarias/{id}/edit', [CuentaBancariaController::class, 'edit'])->name('cuentas-bancarias.edit');
    Route::put('/cuentas-bancarias/{id}', [CuentaBancariaController::class, 'update'])->name('cuentas-bancarias.update');
    Route::delete('/cuentas-bancarias/{id}', [CuentaBancariaController::class, 'destroy'])->name('cuentas-bancarias.destroy');

    Route::get('/metodos-pago', [MetodoPagoController::class, 'index'])->name('metodos-pago.index');
    Route::get('/metodos-pago/create', [MetodoPagoController::class, 'create'])->name('metodos-pago.create');
    Route::post('/metodos-pago', [MetodoPagoController::class, 'store'])->middleware('admin')->name('metodos-pago.store');
    Route::get('/metodos-pago/{id}/edit', [MetodoPagoController::class, 'edit'])->name('metodos-pago.edit');
    Route::put('/metodos-pago/{id}', [MetodoPagoController::class, 'update'])->middleware('admin')->name('metodos-pago.update');
    Route::delete('/metodos-pago/{id}', [MetodoPagoController::class, 'destroy'])->middleware('admin')->name('metodos-pago.destroy');

    Route::get('/tipos-ingreso', [TipoIngresoController::class, 'index'])->name('tipos-ingreso.index');
    Route::get('/tipos-ingreso/create', [TipoIngresoController::class, 'create'])->name('tipos-ingreso.create');
    Route::post('/tipos-ingreso', [TipoIngresoController::class, 'store'])->middleware('admin')->name('tipos-ingreso.store');
    Route::get('/tipos-ingreso/{id}/edit', [TipoIngresoController::class, 'edit'])->name('tipos-ingreso.edit');
    Route::put('/tipos-ingreso/{id}', [TipoIngresoController::class, 'update'])->middleware('admin')->name('tipos-ingreso.update');
    Route::delete('/tipos-ingreso/{id}', [TipoIngresoController::class, 'destroy'])->middleware('admin')->name('tipos-ingreso.destroy');

    Route::get('/tipos-egreso', [TipoEgresoController::class, 'index'])->name('tipos-egreso.index');
    Route::get('/tipos-egreso/create', [TipoEgresoController::class, 'create'])->name('tipos-egreso.create');
    Route::post('/tipos-egreso', [TipoEgresoController::class, 'store'])->middleware('admin')->name('tipos-egreso.store');
    Route::get('/tipos-egreso/{id}/edit', [TipoEgresoController::class, 'edit'])->name('tipos-egreso.edit');
    Route::put('/tipos-egreso/{id}', [TipoEgresoController::class, 'update'])->middleware('admin')->name('tipos-egreso.update');
    Route::delete('/tipos-egreso/{id}', [TipoEgresoController::class, 'destroy'])->middleware('admin')->name('tipos-egreso.destroy');

    Route::get('/categorias-gasto', [CategoriaGastoController::class, 'index'])->name('categorias-gasto.index');
    Route::get('/categorias-gasto/create', [CategoriaGastoController::class, 'create'])->name('categorias-gasto.create');
    Route::post('/categorias-gasto', [CategoriaGastoController::class, 'store'])->middleware('admin')->name('categorias-gasto.store');
    Route::get('/categorias-gasto/{id}/edit', [CategoriaGastoController::class, 'edit'])->name('categorias-gasto.edit');
    Route::put('/categorias-gasto/{id}', [CategoriaGastoController::class, 'update'])->middleware('admin')->name('categorias-gasto.update');
    Route::delete('/categorias-gasto/{id}', [CategoriaGastoController::class, 'destroy'])->middleware('admin')->name('categorias-gasto.destroy');

    Route::get('/movimientos', [MovimientoBancarioController::class, 'index'])->name('movimientos.index');
    Route::get('/movimientos/create', [MovimientoBancarioController::class, 'create'])->name('movimientos.create');
    Route::post('/movimientos', [MovimientoBancarioController::class, 'store'])->name('movimientos.store');
    Route::get('/movimientos/{id}', [MovimientoBancarioController::class, 'show'])->name('movimientos.show');
    Route::get('/movimientos/{id}/edit', [MovimientoBancarioController::class, 'edit'])->name('movimientos.edit');
    Route::put('/movimientos/{id}', [MovimientoBancarioController::class, 'update'])->name('movimientos.update');
    Route::delete('/movimientos/{id}', [MovimientoBancarioController::class, 'destroy'])->name('movimientos.destroy');
    Route::post('/movimientos/{id}/aplicar', [MovimientoBancarioController::class, 'aplicar'])->name('movimientos.aplicar');
    Route::post('/movimientos/{id}/cancelar', [MovimientoBancarioController::class, 'cancelar'])->name('movimientos.cancelar');

    Route::get('/registro-cuentas', [CuentaContableController::class, 'index'])->name('registro.cuentas');
    Route::get('/cuentas-bancarias', [CuentaBancariaController::class, 'index'])->name('cuentas.bancarias');

    Route::prefix('api')->group(function () {
        Route::get('/cuentas-contables-padre', [CuentaContableController::class, 'getCuentasPadre']);
        Route::get('/cuentas-contables', [CuentaContableController::class, 'getData']);
        Route::post('/cuentas-contables', [CuentaContableController::class, 'store']);
        Route::get('/cuentas-contables/{id}', [CuentaContableController::class, 'show'])->where('id', '[0-9]+');
        Route::put('/cuentas-contables/{id}', [CuentaContableController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/cuentas-contables/{id}', [CuentaContableController::class, 'destroy'])->where('id', '[0-9]+');
    });

    Route::get('/api/categorias-por-tipo-egreso/{tipoEgresoId}', [CategoriaGastoController::class, 'getPorTipoEgreso']);
    Route::get('/api/saldo-cuenta/{cuentaId}', [MovimientoBancarioController::class, 'getSaldoCuenta']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/movimientos-bancarios-data', [MovimientoBancarioController::class, 'getDataForEstadosCuenta']);
    Route::get('/movimientos/{id}/pdf', [MovimientoBancarioController::class, 'pdf'])->where('id', '[0-9]+')->name('movimientos.pdf');
    Route::get('/movimientos/{id}/detalle-json', [MovimientoBancarioController::class, 'detalleJson'])->where('id', '[0-9]+')->name('movimientos.detalle-json');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('api/dashboard')->group(function () {
    Route::get('/ventas-tendencia', [DashboardController::class, 'getVentasTendencia']);
    Route::get('/ventas-proyecto', [DashboardController::class, 'getVentasProyecto']);
    Route::get('/facturacion-diaria', [DashboardController::class, 'getFacturacionDiaria']);
    Route::get('/cuentas-pagar', [DashboardController::class, 'getCuentasPagar']);
    Route::get('/cuentas-cobrar', [DashboardController::class, 'getCuentasCobrar']);
    Route::get('/rentabilidad', [DashboardController::class, 'getRentabilidad']);
    Route::get('/estado-resultados', [DashboardController::class, 'getEstadoResultados']);
    Route::get('/nomina-resumen', [DashboardController::class, 'getNominaResumen']);
    Route::get('/nomina-proyectos', [DashboardController::class, 'getNominaProyectos']);
    Route::get('/maquinaria-estado', [DashboardController::class, 'getMaquinariaEstado']);
    Route::get('/maquinaria-costos', [DashboardController::class, 'getMaquinariaCostos']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/api/v2/proyectos/activos', function() {
        try {
            $proyectos = DB::table('proyectos')
                ->where('status', 'activo')
                ->whereNull('deleted_at')
                ->select('id', 'codigo', 'nombre')
                ->orderBy('codigo')
                ->get();
            return response()->json($proyectos);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    });

    Route::get('/api/v2/contactos', function() {
        try {
            $contactos = DB::table('contactos')
                ->where('estatus', true)
                ->whereNull('deleted_at')
                ->where(function($q) {
                    $q->where('tipo', 'cliente')->orWhere('tipo', 'ambos');
                })
                ->select('contacto_id', 'razon_social', 'rfc')
                ->orderBy('razon_social')
                ->get();
            return response()->json($contactos);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    });

    Route::get('/api/v2/series/activas', function() {
        try {
            $series = DB::table('cat_series')
                ->where('activo', true)
                ->select('cat_serie_id', 'serie', 'descripcion', 'folio_actual', 'folio_final')
                ->orderBy('serie')
                ->get();
            return response()->json($series);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    });

    Route::get('/api/v2/sat/uso-cfdi', function() {
        try {
            $usos = DB::table('satcat_uso_cfdi')
                ->where('estatus', true)
                ->select('clave', 'descripcion')
                ->orderBy('clave')
                ->get();
            return response()->json($usos);
        } catch (\Exception $e) {
            return response()->json([
                ['clave' => 'G01', 'descripcion' => 'Adquisición de mercancías'],
                ['clave' => 'G02', 'descripcion' => 'Devoluciones, descuentos o bonificaciones'],
                ['clave' => 'G03', 'descripcion' => 'Gastos en general'],
            ]);
        }
    });

    Route::get('/api/v2/sat/formas-pago', function() {
        try {
            $formas = DB::table('satcat_formas_pago')
                ->where('estatus', true)
                ->select('clave', 'descripcion')
                ->orderBy('clave')
                ->get();
            return response()->json($formas);
        } catch (\Exception $e) {
            return response()->json([
                ['clave' => '01', 'descripcion' => 'Efectivo'],
                ['clave' => '02', 'descripcion' => 'Cheque nominativo'],
                ['clave' => '03', 'descripcion' => 'Transferencia electrónica de fondos'],
            ]);
        }
    });

    Route::get('/test-empleados', function() {
        try {
            $empleados = App\Models\Plantilla::where('estatus', 'Activo')
                ->orderBy('nombre')
                ->orderBy('apellido_paterno')
                ->get();

            return response()->json([
                'success' => true,
                'total' => $empleados->count(),
                'empleados' => $empleados->map(function($emp) {
                    return [
                        'id' => $emp->plantilla_id ?? $emp->id,
                        'nombre' => $emp->nombre,
                        'apellido_paterno' => $emp->apellido_paterno,
                        'apellido_materno' => $emp->apellido_materno,
                        'nombre_completo' => trim($emp->nombre . ' ' . $emp->apellido_paterno . ' ' . $emp->apellido_materno),
                        'estatus' => $emp->estatus,
                        'sueldo' => $emp->sueldo,
                        'sueldo_diario' => $emp->sueldo_diario
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    });

    Route::get('/api/v2/sat/metodos-pago', function() {
        try {
            $metodos = DB::table('satcat_metodos_pago')
                ->where('estatus', true)
                ->select('clave', 'descripcion')
                ->orderBy('clave')
                ->get();
            return response()->json($metodos);
        } catch (\Exception $e) {
            return response()->json([
                ['clave' => 'PUE', 'descripcion' => 'Pago en una sola exhibición'],
                ['clave' => 'PPD', 'descripcion' => 'Pago en parcialidades o diferido'],
            ]);
        }
    });
});

Route::middleware(['auth'])->group(function () {

    // NOTAS DE CRÉDITO
    Route::get('/notas-credito', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'indexView'])->name('notas-credito.index');
    Route::get('/notas-credito/data', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'getData'])->name('notas-credito.data');
    Route::get('/notas-credito/create-data', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'create'])->name('notas-credito.create-data');
    Route::get('/notas-credito/{id}', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'show'])->where('id', '[0-9]+')->name('notas-credito.show');
    Route::get('/notas-credito/{id}/pdf', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'pdf'])->where('id', '[0-9]+')->name('notas-credito.pdf');
    Route::delete('/notas-credito/{id}', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'destroy'])->where('id', '[0-9]+')->name('notas-credito.destroy');
    Route::post('/api/notas-credito', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'store'])->name('notas-credito.store');
    Route::post('/api/notas-credito/{id}/timbrar', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'timbrar'])->where('id', '[0-9]+')->name('notas-credito.timbrar');
    Route::post('/api/notas-credito/{id}/cancelar', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'cancelar'])->where('id', '[0-9]+')->name('notas-credito.cancelar');
    Route::get('/notas-credito/{id}/xml', [App\Http\Controllers\Facturacion\NotaCreditoController::class, 'xml'])->where('id', '[0-9]+')->name('notas-credito.xml');
    Route::get('/api/facturas-para-nota-credito', [FacturaController::class, 'getFacturasParaNotaCredito'])->name('notas-credito.facturas-disponibles');
    Route::get('/api/series-nota-credito', [FacturaController::class, 'getSeriesNotaCredito'])->name('notas-credito.series');
});

Route::middleware(['auth'])->prefix('cfdi')->name('cfdi.')->group(function () {
    Route::get('/', [App\Http\Controllers\Facturacion\CFDIController::class, 'indexView'])->name('index');
    Route::get('/data', [App\Http\Controllers\Facturacion\CFDIController::class, 'getData']);
    Route::get('/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'show']);
    Route::get('/{id}/pdf', [App\Http\Controllers\Facturacion\CFDIController::class, 'pdf']);
    Route::get('/{id}/xml', [App\Http\Controllers\Facturacion\CFDIController::class, 'xml']);
    Route::get('/generar-xml-prueba', [App\Http\Controllers\Facturacion\CFDIController::class, 'generarXMLPrueba'])->name('generar-xml-prueba');
    Route::post('/timbrar/{facturaId}', [App\Http\Controllers\Facturacion\CFDIController::class, 'timbrar'])->name('timbrar');
    Route::post('/cancelar/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'cancelar'])->name('cancelar');
    Route::get('/consultar-estado/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'consultarEstado'])->name('consultar-estado');
    Route::post('/retimbrar/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'retimbrar'])->name('retimbrar');
    Route::post('/enviar-correo/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'enviarCorreo'])->name('enviar-correo');
    Route::get('/listar-disponibles', [App\Http\Controllers\Facturacion\CFDIController::class, 'listarDisponibles'])->name('listar-disponibles');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/ventas', [App\Http\Controllers\VentasController::class, 'indexView'])->name('ventas.index');
    Route::get('/ventas/data', [App\Http\Controllers\VentasController::class, 'getData']);
    Route::get('/ventas/{id}', [App\Http\Controllers\VentasController::class, 'show']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/contrarecibos', [ContrareciboController::class, 'indexView'])->name('contrarecibos.index');
    Route::get('/contrarecibos/data', [ContrareciboController::class, 'getData']);
    Route::post('/contrarecibos', [ContrareciboController::class, 'store']);
    Route::get('/contrarecibos/{id}', [ContrareciboController::class, 'show']);
    Route::delete('/contrarecibos/{id}', [ContrareciboController::class, 'destroy']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/factoraje', [FactorajeController::class, 'indexView'])->name('factoraje');
    Route::get('/factoraje/data', [FactorajeController::class, 'getData']);
    Route::get('/factoraje/create', [FactorajeController::class, 'create']);
    Route::get('/factoraje/factores', [FactorajeController::class, 'getFactores']);
    Route::get('/factoraje/clientes-con-facturas', [FactorajeController::class, 'getClientesConFacturas']);
    Route::get('/factoraje/facturas-disponibles', [FactorajeController::class, 'getFacturasDisponibles']);
    Route::get('/factoraje/clientes', [FactorajeController::class, 'getClientes']);
    Route::get('/factoraje/proveedores', [FactorajeController::class, 'getProveedores']);
    Route::get('/factoraje/solicitud/{id}', [FactorajeController::class, 'show'])->where('id', '[0-9]+');
    Route::post('/factoraje/solicitud', [FactorajeController::class, 'store']);
    Route::put('/factoraje/solicitud/{id}/autorizar', [FactorajeController::class, 'autorizar'])->where('id', '[0-9]+');
    Route::put('/factoraje/solicitud/{id}/rechazar', [FactorajeController::class, 'rechazar'])->where('id', '[0-9]+');
    Route::put('/factoraje/solicitud/{id}/liquidar', [FactorajeController::class, 'liquidar'])->where('id', '[0-9]+');
    Route::delete('/factoraje/solicitud/{id}', [FactorajeController::class, 'destroy'])->where('id', '[0-9]+');
    Route::get('/factoraje/excel', [FactorajeController::class, 'exportExcel']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/cuentas-por-cobrar', [CuentasPorCobrarController::class, 'index'])->name('cuentas-por-cobrar.index');
    Route::post('/facturas/{factura}/pagos', [CuentasPorCobrarController::class, 'registrarPago'])->name('facturas.pagos.registrar');
    Route::get('/facturas/{factura}/detalle', [CuentasPorCobrarController::class, 'getDetalleFactura'])->name('facturas.detalle');
    Route::get('/cuentas-por-cobrar/exportar', [CuentasPorCobrarController::class, 'exportarExcel'])->name('cuentas-por-cobrar.export');
    Route::get('/administracion/cuentascobrar/factura/{facturaId}/detalle', [CuentasPorCobrarController::class, 'getDetalleFactura'])->where('facturaId', '[0-9]+')->name('cuentascobrar.factura.detalle');
    Route::get('/administracion/cuentascobrar/actualizar', [CuentasPorCobrarController::class, 'actualizar'])->name('cuentascobrar.actualizar');
});

Route::prefix('administracion/cuentaspago')->middleware('auth')->group(function () {
    Route::get('/pagos', [CuentasPorPagarController::class, 'index'])->name('cuentaspago.pagos');
    Route::get('/detalle/{id}', [CuentasPorPagarController::class, 'getDetallePago'])->where('id', '.*')->name('cuentaspago.detalle');
});

Route::prefix('api')->group(function () {
    Route::get('/proyectos/lista', [App\Http\Controllers\PolizaController::class, 'getProyectosLista']);
    Route::get('/cuentas-contables', [App\Http\Controllers\PolizaController::class, 'getCuentasContables']);
});

Route::middleware('auth')->group(function () {
    Route::get('/api/gastos-indirectos', [App\Http\Controllers\GastoIndirectoController::class, 'index'])->name('api.gastos-indirectos.index');
    Route::post('/api/gastos-indirectos', [App\Http\Controllers\GastoIndirectoController::class, 'store'])->name('api.gastos-indirectos.store');
    Route::get('/api/gastos-indirectos/{id}', [App\Http\Controllers\GastoIndirectoController::class, 'show'])->name('api.gastos-indirectos.show');
    Route::put('/api/gastos-indirectos/{id}', [App\Http\Controllers\GastoIndirectoController::class, 'update'])->name('api.gastos-indirectos.update');
    Route::delete('/api/gastos-indirectos/{id}', [App\Http\Controllers\GastoIndirectoController::class, 'destroy'])->name('api.gastos-indirectos.destroy');
    Route::get('/api/gastos-indirectos/kpis', [App\Http\Controllers\GastoIndirectoController::class, 'getKPIs'])->name('api.gastos-indirectos.kpis');
    Route::get('/api/gastos-indirectos/test', [App\Http\Controllers\GastoIndirectoController::class, 'test'])->name('api.gastos-indirectos.test');

    Route::get('/api/gastos-proyecto', [App\Http\Controllers\GastoProyectoController::class, 'index'])->name('api.gastos-proyecto.index');
    Route::post('/api/gastos-proyecto', [App\Http\Controllers\GastoProyectoController::class, 'store'])->name('api.gastos-proyecto.store');
    Route::get('/api/gastos-proyecto/{id}', [App\Http\Controllers\GastoProyectoController::class, 'show'])->name('api.gastos-proyecto.show');
    Route::put('/api/gastos-proyecto/{id}', [App\Http\Controllers\GastoProyectoController::class, 'update'])->name('api.gastos-proyecto.update');
    Route::delete('/api/gastos-proyecto/{id}', [App\Http\Controllers\GastoProyectoController::class, 'destroy'])->name('api.gastos-proyecto.destroy');
    Route::get('/api/gastos-proyecto/kpis', [App\Http\Controllers\GastoProyectoController::class, 'getKPIs'])->name('api.gastos-proyecto.kpis');
    Route::get('/api/gastos-proyecto/test', [App\Http\Controllers\GastoProyectoController::class, 'test'])->name('api.gastos-proyecto.test');

    Route::get('/api/diot/data', [App\Http\Controllers\DiotController::class, 'getData'])->name('api.diot.data');
    Route::get('/api/diot/descargar', [App\Http\Controllers\DiotController::class, 'descargarTxt'])->name('api.diot.descargar');
    Route::get('/api/diot/test', [App\Http\Controllers\DiotController::class, 'test'])->name('api.diot.test');

    Route::middleware('auth')->group(function () {
        Route::get('/api/complementos-pago/clientes', [App\Http\Controllers\ComplementoPagoController::class, 'getClientes'])->name('api.complementos-pago.clientes');
        Route::get('/api/complementos-pago/kpis', [App\Http\Controllers\ComplementoPagoController::class, 'getKPIs'])->name('api.complementos-pago.kpis');
        Route::get('/api/complementos-pago/test', [App\Http\Controllers\ComplementoPagoController::class, 'test'])->name('api.complementos-pago.test');
        Route::get('/api/complementos-pago/facturas-cliente', [App\Http\Controllers\ComplementoPagoController::class, 'getFacturasCliente'])->name('api.complementos-pago.facturas-cliente');
        Route::get('/api/complementos-pago/cuentas-banco', [App\Http\Controllers\ComplementoPagoController::class, 'getCuentasBanco'])->name('api.complementos-pago.cuentas-banco');
        Route::get('/api/complementos-pago', [App\Http\Controllers\ComplementoPagoController::class, 'index'])->name('api.complementos-pago.index');
        Route::post('/api/complementos-pago', [App\Http\Controllers\ComplementoPagoController::class, 'store'])->name('api.complementos-pago.store');
        Route::get('/api/complementos-pago/{id}', [App\Http\Controllers\ComplementoPagoController::class, 'show'])->where('id', '[0-9]+')->name('api.complementos-pago.show');
        Route::put('/api/complementos-pago/{id}', [App\Http\Controllers\ComplementoPagoController::class, 'update'])->where('id', '[0-9]+')->name('api.complementos-pago.update');
        Route::delete('/api/complementos-pago/{id}', [App\Http\Controllers\ComplementoPagoController::class, 'destroy'])->where('id', '[0-9]+')->name('api.complementos-pago.destroy');
        Route::post('/api/complementos-pago/{id}/timbrar', [App\Http\Controllers\ComplementoPagoController::class, 'timbrar'])->where('id', '[0-9]+')->name('api.complementos-pago.timbrar');
        Route::post('/api/complementos-pago/{id}/cancelar', [App\Http\Controllers\ComplementoPagoController::class, 'cancelar'])->where('id', '[0-9]+')->name('api.complementos-pago.cancelar');
        Route::get('/api/complementos-pago/{id}/xml', [App\Http\Controllers\ComplementoPagoController::class, 'xml'])->where('id', '[0-9]+')->name('api.complementos-pago.xml');
        Route::get('/api/complementos-pago/{id}/pdf', [App\Http\Controllers\ComplementoPagoController::class, 'pdf'])->where('id', '[0-9]+')->name('api.complementos-pago.pdf');

        Route::get('/api/retenciones/data', [App\Http\Controllers\RetencionController::class, 'getData'])->name('api.retenciones.data');
        Route::get('/api/retenciones/exportar', [App\Http\Controllers\RetencionController::class, 'exportarExcel'])->name('api.retenciones.exportar');
        Route::get('/api/retenciones/pdf', [App\Http\Controllers\RetencionController::class, 'pdf'])->name('api.retenciones.pdf');
        Route::get('/api/retenciones/test', [App\Http\Controllers\RetencionController::class, 'test'])->name('api.retenciones.test');
    });
});

/* 
Route::middleware(['auth'])->group(function () {
    // Route::get('/desviaciones', [App\Http\Controllers\DesviacionController::class, 'index'])->name('desviaciones');

    Route::prefix('desviaciones-api')->group(function () {
        Route::get('/resumen', [App\Http\Controllers\DesviacionController::class, 'resumen']);
        Route::get('/proyectos', [App\Http\Controllers\DesviacionController::class, 'proyectos']);
        Route::get('/costos', [App\Http\Controllers\DesviacionController::class, 'costos']);
        Route::get('/tiempos', [App\Http\Controllers\DesviacionController::class, 'tiempos']);
        Route::get('/graficos', [App\Http\Controllers\DesviacionController::class, 'graficos']);
        Route::get('/proyecto/{id}', [App\Http\Controllers\DesviacionController::class, 'proyectoDetalle']);
        Route::get('/exportar/excel', [App\Http\Controllers\DesviacionController::class, 'exportarExcel']);
        Route::get('/reporte/pdf', [App\Http\Controllers\DesviacionController::class, 'reportePdf']);
    });
}); */

Route::prefix('dev')->name('dev.')->group(function () {
    Route::get('/login', [App\Http\Controllers\Dev\DevAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [App\Http\Controllers\Dev\DevAuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [App\Http\Controllers\Dev\DevAuthController::class, 'logout'])->name('logout');
});

Route::prefix('dev')->middleware('dev.auth')->name('dev.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Dev\DevTicketController::class, 'dashboard'])->name('dashboard');
    Route::get('/tickets', [App\Http\Controllers\Dev\DevTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{id}', [App\Http\Controllers\Dev\DevTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/start', [App\Http\Controllers\Dev\DevTicketController::class, 'start'])->name('tickets.start');
    Route::post('/tickets/{id}/complete', [App\Http\Controllers\Dev\DevTicketController::class, 'complete'])->name('tickets.complete');
    Route::post('/tickets/{id}/comment', [App\Http\Controllers\Dev\DevTicketController::class, 'addComment'])->name('tickets.comment');
    Route::get('/api/stats', [App\Http\Controllers\Dev\DevTicketController::class, 'getStats'])->name('api.stats');
});

Route::middleware(['auth', 'role:cliente'])->prefix('cliente')->name('cliente.')->group(function () {
    Route::get('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [App\Http\Controllers\ClienteTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{id}', [App\Http\Controllers\ClienteTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/comment', [App\Http\Controllers\ClienteTicketController::class, 'addComment'])->name('tickets.comment');
    Route::post('/tickets/{id}/close', [App\Http\Controllers\ClienteTicketController::class, 'close'])->name('tickets.close');
});

Route::middleware(['auth'])->prefix('soporte')->name('soporte.')->group(function () {
    Route::get('/', [App\Http\Controllers\SoporteController::class, 'index'])->name('index');
    Route::get('/faq', [App\Http\Controllers\SoporteController::class, 'faq'])->name('faq');
    Route::get('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [App\Http\Controllers\ClienteTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [App\Http\Controllers\ClienteTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{id}', [App\Http\Controllers\ClienteTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/comment', [App\Http\Controllers\ClienteTicketController::class, 'addComment'])->name('tickets.comment');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/api/proyectos/{id}/partidas-select', function($id) {
        try {
            $partidas = DB::table('proyecto_partidas')
                ->where('proyecto_id', $id)
                ->where('activa', true)
                ->orderBy('orden', 'asc')
                ->orderBy('codigo', 'asc')
                ->select('id', 'codigo', 'nombre', 'seccion', 'categoria', 'unidad', 'cantidad', 'precio_unitario')
                ->get();

            $partidasTransformadas = $partidas->map(function($partida) {
                $partida->importe = $partida->cantidad * $partida->precio_unitario;
                return $partida;
            });

            return response()->json([
                'success' => true,
                'data' => $partidasTransformadas,
                'total' => $partidasTransformadas->count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    });

    Route::get('/api/proyectos/{proyecto}/presupuesto', [PresupuestoProyectoController::class, 'getPresupuesto']);
    Route::get('/api/proyectos/{proyecto}/partidas', [PresupuestoProyectoController::class, 'getPartidas']);
});

Route::middleware('auth')->prefix('api/dashboard')->group(function () {
    Route::get('/completo', [DashboardController::class, 'getDashboardCompleto']);
    Route::get('/kpis', [DashboardController::class, 'getKPIGenerales']);
    Route::get('/alertas', [DashboardController::class, 'getAlertasSistemaApi']);
    Route::get('/proyectos-list', [DashboardController::class, 'getProyectosList']);
    Route::get('/proyectos/resumen', [DashboardController::class, 'getResumenProyectosApi']);
    Route::get('/proyectos/tendencia', [DashboardController::class, 'getProyectosTendencia']);
    Route::get('/contratistas/resumen', [DashboardController::class, 'getResumenContratistasApi']);
    Route::get('/contratistas/asignaciones', [DashboardController::class, 'getAsignacionesContratistas']);
    Route::get('/contratistas/gastos', [DashboardController::class, 'getGastosContratistas']);
    Route::get('/ventas/tendencia', [DashboardController::class, 'getVentasTendencia']);
    Route::get('/ventas/proyecto', [DashboardController::class, 'getVentasProyecto']);
    Route::get('/ventas/facturacion', [DashboardController::class, 'getFacturacionDiaria']);
    Route::get('/finanzas/cuentas-pagar', [DashboardController::class, 'getCuentasPagar']);
    Route::get('/finanzas/cuentas-cobrar', [DashboardController::class, 'getCuentasCobrar']);
    Route::get('/finanzas/rentabilidad', [DashboardController::class, 'getRentabilidad']);
    Route::get('/finanzas/estado-resultados', [DashboardController::class, 'getEstadoResultados']);
    Route::get('/finanzas/flujo-efectivo', [DashboardController::class, 'getFlujoEfectivo']);
    Route::get('/rrhh/nomina', [DashboardController::class, 'getNominaResumenApi']);
    Route::get('/rrhh/nomina-proyectos', [DashboardController::class, 'getNominaProyectos']);
    Route::get('/rrhh/asistencia', [DashboardController::class, 'getAsistenciaResumen']);
    Route::get('/maquinaria/estado', [DashboardController::class, 'getMaquinariaEstadoApi']);
    Route::get('/maquinaria/costos', [DashboardController::class, 'getMaquinariaCostos']);
    Route::get('/inventario/resumen', [DashboardController::class, 'getResumenInventarioApi']);
    Route::get('/bitacora/resumen', [DashboardController::class, 'getResumenBitacoraApi']);
    Route::get('/licitaciones/resumen', [DashboardController::class, 'getResumenLicitaciones']);
    Route::get('/seguimiento-obra', [DashboardController::class, 'getSeguimientoObra']);
    Route::get('/conciliacion/resumen', [DashboardController::class, 'getResumenConciliacion']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::post('/modules/toggle/{id}', [ModuleController::class, 'toggle'])->name('modules.toggle');
    Route::post('/modules/update-order/{id}', [ModuleController::class, 'updateOrder'])->name('modules.update-order');
    Route::post('/modules/move/{id}/{direction}', [ModuleController::class, 'move'])->name('modules.move');
    Route::get('/modules/all', [ModuleController::class, 'getAll'])->name('modules.all');
    Route::get('/modules/section/{section}', [ModuleController::class, 'getBySection'])->name('modules.by-section');
    Route::get('/modules/section/{section}/active', [ModuleController::class, 'getActiveBySection'])->name('modules.active-by-section');
    Route::post('/modules', [ModuleController::class, 'store'])->name('modules.store');
    Route::put('/modules/{id}', [ModuleController::class, 'update'])->name('modules.update');
    Route::delete('/modules/{id}', [ModuleController::class, 'destroy'])->name('modules.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/notification/demo', [NotificationController::class, 'demo'])->name('notification.demo');
    Route::get('/notificaciones', [NotificationController::class, 'historial'])->name('notificaciones.index');
    Route::get('/notificaciones/preferencias', [NotificationController::class, 'preferencias'])->name('notificaciones.preferencias');
    Route::post('/notificaciones/preferencias', [NotificationController::class, 'guardarPreferencias'])->name('notificaciones.preferencias.guardar');
});

Route::prefix('api')->middleware(['auth'])->group(function () {
    Route::prefix('notifications')->group(function () {
        Route::get('/unread', [NotificationController::class, 'unread'])->name('api.notifications.unread');
        Route::get('/', [NotificationController::class, 'index'])->name('api.notifications.index');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('api.notifications.mark-read');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('api.notifications.mark-all-read');
        Route::delete('/clear-all', [NotificationController::class, 'clearAll'])->name('api.notifications.clear-all');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('api.notifications.destroy');
    });

    Route::prefix('push')->group(function () {
        Route::post('/subscribe', [App\Http\Controllers\Api\PushController::class, 'subscribe'])->name('api.push.subscribe');
        Route::post('/unsubscribe', [App\Http\Controllers\Api\PushController::class, 'unsubscribe'])->name('api.push.unsubscribe');
    });
});

Route::get('/ping', function() {
    return response()->json([
        'status' => 'ok',
        'message' => 'Servidor funcionando',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

Route::get('/cfdi-test', function() {
    return response()->json([
        'message' => '✅ Ruta CFDI funcionando correctamente',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

Route::get('/cfdi-xml', function() {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" Version="4.0" Serie="A" Folio="0001" Fecha="' . date('Y-m-d\TH:i:s') . '" SubTotal="100.00" Total="116.00" TipoDeComprobante="I" MetodoPago="PUE" FormaPago="01" Moneda="MXN" LugarExpedicion="45100" Exportacion="01">';
    $xml .= '<cfdi:Emisor Rfc="EKU9003173C9" Nombre="ESCUELA KEMPER URGATE" RegimenFiscal="601"/>';
    $xml .= '<cfdi:Receptor Rfc="XAXX010101000" Nombre="PUBLICO EN GENERAL" UsoCFDI="G01" DomicilioFiscalReceptor="64000" RegimenFiscalReceptor="616"/>';
    $xml .= '<cfdi:Conceptos><cfdi:Concepto ClaveProdServ="01010101" Cantidad="1" ClaveUnidad="ACT" Descripcion="Producto de prueba" ValorUnitario="100.00" Importe="100.00" ObjetoImp="02"><cfdi:Traslados><cfdi:Traslado Base="100.00" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="16.00"/></cfdi:Traslados></cfdi:Concepto></cfdi:Conceptos>';
    $xml .= '<cfdi:Impuestos><cfdi:Traslados><cfdi:Traslado Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="16.00"/></cfdi:Traslados></cfdi:Impuestos>';
    $xml .= '</cfdi:Comprobante>';

    return response($xml, 200)
        ->header('Content-Type', 'application/xml')
        ->header('Content-Disposition', 'inline; filename="cfdi_prueba.xml"');
});

Route::middleware(['auth'])->prefix('cfdi')->group(function () {
    Route::get('/', [App\Http\Controllers\Facturacion\CFDIController::class, 'indexView'])->name('cfdi.index');
    Route::get('/data', [App\Http\Controllers\Facturacion\CFDIController::class, 'getData']);
    Route::get('/{id}', [App\Http\Controllers\Facturacion\CFDIController::class, 'show']);
    Route::get('/{id}/pdf', [App\Http\Controllers\Facturacion\CFDIController::class, 'pdf']);
    Route::get('/{id}/xml', [App\Http\Controllers\Facturacion\CFDIController::class, 'xml']);
});

Route::middleware(['auth'])->prefix('logs')->name('logs.')->group(function () {
    Route::get('/', [App\Http\Controllers\LogViewerController::class, 'index'])->name('index');
    Route::get('/clear', [App\Http\Controllers\LogViewerController::class, 'clear'])->name('clear');
    Route::get('/download', [App\Http\Controllers\LogViewerController::class, 'download'])->name('download');
});

Route::get('/', function () {
    return view('page.index');
})->name('landing');

Route::middleware(['auth'])->prefix('admin/api')->group(function () {
    Route::get('/contrarecibos', [ContrareciboController::class, 'getData'])->name('admin.api.contrarecibos');
    Route::post('/contrarecibos', [ContrareciboController::class, 'store'])->name('admin.api.contrarecibos.store');
    Route::get('/contrarecibos/codigos-sat', [ContrareciboController::class, 'getCodigosSat'])->name('admin.api.contrarecibos.codigos-sat');
    Route::get('/facturas-para-pago', [ContrareciboController::class, 'facturasParaPago'])->name('admin.api.facturas-para-pago');
    Route::get('/contrarecibos/{id}', [ContrareciboController::class, 'show'])->where('id', '[0-9]+')->name('admin.api.contrarecibos.show');
    Route::put('/contrarecibos/{id}', [ContrareciboController::class, 'update'])->where('id', '[0-9]+')->name('admin.api.contrarecibos.update');
    Route::delete('/contrarecibos/{id}', [ContrareciboController::class, 'destroy'])->where('id', '[0-9]+')->name('admin.api.contrarecibos.destroy');
});

Route::middleware(['auth'])->get('/api/contactos-para-contrarecibo', function () {
    return \Illuminate\Support\Facades\DB::table('contactos')
        ->whereNull('deleted_at')
        ->orderBy('razon_social')
        ->select('contacto_id', 'razon_social', 'rfc')
        ->get();
})->name('api.contactos-para-contrarecibo');

Route::middleware(['auth'])->prefix('prepagos')->name('prepagos.')->group(function () {
    Route::get('/', [PrepagoController::class, 'index'])->name('index');
    Route::get('/listado', [PrepagoController::class, 'listado'])->name('listado');
    Route::get('/proveedores', [PrepagoController::class, 'proveedores'])->name('proveedores');
    Route::post('/', [PrepagoController::class, 'store'])->name('store');
    Route::get('/{id}', [PrepagoController::class, 'show'])->name('show');
    Route::put('/{id}', [PrepagoController::class, 'update'])->name('update');
    Route::delete('/{id}', [PrepagoController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/pdf', [PrepagoController::class, 'pdf'])->name('pdf');
    Route::get('/export/excel', [PrepagoController::class, 'exportExcel'])->name('export.excel');
});

Route::prefix('creditos')->name('creditos.')->group(function () {
    Route::get('/', [CreditoController::class, 'index'])->name('index');
    Route::get('/listar', [CreditoController::class, 'listar'])->name('listar');
    Route::get('/bancos', [CreditoController::class, 'bancos'])->name('bancos');
    Route::get('/{id}/editar', [CreditoController::class, 'editar'])->name('editar');
    Route::post('/crear', [CreditoController::class, 'crear'])->name('crear');
    Route::put('/{id}/actualizar', [CreditoController::class, 'actualizar'])->name('actualizar');
    Route::delete('/{id}/eliminar', [CreditoController::class, 'eliminar'])->name('eliminar');
    Route::get('/{id}/ver', [CreditoController::class, 'ver'])->name('ver');
    Route::get('/{id}/parcialidades', [CreditoController::class, 'parcialidades'])->name('parcialidades');
    Route::get('/{id}/pdf', [CreditoController::class, 'pdf'])->name('pdf');
    Route::get('/exportar', [CreditoController::class, 'exportar'])->name('exportar');

    Route::prefix('{creditoId}/parcialidades')->name('parcialidades.')->group(function () {
        Route::post('/', [CreditoController::class, 'crearParcialidad'])->name('crear');
        Route::put('/{parcialidadId}', [CreditoController::class, 'actualizarParcialidad'])->name('actualizar');
        Route::delete('/{parcialidadId}', [CreditoController::class, 'eliminarParcialidad'])->name('eliminar');
    });
});

Route::middleware(['auth'])->prefix('anticipos')->name('anticipos.')->group(function () {
    Route::get('/', [AnticipoController::class, 'index'])->name('index');
    Route::get('/listar', [AnticipoController::class, 'listar'])->name('listar');
    Route::post('/', [AnticipoController::class, 'store'])->name('store');
    Route::get('/{id}', [AnticipoController::class, 'show'])->name('show');
    Route::put('/{id}', [AnticipoController::class, 'update'])->name('update');
    Route::delete('/{id}', [AnticipoController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/pdf', [AnticipoController::class, 'pdf'])->name('pdf');
    Route::post('/{id}/liquidar', [AnticipoController::class, 'liquidar'])->name('liquidar');
    Route::get('/exportar/excel', [AnticipoController::class, 'exportarExcel'])->name('exportar.excel');
    Route::get('/catalogos/datos', [AnticipoController::class, 'catalogos'])->name('catalogos');
});

Route::prefix('presupuesto-mensual')->group(function () {
    Route::get('/', [PresupuestoMensualController::class, 'index'])->name('presupuesto-mensual.index');
    Route::get('/listar', [PresupuestoMensualController::class, 'listar'])->name('presupuesto-mensual.listar');
    Route::post('/', [PresupuestoMensualController::class, 'store'])->name('presupuesto-mensual.store');
    Route::get('/{id}', [PresupuestoMensualController::class, 'show'])->name('presupuesto-mensual.show');
    Route::put('/{id}', [PresupuestoMensualController::class, 'update'])->name('presupuesto-mensual.update');
    Route::delete('/{id}', [PresupuestoMensualController::class, 'destroy'])->name('presupuesto-mensual.destroy');
    Route::get('/exportar/excel', [PresupuestoMensualController::class, 'exportarExcel'])->name('presupuesto-mensual.excel');
    Route::get('/{id}/pdf', [PresupuestoMensualController::class, 'pdf'])->name('presupuesto-mensual.pdf');
});

// ============================================================
// FACTURACIÓN
// ============================================================
Route::middleware(['auth'])->group(function () {
    Route::get('/facturacion', [FacturaController::class, 'indexView'])->name('facturacion.index');
    Route::get('/facturacion/data', [FacturaController::class, 'getData'])->name('facturacion.data');
    Route::get('/facturacion/excel', [FacturaController::class, 'exportarExcel'])->name('facturacion.excel');
    Route::get('/facturacion/{id}/pdf', [FacturaController::class, 'pdf'])->where('id', '[0-9]+')->name('facturacion.pdf');
    Route::get('/facturacion/{id}/xml', [FacturaController::class, 'downloadXml'])->where('id', '[0-9]+')->name('facturacion.xml');
    Route::get('/facturacion/{id}/edit', [FacturaController::class, 'edit'])->where('id', '[0-9]+');
    Route::get('/facturacion/{id}', [FacturaController::class, 'show'])->where('id', '[0-9]+')->name('facturacion.show');
    Route::post('/api/facturas', [FacturaController::class, 'store'])->name('api.facturas.store');
    Route::put('/api/facturas/{id}', [FacturaController::class, 'update'])->where('id', '[0-9]+')->name('api.facturas.update');
    Route::delete('/api/facturas/{id}', [FacturaController::class, 'destroy'])->where('id', '[0-9]+');
    Route::post('/facturacion/{id}/timbrar', [FacturaController::class, 'timbrarFactura'])->where('id', '[0-9]+')->name('facturacion.timbrar');
    Route::post('/facturacion/{id}/cancelar', [FacturaController::class, 'cancelarFactura'])->where('id', '[0-9]+')->name('facturacion.cancelar');
    Route::get('/api/proyectos/activos', [FacturaController::class, 'getProyectosActivos']);
    Route::get('/api/contactos', [FacturaController::class, 'getClientes']);
    Route::get('/api/series/activas', [FacturaController::class, 'getSeriesActivas']);
    Route::get('/api/series/nota-credito', [FacturaController::class, 'getSeriesNotaCredito']);
    Route::get('/api/series/{id}/siguiente-folio', [FacturaController::class, 'getSiguienteFolio'])->where('id', '[0-9]+');
    Route::get('/api/sat/uso-cfdi', [FacturaController::class, 'getUsosCFDI']);
    Route::get('/api/sat/formas-pago', [FacturaController::class, 'getFormasPago']);
    Route::get('/api/sat/metodos-pago', [FacturaController::class, 'getMetodosPago']);
    Route::get('/api/sat/claves-producto-servicio', [FacturaController::class, 'getClavesProductoServicio']);
    Route::get('/api/sat/claves-unidad-medida', [FacturaController::class, 'getClavesUnidadMedida']);
    Route::get('/api/notas-venta/disponibles', [FacturaController::class, 'getNotasVentaDisponibles']);
    Route::get('/api/series/catalogo', [FacturaController::class, 'getSeriesCatalogo']);
    Route::post('/api/series/catalogo', [FacturaController::class, 'storeSerie']);
    Route::put('/api/series/catalogo/{id}', [FacturaController::class, 'updateSerie'])->where('id', '[0-9]+');
    Route::delete('/api/series/catalogo/{id}', [FacturaController::class, 'destroySerie'])->where('id', '[0-9]+');
    Route::get('/api/facturas-para-pago', [FacturaController::class, 'getFacturasParaPago']);
    Route::get('/api/facturas-para-refactura', [FacturaController::class, 'getFacturasParaRefactura']);
    Route::get('/api/facturas-para-nota-credito', [FacturaController::class, 'getFacturasParaNotaCredito']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/notas-venta', [App\Http\Controllers\NotaVentaController::class, 'indexView'])->name('notas-venta.index');
    Route::get('/notas-venta/data', [App\Http\Controllers\NotaVentaController::class, 'getData'])->name('notas-venta.data');
    Route::get('/api/notas-venta/disponibles', [App\Http\Controllers\NotaVentaController::class, 'getDisponibles'])->name('api.notas-venta.disponibles');
    Route::post('/api/notas-venta', [App\Http\Controllers\NotaVentaController::class, 'store'])->name('api.notas-venta.store');
    Route::get('/api/notas-venta/{id}', [App\Http\Controllers\NotaVentaController::class, 'show'])->where('id', '[0-9]+')->name('api.notas-venta.show');
    Route::put('/api/notas-venta/{id}', [App\Http\Controllers\NotaVentaController::class, 'update'])->where('id', '[0-9]+')->name('api.notas-venta.update');
    Route::delete('/api/notas-venta/{id}', [App\Http\Controllers\NotaVentaController::class, 'destroy'])->where('id', '[0-9]+')->name('api.notas-venta.destroy');
    Route::get('/api/facturas-para-refactura', [App\Http\Controllers\Facturacion\FacturaController::class, 'getFacturasParaRefactura'])->name('api.facturas-para-refactura');
});

Route::get('/admin/api/cheques-transferencias/{id}/pdf', [ChequeTransferenciaController::class, 'descargarPdfIndividual'])->name('cheques-transferencias.pdf.individual');
Route::get('/rh/lista/{fecha}/pdf', [ListaAsistenciaController::class, 'generarPDFDia'])->name('rh.lista.pdf')->middleware('auth');

Route::prefix('api/expedientes')->name('expedientes.')->group(function () {
    Route::get('/tipos', [\App\Http\Controllers\ExpedienteController::class, 'tipos'])->name('tipos.index');
    Route::post('/tipos', [\App\Http\Controllers\ExpedienteController::class, 'storeTipo'])->name('tipos.store');
    Route::put('/tipos/{id}', [\App\Http\Controllers\ExpedienteController::class, 'updateTipo'])->name('tipos.update');
    Route::get('/datagrid', [\App\Http\Controllers\ExpedienteController::class, 'datagrid'])->name('datagrid');
    Route::post('/', [\App\Http\Controllers\ExpedienteController::class, 'store'])->name('store');
    Route::get('/{id}', [\App\Http\Controllers\ExpedienteController::class, 'show'])->name('show');
    Route::put('/{id}', [\App\Http\Controllers\ExpedienteController::class, 'update'])->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\ExpedienteController::class, 'destroy'])->name('destroy');
});

Route::get('/expedientes', [\App\Http\Controllers\ExpedienteController::class, 'index'])->name('expedientes.index');

Route::middleware(['auth'])->prefix('pendiente-facturar')->group(function () {
    Route::get('/', [PendienteFacturacionController::class, 'indexView'])->name('pendiente-facturar.index');
    Route::get('/data', [PendienteFacturacionController::class, 'getData'])->name('pendiente-facturar.data');
    Route::get('/{id}', [PendienteFacturacionController::class, 'show'])->where('id', '[0-9]+')->name('pendiente-facturar.show');
});

Route::get('/rh/justificantes/export/excel', [JustificacionPermisoController::class, 'exportExcel'])
    ->name('justificantes.export');

Route::get('/rh/control/export-excel', [ControlHorariosController::class, 'exportExcel'])
    ->name('rh.control.export');

Route::get('/api/inventario-por-obra/exportar', [InventarioProyectoController::class, 'exportarInventarioPorObra'])
    ->name('inventario.exportar');

Route::get('/compras/requisiciones/exportar', [RequisicionController::class, 'exportar'])
    ->name('requisiciones.exportar');

Route::get('/inventario/api/requisiciones/exportar', [RequisicionMaterialController::class, 'exportar'])
    ->name('requisiciones.exportar');

Route::post('/chat/transcribir', [ChatController::class, 'transcribir'])->name('chat.transcribir');

Route::middleware(['auth'])->prefix('desviaciones-api')->name('desviaciones.api.')->group(function () {
    Route::get('/resumen',           [DesviacionesController::class, 'resumen'])->name('resumen');
    Route::get('/proyectos',         [DesviacionesController::class, 'proyectos'])->name('proyectos');
    Route::get('/costos',            [DesviacionesController::class, 'costos'])->name('costos');
    Route::get('/tiempos',           [DesviacionesController::class, 'tiempos'])->name('tiempos');
    Route::get('/graficos',          [DesviacionesController::class, 'graficos'])->name('graficos');
    Route::post('/actualizar-causa', [DesviacionesController::class, 'actualizarCausa'])->name('actualizar-causa');
    Route::get('/exportar/excel',    [DesviacionesController::class, 'exportarExcel'])->name('exportar.excel');
    Route::get('/reporte/pdf',       [DesviacionesController::class, 'reportePdf'])->name('reporte.pdf');
});

Route::get('/rh/finiquito/{id}/pdf', [FiniquitoController::class, 'generarPDF'])
    ->name('rh.finiquito.pdf');


require __DIR__.'/auth.php';

// Portal del contratista: acceso por enlace personal, sin usuario del ERP
Route::prefix('portal-contratista')->name('portal-contratista.')->group(function () {
    Route::get('/acceso/{token}', [App\Http\Controllers\PortalContratistaController::class, 'entrar'])->middleware('throttle:10,1,portal-acceso')->name('entrar');
    Route::middleware([App\Http\Middleware\PortalContratista::class, 'throttle:120,1,portal-api'])->group(function () {
        Route::get('/', [App\Http\Controllers\PortalContratistaController::class, 'inicio'])->name('inicio');
        Route::post('/salir', [App\Http\Controllers\PortalContratistaController::class, 'salir'])->name('salir');
        Route::get('/api/resumen', [App\Http\Controllers\PortalContratistaController::class, 'resumen'])->name('resumen');
        Route::get('/api/contratos/{id}', [App\Http\Controllers\PortalContratistaController::class, 'contrato'])->where('id', '[0-9]+')->name('contrato');
        Route::post('/api/contratos/{id}/estimaciones/preview', [App\Http\Controllers\PortalContratistaController::class, 'previsualizar'])->where('id', '[0-9]+')->name('estimaciones.preview');
        Route::post('/api/contratos/{id}/estimaciones', [App\Http\Controllers\PortalContratistaController::class, 'guardarEstimacion'])->where('id', '[0-9]+')->name('estimaciones.store');
        Route::put('/api/estimaciones/{id}', [App\Http\Controllers\PortalContratistaController::class, 'actualizarEstimacion'])->where('id', '[0-9]+')->name('estimaciones.update');
        Route::get('/estimaciones/{id}/pdf', [App\Http\Controllers\PortalContratistaController::class, 'pdfEstimacion'])->where('id', '[0-9]+')->name('estimaciones.pdf');
        Route::post('/api/contratos/{id}/facturas', [App\Http\Controllers\PortalContratistaController::class, 'cargarFactura'])->where('id', '[0-9]+')->name('facturas.store');
        Route::post('/api/contratos/{id}/bitacora', [App\Http\Controllers\PortalContratistaController::class, 'bitacora'])->where('id', '[0-9]+')->name('bitacora.store');
        Route::post('/api/documentos', [App\Http\Controllers\PortalContratistaController::class, 'subirDocumento'])->name('documentos.store');
        Route::get('/documentos/{id}', [App\Http\Controllers\PortalContratistaController::class, 'archivoDocumento'])->where('id', '[0-9]+')->name('documentos.archivo');
        Route::post('/api/ordenes/{id}/{accion}', [App\Http\Controllers\PortalContratistaController::class, 'accionOrden'])->where(['id' => '[0-9]+', 'accion' => 'aceptar|rechazar|avance|terminar'])->name('ordenes.accion');
        Route::get('/estado-cuenta', [App\Http\Controllers\PortalContratistaController::class, 'estadoCuenta'])->name('estado-cuenta');
    });
});

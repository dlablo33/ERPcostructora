<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\NominaController;

use App\Http\Controllers\MonedaController;
use App\Http\Controllers\TipoCambioController;
use App\Http\Controllers\BancoController;
use App\Http\Controllers\MetodoPagoController;
use App\Http\Controllers\TipoIngresoController;
use App\Http\Controllers\TipoEgresoController;
use App\Http\Controllers\CategoriaGastoController;
use App\Http\Controllers\CuentaBancariaController;
use App\Http\Controllers\MovimientoBancarioController;
use App\Http\Controllers\CuentaContableController;
use App\Http\Controllers\ChequeTransferenciaController;
use App\Http\Controllers\PresupuestoProyectoController;
use App\Http\Controllers\EstadoResultadosController;
use App\Http\Controllers\NotificationController;

// NUEVOS: Controladores de RH
use App\Http\Controllers\RH\RolController;
use App\Http\Controllers\RH\PuestoController;

use App\Models\Proyecto;
use App\Models\ProyectoPartida;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==================== RUTAS PÚBLICAS (SIN AUTENTICACIÓN) ====================

// Ruta de prueba
Route::get('/health', function() {
    return response()->json(['status' => 'ok', 'message' => 'API funcionando correctamente']);
});

// ==================== ESTADO DE RESULTADOS (PÚBLICO PARA PRUEBAS) ====================
Route::get('/estado-resultados-periodos', [EstadoResultadosController::class, 'getPeriodos']);
Route::get('/estado-resultados-data', [EstadoResultadosController::class, 'getData']);

// ==========================================
// RUTAS PARA PRESUPUESTO DE PROYECTOS
// ==========================================

// Obtener lista de proyectos
Route::get('/proyectos', function() {
    $proyectos = Proyecto::where('status', 'activo')
        ->orderBy('codigo')
        ->get(['id', 'codigo', 'nombre', 'cliente_nombre', 'fecha_inicio', 'fecha_fin', 'ubicacion']);
    return response()->json(['success' => true, 'data' => $proyectos]);
});

// Obtener presupuesto de un proyecto
Route::get('/proyectos/{proyecto}/presupuesto', [PresupuestoProyectoController::class, 'getPresupuesto']);
Route::get('/proyectos/{proyecto}/partidas', [PresupuestoProyectoController::class, 'getPartidas']);
Route::get('/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'getPartida']);
Route::post('/proyectos/{proyecto}/partidas', [PresupuestoProyectoController::class, 'storePartida']);
Route::put('/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'updatePartida']);
Route::delete('/proyectos/{proyecto}/partidas/{partida}', [PresupuestoProyectoController::class, 'destroyPartida']);
Route::get('/proyectos/{proyecto}/resumen-seccion', [PresupuestoProyectoController::class, 'getResumenPorSeccion']);
Route::get('/proyectos/{proyecto}/exportar-excel', [PresupuestoProyectoController::class, 'exportarExcel']);

// ==========================================
// CUENTAS CONTABLES API
// ==========================================
Route::get('/cuentas-contables', [CuentaContableController::class, 'getData']);
Route::post('/cuentas-contables', [CuentaContableController::class, 'store']);
Route::get('/cuentas-contables/{id}', [CuentaContableController::class, 'show']);
Route::put('/cuentas-contables/{id}', [CuentaContableController::class, 'update']);
Route::delete('/cuentas-contables/{id}', [CuentaContableController::class, 'destroy']);
Route::get('/cuentas-contables-padre', [CuentaContableController::class, 'getCuentasPadre']);

// ==========================================
// CUENTAS BANCARIAS API
// ==========================================
Route::get('/cuentas-bancarias', [CuentaBancariaController::class, 'getData']);
Route::post('/cuentas-bancarias', [CuentaBancariaController::class, 'store']);
Route::get('/cuentas-bancarias/{id}', [CuentaBancariaController::class, 'show']);
Route::put('/cuentas-bancarias/{id}', [CuentaBancariaController::class, 'update']);
Route::delete('/cuentas-bancarias/{id}', [CuentaBancariaController::class, 'destroy']);

// Movimientos Bancarios para Estados de Cuenta
Route::get('/movimientos-bancarios', [MovimientoBancarioController::class, 'getDataForEstadosCuenta']);

// ==========================================
// MONEDAS API
// ==========================================
Route::get('/monedas', [MonedaController::class, 'index']);
Route::post('/monedas', [MonedaController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/monedas/{id}', [MonedaController::class, 'show']);
Route::put('/monedas/{id}', [MonedaController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/monedas/{id}', [MonedaController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);
Route::get('/monedas-activas', [MonedaController::class, 'getActivas']);

// ==========================================
// BANCOS API
// ==========================================
Route::get('/bancos', [BancoController::class, 'index']);
Route::post('/bancos', [BancoController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/bancos/{id}', [BancoController::class, 'show']);
Route::put('/bancos/{id}', [BancoController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/bancos/{id}', [BancoController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);
Route::get('/bancos-activos', [BancoController::class, 'getActivos']);

// ==========================================
// TIPOS DE INGRESO API
// ==========================================
Route::get('/tipos-ingreso', [TipoIngresoController::class, 'index']);
Route::post('/tipos-ingreso', [TipoIngresoController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/tipos-ingreso/{id}', [TipoIngresoController::class, 'show']);
Route::put('/tipos-ingreso/{id}', [TipoIngresoController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/tipos-ingreso/{id}', [TipoIngresoController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);
Route::get('/tipos-ingreso-activos', [TipoIngresoController::class, 'getActivos']);

// ==========================================
// TIPOS DE EGRESO API
// ==========================================
Route::get('/tipos-egreso', [TipoEgresoController::class, 'index']);
Route::post('/tipos-egreso', [TipoEgresoController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/tipos-egreso/{id}', [TipoEgresoController::class, 'show']);
Route::put('/tipos-egreso/{id}', [TipoEgresoController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/tipos-egreso/{id}', [TipoEgresoController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);
Route::get('/tipos-egreso-activos', [TipoEgresoController::class, 'getActivos']);

// ==========================================
// MÉTODOS DE PAGO API
// ==========================================
Route::get('/metodos-pago', [MetodoPagoController::class, 'index']);
Route::post('/metodos-pago', [MetodoPagoController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/metodos-pago/{id}', [MetodoPagoController::class, 'show']);
Route::put('/metodos-pago/{id}', [MetodoPagoController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/metodos-pago/{id}', [MetodoPagoController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);
Route::get('/metodos-pago-activos', [MetodoPagoController::class, 'getActivos']);

// ==========================================
// TIPOS DE CAMBIO API
// ==========================================
Route::get('/tipos-cambio', [TipoCambioController::class, 'index']);
Route::post('/tipos-cambio', [TipoCambioController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/tipos-cambio/{id}', [TipoCambioController::class, 'show']);
Route::put('/tipos-cambio/{id}', [TipoCambioController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/tipos-cambio/{id}', [TipoCambioController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);

// ==========================================
// CATEGORÍAS DE GASTO API
// ==========================================
Route::get('/categorias-gasto', [CategoriaGastoController::class, 'index']);
Route::post('/categorias-gasto', [CategoriaGastoController::class, 'store'])->middleware(['web', 'auth', 'admin']);
Route::get('/categorias-gasto/{id}', [CategoriaGastoController::class, 'show']);
Route::put('/categorias-gasto/{id}', [CategoriaGastoController::class, 'update'])->middleware(['web', 'auth', 'admin']);
Route::delete('/categorias-gasto/{id}', [CategoriaGastoController::class, 'destroy'])->middleware(['web', 'auth', 'admin']);

// ==========================================
// ROLES Y PUESTOS API
// ==========================================
// NOTA: Estas rutas están FUERA de auth:sanctum porque el front
// las consume con CSRF de sesión web (no con token Bearer).
// El orden importa: las rutas específicas (permisos) van ANTES
// del apiResource para que no las capture {role}/{id}.

// Permisos disponibles y permisos por rol
Route::get('/roles/permisos', [RolController::class, 'getPermisos']);
Route::get('/roles/{id}/permisos', [RolController::class, 'getPermisosByRol']);

// CRUD de roles y puestos
Route::apiResource('roles', RolController::class);
Route::apiResource('puestos', PuestoController::class);

// Puestos por área (para selects dependientes)
Route::get('/puestos-por-area', [PuestoController::class, 'getByArea']);

// Ruta para el selector de cuentas contables
Route::get('/cuentas-contables', [AreaController::class, 'cuentasContables'])
    ->name('api.cuentas-contables');

// ==================== RUTAS CON AUTENTICACIÓN ====================
Route::middleware('auth:sanctum')->group(function () {
    
    // Ruta para obtener el usuario autenticado
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Rutas de chat
    Route::get('/chat/users', [ChatController::class, 'getUsers']);
    Route::get('/chat/messages/{userId}', [ChatController::class, 'getMessages']);
    Route::post('/chat/send', [ChatController::class, 'sendMessage']);
    Route::post('/chat/mark-read/{userId}', [ChatController::class, 'markAsRead']);
    
    // Rutas API para Nómina
    Route::prefix('nomina')->name('api.nomina.')->group(function () {
        Route::get('/', [NominaController::class, 'index'])->name('index');
        Route::post('/calcular', [NominaController::class, 'calcular'])->name('calcular');
        Route::get('/{id}', [NominaController::class, 'show'])->name('show');
        Route::put('/{id}/estatus', [NominaController::class, 'actualizarEstatus'])->name('actualizar-estatus');
        Route::delete('/{id}', [NominaController::class, 'cancelar'])->name('cancelar');
        Route::get('/{id}/print', [NominaController::class, 'imprimirRecibo'])->name('print');
        Route::get('/{id}/pdf', [NominaController::class, 'generarPDF'])->name('pdf');
        Route::get('/resumen', [NominaController::class, 'resumen'])->name('resumen');
        Route::post('/exportar', [NominaController::class, 'exportar'])->name('exportar');
    });
    
    // MOVIMIENTOS BANCARIOS API
    Route::get('/movimientos', [MovimientoBancarioController::class, 'index']);
    Route::post('/movimientos', [MovimientoBancarioController::class, 'store']);
    Route::get('/movimientos/{id}', [MovimientoBancarioController::class, 'show']);
    Route::put('/movimientos/{id}', [MovimientoBancarioController::class, 'update']);
    Route::delete('/movimientos/{id}', [MovimientoBancarioController::class, 'destroy']);
    Route::post('/movimientos/{id}/aplicar', [MovimientoBancarioController::class, 'aplicar']);
    Route::post('/movimientos/{id}/cancelar', [MovimientoBancarioController::class, 'cancelar']);
    Route::get('/categorias-por-tipo-egreso/{tipoEgresoId}', [MovimientoBancarioController::class, 'getCategoriasPorTipoEgreso']);
    Route::get('/saldo-cuenta/{cuentaId}', [MovimientoBancarioController::class, 'getSaldoCuenta']);
    
    // CUENTAS BANCARIAS API - Actualizar saldos
    Route::post('/cuentas-bancarias/{id}/actualizar-saldo', [CuentaBancariaController::class, 'actualizarSaldo']);
    Route::post('/cuentas-bancarias/actualizar-todos-saldos', [CuentaBancariaController::class, 'actualizarTodosSaldos']);

    // ==================== CHEQUES Y TRANSFERENCIAS ====================
    // NOTA: se quitó el prefijo /api/ duplicado (antes generaba /api/api/...)
    // La ruta con /data va ANTES de /{id} para evitar que "data" se interprete como ID.
    Route::get('/cheques-transferencias/data', [ChequeTransferenciaController::class, 'getData']);
    Route::get('/cheques-transferencias', [ChequeTransferenciaController::class, 'index'])->name('cheques.transferencias');
    Route::post('/cheques-transferencias', [ChequeTransferenciaController::class, 'store']);
    Route::get('/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'show']);
    Route::put('/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'update']);
    Route::delete('/cheques-transferencias/{id}', [ChequeTransferenciaController::class, 'destroy']);
    Route::post('/cheques-transferencias/{id}/aplicar', [ChequeTransferenciaController::class, 'aplicar']);

    // ==================== NOTIFICACIONES ====================
    Route::prefix('notifications')->group(function () {
        Route::get('/unread', [NotificationController::class, 'unread']);
        Route::get('/', [NotificationController::class, 'index']);
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead']);
        Route::delete('/clear-all', [NotificationController::class, 'clearAll']);
        Route::delete('/{id}', [NotificationController::class, 'destroy']);
    });

});
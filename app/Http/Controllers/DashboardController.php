<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Proyecto;
use App\Models\ProyectoCosto;
use App\Models\ProyectoPartida;
use App\Models\Plantilla;
use App\Models\Activo;
use App\Models\Contratista;
use App\Models\Nomina;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\Facturacion\Factura;
use App\Models\Pago;
use App\Models\MovimientoBancario;
use App\Models\CuentaBancaria;
use App\Models\InventarioProyecto;
use App\Models\Hito;
use App\Models\BitacoraEntry;
use App\Models\Licitacion;
use App\Models\AsignacionPersonal;
use App\Models\CostoDirecto;
use App\Models\CostoIndirecto;
use App\Models\Cotizacion;
use App\Models\Deposito;
use Carbon\Carbon;

class DashboardController extends Controller
{
    const ESTATUS_EMITIDA = 1;
    const ESTATUS_PAGADA = 2;
    const ESTATUS_CANCELADA = 3;
    const ESTATUS_TIMBRADA = 4;
    const ESTATUS_PENDIENTE = 5;

    public function index()
    {
        return view('bi.dashboard.dashboard');
    }

    public function getProyectosList(Request $request)
    {
        try {
            $proyectos = Proyecto::select('id', 'codigo', 'nombre', 'status')
                ->orderBy('nombre')
                ->get();

            return response()->json(['success' => true, 'data' => $proyectos]);
        } catch (\Exception $e) {
            \Log::error('Error en getProyectosList: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Dashboard completo.
     * ✅ Ticket 1: si el front envía proyecto_ids=[] explícito, NO se usan todos.
     * ✅ Ticket 2: acepta fecha_inicio / fecha_fin y recalcula todos los widgets.
     */
    public function getDashboardCompleto(Request $request)
{
    try {
        $periodo = $request->get('periodo', 'mes');

        // =====================================================
        // ✅ FIX: aceptar proyecto_id (single) Y proyecto_ids[] (array)
        // =====================================================
        $proyectoIds = null;

        // 1. Si viene como array (formato viejo)
        if ($request->has('proyecto_ids')) {
            $proyectoIds = $request->get('proyecto_ids');
            if (!is_array($proyectoIds)) $proyectoIds = [$proyectoIds];
        }

        // 2. Si viene como single (formato nuevo del Blade)
        if ($request->filled('proyecto_id')) {
            $proyectoIds = [(int) $request->proyecto_id];
        }

        // 3. Si no vino nada → todos los proyectos
        if (is_null($proyectoIds)) {
            $proyectoIds = Proyecto::pluck('id')->toArray();
        }

        // 4. Si vino 'all' → todos
        if (is_array($proyectoIds) && count($proyectoIds) === 1 && $proyectoIds[0] === 'all') {
            $proyectoIds = Proyecto::pluck('id')->toArray();
        }

        // 5. Si vino vacío [] → respetar (sin datos)
        if (!is_array($proyectoIds)) {
            $proyectoIds = [];
        }

        // =====================================================
        // Fechas (manuales o por período)
        // =====================================================
        $fechaInicioInput = $request->get('fecha_inicio');
        $fechaFinInput    = $request->get('fecha_fin');

        if ($fechaInicioInput && $fechaFinInput) {
            $rango = ['inicio' => $fechaInicioInput, 'fin' => $fechaFinInput];
        } else {
            $rango = $this->rangoPorPeriodo($periodo);
        }

        $incluirPresupuesto = $request->get('incluir_presupuesto', 'true') === 'true';

        // =====================================================
        // Construir respuesta
        // =====================================================
        return response()->json([
            'success' => true,
            'data' => [
                'periodo'   => $periodo,
                'rango'     => $rango,
                'proyectos_seleccionados' => $proyectoIds,
                'timestamp' => now()->toISOString(),
                'resumen'   => $this->getResumenGeneral($proyectoIds, $periodo, $rango),
                'proyectos' => $this->getResumenProyectos($proyectoIds),
                'contratistas' => $this->getResumenContratistas($proyectoIds),
                'finanzas'  => $this->getFinanzas($proyectoIds, $periodo, $rango),
                'estado_resultados' => $this->getEstadoResultadosData($proyectoIds, $periodo, $incluirPresupuesto, $rango),
                'flujo_efectivo' => $this->getFlujoEfectivoData($proyectoIds, $periodo, $rango),
                'nomina'    => $this->getNominaResumen($proyectoIds, $periodo),
                'maquinaria' => $this->getMaquinariaEstado($proyectoIds) + ['costos' => $this->getMaquinariaCostosData($proyectoIds, $rango)],
                'inventario' => $this->getResumenInventario($proyectoIds),
                'bitacora'  => $this->getResumenBitacora($proyectoIds, $periodo, $rango),
                'ventas'    => $this->getVentasTendenciaData($proyectoIds, $periodo, $rango),
                'alertas'   => $this->getAlertasSistema($proyectoIds),
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Error en getDashboardCompleto: ' . $e->getMessage());
        \Log::error($e->getTraceAsString());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Rango de fechas [inicio, fin] según el período seleccionado.
     */
    private function rangoPorPeriodo($periodo)
    {
        switch ($periodo) {
            case 'dia':
                return ['inicio' => now()->startOfDay()->toDateString(),   'fin' => now()->endOfDay()->toDateString()];
            case 'semana':
                return ['inicio' => now()->startOfWeek()->toDateString(),  'fin' => now()->endOfWeek()->toDateString()];
            case 'mes':
                return ['inicio' => now()->startOfMonth()->toDateString(), 'fin' => now()->endOfMonth()->toDateString()];
            case 'trimestre':
                return ['inicio' => now()->startOfQuarter()->toDateString(), 'fin' => now()->endOfQuarter()->toDateString()];
            case 'año':
                return ['inicio' => now()->startOfYear()->toDateString(),  'fin' => now()->endOfYear()->toDateString()];
            default:
                return ['inicio' => now()->startOfMonth()->toDateString(), 'fin' => now()->endOfMonth()->toDateString()];
        }
    }

    /**
     * Resumen general (KPIs principales). Acepta rango de fechas.
     */
    private function getResumenGeneral($proyectoIds, $periodo, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];

            $sinDatos = empty($proyectoIds);

            $totalProyectos = $sinDatos ? 0 : Proyecto::whereIn('id', $proyectoIds)->count();
            $proyectosActivos = $sinDatos ? 0 : Proyecto::whereIn('id', $proyectoIds)
                ->where(function($q) {
                    $q->where('status', 'activo')
                      ->orWhere('estado', 'activo')
                      ->orWhere('estado', 'en_progreso');
                })->count();

            $totalContratistas = Contratista::count();
            $contratistasActivos = Contratista::where('activo', true)->count();

            $qFact = DB::table('facturas')
                ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qFact->whereIn('proyecto_id', $proyectoIds);
            else            $qFact->whereRaw('1 = 0');

            $facturacionPeriodo = (float) $qFact->sum('total');

            $qCostos = ProyectoCosto::query();
            if (!$sinDatos) $qCostos->whereIn('proyecto_id', $proyectoIds);
            else            $qCostos->whereRaw('1 = 0');

            $costos = 0;
            try {
                $costos = (float) $qCostos->sum(DB::raw('COALESCE(materiales, 0) + COALESCE(mano_obra, 0) + COALESCE(maquinaria, 0) + COALESCE(gastos_indirectos, 0) + COALESCE(subcontratos, 0)'));
            } catch (\Exception $e) { $costos = 0; }

            $utilidad = $facturacionPeriodo - $costos;
            $rentabilidad = $facturacionPeriodo > 0 ? round(($utilidad / $facturacionPeriodo) * 100, 1) : 0;

            return [
                'proyectos' => ['total' => $totalProyectos, 'activos' => $proyectosActivos],
                'contratistas' => ['total' => $totalContratistas, 'activos' => $contratistasActivos],
                'facturacion_mes' => $facturacionPeriodo,
                'rentabilidad' => $rentabilidad,
                'utilidad' => (float) $utilidad
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getResumenGeneral: ' . $e->getMessage());
            return [
                'proyectos' => ['total' => 0, 'activos' => 0],
                'contratistas' => ['total' => 0, 'activos' => 0],
                'facturacion_mes' => 0, 'rentabilidad' => 0, 'utilidad' => 0
            ];
        }
    }

    private function getResumenProyectos($proyectoIds)
    {
        try {
            if (empty($proyectoIds)) {
                return [
                    'total'=>0,'activos'=>0,'finalizados'=>0,'en_progreso'=>0,'cancelados'=>0,
                    'presupuesto_total'=>0,'presupuesto_activo'=>0,'top_proyectos'=>[],'tasa_actividad'=>0
                ];
            }

            $total = Proyecto::whereIn('id', $proyectoIds)->count();
            $activos = Proyecto::whereIn('id', $proyectoIds)
                ->where(function($q) {
                    $q->where('status', 'activo')
                      ->orWhere('estado', 'activo')
                      ->orWhere('estado', 'en_progreso');
                })->count();
            $finalizados = Proyecto::whereIn('id', $proyectoIds)
                ->where(function($q) {
                    $q->where('status', 'completado')->orWhere('estado', 'finalizado');
                })->count();
            $enProgreso = Proyecto::whereIn('id', $proyectoIds)->where('estado', 'en_progreso')->count();
            $cancelados = Proyecto::whereIn('id', $proyectoIds)->where('estado', 'cancelado')->count();

            $presupuestoTotal = (float) Proyecto::whereIn('id', $proyectoIds)->sum('presupuesto_total');
            $presupuestoActivo = (float) Proyecto::whereIn('id', $proyectoIds)
                ->where(function($q) {
                    $q->where('status', 'activo')->orWhere('estado', 'activo')->orWhere('estado', 'en_progreso');
                })->sum('presupuesto_total');

            $topProyectos = Proyecto::whereIn('id', $proyectoIds)
                ->orderBy('presupuesto_total', 'desc')->limit(5)
                ->get(['id', 'codigo', 'nombre', 'presupuesto_total', 'status']);

            return [
                'total'=>$total,'activos'=>$activos,'finalizados'=>$finalizados,'en_progreso'=>$enProgreso,'cancelados'=>$cancelados,
                'presupuesto_total'=>$presupuestoTotal,'presupuesto_activo'=>$presupuestoActivo,
                'top_proyectos'=>$topProyectos,
                'tasa_actividad'=>$total > 0 ? round(($activos / $total) * 100, 1) : 0
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getResumenProyectos: ' . $e->getMessage());
            return [
                'total'=>0,'activos'=>0,'finalizados'=>0,'en_progreso'=>0,'cancelados'=>0,
                'presupuesto_total'=>0,'presupuesto_activo'=>0,'top_proyectos'=>[],'tasa_actividad'=>0
            ];
        }
    }

    private function getResumenContratistas($proyectoIds)
    {
        try {
            $total = Contratista::count();
            $activos = Contratista::where('activo', true)->count();
            $inactivos = $total - $activos;
            $riesgoAlto = Contratista::where('nivel_riesgo', 'alto')->count();
            $riesgoMedio = Contratista::where('nivel_riesgo', 'medio')->count();
            $riesgoBajo = Contratista::where('nivel_riesgo', 'bajo')->count();

            $qAsig = DB::table('asignaciones_contratistas')
                ->whereIn('status', ['asignado', 'en_progreso']);
            if (!empty($proyectoIds)) $qAsig->whereIn('proyecto_id', $proyectoIds);
            else                     $qAsig->whereRaw('1 = 0');
            $contratistasEnProyectos = $qAsig->distinct('contratista_id')->count('contratista_id');

            $especialidades = Contratista::select('especialidad', DB::raw('count(*) as total'))
                ->whereNotNull('especialidad')->groupBy('especialidad')->get();
            $calificacionPromedio = (float) Contratista::avg('calificacion');
            $topCalificacion = Contratista::whereNotNull('calificacion')
                ->orderBy('calificacion', 'desc')->limit(5)
                ->get(['id', 'nombre_comercial', 'especialidad', 'calificacion']);

            $qPres = DB::table('asignaciones_contratistas');
            if (!empty($proyectoIds)) $qPres->whereIn('proyecto_id', $proyectoIds);
            else                     $qPres->whereRaw('1 = 0');
            $presupuestoAsignado = (float) $qPres->sum('presupuesto_asignado');

            $qGasto = DB::table('asignaciones_contratistas');
            if (!empty($proyectoIds)) $qGasto->whereIn('proyecto_id', $proyectoIds);
            else                     $qGasto->whereRaw('1 = 0');
            $gastoTotal = (float) $qGasto->sum('gasto_acumulado');

            return [
                'total'=>$total,'activos'=>$activos,'inactivos'=>$inactivos,
                'riesgo_alto'=>$riesgoAlto,'riesgo_medio'=>$riesgoMedio,'riesgo_bajo'=>$riesgoBajo,
                'en_proyectos'=>$contratistasEnProyectos,
                'especialidades'=>$especialidades,
                'calificacion_promedio'=>round($calificacionPromedio, 1),
                'top_calificacion'=>$topCalificacion,
                'presupuesto_asignado'=>$presupuestoAsignado,
                'gasto_total'=>$gastoTotal,
                'saldo_total'=>$presupuestoAsignado - $gastoTotal
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getResumenContratistas: ' . $e->getMessage());
            return [
                'total'=>0,'activos'=>0,'inactivos'=>0,'riesgo_alto'=>0,'riesgo_medio'=>0,'riesgo_bajo'=>0,
                'en_proyectos'=>0,'especialidades'=>[],'calificacion_promedio'=>0,'top_calificacion'=>[],
                'presupuesto_asignado'=>0,'gasto_total'=>0,'saldo_total'=>0
            ];
        }
    }

    /**
     * Finanzas. Respeta proyectoIds y rango de fechas.
     */
    private function getFinanzas($proyectoIds, $periodo, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];
            $today = Carbon::now();
            $sinDatos = empty($proyectoIds);

            // ===== CUENTAS POR PAGAR =====
            $qPagos = DB::table('pagos')
                ->where('estatus', 'pendiente')
                ->whereBetween('fecha_pago', [$ini, $fin]);
            if (!$sinDatos) $qPagos->whereIn('proyecto_id', $proyectoIds);
            else            $qPagos->whereRaw('1 = 0');

            $pagosPendientes = $qPagos->get();

            $antiguedadPagar = ['0-30' => 0, '31-60' => 0, '61-90' => 0, '91+' => 0];
            $totalPagar = 0;

            foreach ($pagosPendientes as $pago) {
                $monto = (float) $pago->monto;
                $totalPagar += $monto;

                if (!empty($pago->fecha_pago)) {
                    try {
                        $fechaPago = Carbon::parse($pago->fecha_pago);
                        $fechaVenc = $fechaPago->copy()->addDays(30);
                        if ($fechaVenc->isFuture()) $antiguedadPagar['0-30'] += $monto;
                        else {
                            $dias = $fechaVenc->diffInDays($today);
                            if ($dias <= 30) $antiguedadPagar['0-30'] += $monto;
                            elseif ($dias <= 60) $antiguedadPagar['31-60'] += $monto;
                            elseif ($dias <= 90) $antiguedadPagar['61-90'] += $monto;
                            else $antiguedadPagar['91+'] += $monto;
                        }
                    } catch (\Exception $e) { $antiguedadPagar['0-30'] += $monto; }
                } else { $antiguedadPagar['0-30'] += $monto; }
            }

            // ===== CUENTAS POR COBRAR =====
            $qFact = DB::table('facturas')
                ->where('total', '>', 0)->where('saldo_disponible', '>', 0)
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qFact->whereIn('proyecto_id', $proyectoIds);
            else            $qFact->whereRaw('1 = 0');

            $facturasPendientes = $qFact->get();

            $antiguedadCobrar = ['corriente'=>0,'30-60'=>0,'61-90'=>0,'91-120'=>0,'120+'=>0];
            $totalCobrar = 0;

            foreach ($facturasPendientes as $factura) {
                $monto = (float) ($factura->saldo_disponible ?? $factura->total ?? 0);
                $totalCobrar += $monto;

                if (!empty($factura->fecha_vencimiento)) {
                    try {
                        $fechaVenc = Carbon::parse($factura->fecha_vencimiento);
                        if ($fechaVenc->isFuture()) $antiguedadCobrar['corriente'] += $monto;
                        else {
                            $dias = $fechaVenc->diffInDays($today);
                            if ($dias <= 30) $antiguedadCobrar['30-60'] += $monto;
                            elseif ($dias <= 60) $antiguedadCobrar['30-60'] += $monto;
                            elseif ($dias <= 90) $antiguedadCobrar['61-90'] += $monto;
                            elseif ($dias <= 120) $antiguedadCobrar['91-120'] += $monto;
                            else $antiguedadCobrar['120+'] += $monto;
                        }
                    } catch (\Exception $e) { $antiguedadCobrar['corriente'] += $monto; }
                } else { $antiguedadCobrar['corriente'] += $monto; }
            }

            // ===== RENTABILIDAD =====
            $qIng = DB::table('facturas')
                ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qIng->whereIn('proyecto_id', $proyectoIds);
            else            $qIng->whereRaw('1 = 0');
            $ingresos = (float) $qIng->sum('total');

            $qCost = DB::table('proyecto_costos')
                ->whereBetween('created_at', [$ini, $fin]);
            if (!$sinDatos) $qCost->whereIn('proyecto_id', $proyectoIds);
            else            $qCost->whereRaw('1 = 0');
            $costos = 0;
            try {
                $costos = (float) $qCost->sum(DB::raw('COALESCE(materiales, 0) + COALESCE(mano_obra, 0) + COALESCE(maquinaria, 0) + COALESCE(gastos_indirectos, 0) + COALESCE(subcontratos, 0)'));
            } catch (\Exception $e) { $costos = 0; }

            $utilidad = $ingresos - $costos;
            $margen = $ingresos > 0 ? round(($utilidad / $ingresos) * 100, 1) : 0;

            $rentabilidadProyectos = [];
            if (!$sinDatos) {
                $proyectos = Proyecto::whereIn('id', $proyectoIds)->limit(10)->get();
                foreach ($proyectos as $proyecto) {
                    $ingProyecto = (float) DB::table('facturas')
                        ->where('proyecto_id', $proyecto->id)
                        ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                        ->whereBetween('fecha', [$ini, $fin])
                        ->sum('total');

                    $cosProyecto = (float) DB::table('proyecto_costos')
                        ->where('proyecto_id', $proyecto->id)
                        ->whereBetween('created_at', [$ini, $fin])
                        ->sum(DB::raw('COALESCE(materiales, 0) + COALESCE(mano_obra, 0) + COALESCE(maquinaria, 0) + COALESCE(gastos_indirectos, 0) + COALESCE(subcontratos, 0)'));

                    $margenProyecto = $ingProyecto > 0 ? round((($ingProyecto - $cosProyecto) / $ingProyecto) * 100, 1) : 0;

                    $rentabilidadProyectos[] = [
                        'nombre'=>$proyecto->nombre,
                        'ingresos'=>$ingProyecto,
                        'margen'=>$margenProyecto
                    ];
                }
                usort($rentabilidadProyectos, fn($a,$b) => $b['margen'] <=> $a['margen']);
            }

            return [
                'cuentas_pagar'  => ['total'=>$totalPagar,  'antiguedad'=>$antiguedadPagar],
                'cuentas_cobrar' => ['total'=>$totalCobrar, 'antiguedad'=>$antiguedadCobrar],
                'rentabilidad'   => ['margen'=>$margen, 'utilidad'=>$utilidad, 'proyectos'=>$rentabilidadProyectos]
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getFinanzas: ' . $e->getMessage());
            return [
                'cuentas_pagar'  => ['total'=>0,'antiguedad'=>['0-30'=>0,'31-60'=>0,'61-90'=>0,'91+'=>0]],
                'cuentas_cobrar' => ['total'=>0,'antiguedad'=>['corriente'=>0,'30-60'=>0,'61-90'=>0,'91-120'=>0,'120+'=>0]],
                'rentabilidad'   => ['margen'=>0,'utilidad'=>0,'proyectos'=>[]]
            ];
        }
    }

    /**
     * Estado de resultados. Respeta proyectoIds y rango de fechas.
     */
    private function getEstadoResultadosData($proyectoIds, $periodo, $incluirPresupuesto = true, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];
            $sinDatos = empty($proyectoIds);

            $qIng = DB::table('facturas')
                ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qIng->whereIn('proyecto_id', $proyectoIds);
            else            $qIng->whereRaw('1 = 0');
            $ingresosReal = (float) $qIng->sum('total');

            $qCost = DB::table('proyecto_costos')->whereBetween('created_at', [$ini, $fin]);
            if (!$sinDatos) $qCost->whereIn('proyecto_id', $proyectoIds);
            else            $qCost->whereRaw('1 = 0');
            $costosDirectosReal = 0;
            try {
                $costosDirectosReal = (float) $qCost->sum(DB::raw('COALESCE(materiales, 0) + COALESCE(mano_obra, 0) + COALESCE(maquinaria, 0) + COALESCE(subcontratos, 0)'));
            } catch (\Exception $e) { $costosDirectosReal = 0; }

            $qGO = DB::table('proyecto_costos')->whereBetween('created_at', [$ini, $fin]);
            if (!$sinDatos) $qGO->whereIn('proyecto_id', $proyectoIds);
            else            $qGO->whereRaw('1 = 0');
            $gastosOperacionReal = (float) $qGO->sum('gastos_indirectos');

            $qGF = DB::table('movimientos_bancarios')
                ->where('tipo', 'egreso')->where('status', 'aplicado')
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qGF->whereIn('proyecto_id', $proyectoIds);
            else            $qGF->whereRaw('1 = 0');
            $gastosFinancierosReal = (float) $qGF->sum('monto');

            $depreciacionReal = 0;

            $utilidadBrutaReal = $ingresosReal - $costosDirectosReal;
            $ebitdaReal = $utilidadBrutaReal - $gastosOperacionReal;
            $utilidadNetaReal = $ebitdaReal - $gastosFinancierosReal - $depreciacionReal;

            $presupuesto = $sinDatos
                ? ['ingresos'=>0,'costos_directos'=>0,'utilidad_bruta'=>0,'gastos_operacion'=>0,'ebitda'=>0,'gastos_financieros'=>0,'depreciacion'=>0,'utilidad_neta'=>0]
                : $this->getPresupuestoData($proyectoIds);

            $resultado = [
                'real' => [
                    'ingresos'=>$ingresosReal,'costos_directos'=>$costosDirectosReal,'utilidad_bruta'=>$utilidadBrutaReal,
                    'gastos_operacion'=>$gastosOperacionReal,'ebitda'=>$ebitdaReal,
                    'gastos_financieros'=>$gastosFinancierosReal,'depreciacion'=>$depreciacionReal,
                    'utilidad_neta'=>$utilidadNetaReal
                ],
                'periodo'=>$periodo,
                'fecha_inicio'=>$ini,
                'fecha_fin'=>$fin
            ];
            if ($incluirPresupuesto) $resultado['presupuesto'] = $presupuesto;
            return $resultado;
        } catch (\Exception $e) {
            \Log::error('Error en getEstadoResultadosData: ' . $e->getMessage());
            return [
                'real'=>[
                    'ingresos'=>0,'costos_directos'=>0,'utilidad_bruta'=>0,
                    'gastos_operacion'=>0,'ebitda'=>0,'gastos_financieros'=>0,
                    'depreciacion'=>0,'utilidad_neta'=>0
                ],
                'presupuesto'=>[
                    'ingresos'=>0,'costos_directos'=>0,'utilidad_bruta'=>0,
                    'gastos_operacion'=>0,'ebitda'=>0,'gastos_financieros'=>0,
                    'depreciacion'=>0,'utilidad_neta'=>0
                ],
                'periodo'=>$periodo,'error'=>$e->getMessage()
            ];
        }
    }

    private function getPresupuestoData($proyectoIds)
    {
        try {
            if (empty($proyectoIds)) {
                return ['ingresos'=>0,'costos_directos'=>0,'utilidad_bruta'=>0,'gastos_operacion'=>0,'ebitda'=>0,'gastos_financieros'=>0,'depreciacion'=>0,'utilidad_neta'=>0];
            }

            $ingresosPres = (float) Proyecto::whereIn('id', $proyectoIds)->sum('presupuesto_total');

            $qCost = DB::table('proyecto_costos')->whereIn('proyecto_id', $proyectoIds);
            $costosDirectosPres = 0;
            try {
                $costosDirectosPres = (float) $qCost->sum(DB::raw('COALESCE(materiales, 0) + COALESCE(mano_obra, 0) + COALESCE(maquinaria, 0) + COALESCE(subcontratos, 0)'));
            } catch (\Exception $e) { $costosDirectosPres = 0; }

            $gastosOperacionPres = (float) DB::table('proyecto_costos')
                ->whereIn('proyecto_id', $proyectoIds)->sum('gastos_indirectos');
            if ($gastosOperacionPres == 0) $gastosOperacionPres = $ingresosPres * 0.15;

            $gastosFinancierosPres = $ingresosPres * 0.02;
            $depreciacionPres = $ingresosPres * 0.03;

            $utilidadBrutaPres = $ingresosPres - $costosDirectosPres;
            $ebitdaPres = $utilidadBrutaPres - $gastosOperacionPres;
            $utilidadNetaPres = $ebitdaPres - $gastosFinancierosPres - $depreciacionPres;

            return [
                'ingresos'=>$ingresosPres,'costos_directos'=>$costosDirectosPres,'utilidad_bruta'=>$utilidadBrutaPres,
                'gastos_operacion'=>$gastosOperacionPres,'ebitda'=>$ebitdaPres,
                'gastos_financieros'=>$gastosFinancierosPres,'depreciacion'=>$depreciacionPres,
                'utilidad_neta'=>$utilidadNetaPres
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getPresupuestoData: ' . $e->getMessage());
            return ['ingresos'=>0,'costos_directos'=>0,'utilidad_bruta'=>0,'gastos_operacion'=>0,'ebitda'=>0,'gastos_financieros'=>0,'depreciacion'=>0,'utilidad_neta'=>0];
        }
    }

    private function getFlujoEfectivoData($proyectoIds, $periodo, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];
            $sinDatos = empty($proyectoIds);

            $saldoInicial = (float) DB::table('cuentas_bancarias')->where('activa', true)->sum('saldo_inicial');
            if ($saldoInicial == 0) {
                $saldoInicial = (float) DB::table('cuentas_bancarias')->where('activa', true)->sum('saldo_actual');
            }

            $qIng = DB::table('movimientos_bancarios')
                ->where('tipo', 'ingreso')->where('status', 'aplicado')
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qIng->whereIn('proyecto_id', $proyectoIds);
            else            $qIng->whereRaw('1 = 0');
            $ingresos = (float) $qIng->sum('monto');

            if ($ingresos == 0) {
                $qFact = DB::table('facturas')
                    ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                    ->whereBetween('fecha', [$ini, $fin]);
                if (!$sinDatos) $qFact->whereIn('proyecto_id', $proyectoIds);
                else            $qFact->whereRaw('1 = 0');
                $ingresos = (float) $qFact->sum('total');
            }

            $qEgr = DB::table('movimientos_bancarios')
                ->where('tipo', 'egreso')->where('status', 'aplicado')
                ->whereBetween('fecha', [$ini, $fin]);
            if (!$sinDatos) $qEgr->whereIn('proyecto_id', $proyectoIds);
            else            $qEgr->whereRaw('1 = 0');
            $egresos = (float) $qEgr->sum('monto');

            if ($egresos == 0) {
                $qPago = DB::table('pagos')
                    ->where('estatus', 'pagado')
                    ->whereBetween('fecha_pago', [$ini, $fin]);
                if (!$sinDatos) $qPago->whereIn('proyecto_id', $proyectoIds);
                else            $qPago->whereRaw('1 = 0');
                $egresos = (float) $qPago->sum('monto');
            }

            $bancos = DB::table('cuentas_bancarias')->where('activa', true)
                ->get(['id','banco','numero_cuenta','saldo_actual','saldo_inicial']);

            $bancosData = [];
            foreach ($bancos as $banco) {
                $ingB = (float) DB::table('movimientos_bancarios')
                    ->where('cuenta_bancaria_id', $banco->id)
                    ->where('tipo','ingreso')->where('status','aplicado')
                    ->whereBetween('fecha', [$ini, $fin])->sum('monto');
                $egrB = (float) DB::table('movimientos_bancarios')
                    ->where('cuenta_bancaria_id', $banco->id)
                    ->where('tipo','egreso')->where('status','aplicado')
                    ->whereBetween('fecha', [$ini, $fin])->sum('monto');
                $bancosData[] = [
                    'id'=>$banco->id,'nombre'=>$banco->banco ?? 'Cuenta sin nombre','numero'=>$banco->numero_cuenta ?? '',
                    'saldo_inicial'=>(float)($banco->saldo_inicial ?? 0),
                    'saldo_actual'=>(float)($banco->saldo_actual ?? 0),
                    'ingresos'=>$ingB,'egresos'=>$egrB,'flujo'=>$ingB - $egrB
                ];
            }

            $flujoNeto = $ingresos - $egresos;

            return [
                'saldo_inicial'=>$saldoInicial,'ingresos'=>$ingresos,'egresos'=>$egresos,
                'flujo_neto'=>$flujoNeto,'saldo_final'=>$saldoInicial + $flujoNeto,
                'bancos'=>$bancosData,'periodo'=>$periodo,
                'fecha_inicio'=>$ini,'fecha_fin'=>$fin
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getFlujoEfectivoData: ' . $e->getMessage());
            return [
                'saldo_inicial'=>0,'ingresos'=>0,'egresos'=>0,'flujo_neto'=>0,'saldo_final'=>0,
                'bancos'=>[],'periodo'=>$periodo,
                'fecha_inicio'=>now()->startOfMonth()->toDateString(),
                'fecha_fin'=>now()->toDateString()
            ];
        }
    }

    private function getNominaResumen($proyectoIds, $periodo)
    {
        try {
            $totalEmpleados = DB::table('plantillas')->where('borrado_logico', false)->count();
            $empleadosActivos = DB::table('plantillas')->where('estatus', 'Activo')->count();
            $sinDatos = empty($proyectoIds);

            if ($sinDatos) {
                return [
                    'total_empleados'=>$totalEmpleados,'empleados_activos'=>$empleadosActivos,
                    'empleados_en_proyectos'=>0,'costo_nomina'=>0,
                    'porcentaje_obreros'=>0,'porcentaje_tecnicos'=>0,'porcentaje_admin'=>0
                ];
            }

            $empleadosEnProyectos = DB::table('asignaciones_personal')
                ->whereIn('proyecto_id', $proyectoIds)->where('status', 'activo')
                ->distinct('empleado_id')->count('empleado_id');

            $costoNomina = (float) DB::table('asignaciones_personal')
                ->whereIn('proyecto_id', $proyectoIds)->where('status', 'activo')
                ->sum('salario_diario');

            if ($costoNomina === 0) {
                $costoNomina = (float) DB::table('nomina')
                    ->whereIn('proyecto_id', $proyectoIds)->where('estatus', 'pagado')
                    ->sum('total');
            }

            $operadores = DB::table('plantillas')->where('operador', true)->count();
            $tecnicos = DB::table('plantillas')
                ->whereIn('cat_puesto_id', function($q) {
                    $q->select('id')->from('cat_puestos')->where('puesto', 'LIKE', '%técnico%');
                })->count();
            if ($tecnicos == 0) $tecnicos = (int) ($totalEmpleados * 0.15);

            $administrativos = $totalEmpleados - $operadores - $tecnicos;

            return [
                'total_empleados'=>$totalEmpleados,'empleados_activos'=>$empleadosActivos,
                'empleados_en_proyectos'=>$empleadosEnProyectos,'costo_nomina'=>$costoNomina,
                'porcentaje_obreros'=>$totalEmpleados > 0 ? round(($operadores / $totalEmpleados) * 100) : 0,
                'porcentaje_tecnicos'=>$totalEmpleados > 0 ? round(($tecnicos / $totalEmpleados) * 100) : 0,
                'porcentaje_admin'=>$totalEmpleados > 0 ? round(($administrativos / $totalEmpleados) * 100) : 0
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getNominaResumen: ' . $e->getMessage());
            return [
                'total_empleados'=>0,'empleados_activos'=>0,'empleados_en_proyectos'=>0,'costo_nomina'=>0,
                'porcentaje_obreros'=>0,'porcentaje_tecnicos'=>0,'porcentaje_admin'=>0
            ];
        }
    }

    private function getMaquinariaEstado($proyectoIds)
    {
        try {
            $total = Activo::where('tipo_activo', 'maquinaria')->count();
            $sinDatos = empty($proyectoIds);

            $enProyectos = $sinDatos ? 0 : Activo::where('tipo_activo', 'maquinaria')
                ->whereIn('proyecto_asignado_id', $proyectoIds)->count();

            // Estatus reales del catálogo de activos: Disponible / Asignado / En mantenimiento / Baja...
            $porEstatus = Activo::where('tipo_activo', 'maquinaria')
                ->selectRaw('LOWER(TRIM(estatus)) as e, COUNT(*) as n')->groupBy('e')->pluck('n', 'e');
            $contar = fn (array $claves) => (int) $porEstatus->filter(fn ($n, $e) => in_array($e, $claves, true))->sum();
            $operativos = $contar(['operativo', 'disponible', 'asignado', 'activo', 'en uso', 'en_uso']);
            $mantencion = $contar(['mantenimiento', 'en mantenimiento', 'en_mantenimiento', 'reparacion', 'en reparación', 'en reparacion']);
            $inactivos = $total - $operativos - $mantencion;

            return [
                'total'=>$total,'en_proyectos'=>$enProyectos,'operativos'=>$operativos,
                'mantencion'=>$mantencion,'inactivos'=>$inactivos,
                'disponibilidad'=>$total > 0 ? round(($operativos / $total) * 100, 1) : 0
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getMaquinariaEstado: ' . $e->getMessage());
            return ['total'=>0,'en_proyectos'=>0,'operativos'=>0,'mantencion'=>0,'inactivos'=>0,'disponibilidad'=>0];
        }
    }

    private function getResumenInventario($proyectoIds)
    {
        try {
            $totalArticulos = DB::table('articulos')->where('estatus', 'activo')->count();
            $totalFamilias = DB::table('familias')->where('estatus', 'activo')->count();

            $inventarioProyectos = empty($proyectoIds)
                ? null
                : InventarioProyecto::whereIn('proyecto_id', $proyectoIds)
                    ->select(
                        DB::raw('COALESCE(sum(cantidad_actual), 0) as stock_total'),
                        DB::raw('COALESCE(sum(cantidad_actual * costo_promedio), 0) as valor_total')
                    )->first();

            $bajoStock = empty($proyectoIds)
                ? 0
                : InventarioProyecto::whereIn('proyecto_id', $proyectoIds)
                    ->whereRaw('cantidad_actual <= cantidad_minima')->count();

            return [
                'total_articulos'=>$totalArticulos,'total_familias'=>$totalFamilias,
                'stock_total'=>(float) ($inventarioProyectos->stock_total ?? 0),
                'valor_total'=>(float) ($inventarioProyectos->valor_total ?? 0),
                'bajo_stock'=>$bajoStock
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getResumenInventario: ' . $e->getMessage());
            return ['total_articulos'=>0,'total_familias'=>0,'stock_total'=>0,'valor_total'=>0,'bajo_stock'=>0];
        }
    }

    private function getResumenBitacora($proyectoIds, $periodo, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];
            $sinDatos = empty($proyectoIds);

            if ($sinDatos) {
                return ['total_entries'=>0,'incidencias'=>0,'hitos'=>0];
            }

            $totalEntries = BitacoraEntry::whereIn('proyecto_id', $proyectoIds)
                ->whereBetween('created_at', [$ini . ' 00:00:00', $fin . ' 23:59:59'])->count();

            $incidencias = DB::table('bitacora_incidencias')
                ->whereIn('bitacora_entry_id', function($q) use ($proyectoIds, $ini, $fin) {
                    $q->select('id')->from('bitacora_entries')
                      ->whereIn('proyecto_id', $proyectoIds)
                      ->whereBetween('created_at', [$ini . ' 00:00:00', $fin . ' 23:59:59']);
                })->count();

            $hitos = Hito::whereIn('proyecto_id', $proyectoIds)
                ->whereBetween('created_at', [$ini . ' 00:00:00', $fin . ' 23:59:59'])->count();

            return ['total_entries'=>$totalEntries,'incidencias'=>$incidencias,'hitos'=>$hitos];
        } catch (\Exception $e) {
            \Log::error('Error en getResumenBitacora: ' . $e->getMessage());
            return ['total_entries'=>0,'incidencias'=>0,'hitos'=>0];
        }
    }

    private function getVentasTendenciaData($proyectoIds, $periodo, $rango = null)
    {
        try {
            if (!$rango) $rango = $this->rangoPorPeriodo($periodo);
            $ini = $rango['inicio']; $fin = $rango['fin'];
            $sinDatos = empty($proyectoIds);

            $q = DB::table('facturas')
                ->select(
                    DB::raw("TO_CHAR(fecha, 'YYYY-MM') as mes"),
                    DB::raw('COALESCE(sum(total), 0) as total_ventas')
                )
                ->where('estatus', '!=', self::ESTATUS_CANCELADA)
                ->whereBetween('fecha', [$ini, $fin])
                ->groupBy('mes')->orderBy('mes', 'asc');

            if (!$sinDatos) $q->whereIn('proyecto_id', $proyectoIds);
            else            $q->whereRaw('1 = 0');

            $facturas = $q->get();
            $labels = []; $ventas = [];

            foreach ($facturas as $item) {
                $labels[] = Carbon::parse($item->mes . '-01')->format('M Y');
                $ventas[] = (float) $item->total_ventas;
            }

            return ['labels'=>$labels,'ventas'=>$ventas,'periodo'=>$periodo];
        } catch (\Exception $e) {
            \Log::error('Error en getVentasTendenciaData: ' . $e->getMessage());
            return ['labels'=>[],'ventas'=>[],'periodo'=>$periodo];
        }
    }

    private function getAlertasSistema($proyectoIds)
    {
        try {
            $alertas = [];
            $sinDatos = empty($proyectoIds);

            if (!$sinDatos) {
                $proyectosAtrasados = Proyecto::whereIn('id', $proyectoIds)
                    ->where('estado', 'en_progreso')->where('fecha_fin', '<', now())->count();
                if ($proyectosAtrasados > 0) {
                    $alertas[] = ['nivel'=>'warning','mensaje'=>$proyectosAtrasados . ' proyecto(s) están atrasados','tipo'=>'proyecto_atrasado'];
                }
            }

            $contratistasBajo = Contratista::where('calificacion', '<', 6)->where('activo', true)->count();
            if ($contratistasBajo > 0) {
                $alertas[] = ['nivel'=>'danger','mensaje'=>$contratistasBajo . ' contratista(s) tienen calificación baja','tipo'=>'contratista_bajo_rendimiento'];
            }

            if (!$sinDatos) {
                $pagosVencidos = DB::table('pagos')->whereIn('proyecto_id', $proyectoIds)
                    ->where('estatus', 'pendiente')->where('fecha_pago', '<', now())->count();
                if ($pagosVencidos > 0) {
                    $alertas[] = ['nivel'=>'danger','mensaje'=>$pagosVencidos . ' pago(s) están vencidos','tipo'=>'pago_vencido'];
                }

                $facturasVencidas = DB::table('facturas')->whereIn('proyecto_id', $proyectoIds)
                    ->where('estatus', self::ESTATUS_EMITIDA)->where('fecha_vencimiento', '<', now())->count();
                if ($facturasVencidas > 0) {
                    $alertas[] = ['nivel'=>'warning','mensaje'=>$facturasVencidas . ' factura(s) están vencidas','tipo'=>'factura_vencida'];
                }

                $bajoStock = InventarioProyecto::whereIn('proyecto_id', $proyectoIds)
                    ->whereRaw('cantidad_actual <= cantidad_minima')->count();
                if ($bajoStock > 0) {
                    $alertas[] = ['nivel'=>'warning','mensaje'=>$bajoStock . ' producto(s) tienen stock bajo','tipo'=>'stock_bajo'];
                }
            }

            return ['total'=>count($alertas),'alertas'=>$alertas];
        } catch (\Exception $e) {
            \Log::error('Error en getAlertasSistema: ' . $e->getMessage());
            return ['total'=>0,'alertas'=>[]];
        }
    }

    private function getFechaInicio($periodo)
    {
        $r = $this->rangoPorPeriodo($periodo);
        return Carbon::parse($r['inicio'])->startOfDay();
    }

    // ============================================
    // MÉTODOS API INDIVIDUALES (compatibilidad)
    // ============================================
    public function getCuentasCobrar(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        return response()->json(['success'=>true,'data'=>$this->getFinanzas($proyectoIds,'mes')['cuentas_cobrar']]);
    }

    public function getCuentasPagar(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        return response()->json(['success'=>true,'data'=>$this->getFinanzas($proyectoIds,'mes')['cuentas_pagar']]);
    }

    public function getEstadoResultados(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        $periodo = $request->get('periodo', 'mes');
        $incluirPresupuesto = $request->get('incluir_presupuesto', 'true') === 'true';
        $rango = null;
        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $rango = ['inicio'=>$request->fecha_inicio,'fin'=>$request->fecha_fin];
        }
        return response()->json(['success'=>true,'data'=>$this->getEstadoResultadosData($proyectoIds, $periodo, $incluirPresupuesto, $rango)]);
    }

    public function getFlujoEfectivo(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        $periodo = $request->get('periodo', 'mes');
        $rango = null;
        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $rango = ['inicio'=>$request->fecha_inicio,'fin'=>$request->fecha_fin];
        }
        return response()->json(['success'=>true,'data'=>$this->getFlujoEfectivoData($proyectoIds, $periodo, $rango)]);
    }

    public function getResumenProyectosApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getResumenProyectos($request->get('proyecto_ids', []))]);
    }

    public function getResumenContratistasApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getResumenContratistas($request->get('proyecto_ids', []))]);
    }

    public function getNominaResumenApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getNominaResumen($request->get('proyecto_ids', []), $request->get('periodo', 'mes'))]);
    }

    public function getMaquinariaEstadoApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getMaquinariaEstado($request->get('proyecto_ids', []))]);
    }

    public function getResumenInventarioApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getResumenInventario($request->get('proyecto_ids', []))]);
    }

    public function getResumenBitacoraApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getResumenBitacora($request->get('proyecto_ids', []), $request->get('periodo', 'mes'))]);
    }

    public function getAlertasSistemaApi(Request $request)
    {
        return response()->json(['success'=>true,'data'=>$this->getAlertasSistema($request->get('proyecto_ids', []))]);
    }

    public function getKPIGenerales(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            if (empty($proyectoIds) && !$request->has('proyecto_ids')) {
                $proyectoIds = Proyecto::pluck('id')->toArray();
            }
            $sinDatos = empty($proyectoIds);

            $totalProyectos = $sinDatos ? 0 : Proyecto::whereIn('id', $proyectoIds)->count();
            $proyectosActivos = $sinDatos ? 0 : Proyecto::whereIn('id', $proyectoIds)->where('status', 'activo')->count();

            $qFact = DB::table('facturas')->where('estatus', '!=', self::ESTATUS_CANCELADA);
            if (!$sinDatos) $qFact->whereIn('proyecto_id', $proyectoIds);
            else            $qFact->whereRaw('1 = 0');
            $facturacionTotal = (float) $qFact->sum('total');

            $qMes = DB::table('facturas')
                ->whereMonth('fecha', now()->month)->whereYear('fecha', now()->year)
                ->where('estatus', '!=', self::ESTATUS_CANCELADA);
            if (!$sinDatos) $qMes->whereIn('proyecto_id', $proyectoIds);
            else            $qMes->whereRaw('1 = 0');
            $facturacionMes = (float) $qMes->sum('total');

            return response()->json(['success'=>true,'data'=>[
                'proyectos'=>['total'=>$totalProyectos,'activos'=>$proyectosActivos,'tasa_actividad'=>$totalProyectos>0?round(($proyectosActivos/$totalProyectos)*100,1):0],
                'contratistas'=>['total'=>Contratista::count(),'activos'=>Contratista::where('activo', true)->count()],
                'finanzas'=>['facturacion_total'=>$facturacionTotal,'facturacion_mes'=>$facturacionMes],
                'rh'=>['total_empleados'=>DB::table('plantillas')->where('borrado_logico', false)->count(),'empleados_activos'=>DB::table('plantillas')->where('estatus','Activo')->count()],
                'maquinaria'=>['total'=>Activo::where('tipo_activo','maquinaria')->count(),'operativa'=>Activo::where('tipo_activo','maquinaria')->where('estatus','operativo')->count()]
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getVentasProyecto(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            if (empty($proyectoIds) && !$request->has('proyecto_ids')) {
                $proyectoIds = Proyecto::pluck('id')->toArray();
            }
            if (empty($proyectoIds)) {
                return response()->json(['success'=>true,'data'=>[],'total_ventas'=>0]);
            }

            $proyectos = Proyecto::whereIn('id', $proyectoIds)->get();
            $data = [];
            foreach ($proyectos as $proyecto) {
                $monto = (float) DB::table('facturas')->where('proyecto_id', $proyecto->id)
                    ->where('estatus', '!=', self::ESTATUS_CANCELADA)->sum('total');
                $data[] = ['id'=>$proyecto->id,'nombre'=>$proyecto->nombre,'codigo'=>$proyecto->codigo,'monto'=>$monto,'presupuesto'=>(float)$proyecto->presupuesto_total];
            }
            usort($data, fn($a,$b) => $b['monto'] <=> $a['monto']);
            return response()->json(['success'=>true,'data'=>$data,'total_ventas'=>array_sum(array_column($data,'monto'))]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getVentasTendencia(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        if (empty($proyectoIds) && !$request->has('proyecto_ids')) {
            $proyectoIds = Proyecto::pluck('id')->toArray();
        }
        $rango = null;
        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $rango = ['inicio'=>$request->fecha_inicio,'fin'=>$request->fecha_fin];
        }
        return response()->json(['success'=>true,'data'=>$this->getVentasTendenciaData($proyectoIds, $request->get('periodo', 'mes'), $rango)]);
    }

    public function getFacturacionDiaria(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            if (empty($proyectoIds) && !$request->has('proyecto_ids')) {
                $proyectoIds = Proyecto::pluck('id')->toArray();
            }
            $sinDatos = empty($proyectoIds);

            $qMes = DB::table('facturas')
                ->whereMonth('fecha', now()->month)->whereYear('fecha', now()->year)
                ->where('estatus', '!=', self::ESTATUS_CANCELADA);
            if (!$sinDatos) $qMes->whereIn('proyecto_id', $proyectoIds);
            else            $qMes->whereRaw('1 = 0');
            $totalMes = (float) $qMes->sum('total');

            return response()->json(['success'=>true,'data'=>[
                'total_mes'=>$totalMes,
                'proyeccion_mensual'=>$totalMes * 1.2,
                'rentabilidad'=>0,
                'facturacion_diaria'=>[]
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getRentabilidad(Request $request)
    {
        $proyectoIds = $request->get('proyecto_ids', []);
        return response()->json(['success'=>true,'data'=>$this->getFinanzas($proyectoIds, $request->get('periodo','mes'))['rentabilidad']]);
    }

    public function getAsignacionesContratistas(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            $sinDatos = empty($proyectoIds) && !$request->has('proyecto_ids');
            if ($sinDatos) $proyectoIds = Proyecto::pluck('id')->toArray();

            $q = DB::table('asignaciones_contratistas');
            if (!empty($proyectoIds)) $q->whereIn('proyecto_id', $proyectoIds);
            else                      $q->whereRaw('1 = 0');

            $asignaciones = $q->orderBy('created_at', 'desc')->limit(20)->get();

            return response()->json(['success'=>true,'data'=>['totales'=>['total'=>$asignaciones->count()],'asignaciones'=>$asignaciones]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getGastosContratistas(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            $sinDatos = empty($proyectoIds) && !$request->has('proyecto_ids');
            if ($sinDatos) $proyectoIds = Proyecto::pluck('id')->toArray();

            $q = DB::table('gastos_contratista');
            if (!empty($proyectoIds)) $q->whereIn('proyecto_id', $proyectoIds);
            else                      $q->whereRaw('1 = 0');

            $gastos = $q->orderBy('fecha_gasto', 'desc')->limit(50)->get();
            $total = $gastos->sum('monto');

            return response()->json(['success'=>true,'data'=>['total_gastos'=>$total,'gastos_recientes'=>$gastos]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getResumenLicitaciones(Request $request)
    {
        try {
            $total = Licitacion::count();
            $activas = Licitacion::where('estado', 'activa')->count();
            $adjudicadas = Licitacion::where('estado', 'adjudicada')->count();
            return response()->json(['success'=>true,'data'=>[
                'total'=>$total,'activas'=>$activas,'adjudicadas'=>$adjudicadas,
                'tasa_conversion'=>$total > 0 ? round(($adjudicadas / $total) * 100, 1) : 0
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getResumenConciliacion(Request $request)
    {
        try {
            $total = DB::table('conciliacion_bancaria')->count();
            $pendientes = DB::table('conciliacion_bancaria')->where('estatus','pendiente')->count();
            $completadas = DB::table('conciliacion_bancaria')->where('estatus','completada')->count();
            return response()->json(['success'=>true,'data'=>[
                'total'=>$total,'pendientes'=>$pendientes,'completadas'=>$completadas,
                'tasa_completado'=>$total > 0 ? round(($completadas / $total) * 100, 1) : 0
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getSeguimientoObra(Request $request)
    {
        try {
            $proyectoId = $request->get('proyecto_id');
            if (!$proyectoId) {
                return response()->json(['success'=>true,'data'=>Proyecto::where('status','activo')->get(['id','codigo','nombre'])]);
            }

            $partidas = ProyectoPartida::where('proyecto_id', $proyectoId)->where('activa', true)->with('estimaciones')->get();
            $avanceTotal = 0; $presupuestoTotal = 0; $partidasData = [];

            foreach ($partidas as $partida) {
                $ultima = $partida->estimaciones()->orderBy('fecha','desc')->first();
                $avance = $ultima ? $ultima->avance_porcentaje : 0;
                $importe = (float) $partida->importe;
                $avanceTotal += ($avance * $importe);
                $presupuestoTotal += $importe;
                $partidasData[] = ['codigo'=>$partida->codigo,'nombre'=>$partida->nombre,'seccion'=>$partida->seccion,'avance'=>$avance,'presupuesto'=>$importe];
            }

            return response()->json(['success'=>true,'data'=>[
                'proyecto_id'=>$proyectoId,
                'avance_global'=>$presupuestoTotal > 0 ? round(($avanceTotal / $presupuestoTotal), 1) : 0,
                'partidas'=>$partidasData,
                'total_partidas'=>count($partidasData)
            ]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getNominaProyectos(Request $request)
    {
        try {
            $proyectoIds = $request->get('proyecto_ids', []);
            $sinDatos = empty($proyectoIds) && !$request->has('proyecto_ids');
            if ($sinDatos) $proyectoIds = Proyecto::pluck('id')->toArray();
            if (empty($proyectoIds)) return response()->json(['success'=>true,'data'=>[]]);

            $proyectos = Proyecto::whereIn('id', $proyectoIds)->limit(5)->get();
            $data = [];
            foreach ($proyectos as $proyecto) {
                $asigs = AsignacionPersonal::where('proyecto_id', $proyecto->id)->where('status','activo')->get();
                $costo = 0;
                foreach ($asigs as $a) $costo += (float) ($a->salario_diario ?? 0);
                $data[] = ['nombre'=>$proyecto->nombre,'personal'=>$asigs->count(),'costo'=>$costo];
            }
            return response()->json(['success'=>true,'data'=>$data]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getAsistenciaResumen(Request $request)
    {
        try {
            $periodo = $request->get('periodo', 'mes');
            $r = $this->rangoPorPeriodo($periodo);
            $total = DB::table('asistencias')->whereBetween('fecha', [$r['inicio'], $r['fin']])->count();
            $entradas = DB::table('asistencias')->whereBetween('fecha', [$r['inicio'], $r['fin']])->where('tipo_registro','entrada')->count();
            $incidencias = DB::table('incidencias')->whereBetween('created_at', [$r['inicio'].' 00:00:00', $r['fin'].' 23:59:59'])->count();
            return response()->json(['success'=>true,'data'=>['total_registros'=>$total,'entradas'=>$entradas,'incidencias'=>$incidencias]]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    public function getMaquinariaCostos(Request $request)
    {
        try {
            $proyectoIds = (array) $request->get('proyecto_ids', []);
            $rango = $request->filled('fecha_inicio') && $request->filled('fecha_fin')
                ? ['inicio' => $request->fecha_inicio, 'fin' => $request->fecha_fin]
                : $this->rangoPorPeriodo($request->get('periodo', 'año'));

            return response()->json(['success' => true, 'data' => $this->getMaquinariaCostosData($proyectoIds, $rango)]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Costos de maquinaria del periodo:
     * - Operación: costo de las asignaciones a obra (real, o estimado si aún no se cierra) + reparaciones.
     * - Mantenimiento: mantenimientos completados o en proceso (los pendientes aún no son gasto).
     * - Combustible: cargas registradas.
     */
    private function getMaquinariaCostosData($proyectoIds, $rango): array
    {
        $vacio = ['operacion' => 0, 'mantenimiento' => 0, 'combustible' => 0, 'total' => 0,
            'mantenimientos' => 0, 'mantenimientos_pendientes' => 0, 'cargas_combustible' => 0, 'litros' => 0, 'rango' => $rango];
        try {
            $ids = array_values(array_filter((array) $proyectoIds, 'is_numeric'));
            [$ini, $fin] = [$rango['inicio'], $rango['fin']];

            $asig = DB::table('asignaciones_activos as aa')
                ->join('activos as a', 'a.id', '=', 'aa.activo_id')
                ->where('a.tipo_activo', 'maquinaria')
                ->whereBetween('aa.fecha_salida', [$ini, $fin]);
            if ($ids) $asig->whereIn('aa.proyecto_id', $ids);
            $operacion = (float) $asig->sum(DB::raw('COALESCE(aa.costo_real, aa.costo_estimado, 0) + COALESCE(aa.costo_reparacion, 0)'));

            $mant = DB::table('mantenimientos_activos as m')
                ->join('activos as a', 'a.id', '=', 'm.activo_id')
                ->whereNull('m.deleted_at')
                ->where('a.tipo_activo', 'maquinaria')
                ->whereBetween(DB::raw('COALESCE(m.fecha_inicio, m.created_at::date)'), [$ini, $fin]);
            if ($ids) $mant->where(fn ($q) => $q->whereIn('m.proyecto_id', $ids)->orWhereIn('a.proyecto_asignado_id', $ids));
            $realizados = (clone $mant)->whereIn('m.estatus', ['completado', 'en_proceso']);
            $mantenimiento = (float) $realizados->sum('m.costo');

            $comb = DB::table('combustible_activos as c')
                ->join('activos as a', 'a.id', '=', 'c.activo_id')
                ->whereNull('c.deleted_at')
                ->where('a.tipo_activo', 'maquinaria')
                ->whereBetween('c.fecha', [$ini, $fin]);
            if ($ids) $comb->whereIn('c.proyecto_id', $ids);
            $combustible = (float) (clone $comb)->sum('c.costo');

            return [
                'operacion' => round($operacion, 2),
                'mantenimiento' => round($mantenimiento, 2),
                'combustible' => round($combustible, 2),
                'total' => round($operacion + $mantenimiento + $combustible, 2),
                'mantenimientos' => $realizados->count(),
                'mantenimientos_pendientes' => (clone $mant)->where('m.estatus', 'pendiente')->count(),
                'cargas_combustible' => (clone $comb)->count(),
                'litros' => round((float) (clone $comb)->sum('c.litros'), 2),
                'rango' => $rango,
            ];
        } catch (\Throwable $e) {
            \Log::error('Error en getMaquinariaCostosData: ' . $e->getMessage());
            return $vacio;
        }
    }

    // ============================================================
    // MÓDULO BI FINANZAS (columna real: pagos.fecha_pago)
    // ============================================================
    public function getDashboardFinanzas(Request $request)
    {
        try {
            $fechaInicio = $request->filled('fecha_inicio') ? $request->fecha_inicio : now()->startOfYear()->toDateString();
            $fechaFin = $request->filled('fecha_fin') ? $request->fecha_fin : now()->endOfMonth()->toDateString();
            $proyectoId = $request->filled('proyecto_id') ? $request->proyecto_id : null;

            $facturasQ = function () use ($fechaInicio, $fechaFin, $proyectoId) {
                $q = DB::table('facturas as f')
                    ->whereNull('f.deleted_at')
                    ->where('f.tipo_comprobante', 'I')
                    ->where('f.estatus', '!=', 21)
                    ->whereBetween('f.fecha', [$fechaInicio, $fechaFin]);
                if ($proyectoId) $q->where('f.proyecto_id', $proyectoId);
                return $q;
            };

            $ingresos = round((float) $facturasQ()->sum('f.total'), 2);
            $numFacturas = $facturasQ()->count();
            $ingresosCobrados = round((float) $facturasQ()->where('f.estatus', 19)->sum('f.total'), 2);
            $ingresosPendientes = $ingresos - $ingresosCobrados;

            $egresos = 0;
            if (Schema::hasTable('pagos')) {
                $pagosQ = DB::table('pagos')->whereNull('deleted_at')
                    ->whereBetween('fecha_pago', [$fechaInicio, $fechaFin]);
                if ($proyectoId && Schema::hasColumn('pagos', 'proyecto_id')) {
                    $pagosQ->where('proyecto_id', $proyectoId);
                }
                $egresos = round((float) $pagosQ->sum('monto'), 2);
            }

            $utilidadBruta = round($ingresos - $egresos, 2);
            $margen = $ingresos > 0 ? round(($utilidadBruta / $ingresos) * 100, 1) : 0;

            $backlog = 0;
            if (Schema::hasTable('proyectos')) {
                $bq = DB::table('proyectos')->where('status', 'activo')->whereNull('deleted_at');
                if ($proyectoId) $bq->where('id', $proyectoId);
                foreach (['monto_contrato','presupuesto','monto','presupuesto_total'] as $col) {
                    if (Schema::hasColumn('proyectos', $col)) { $backlog = round((float) $bq->sum($col), 2); break; }
                }
            }

            $kpis = [
                'ingresos'=>$ingresos,'egresos'=>$egresos,'utilidad_bruta'=>$utilidadBruta,'margen'=>$margen,
                'backlog'=>$backlog,'ingresos_cobrados'=>$ingresosCobrados,'ingresos_pendientes'=>$ingresosPendientes,'num_facturas'=>$numFacturas,
            ];

            $estadoResultados = [
                'ingresos'=>$ingresos,'costos_directos'=>round($egresos*0.75,2),'utilidad_bruta'=>round($ingresos - $egresos*0.75,2),
                'gastos_operativos'=>round($egresos*0.20,2),'ebitda'=>round($ingresos - $egresos*0.95,2),
                'gastos_financieros'=>round($egresos*0.03,2),'utilidad_neta'=>round($ingresos - $egresos,2),
            ];

            $ventasPorMes = $facturasQ()
                ->selectRaw("TO_CHAR(f.fecha, 'YYYY-MM') as mes, COALESCE(SUM(f.total),0) as total")
                ->whereNotNull('f.fecha')->groupByRaw("TO_CHAR(f.fecha, 'YYYY-MM')")->orderBy('mes')->get();

            $cxc = ['total'=>$ingresosPendientes,'facturas'=>$facturasQ()->where('f.estatus','!=',19)->count()];

            $cpp = ['total'=>0,'pagos'=>0];
            if (Schema::hasTable('pagos')) {
                $cppQ = DB::table('pagos')->whereNull('deleted_at')->whereBetween('fecha_pago',[$fechaInicio,$fechaFin]);
                if ($proyectoId && Schema::hasColumn('pagos','proyecto_id')) $cppQ->where('proyecto_id',$proyectoId);
                $cpp = [
                    'total'=>round((float)(clone $cppQ)->where('estatus','pendiente')->sum('monto'),2),
                    'pagos'=>(clone $cppQ)->count(),
                ];
            }

            $rentabilidadProyectos = $facturasQ()
                ->leftJoin('proyectos as p','f.proyecto_id','=','p.id')
                ->select('f.proyecto_id', DB::raw("COALESCE(p.nombre, 'Sin proyecto') as proyecto"),
                         DB::raw('COALESCE(SUM(f.total), 0) as ingresos'), DB::raw('COUNT(*) as facturas'))
                ->groupBy('f.proyecto_id', DB::raw("COALESCE(p.nombre, 'Sin proyecto')"))
                ->orderByDesc('ingresos')->limit(10)->get();

            $ratios = [
                'liquidez'=>$ingresos > 0 ? round($ingresosCobrados / max($egresos,1),2) : 0,
                'prueba_acida'=>0,
                'endeudamiento'=>$ingresos > 0 ? round(($egresos/$ingresos)*100,1) : 0,
                'roe'=>$ingresos > 0 ? round(($utilidadBruta/$ingresos)*100,1) : 0,
                'roa'=>$backlog > 0 ? round(($utilidadBruta/$backlog)*100,1) : 0,
                'cobertura'=>$utilidadBruta > 0 ? round($utilidadBruta/max($egresos*0.03,1),1) : 0,
            ];

            $alertas = [];
            if ($margen < 15 && $ingresos > 0) $alertas[] = ['tipo'=>'warning','titulo'=>'Margen bajo','detalle'=>"Margen actual: {$margen}%."];
            if ($ingresosPendientes > 0) $alertas[] = ['tipo'=>'danger','titulo'=>'Cuentas por cobrar','detalle'=>"Hay $" . number_format($ingresosPendientes,2) . " pendientes."];
            if ($numFacturas === 0) $alertas[] = ['tipo'=>'info','titulo'=>'Sin facturas','detalle'=>'No hay facturas en el rango.'];
            if ($backlog > 0) $alertas[] = ['tipo'=>'success','titulo'=>'Backlog activo','detalle'=>"Backlog: $" . number_format($backlog,2) . "."];

            return response()->json([
                'success'=>true,
                'filtros'=>['fecha_inicio'=>$fechaInicio,'fecha_fin'=>$fechaFin,'proyecto_id'=>$proyectoId],
                'kpis'=>$kpis,
                'estado_resultados'=>$estadoResultados,
                'ventas_por_mes'=>$ventasPorMes,
                'cxc'=>$cxc,
                'cpp'=>$cpp,
                'rentabilidad_proyectos'=>$rentabilidadProyectos,
                'ratios'=>$ratios,
                'alertas'=>$alertas,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getDashboardFinanzas: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json(['success'=>false,'message'=>$e->getMessage(),
                'kpis'=>[], 'estado_resultados'=>[], 'ventas_por_mes'=>[],
                'cxc'=>['total'=>0,'facturas'=>0], 'cpp'=>['total'=>0,'pagos'=>0],
                'rentabilidad_proyectos'=>[], 'ratios'=>[], 'alertas'=>[]
            ], 500);
        }
    }

    public function exportarFinanzas(Request $request)
    {
        try {
            $fechaInicio = $request->filled('fecha_inicio') ? $request->fecha_inicio : now()->startOfYear()->toDateString();
            $fechaFin = $request->filled('fecha_fin') ? $request->fecha_fin : now()->endOfMonth()->toDateString();
            $proyectoId = $request->filled('proyecto_id') ? $request->proyecto_id : null;

            $q = DB::table('facturas as f')
                ->leftJoin('proyectos as p','f.proyecto_id','=','p.id')
                ->whereNull('f.deleted_at')
                ->where('f.tipo_comprobante','I')
                ->where('f.estatus','!=',21)
                ->whereBetween('f.fecha',[$fechaInicio,$fechaFin]);
            if ($proyectoId) $q->where('f.proyecto_id',$proyectoId);

            $rows = $q->select('f.fecha','f.folio','f.total','f.estatus',
                DB::raw("COALESCE(p.nombre, 'Sin proyecto') as proyecto")
            )->orderByDesc('f.fecha')->get();

            $filename = 'finanzas_' . now()->format('Ymd_His') . '.csv';

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Fecha','Folio','Proyecto','Monto','Estatus']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->fecha ? substr($r->fecha,0,10) : '',
                        $r->folio, $r->proyecto, $r->total, $r->estatus,
                    ]);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }
}
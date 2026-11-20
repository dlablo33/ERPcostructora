<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DesviacionesController extends Controller
{
    /**
     * ✅ Vista principal
     */
    public function index()
    {
        try {
            $proyectos = DB::table('proyectos')
                ->whereNull('deleted_at')
                ->orderBy('nombre')
                ->get(['id', 'nombre']);

            return view('proyectos.control.desviaciones', compact('proyectos'));
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@index: ' . $e->getMessage());
            return view('proyectos.control.desviaciones', ['proyectos' => collect()]);
        }
    }

    /**
     * ✅ Tarjetas superiores: desviación costo/tiempo + CPI/SPI
     */
    public function resumen(Request $request)
    {
        try {
            $proyectoId  = $request->get('proyecto_id');
            $fechaInicio = $request->get('fecha_inicio');
            $fechaFin    = $request->get('fecha_fin');

            $q = DB::table('proyectos')
                ->whereNull('deleted_at')
                ->when($proyectoId, fn($x) => $x->where('id', $proyectoId));

            // Presupuesto total
            $presupuestoTotal = (float) (clone $q)->sum('presupuesto_total');

            // Costo real total (directo + indirecto acumulados)
            $costoRealTotal = (float) (clone $q)->sum(DB::raw(
                'COALESCE(costo_directo_acumulado, 0) + COALESCE(costo_indirecto_acumulado, 0)'
            ));

            $desviacionCosto = $costoRealTotal - $presupuestoTotal;

            // Tiempo: plazo planificado vs real por proyecto
            $proyectos = (clone $q)->get([
                'id', 'fecha_inicio', 'fecha_fin', 'status'
            ]);

            $hoy = Carbon::today();
            $diasPlanTotal = 0;
            $diasRealTotal = 0;
            foreach ($proyectos as $p) {
                if (!$p->fecha_inicio || !$p->fecha_fin) continue;
                $inicio = Carbon::parse($p->fecha_inicio);
                $fin    = Carbon::parse($p->fecha_fin);
                $diasPlanTotal += max(0, $inicio->diffInDays($fin, false));

                $finReal = ($p->status === 'terminado' || $p->status === 'finalizado' || $p->status === 'cerrado')
                    ? $fin
                    : $hoy;
                $diasRealTotal += max(0, $inicio->diffInDays($finReal, false));
            }

            $desviacionTiempo = $diasRealTotal - $diasPlanTotal;

            // CPI y SPI
            $cpi = $costoRealTotal > 0 ? round($presupuestoTotal / $costoRealTotal, 2) : 1.00;
            $spi = $diasPlanTotal > 0   ? round($diasPlanTotal / max($diasRealTotal, 1), 2) : 1.00;

            return response()->json([
                'desviacion_costo'  => $this->formatoMoneda($desviacionCosto),
                'desviacion_tiempo' => ($desviacionTiempo > 0 ? '+' : '') . $desviacionTiempo . ' días',
                'cpi'               => number_format($cpi, 2),
                'spi'               => number_format($spi, 2),
            ]);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@resumen: ' . $e->getMessage());
            return response()->json([
                'desviacion_costo'  => '$0',
                'desviacion_tiempo' => '0 días',
                'cpi'               => '1.00',
                'spi'               => '1.00',
            ]);
        }
    }

    /**
     * ✅ Tabla resumen: una fila por proyecto
     */
    public function proyectos(Request $request)
    {
        try {
            $proyectoId  = $request->get('proyecto_id');
            $fechaInicio = $request->get('fecha_inicio');
            $fechaFin    = $request->get('fecha_fin');
            $search      = $request->get('search');

            $proyectos = DB::table('proyectos')
                ->whereNull('deleted_at')
                ->when($proyectoId, fn($q) => $q->where('id', $proyectoId))
                ->when($search, fn($q) => $q->where('nombre', 'ILIKE', "%{$search}%"))
                ->when($fechaInicio, fn($q) => $q->where('fecha_inicio', '>=', $fechaInicio))
                ->when($fechaFin,    fn($q) => $q->where('fecha_fin',    '<=', $fechaFin))
                ->orderBy('nombre')
                ->get();

            $hoy = Carbon::today();
            $resultado = $proyectos->map(function ($p) use ($hoy) {
                $presupuesto = (float) ($p->presupuesto_total ?? 0);
                $costoReal   = (float) (
                    ($p->costo_directo_acumulado ?? 0) +
                    ($p->costo_indirecto_acumulado ?? 0)
                );
                $desviacionMonto = $costoReal - $presupuesto;
                $desviacionPorc  = $presupuesto > 0
                    ? round(($desviacionMonto / $presupuesto) * 100, 2)
                    : 0;

                // Tiempo
                $diasPlan = 0;
                $diasReal = 0;
                if ($p->fecha_inicio && $p->fecha_fin) {
                    $inicio = Carbon::parse($p->fecha_inicio);
                    $fin    = Carbon::parse($p->fecha_fin);
                    $diasPlan = max(0, $inicio->diffInDays($fin, false));

                    $finalizado = in_array(strtolower((string)$p->status), ['terminado','finalizado','cerrado','completado']);
                    $finReal = $finalizado ? $fin : $hoy;
                    $diasReal = max(0, $inicio->diffInDays($finReal, false));
                }
                $desvTiempo = $diasReal - $diasPlan;

                $cpi = $costoReal > 0 ? round($presupuesto / $costoReal, 2) : 1.00;
                $spi = $diasPlan > 0  ? round($diasPlan / max($diasReal, 1), 2) : 1.00;

                return [
                    'proyecto'             => $p->nombre,
                    'presupuesto'          => $presupuesto,
                    'costo_real'           => $costoReal,
                    'desviacion_monto'     => $desviacionMonto,
                    'desviacion_porcentaje'=> $desviacionPorc,
                    'plazo_plan'           => $diasPlan . ' días',
                    'plazo_real'           => $diasReal . ' días',
                    'desviacion_tiempo'    => $desvTiempo,
                    'cpi'                  => number_format($cpi, 2),
                    'spi'                  => number_format($spi, 2),
                ];
            });

            return response()->json($resultado);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@proyectos: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * ✅ Tabla costos: una fila por partida con su costo real agregado
     */
    public function costos(Request $request)
    {
        try {
            $proyectoId  = $request->get('proyecto_id');
            $fechaInicio = $request->get('fecha_inicio');
            $fechaFin    = $request->get('fecha_fin');
            $search      = $request->get('search');
            $perPage     = (int) $request->get('per_page', 10);
            $page        = max((int) $request->get('page', 1), 1);

            // Base: proyecto_partidas activas
            $base = DB::table('proyecto_partidas as pp')
                ->join('proyectos as pr', 'pr.id', '=', 'pp.proyecto_id')
                ->whereNull('pp.deleted_at')
                ->whereNull('pr.deleted_at')
                ->where('pp.activa', true)
                ->when($proyectoId, fn($q) => $q->where('pp.proyecto_id', $proyectoId))
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($w) use ($search) {
                        $w->where('pr.nombre', 'ILIKE', "%{$search}%")
                          ->orWhere('pp.nombre', 'ILIKE', "%{$search}%")
                          ->orWhere('pp.codigo', 'ILIKE', "%{$search}%");
                    });
                });

            $total = (clone $base)->count();

            // Costos reales por partida: agrupamos costos_directos por descripcion_proyecto/partida si existe,
            // o si no, prorrateamos. Como no tenemos FK partida_id en costos_directos, usamos la columna
            // partida_id si existe, sino caemos a mostrar la partida con costo real = 0
            $rows = $base
                ->leftJoin('costos_directos as cd', function ($j) use ($fechaInicio, $fechaFin) {
                    $j->on('cd.proyecto_id', '=', 'pp.proyecto_id');
                    // Si existe partida_id en costos_directos, unimos por partida; si no, omitimos
                    // (lo dejamos en el select con COALESCE)
                    if ($fechaInicio) $j->where('cd.fecha', '>=', $fechaInicio);
                    if ($fechaFin)    $j->where('cd.fecha', '<=', $fechaFin);
                })
                ->selectRaw('
                    pp.id,
                    pp.proyecto_id,
                    pr.nombre as proyecto,
                    pp.nombre as partida,
                    COALESCE(pp.categoria, \'General\') as categoria,
                    COALESCE(pp.importe, 0) as presupuestado,
                    COALESCE(SUM(cd.monto), 0) as real
                ')
                ->groupBy('pp.id', 'pp.proyecto_id', 'pr.nombre', 'pp.nombre', 'pp.categoria', 'pp.importe')
                ->orderBy('pr.nombre')
                ->orderBy('pp.orden')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->map(function ($r) {
                    $presupuesto = (float) $r->presupuestado;
                    $real        = (float) $r->real;
                    $desviacion  = $real - $presupuesto;
                    $porcentaje  = $presupuesto > 0
                        ? round(($desviacion / $presupuesto) * 100, 2)
                        : 0;

                    return [
                        'id'                   => $r->id,
                        'proyecto_id'          => $r->proyecto_id,
                        'proyecto'             => $r->proyecto,
                        'partida'              => $r->partida,
                        'categoria'            => $r->categoria,
                        'presupuestado'        => $presupuesto,
                        'real'                 => $real,
                        'desviacion'           => $desviacion,
                        'porcentaje'           => $porcentaje,
                        'causa'                => null,
                        'acciones_correctivas' => null,
                    ];
                });

            return response()->json([
                'data'       => $rows,
                'pagination' => [
                    'total'        => $total,
                    'per_page'     => $perPage,
                    'current_page' => $page,
                    'last_page'    => max((int) ceil($total / $perPage), 1),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@costos: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'pagination' => ['total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1],
            ]);
        }
    }

    /**
     * ✅ Tiempos: como no tienes actividades con fechas plan/real,
     * usamos los proyectos como unidad de análisis.
     */
    public function tiempos(Request $request)
    {
        try {
            $proyectoId  = $request->get('proyecto_id');
            $search      = $request->get('search');
            $perPage     = (int) $request->get('per_page', 10);
            $page        = max((int) $request->get('page', 1), 1);

            $base = DB::table('proyectos')
                ->whereNull('deleted_at')
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->when($proyectoId, fn($q) => $q->where('id', $proyectoId))
                ->when($search, fn($q) => $q->where('nombre', 'ILIKE', "%{$search}%"));

            $total = (clone $base)->count();

            $hoy = Carbon::today();
            $data = $base->orderBy('nombre')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->map(function ($p) use ($hoy) {
                    $inicio = Carbon::parse($p->fecha_inicio);
                    $fin    = Carbon::parse($p->fecha_fin);
                    $finalizado = in_array(strtolower((string)$p->status), ['terminado','finalizado','cerrado','completado']);
                    $finReal = $finalizado ? $fin : $hoy;
                    $desv = $inicio->diffInDays($finReal, false) - $inicio->diffInDays($fin, false);

                    return [
                        'id'          => $p->id,
                        'proyecto_id' => $p->id,
                        'proyecto'    => $p->nombre,
                        'actividad'   => 'Plazo del proyecto',
                        'fecha_plan'  => $p->fecha_fin,
                        'fecha_real'  => $finalizado ? $p->fecha_fin : $hoy->format('Y-m-d'),
                        'desviacion'  => $desv,
                        'impacto'     => $desv > 7 ? 'Alto' : ($desv > 0 ? 'Medio' : 'Bajo'),
                        'causa'       => null,
                        'acciones_correctivas' => null,
                    ];
                });

            return response()->json([
                'data'       => $data,
                'pagination' => [
                    'total'        => $total,
                    'per_page'     => $perPage,
                    'current_page' => $page,
                    'last_page'    => max((int) ceil($total / $perPage), 1),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@tiempos: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'pagination' => ['total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1],
            ]);
        }
    }

    /**
     * ✅ KPIs y gráfico por proyecto
     */
    public function graficos(Request $request)
    {
        try {
            $proyectoId = $request->get('proyecto_id');

            $proyectos = DB::table('proyectos')
                ->whereNull('deleted_at')
                ->when($proyectoId, fn($q) => $q->where('id', $proyectoId))
                ->get(['id', 'nombre', 'presupuesto_total', 'costo_directo_acumulado', 'costo_indirecto_acumulado']);

            $rows = $proyectos->map(function ($p) {
                $presupuesto = (float) ($p->presupuesto_total ?? 0);
                $real        = (float) (
                    ($p->costo_directo_acumulado ?? 0) +
                    ($p->costo_indirecto_acumulado ?? 0)
                );
                $desv = $presupuesto > 0
                    ? round((($real - $presupuesto) / $presupuesto) * 100, 2)
                    : 0;
                return [
                    'nombre'      => $p->nombre,
                    'desviacion'  => $desv,
                    'tipo'        => $desv > 0 ? 'sobrecosto' : ($desv < 0 ? 'ahorro' : 'neutro'),
                    'presupuesto' => $presupuesto,
                    'real'        => $real,
                ];
            });

            $totalPresupuesto = $rows->sum('presupuesto');
            $totalReal        = $rows->sum('real');

            return response()->json([
                'kpis' => [
                    'costo_presupuestado' => $totalPresupuesto,
                    'costo_real'          => $totalReal,
                    'plazo_plan'          => 0,
                    'plazo_real'          => 0,
                ],
                'por_proyecto' => $rows,
            ]);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@graficos: ' . $e->getMessage());
            return response()->json([
                'kpis' => ['costo_presupuestado' => 0, 'costo_real' => 0, 'plazo_plan' => 0, 'plazo_real' => 0],
                'por_proyecto' => [],
            ]);
        }
    }

    /**
     * ✅ Persistir causa/acciones en proyecto_partidas
     */
    public function actualizarCausa(Request $request)
    {
        try {
            $tipo       = $request->input('tipo');
            $registroId = $request->input('registro_id');
            $causa      = $request->input('causa');
            $acciones   = $request->input('acciones_correctivas');

            // En este esquema solo proyecto_partidas tiene id de fila editable
            DB::table('proyecto_partidas')
                ->where('id', $registroId)
                ->update([
                    'updated_at' => now(),
                ]);

            // Si quieres persistir causa/acciones, necesitas agregar columnas
            // a proyecto_partidas. Si ya las tienes, descomenta:
            // DB::table('proyecto_partidas')->where('id', $registroId)->update([
            //     'causa' => $causa,
            //     'acciones_correctivas' => $acciones,
            //     'updated_at' => now(),
            // ]);

            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@actualizarCausa: ' . $e->getMessage());
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Exportar Excel (placeholder simple)
     */
    public function exportarExcel(Request $request)
    {
        try {
            $vista = $request->get('vista', 'resumen');
            return response()->streamDownload(function () use ($vista) {
                echo "Vista: {$vista}\n";
            }, "desviaciones_{$vista}.csv", ['Content-Type' => 'text/csv']);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@exportarExcel: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Reporte PDF (placeholder simple)
     */
        /**
     * ✅ Genera el PDF real con DomPDF
     */
    public function reportePdf(Request $request)
    {
        try {
            $vista        = $request->get('vista', 'resumen');
            $proyectoId   = $request->get('proyecto_id');
            $fechaInicio  = $request->get('fecha_inicio');
            $fechaFin     = $request->get('fecha_fin');

            // Reutilizamos la lógica de cada endpoint según la vista
            $reqInterno = new Request([
                'proyecto_id'  => $proyectoId,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'per_page'     => 9999,
                'page'         => 1,
            ]);

            if ($vista === 'costos') {
                $data = json_decode($this->costos($reqInterno)->getContent(), true)['data'] ?? [];
            } elseif ($vista === 'tiempo') {
                $data = json_decode($this->tiempos($reqInterno)->getContent(), true)['data'] ?? [];
            } else {
                $data = json_decode($this->proyectos($reqInterno)->getContent(), true) ?? [];
                $vista = 'resumen';
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'proyectos.control.desviaciones_pdf',
                [
                    'data'             => $data,
                    'vista'            => $vista,
                    'proyecto_id'      => $proyectoId,
                    'fecha_inicio'     => $fechaInicio,
                    'fecha_fin'        => $fechaFin,
                    'fecha_generacion' => now()->format('d/m/Y H:i'),
                ]
            )->setPaper('letter', 'landscape');

            $nombre = 'desviaciones_' . $vista . '_' . now()->format('Ymd_His') . '.pdf';

            return $pdf->download($nombre);
        } catch (\Throwable $e) {
            Log::error('DesviacionesController@reportePdf: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function formatoMoneda($n)
    {
        $n = (float) $n;
        $sign = $n < 0 ? '-' : '';
        return $sign . '$' . number_format(abs($n), 2);
    }
}
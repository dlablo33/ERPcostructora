<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PendienteFacturacionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function indexView()
    {
        return view('bi.facturacion.pendiente');
    }

    public function getData(Request $request)
    {
        try {
            $items = collect()
                ->merge($this->getEstimacionesNoFacturadas())
                ->merge($this->getNotasVentaNoFacturadas())
                ->sortBy('fecha_limite')
                ->values();

            // Filtros
            if ($request->filled('tipo'))        $items = $items->where('tipo', $request->tipo);
            if ($request->filled('proyecto_id')) $items = $items->where('proyecto_id', (int) $request->proyecto_id);
            if ($request->filled('cliente_id'))  $items = $items->where('cliente_id', (int) $request->cliente_id);

            if ($request->filled('fecha_inicio')) {
                $items = $items->filter(fn($i) => ($i['fecha_estimacion'] ?? '') >= $request->fecha_inicio);
            }
            if ($request->filled('fecha_fin')) {
                $items = $items->filter(fn($i) => ($i['fecha_estimacion'] ?? '') <= $request->fecha_fin);
            }
            if ($request->filled('search')) {
                $s = mb_strtolower(trim($request->search));
                $items = $items->filter(fn($i) =>
                    str_contains(mb_strtolower($i['concepto'] ?? ''), $s) ||
                    str_contains(mb_strtolower($i['proyecto'] ?? ''), $s) ||
                    str_contains(mb_strtolower($i['cliente'] ?? ''), $s)
                );
            }
            $items = $items->values();

            // KPIs
            $totalPendiente = $items->sum('monto');
            $avance         = $items->where('tipo', 'avance')->sum('monto');
            $adicionales    = $items->where('tipo', 'adicional')->sum('monto');
            $porVencer7dias = $items->filter(function ($i) {
                if (empty($i['fecha_limite'])) return false;
                $dias = now()->startOfDay()->diffInDays(Carbon::parse($i['fecha_limite']), false);
                return $dias >= 0 && $dias <= 7;
            });

            $kpis = [
                'total_pendiente'     => round((float) $totalPendiente, 2),
                'por_facturar'        => round((float) $totalPendiente, 2),
                'avance'              => round((float) $avance, 2),
                'adicionales'         => round((float) $adicionales, 2),
                'facturas_por_emitir' => $items->count(),
                'por_vencer_7d'       => $porVencer7dias->count(),
                'por_vencer_7d_monto' => round((float) $porVencer7dias->sum('monto'), 2),
            ];

            // Charts
            $porProyecto = $items->groupBy(fn($i) => $i['proyecto'] ?? 'Sin proyecto')
                ->map(fn($g, $k) => ['label' => $k, 'monto' => round($g->sum('monto'), 2)])
                ->sortByDesc('monto')->take(5)->values();

            $porTipo = $items->groupBy('tipo')
                ->map(fn($g, $k) => ['label' => $this->tipoLabel($k), 'monto' => round($g->sum('monto'), 2), 'tipo' => $k])
                ->sortByDesc('monto')->values();

            $porCliente = $items->groupBy(fn($i) => $i['cliente'] ?? 'Sin cliente')
                ->map(fn($g, $k) => ['label' => $k, 'monto' => round($g->sum('monto'), 2)])
                ->sortByDesc('monto')->take(5)->values();

            $porMes = $items
                ->filter(fn($i) => !empty($i['fecha_limite']))
                ->groupBy(fn($i) => Carbon::parse($i['fecha_limite'])->format('Y-m'))
                ->map(fn($g, $k) => [
                    'label' => Carbon::parse($k . '-01')->translatedFormat('F Y'),
                    'monto' => round($g->sum('monto'), 2),
                ])
                ->sortKeys()->values();

            return response()->json([
                'success' => true,
                'data'    => $items,
                'kpis'    => $kpis,
                'charts'  => [
                    'por_proyecto' => $porProyecto,
                    'por_tipo'     => $porTipo,
                    'por_cliente'  => $porCliente,
                    'por_mes'      => $porMes,
                ],
                'total_rows' => $items->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error getData pendiente-facturar: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data'    => [],
                'kpis'    => [
                    'total_pendiente' => 0, 'por_facturar' => 0, 'avance' => 0,
                    'adicionales' => 0, 'facturas_por_emitir' => 0,
                    'por_vencer_7d' => 0, 'por_vencer_7d_monto' => 0,
                ],
                'charts' => ['por_proyecto' => [], 'por_tipo' => [], 'por_cliente' => [], 'por_mes' => []],
            ], 500);
        }
    }

    // ============================================================
    // ESTIMACIONES NO FACTURADAS
    // Monto = cantidad_ejecutada × precio de venta (precio_venta; sin él, precio_unitario)
    // "No facturada" = no existe factura_concepto con este estimacion_id
    // ============================================================
    private function getEstimacionesNoFacturadas()
    {
        if (!Schema::hasTable('estimaciones_partidas')) return collect();
        if (!Schema::hasTable('proyecto_partidas'))     return collect();

        try {
            $q = DB::table('estimaciones_partidas as ep')
                ->join('proyecto_partidas as pp', 'ep.partida_id', '=', 'pp.id')
                ->leftJoin('proyectos as p', 'ep.proyecto_id', '=', 'p.id')
                ->leftJoin('contactos as c', 'p.contacto_id', '=', 'c.contacto_id')
                ->whereNull('ep.deleted_at')
                ->whereNull('pp.deleted_at');

            // Solo estimaciones que NO estén ya en facturas_conceptos
            if (Schema::hasTable('facturas_conceptos') && Schema::hasColumn('facturas_conceptos', 'estimacion_id')) {
                $q->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('facturas_conceptos as fc')
                        ->join('facturas as f', 'fc.factura_id', '=', 'f.factura_id')
                        ->whereColumn('fc.estimacion_id', 'ep.id')
                        ->whereNull('f.deleted_at')
                        ->where('f.estatus', '!=', 21); // 21 = cancelada → si la factura fue cancelada, vuelve a pendiente
                });
            }

            $select = [
                'ep.id as origen_id',
                'ep.fecha as fecha_estimacion',
                'ep.periodo_fin as fecha_limite',
                DB::raw('COALESCE(ep.cantidad_ejecutada * COALESCE(pp.precio_venta, pp.precio_unitario), 0) as monto'),
                'ep.proyecto_id as proyecto_id',
                'p.nombre as proyecto',
                'c.contacto_id as cliente_id',
                'c.razon_social as cliente',
                DB::raw("'avance' as tipo"),
                DB::raw("('Estimación ' || COALESCE(pp.codigo, '#' || ep.id)) as concepto"),
                'pp.codigo as partida_codigo',
                'pp.nombre as partida_nombre',
                'ep.avance_porcentaje',
                'ep.cantidad_ejecutada',
            ];

            return collect($q->select($select)->get())->map(function ($r) {
                $r = (array) $r;
                $r['monto'] = (float) $r['monto'];
                $r['tipo_label'] = $this->tipoLabel($r['tipo']);
                return $r;
            });

        } catch (\Exception $e) {
            Log::warning('getEstimacionesNoFacturadas falló: ' . $e->getMessage());
            return collect();
        }
    }

    // ============================================================
    // NOTAS DE VENTA NO FACTURADAS
    // ============================================================
    private function getNotasVentaNoFacturadas()
    {
        if (!Schema::hasTable('notas_venta')) return collect();

        try {
            $q = DB::table('notas_venta as nv')
                ->leftJoin('contactos as c', 'nv.contacto_id', '=', 'c.contacto_id')
                ->leftJoin('proyectos as p', 'nv.proyecto_id', '=', 'p.id')
                ->whereNull('nv.deleted_at')
                ->where(function ($w) {
                    $w->where('nv.facturada', false)->orWhereNull('nv.facturada');
                })
                ->where(function ($w) {
                    $w->whereNull('nv.factura_id')->orWhere('nv.factura_id', 0);
                });

            $select = [
                'nv.id as origen_id',
                'nv.fecha as fecha_estimacion',
                'nv.fecha as fecha_limite',
                'nv.total as monto',
                'p.id as proyecto_id',
                'p.nombre as proyecto',
                'c.contacto_id as cliente_id',
                'c.razon_social as cliente',
                DB::raw("'adicional' as tipo"),
                DB::raw("('Nota de Venta ' || COALESCE(nv.folio, '#' || nv.id)) as concepto"),
            ];

            return collect($q->select($select)->get())->map(function ($r) {
                $r = (array) $r;
                $r['monto'] = (float) $r['monto'];
                $r['tipo_label'] = $this->tipoLabel($r['tipo']);
                return $r;
            });

        } catch (\Exception $e) {
            Log::warning('getNotasVentaNoFacturadas falló: ' . $e->getMessage());
            return collect();
        }
    }

    private function tipoLabel(string $tipo): string
    {
        return match ($tipo) {
            'avance'       => '📊 Estimación de Avance',
            'adicional'    => '➕ Nota de Venta',
            'anticipo'     => '💰 Anticipo',
            'penalizacion' => '⚠️ Penalización',
            'ajuste'       => '🔄 Ajuste',
            default        => $tipo,
        };
    }

    public function show($id)
    {
        $data = $this->getData(request())->getData(true);
        $item = collect($data['data'])->firstWhere('origen_id', (int) $id);
        if (!$item) return response()->json(['success' => false, 'message' => 'No encontrado'], 404);
        return response()->json(['success' => true, 'data' => $item]);
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\FacturasPorPagar;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;

class CuentasPorPagarController extends Controller
{
    public function index(Request $request)
    {
        $proveedores = DB::table('proveedores')
            ->select('id', 'nombre', 'rfc')
            ->whereNull('deleted_at')
            ->orderBy('nombre')
            ->get();
        
        $proveedorFiltro = $request->integer('proveedor');
        $origen = in_array($request->query('origen'), ['gastos', 'prevision'], true)
            ? $request->query('origen') : 'facturas';
        $facturas = FacturasPorPagar::query()->where('f.saldo_disponible', '>', 0);
        $monedas = (clone $facturas)->distinct()->orderBy('f.cat_monedas_clave')
            ->pluck('f.cat_monedas_clave')->filter()->prepend('MXN')->unique();
        $moneda = $origen === 'facturas' && $monedas->containsStrict($request->query('moneda'))
            ? $request->query('moneda') : 'MXN';
        $today = Carbon::today('America/Mexico_City');

        $cuentasPorProveedor = [];
        $totales = [
            'corriente' => 0, 'de_1_a_30' => 0, 'de_31_a_60' => 0,
            'de_61_a_90' => 0, 'de_91_a_120' => 0, 'mas_120' => 0,
            'total_general' => 0, 'sin_vencimiento' => 0,
        ];

        if ($origen === 'facturas') {
            if ($proveedorFiltro) {
                FacturasPorPagar::proveedor($facturas, $proveedorFiltro);
            }

            $proveedoresPorRfc = $proveedores->filter(fn ($p) => trim($p->rfc ?? '') !== '')
                ->groupBy(fn ($p) => strtoupper(trim($p->rfc)));
            foreach ($facturas->where('f.cat_monedas_clave', $moneda)
                ->orderBy('f.fecha_vencimiento')->orderBy('f.factura_id')
                ->get(['f.*', 'c.razon_social', 'c.rfc']) as $factura) {
                $coincidencias = $proveedoresPorRfc->get(strtoupper(trim($factura->rfc ?? '')), collect());
                $proveedor = $proveedorFiltro
                    ? $coincidencias->firstWhere('id', $proveedorFiltro)
                    : ($coincidencias->count() === 1 ? $coincidencias->first() : null);
                $saldo = (float) $factura->saldo_disponible;
                $rangos = $this->calcularRango(
                    $factura->fecha_vencimiento ? Carbon::parse($factura->fecha_vencimiento, $today->timezone) : null,
                    $today,
                    $saldo
                );
                $this->agregarDocumento(
                    $cuentasPorProveedor, $totales,
                    $proveedor->id ?? ('contacto-' . $factura->contacto_id),
                    $proveedor->nombre ?? $factura->razon_social ?? 'Sin proveedor',
                    $factura->rfc ?? 'N/A',
                    [
                        'pago_id' => 'FP-' . $factura->factura_id,
                        'folio' => $factura->folio,
                        'fecha_pago' => $factura->fecha ? Carbon::parse($factura->fecha)->format('d/m/Y') : 'Sin fecha',
                        'fecha_vencimiento' => $rangos['fecha_vencimiento'],
                        'texto_dias' => $rangos['texto_dias'],
                        'saldo_pendiente' => $saldo,
                        'corriente' => $rangos['corriente'],
                        'rango_1_30' => $rangos['1_30'],
                        'rango_31_60' => $rangos['31_60'],
                        'rango_61_90' => $rangos['61_90'],
                        'rango_91_120' => $rangos['91_120'],
                        'mas_120' => $rangos['mas_120'],
                        'concepto' => $factura->observaciones,
                        'tipo' => 'factura',
                        'origen' => 'Factura de proveedor',
                    ]
                );
            }
        } elseif ($origen === 'gastos') {
            $this->cargarGastosProyecto($proveedorFiltro, $today, $cuentasPorProveedor, $totales);
            $this->cargarGastosIndirectos($proveedorFiltro, $today, $cuentasPorProveedor, $totales);
        } else {
            $this->cargarGastosFijos($proveedorFiltro, $today, $cuentasPorProveedor, $totales);
        }

        uasort($cuentasPorProveedor, fn ($a, $b) => strcmp($a['proveedor']->nombre, $b['proveedor']->nombre));

        if ($request->query('exportar') === 'xlsx') {
            return $this->exportar($cuentasPorProveedor, $moneda);
        }

        return view('administracion.cuentaspago.pagos', [
            'cuentasPorProveedor' => $cuentasPorProveedor,
            'totales' => $totales,
            'proveedores' => $proveedores,
            'origen' => $origen,
            'moneda' => $moneda,
            'monedas' => $monedas,
        ]);
    }
    
    /**
     * Gastos Fijos: estatus='Activo', con fecha_fin (o fecha_inicio+30 días)
     */
    private function cargarGastosFijos(
        $proveedorFiltro,
        Carbon $today,
        array &$cuentasPorProveedor,
        array &$totales
    ): void {
        $query = DB::table('gastos_fijos as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select(
                'g.gasto_fijo_id as id',
                'g.descripcion as folio',
                'g.descripcion as concepto',
                'g.fecha_inicio',
                'g.fecha_fin',
                'g.importe as monto',
                'g.estatus',
                'g.proveedor_id',
                'p.nombre as proveedor_nombre',
                'p.rfc as proveedor_rfc'
            )
            ->whereNull('g.deleted_at')
            ->whereIn('g.estatus', ['Activo', 'activo', 'ACTIVO']);

        if ($proveedorFiltro != 0 && $proveedorFiltro != '0') {
            $query->where('g.proveedor_id', $proveedorFiltro);
        }

        foreach ($query->get() as $gasto) {
            $saldo = floatval($gasto->monto);
            if ($saldo <= 0) continue;
            
            $fechaVenc = null;

            $rangos = $this->calcularRango($fechaVenc, $today, $saldo);
            
            $this->agregarDocumento(
                $cuentasPorProveedor, $totales,
                $gasto->proveedor_id,
                $gasto->proveedor_nombre ?? 'SIN PROVEEDOR',
                $gasto->proveedor_rfc ?? 'N/A',
                [
                    'pago_id' => 'GF-' . $gasto->id,
                    'folio' => 'GF-' . $gasto->id,
                    'fecha_pago' => $gasto->fecha_inicio
                        ? Carbon::parse($gasto->fecha_inicio)->format('d/m/Y')
                        : 'Sin fecha',
                    'fecha_vencimiento' => $rangos['fecha_vencimiento'],
                    'texto_dias' => $rangos['texto_dias'],
                    'saldo_pendiente' => $saldo,
                    'corriente' => $rangos['corriente'],
                    'rango_1_30' => $rangos['1_30'],
                    'rango_31_60' => $rangos['31_60'],
                    'rango_61_90' => $rangos['61_90'],
                    'rango_91_120' => $rangos['91_120'],
                    'mas_120' => $rangos['mas_120'],
                    'concepto' => $gasto->concepto ?? 'Gasto fijo',
                    'tipo' => 'gasto_fijo',
                    'origen' => 'Gasto Fijo',
                    'estatus' => $gasto->estatus,
                ]
            );
        }
    }
    
    /**
     * Gastos Proyecto: excluye pagados/cancelados
     */
    private function cargarGastosProyecto(
        $proveedorFiltro,
        Carbon $today,
        array &$cuentasPorProveedor,
        array &$totales
    ): void {
        $query = DB::table('gastos_proyecto as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select(
                'g.id',
                'g.folio',
                'g.fecha',
                'g.monto',
                'g.estatus',
                'g.notas as concepto',
                'g.proveedor_id',
                'p.nombre as proveedor_nombre',
                'p.rfc as proveedor_rfc'
            )
            ->whereNull('g.deleted_at')
            ->whereRaw("LOWER(TRIM(g.estatus)) = 'aprobado'");

        if ($proveedorFiltro != 0 && $proveedorFiltro != '0') {
            $query->where('g.proveedor_id', $proveedorFiltro);
        }

        foreach ($query->get() as $gasto) {
            $saldo = floatval($gasto->monto);
            if ($saldo <= 0) continue;
            
            $fechaVenc = null;
            
            $rangos = $this->calcularRango($fechaVenc, $today, $saldo);

            $this->agregarDocumento(
                $cuentasPorProveedor, $totales,
                $gasto->proveedor_id,
                $gasto->proveedor_nombre ?? 'SIN PROVEEDOR',
                $gasto->proveedor_rfc ?? 'N/A',
                [
                    'pago_id' => 'GP-' . $gasto->id,
                    'folio' => $gasto->folio ?? ('GP-' . $gasto->id),
                    'fecha_pago' => $gasto->fecha
                        ? Carbon::parse($gasto->fecha)->format('d/m/Y')
                        : 'Sin fecha',
                    'fecha_vencimiento' => $rangos['fecha_vencimiento'],
                    'texto_dias' => $rangos['texto_dias'],
                    'saldo_pendiente' => $saldo,
                    'corriente' => $rangos['corriente'],
                    'rango_1_30' => $rangos['1_30'],
                    'rango_31_60' => $rangos['31_60'],
                    'rango_61_90' => $rangos['61_90'],
                    'rango_91_120' => $rangos['91_120'],
                    'mas_120' => $rangos['mas_120'],
                    'concepto' => $gasto->concepto ?? 'Gasto proyecto',
                    'tipo' => 'gasto_proyecto',
                    'origen' => 'Gasto Proyecto',
                    'estatus' => $gasto->estatus,
                ]
            );
        }
    }
    
    /**
     * Gastos Indirectos: excluye pagados/cancelados
     */
    private function cargarGastosIndirectos(
        $proveedorFiltro,
        Carbon $today,
        array &$cuentasPorProveedor,
        array &$totales
    ): void {
        $query = DB::table('gastos_indirectos as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select(
                'g.id',
                'g.folio',
                'g.fecha',
                'g.monto',
                'g.estatus',
                'g.concepto',
                'g.proveedor_id',
                'p.nombre as proveedor_nombre',
                'p.rfc as proveedor_rfc'
            )
            ->whereNull('g.deleted_at')
            ->whereNotIn('g.estatus', [
                'pagado', 'Pagado', 'PAGADO',
                'cancelado', 'Cancelado', 'CANCELADO',
                'pagada', 'Pagada', 'PAGADA',
            ]);

        if ($proveedorFiltro != 0 && $proveedorFiltro != '0') {
            $query->where('g.proveedor_id', $proveedorFiltro);
        }

        foreach ($query->get() as $gasto) {
            $saldo = floatval($gasto->monto);
            if ($saldo <= 0) continue;
            
            $fechaVenc = null;
            
            $rangos = $this->calcularRango($fechaVenc, $today, $saldo);

            $this->agregarDocumento(
                $cuentasPorProveedor, $totales,
                $gasto->proveedor_id,
                $gasto->proveedor_nombre ?? 'SIN PROVEEDOR',
                $gasto->proveedor_rfc ?? 'N/A',
                [
                    'pago_id' => 'GI-' . $gasto->id,
                    'folio' => $gasto->folio ?? ('GI-' . $gasto->id),
                    'fecha_pago' => $gasto->fecha
                        ? Carbon::parse($gasto->fecha)->format('d/m/Y')
                        : 'Sin fecha',
                    'fecha_vencimiento' => $rangos['fecha_vencimiento'],
                    'texto_dias' => $rangos['texto_dias'],
                    'saldo_pendiente' => $saldo,
                    'corriente' => $rangos['corriente'],
                    'rango_1_30' => $rangos['1_30'],
                    'rango_31_60' => $rangos['31_60'],
                    'rango_61_90' => $rangos['61_90'],
                    'rango_91_120' => $rangos['91_120'],
                    'mas_120' => $rangos['mas_120'],
                    'concepto' => $gasto->concepto ?? 'Gasto indirecto',
                    'tipo' => 'gasto_indirecto',
                    'origen' => 'Gasto Indirecto',
                    'estatus' => $gasto->estatus,
                ]
            );
        }
    }
    
    private function agregarDocumento(
        array &$cuentas,
        array &$totales,
        $proveedorId,
        $proveedorNombre,
        $proveedorRfc,
        array $doc
    ): void {
        $key = $proveedorId ?: 'sin_proveedor';
        
        if (!isset($cuentas[$key])) {
            $cuentas[$key] = [
                'proveedor' => (object)[
                    'id' => $proveedorId,
                    'nombre' => $proveedorNombre,
                    'rfc' => $proveedorRfc,
                ],
                'pagos' => [],
                'rangos' => [
                    'corriente' => 0, '1_30' => 0, '31_60' => 0,
                    '61_90' => 0, '91_120' => 0, 'mas_120' => 0,
                ],
                'totales' => ['total' => 0],
            ];
        }
        
        $cuentas[$key]['pagos'][] = $doc;
        $cuentas[$key]['rangos']['corriente'] += $doc['corriente'];
        $cuentas[$key]['rangos']['1_30'] += $doc['rango_1_30'];
        $cuentas[$key]['rangos']['31_60'] += $doc['rango_31_60'];
        $cuentas[$key]['rangos']['61_90'] += $doc['rango_61_90'];
        $cuentas[$key]['rangos']['91_120'] += $doc['rango_91_120'];
        $cuentas[$key]['rangos']['mas_120'] += $doc['mas_120'];
        $cuentas[$key]['totales']['total'] += $doc['saldo_pendiente'];
        
        if (!$doc['fecha_vencimiento']) {
            $totales['sin_vencimiento'] += $doc['saldo_pendiente'];
        }

        $totales['corriente'] += $doc['corriente'];
        $totales['de_1_a_30'] += $doc['rango_1_30'];
        $totales['de_31_a_60'] += $doc['rango_31_60'];
        $totales['de_61_a_90'] += $doc['rango_61_90'];
        $totales['de_91_a_120'] += $doc['rango_91_120'];
        $totales['mas_120'] += $doc['mas_120'];
        $totales['total_general'] += $doc['saldo_pendiente'];
    }
    
    private function calcularRango(?Carbon $fechaVenc, Carbon $today, float $saldo): array
    {
        $r = [
            'fecha_vencimiento' => null,
            'texto_dias' => 'Sin vencimiento',
            'corriente' => 0, '1_30' => 0, '31_60' => 0,
            '61_90' => 0, '91_120' => 0, 'mas_120' => 0,
        ];
        
        if (!$fechaVenc) {
            return $r;
        }
        
        $r['fecha_vencimiento'] = $fechaVenc->format('d/m/Y');
        
        $dias = (int) $today->diffInDays($fechaVenc->copy()->startOfDay(), false);

        if ($dias >= 0) {
            $r['texto_dias'] = $dias === 0 ? 'Vence hoy' : "Vence en {$dias} días";
            $r['corriente'] = $saldo;
        } else {
            $dias = abs($dias);
            $r['texto_dias'] = "Vencido hace {$dias} días";
            
            if ($dias <= 30) $r['1_30'] = $saldo;
            elseif ($dias <= 60) $r['31_60'] = $saldo;
            elseif ($dias <= 90) $r['61_90'] = $saldo;
            elseif ($dias <= 120) $r['91_120'] = $saldo;
            else $r['mas_120'] = $saldo;
        }
        
        return $r;
    }
    
    /**
     * Detalle de un documento (GF-, GP-, GI-)
     */
    public function getDetallePago($pagoId)
    {
        abort_unless(preg_match('/^(FP|GF|GP|GI)-(\d+)$/D', $pagoId, $partes), 404);

        return match ($partes[1]) {
            'FP' => $this->detalleFactura($partes[2]),
            'GF' => $this->detalleGastoFijo($partes[2]),
            'GP' => $this->detalleGastoProyecto($partes[2]),
            'GI' => $this->detalleGastoIndirecto($partes[2]),
        };
    }

    private function detalleFactura($id)
    {
        $factura = FacturasPorPagar::query()->where('f.factura_id', $id)
            ->first(['f.*', 'c.razon_social', 'c.rfc']);
        abort_unless($factura, 404);

        $pagos = DB::table('pagos')->where('factura_proveedor_id', $id)
            ->whereNull('deleted_at')->whereIn('estatus', ['completado', 'pendiente'])
            ->orderBy('fecha_pago')->get(['folio', 'fecha_pago', 'monto', 'estatus']);

        return response()->json([
            'success' => true,
            'tipo' => 'factura',
            'pago' => [
                'folio' => $factura->folio,
                'fecha_pago' => $factura->fecha,
                'fecha_vencimiento' => $factura->fecha_vencimiento,
                'monto' => $factura->total,
                'moneda' => $factura->cat_monedas_clave,
                'concepto' => $factura->observaciones,
                'estatus' => $factura->saldo_disponible > 0 ? 'Por pagar' : 'Liquidada',
            ],
            'proveedor_nombre' => $factura->razon_social,
            'proveedor_rfc' => $factura->rfc,
            'saldo_pendiente' => (float) $factura->saldo_disponible,
            'pagos_aplicados' => $pagos,
            'ajuste_sin_desglose' => round(max(0, $factura->total - $factura->saldo_disponible
                - $pagos->where('estatus', 'completado')->sum('monto')), 2),
        ]);
    }

    private function exportar(array $cuentas, string $moneda)
    {
        return response()->streamDownload(function () use ($cuentas, $moneda) {
            $libro = new Spreadsheet();
            $hoja = $libro->getActiveSheet();
            $hoja->fromArray(['Proveedor', 'RFC', 'Folio', 'Origen', 'Fecha', 'Vencimiento',
                'Antigüedad', 'Moneda', 'Saldo', 'Corriente', '1–30', '31–60', '61–90', '91–120', 'Más de 120']);
            $hoja->getStyle('A1:O1')->getFont()->setBold(true);
            $hoja->freezePane('A2');

            $fila = 2;
            foreach ($cuentas as $cuenta) {
                foreach ($cuenta['pagos'] as $doc) {
                    $textos = [$cuenta['proveedor']->nombre, $cuenta['proveedor']->rfc, $doc['folio'],
                        $doc['origen'], $doc['fecha_pago'], $doc['fecha_vencimiento'], $doc['texto_dias'], $moneda];
                    foreach ($textos as $columna => $valor) {
                        $hoja->setCellValueExplicit(chr(65 + $columna) . $fila, (string) $valor, DataType::TYPE_STRING);
                    }
                    $hoja->fromArray([$doc['saldo_pendiente'], $doc['corriente'], $doc['rango_1_30'],
                        $doc['rango_31_60'], $doc['rango_61_90'], $doc['rango_91_120'], $doc['mas_120']], null, "I{$fila}");
                    $fila++;
                }
            }

            foreach (range('A', 'O') as $columna) {
                $hoja->getColumnDimension($columna)->setAutoSize(true);
            }

            (new Xlsx($libro))->save('php://output');
        }, 'CuentasPorPagar.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function detalleGastoFijo($id)
    {
        $g = DB::table('gastos_fijos as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select('g.*', 'p.nombre as proveedor_nombre_join', 'p.rfc as proveedor_rfc_join')
            ->whereNull('g.deleted_at')
            ->where('g.gasto_fijo_id', $id)
            ->first();
        
        if (!$g) return response()->json(['success' => false, 'message' => 'Gasto fijo no encontrado']);
        
        return response()->json([
            'success' => true,
            'tipo' => 'gasto_fijo',
            'pago' => [
                'id' => $g->gasto_fijo_id,
                'folio' => 'GF-' . $g->gasto_fijo_id,
                'fecha_pago' => $g->fecha_inicio,
                'fecha_vencimiento' => null,
                'monto' => $g->importe,
                'subtotal' => $g->importe,
                'iva' => 0,
                'estatus' => $g->estatus,
                'concepto' => $g->descripcion,
                'moneda' => 'MXN',
                'periodicidad' => $g->periodicidad ?? 'N/A',
            ],
            'proveedor_nombre' => $g->proveedor_nombre_join,
            'proveedor_rfc' => $g->proveedor_rfc_join,
            'saldo_pendiente' => floatval($g->importe),
            'pagado' => 0,
            'pagos_aplicados' => [],
        ]);
    }
    
    private function detalleGastoProyecto($id)
    {
        $g = DB::table('gastos_proyecto as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select('g.*', 'p.nombre as proveedor_nombre_join', 'p.rfc as proveedor_rfc_join')
            ->whereNull('g.deleted_at')
            ->where('g.id', $id)
            ->first();
        
        if (!$g) return response()->json(['success' => false, 'message' => 'Gasto proyecto no encontrado']);
        
        return response()->json([
            'success' => true,
            'tipo' => 'gasto_proyecto',
            'pago' => [
                'id' => $g->id,
                'folio' => $g->folio,
                'fecha_pago' => $g->fecha,
                'fecha_vencimiento' => null,
                'monto' => $g->monto,
                'subtotal' => $g->monto,
                'iva' => 0,
                'estatus' => $g->estatus,
                'concepto' => $g->notas ?? 'Gasto proyecto',
                'moneda' => 'MXN',
            ],
            'proveedor_nombre' => $g->proveedor_nombre_join,
            'proveedor_rfc' => $g->proveedor_rfc_join,
            'saldo_pendiente' => floatval($g->monto),
            'pagado' => 0,
            'pagos_aplicados' => [],
        ]);
    }
    
    private function detalleGastoIndirecto($id)
    {
        $g = DB::table('gastos_indirectos as g')
            ->leftJoin('proveedores as p', 'g.proveedor_id', '=', 'p.id')
            ->select('g.*', 'p.nombre as proveedor_nombre_join', 'p.rfc as proveedor_rfc_join')
            ->whereNull('g.deleted_at')
            ->where('g.id', $id)
            ->first();
        
        if (!$g) return response()->json(['success' => false, 'message' => 'Gasto indirecto no encontrado']);
        
        return response()->json([
            'success' => true,
            'tipo' => 'gasto_indirecto',
            'pago' => [
                'id' => $g->id,
                'folio' => $g->folio,
                'fecha_pago' => $g->fecha,
                'fecha_vencimiento' => null,
                'monto' => $g->monto,
                'subtotal' => $g->monto,
                'iva' => 0,
                'estatus' => $g->estatus,
                'concepto' => $g->concepto ?? 'Gasto indirecto',
                'moneda' => 'MXN',
            ],
            'proveedor_nombre' => $g->proveedor_nombre_join,
            'proveedor_rfc' => $g->proveedor_rfc_join,
            'saldo_pendiente' => floatval($g->monto),
            'pagado' => 0,
            'pagos_aplicados' => [],
        ]);
    }
    
    public function test()
    {
        return response()->json([
            'gastos_fijos' => DB::table('gastos_fijos')->whereNull('deleted_at')->count(),
            'gastos_proyecto' => DB::table('gastos_proyecto')->whereNull('deleted_at')->count(),
            'gastos_indirectos' => DB::table('gastos_indirectos')->whereNull('deleted_at')->count(),
        ]);
    }
}

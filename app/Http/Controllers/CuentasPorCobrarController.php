<?php

namespace App\Http\Controllers;

use App\Services\Cobranza\SaldoFactura;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CuentasPorCobrarController extends Controller
{
    public const RANGOS = [
        'corriente' => 'Corriente',
        'vence_hoy' => 'Vence hoy',
        'de_1_a_30' => '1 a 30 días',
        'de_31_a_60' => '31 a 60 días',
        'de_61_a_90' => '61 a 90 días',
        'de_91_a_120' => '91 a 120 días',
        'mas_120' => 'Más de 120 días',
        'sin_vencimiento' => 'Sin vencimiento',
    ];

    public function __construct(private SaldoFactura $saldos) {}

    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            return $this->actualizar($request);
        }

        return redirect()->route('admin.saldos', $request->only('cliente', 'moneda'));
    }

    public function saldos(Request $request)
    {
        return view('administracion.cuentascobrar.saldos', $this->cartera($request));
    }

    public function actualizar(Request $request)
    {
        return response()->json(['success' => true, 'timestamp' => now()->toIso8601String()] + $this->cartera($request));
    }

    public function registrarPago(Request $request, int $factura, ContrareciboController $contrarecibos)
    {
        $documento = $this->facturas()->where('f.factura_id', $factura)->where('f.estatus', 19)
            ->first(['f.contacto_id']);
        abort_unless($documento?->contacto_id, 404);

        $request->merge([
            'contacto_id' => $documento->contacto_id,
            'facturas' => [['factura_id' => $factura, 'monto' => $request->input('monto')]],
        ]);

        return $contrarecibos->store($request);
    }

    private function cartera(Request $request): array
    {
        $clienteFiltro = $request->integer('cliente');
        $query = $this->facturas()->where('f.estatus', 19)->where('f.total', '>', 0)
            ->where(fn ($q) => $q->whereNull('f.saldo_disponible')->orWhere('f.saldo_disponible', '>', 0));
        $clientes = (clone $query)->whereNotNull('c.contacto_id')->distinct()
            ->orderBy('c.razon_social')->get(['c.contacto_id', 'c.razon_social']);

        if ($clienteFiltro > 0) {
            $query->where('f.contacto_id', $clienteFiltro);
        }
        $facturas = $query->select('f.factura_id', 'f.folio', 'f.fecha_vencimiento', 'f.total', 'f.saldo_disponible',
            'f.cat_monedas_clave', 'f.contacto_id', 'c.razon_social', 'c.rfc')->orderBy('c.razon_social')
            ->orderBy('f.fecha_vencimiento')->orderBy('f.factura_id')->get();
        $monedas = $facturas->map(fn ($f) => ($f->cat_monedas_clave ?: 'Sin moneda'))->unique()->sort()->values();
        $moneda = $request->query('moneda');
        if (!is_string($moneda) || !$monedas->contains($moneda)) {
            $moneda = $monedas->contains('MXN') ? 'MXN' : ($monedas->first() ?? 'MXN');
        }
        $facturas = $facturas->filter(fn ($f) => ($f->cat_monedas_clave ?: 'Sin moneda') === $moneda);
        $movimientos = $this->saldos->movimientos($facturas->pluck('factura_id')->all());
        $cuentasPorCliente = [];
        $totales = array_fill_keys([...array_keys(self::RANGOS), 'total_general'], 0.0);
        $hoy = CarbonImmutable::today('America/Mexico_City');
        $porConciliar = [];

        foreach ($facturas as $factura) {
            $saldo = $this->saldos->calcular($factura, $movimientos->get($factura->factura_id, collect()));
            if ($saldo['diferencia_por_conciliar'] != 0) {
                $porConciliar[] = [
                    'factura_id' => $factura->factura_id,
                    'folio' => $factura->folio,
                    'cliente' => $factura->razon_social ?? 'Sin cliente',
                ] + $saldo;
            }
            if ($saldo['saldo_pendiente'] <= 0) {
                continue;
            }

            $fecha = $factura->fecha_vencimiento
                ? CarbonImmutable::parse($factura->fecha_vencimiento, $hoy->timezone)->startOfDay() : null;
            [$rango, $etiqueta] = $this->antiguedad($fecha, $hoy);
            $id = $factura->contacto_id ?? 0;
            $cuentasPorCliente[$id] ??= [
                'cliente' => (object) ['razon_social' => $factura->razon_social ?? 'Sin cliente', 'rfc' => $factura->rfc],
                'facturas' => [], 'rangos' => array_fill_keys(array_keys(self::RANGOS), 0.0), 'totales' => ['total' => 0.0],
            ];
            $importe = $saldo['saldo_pendiente'];
            $cuentasPorCliente[$id]['facturas'][] = [
                'factura_id' => $factura->factura_id, 'folio' => $factura->folio, 'fecha_vencimiento' => $fecha?->format('d/m/Y'),
                'texto_dias' => $etiqueta, 'rango' => $rango,
            ] + $saldo;
            $cuentasPorCliente[$id]['rangos'][$rango] += $importe;
            $cuentasPorCliente[$id]['totales']['total'] += $importe;
            $totales[$rango] += $importe;
            $totales['total_general'] += $importe;
        }

        $totales = array_map(fn ($total) => round($total, 2), $totales);

        return compact('clientes', 'clienteFiltro', 'monedas', 'moneda', 'cuentasPorCliente', 'totales', 'porConciliar')
            + ['rangos' => self::RANGOS];
    }

    private function antiguedad(?CarbonImmutable $fecha, CarbonImmutable $hoy): array
    {
        if (!$fecha) {
            return ['sin_vencimiento', 'Sin vencimiento'];
        }

        $dias = (int) $fecha->diffInDays($hoy);
        return match (true) {
            $dias < 0 => ['corriente', 'Vence en ' . abs($dias) . ' días'],
            $dias === 0 => ['vence_hoy', 'Vence hoy'],
            $dias <= 30 => ['de_1_a_30', "Vencida hace $dias días"],
            $dias <= 60 => ['de_31_a_60', "Vencida hace $dias días"],
            $dias <= 90 => ['de_61_a_90', "Vencida hace $dias días"],
            $dias <= 120 => ['de_91_a_120', "Vencida hace $dias días"],
            default => ['mas_120', "Vencida hace $dias días"],
        };
    }

    public function getDetalleFactura($facturaId)
    {
        abort_unless(ctype_digit((string) $facturaId), 404);
        $factura = $this->facturas()->where('f.factura_id', $facturaId)->whereIn('f.estatus', [19, 10])
            ->first(['f.factura_id', 'f.folio', 'f.estatus', 'f.fecha', 'f.fecha_vencimiento', 'f.cat_monedas_clave',
                'f.subtotal', 'f.iva', 'f.total', 'f.saldo_disponible', 'c.razon_social as cliente', 'c.rfc']);
        abort_unless($factura, 404);

        $movimientos = $this->saldos->movimientos([(int) $facturaId])->get($facturaId, collect());
        $saldo = $this->saldos->calcular($factura, $movimientos);
        $factura->fecha_formateada = $factura->fecha ? CarbonImmutable::parse($factura->fecha)->format('d/m/Y') : null;
        $factura->fecha_vencimiento_formateada = $factura->fecha_vencimiento ? CarbonImmutable::parse($factura->fecha_vencimiento)->format('d/m/Y') : null;
        $historial = $movimientos->sortByDesc('fecha')->values()->map(function ($movimiento) {
            $movimiento->fecha = $movimiento->fecha ? CarbonImmutable::parse($movimiento->fecha)->format('d/m/Y') : null;
            return $movimiento;
        });

        return response()->json(['success' => true, 'factura' => $factura, 'pagos' => $historial] + $saldo);
    }

    public function exportarExcel(Request $request)
    {
        $cartera = $this->cartera($request);
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Cuentas por cobrar');
        $hoja->fromArray(['Cliente', 'Folio', 'Moneda', 'Vencimiento', 'Antigüedad', 'Saldo', 'Diferencia por conciliar'], null, 'A1');
        $fila = 2;
        foreach ($cartera['cuentasPorCliente'] as $grupo) {
            foreach ($grupo['facturas'] as $factura) {
                $hoja->setCellValueExplicit("A$fila", $grupo['cliente']->razon_social, DataType::TYPE_STRING);
                $hoja->setCellValueExplicit("B$fila", (string) $factura['folio'], DataType::TYPE_STRING);
                $hoja->fromArray([$cartera['moneda'], $factura['fecha_vencimiento'], self::RANGOS[$factura['rango']],
                    $factura['saldo_pendiente'], $factura['diferencia_por_conciliar']], null, "C$fila", true);
                $fila++;
            }
        }
        $hoja->setCellValue("E$fila", 'Total');
        $hoja->setCellValue("F$fila", $cartera['totales']['total_general']);
        $hoja->getStyle("F2:G$fila")->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('A1:G1')->getFont()->setBold(true);
        $hoja->freezePane('A2');
        foreach (range('A', 'G') as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), 'cuentas-por-cobrar.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function facturas()
    {
        return DB::table('facturas as f')->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->whereNull('f.deleted_at')->where('f.tipo_factura', 'cliente')->where('f.tipo_comprobante', 'I');
    }
}

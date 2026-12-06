<?php

namespace App\Services\Contratistas;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Estado de cuenta del contratista: todos sus contratos y asignaciones con lo que se le debe y lo pagado.
 * Cargo = lo que la empresa le adeuda (anticipo pactado, neto de estimaciones autorizadas, fondo liberado, gastos);
 * abono = pagos. El saldo es lo pendiente de pagarle.
 */
class EstadoCuenta
{
    public static function contratista(int $contratistaId, ?string $desde = null, ?string $hasta = null): array
    {
        $con = DB::table('contratistas as c')->leftJoin('proveedores as p', 'p.id', '=', 'c.proveedor_id')->where('c.id', $contratistaId)
            ->first(['c.id', 'c.codigo', 'c.nombre_comercial', 'c.especialidad', 'p.rfc', 'p.razon_social', 'p.banco', 'p.cuenta_bancaria']);
        abort_unless($con, 404);

        $contratos = [];
        $mov = [];
        $scs = DB::table('subcontratos as s')->join('proyectos as pr', 'pr.id', '=', 's.proyecto_id')->where('s.contratista_id', $contratistaId)
            ->whereNull('s.deleted_at')->orderBy('s.id')->get(['s.*', 'pr.nombre as proyecto']);
        foreach ($scs as $sc) {
            $edo = Subcontratos::estadoCuenta($sc->id);
            $contratos[] = ['id' => $sc->id, 'asignacion_id' => $sc->asignacion_id, 'folio' => $sc->folio, 'proyecto' => $sc->proyecto, 'estatus' => $sc->estatus,
                'objeto' => $sc->objeto] + $edo;
            if (in_array($sc->estatus, ['borrador', 'cancelado'], true)) continue;
            if ($edo['anticipo_total'] > 0) {
                $mov[] = self::m($sc->fecha_firma ?: $sc->fecha_inicio, $sc->folio, 'Anticipo pactado ' . (float) $sc->anticipo_porcentaje . '% (con IVA)', $edo['anticipo_total'], 0);
            }
            foreach (DB::table('subcontrato_estimaciones')->where('subcontrato_id', $sc->id)->whereIn('estatus', ['autorizada', 'pagada'])->orderBy('numero')->get() as $e) {
                $ded = (float) $e->amortizacion_anticipo + (float) $e->iva_amortizacion + (float) $e->fondo_garantia + (float) $e->pena + (float) $e->retencion_isr + (float) $e->retencion_iva;
                $mov[] = self::m($e->periodo_fin, $sc->folio, "Estimación {$e->numero}: importe + IVA $" . number_format((float) $e->importe + (float) $e->iva, 2)
                    . ' − deducciones $' . number_format($ded, 2), (float) $e->neto, 0);
            }
        }
        $pagos = DB::table('pagos_contratista as p')->leftJoin('subcontratos as s', 's.id', '=', 'p.subcontrato_id')->leftJoin('subcontrato_estimaciones as e', 'e.id', '=', 'p.estimacion_id')
            ->where('p.contratista_id', $contratistaId)->whereNull('p.deleted_at')->orderBy('p.fecha_pago')->orderBy('p.id')
            ->get(['p.*', 's.folio as contrato', 'e.numero as estimacion']);
        foreach ($pagos as $p) {
            $ref = $p->contrato ?? 'Asignación #' . $p->asignacion_id;
            $desc = match ($p->tipo) {
                'anticipo' => 'Pago de anticipo', 'estimacion' => 'Pago de estimación ' . $p->estimacion,
                'devolucion_fondo' => 'Devolución de fondo de garantía', default => 'Pago de gastos',
            } . " · {$p->folio}" . ($p->referencia ? " · ref. {$p->referencia}" : '');
            if ($p->tipo === 'devolucion_fondo') $mov[] = self::m($p->fecha_pago, $ref, 'Liberación de fondo de garantía', (float) $p->monto, 0);
            $mov[] = self::m($p->fecha_pago, $ref, $desc, 0, (float) $p->monto);
        }
        // Asignaciones sin contrato: gastos registrados como adeudo
        $sinContrato = DB::table('asignaciones_contratistas as a')->leftJoin('subcontratos as s', fn ($j) => $j->on('s.asignacion_id', '=', 'a.id')->whereNull('s.deleted_at'))
            ->where('a.contratista_id', $contratistaId)->whereNull('s.id')->pluck('a.id');
        foreach (DB::table('gastos_contratista')->whereIn('asignacion_id', $sinContrato)->whereNull('deleted_at')->orderBy('fecha_gasto')->get() as $g) {
            $mov[] = self::m($g->fecha_gasto, 'Asignación #' . $g->asignacion_id, 'Gasto: ' . $g->concepto . ($g->factura ? " · fact. {$g->factura}" : ''), (float) $g->monto, 0);
        }

        usort($mov, fn ($a, $b) => [$a['fecha'], $b['abono'] > 0] <=> [$b['fecha'], $a['abono'] > 0]);
        $inicial = 0.0;
        $lineas = [];
        foreach ($mov as $m) {
            if ($desde && $m['fecha'] < $desde) { $inicial += $m['cargo'] - $m['abono']; continue; }
            if ($hasta && $m['fecha'] > $hasta) continue;
            $lineas[] = $m;
        }
        $saldo = round($inicial, 2);
        foreach ($lineas as &$l) { $saldo = round($saldo + $l['cargo'] - $l['abono'], 2); $l['saldo'] = $saldo; }
        unset($l);

        $suma = fn ($k) => round(array_sum(array_column($contratos, $k)), 2);
        return [
            'contratista' => $con, 'contratos' => $contratos, 'movimientos' => $lineas, 'saldo_inicial' => round($inicial, 2), 'saldo_final' => $saldo,
            'cargos' => round(array_sum(array_column($lineas, 'cargo')), 2), 'abonos' => round(array_sum(array_column($lineas, 'abono')), 2),
            'desde' => $desde, 'hasta' => $hasta,
            'totales' => [
                'monto_vigente' => $suma('monto_vigente'), 'estimado_autorizado' => $suma('estimado_autorizado'), 'por_pagar' => $suma('por_pagar'),
                'anticipo_por_amortizar' => $suma('anticipo_por_amortizar'), 'fondo_por_devolver' => round($suma('fondo_retenido') - $suma('fondo_devuelto'), 2),
                'en_tesoreria' => $suma('en_tesoreria'), 'pagado_total' => $suma('pagado_total'),
            ],
        ];
    }

    private static function m($fecha, string $ref, string $desc, float $cargo, float $abono): array
    {
        return ['fecha' => $fecha ? Carbon::parse($fecha)->toDateString() : '', 'referencia' => $ref, 'descripcion' => $desc, 'cargo' => round($cargo, 2), 'abono' => round($abono, 2)];
    }
}

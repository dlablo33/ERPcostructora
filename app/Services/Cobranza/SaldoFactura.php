<?php

namespace App\Services\Cobranza;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaldoFactura
{
    public function movimientos(array $facturas): Collection
    {
        if (!$facturas) {
            return collect();
        }

        $recibos = DB::table('contrarecibo_facturas as cf')
            ->join('contrarecibos as cr', 'cr.contrarecibo_id', '=', 'cf.contrarecibo_id')
            ->whereIntegerInRaw('cf.factura_id', $facturas)
            ->where('cr.estatus', 19)->whereNull('cr.deleted_at')->where('cf.monto_aplicado', '>', 0)
            ->select('cf.factura_id', 'cr.folio', 'cr.fecha_pago as fecha', 'cf.monto_aplicado as monto', 'cr.forma_pago')
            ->selectRaw("'Contrarrecibo aplicado' as origen")->get();

        $notas = DB::table('facturas')->whereIntegerInRaw('factura_relacionada_id', $facturas)
            ->where('tipo_comprobante', 'E')->where('estatus', 19)->whereNull('deleted_at')
            ->select('factura_relacionada_id as factura_id', 'folio', 'fecha')
            ->selectRaw("ABS(total) as monto, 'Nota de crédito' as origen")->get();

        return $recibos->concat($notas)->concat($this->depositos($facturas))->groupBy('factura_id');
    }

    public function calcular(object $factura, Collection $movimientos): array
    {
        $cobros = 0;
        $ajustes = 0;
        foreach ($movimientos as $movimiento) {
            $centavos = $this->centavos($movimiento->monto);
            if ($movimiento->origen === 'Nota de crédito') {
                $ajustes += $centavos;
            } else {
                $cobros += $centavos;
            }
        }

        $reconstruido = max(0, $this->centavos($factura->total) - $cobros - $ajustes);
        $registrado = $factura->saldo_disponible === null ? null : max(0, $this->centavos($factura->saldo_disponible));

        // Conserva reducciones históricas sin documento identificable y evita mostrar como deuda
        // importes que ya tienen un cobro o un ajuste registrado.
        $saldo = $registrado === null ? $reconstruido : min($registrado, $reconstruido);

        return [
            'cobros_aplicados' => $cobros / 100,
            'notas_credito' => $ajustes / 100,
            'saldo_pendiente' => $saldo / 100,
            'saldo_registrado' => $registrado === null ? null : $registrado / 100,
            'saldo_reconstruido' => $reconstruido / 100,
            'diferencia_por_conciliar' => $registrado === null ? null : ($registrado - $reconstruido) / 100,
        ];
    }

    private function depositos(array $facturas): Collection
    {
        $normalizado = Schema::hasTable('deposit_invoice_applications') && Schema::hasTable('deposit_invoice_reversals');
        $movimientos = collect();

        if ($normalizado) {
            $reversiones = DB::table('deposit_invoice_reversals')->select('application_id')
                ->selectRaw('SUM(amount) AS importe')->groupBy('application_id');
            $movimientos = DB::table('deposit_invoice_applications as a')
                ->join('depositos as d', 'd.id', '=', 'a.deposit_id')
                ->leftJoinSub($reversiones, 'r', 'r.application_id', '=', 'a.id')
                ->whereIntegerInRaw('a.invoice_id', $facturas)->whereNull('d.deleted_at')
                ->whereRaw('a.amount > COALESCE(r.importe, 0)')
                ->select('a.invoice_id as factura_id', 'd.folio', 'd.fecha')
                ->selectRaw("a.amount - COALESCE(r.importe, 0) as monto, 'Depósito aplicado' as origen")
                ->get();
        }

        if (Schema::hasColumn('depositos', 'facturas_aplicadas')) {
            $legacy = DB::table('depositos as d')->whereNull('d.deleted_at')
                ->where('d.estatus', 'aplicado')->whereNotNull('d.facturas_aplicadas');
            if ($normalizado) {
                $legacy->whereNotExists(fn ($query) => $query->from('deposit_invoice_applications as a')
                    ->whereColumn('a.deposit_id', 'd.id'));
            }
            $buscadas = array_fill_keys($facturas, true);
            foreach ($legacy->cursor() as $deposito) {
                $aplicaciones = json_decode((string) $deposito->facturas_aplicadas, true);
                foreach (array_intersect_key((array) $aplicaciones, $buscadas) as $id => $monto) {
                    if (is_numeric($monto) && (float) $monto > 0) {
                        $movimientos->push((object) [
                            'factura_id' => $id, 'folio' => $deposito->folio, 'fecha' => $deposito->fecha,
                            'monto' => $monto, 'origen' => 'Depósito aplicado',
                        ]);
                    }
                }
            }
        }

        return $movimientos;
    }

    private function centavos(mixed $importe): int
    {
        return (int) round((float) $importe * 100);
    }
}

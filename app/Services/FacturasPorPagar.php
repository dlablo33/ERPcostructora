<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacturasPorPagar
{
    public static function query(): Builder
    {
        return DB::table('facturas as f')
            ->leftJoin('contactos as c', 'c.contacto_id', '=', 'f.contacto_id')
            ->where('f.tipo_factura', 'proveedor')
            ->where('f.tipo_comprobante', 'I')
            ->whereIn('f.estatus', [1, 2, 19])
            ->whereNull('f.deleted_at');
    }

    public static function proveedor(Builder $query, $id): Builder
    {
        return $query->whereExists(function ($proveedor) use ($id) {
            $proveedor->selectRaw('1')->from('proveedores as p')
                ->where('p.id', $id)->whereNull('p.deleted_at')
                ->whereRaw("UPPER(TRIM(p.rfc)) = UPPER(TRIM(c.rfc)) AND TRIM(p.rfc) <> ''");
        });
    }

    public static function validar($pago, $cuenta, bool $aplicar = false): void
    {
        if (!$pago->factura_proveedor_id) {
            return;
        }

        $factura = self::proveedor(self::query(), $pago->proveedor_id)
            ->where('f.factura_id', $pago->factura_proveedor_id)
            ->select('f.*')->lock('for update of f')->first();

        if (!$factura) {
            throw ValidationException::withMessages(['factura' => 'La factura no está disponible para este proveedor.']);
        }

        $moneda = DB::table('monedas')->where('id', $pago->moneda_id)->value('codigo');

        if (!$cuenta || $cuenta->moneda_id != $pago->moneda_id || $moneda !== $factura->cat_monedas_clave) {
            throw ValidationException::withMessages(['moneda_id' => 'La factura, el pago y la cuenta bancaria deben usar la misma moneda.']);
        }

        if ((float) $pago->monto <= 0 || (float) $pago->monto > (float) $factura->saldo_disponible) {
            throw ValidationException::withMessages(['monto' => 'El importe debe ser positivo y no superar el saldo de la factura.']);
        }

        $pago->factura = $factura->folio;
        $pago->factura_fecha = $factura->fecha;
        $pago->factura_monto = $factura->total;

        if ($aplicar) {
            DB::table('facturas')->where('factura_id', $factura->factura_id)
                ->decrement('saldo_disponible', $pago->monto, ['updated_at' => now()]);
        }
    }

    public static function revertir($pago, $movimiento, $usuarioId): void
    {
        $cuenta = \App\Models\CuentaBancaria::lockForUpdate()->findOrFail($pago->cuenta_bancaria_id);
        $factura = DB::table('facturas')->where('factura_id', $pago->factura_proveedor_id)
            ->whereNull('deleted_at')->lockForUpdate()->first();
        if (!$factura || $pago->estatus !== 'completado' || $movimiento->status !== 'aplicado'
            || $movimiento->cuenta_bancaria_id != $pago->cuenta_bancaria_id
            || $movimiento->monto != $pago->monto || ($movimiento->poliza_contable_id ?? null)
            || ($movimiento->conciliado ?? false)
            || round($factura->saldo_disponible + $pago->monto, 2) > (float) $factura->total) {
            throw ValidationException::withMessages(['pago' => 'El movimiento no se puede revertir con el estado actual del pago, la factura o la conciliación.']);
        }

        DB::table('facturas')->where('factura_id', $factura->factura_id)
            ->increment('saldo_disponible', $pago->monto, ['estatus' => 1, 'updated_at' => now()]);
        $cuenta->increment('saldo_actual', $pago->monto);

        $movimiento->status = 'cancelado';
        $movimiento->observaciones = trim($movimiento->observaciones . "\nPago revertido por usuario {$usuarioId}.");
        $movimiento->save();

        $pago->estatus = 'cancelado';
        $pago->save();
    }
}

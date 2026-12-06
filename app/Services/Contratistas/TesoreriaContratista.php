<?php

namespace App\Services\Contratistas;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Lado bancario de los pagos de contrato: cada pago al contratista es un pago de Tesorería (tabla pagos) que,
 * al aplicarse, baja el saldo de la cuenta y deja su movimiento bancario. Mientras está pendiente es una
 * solicitud que Tesorería aplica desde su propia pantalla.
 */
class TesoreriaContratista
{
    public const FORMAS = ['transferencia' => 'Transferencia', 'cheque' => 'Cheque', 'efectivo' => 'Efectivo'];

    /** Crea la solicitud (pago pendiente) en Tesorería. */
    public static function solicitar(object $sc, string $tipo, ?object $estimacion, float $monto, array $d): object
    {
        $cuenta = DB::table('cuentas_bancarias')->where('id', (int) ($d['cuenta_bancaria_id'] ?? 0))->whereNull('deleted_at')->first();
        if (!$cuenta) throw new RuntimeException('Selecciona la cuenta bancaria de la que sale el pago');
        if (!$cuenta->activa) throw new RuntimeException('La cuenta bancaria está inactiva');

        $con = DB::table('contratistas as c')->leftJoin('proveedores as p', 'p.id', '=', 'c.proveedor_id')->where('c.id', $sc->contratista_id)
            ->first(['c.nombre_comercial', 'c.proveedor_id', 'p.nombre', 'p.rfc', 'p.codigo_sat_default_id']);
        $tipoEgreso = DB::table('tipos_egreso')->where('nombre', 'ilike', 'subcontrat%')->first() ?? DB::table('tipos_egreso')->orderBy('id')->first();
        if (!$tipoEgreso) throw new RuntimeException('No hay tipos de egreso configurados en Tesorería');
        $metodo = DB::table('metodos_pago')->where('nombre', 'ilike', self::FORMAS[$d['forma_pago']] ?? 'Transferencia')->value('id')
            ?? DB::table('metodos_pago')->orderBy('id')->value('id');
        $moneda = $cuenta->moneda_id ?: DB::table('monedas')->where('codigo', 'MXN')->value('id');
        $codigoSat = $sc->codigo_sat_id ?: ($con->codigo_sat_default_id ?? null) ?: ($tipoEgreso->codigo_sat_default_id ?? null)
            ?: DB::table('codigos_sat')->whereIn('tipo', ['G', 'A'])->orderBy('codigo_agrupador')->value('id');

        $factura = match ($tipo) {
            'estimacion' => DB::table('subcontrato_facturas')->where('estimacion_id', $estimacion->id)->whereNull('deleted_at')->first(),
            'anticipo' => DB::table('subcontrato_facturas')->where('subcontrato_id', $sc->id)->where('tipo', 'anticipo')->whereNull('deleted_at')->orderByDesc('id')->first(),
            default => null,
        };
        $concepto = match ($tipo) {
            'anticipo' => 'Anticipo',
            'estimacion' => 'Estimación ' . $estimacion->numero,
            default => 'Devolución de fondo de garantía',
        } . " · contrato {$sc->folio} · " . ($con->nombre_comercial ?? '');

        $id = DB::table('pagos')->insertGetId([
            'folio' => self::folio(), 'fecha_pago' => $d['fecha_pago'] ?? now()->toDateString(), 'monto' => $monto, 'concepto' => mb_substr($concepto, 0, 500),
            'cuenta_bancaria_id' => $cuenta->id, 'proveedor_id' => $con->proveedor_id ?? null, 'proyecto_id' => $sc->proyecto_id,
            'tipo_egreso_id' => $tipoEgreso->id, 'metodo_pago_id' => $metodo, 'moneda_id' => $moneda,
            'proveedor_nombre' => mb_substr((string) ($con->nombre ?? $con->nombre_comercial ?? ''), 0, 200) ?: null, 'proveedor_rfc' => $con->rfc ?? null,
            'referencia' => $d['referencia'] ?? null, 'factura' => $factura ? mb_substr(trim(($factura->serie ?? '') . ' ' . ($factura->folio ?? '')) ?: $factura->uuid, 0, 50) : null,
            'factura_uuid' => $factura->uuid ?? null, 'factura_monto' => $factura->total ?? null, 'factura_fecha' => $factura ? substr($factura->fecha, 0, 10) : null,
            'estatus' => 'pendiente', 'observaciones' => $d['observaciones'] ?? null, 'codigo_sat_id' => $codigoSat, 'created_by' => auth()->id(),
            'subcontrato_id' => $sc->id, 'estimacion_subcontrato_id' => $estimacion->id ?? null, 'tipo_pago_contratista' => $tipo,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('pagos')->find($id);
    }

    /** Aplica una solicitud pendiente: baja el saldo, crea el movimiento bancario y registra el pago del contratista. */
    public static function aplicar(int $pagoTesoreriaId, array $d = []): int
    {
        $p = DB::table('pagos')->where('id', $pagoTesoreriaId)->whereNull('deleted_at')->lockForUpdate()->first();
        if (!$p || !$p->subcontrato_id) throw new RuntimeException('Solicitud de pago no encontrada');
        if ($p->estatus !== 'pendiente') throw new RuntimeException('La solicitud ya está ' . $p->estatus);
        $contratista = (int) DB::table('subcontratos')->where('id', $p->subcontrato_id)->value('contratista_id');
        Cumplimiento::exigir($contratista, (int) $p->subcontrato_id, (float) $p->monto, 'contrato', $d, $p->id);
        $movId = self::movimiento($p);
        DB::table('pagos')->where('id', $p->id)->update(['estatus' => 'completado', 'updated_at' => now()]);
        return Subcontratos::registrarAplicado($p->id, $movId);
    }

    /** Llamado desde PagoController::aplicar cuando Tesorería ya bajó el saldo y creó el movimiento. */
    public static function aplicadoEnTesoreria(object $pago, ?int $movimientoId): void
    {
        if (!$pago->subcontrato_id) return;
        Subcontratos::registrarAplicado($pago->id, $movimientoId);
    }

    private static function movimiento(object $p): int
    {
        $cuenta = DB::table('cuentas_bancarias')->where('id', $p->cuenta_bancaria_id)->lockForUpdate()->first();
        DB::table('cuentas_bancarias')->where('id', $cuenta->id)->update(['saldo_actual' => round((float) $cuenta->saldo_actual - (float) $p->monto, 2), 'updated_at' => now()]);
        return DB::table('movimientos_bancarios')->insertGetId([
            'cuenta_bancaria_id' => $p->cuenta_bancaria_id, 'proyecto_id' => $p->proyecto_id, 'tipo' => 'egreso', 'tipo_egreso_id' => $p->tipo_egreso_id,
            'categoria_gasto_id' => $p->categoria_gasto_id, 'metodo_pago_id' => $p->metodo_pago_id, 'monto' => $p->monto, 'fecha' => $p->fecha_pago,
            'concepto' => $p->concepto, 'referencia' => $p->referencia, 'status' => 'aplicado', 'observaciones' => 'Pago: ' . $p->folio,
            'codigo_sat_id' => $p->codigo_sat_id, 'created_by' => auth()->id() ?? $p->created_by, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Reversa un pago aplicado: regresa el saldo, cancela el movimiento y el pago de Tesorería. */
    public static function reversar(object $pagoContratista): void
    {
        $p = DB::table('pagos')->where('id', $pagoContratista->pago_tesoreria_id)->lockForUpdate()->first();
        if (!$p || $p->estatus !== 'completado') return;
        $cuenta = DB::table('cuentas_bancarias')->where('id', $p->cuenta_bancaria_id)->lockForUpdate()->first();
        if ($cuenta) DB::table('cuentas_bancarias')->where('id', $cuenta->id)->update(['saldo_actual' => round((float) $cuenta->saldo_actual + (float) $p->monto, 2), 'updated_at' => now()]);
        if ($pagoContratista->movimiento_bancario_id) {
            DB::table('movimientos_bancarios')->where('id', $pagoContratista->movimiento_bancario_id)
                ->update(['status' => 'cancelado', 'observaciones' => DB::raw("coalesce(observaciones, '') || ' · Cancelado desde contratistas'"), 'updated_at' => now()]);
        }
        DB::table('pagos')->where('id', $p->id)->update(['estatus' => 'cancelado', 'updated_at' => now()]);
    }

    /** Cancela una solicitud que Tesorería aún no aplica. */
    public static function cancelarSolicitud(int $pagoTesoreriaId): void
    {
        $p = DB::table('pagos')->where('id', $pagoTesoreriaId)->whereNull('deleted_at')->first();
        if (!$p || !$p->subcontrato_id) throw new RuntimeException('Solicitud no encontrada');
        if ($p->estatus !== 'pendiente') throw new RuntimeException('Solo se cancela una solicitud pendiente; si ya se aplicó elimina el pago');
        DB::table('pagos')->where('id', $p->id)->update(['estatus' => 'cancelado', 'deleted_at' => now(), 'updated_at' => now()]);
    }

    /** Monto pendiente en Tesorería (solicitudes sin aplicar) por tipo y, si aplica, estimación. */
    public static function solicitado(int $subcontratoId, string $tipo, ?int $estimacionId = null, ?int $excluir = null): float
    {
        return round((float) DB::table('pagos')->where('subcontrato_id', $subcontratoId)->where('tipo_pago_contratista', $tipo)
            ->when($estimacionId, fn ($q) => $q->where('estimacion_subcontrato_id', $estimacionId))
            ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir))
            ->where('estatus', 'pendiente')->whereNull('deleted_at')->sum('monto'), 2);
    }

    private static function folio(): string
    {
        $prefijo = 'PAG-' . now()->format('Ym') . '-';
        $ultimo = DB::table('pagos')->where('folio', 'like', $prefijo . '%')->orderByDesc('folio')->value('folio');
        $n = $ultimo ? (int) substr($ultimo, -4) + 1 : 1;
        while (DB::table('pagos')->where('folio', $prefijo . str_pad((string) $n, 4, '0', STR_PAD_LEFT))->exists()) $n++;
        return $prefijo . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}

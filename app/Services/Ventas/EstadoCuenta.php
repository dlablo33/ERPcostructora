<?php

namespace App\Services\Ventas;

use App\Models\VentaInmueble;
use Carbon\Carbon;

/**
 * Estado de cuenta de una venta: los cobros vigentes (no anulados) se aplican a los pagos del plan en
 * orden de vencimiento. Cada pago queda pagado, parcial, vencido o pendiente.
 */
class EstadoCuenta
{
    public static function calcular(VentaInmueble $v): array
    {
        $plan = $v->relationLoaded('plan') ? $v->plan : $v->plan()->get();
        $cobros = ($v->relationLoaded('cobros') ? $v->cobros : $v->cobros()->get())->whereNull('anulado_at');
        $cobrado = round($cobros->sum('monto'), 2);
        $hoy = Carbon::today();

        $disponible = $cobrado;
        $filas = $plan->map(function ($p) use (&$disponible, $hoy) {
            $aplicado = round(min($p->monto, max(0, $disponible)), 2);
            $disponible = round($disponible - $aplicado, 2);
            $saldo = round($p->monto - $aplicado, 2);
            $vencido = $saldo > 0.009 && $p->fecha_vencimiento->lt($hoy);
            return [
                'id' => $p->id, 'numero' => $p->numero, 'tipo' => $p->tipo, 'concepto' => $p->concepto,
                'fecha' => $p->fecha_vencimiento->toDateString(), 'monto' => $p->monto, 'pagado' => $aplicado, 'saldo' => $saldo,
                'estatus' => $saldo <= 0.009 ? 'pagado' : ($vencido ? 'vencido' : ($aplicado > 0 ? 'parcial' : 'pendiente')),
                'dias_vencido' => $vencido ? (int) $p->fecha_vencimiento->diffInDays($hoy) : 0,
            ];
        })->values();

        $totalPlan = round($plan->sum('monto'), 2);
        $precio = (float) $v->precio_venta;
        $vencidas = $filas->where('estatus', 'vencido');
        $siguiente = $filas->first(fn ($f) => $f['saldo'] > 0.009);

        return [
            'precio' => $precio,
            'total_plan' => $totalPlan,
            'plan_cuadra' => abs($totalPlan - $precio) < 1,
            'cobrado' => $cobrado,
            'saldo' => round($precio - $cobrado, 2),
            'vencido' => round($vencidas->sum('saldo'), 2),
            'pagos_vencidos' => $vencidas->count(),
            'dias_atraso' => (int) $vencidas->max('dias_vencido'),
            'a_favor' => round(max(0, $cobrado - $precio), 2),
            'avance' => $precio > 0 ? round(min(100, $cobrado / $precio * 100), 1) : 0,
            'siguiente' => $siguiente,
            'filas' => $filas,
        ];
    }
}

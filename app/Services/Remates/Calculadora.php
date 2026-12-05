<?php

namespace App\Services\Remates;

use App\Models\Remate;
use App\Services\Inmuebles\Costeo;

/**
 * Calculadora de oferta máxima de un remate.
 *
 * Venta esperada V (valor de mercado ya remodelada) menos comisión c% = ingreso neto.
 * Costos fijos F = adeudos + legal + remodelación + desalojo + costo mensual × meses.
 * Al precio de compra P se le suman impuestos y derechos t% (ISAI, registro).
 * Inversión = P(1 + t) + F;  utilidad = V(1 − c) − inversión;  ROI = utilidad / inversión.
 * Oferta máxima: el P con el que el ROI es exactamente el objetivo r:
 *     P = (V(1 − c) / (1 + r) − F) / (1 + t)
 * (La misma fórmula está en la ficha en JavaScript para calcular mientras se escribe.)
 */
class Calculadora
{
    public static function calcular(Remate|array $r, ?float $oferta = null): array
    {
        $g = fn ($k) => (float) (is_array($r) ? ($r[$k] ?? 0) : ($r->$k ?? 0));
        $V = $g('valor_mercado');
        $c = $g('comision_pct') / 100;
        $t = $g('impuestos_pct') / 100;
        $obj = $g('roi_objetivo_pct') / 100;
        $meses = max(1, (int) $g('meses_estimados'));
        $mantener = $g('costo_mensual_estimado') * $meses;
        $fijos = $g('adeudos_estimados') + $g('costo_legal_estimado') + $g('costo_remodelacion_estimado') + $g('costo_desalojo_estimado') + $mantener;
        $comision = $V * $c;
        $neto = $V - $comision;

        $maxima = $V > 0 ? max(0, floor((($neto / (1 + $obj)) - $fijos) / (1 + $t) / 1000) * 1000) : null;
        // Precio a evaluar: el dado; si no, lo que se pagó, lo que se ofreció o el precio base (lo mínimo que costaría)
        [$P, $tipo] = match (true) {
            $oferta !== null => [$oferta, 'evaluada'],
            $g('monto_adjudicacion') > 0 => [$g('monto_adjudicacion'), 'adjudicacion'],
            $g('oferta_presentada') > 0 => [$g('oferta_presentada'), 'presentada'],
            $g('precio_base') > 0 => [$g('precio_base'), 'base'],
            default => [$maxima, 'maxima'],
        };
        $impuestos = $P ? $P * $t : 0;
        $inversion = ($P ?? 0) + $impuestos + $fijos;
        $utilidad = $V > 0 && $P ? $neto - $inversion : null;
        $roi = $utilidad !== null && $inversion > 0 ? $utilidad / $inversion : null;
        $anual = $roi !== null && $roi > -1 ? pow(1 + $roi, 12 / $meses) - 1 : null;
        $avaluo = $g('valor_avaluo');
        $base = $g('precio_base');

        return [
            'venta' => $V, 'comision' => round($comision, 2), 'neto' => round($neto, 2),
            'mantener' => round($mantener, 2), 'fijos' => round($fijos, 2),
            'oferta_maxima' => $maxima,
            'oferta' => $P ?: null,
            'oferta_tipo' => $P ? $tipo : null,
            'impuestos' => round($impuestos, 2),
            'inversion' => round($inversion, 2),
            'utilidad' => $utilidad !== null ? round($utilidad, 2) : null,
            'roi' => $roi !== null ? round($roi * 100, 1) : null,
            'roi_anual' => $anual !== null ? round($anual * 100, 1) : null,
            'margen' => $utilidad !== null && $V > 0 ? round($utilidad / $V * 100, 1) : null,
            'vs_avaluo' => $P && $avaluo > 0 ? round($P / $avaluo * 100, 1) : null,
            'vs_mercado' => $P && $V > 0 ? round($P / $V * 100, 1) : null,
            'viable' => $maxima !== null && $base > 0 ? $maxima >= $base : null,
            'semaforo' => self::semaforo($roi, $obj),
        ];
    }

    public static function semaforo(?float $roi, float $objetivo): ?string
    {
        if ($roi === null) return null;
        if ($roi >= $objetivo) return 'verde';
        return $roi >= $objetivo / 2 ? 'amarillo' : 'rojo';
    }

    /**
     * Estimado (calculadora con el precio de adjudicación) contra real (costeo del inmueble). Solo para
     * remates adquiridos.
     */
    public static function comparativo(Remate $r): ?array
    {
        if (!$r->inmueble) return null;
        $est = self::calcular($r, $r->monto_adjudicacion ?: null);
        $real = Costeo::uno($r->inmueble);
        $cat = $real['por_categoria'];
        $s = fn (...$k) => array_sum(array_map(fn ($x) => $cat[$x] ?? 0, $k));

        $filas = [
            ['Compra', $est['oferta'], $real['adquisicion'] + $s('adquisicion')],
            ['Impuestos y derechos', $est['impuestos'], $s('impuestos')],
            ['Legal y notaría', (float) $r->costo_legal_estimado, $s('legal')],
            ['Adeudos', (float) $r->adeudos_estimados, $s('adeudos')],
            ['Remodelación', (float) $r->costo_remodelacion_estimado, $real['obra'] + $s('obra')],
            ['Desalojo, mantenimiento y vigilancia', (float) $r->costo_desalojo_estimado + $est['mantener'], $s('mantenimiento')],
            ['Comisión de venta', $est['comision'], $s('comision')],
            ['Otros', 0, $s('otro')],
        ];
        // La calculadora resta la comisión del ingreso; en el costeo real es un costo más. Se comparan igual: todo como costo.
        $estTotal = $est['inversion'] + $est['comision'];
        $realTotal = $real['total'];
        $precioReal = $real['precio'];
        $utilReal = $precioReal ? $precioReal - $realTotal : null;

        return [
            'filas' => array_map(fn ($f) => ['concepto' => $f[0], 'estimado' => round((float) $f[1], 2), 'real' => round((float) $f[2], 2),
                'diferencia' => round((float) $f[2] - (float) $f[1], 2)], $filas),
            'total' => ['estimado' => round($estTotal, 2), 'real' => round($realTotal, 2)],
            'precio' => ['estimado' => $est['venta'], 'real' => $precioReal, 'es_venta' => (bool) $r->inmueble->precio_venta],
            'utilidad' => ['estimado' => $est['utilidad'], 'real' => $utilReal !== null ? round($utilReal, 2) : null],
            'roi' => ['estimado' => $est['roi'], 'real' => $utilReal !== null && $realTotal > 0 ? round($utilReal / $realTotal * 100, 1) : null],
        ];
    }

    /**
     * Reparto a inversionistas: cada uno recupera su capital más su porcentaje de la utilidad (real si ya se
     * vendió, si no la estimada). Lo que queda es de la empresa.
     */
    public static function reparto(Remate $r, ?array $comparativo = null): array
    {
        $vendida = $r->inmueble && (\App\Models\Inmueble::ESTATUS[$r->inmueble->estatus]['vende'] ?? false);
        $comparativo ??= self::comparativo($r);
        $utilidad = $vendida && $comparativo ? $comparativo['utilidad']['real'] : ($comparativo['utilidad']['estimado'] ?? self::calcular($r)['utilidad']);
        $utilidad = (float) ($utilidad ?? 0);

        $filas = $r->inversiones->map(function ($i) use ($utilidad) {
            $parte = round(max(0, $utilidad) * $i->participacion_pct / 100, 2);
            return [
                'id' => $i->id, 'inversionista_id' => $i->inversionista_id, 'inversionista' => $i->inversionista?->nombre,
                'capital' => $i->capital, 'participacion_pct' => $i->participacion_pct, 'fecha' => $i->fecha?->toDateString(), 'notas' => $i->notas,
                'utilidad' => $parte, 'a_devolver' => round($i->capital + $parte, 2),
                'roi' => $i->capital > 0 ? round($parte / $i->capital * 100, 1) : null,
            ];
        })->values();
        $pct = $filas->sum('participacion_pct');

        return [
            'base' => $vendida ? 'real' : 'estimada',
            'utilidad' => round($utilidad, 2),
            'filas' => $filas,
            'capital' => round($filas->sum('capital'), 2),
            'participacion_pct' => round($pct, 2),
            'empresa' => round(max(0, $utilidad) - $filas->sum('utilidad'), 2),
        ];
    }
}

<?php

namespace App\Services\Licitaciones;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Días hábiles para plazos de licitación. Inhábiles: sábados, domingos, los descansos obligatorios de la LFT (art. 74)
 * y jueves y viernes santos, que las dependencias de Nuevo León suelen declarar inhábiles. Es una aproximación:
 * cada convocante publica su propio calendario de días inhábiles, que manda sobre este cálculo.
 */
class DiasHabiles
{
    public const NOTA = 'Días hábiles aproximados: sin sábados, domingos, descansos de la LFT (art. 74) ni jueves y viernes santos. El calendario oficial de la convocante manda.';

    private array $cache = [];

    public function esHabil(CarbonInterface $fecha): bool
    {
        return !$fecha->isWeekend() && !isset($this->inhabiles($fecha->year)[$fecha->format('Y-m-d')]);
    }

    /** Días hábiles después de $desde (sin contarlo) hasta $hasta inclusive. Negativo si $hasta es anterior. */
    public function entre(CarbonInterface $desde, CarbonInterface $hasta): int
    {
        $a = Carbon::parse($desde->format('Y-m-d'));
        $b = Carbon::parse($hasta->format('Y-m-d'));
        if ($a->equalTo($b)) return 0;
        $signo = $a->lessThan($b) ? 1 : -1;
        [$ini, $fin] = $signo > 0 ? [$a, $b] : [$b, $a];
        $n = 0;
        for ($d = $ini->copy()->addDay(); $d->lessThanOrEqualTo($fin); $d->addDay()) {
            if ($this->esHabil($d)) $n++;
        }
        return $n * $signo;
    }

    /** La fecha que cae $dias hábiles después de $desde. */
    public function sumar(CarbonInterface $desde, int $dias): Carbon
    {
        $d = Carbon::parse($desde->format('Y-m-d'));
        while ($dias > 0) {
            $d->addDay();
            if ($this->esHabil($d)) $dias--;
        }
        return $d;
    }

    /** El mismo día si es hábil; si no, el siguiente hábil. */
    public function siguienteHabil(CarbonInterface $fecha): Carbon
    {
        $d = Carbon::parse($fecha->format('Y-m-d'));
        while (!$this->esHabil($d)) $d->addDay();
        return $d;
    }

    /** @return array<string, string> fecha => motivo */
    public function inhabiles(int $anio): array
    {
        if (isset($this->cache[$anio])) return $this->cache[$anio];

        $lunes = fn (int $mes, int $n) => Carbon::create($anio, $mes, 1)->nthOfMonth($n, CarbonInterface::MONDAY);
        $pascua = $this->pascua($anio);
        $dias = [
            Carbon::create($anio, 1, 1)->format('Y-m-d') => 'Año Nuevo',
            $lunes(2, 1)->format('Y-m-d') => 'Día de la Constitución',
            $lunes(3, 3)->format('Y-m-d') => 'Natalicio de Benito Juárez',
            $pascua->copy()->subDays(3)->format('Y-m-d') => 'Jueves Santo',
            $pascua->copy()->subDays(2)->format('Y-m-d') => 'Viernes Santo',
            Carbon::create($anio, 5, 1)->format('Y-m-d') => 'Día del Trabajo',
            Carbon::create($anio, 9, 16)->format('Y-m-d') => 'Día de la Independencia',
            $lunes(11, 3)->format('Y-m-d') => 'Día de la Revolución',
            Carbon::create($anio, 12, 25)->format('Y-m-d') => 'Navidad',
        ];
        if (($anio - 2024) % 6 === 0) {
            $dias[Carbon::create($anio, 10, 1)->format('Y-m-d')] = 'Transmisión del Poder Ejecutivo Federal';
        }

        return $this->cache[$anio] = $dias;
    }

    /** Domingo de Pascua (algoritmo anónimo gregoriano), sin depender de la extensión calendar. */
    private function pascua(int $y): Carbon
    {
        $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4;
        $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3); $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31); $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($y, $mes, $dia);
    }
}

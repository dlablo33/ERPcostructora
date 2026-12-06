<?php

namespace App\Services\PreciosUnitarios;

use App\Models\PuConcepto;
use App\Models\PuInsumo;
use App\Models\PuPresupuesto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Motor de precios unitarios.
 *
 *  - Mano de obra: salario real = salario base diario × FSR.
 *  - Equipo: costo horario = depreciación + inversión + seguros + mantenimiento + combustible + lubricantes
 *    + llantas + otros consumos + operación (salario real del operador / horas efectivas por turno).
 *  - Concepto: costo directo = Σ cantidad × (1 + desperdicio) × costo del insumo (o costo directo del básico)
 *    + herramienta menor (% de la mano de obra del propio concepto).
 *  - Precio unitario = CD + indirectos (sobre CD) + financiamiento (sobre CD+I) + utilidad (sobre CD+I+F)
 *    + cargos adicionales (sobre CD+I+F+U).
 */
class Calculadora
{
    public const TIPOS = ['material' => 'Materiales', 'mano_obra' => 'Mano de obra', 'equipo' => 'Maquinaria y equipo', 'subcontrato' => 'Subcontratos'];

    /** Parámetros del FSR por omisión (Nuevo León). Todo es editable por presupuesto. */
    public const FSR_OMISION = [
        'aguinaldo' => 15,          // días (LFT art. 87)
        'vacaciones' => 12,         // días primer año (LFT art. 76, reforma 2023)
        'prima_vacacional' => 25,   // % (LFT art. 80)
        'domingos' => 52,
        'festivos' => 7,            // LFT art. 74
        'clima' => 3,               // días perdidos por lluvia
        'costumbre' => 2,           // 3 de mayo, 12 de diciembre…
        'otros_no_laborados' => 0,
        'imss' => 25.0,             // % aproximado de cuotas patronales IMSS (incluye riesgo de trabajo clase V)
        'infonavit' => 5.0,
        'retiro' => 2.0,
        'isn' => 3.0,               // impuesto sobre nómina de Nuevo León
    ];

    /** Parámetros del costo horario por omisión. */
    public const CH_OMISION = [
        'rescate' => 10,            // % del valor de adquisición
        'vida_horas' => 10000,      // vida económica en horas
        'horas_anio' => 2000,       // horas efectivas trabajadas al año
        'tasa_interes' => 11,       // % anual
        'prima_seguros' => 2,       // % anual
        'ko' => 0.6,                // factor de mantenimiento sobre la depreciación
        'combustible_lh' => 0, 'precio_combustible' => 0,
        'lubricante_lh' => 0, 'precio_lubricante' => 0,
        'valor_llantas' => 0, 'vida_llantas' => 0,
        'otros_hora' => 0,
        'operador_id' => null,
        'horas_turno' => 8,
    ];

    // ==================== FSR Y COSTO HORARIO ====================

    public function fsrParametros(PuPresupuesto $p): array
    {
        return array_merge(self::FSR_OMISION, array_intersect_key($p->fsr ?? [], self::FSR_OMISION));
    }

    /** @return array{fsr: float, tp: float, tl: float, cargas: float} */
    public function fsr(PuPresupuesto $p): array
    {
        $f = $this->fsrParametros($p);
        $tp = 365 + $f['aguinaldo'] + $f['vacaciones'] * $f['prima_vacacional'] / 100;
        $tl = 365 - $f['domingos'] - $f['festivos'] - $f['vacaciones'] - $f['clima'] - $f['costumbre'] - $f['otros_no_laborados'];
        if ($tl <= 0) throw ValidationException::withMessages(['fsr' => 'Los días no laborados dejan sin días laborables.']);
        $cargas = $f['imss'] + $f['infonavit'] + $f['retiro'] + $f['isn'];

        return ['fsr' => round($tp / $tl * (1 + $cargas / 100), 4), 'tp' => $tp, 'tl' => $tl, 'cargas' => $cargas, 'parametros' => $f];
    }

    public function chParametros(PuInsumo $i): array
    {
        return array_merge(self::CH_OMISION, array_intersect_key($i->datos ?? [], self::CH_OMISION));
    }

    /** Desglose del costo horario de un equipo. $mo = salarios reales por id de insumo de mano de obra. */
    public function costoHorario(PuInsumo $i, array $mo): array
    {
        $d = $this->chParametros($i);
        $vm = (float) $i->costo;
        $vr = $vm * $d['rescate'] / 100;
        $hea = max(1, (float) $d['horas_anio']);
        $dep = $d['vida_horas'] > 0 ? ($vm - $vr) / $d['vida_horas'] : 0;
        $c = [
            'depreciacion' => $dep,
            'inversion' => ($vm + $vr) / (2 * $hea) * $d['tasa_interes'] / 100,
            'seguros' => ($vm + $vr) / (2 * $hea) * $d['prima_seguros'] / 100,
            'mantenimiento' => $d['ko'] * $dep,
            'combustible' => $d['combustible_lh'] * $d['precio_combustible'],
            'lubricantes' => $d['lubricante_lh'] * $d['precio_lubricante'],
            'llantas' => $d['vida_llantas'] > 0 ? $d['valor_llantas'] / $d['vida_llantas'] : 0,
            'otros' => (float) $d['otros_hora'],
            'operacion' => ($d['operador_id'] && isset($mo[$d['operador_id']]) && $d['horas_turno'] > 0) ? $mo[$d['operador_id']] / $d['horas_turno'] : 0,
        ];
        $c = array_map(fn ($v) => round($v, 4), $c);
        $c['total'] = round(array_sum($c), 4);
        return $c;
    }

    // ==================== RECÁLCULO ====================

    /** Factor de sobrecosto: PU = CD × factor. */
    public function factor(PuPresupuesto $p): array
    {
        $i = ($p->pct_indirectos_oficina + $p->pct_indirectos_campo) / 100;
        $f = $p->pct_financiamiento / 100;
        $u = $p->pct_utilidad / 100;
        $ca = $p->pct_cargos_adicionales / 100;
        return ['indirectos' => $i, 'financiamiento' => $f, 'utilidad' => $u, 'cargos' => $ca,
            'factor' => (1 + $i) * (1 + $f) * (1 + $u) * (1 + $ca)];
    }

    /** Desglose de sobrecosto de un costo directo, en pesos. */
    public function sobrecosto(PuPresupuesto $p, float $cd): array
    {
        $k = $this->factor($p);
        $ind = $cd * $k['indirectos'];
        $fin = ($cd + $ind) * $k['financiamiento'];
        $uti = ($cd + $ind + $fin) * $k['utilidad'];
        $car = ($cd + $ind + $fin + $uti) * $k['cargos'];
        return ['costo_directo' => $cd, 'indirectos' => $ind, 'financiamiento' => $fin, 'utilidad' => $uti, 'cargos' => $car,
            'precio_unitario' => round($cd + $ind + $fin + $uti + $car, 2)];
    }

    /** Recalcula costos reales de insumos y CD / PU de todos los conceptos. Devuelve el total del presupuesto. */
    public function recalcular(PuPresupuesto $p): float
    {
        return DB::transaction(function () use ($p) {
            $insumos = PuInsumo::where('presupuesto_id', $p->id)->get();
            $fsrGeneral = $this->fsr($p)['fsr'];

            // 1. Mano de obra (la necesita el costo horario del operador)
            $mo = [];
            foreach ($insumos->where('tipo', 'mano_obra') as $i) {
                $mo[$i->id] = round($i->costo * ($i->fsr ?: $fsrGeneral), 4);
                $this->guardarCosto($i, $mo[$i->id]);
            }
            foreach ($insumos->where('tipo', '!=', 'mano_obra') as $i) {
                $this->guardarCosto($i, $i->tipo === 'equipo' ? $this->costoHorario($i, $mo)['total'] : round((float) $i->costo, 4));
            }

            // 2. Conceptos (básicos primero, en orden de dependencia)
            $costos = $insumos->mapWithKeys(fn ($i) => [$i->id => ['costo' => $i->costo_real, 'tipo' => $i->tipo]])->all();
            $conceptos = PuConcepto::with('matriz')->where('presupuesto_id', $p->id)->get()->keyBy('id');
            $memo = [];
            $total = 0;
            foreach ($conceptos as $c) {
                $r = $this->costoConcepto($c, $conceptos, $costos, $p, $memo, []);
                $cd = round($r['cd'], 4);
                $pu = $this->sobrecosto($p, $cd)['precio_unitario'];
                $desglose = array_map(fn ($v) => round($v, 4), $r['tipos']);
                if (abs($c->costo_directo - $cd) > 0.00001 || abs($c->precio_unitario - $pu) > 0.001 || $c->desglose != $desglose) {
                    DB::table('pu_conceptos')->where('id', $c->id)->update(['costo_directo' => $cd, 'precio_unitario' => $pu, 'desglose' => json_encode($desglose), 'updated_at' => now()]);
                }
                if (!$c->es_basico) $total += round($c->cantidad * $pu, 2);
            }
            return round($total, 2);
        });
    }

    private function guardarCosto(PuInsumo $i, float $costo): void
    {
        if (abs($i->costo_real - $costo) > 0.00001) {
            DB::table('pu_insumos')->where('id', $i->id)->update(['costo_real' => $costo, 'updated_at' => now()]);
        }
        $i->costo_real = $costo;
    }

    /**
     * CD de un concepto y su reparto por tipo de insumo (los básicos se reparten en sus propios tipos,
     * la herramienta menor queda aparte). Detecta ciclos entre básicos.
     */
    private function costoConcepto(PuConcepto $c, Collection $conceptos, array $costos, PuPresupuesto $p, array &$memo, array $camino): array
    {
        if (isset($memo[$c->id])) return $memo[$c->id];
        if (in_array($c->id, $camino, true)) {
            throw ValidationException::withMessages(['matriz' => "El básico {$c->clave} se usa a sí mismo (directa o indirectamente)."]);
        }
        $camino[] = $c->id;
        $tipos = ['material' => 0, 'mano_obra' => 0, 'equipo' => 0, 'subcontrato' => 0, 'herramienta' => 0];
        $moPropia = 0;
        foreach ($c->matriz as $m) {
            $cant = $m->cantidad * (1 + $m->desperdicio / 100);
            if ($m->insumo_id && isset($costos[$m->insumo_id])) {
                $imp = $cant * $costos[$m->insumo_id]['costo'];
                $tipos[$costos[$m->insumo_id]['tipo']] += $imp;
                if ($costos[$m->insumo_id]['tipo'] === 'mano_obra') $moPropia += $imp;
            } elseif ($m->basico_id && $conceptos->has($m->basico_id)) {
                $b = $this->costoConcepto($conceptos[$m->basico_id], $conceptos, $costos, $p, $memo, $camino);
                foreach ($b['tipos'] as $t => $v) $tipos[$t] += $cant * $v;
            }
        }
        $tipos['herramienta'] += $moPropia * ($c->pct_herramienta ?? $p->pct_herramienta) / 100;

        return $memo[$c->id] = ['cd' => array_sum($tipos), 'tipos' => $tipos];
    }

    // ==================== ANÁLISIS, EXPLOSIÓN Y PROGRAMA ====================

    /** Análisis de un concepto renglón por renglón (para la pantalla y los formatos). */
    public function analisis(PuPresupuesto $p, PuConcepto $c, Collection $insumos, Collection $conceptos): array
    {
        $renglones = [];
        $mo = 0;
        foreach ($c->matriz as $m) {
            $cant = $m->cantidad * (1 + $m->desperdicio / 100);
            if ($m->insumo_id && ($i = $insumos->get($m->insumo_id))) {
                $imp = $cant * $i->costo_real;
                if ($i->tipo === 'mano_obra') $mo += $imp;
                $renglones[] = ['id' => $m->id, 'insumo_id' => $i->id, 'basico_id' => null, 'tipo' => $i->tipo, 'clave' => $i->clave, 'descripcion' => $i->descripcion,
                    'unidad' => $i->unidad, 'cantidad' => $m->cantidad, 'desperdicio' => $m->desperdicio, 'costo' => $i->costo_real, 'importe' => round($imp, 4),
                    'rendimiento' => in_array($i->tipo, ['mano_obra', 'equipo'], true) && $m->cantidad > 0 ? round(1 / $m->cantidad, 4) : null];
            } elseif ($m->basico_id && ($b = $conceptos->get($m->basico_id))) {
                $renglones[] = ['id' => $m->id, 'insumo_id' => null, 'basico_id' => $b->id, 'tipo' => 'basico', 'clave' => $b->clave, 'descripcion' => $b->descripcion,
                    'unidad' => $b->unidad, 'cantidad' => $m->cantidad, 'desperdicio' => $m->desperdicio, 'costo' => $b->costo_directo, 'importe' => round($cant * $b->costo_directo, 4), 'rendimiento' => null];
            }
        }
        $pct = $c->pct_herramienta ?? $p->pct_herramienta;
        return ['renglones' => $renglones, 'herramienta' => ['porcentaje' => $pct, 'base' => round($mo, 4), 'importe' => round($mo * $pct / 100, 4)],
            'sobrecosto' => $this->sobrecosto($p, (float) $c->costo_directo)];
    }

    /** Cantidades totales de cada insumo para ejecutar el catálogo (básicos incluidos). */
    public function explosion(PuPresupuesto $p, Collection $insumos, Collection $conceptos): array
    {
        $cant = [];
        $herramienta = 0;
        $expandir = function (PuConcepto $c, float $factor, int $nivel) use (&$expandir, &$cant, &$herramienta, $conceptos, $insumos, $p) {
            if ($nivel > 20) return;
            $mo = 0;
            foreach ($c->matriz as $m) {
                $q = $factor * $m->cantidad * (1 + $m->desperdicio / 100);
                if ($m->insumo_id && $insumos->has($m->insumo_id)) {
                    $cant[$m->insumo_id] = ($cant[$m->insumo_id] ?? 0) + $q;
                    if ($insumos[$m->insumo_id]->tipo === 'mano_obra') $mo += $q * $insumos[$m->insumo_id]->costo_real;
                } elseif ($m->basico_id && $conceptos->has($m->basico_id)) {
                    $expandir($conceptos[$m->basico_id], $q, $nivel + 1);
                }
            }
            $herramienta += $mo * ($c->pct_herramienta ?? $p->pct_herramienta) / 100;
        };
        foreach ($conceptos->where('es_basico', false) as $c) {
            if ($c->cantidad > 0) $expandir($c, (float) $c->cantidad, 0);
        }

        $filas = collect($cant)->map(function ($q, $id) use ($insumos) {
            $i = $insumos[$id];
            return ['insumo_id' => $id, 'tipo' => $i->tipo, 'clave' => $i->clave, 'descripcion' => $i->descripcion, 'unidad' => $i->unidad,
                'cantidad' => round($q, 4), 'costo' => $i->costo_real, 'importe' => round($q * $i->costo_real, 2)];
        })->sortBy([['tipo', 'asc'], ['clave', 'asc']])->values()->all();

        return ['filas' => $filas, 'herramienta' => round($herramienta, 2), 'total' => round(array_sum(array_column($filas, 'importe')) + $herramienta, 2)];
    }

    /** Duración de cada periodo y número de periodos según el plazo. */
    public function periodos(PuPresupuesto $p): array
    {
        $dias = ['semana' => 7, 'quincena' => 15, 'mes' => 30][$p->periodo_programa] ?? 30;
        $n = $p->plazo_dias ? max(1, (int) ceil($p->plazo_dias / $dias)) : 0;
        $inicio = $p->fecha_inicio ? $p->fecha_inicio->copy() : null;
        $etiquetas = [];
        for ($k = 0; $k < $n; $k++) {
            $etiquetas[] = $inicio
                ? $inicio->copy()->addDays($k * $dias)->format('d/m/y') . ' – ' . $inicio->copy()->addDays(min(($k + 1) * $dias, $p->plazo_dias) - 1)->format('d/m/y')
                : ucfirst($p->periodo_programa) . ' ' . ($k + 1);
        }
        return ['n' => $n, 'dias' => $dias, 'etiquetas' => $etiquetas];
    }

    /** Programa de montos (a precio unitario) y de erogaciones por tipo de insumo (a costo directo). */
    public function programa(PuPresupuesto $p, Collection $conceptos): array
    {
        $per = $this->periodos($p);
        $n = $per['n'];
        $montos = array_fill(0, $n, 0.0);
        $tipos = array_fill_keys(['material', 'mano_obra', 'equipo', 'subcontrato', 'herramienta'], array_fill(0, $n, 0.0));
        $incompletos = [];
        foreach ($conceptos->where('es_basico', false) as $c) {
            $pcts = array_slice(array_pad(array_map('floatval', $c->programa ?? []), $n, 0), 0, $n);
            $suma = array_sum($pcts);
            if ($c->cantidad > 0 && abs($suma - 100) > 0.01) $incompletos[] = ['id' => $c->id, 'clave' => $c->clave, 'suma' => round($suma, 2)];
            foreach ($pcts as $k => $pct) {
                $montos[$k] += $c->cantidad * $c->precio_unitario * $pct / 100;
                foreach ($c->desglose ?? [] as $t => $v) {
                    if (isset($tipos[$t])) $tipos[$t][$k] += $c->cantidad * $v * $pct / 100;
                }
            }
        }
        $r = fn ($a) => array_map(fn ($v) => round($v, 2), $a);
        $acum = [];
        $s = 0;
        foreach ($montos as $m) { $s += $m; $acum[] = round($s, 2); }

        return ['periodos' => $per, 'montos' => $r($montos), 'acumulado' => $acum, 'por_tipo' => array_map($r, $tipos), 'incompletos' => $incompletos];
    }
}

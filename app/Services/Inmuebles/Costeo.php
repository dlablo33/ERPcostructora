<?php

namespace App\Services\Inmuebles;

use App\Models\Inmueble;
use App\Models\Prototipo;
use App\Services\Desarrollos\Obra;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Costo de cada inmueble = adquisición + costos propios (legales, impuestos, adeudos, mantenimiento…)
 * + su parte del costo de obra del proyecto al que pertenece.
 *
 * Costo de obra del proyecto (sin IVA): costos directos + costos indirectos + gastos de contratistas.
 * Cada renglón puede traer inmueble_id (se carga completo a ese inmueble) y destino_inm:
 *  - terreno / urbanizacion: se reparte por m² de terreno entre todos los inmuebles del proyecto;
 *  - vivienda: entre las casas (con m² de construcción) por m² construidos × avance de obra;
 *  - sin clasificar: como siempre, por m² de construcción si todos lo tienen, si no por m² de terreno,
 *    si no en partes iguales (una casa de remate suele ser el único inmueble de su proyecto: 100 %).
 */
class Costeo
{
    public const CAPAS = [
        'terreno' => 'Terreno', 'urbanizacion' => 'Urbanización y obras comunes', 'vivienda' => 'Construcción de vivienda', 'sin_clasificar' => 'Obra sin clasificar',
    ];

    /** Tablas de costo de obra del proyecto y su columna de importe (sin IVA). */
    public const TABLAS = ['costos_directos' => 'subtotal', 'costos_indirectos' => 'subtotal', 'gastos_contratista' => 'monto'];
    public const FECHAS = ['costos_directos' => 'fecha', 'costos_indirectos' => 'fecha', 'gastos_contratista' => 'fecha_gasto'];

    /** @return array<int, array{directos: float, indirectos: float, contratistas: float, total: float}> */
    public static function obraPorProyecto(array $proyectoIds, ?string $hasta = null): array
    {
        $res = [];
        foreach (self::renglones($proyectoIds, $hasta) as $id => $filas) {
            $t = fn ($tabla) => (float) collect($filas)->where('tabla', $tabla)->sum('monto');
            $d = $t('costos_directos'); $i = $t('costos_indirectos'); $c = $t('gastos_contratista');
            $res[$id] = ['directos' => $d, 'indirectos' => $i, 'contratistas' => $c, 'total' => $d + $i + $c];
        }
        return $res;
    }

    /** Sumas por proyecto, tabla, destino e inmueble. @return array<int, array<int, array{tabla:string, destino:string, inmueble_id:?int, monto:float}>> */
    public static function renglones(array $proyectoIds, ?string $hasta = null): array
    {
        $ids = array_values(array_unique(array_filter($proyectoIds)));
        $res = array_fill_keys($ids, []);
        if (!$ids) return [];
        foreach (self::TABLAS as $tabla => $campo) {
            $q = DB::table($tabla)->whereIn('proyecto_id', $ids)->whereNull('deleted_at')
                ->when($hasta, fn ($q) => $q->where(self::FECHAS[$tabla], '<=', $hasta))
                ->groupBy('proyecto_id', 'inmueble_id', 'destino_inm')
                ->selectRaw("proyecto_id, inmueble_id, destino_inm, coalesce(sum($campo), 0) as total")->get();
            foreach ($q as $r) {
                $res[$r->proyecto_id][] = ['tabla' => $tabla, 'destino' => isset(self::CAPAS[$r->destino_inm ?? '']) ? $r->destino_inm : 'sin_clasificar',
                    'inmueble_id' => $r->inmueble_id ? (int) $r->inmueble_id : null, 'monto' => (float) $r->total];
            }
        }
        return $res;
    }

    /**
     * Calcula el costeo de una colección de inmuebles (sin consultas por cada uno).
     * $hasta: fecha de corte (solo costos con fecha hasta ese día), para cierres contables.
     * @return array<int, array> por id de inmueble
     */
    public static function calcular(Collection $inmuebles, ?string $hasta = null): array
    {
        if ($inmuebles->isEmpty()) return [];
        $proyectoIds = $inmuebles->pluck('proyecto_id')->filter()->unique()->values()->all();
        $renglones = self::renglones($proyectoIds, $hasta);
        $obra = self::obraPorProyecto($proyectoIds, $hasta);

        // Todos los inmuebles de esos proyectos (no solo los filtrados) para repartir bien
        $hermanos = $proyectoIds ? Inmueble::whereIn('proyecto_id', $proyectoIds)->get(['id', 'proyecto_id', 'm2_terreno', 'm2_construccion'])->groupBy('proyecto_id') : collect();
        $avances = Obra::avances($hermanos->flatten()->filter(fn ($x) => $x->m2_construccion > 0)->pluck('id')->merge($inmuebles->pluck('id')));
        $asignado = [];   // [inmueble_id][capa] = monto
        $bases = [];      // [proyecto_id] = texto
        foreach ($proyectoIds as $pid) {
            [$asignado, $bases[$pid]] = self::repartir($renglones[$pid] ?? [], $hermanos[$pid] ?? collect(), $avances, $asignado);
        }

        $propios = DB::table('inmueble_costos')->whereIn('inmueble_id', $inmuebles->pluck('id'))->whereNull('deleted_at')
            ->when($hasta, fn ($q) => $q->where(fn ($q) => $q->whereNull('fecha')->orWhere('fecha', '<=', $hasta)))
            ->groupBy('inmueble_id', 'categoria')->selectRaw('inmueble_id, categoria, sum(monto) as total')->get()->groupBy('inmueble_id');
        $prototipos = Prototipo::withTrashed()->whereIn('id', $inmuebles->pluck('prototipo_id')->filter()->unique())->get()->keyBy('id');

        $res = [];
        foreach ($inmuebles as $inm) {
            $obraProyecto = $obra[$inm->proyecto_id]['total'] ?? 0.0;
            $capas = array_map(fn ($v) => round($v, 2), $asignado[$inm->id] ?? []);
            $obraAsignada = round(array_sum($capas), 2);
            $porCategoria = collect($propios[$inm->id] ?? [])->mapWithKeys(fn ($r) => [$r->categoria => (float) $r->total])->all();
            $costosPropios = array_sum($porCategoria);
            $adquisicion = !$hasta || !$inm->fecha_adquisicion || $inm->fecha_adquisicion->toDateString() <= $hasta ? (float) $inm->costo_adquisicion : 0.0;
            $total = $adquisicion + $costosPropios + $obraAsignada;
            $precio = (float) ($inm->precio_venta ?: $inm->precio_lista);
            $proto = $prototipos[$inm->prototipo_id] ?? null;

            $res[$inm->id] = [
                'adquisicion' => $adquisicion,
                'propios' => $costosPropios,
                'por_categoria' => $porCategoria,
                'obra_proyecto' => $obraProyecto,
                'obra_detalle' => $obra[$inm->proyecto_id] ?? null,
                'factor' => $obraProyecto > 0 ? round($obraAsignada / $obraProyecto, 6) : 0.0,
                'base_reparto' => $inm->proyecto_id ? ($bases[$inm->proyecto_id] ?? '') : 'sin proyecto',
                'capas' => $capas,
                'obra' => $obraAsignada,
                'avance' => $avances[$inm->id]['total'] ?? 0.0,
                'presupuesto_vivienda' => $proto ? round($proto->costo_m2 * ($inm->m2_construccion ?: $proto->m2_construccion), 2) : null,
                'total' => round($total, 2),
                'precio' => $precio,
                'utilidad' => $precio ? round($precio - $total, 2) : null,
                'margen' => $precio > 0 ? round(($precio - $total) / $precio * 100, 1) : null,
                'costo_m2' => $inm->m2_construccion > 0 ? round($total / $inm->m2_construccion, 2) : null,
            ];
        }
        return $res;
    }

    /** Reparte los renglones de un proyecto entre sus inmuebles. @return array{0: array, 1: string} */
    private static function repartir(array $renglones, Collection $grupo, array $avances, array $asignado): array
    {
        if ($grupo->isEmpty()) return [$asignado, 'sin inmuebles'];
        $ids = $grupo->pluck('id')->all();
        $usadas = [];
        foreach ($renglones as $r) {
            $capa = $r['destino'];
            if ($r['inmueble_id'] && in_array($r['inmueble_id'], $ids, true)) {
                $asignado[$r['inmueble_id']][$capa] = ($asignado[$r['inmueble_id']][$capa] ?? 0) + $r['monto'];
                $usadas['directo'] = 'lo asignado a cada inmueble completo';
                continue;
            }
            [$pesos, $base] = match ($capa) {
                'terreno', 'urbanizacion' => self::pesos($grupo, 'm2_terreno', 'm² de terreno'),
                'vivienda' => self::pesosVivienda($grupo, $avances),
                default => self::factores($grupo),
            };
            $usadas[$capa] = self::CAPAS[$capa] . ' por ' . $base;
            foreach ($pesos as $id => $f) {
                $asignado[$id][$capa] = ($asignado[$id][$capa] ?? 0) + $r['monto'] * $f;
            }
        }
        if (count($usadas) === 1 && isset($usadas['sin_clasificar'])) {
            return [$asignado, preg_replace('/^Obra sin clasificar por /', '', $usadas['sin_clasificar'])];
        }
        return [$asignado, $usadas ? implode('; ', $usadas) : 'sin obra registrada'];
    }

    /** @return array{0: array<int, float>, 1: string} */
    private static function pesos(Collection $grupo, string $campo, string $nombre): array
    {
        $n = max(1, $grupo->count());
        if ($grupo->every(fn ($x) => (float) $x->$campo > 0)) {
            $suma = $grupo->sum(fn ($x) => (float) $x->$campo);
            return [$grupo->mapWithKeys(fn ($x) => [$x->id => (float) $x->$campo / $suma])->all(), $nombre];
        }
        return [$grupo->mapWithKeys(fn ($x) => [$x->id => 1 / $n])->all(), $n === 1 ? 'único inmueble del proyecto' : "partes iguales entre $n inmuebles"];
    }

    /** Vivienda: solo entre casas, por m² construidos × avance de obra (si nadie tiene avance, solo por m²). */
    private static function pesosVivienda(Collection $grupo, array $avances): array
    {
        $casas = $grupo->filter(fn ($x) => (float) $x->m2_construccion > 0);
        if ($casas->isEmpty()) return self::factores($grupo);
        $conAvance = $casas->sum(fn ($x) => (float) $x->m2_construccion * ($avances[$x->id]['total'] ?? 0) / 100);
        if ($conAvance > 0) {
            return [$casas->mapWithKeys(fn ($x) => [$x->id => (float) $x->m2_construccion * ($avances[$x->id]['total'] ?? 0) / 100 / $conAvance])->all(),
                'm² construidos × avance de obra'];
        }
        $suma = $casas->sum(fn ($x) => (float) $x->m2_construccion);
        return [$casas->mapWithKeys(fn ($x) => [$x->id => (float) $x->m2_construccion / $suma])->all(), 'm² de construcción de las casas'];
    }

    /** Reparto clásico (obra sin clasificar). */
    private static function factores(Collection $grupo): array
    {
        if ($grupo->every(fn ($x) => (float) $x->m2_construccion > 0)) return self::pesos($grupo, 'm2_construccion', 'm² de construcción');
        return self::pesos($grupo, 'm2_terreno', 'm² de terreno');
    }

    public static function uno(Inmueble $inm): array
    {
        return self::calcular(collect([$inm]))[$inm->id];
    }
}

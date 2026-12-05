<?php

namespace App\Services\Inmuebles;

use App\Models\Inmueble;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Costo de cada inmueble = adquisición + costos propios (legales, impuestos, adeudos, mantenimiento…)
 * + su parte del costo de obra del proyecto al que pertenece.
 *
 * Costo de obra del proyecto (sin IVA): costos directos + costos indirectos + gastos de contratistas.
 * Se reparte entre los inmuebles del proyecto por m² de construcción (si todos lo tienen), si no por m²
 * de terreno, y si no en partes iguales. Una casa de remate suele ser el único inmueble de su proyecto
 * de remodelación, así que recibe el 100 %.
 */
class Costeo
{
    /** @return array<int, array{directos: float, indirectos: float, contratistas: float, total: float}> */
    public static function obraPorProyecto(array $proyectoIds): array
    {
        $ids = array_values(array_unique(array_filter($proyectoIds)));
        if (!$ids) return [];
        $suma = fn (string $tabla, string $campo) => DB::table($tabla)->whereIn('proyecto_id', $ids)->whereNull('deleted_at')
            ->groupBy('proyecto_id')->selectRaw("proyecto_id, coalesce(sum($campo), 0) as total")->pluck('total', 'proyecto_id');
        $directos = $suma('costos_directos', 'subtotal');
        $indirectos = $suma('costos_indirectos', 'subtotal');
        $contratistas = $suma('gastos_contratista', 'monto');

        $res = [];
        foreach ($ids as $id) {
            $d = (float) ($directos[$id] ?? 0); $i = (float) ($indirectos[$id] ?? 0); $c = (float) ($contratistas[$id] ?? 0);
            $res[$id] = ['directos' => $d, 'indirectos' => $i, 'contratistas' => $c, 'total' => $d + $i + $c];
        }
        return $res;
    }

    /**
     * Calcula el costeo de una colección de inmuebles (sin consultas por cada uno).
     * @return array<int, array> por id de inmueble
     */
    public static function calcular(Collection $inmuebles): array
    {
        if ($inmuebles->isEmpty()) return [];
        $proyectoIds = $inmuebles->pluck('proyecto_id')->filter()->unique()->values()->all();
        $obra = self::obraPorProyecto($proyectoIds);

        // Todos los inmuebles de esos proyectos (no solo los filtrados) para repartir bien
        $hermanos = $proyectoIds ? Inmueble::whereIn('proyecto_id', $proyectoIds)->get(['id', 'proyecto_id', 'm2_terreno', 'm2_construccion'])->groupBy('proyecto_id') : collect();
        $propios = DB::table('inmueble_costos')->whereIn('inmueble_id', $inmuebles->pluck('id'))->whereNull('deleted_at')
            ->groupBy('inmueble_id', 'categoria')->selectRaw('inmueble_id, categoria, sum(monto) as total')->get()->groupBy('inmueble_id');

        $res = [];
        foreach ($inmuebles as $inm) {
            $factor = 0.0; $base = 'sin proyecto';
            if ($inm->proyecto_id) {
                [$factor, $base] = self::factor($inm, $hermanos[$inm->proyecto_id] ?? collect([$inm]));
            }
            $obraProyecto = $obra[$inm->proyecto_id]['total'] ?? 0.0;
            $porCategoria = collect($propios[$inm->id] ?? [])->mapWithKeys(fn ($r) => [$r->categoria => (float) $r->total])->all();
            $costosPropios = array_sum($porCategoria);
            $obraAsignada = round($obraProyecto * $factor, 2);
            $total = (float) $inm->costo_adquisicion + $costosPropios + $obraAsignada;
            $precio = (float) ($inm->precio_venta ?: $inm->precio_lista);

            $res[$inm->id] = [
                'adquisicion' => (float) $inm->costo_adquisicion,
                'propios' => $costosPropios,
                'por_categoria' => $porCategoria,
                'obra_proyecto' => $obraProyecto,
                'obra_detalle' => $obra[$inm->proyecto_id] ?? null,
                'factor' => $factor,
                'base_reparto' => $base,
                'obra' => $obraAsignada,
                'total' => round($total, 2),
                'precio' => $precio,
                'utilidad' => $precio ? round($precio - $total, 2) : null,
                'margen' => $precio > 0 ? round(($precio - $total) / $precio * 100, 1) : null,
                'costo_m2' => $inm->m2_construccion > 0 ? round($total / $inm->m2_construccion, 2) : null,
            ];
        }
        return $res;
    }

    public static function uno(Inmueble $inm): array
    {
        return self::calcular(collect([$inm]))[$inm->id];
    }

    /** @return array{0: float, 1: string} parte del proyecto que le toca al inmueble y con qué base */
    private static function factor(Inmueble $inm, Collection $grupo): array
    {
        $n = max(1, $grupo->count());
        foreach (['m2_construccion' => 'm² de construcción', 'm2_terreno' => 'm² de terreno'] as $campo => $nombre) {
            if ($grupo->every(fn ($x) => (float) $x->$campo > 0)) {
                $suma = $grupo->sum(fn ($x) => (float) $x->$campo);
                return [$suma > 0 ? (float) $inm->$campo / $suma : 1 / $n, $nombre];
            }
        }
        return [1 / $n, $n === 1 ? 'único inmueble del proyecto' : "partes iguales entre $n inmuebles"];
    }
}

<?php

namespace App\Services\Desarrollos;

use App\Models\Inmueble;
use App\Models\ObraAvance;
use App\Models\Prototipo;
use App\Services\Notificaciones\Notificador;
use App\Services\Remates\Embudo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Construcción por vivienda: avance por etapas ponderadas, prototipos asignados a lotes y cambio de estatus
 * del inmueble (disponible → en obra al empezar, en obra → disponible al terminar; si ya está apartado o
 * vendido conserva su estatus de venta).
 */
class Obra
{
    /** Etapas de obra de una vivienda y su peso en el avance total (suman 100). */
    public const ETAPAS = [
        'cimentacion' => ['nombre' => 'Cimentación', 'peso' => 15],
        'estructura' => ['nombre' => 'Muros y estructura', 'peso' => 25],
        'losas' => ['nombre' => 'Losas y azotea', 'peso' => 15],
        'instalaciones' => ['nombre' => 'Instalaciones', 'peso' => 15],
        'acabados' => ['nombre' => 'Acabados', 'peso' => 20],
        'exteriores' => ['nombre' => 'Exteriores y limpieza', 'peso' => 10],
    ];

    /** Estatus del inmueble en que ya no se cambia el prototipo (la casa se vendió con él). */
    private const VENDIDO = ['vendido', 'escriturado', 'entregado'];

    /**
     * Avance de varios inmuebles en una consulta.
     * @return array<int, array{total: float, etapas: array<string, float>, actualizado: ?string}>
     */
    public static function avances(Collection|array $ids): array
    {
        $ids = collect($ids)->filter()->unique()->values();
        if ($ids->isEmpty()) return [];
        $filas = ObraAvance::whereIn('inmueble_id', $ids)->get()->groupBy('inmueble_id');
        $res = [];
        foreach ($ids as $id) {
            $etapas = array_fill_keys(array_keys(self::ETAPAS), 0.0);
            $ultimo = null;
            foreach ($filas[$id] ?? [] as $f) {
                if (isset($etapas[$f->etapa])) $etapas[$f->etapa] = (float) $f->porcentaje;
                if ($f->porcentaje > 0 && (!$ultimo || $f->updated_at > $ultimo)) $ultimo = $f->updated_at;
            }
            $res[$id] = ['total' => self::total($etapas), 'etapas' => $etapas, 'actualizado' => $ultimo?->toDateTimeString()];
        }
        return $res;
    }

    public static function total(array $etapas): float
    {
        $t = 0;
        foreach (self::ETAPAS as $k => $e) $t += min(100, max(0, (float) ($etapas[$k] ?? 0))) * $e['peso'] / 100;
        return round($t, 1);
    }

    /**
     * Registra el avance de una o varias etapas de varias viviendas.
     * $etapas = ['cimentacion' => 100, 'estructura' => 40, ...] (solo las que cambian).
     * @return array{actualizados: int, terminadas: string[]}
     */
    public static function registrar(array $inmuebleIds, array $etapas, ?string $fecha = null): array
    {
        $etapas = array_intersect_key($etapas, self::ETAPAS);
        if (!$etapas) throw ValidationException::withMessages(['etapas' => 'Indica al menos una etapa.']);
        foreach ($etapas as $k => $p) {
            if (!is_numeric($p) || $p < 0 || $p > 100) throw ValidationException::withMessages(['etapas' => self::ETAPAS[$k]['nombre'] . ': el avance va de 0 a 100 %.']);
        }
        $fecha = $fecha ?: now()->toDateString();
        $terminadas = [];
        $n = 0;

        DB::transaction(function () use ($inmuebleIds, $etapas, $fecha, &$terminadas, &$n) {
            $inmuebles = Inmueble::whereIn('id', $inmuebleIds)->lockForUpdate()->get();
            foreach ($inmuebles as $inm) {
                if (!$inm->prototipo_id && !$inm->m2_construccion) {
                    throw ValidationException::withMessages(['inmuebles' => "{$inm->clave} es un lote sin vivienda: asígnale un prototipo antes de registrar obra."]);
                }
                $antes = self::avances([$inm->id])[$inm->id];
                foreach ($etapas as $k => $p) {
                    $fila = ObraAvance::firstOrNew(['inmueble_id' => $inm->id, 'etapa' => $k]);
                    if ((float) $fila->porcentaje === (float) $p && $fila->exists) continue;
                    $fila->fill([
                        'porcentaje' => $p, 'updated_by' => auth()->id(),
                        'fecha_inicio' => $p > 0 ? ($fila->fecha_inicio ?? $fecha) : null,
                        'fecha_fin' => $p >= 100 ? ($fila->fecha_fin ?? $fecha) : null,
                    ])->save();
                }
                $despues = self::avances([$inm->id])[$inm->id];
                if ($despues['total'] == $antes['total']) continue;
                $n++;
                $cambios = [];
                if ($despues['total'] > 0 && !$inm->obra_inicio) $cambios['obra_inicio'] = $fecha;
                if ($despues['total'] >= 100 && !$inm->obra_terminada) $cambios['obra_terminada'] = $fecha;
                if ($despues['total'] < 100 && $inm->obra_terminada) $cambios['obra_terminada'] = null;
                $de = $inm->estatus;
                if ($despues['total'] > 0 && $despues['total'] < 100 && $inm->estatus === 'disponible') $cambios['estatus'] = 'en_obra';
                if ($despues['total'] >= 100 && $inm->estatus === 'en_obra') $cambios['estatus'] = 'disponible';
                if ($cambios) $inm->update($cambios + ['updated_by' => auth()->id()]);
                $inm->registrar(isset($cambios['estatus']) ? 'estatus' : 'obra', 'Avance de obra: ' . self::num($antes['total']) . '% → ' . self::num($despues['total']) . '%.',
                    isset($cambios['estatus']) ? $de : null, $cambios['estatus'] ?? null);
                if (isset($cambios['estatus'])) Embudo::desdeInmueble($inm);
                if ($despues['total'] >= 100 && $antes['total'] < 100) $terminadas[] = $inm;
            }
        });

        foreach ($terminadas as $inm) {
            Notificador::disparar('desarrollo.vivienda_terminada', [
                'vars' => ['inmueble' => $inm->nombre ?: $inm->clave, 'desarrollo' => $inm->proyecto?->nombre ?? '', 'estatus' => Inmueble::ESTATUS[$inm->estatus]['nombre'] ?? $inm->estatus],
                'url' => "/inmuebles/{$inm->id}", 'involucrados' => [$inm->responsable_id, $inm->proyecto?->responsable_id],
            ]);
        }
        return ['actualizados' => $n, 'terminadas' => array_map(fn ($i) => $i->clave, $terminadas)];
    }

    /**
     * Asigna (o quita, con null) un prototipo a varios lotes: copia superficie y distribución y, si se pide,
     * pone el precio base del prototipo como precio de lista.
     */
    public static function asignarPrototipo(int $proyectoId, array $inmuebleIds, ?int $prototipoId, bool $aplicarPrecio = false): int
    {
        $proto = $prototipoId ? Prototipo::where('proyecto_id', $proyectoId)->findOrFail($prototipoId) : null;
        return DB::transaction(function () use ($proyectoId, $inmuebleIds, $proto, $aplicarPrecio) {
            $inmuebles = Inmueble::where('proyecto_id', $proyectoId)->whereIn('id', $inmuebleIds)->lockForUpdate()->get();
            if ($inmuebles->count() !== count(array_unique($inmuebleIds))) {
                throw ValidationException::withMessages(['inmuebles' => 'Algunos inmuebles no son de este desarrollo.']);
            }
            $avances = self::avances($inmuebles->pluck('id'));
            foreach ($inmuebles as $inm) {
                if ((int) $inm->prototipo_id === (int) $proto?->id) continue;
                if (in_array($inm->estatus, self::VENDIDO, true)) {
                    throw ValidationException::withMessages(['inmuebles' => "{$inm->clave} ya está vendido con su prototipo: no se cambia."]);
                }
                if ($avances[$inm->id]['total'] > 0) {
                    throw ValidationException::withMessages(['inmuebles' => "{$inm->clave} ya tiene obra ({$avances[$inm->id]['total']}%): no se cambia el prototipo."]);
                }
                if ($proto && $proto->m2_terreno_min && $inm->m2_terreno && $inm->m2_terreno < $proto->m2_terreno_min) {
                    throw ValidationException::withMessages(['inmuebles' => "{$inm->clave} tiene {$inm->m2_terreno} m² y el prototipo {$proto->nombre} pide al menos {$proto->m2_terreno_min} m² de terreno."]);
                }
                $cambios = $proto
                    ? ['prototipo_id' => $proto->id, 'prototipo' => $proto->nombre, 'tipo' => 'casa', 'm2_construccion' => $proto->m2_construccion,
                        'recamaras' => $proto->recamaras, 'banos' => $proto->banos, 'niveles' => $proto->niveles, 'estacionamientos' => $proto->estacionamientos]
                    : ['prototipo_id' => null, 'prototipo' => null, 'tipo' => 'lote', 'm2_construccion' => null, 'recamaras' => null, 'banos' => null,
                        'niveles' => null, 'estacionamientos' => null];
                if ($aplicarPrecio && $proto?->precio_base && !in_array($inm->estatus, ['apartado'], true)) $cambios['precio_lista'] = $proto->precio_base;
                $inm->update($cambios + ['updated_by' => auth()->id()]);
                $inm->registrar('prototipo', $proto ? "Prototipo {$proto->nombre} asignado." : 'Se quitó el prototipo: queda como lote.');
            }
            return $inmuebles->count();
        });
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }
}

<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Aplica en la consulta las condiciones del botón "Crear filtro" (public/js/erp-filter-builder.js)
 * para listados paginados en el servidor.
 *
 *   FiltroAvanzado::aplicar($query, $request->input('filtro_avanzado'), [
 *       'folio' => ['columna' => 'presupuesto_mensual_id', 'tipo' => 'number'],
 *       'observaciones' => ['columna' => 'observaciones'],          // texto por defecto
 *       'fecha' => ['columna' => 'fecha_pago', 'tipo' => 'date'],
 *   ]);
 *
 * $filtro es el JSON {"modo":"y"|"o","condiciones":[{"campo","op","valor","valor2"}]}.
 * Solo se usan los campos de la lista blanca, así el usuario no puede filtrar por columnas arbitrarias.
 */
class FiltroAvanzado
{
    public static function aplicar(EloquentBuilder|QueryBuilder $query, mixed $filtro, array $campos): void
    {
        if (is_string($filtro)) {
            $filtro = json_decode($filtro, true);
        }
        if (!is_array($filtro) || empty($filtro['condiciones']) || !is_array($filtro['condiciones'])) {
            return;
        }

        $condiciones = array_filter($filtro['condiciones'], fn ($c) => is_array($c) && isset($c['campo'], $c['op'], $campos[$c['campo']]));
        if (!$condiciones) {
            return;
        }
        $boolean = ($filtro['modo'] ?? 'y') === 'o' ? 'or' : 'and';

        $query->where(function ($q) use ($condiciones, $campos, $boolean) {
            foreach ($condiciones as $c) {
                $def = $campos[$c['campo']];
                $q->where(fn ($w) => self::condicion($w, $def['columna'], $def['tipo'] ?? 'text', $c), null, null, $boolean);
            }
        });
    }

    private static function condicion($q, string $columna, string $tipo, array $c): void
    {
        $op = (string) $c['op'];
        $valor = isset($c['valor']) ? trim((string) $c['valor']) : '';
        $valor2 = isset($c['valor2']) ? trim((string) $c['valor2']) : '';

        if ($op === 'vacio' || $op === 'no_vacio') {
            $vacio = fn ($w) => $tipo === 'text' || $tipo === 'select'
                ? $w->whereNull($columna)->orWhereRaw("TRIM(CAST({$q->getGrammar()->wrap($columna)} AS TEXT)) = ''")
                : $w->whereNull($columna);
            $op === 'vacio' ? $q->where($vacio) : $q->whereNot($vacio);
            return;
        }

        if ($tipo === 'number' || $tipo === 'date') {
            $conv = $tipo === 'number'
                ? fn ($v) => is_numeric($limpio = preg_replace('/[^0-9.\-]/', '', $v)) ? (float) $limpio : null
                : fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
            $a = $conv($valor);
            $b = $conv($valor2);
            $col = $tipo === 'date' ? DB::raw('DATE(' . $q->getGrammar()->wrap($columna) . ')') : $columna;

            if ($op === 'entre') {
                if ($a !== null) $q->where($col, '>=', $a);
                if ($b !== null) $q->where($col, '<=', $b);
                return;
            }
            $sql = ['eq' => '=', 'ne' => '<>', 'gt' => '>', 'ge' => '>=', 'lt' => '<', 'le' => '<='][$op] ?? null;
            if ($sql && $a !== null) {
                $q->where($col, $sql, $a);
            }
            return;
        }

        // Texto / lista: sin distinguir mayúsculas.
        $texto = DB::raw('LOWER(CAST(' . $q->getGrammar()->wrap($columna) . ' AS TEXT))');
        $v = mb_strtolower($valor);
        $like = fn ($patron) => str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $patron);
        match ($op) {
            'contiene' => $v === '' ?: $q->where($texto, 'like', '%' . $like($v) . '%'),
            'no_contiene' => $v === '' ?: $q->where(fn ($w) => $w->whereNull($columna)->orWhere($texto, 'not like', '%' . $like($v) . '%')),
            'empieza' => $v === '' ?: $q->where($texto, 'like', $like($v) . '%'),
            'termina' => $v === '' ?: $q->where($texto, 'like', '%' . $like($v)),
            'igual' => $q->where($texto, '=', $v),
            'distinto' => $q->where(fn ($w) => $w->whereNull($columna)->orWhere($texto, '<>', $v)),
            default => null,
        };
    }
}

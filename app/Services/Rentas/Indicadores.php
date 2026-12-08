<?php

namespace App\Services\Rentas;

use App\Models\Arrendamiento;
use App\Models\Inmueble;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tablero de rentas: ocupación, renta vigente, devengado contra cobrado, cartera y su antigüedad, depósitos en
 * custodia, rentabilidad por inmueble (ingreso neto contra su costo), vencimientos y ajustes de INPC pendientes.
 * Los ingresos van sin IVA y sin depósitos en garantía.
 */
class Indicadores
{
    public static function calcular(int $anio): array
    {
        $ini = Carbon::create($anio, 1, 1)->toDateString();
        $fin = Carbon::create($anio, 12, 31)->toDateString();
        $hoy = today()->toDateString();
        $corte = min($fin, $hoy);

        $contratos = Arrendamiento::with(['inmueble', 'inquilino:id,nombre'])->whereIn('estatus', ['vigente', 'terminado'])->get();
        $vigentes = $contratos->where('estatus', 'vigente');
        $unidades = Inmueble::whereIn('estatus', ['en_renta', 'rentado'])->orWhereIn('id', $vigentes->pluck('inmueble_id'))->orderBy('clave')->get();

        // Devengado (cargos que vencen) y cobrado (aplicaciones) por mes, sin IVA ni depósitos
        $devengado = DB::table('arrendamiento_cargos')->whereIn('arrendamiento_id', $contratos->pluck('id'))->whereNull('cancelado_at')->where('tipo', '!=', 'deposito')
            ->whereBetween('fecha_vencimiento', [$ini, $fin])->selectRaw("to_char(fecha_vencimiento, 'MM') as mes, sum(total - iva) as base, sum(total) as total")
            ->groupBy('mes')->get()->keyBy('mes');
        $cobrado = DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as k', 'k.id', '=', 'ap.cobro_id')->join('arrendamiento_cargos as c', 'c.id', '=', 'ap.cargo_id')
            ->whereNull('k.anulado_at')->where('c.tipo', '!=', 'deposito')->where('c.total', '>', 0)->whereBetween('k.fecha', [$ini, $fin])
            ->selectRaw("to_char(k.fecha, 'MM') as mes, sum(ap.monto * (c.total - c.iva) / c.total) as base")->groupBy('mes')->pluck('base', 'mes');
        $cobradoInm = DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as k', 'k.id', '=', 'ap.cobro_id')->join('arrendamiento_cargos as c', 'c.id', '=', 'ap.cargo_id')
            ->join('arrendamientos as a', 'a.id', '=', 'c.arrendamiento_id')
            ->whereNull('k.anulado_at')->where('c.tipo', '!=', 'deposito')->where('c.total', '>', 0)->whereBetween('k.fecha', [$ini, $fin])
            ->groupBy('a.inmueble_id')->selectRaw('a.inmueble_id, sum(ap.monto * (c.total - c.iva) / c.total) as base')->pluck('base', 'inmueble_id');
        $gastosInm = DB::table('arrendamiento_gastos')->whereNull('deleted_at')->whereBetween('fecha', [$ini, $fin])->groupBy('inmueble_id')
            ->selectRaw('inmueble_id, sum(monto) as monto')->pluck('monto', 'inmueble_id');
        // Eficiencia: de lo que venció en el año (hasta hoy), cuánto está pagado
        $vencidoAnio = DB::table('arrendamiento_cargos as c')->whereIn('c.arrendamiento_id', $contratos->pluck('id'))->whereNull('c.cancelado_at')->where('c.tipo', '!=', 'deposito')
            ->whereBetween('c.fecha_vencimiento', [$ini, $corte])
            ->selectRaw('sum(c.total) as total, sum((select coalesce(sum(ap.monto), 0) from arrendamiento_aplicaciones ap join arrendamiento_cobros k on k.id = ap.cobro_id where ap.cargo_id = c.id and k.anulado_at is null)) as pagado')->first();

        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $k = str_pad($m, 2, '0', STR_PAD_LEFT);
            $finMes = Carbon::create($anio, $m, 1)->endOfMonth()->toDateString();
            $ocupadas = Carbon::create($anio, $m, 1)->toDateString() <= $hoy
                ? $contratos->filter(fn ($a) => self::cubre($a, min($finMes, $hoy)))->pluck('inmueble_id')->unique()->count() : null;
            $meses[] = ['mes' => "$anio-$k", 'devengado' => round((float) ($devengado[$k]->base ?? 0), 2), 'cobrado' => round((float) ($cobrado[$k] ?? 0), 2), 'ocupadas' => $ocupadas];
        }

        // Cartera y depósitos
        $antiguedad = ['1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, '90_mas' => 0.0];
        $saldo = 0.0; $vencido = 0.0; $custodia = 0.0;
        $ec = [];
        foreach ($contratos as $a) {
            $e = Cobranza::estadoCuenta($a);
            $ec[$a->id] = $e;
            $saldo += $e['totales']['exigible'];
            $vencido += $e['totales']['vencido'];
            foreach ($e['antiguedad'] as $k => $v) $antiguedad[$k] = round($antiguedad[$k] + $v, 2);
            $custodia += max(0, $e['totales']['deposito_recibido'] - (float) $a->deposito_aplicado - (float) $a->deposito_devuelto);
        }

        // Activos fijos (costo y valor en libros) para el rendimiento
        $activos = collect(Contabilidad::activosFijos($hoy))->keyBy('id');

        // Por inmueble
        $filas = [];
        $rentaMensual = 0.0; $vacanteLista = 0.0;
        foreach ($unidades as $i) {
            $a = $vigentes->firstWhere('inmueble_id', $i->id);
            $v = $a ? (Contrato::calcular($a)['vigente'] ?? null) : null;
            $mensual = $v ? round($v['total'] - $v['iva'], 2) : 0.0;
            $rentaMensual += $mensual;
            if (!$a) $vacanteLista += (float) $i->renta_lista;
            $ingresos = round((float) ($cobradoInm[$i->id] ?? 0), 2);
            $gastos = round((float) ($gastosInm[$i->id] ?? 0), 2);
            $af = $activos[$i->id] ?? null;
            $costo = $af['costo'] ?? (float) (\App\Services\Inmuebles\Costeo::uno($i)['total'] ?? 0);
            $mesesAnio = self::mesesTranscurridos($anio);
            $filas[] = [
                'id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'uso' => $a->uso ?? $i->uso_renta, 'ocupado' => (bool) $a,
                'contrato' => $a ? ['id' => $a->id, 'folio' => $a->folio, 'inquilino' => $a->inquilino?->nombre, 'fin' => $a->fecha_fin?->toDateString(),
                    'dias' => $a->fecha_fin ? (int) today()->diffInDays($a->fecha_fin, false) : null] : null,
                'renta' => $mensual, 'renta_lista' => (float) $i->renta_lista, 'ingresos' => $ingresos, 'gastos' => $gastos, 'neto' => round($ingresos - $gastos, 2),
                'costo' => round($costo, 2), 'valor_libros' => $af['valor_libros'] ?? null, 'depreciacion' => $af['depreciacion'] ?? null,
                'rendimiento' => $costo > 0 && $mesesAnio > 0 ? round(($ingresos - $gastos) / $mesesAnio * 12 / $costo * 100, 2) : null,
                'rendimiento_bruto' => $costo > 0 && $mensual > 0 ? round($mensual * 12 / $costo * 100, 2) : null,
                'saldo' => $a ? $ec[$a->id]['totales']['exigible'] : 0.0,
            ];
        }

        $ingresosAnio = round(array_sum(array_column($meses, 'cobrado')), 2);
        $gastosAnio = round((float) DB::table('arrendamiento_gastos')->whereNull('deleted_at')->whereBetween('fecha', [$ini, $fin])->sum('monto'), 2);
        $costoTotal = round(collect($filas)->sum('costo'), 2);
        $mesesAnio = self::mesesTranscurridos($anio);
        $ocupadas = collect($filas)->where('ocupado', true)->count();

        return [
            'anio' => $anio,
            'kpis' => [
                'unidades' => count($filas), 'ocupadas' => $ocupadas, 'ocupacion' => count($filas) ? round($ocupadas / count($filas) * 100, 1) : null,
                'renta_mensual' => round($rentaMensual, 2), 'vacante_lista' => round($vacanteLista, 2),
                'devengado' => round(array_sum(array_column($meses, 'devengado')), 2), 'cobrado' => $ingresosAnio, 'gastos' => $gastosAnio,
                'neto' => round($ingresosAnio - $gastosAnio, 2),
                'eficiencia' => ($vencidoAnio->total ?? 0) > 0 ? round(min(1, $vencidoAnio->pagado / $vencidoAnio->total) * 100, 1) : null,
                'por_cobrar' => round($saldo, 2), 'vencido' => round($vencido, 2), 'custodia' => round($custodia, 2),
                'costo' => $costoTotal, 'valor_libros' => round($activos->sum('valor_libros'), 2), 'depreciacion' => round($activos->sum('depreciacion'), 2),
                'rendimiento' => $costoTotal > 0 && $mesesAnio > 0 ? round(($ingresosAnio - $gastosAnio) / $mesesAnio * 12 / $costoTotal * 100, 2) : null,
                'rendimiento_bruto' => $costoTotal > 0 ? round($rentaMensual * 12 / $costoTotal * 100, 2) : null,
            ],
            'meses' => $meses,
            'antiguedad' => $antiguedad,
            'inmuebles' => $filas,
            'vencimientos' => $vigentes->filter(fn ($a) => $a->fecha_fin && $a->fecha_fin->toDateString() <= today()->addDays(180)->toDateString())
                ->sortBy('fecha_fin')->map(fn ($a) => ['id' => $a->id, 'folio' => $a->folio, 'inmueble' => $a->inmueble?->clave, 'inquilino' => $a->inquilino?->nombre,
                    'fin' => $a->fecha_fin->toDateString(), 'dias' => (int) today()->diffInDays($a->fecha_fin, false), 'renovacion_automatica' => (bool) $a->renovacion_automatica])->values()->all(),
            'ajustes' => $vigentes->map(fn ($a) => ($s = Operacion::sugerenciaInpc($a)) && $s['dias'] <= 45
                ? ['id' => $a->id, 'folio' => $a->folio, 'inmueble' => $a->inmueble?->clave, 'fecha' => $s['fecha_aplica'], 'dias' => $s['dias'],
                    'falta_inpc' => $s['inpc_inicial'] === null || $s['inpc_final'] === null] : null)->filter()->sortBy('fecha')->values()->all(),
        ];
    }

    /** ¿El contrato tenía el inmueble ocupado en la fecha? */
    private static function cubre(Arrendamiento $a, string $fecha): bool
    {
        if (!$a->fecha_inicio || $a->fecha_inicio->toDateString() > $fecha) return false;
        $fin = $a->estatus === 'terminado' ? ($a->fecha_terminacion ?? $a->fecha_fin) : $a->fecha_fin;
        return !$fin || $fin->toDateString() >= $fecha || $a->estatus === 'vigente';
    }

    private static function mesesTranscurridos(int $anio): float
    {
        if ($anio < now()->year) return 12.0;
        if ($anio > now()->year) return 0.0;
        return round(today()->dayOfYear / (today()->isLeapYear() ? 366 : 365) * 12, 2);
    }
}

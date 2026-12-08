<?php

namespace App\Services\Inmuebles;

use App\Models\Inmueble;
use App\Models\Proyecto;
use App\Models\Prototipo;
use App\Models\Remate;
use App\Models\VentaInmueble;
use App\Services\Desarrollos\Obra;
use App\Services\Ventas\EstadoCuenta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Indicadores del negocio inmobiliario: inventario valuado, utilidad realizada, ROI de remates, tiempos y absorción. */
class Indicadores
{
    public static function calcular(int $anio): array
    {
        $proyectos = Proyecto::whereIn('modalidad', Contabilidad::MODALIDADES)->get(['id', 'codigo', 'nombre', 'modalidad'])->keyBy('id');
        $inmuebles = Inmueble::with('remate')->whereIn('proyecto_id', $proyectos->keys())->get();
        $costeo = Costeo::calcular($inmuebles);
        $ventas = VentaInmueble::with(['cobros', 'plan'])->whereIn('inmueble_id', $inmuebles->pluck('id'))->get();
        $activas = $ventas->where('estatus', '!=', 'cancelada')->keyBy('inmueble_id');
        $vende = fn ($i) => Inmueble::ESTATUS[$i->estatus]['vende'] ?? false;
        $fueraDeVenta = fn ($i) => $vende($i) || Inmueble::esRenta($i->estatus);   // rentados y en renta no son inventario para vender
        $costo = fn ($i) => round($costeo[$i->id]['total'] - ($costeo[$i->id]['por_categoria']['comision'] ?? 0), 2);

        // ---------------- Inventario valuado (lo que no se ha vendido)
        $porProyecto = [];
        foreach ($inmuebles->reject($fueraDeVenta)->groupBy('proyecto_id') as $pid => $grupo) {
            $p = $proyectos[$pid];
            $proceso = $grupo->filter(fn ($i) => Contabilidad::estado($i, $p, today()->toDateString()) === 'proceso');
            $valor = $grupo->sum(fn ($i) => (float) ($activas[$i->id]->precio_venta ?? $i->precio_lista));
            $porProyecto[] = [
                'id' => $pid, 'nombre' => $p->nombre, 'modalidad' => $p->modalidad,
                'url' => $p->modalidad === 'desarrollo_propio' ? route('desarrollos.show', $pid) : route('inmuebles.index'),
                'unidades' => $grupo->count(), 'proceso' => $proceso->count(), 'terminados' => $grupo->count() - $proceso->count(),
                'apartados' => $grupo->where('estatus', 'apartado')->count(),
                'costo_proceso' => round($proceso->sum($costo), 2), 'costo_terminado' => round($grupo->diff($proceso)->sum($costo), 2),
                'costo' => round($grupo->sum($costo), 2), 'valor' => round($valor, 2),
            ];
        }
        usort($porProyecto, fn ($a, $b) => $b['costo'] <=> $a['costo']);

        // ---------------- Ventas del año y utilidad realizada (escrituradas)
        $escrituradas = $ventas->filter(fn ($v) => in_array($v->estatus, ['escriturada', 'entregada'], true) && $v->fecha_escritura);
        $delAnio = $escrituradas->filter(fn ($v) => $v->fecha_escritura->year === $anio);
        $realizada = $delAnio->map(function ($v) use ($inmuebles, $costo) {
            $i = $inmuebles->firstWhere('id', $v->inmueble_id);
            $c = $costo($i);
            $util = $v->precio_venta - $c - (float) $v->comision_monto;
            return ['folio' => $v->folio, 'inmueble' => $i->nombre ?: $i->clave, 'proyecto_id' => $i->proyecto_id, 'fecha' => $v->fecha_escritura->toDateString(),
                'precio' => (float) $v->precio_venta, 'costo' => $c, 'comision' => (float) $v->comision_monto, 'utilidad' => round($util, 2),
                'margen' => $v->precio_venta > 0 ? round($util / $v->precio_venta * 100, 1) : null, 'url' => route('inmobiliaria.ventas.show', $v->id)];
        })->values();
        $firmadasAnio = $ventas->filter(fn ($v) => $v->estatus !== 'cancelada' && $v->fecha_contrato && $v->fecha_contrato->year === $anio);
        $cobradoAnio = $ventas->flatMap->cobros->filter(fn ($c) => !$c->anulado_at && $c->fecha->year === $anio)->sum('monto');
        $cartera = ['por_cobrar' => 0, 'vencido' => 0];
        foreach ($ventas->whereIn('estatus', ['apartado', 'contrato', 'escriturada', 'entregada']) as $v) {
            $ec = EstadoCuenta::calcular($v);
            $cartera['por_cobrar'] += $ec['saldo'];
            $cartera['vencido'] += $ec['vencido'];
        }

        // ---------------- Remates: inversión, ROI y días de ciclo
        $remates = Remate::whereNotNull('inmueble_id')->whereIn('inmueble_id', $inmuebles->pluck('id'))->get()->map(function ($r) use ($inmuebles, $costo, $activas) {
            $i = $inmuebles->firstWhere('id', $r->inmueble_id);
            $v = $activas[$i->id] ?? null;
            $inv = $costo($i) + (float) ($v->comision_monto ?? 0);
            $precio = (float) ($v->precio_venta ?? $i->precio_lista ?? 0);
            $vendido = $v && in_array($v->estatus, ['contrato', 'escriturada', 'entregada'], true);
            $inicio = $r->fecha_adjudicacion ?? $r->fecha_deteccion;
            $fin = $vendido ? ($v->fecha_escritura ?? $v->fecha_contrato) : today();
            $dias = $inicio ? max(1, $inicio->diffInDays($fin)) : null;
            $util = $precio ? $precio - $inv : null;
            $roi = $inv > 0 && $util !== null ? round($util / $inv * 100, 1) : null;
            return ['folio' => $r->folio, 'titulo' => $r->titulo, 'etapa' => $r->etapa, 'url' => route('remates.show', $r->id), 'vendido' => $vendido,
                'inversion' => round($inv, 2), 'precio' => $precio, 'utilidad' => $util !== null ? round($util, 2) : null, 'roi' => $roi,
                'roi_anual' => $vendido && $roi !== null && $dias ? round($roi * 365 / $dias, 1) : null, 'dias' => $dias,
                'objetivo' => (float) $r->roi_objetivo_pct, 'estimado' => $r->oferta_maxima ? true : false];
        })->values();

        // ---------------- Tiempos (días promedio)
        $prom = fn ($pares) => ($n = collect($pares)->filter(fn ($x) => $x !== null)) ->count() ? round($n->avg(), 0) : null;
        $dif = fn ($a, $b) => $a && $b ? max(0, $a->diffInDays($b)) : null;
        $todosRemates = Remate::whereNull('deleted_at')->get();
        $ventaDe = fn ($r) => $r->inmueble_id ? ($activas[$r->inmueble_id] ?? null) : null;
        $tiempos = [
            'remates' => [
                ['Detección → adjudicación', $prom($todosRemates->map(fn ($r) => $dif($r->fecha_deteccion, $r->fecha_adjudicacion)))],
                ['Adjudicación → posesión', $prom($todosRemates->map(fn ($r) => $dif($r->fecha_adjudicacion, $r->fecha_posesion)))],
                ['Posesión → venta (contrato)', $prom($todosRemates->map(fn ($r) => $dif($r->fecha_posesion, $ventaDe($r)?->fecha_contrato)))],
                ['Ciclo completo (detección → venta)', $prom($todosRemates->map(fn ($r) => $dif($r->fecha_deteccion, $ventaDe($r)?->fecha_contrato)))],
            ],
            'ventas' => [
                ['Apartado → contrato', $prom($ventas->map(fn ($v) => $dif($v->fecha_apartado, $v->fecha_contrato)))],
                ['Contrato → escritura', $prom($ventas->map(fn ($v) => $dif($v->fecha_contrato, $v->fecha_escritura)))],
                ['Escritura → entrega', $prom($ventas->map(fn ($v) => $dif($v->fecha_escritura, $v->fecha_entrega)))],
            ],
        ];
        $terminadas = $inmuebles->filter(fn ($i) => $i->obra_inicio && $i->obra_terminada);
        $protos = Prototipo::whereIn('id', $inmuebles->pluck('prototipo_id')->filter()->unique())->get();
        $tiempos['obra'] = $protos->map(fn ($x) => [
            'nombre' => $x->nombre, 'plan' => $x->dias_obra, 'terminadas' => $terminadas->where('prototipo_id', $x->id)->count(),
            'real' => $prom($terminadas->where('prototipo_id', $x->id)->map(fn ($i) => $dif($i->obra_inicio, $i->obra_terminada))),
            'en_obra' => $inmuebles->where('prototipo_id', $x->id)->filter(fn ($i) => $i->obra_inicio && !$i->obra_terminada)->count(),
        ])->values();

        // ---------------- Absorción: ventas por mes (últimos 12), por giro
        $meses = [];
        for ($m = 11; $m >= 0; $m--) {
            $f = now()->startOfMonth()->subMonths($m);
            $delMes = $ventas->filter(fn ($v) => $v->estatus !== 'cancelada' && $v->fecha_apartado->format('Y-m') === $f->format('Y-m'));
            $meses[] = ['mes' => $f->format('Y-m'),
                'desarrollo' => $delMes->filter(fn ($v) => $proyectos[$inmuebles->firstWhere('id', $v->inmueble_id)->proyecto_id]->modalidad === 'desarrollo_propio')->count(),
                'remate' => $delMes->filter(fn ($v) => $proyectos[$inmuebles->firstWhere('id', $v->inmueble_id)->proyecto_id]->modalidad === 'remodelacion_remate')->count(),
                'monto' => round($delMes->sum('precio_venta'), 2)];
        }

        // ---------------- Utilidad por proyecto (realizada + potencial)
        $utilidad = $proyectos->map(function ($p) use ($inmuebles, $costo, $activas, $costeo) {
            $g = $inmuebles->where('proyecto_id', $p->id);
            if ($g->isEmpty()) return null;
            $ingresos = $g->sum(fn ($i) => (float) ($activas[$i->id]->precio_venta ?? $i->precio_lista));
            $porEjercer = $g->sum(fn ($i) => $costeo[$i->id]['presupuesto_vivienda'] ? $costeo[$i->id]['presupuesto_vivienda'] * (1 - $costeo[$i->id]['avance'] / 100) : 0);
            $comisiones = $g->sum(fn ($i) => (float) ($activas[$i->id]->comision_monto ?? 0));
            $costoTotal = $g->sum($costo) + $porEjercer + $comisiones;
            return ['nombre' => $p->nombre, 'modalidad' => $p->modalidad, 'ingresos' => round($ingresos, 2), 'costo' => round($costoTotal, 2),
                'utilidad' => round($ingresos - $costoTotal, 2), 'margen' => $ingresos > 0 ? round(($ingresos - $costoTotal) / $ingresos * 100, 1) : null,
                'roi' => $costoTotal > 0 ? round(($ingresos - $costoTotal) / $costoTotal * 100, 1) : null];
        })->filter()->sortByDesc('utilidad')->values();

        $inv = collect($porProyecto);
        return [
            'anio' => $anio,
            'kpis' => [
                'inventario_unidades' => $inv->sum('unidades'), 'inventario_costo' => round($inv->sum('costo'), 2), 'inventario_valor' => round($inv->sum('valor'), 2),
                'obra_proceso' => round($inv->sum('costo_proceso'), 2), 'terminado' => round($inv->sum('costo_terminado'), 2),
                'firmadas' => $firmadasAnio->count(), 'firmadas_monto' => round($firmadasAnio->sum('precio_venta'), 2),
                'escrituradas' => $realizada->count(), 'ingreso_realizado' => round($realizada->sum('precio'), 2), 'utilidad_realizada' => round($realizada->sum('utilidad'), 2),
                'margen_realizado' => $realizada->sum('precio') > 0 ? round($realizada->sum('utilidad') / $realizada->sum('precio') * 100, 1) : null,
                'cobrado' => round($cobradoAnio, 2), 'por_cobrar' => round($cartera['por_cobrar'], 2), 'vencido' => round($cartera['vencido'], 2),
                'roi_remates' => ($x = $remates->where('vendido', true)->whereNotNull('roi'))->count() ? round($x->avg('roi'), 1) : null,
                'roi_remates_curso' => ($x = $remates->where('vendido', false)->whereNotNull('roi'))->count() ? round($x->avg('roi'), 1) : null,
                'remates_vendidos' => $remates->where('vendido', true)->count(),
            ],
            'inventario' => $porProyecto, 'realizada' => $realizada, 'remates' => $remates, 'tiempos' => $tiempos, 'absorcion' => $meses, 'utilidad' => $utilidad,
        ];
    }
}

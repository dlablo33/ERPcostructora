<?php

namespace App\Services\Licitaciones;

use App\Models\Licitacion;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BI de licitaciones (fase 4): embudo por etapa, tasa de éxito por dimensión, precios de la competencia,
 * margen contra el ganador, dinero dejado en la mesa, motivos de pérdida, tendencia y cartera de contratos.
 *
 * Montos de cada licitación:
 *  - nuestro: propuesta registrada en el acta (participante "es_nuestra"); si no, la versión de oferta presentada
 *    (o la adjudicada).
 *  - ganador: propuesta del participante ganador; si no, el monto del fallo.
 *  - margen ofertado: (importe − costo) / importe de la versión presentada.
 */
class Inteligencia
{
    /** Abiertas de verdad: las vencidas sin fallo no cuentan como "en juego". */
    private const EN_JUEGO = ['En Proceso', 'Por Vencer'];
    public const RANGOS = [
        ['hasta' => 5_000_000, 'label' => 'Hasta $5 M'],
        ['hasta' => 20_000_000, 'label' => '$5 M – $20 M'],
        ['hasta' => 50_000_000, 'label' => '$20 M – $50 M'],
        ['hasta' => null, 'label' => 'Más de $50 M'],
    ];

    public static function filtros(array $f): array
    {
        return [
            'desde' => !empty($f['desde']) ? Carbon::parse($f['desde'])->toDateString() : now()->subMonths(11)->startOfMonth()->toDateString(),
            'hasta' => !empty($f['hasta']) ? Carbon::parse($f['hasta'])->toDateString() : now()->endOfMonth()->toDateString(),
            'cliente_id' => ($f['cliente_id'] ?? null) ?: null,
            'ambito' => ($f['ambito'] ?? null) ?: null,
            'tipo_procedimiento' => ($f['tipo_procedimiento'] ?? null) ?: null,
        ];
    }

    /** Una fila por licitación con sus montos, etapa alcanzada y resultado. */
    public static function licitaciones(array $f): Collection
    {
        $ofertaPresentada = fn ($campo) => "(select o.{$campo} from licitacion_ofertas o where o.licitacion_id = l.id and o.presentada_at is not null order by o.presentada_at desc limit 1)";
        $ofertaAdjudicada = fn ($campo) => "(select o.{$campo} from licitacion_ofertas o where o.licitacion_id = l.id and o.adjudicada_at is not null order by o.id desc limit 1)";
        $filas = DB::table('licitaciones as l')->leftJoin('contactos as c', 'c.contacto_id', '=', 'l.cliente_id')
            ->whereNull('l.deleted_at')->whereBetween('l.fecha_publicacion', [$f['desde'], $f['hasta']])
            ->when($f['cliente_id'], fn ($q, $v) => $q->where('l.cliente_id', $v))
            ->when($f['ambito'], fn ($q, $v) => $q->where('l.ambito', $v))
            ->when($f['tipo_procedimiento'], fn ($q, $v) => $q->where('l.tipo_procedimiento', $v))
            ->selectRaw("l.id, l.no_licitacion, l.nombre, l.estado, l.participa, l.fecha_publicacion, l.fecha_cierre, l.fallo_fecha, l.monto_estimado,
                l.ambito, l.tipo_procedimiento, l.cliente_id, l.fallo_monto, l.fallo_ganador, l.fallo_resultado, l.proyecto_id,
                coalesce(c.razon_social, 'Sin dependencia') as dependencia,
                (select p.monto_propuesta from licitacion_participantes p where p.licitacion_id = l.id and p.es_nuestra order by p.id limit 1) as monto_acta,
                (select p.solvente_tecnica from licitacion_participantes p where p.licitacion_id = l.id and p.es_nuestra order by p.id limit 1) as solv_tec,
                (select p.solvente_economica from licitacion_participantes p where p.licitacion_id = l.id and p.es_nuestra order by p.id limit 1) as solv_eco,
                (select p.motivo_descalificacion from licitacion_participantes p where p.licitacion_id = l.id and p.es_nuestra order by p.id limit 1) as motivo,
                (select p.monto_propuesta from licitacion_participantes p where p.licitacion_id = l.id and p.ganador order by p.id limit 1) as ganador_acta,
                (select p.empresa from licitacion_participantes p where p.licitacion_id = l.id and p.ganador order by p.id limit 1) as ganador_empresa,
                (select count(*) from licitacion_participantes p where p.licitacion_id = l.id) as participantes,
                {$ofertaPresentada('importe')} as oferta_importe, {$ofertaPresentada('costo')} as oferta_costo,
                {$ofertaAdjudicada('importe')} as adjudicada_importe,
                (select oc.estatus from obra_contratos oc where oc.licitacion_id = l.id and oc.deleted_at is null and oc.estatus <> 'cancelado' order by oc.id desc limit 1) as contrato_estatus")
            ->orderBy('l.fecha_publicacion')->get();

        return $filas->map(function ($l) {
            $l->participa = (bool) $l->participa;
            $l->monto_estimado = (float) $l->monto_estimado;
            $l->nuestro = self::num($l->monto_acta) ?? self::num($l->oferta_importe) ?? self::num($l->adjudicada_importe);
            $l->ganador_monto = self::num($l->ganador_acta) ?? self::num($l->fallo_monto);
            $l->ganador = $l->ganador_empresa ?: $l->fallo_ganador;
            $l->margen = self::num($l->oferta_importe) > 0 && self::num($l->oferta_costo) > 0
                ? round(((float) $l->oferta_importe - (float) $l->oferta_costo) / (float) $l->oferta_importe * 100, 2) : null;
            $l->ganada = $l->estado === 'Adjudicada';
            $l->perdida = $l->estado === 'No Adjudicada';
            // Un fallo con resultado para nosotros implica que sí presentamos propuesta
            $l->presentada = $l->participa && ($l->oferta_importe !== null || $l->monto_acta !== null || $l->ganada || $l->perdida);
            $l->descalificada = $l->solv_tec === false || $l->solv_eco === false;
            $l->con_contrato = in_array($l->contrato_estatus, ['vigente', 'terminado', 'finiquitado'], true);
            $l->finiquitada = $l->contrato_estatus === 'finiquitado';
            $l->monto_ref = $l->nuestro ?? $l->monto_estimado;
            return $l;
        });
    }

    public static function datos(array $f): array
    {
        Licitacion::refrescarEstados();
        $f = self::filtros($f);
        $ls = self::licitaciones($f);
        $part = $ls->where('participa', true);
        $resueltas = $part->filter(fn ($l) => $l->ganada || $l->perdida);
        $ganadas = $part->where('ganada', true);
        $montoResuelto = $resueltas->sum('monto_ref');
        $margenes = $ls->whereNotNull('margen')->pluck('margen');
        $perdidas = self::perdidas($part);
        $mesa = self::dineroEnLaMesa($ganadas);

        return [
            'filtros' => $f,
            'kpis' => [
                'registradas' => $ls->count(),
                'participadas' => $part->count(),
                'presentadas' => $part->where('presentada', true)->count(),
                'ganadas' => $ganadas->count(),
                'perdidas' => $resueltas->count() - $ganadas->count(),
                'abiertas' => $part->filter(fn ($l) => in_array($l->estado, self::EN_JUEGO, true))->count(),
                'tasa_exito' => $resueltas->count() ? round($ganadas->count() / $resueltas->count() * 100, 1) : null,
                'tasa_exito_monto' => $montoResuelto > 0 ? round($ganadas->sum('monto_ref') / $montoResuelto * 100, 1) : null,
                'monto_ganado' => round($ganadas->sum('monto_ref'), 2),
                'monto_en_juego' => round($part->filter(fn ($l) => in_array($l->estado, self::EN_JUEGO, true))->sum('monto_ref'), 2),
                'margen_ofertado' => $margenes->count() ? round($margenes->avg(), 2) : null,
                'diferencia_ganador' => $perdidas['promedio'],
                'dinero_en_la_mesa' => $mesa['total'],
            ],
            'embudo' => self::embudo($ls),
            'por_dependencia' => self::agrupar($part, fn ($l) => $l->dependencia)->take(15)->values(),
            'por_ambito' => self::agrupar($part, fn ($l) => Proceso::AMBITOS[$l->ambito] ?? ($l->ambito ?: 'Sin dato'))->values(),
            'por_procedimiento' => self::agrupar($part, fn ($l) => Proceso::TIPOS_PROCEDIMIENTO[$l->tipo_procedimiento] ?? ($l->tipo_procedimiento ?: 'Sin dato'))->values(),
            'por_rango' => self::porRango($part),
            'competencia' => self::competencia($ls),
            'perdidas' => $perdidas['filas'],
            'mesa' => $mesa['filas'],
            'motivos' => self::motivos($ls),
            'tendencia' => self::tendencia($ls, $f),
            'contratos' => self::contratos($f),
        ];
    }

    private static function embudo(Collection $ls): array
    {
        $etapas = [
            ['Registradas', fn ($l) => true],
            ['Participamos', fn ($l) => $l->participa],
            ['Propuesta presentada', fn ($l) => $l->presentada],
            ['Con fallo', fn ($l) => $l->presentada && ($l->ganada || $l->perdida)],
            ['Ganadas', fn ($l) => $l->participa && $l->ganada],
            ['Con contrato', fn ($l) => $l->participa && $l->ganada && $l->con_contrato],
            ['Finiquitadas', fn ($l) => $l->participa && $l->ganada && $l->finiquitada],
        ];
        $out = [];
        $base = max(1, $ls->count());
        foreach ($etapas as [$nombre, $fn]) {
            $sub = $ls->filter($fn);
            $out[] = ['etapa' => $nombre, 'cantidad' => $sub->count(), 'monto' => round($sub->sum('monto_ref'), 2), 'pct' => round($sub->count() / $base * 100, 1)];
        }
        return $out;
    }

    private static function agrupar(Collection $part, callable $clave): Collection
    {
        return $part->groupBy($clave)->map(function ($g, $k) {
            $gan = $g->where('ganada', true);
            $res = $g->filter(fn ($l) => $l->ganada || $l->perdida);
            return ['nombre' => (string) $k, 'participadas' => $g->count(), 'ganadas' => $gan->count(), 'perdidas' => $res->count() - $gan->count(),
                'abiertas' => $g->filter(fn ($l) => in_array($l->estado, self::EN_JUEGO, true))->count(),
                'tasa' => $res->count() ? round($gan->count() / $res->count() * 100, 1) : null,
                'monto_ganado' => round($gan->sum('monto_ref'), 2), 'monto_participado' => round($g->sum('monto_ref'), 2)];
        })->sortByDesc('participadas');
    }

    private static function porRango(Collection $part): array
    {
        return collect(self::RANGOS)->map(function ($r, $i) use ($part) {
            $desde = $i ? self::RANGOS[$i - 1]['hasta'] : 0;
            $g = $part->filter(fn ($l) => $l->monto_estimado >= $desde && ($r['hasta'] === null || $l->monto_estimado < $r['hasta']));
            return self::agrupar($g, fn () => $r['label'])->first() ?? ['nombre' => $r['label'], 'participadas' => 0, 'ganadas' => 0, 'perdidas' => 0, 'abiertas' => 0,
                'tasa' => null, 'monto_ganado' => 0, 'monto_participado' => 0];
        })->all();
    }

    /** Precios de la competencia: cada empresa contra la que competimos, con su propuesta frente a la nuestra. */
    private static function competencia(Collection $ls): array
    {
        $ids = $ls->pluck('id');
        if ($ids->isEmpty()) return [];
        $nuestro = $ls->pluck('nuestro', 'id');
        $rows = DB::table('licitacion_participantes')->whereIn('licitacion_id', $ids)->where('es_nuestra', false)->get();
        return $rows->groupBy(fn ($p) => $p->rfc ? mb_strtoupper(trim($p->rfc)) : mb_strtoupper(trim(preg_replace('/\s+/', ' ', $p->empresa))))
            ->map(function ($g) use ($nuestro) {
                $difs = $g->filter(fn ($p) => $p->monto_propuesta !== null && ($nuestro[$p->licitacion_id] ?? 0) > 0)
                    ->map(fn ($p) => ((float) $p->monto_propuesta - $nuestro[$p->licitacion_id]) / $nuestro[$p->licitacion_id] * 100);
                $montos = $g->whereNotNull('monto_propuesta')->pluck('monto_propuesta')->map(fn ($v) => (float) $v);
                return [
                    'empresa' => $g->first()->empresa, 'rfc' => $g->first()->rfc,
                    'encuentros' => $g->pluck('licitacion_id')->unique()->count(),
                    'ganadas' => $g->where('ganador', true)->count(),
                    'descalificada' => $g->filter(fn ($p) => $p->solvente_tecnica === false || $p->solvente_economica === false)->count(),
                    'propuesta_promedio' => $montos->count() ? round($montos->avg(), 2) : null,
                    'vs_nosotros' => $difs->count() ? round($difs->avg(), 2) : null,       // % promedio: negativo = más baratos que nosotros
                    'mas_baratos' => $difs->filter(fn ($d) => $d < 0)->count(),
                    'comparables' => $difs->count(),
                ];
            })->sortByDesc(fn ($c) => [$c['encuentros'], $c['ganadas']])->take(25)->values()->all();
    }

    /** Licitaciones perdidas: cuánto más caros fuimos que el ganador y si el margen alcanzaba para igualarlo. */
    private static function perdidas(Collection $part): array
    {
        $filas = $part->where('perdida', true)->map(function ($l) {
            $dif = $l->nuestro > 0 && $l->ganador_monto > 0 ? round(($l->nuestro - $l->ganador_monto) / $l->ganador_monto * 100, 2) : null;
            // Bajar hasta el precio del ganador recorta (nuestro − ganador) / nuestro del margen
            $recorte = $l->nuestro > 0 && $l->ganador_monto > 0 ? round(($l->nuestro - $l->ganador_monto) / $l->nuestro * 100, 2) : null;
            return ['id' => $l->id, 'no_licitacion' => $l->no_licitacion, 'nombre' => $l->nombre, 'dependencia' => $l->dependencia, 'fecha' => $l->fallo_fecha ?? $l->fecha_cierre,
                'nuestro' => $l->nuestro, 'ganador' => $l->ganador, 'ganador_monto' => $l->ganador_monto, 'diferencia' => $dif, 'margen' => $l->margen,
                'alcanzaba' => $recorte !== null && $l->margen !== null ? $recorte <= $l->margen : null,
                'descalificada' => $l->descalificada, 'motivo' => $l->motivo];
        })->values();
        $difs = $filas->whereNotNull('diferencia')->where('descalificada', false)->pluck('diferencia');
        return ['filas' => $filas->sortByDesc('fecha')->values()->all(), 'promedio' => $difs->count() ? round($difs->avg(), 2) : null];
    }

    /** Ganadas: distancia contra el segundo lugar solvente (lo que se pudo cobrar de más). */
    private static function dineroEnLaMesa(Collection $ganadas): array
    {
        if ($ganadas->isEmpty()) return ['filas' => [], 'total' => 0];
        $segundos = DB::table('licitacion_participantes')->whereIn('licitacion_id', $ganadas->pluck('id'))->where('es_nuestra', false)
            ->whereNotNull('monto_propuesta')->where(fn ($q) => $q->whereNull('solvente_tecnica')->orWhere('solvente_tecnica', true))
            ->where(fn ($q) => $q->whereNull('solvente_economica')->orWhere('solvente_economica', true))
            ->groupBy('licitacion_id')->selectRaw('licitacion_id, min(monto_propuesta) m')->pluck('m', 'licitacion_id');
        $filas = $ganadas->filter(fn ($l) => isset($segundos[$l->id]) && $l->nuestro > 0)->map(fn ($l) => [
            'id' => $l->id, 'no_licitacion' => $l->no_licitacion, 'nombre' => $l->nombre, 'dependencia' => $l->dependencia,
            'nuestro' => $l->nuestro, 'segundo' => (float) $segundos[$l->id],
            'diferencia' => round(((float) $segundos[$l->id] - $l->nuestro) / $l->nuestro * 100, 2),
            'en_la_mesa' => round(max(0, (float) $segundos[$l->id] - $l->nuestro), 2),
        ])->sortByDesc('en_la_mesa')->values();
        return ['filas' => $filas->all(), 'total' => round($filas->sum('en_la_mesa'), 2)];
    }

    private static function motivos(Collection $ls): array
    {
        $part = $ls->where('participa', true);
        return array_values(array_filter([
            ['motivo' => 'Perdida por precio (solvente)', 'cantidad' => $part->filter(fn ($l) => $l->perdida && !$l->descalificada)->count()],
            ['motivo' => 'Descalificada en la evaluación', 'cantidad' => $part->filter(fn ($l) => $l->perdida && $l->descalificada)->count()],
            ['motivo' => 'Declarada desierta', 'cantidad' => $part->where('estado', 'Desierta')->count()],
            ['motivo' => 'Cancelada por la convocante', 'cantidad' => $part->where('estado', 'Cancelada')->count()],
            ['motivo' => 'Venció sin registrar fallo', 'cantidad' => $part->where('estado', 'Vencida')->count()],
            ['motivo' => 'No participamos', 'cantidad' => $ls->where('participa', false)->count()],
        ], fn ($m) => $m['cantidad'] > 0));
    }

    /** Por mes de publicación: participadas, ganadas y perdidas. */
    private static function tendencia(Collection $ls, array $f): array
    {
        $meses = [];
        $m = Carbon::parse($f['desde'])->startOfMonth();
        $fin = Carbon::parse($f['hasta'])->startOfMonth();
        for ($i = 0; $m->lte($fin) && $i < 36; $i++, $m->addMonth()) $meses[$m->format('Y-m')] = ['mes' => $m->format('Y-m'), 'participadas' => 0, 'ganadas' => 0, 'perdidas' => 0, 'monto_ganado' => 0];
        foreach ($ls->where('participa', true) as $l) {
            $k = substr((string) $l->fecha_publicacion, 0, 7);
            if (!isset($meses[$k])) continue;
            $meses[$k]['participadas']++;
            if ($l->ganada) { $meses[$k]['ganadas']++; $meses[$k]['monto_ganado'] += $l->monto_ref; }
            if ($l->perdida) $meses[$k]['perdidas']++;
        }
        return array_values($meses);
    }

    /** Cartera de contratos con dependencias (fase 3), con su cobranza. */
    public static function contratos(array $f): array
    {
        $cs = DB::table('obra_contratos as c')->join('proyectos as p', 'p.id', '=', 'c.proyecto_id')->leftJoin('contactos as k', 'k.contacto_id', '=', 'c.contacto_id')
            ->whereNull('c.deleted_at')->where('c.estatus', '!=', 'cancelado')
            ->when($f['cliente_id'] ?? null, fn ($q, $v) => $q->where('c.contacto_id', $v))
            ->orderByDesc('c.id')->limit(200)
            ->get(['c.id', 'c.folio', 'c.numero_contrato', 'c.estatus', 'c.fecha_fin', 'p.nombre as proyecto', 'k.razon_social as dependencia']);
        $filas = $cs->map(function ($c) {
            $e = ContratoObra::estadoCuenta($c->id);
            return ['id' => $c->id, 'contrato' => $c->numero_contrato ?: $c->folio, 'proyecto' => $c->proyecto, 'dependencia' => $c->dependencia, 'estatus' => $c->estatus,
                'fin_vigente' => $e['fin_vigente'], 'monto' => $e['monto_vigente'], 'variacion' => $e['variacion_monto'], 'avance' => $e['avance_financiero'],
                'cobrado' => $e['cobrado'], 'por_cobrar' => $e['por_cobrar'], 'vencido' => $e['vencido'], 'por_amortizar' => $e['anticipo_por_amortizar'],
                'atrasado' => $c->estatus === 'vigente' && $e['fin_vigente'] && $e['fin_vigente'] < now()->toDateString()];
        });
        return [
            'filas' => $filas->values()->all(),
            'totales' => ['contratos' => $filas->count(), 'vigentes' => $filas->where('estatus', 'vigente')->count(), 'monto' => round($filas->sum('monto'), 2),
                'ejecutado' => round($filas->sum(fn ($r) => $r['monto'] * $r['avance'] / 100), 2), 'cobrado' => round($filas->sum('cobrado'), 2),
                'por_cobrar' => round($filas->sum('por_cobrar'), 2), 'vencido' => round($filas->sum('vencido'), 2),
                'por_amortizar' => round($filas->sum('por_amortizar'), 2), 'atrasados' => $filas->where('atrasado', true)->count()],
        ];
    }

    private static function num($v): ?float
    {
        return $v === null || $v === '' ? null : (float) $v;
    }
}

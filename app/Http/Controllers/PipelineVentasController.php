<?php

namespace App\Http\Controllers;

use App\Exports\TablaExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * BI → Ventas → Pipeline. Las oportunidades son las licitaciones; la etapa sale de su estado
 * (y de si ya se decidió participar) y cada etapa lleva una probabilidad para el valor ponderado.
 */
class PipelineVentasController extends Controller
{
    /** clave => [etiqueta, probabilidad %, color, activa en pipeline] */
    public const ETAPAS = [
        'identificada' => ['Identificada', 10, '#6c757d', true],
        'participando' => ['En participación', 40, '#17a2b8', true],
        'por_vencer' => ['Por vencer', 60, '#fd7e14', true],
        'adjudicada' => ['Adjudicada', 100, '#28a745', false],
        'no_adjudicada' => ['No adjudicada', 0, '#dc3545', false],
        'cerrada' => ['Vencida / cancelada', 0, '#343a40', false],
    ];

    public function index()
    {
        return view('bi.ventas.papeline', ['etapas' => self::ETAPAS]);
    }

    public function data(Request $request)
    {
        return response()->json(['success' => true] + $this->construir($request));
    }

    public function excel(Request $request)
    {
        $d = $this->construir($request);
        $filas = collect($d['oportunidades'])
            ->filter(fn ($o) => !$request->filled('etapa') || $o['etapa'] === $request->get('etapa'))
            ->filter(fn ($o) => !$request->filled('responsable') || $o['responsable'] === $request->get('responsable'))
            ->map(fn ($o) => [$o['no_licitacion'], $o['nombre'], $o['cliente'], $o['etapa_label'], $o['probabilidad'] / 100,
                $o['monto'], $o['ponderado'], $o['fecha_publicacion'], $o['fecha_cierre'], $o['responsable'], $o['proyecto'] ?? ''])
            ->values()->all();

        return Excel::download(new TablaExport(
            ['No. licitación', 'Oportunidad', 'Cliente', 'Etapa', 'Probabilidad', 'Valor', 'Ponderado', 'Publicación', 'Cierre', 'Responsable', 'Proyecto'],
            $filas, 'Pipeline de ventas (licitaciones)', [5, 6], [5, 6],
        ), 'pipeline_ventas_' . now()->format('Ymd_His') . '.xlsx');
    }

    private function construir(Request $request): array
    {
        $rows = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->leftJoin('plantillas as pl', 'l.responsable_id', '=', 'pl.plantilla_id')
            ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
            ->whereNull('l.deleted_at')
            ->orderBy('l.fecha_cierre')
            ->get([
                'l.id', 'l.no_licitacion', 'l.nombre', 'l.descripcion', 'l.estado', 'l.participa', 'l.monto_estimado',
                'l.moneda', 'l.fecha_publicacion', 'l.fecha_cierre', 'l.fecha_participacion', 'l.fecha_adjudicacion',
                'l.created_at', 'c.razon_social as cliente', 'p.nombre as proyecto',
                DB::raw("NULLIF(TRIM(CONCAT(pl.nombre, ' ', pl.apellido_paterno)), '') as responsable"),
            ]);

        $hoy = now()->startOfDay();
        $oportunidades = $rows->map(function ($l) use ($hoy) {
            $etapa = match ($l->estado) {
                'Adjudicada' => 'adjudicada',
                'No Adjudicada' => 'no_adjudicada',
                'Por Vencer' => 'por_vencer',
                'En Proceso' => $l->participa ? 'participando' : 'identificada',
                default => 'cerrada',
            };
            [$label, $prob, $color] = self::ETAPAS[$etapa];
            $monto = round((float) $l->monto_estimado, 2);
            $cierre = $l->fecha_cierre ? substr((string) $l->fecha_cierre, 0, 10) : null;

            return [
                'id' => $l->id,
                'no_licitacion' => $l->no_licitacion,
                'nombre' => $l->nombre,
                'descripcion' => $l->descripcion,
                'cliente' => $l->cliente ?: 'Sin cliente',
                'responsable' => $l->responsable ?: 'Sin responsable',
                'proyecto' => $l->proyecto,
                'estado' => $l->estado,
                'etapa' => $etapa,
                'etapa_label' => $label,
                'color' => $color,
                'probabilidad' => $prob,
                'monto' => $monto,
                'moneda' => $l->moneda ?: 'MXN',
                'ponderado' => round($monto * $prob / 100, 2),
                'fecha_publicacion' => $l->fecha_publicacion ? substr((string) $l->fecha_publicacion, 0, 10) : null,
                'fecha_cierre' => $cierre,
                'fecha_adjudicacion' => $l->fecha_adjudicacion ? substr((string) $l->fecha_adjudicacion, 0, 10) : null,
                'dias_cierre' => $cierre ? (int) $hoy->diffInDays(Carbon::parse($cierre), false) : null,
                'activa' => self::ETAPAS[$etapa][3],
                'creada' => substr((string) $l->created_at, 0, 10),
            ];
        });

        $activas = $oportunidades->where('activa', true);
        $ganadas = $oportunidades->where('etapa', 'adjudicada');
        $perdidas = $oportunidades->where('etapa', 'no_adjudicada');
        $ciclos = $ganadas->filter(fn ($o) => $o['fecha_publicacion'] && $o['fecha_adjudicacion'])
            ->map(fn ($o) => Carbon::parse($o['fecha_publicacion'])->diffInDays(Carbon::parse($o['fecha_adjudicacion'])));
        $mes = now()->format('Y-m');
        $mesAnt = now()->subMonthNoOverflow()->format('Y-m');

        $porEtapa = collect(self::ETAPAS)->map(function ($e, $clave) use ($oportunidades) {
            $g = $oportunidades->where('etapa', $clave);
            return ['clave' => $clave, 'etiqueta' => $e[0], 'probabilidad' => $e[1], 'color' => $e[2], 'activa' => $e[3],
                'cantidad' => $g->count(), 'monto' => round($g->sum('monto'), 2), 'ponderado' => round($g->sum('ponderado'), 2)];
        })->values();

        $porResponsable = $activas->groupBy('responsable')->map(fn ($g, $k) => [
            'nombre' => $k, 'cantidad' => $g->count(), 'monto' => round($g->sum('monto'), 2), 'ponderado' => round($g->sum('ponderado'), 2),
        ])->sortByDesc('monto')->values();

        return [
            'kpis' => [
                'activas' => $activas->count(),
                'nuevas_mes' => $oportunidades->filter(fn ($o) => str_starts_with($o['creada'], $mes))->count(),
                'nuevas_mes_ant' => $oportunidades->filter(fn ($o) => str_starts_with($o['creada'], $mesAnt))->count(),
                'valor_pipeline' => round($activas->sum('monto'), 2),
                'ponderado' => round($activas->sum('ponderado'), 2),
                'probabilidad_media' => $activas->sum('monto') > 0 ? round($activas->sum('ponderado') / $activas->sum('monto') * 100, 1) : 0,
                'ciclo_promedio' => $ciclos->count() ? (int) round($ciclos->avg()) : null,
                'ganadas' => $ganadas->count(),
                'monto_ganado' => round($ganadas->sum('monto'), 2),
                'tasa_exito' => ($ganadas->count() + $perdidas->count()) ? round($ganadas->count() / ($ganadas->count() + $perdidas->count()) * 100, 1) : null,
                'cierran_30d' => $activas->filter(fn ($o) => $o['dias_cierre'] !== null && $o['dias_cierre'] >= 0 && $o['dias_cierre'] <= 30)->count(),
            ],
            'por_etapa' => $porEtapa,
            'por_responsable' => $porResponsable,
            'oportunidades' => $oportunidades->values(),
        ];
    }
}

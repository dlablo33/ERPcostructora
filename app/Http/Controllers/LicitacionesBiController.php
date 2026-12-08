<?php

namespace App\Http\Controllers;

use App\Exports\TablaExport;
use App\Services\Licitaciones\Inteligencia;
use App\Services\Licitaciones\Proceso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

/** BI de licitaciones (fase 4): /bi/licitaciones/analisis */
class LicitacionesBiController extends Controller
{
    public function vista()
    {
        return view('bi.licitaciones.analisis', [
            'dependencias' => DB::table('contactos as c')->whereExists(fn ($q) => $q->from('licitaciones as l')->whereColumn('l.cliente_id', 'c.contacto_id')->whereNull('l.deleted_at'))
                ->orderBy('c.razon_social')->get(['c.contacto_id', 'c.razon_social']),
            'ambitos' => Proceso::AMBITOS,
            'procedimientos' => Proceso::TIPOS_PROCEDIMIENTO,
        ]);
    }

    public function datos(Request $request)
    {
        try {
            return response()->json(['success' => true] + Inteligencia::datos($request->all()));
        } catch (\Throwable $e) {
            Log::error('BI licitaciones: ' . $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            return response()->json(['success' => false, 'message' => 'No se pudo calcular el análisis: ' . $e->getMessage()], 500);
        }
    }

    public function excel(Request $request)
    {
        $d = Inteligencia::datos($request->all());
        $periodo = $d['filtros']['desde'] . '_' . $d['filtros']['hasta'];
        [$enc, $filas, $titulo, $monedas, $totales] = match ($request->input('tabla')) {
            'competencia' => [['Empresa', 'RFC', 'Encuentros', 'Ganó', 'Descalificada', 'Propuesta promedio', '% vs nuestra propuesta', 'Veces más barata', 'Comparables'],
                array_map(fn ($c) => [$c['empresa'], $c['rfc'], $c['encuentros'], $c['ganadas'], $c['descalificada'], $c['propuesta_promedio'], $c['vs_nosotros'], $c['mas_baratos'], $c['comparables']], $d['competencia']),
                'Competencia', [5], []],
            'perdidas' => [['Licitación', 'Nombre', 'Dependencia', 'Fecha', 'Nuestra propuesta', 'Ganador', 'Propuesta ganadora', '% sobre el ganador', 'Margen ofertado %', '¿El margen alcanzaba?', 'Descalificada', 'Motivo'],
                array_map(fn ($p) => [$p['no_licitacion'], $p['nombre'], $p['dependencia'], $p['fecha'], $p['nuestro'], $p['ganador'], $p['ganador_monto'], $p['diferencia'], $p['margen'],
                    $p['alcanzaba'] === null ? '' : ($p['alcanzaba'] ? 'Sí' : 'No'), $p['descalificada'] ? 'Sí' : 'No', $p['motivo']], $d['perdidas']),
                'Margen contra el ganador', [4, 6], []],
            'contratos' => [['Contrato', 'Proyecto', 'Dependencia', 'Estatus', 'Término vigente', 'Monto vigente', 'Variación %', 'Avance %', 'Cobrado', 'Por cobrar', 'Fuera de plazo', 'Anticipo por amortizar'],
                array_map(fn ($c) => [$c['contrato'], $c['proyecto'], $c['dependencia'], $c['estatus'], $c['fin_vigente'], $c['monto'], $c['variacion'], $c['avance'], $c['cobrado'], $c['por_cobrar'], $c['vencido'], $c['por_amortizar']], $d['contratos']['filas']),
                'Contratos con dependencias', [5, 8, 9, 10, 11], [5, 8, 9, 10, 11]],
            default => [['Dependencia', 'Participadas', 'Ganadas', 'Perdidas', 'Abiertas', 'Tasa de éxito %', 'Monto ganado', 'Monto participado'],
                array_map(fn ($r) => [$r['nombre'], $r['participadas'], $r['ganadas'], $r['perdidas'], $r['abiertas'], $r['tasa'], $r['monto_ganado'], $r['monto_participado']], $d['por_dependencia']->all()),
                'Éxito por dependencia', [6, 7], [1, 2, 3, 4, 6, 7]],
        };
        return Excel::download(new TablaExport($enc, $filas, $titulo, monedas: $monedas, totales: $totales),
            'licitaciones-' . \Illuminate\Support\Str::slug($titulo) . "-{$periodo}.xlsx");
    }
}

<?php

namespace App\Services\Contratistas;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Desempeño del contratista: indicadores objetivos que salen de la operación (plazo, penas, estimaciones
 * regresadas, órdenes de trabajo a tiempo, retrabajos, incidencias de bitácora, cumplimiento) y evaluaciones
 * del residente en cuatro criterios de 0 a 10. La calificación del contratista es el promedio de sus evaluaciones.
 */
class Desempeno
{
    public const CRITERIOS = [
        'calidad' => 'Calidad del trabajo',
        'cumplimiento' => 'Cumplimiento de plazos',
        'seguridad' => 'Seguridad e higiene',
        'comunicacion' => 'Comunicación y respuesta',
    ];

    public static function indicadores(int $contratistaId, ?int $subcontratoId = null): array
    {
        $contratos = DB::table('subcontratos')->where('contratista_id', $contratistaId)->whereNull('deleted_at')
            ->whereIn('estatus', ['vigente', 'terminado'])->when($subcontratoId, fn ($q) => $q->where('id', $subcontratoId))->get();
        $ids = $contratos->pluck('id')->all() ?: [0];
        $hoy = now()->startOfDay();

        $atrasados = 0;
        $diasAtraso = 0;
        $monto = 0.0;
        foreach ($contratos as $sc) {
            $monto += Subcontratos::montoContratado($sc->id);
            $fin = Subcontratos::fechaFinVigente($sc);
            if (!$fin) continue;
            $real = $sc->estatus === 'terminado' ? ($sc->fecha_terminacion ? Carbon::parse($sc->fecha_terminacion) : null) : $hoy;
            if ($real && $real->gt($fin)) {
                $atrasados++;
                $diasAtraso += (int) $fin->diffInDays($real);
            }
        }

        $est = DB::table('subcontrato_estimaciones')->whereIn('subcontrato_id', $ids)->where('estatus', '!=', 'cancelada');
        $estimaciones = (clone $est)->count();
        $conRechazo = (clone $est)->where('rechazos', '>', 0)->count();
        $importeFirme = (float) (clone $est)->whereIn('estatus', ['autorizada', 'pagada'])->sum('importe');
        $penas = (float) (clone $est)->whereIn('estatus', ['autorizada', 'pagada'])->sum('pena');

        $ots = DB::table('ordenes_trabajo_contratista')->whereIn('subcontrato_id', $ids)->get();
        $cerradas = $ots->whereIn('status', ['terminada', 'verificada']);
        $conPlazo = $cerradas->filter(fn ($o) => $o->fecha_fin);
        $aTiempo = $conPlazo->filter(fn ($o) => $o->fecha_terminacion && $o->fecha_terminacion <= $o->fecha_fin)->count();
        $vencidas = $ots->filter(fn ($o) => $o->fecha_fin && in_array($o->status, ['emitida', 'aceptada', 'en_proceso'], true) && $o->fecha_fin < $hoy->toDateString())->count();
        $regresos = (int) $ots->sum('regresos');
        $rechazadas = $ots->where('status', 'rechazada')->count();

        $bit = DB::table('bitacora_entries')->whereNull('deleted_at')->where('contratista_id', $contratistaId)
            ->when($subcontratoId, fn ($q) => $q->where('subcontrato_id', $subcontratoId));
        $incidencias = (clone $bit)->where('tipo', 'incidencia')->count();
        $incidenciasAbiertas = (clone $bit)->where('tipo', 'incidencia')->whereIn('estado', ['pendiente', 'en_proceso'])->count();

        $cumpl = Cumplimiento::evaluar($contratistaId);

        $r = [
            'contratos' => $contratos->count(),
            'monto_contratado' => round($monto, 2),
            'contratos_atrasados' => $atrasados,
            'dias_atraso' => $diasAtraso,
            'penas' => round($penas, 2),
            'penas_porcentaje' => $importeFirme > 0 ? round($penas / $importeFirme * 100, 2) : 0,
            'estimaciones' => $estimaciones,
            'estimaciones_con_rechazo' => $conRechazo,
            'ot_total' => $ots->whereNotIn('status', ['cancelada'])->count(),
            'ot_cerradas' => $cerradas->count(),
            'ot_a_tiempo' => $aTiempo,
            'ot_con_plazo' => $conPlazo->count(),
            'ot_vencidas' => $vencidas,
            'ot_rechazadas' => $rechazadas,
            'ot_regresos' => $regresos,
            'incidencias' => $incidencias,
            'incidencias_abiertas' => $incidenciasAbiertas,
            'cumplimiento' => $cumpl['semaforo'],
            'cumplimiento_pendientes' => count($cumpl['bloqueos']),
        ];
        $r['sugerido'] = self::sugerido($r);
        return $r;
    }

    /** Calificación sugerida por criterio a partir de los indicadores (el evaluador decide). */
    private static function sugerido(array $i): array
    {
        $acotar = fn (float $v) => round(max(0, min(10, $v)), 1);
        $plazo = 10.0;
        if ($i['contratos'] > 0) $plazo -= 4 * $i['contratos_atrasados'] / $i['contratos'];
        if ($i['ot_con_plazo'] > 0) $plazo -= 4 * (1 - $i['ot_a_tiempo'] / $i['ot_con_plazo']);
        $plazo -= min(2, $i['ot_vencidas'] * 0.5);
        $calidad = 10.0;
        if ($i['estimaciones'] > 0) $calidad -= 3 * $i['estimaciones_con_rechazo'] / $i['estimaciones'];
        if ($i['ot_cerradas'] > 0) $calidad -= min(4, 2 * $i['ot_regresos'] / $i['ot_cerradas']);   // un retrabajo por orden resta 2
        $seguridad = 10 - min(6, $i['incidencias'] * 1.0) - min(2, $i['incidencias_abiertas'] * 0.5);
        $comunicacion = 10 - min(3, $i['ot_rechazadas'] * 1.0) - ($i['cumplimiento'] === 'rojo' ? 2 : ($i['cumplimiento'] === 'amarillo' ? 1 : 0));
        return ['calidad' => $acotar($calidad), 'cumplimiento' => $acotar($plazo), 'seguridad' => $acotar($seguridad), 'comunicacion' => $acotar($comunicacion)];
    }

    public static function evaluar(int $contratistaId, array $d): int
    {
        Cumplimiento::contratista($contratistaId);
        $sc = null;
        if (!empty($d['subcontrato_id'])) {
            $sc = DB::table('subcontratos')->where('id', (int) $d['subcontrato_id'])->where('contratista_id', $contratistaId)->whereNull('deleted_at')->first();
            if (!$sc) throw new RuntimeException('El contrato no es de este contratista');
        }
        $cal = [];
        foreach (self::CRITERIOS as $k => $nombre) {
            if (!isset($d[$k]) || $d[$k] === '' || !is_numeric($d[$k])) throw new RuntimeException("Califica {$nombre}");
            $v = round((float) $d[$k], 2);
            if ($v < 0 || $v > 10) throw new RuntimeException("{$nombre}: la calificación va de 0 a 10");
            $cal[$k] = $v;
        }
        $fecha = ($d['fecha_evaluacion'] ?? null) ?: now()->toDateString();
        if ($fecha > now()->toDateString()) throw new RuntimeException('La fecha de evaluación no puede ser futura');
        $texto = fn ($k) => trim((string) ($d[$k] ?? '')) ?: null;

        return DB::transaction(function () use ($contratistaId, $sc, $cal, $fecha, $texto, $d) {
            $id = DB::table('evaluaciones_contratista')->insertGetId($cal + [
                'contratista_id' => $contratistaId, 'subcontrato_id' => $sc->id ?? null, 'asignacion_id' => $sc->asignacion_id ?? null,
                'evaluador_id' => auth()->id(), 'fecha_evaluacion' => $fecha, 'promedio' => round(array_sum($cal) / count($cal), 2),
                'comentarios' => $texto('comentarios'), 'fortalezas' => $texto('fortalezas'), 'areas_mejora' => $texto('areas_mejora'),
                'recomendable' => filter_var($d['recomendable'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'indicadores' => json_encode(self::indicadores($contratistaId, $sc->id ?? null), JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            self::recalcular($contratistaId);
            return $id;
        });
    }

    public static function eliminar(int $evaluacionId): void
    {
        $e = DB::table('evaluaciones_contratista')->where('id', $evaluacionId)->first();
        if (!$e) throw new RuntimeException('Evaluación no encontrada');
        $user = auth()->user();
        if ((int) $e->evaluador_id !== (int) ($user->id ?? 0) && ($user->rol ?? null) !== 'Administrador') {
            throw new RuntimeException('Solo quien evaluó o un administrador puede borrar la evaluación');
        }
        DB::transaction(function () use ($e) {
            DB::table('evaluaciones_contratista')->where('id', $e->id)->delete();
            self::recalcular((int) $e->contratista_id);
        });
    }

    public static function recalcular(int $contratistaId): void
    {
        $prom = DB::table('evaluaciones_contratista')->where('contratista_id', $contratistaId)->avg('promedio');
        DB::table('contratistas')->where('id', $contratistaId)->update(['calificacion' => $prom !== null ? round((float) $prom, 2) : 0, 'updated_at' => now()]);
    }

    public static function resumen(int $contratistaId): array
    {
        $con = Cumplimiento::contratista($contratistaId);
        $usuarios = DB::table('users')->pluck('name', 'id');
        $contratos = DB::table('subcontratos as s')->leftJoin('proyectos as p', 'p.id', '=', 's.proyecto_id')
            ->where('s.contratista_id', $contratistaId)->whereNull('s.deleted_at')->whereIn('s.estatus', ['vigente', 'terminado'])->orderBy('s.id')
            ->get(['s.id', 's.folio', 's.estatus', 's.objeto', 'p.nombre as proyecto', 's.asignacion_id']);
        return [
            'contratista' => ['id' => $con->id, 'nombre' => $con->nombre_comercial, 'especialidad' => $con->especialidad ?? null, 'calificacion' => (float) DB::table('contratistas')->where('id', $con->id)->value('calificacion')],
            'criterios' => self::CRITERIOS,
            'indicadores' => self::indicadores($contratistaId),
            'contratos' => $contratos->map(fn ($c) => (array) $c + ['indicadores' => self::indicadores($contratistaId, $c->id)])->all(),
            'evaluaciones' => DB::table('evaluaciones_contratista as e')->leftJoin('subcontratos as s', 's.id', '=', 'e.subcontrato_id')
                ->where('e.contratista_id', $contratistaId)->orderByDesc('e.fecha_evaluacion')->orderByDesc('e.id')
                ->get(['e.*', 's.folio as contrato'])
                ->map(fn ($e) => array_merge((array) $e, [
                    'evaluador' => $usuarios[$e->evaluador_id] ?? null, 'indicadores' => json_decode((string) $e->indicadores, true),
                    'puede_borrar' => (int) $e->evaluador_id === (int) auth()->id() || (auth()->user()->rol ?? null) === 'Administrador',
                ]))->all(),
        ];
    }
}

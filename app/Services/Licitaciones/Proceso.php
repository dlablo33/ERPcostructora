<?php

namespace App\Services\Licitaciones;

use App\Models\GrupoPresupuesto;
use App\Models\Licitacion;
use App\Models\LicitacionOferta;
use App\Models\Proyecto;
use App\Models\ProyectoPartida;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Proceso de una licitación de obra pública conforme a la ley aplicable (Nuevo León por omisión:
 * Ley de Obras Públicas para el Estado y Municipios de Nuevo León). Calendario, revisión de plazos legales,
 * requisitos de las bases, garantías, acta de apertura y fallo. Los plazos sólo se revisan contra la ley de NL;
 * para otra ley se muestran sin semáforo.
 */
class Proceso
{
    public const TIPOS_PROCEDIMIENTO = [
        'licitacion_publica' => 'Licitación pública',
        'invitacion' => 'Invitación a cuando menos cinco personas',
        'adjudicacion_directa' => 'Adjudicación directa',
    ];
    public const LEYES = ['NL' => 'Ley de Obras Públicas de Nuevo León', 'federal' => 'LOPSRM (federal)', 'otra' => 'Otra'];
    public const AMBITOS = ['estatal' => 'Estatal', 'municipal' => 'Municipal', 'federal' => 'Federal', 'privada' => 'Privada'];
    public const MODALIDADES = ['precio_unitario' => 'Precios unitarios', 'precio_alzado' => 'Precio alzado', 'mixto' => 'Mixto'];
    public const CRITERIOS = ['binario_precio_bajo' => 'Binario: solvente con el precio más bajo', 'puntos_porcentajes' => 'Puntos y porcentajes'];
    public const MEDIOS = ['presencial' => 'Presencial', 'electronico' => 'Electrónico', 'mixto' => 'Mixto'];

    public const EVENTOS = [
        'publicacion' => 'Publicación de la convocatoria',
        'inscripcion_limite' => 'Límite de inscripción / compra de bases',
        'visita_sitio' => 'Visita al sitio de la obra',
        'junta_aclaraciones' => 'Junta de aclaraciones',
        'presentacion_apertura_tecnica' => 'Presentación y apertura técnica',
        'apertura_economica' => 'Apertura económica',
        'fallo' => 'Fallo',
        'firma_contrato' => 'Firma del contrato',
        'inicio_obra' => 'Inicio de la obra',
        'otro' => 'Otro',
    ];

    public const SOBRES = ['legal' => 'Documentación legal', 'tecnico' => 'Propuesta técnica', 'economico' => 'Propuesta económica'];
    public const ESTATUS_REQUISITO = ['pendiente' => 'Pendiente', 'en_proceso' => 'En proceso', 'listo' => 'Listo', 'no_aplica' => 'No aplica'];
    public const TIPOS_GARANTIA = ['seriedad' => 'Seriedad de la propuesta', 'anticipo' => 'Anticipo', 'cumplimiento' => 'Cumplimiento', 'vicios_ocultos' => 'Vicios ocultos', 'otra' => 'Otra'];
    public const FORMAS_GARANTIA = ['fianza' => 'Fianza', 'cheque' => 'Cheque cruzado', 'carta_credito' => 'Carta de crédito', 'otra' => 'Otra'];
    public const ESTATUS_GARANTIA = ['en_tramite' => 'En trámite', 'vigente' => 'Vigente', 'devuelta' => 'Devuelta', 'liberada' => 'Liberada', 'cancelada' => 'Cancelada', 'ejecutada' => 'Ejecutada'];
    public const RESULTADOS = ['ganada' => 'Ganada', 'perdida' => 'Perdida', 'desierta' => 'Desierta', 'cancelada' => 'Cancelada'];
    private const ESTADO_POR_RESULTADO = ['ganada' => 'Adjudicada', 'perdida' => 'No Adjudicada', 'desierta' => 'Desierta', 'cancelada' => 'Cancelada'];

    /** Requisitos típicos de las bases en NL (arts. 31, 32, 40, 51 y 55). Se cargan como punto de partida y se ajustan a cada convocatoria. */
    public const PLANTILLA_NL = [
        ['legal', 'L-01', 'Acta constitutiva y sus modificaciones; poder notarial del representante legal', 'Art. 31'],
        ['legal', 'L-02', 'Identificación oficial del representante legal', 'Art. 31'],
        ['legal', 'L-03', 'Comprobante de inscripción / registro en el padrón de contratistas', 'Art. 31'],
        ['legal', 'L-04', 'Constancia de situación fiscal y opinión de cumplimiento SAT (32-D) positiva', 'Art. 31'],
        ['legal', 'L-05', 'Opinión de cumplimiento IMSS e INFONAVIT', 'Art. 31'],
        ['legal', 'L-06', 'Declaración de no estar en los supuestos de impedimento para contratar', 'Art. 23 BIS'],
        ['legal', 'L-07', 'Comprobante de pago de bases / inscripción', 'Art. 31 V'],
        ['legal', 'L-08', 'Estados financieros y declaración anual (capital contable mínimo)', 'Art. 31'],
        ['tecnico', 'T-01', 'Constancia de visita al sitio de la obra', 'Art. 32 XVI'],
        ['tecnico', 'T-02', 'Manifestación de conocer las bases, el sitio y las aclaraciones de la junta', 'Art. 51'],
        ['tecnico', 'T-03', 'Experiencia y capacidad técnica (contratos similares, currículum del personal)', 'Art. 51'],
        ['tecnico', 'T-04', 'Relación de maquinaria y equipo de construcción (propio o arrendado)', 'Art. 51'],
        ['tecnico', 'T-05', 'Procedimiento constructivo y descripción de la planeación integral', 'Art. 51'],
        ['tecnico', 'T-06', 'Programas de ejecución, maquinaria, materiales y personal', 'Art. 51'],
        ['economico', 'E-01', 'Catálogo de conceptos con precios unitarios e importe total', 'Art. 55'],
        ['economico', 'E-02', 'Análisis de precios unitarios', 'Art. 55'],
        ['economico', 'E-03', 'Listados de insumos (materiales, mano de obra, maquinaria) a costo directo', 'Art. 55'],
        ['economico', 'E-04', 'Factor de salario real', 'Art. 55'],
        ['economico', 'E-05', 'Análisis de costos indirectos, financiamiento y utilidad', 'Art. 55'],
        ['economico', 'E-06', 'Costos horarios de maquinaria', 'Art. 55'],
        ['economico', 'E-07', 'Programa de erogaciones de la ejecución de los trabajos', 'Art. 55'],
        ['economico', 'E-08', 'Garantía de seriedad de la propuesta', 'Art. 40 I'],
    ];

    public function __construct(private DiasHabiles $habiles) {}

    // ==================== CALENDARIO Y PLAZOS ====================

    /** Fecha del primer evento de un tipo; con alternativa al campo viejo de la licitación. */
    public function fechaEvento(Licitacion $l, string $tipo): ?Carbon
    {
        $evento = $l->relationLoaded('eventos') ? $l->eventos->firstWhere('tipo', $tipo) : $l->eventos()->where('tipo', $tipo)->first();
        if ($evento) return Carbon::parse($evento->fecha_hora);
        return match ($tipo) {
            'publicacion' => $l->fecha_publicacion ? Carbon::parse($l->fecha_publicacion)->startOfDay() : null,
            'presentacion_apertura_tecnica' => $l->fecha_cierre ? Carbon::parse($l->fecha_cierre)->endOfDay() : null,
            'fallo' => $l->fallo_fecha ? Carbon::parse($l->fallo_fecha) : null,
            default => null,
        };
    }

    /** Momento límite para entregar la propuesta: el acto de presentación, o el fin del día de cierre. */
    public function limitePresentacion(Licitacion $l): ?Carbon
    {
        return $this->fechaEvento($l, 'presentacion_apertura_tecnica');
    }

    /**
     * Revisión de los plazos de la ley de NL contra el calendario capturado.
     * Cada regla: estado ok | falla | aviso | sin_datos, con el artículo que la funda.
     */
    public function revisarPlazos(Licitacion $l): array
    {
        if ($l->ley_aplicable !== 'NL') return [];

        $pub = $this->fechaEvento($l, 'publicacion');
        $insc = $this->fechaEvento($l, 'inscripcion_limite');
        $visita = $this->fechaEvento($l, 'visita_sitio');
        $junta = $this->fechaEvento($l, 'junta_aclaraciones');
        $pres = $this->fechaEvento($l, 'presentacion_apertura_tecnica');
        $fallo = $this->fechaEvento($l, 'fallo');
        $firma = $this->fechaEvento($l, 'firma_contrato');
        $nat = fn (?Carbon $a, ?Carbon $b) => ($a && $b) ? (int) $a->copy()->startOfDay()->diffInDays($b->copy()->startOfDay(), false) : null;
        $hab = fn (?Carbon $a, ?Carbon $b) => ($a && $b) ? $this->habiles->entre($a, $b) : null;
        $publica = $l->tipo_procedimiento === 'licitacion_publica';
        $reglas = [];
        $regla = function (string $clave, string $texto, string $articulo, ?bool $cumple, string $detalle, bool $soloAviso = false) use (&$reglas) {
            $reglas[] = ['clave' => $clave, 'regla' => $texto, 'articulo' => $articulo, 'detalle' => $detalle,
                'estado' => $cumple === null ? 'sin_datos' : ($cumple ? 'ok' : ($soloAviso ? 'aviso' : 'falla'))];
        };

        if ($l->tipo_procedimiento !== 'adjudicacion_directa') {
            $d = $nat($pub, $pres);
            $regla('plazo_propuestas', 'De la publicación a la presentación de propuestas: al menos 20 días naturales (10 hábiles si la convocante justifica urgencia)',
                'Art. 36', $d === null ? null : $d >= 20, $d === null ? 'Captura la publicación y la presentación.' : "Hay {$d} días naturales.", $d !== null && $d >= 10);
        }
        if ($publica) {
            $d = $hab($pub, $insc);
            $regla('inscripcion', 'Periodo de inscripción y venta de bases: al menos 7 días hábiles desde la publicación', 'Art. 31',
                $d === null ? null : $d >= 7, $d === null ? 'Captura el límite de inscripción.' : "Hay {$d} días hábiles.");
        }
        if ($visita) {
            $d1 = $nat($pub, $visita); $d2 = $nat($visita, $pres);
            $regla('visita', 'Visita al sitio: no antes de 8 días naturales de publicada y al menos 7 días naturales antes de la presentación', 'Art. 32 XVI',
                ($d1 === null || $d2 === null) ? null : ($d1 >= 8 && $d2 >= 7),
                ($d1 === null || $d2 === null) ? 'Falta la publicación o la presentación.' : "{$d1} días después de publicar y {$d2} antes de presentar.");
        }
        if ($junta) {
            $d = $nat($junta, $pres);
            $regla('aclaraciones', 'Modificaciones a las bases (incluida la junta de aclaraciones): a más tardar 6 días naturales antes de la presentación', 'Art. 37',
                $d === null ? null : $d >= 6, $d === null ? 'Falta la presentación.' : "La junta queda {$d} días naturales antes.");
        }
        if ($fallo || ($pres && $pres->isPast())) {
            $d = $hab($pres, $fallo ?? Carbon::today());
            $regla('fallo', 'Fallo dentro de 30 días hábiles desde la apertura técnica (se puede diferir una vez)', 'Art. 56',
                $d === null ? null : $d <= 30, $d === null ? '' : ($fallo ? "El fallo es {$d} días hábiles después." : "Van {$d} días hábiles sin fallo."), true);
        }
        if ($firma && $fallo) {
            $d = $hab($fallo, $firma);
            $regla('firma', 'Firma del contrato dentro de 15 días hábiles del fallo', 'Art. 62', $d <= 15, "La firma es {$d} días hábiles después.");
        }
        $regla('criterio', 'Evaluación binaria: gana la propuesta solvente más baja; no se permiten puntos y porcentajes', 'Arts. 32 VII y 58',
            $l->criterio_evaluacion === 'binario_precio_bajo', $l->criterio_evaluacion === 'binario_precio_bajo' ? 'Binario.' : 'Está marcado como puntos y porcentajes.');
        if ((float) $l->pct_seriedad > 0) {
            $regla('pct_seriedad', 'Garantía de seriedad: al menos el 5% del monto de la propuesta', 'Art. 40 I', (float) $l->pct_seriedad >= 5, "{$l->pct_seriedad}% capturado.");
        }
        $regla('pct_anticipo', 'Anticipo: hasta 10% para inicio y hasta 20% para materiales', 'Art. 64',
            (float) $l->pct_anticipo_inicio <= 10 && (float) $l->pct_anticipo_materiales <= 20, "{$l->pct_anticipo_inicio}% + {$l->pct_anticipo_materiales}%.");
        if ($l->tipo_procedimiento === 'invitacion') {
            $n = $l->relationLoaded('participantes') ? $l->participantes->count() : $l->participantes()->count();
            $regla('invitados', 'Invitación a cuando menos cinco personas', 'Arts. 91-94', $n === 0 ? null : $n >= 5, $n === 0 ? 'Captura a los participantes del acta.' : "{$n} participantes en el acta.", true);
        }

        return $reglas;
    }

    /**
     * Calendario con los plazos mínimos de la ley a partir de la publicación. Sólo agrega los eventos que faltan.
     * Devuelve cuántos agregó.
     */
    public function sugerirCalendario(Licitacion $l): int
    {
        $pub = $this->fechaEvento($l, 'publicacion');
        if (!$pub) throw ValidationException::withMessages(['publicacion' => 'Captura primero la fecha de publicación.']);

        $pub = $pub->copy()->setTime(9, 0);
        $visita = $this->habiles->siguienteHabil($pub->copy()->addDays(8))->setTime(10, 0);
        $junta = $this->habiles->sumar($visita, 1)->setTime(10, 0);
        // La presentación capturada (evento o fecha de cierre) manda; si no hay, el mínimo legal
        $evento = $l->eventos()->where('tipo', 'presentacion_apertura_tecnica')->first();
        $minimo = max($pub->copy()->addDays(20)->format('Y-m-d'), $visita->copy()->addDays(7)->format('Y-m-d'), $junta->copy()->addDays(6)->format('Y-m-d'));
        $pres = $evento ? Carbon::parse($evento->fecha_hora)
            : ($l->fecha_cierre ? Carbon::parse($l->fecha_cierre)->setTime(10, 0) : $this->habiles->siguienteHabil(Carbon::parse($minimo))->setTime(10, 0));
        $sugeridos = [
            'publicacion' => $pub,
            'inscripcion_limite' => $this->habiles->sumar($pub, 7)->setTime(14, 0),
            'visita_sitio' => $visita,
            'junta_aclaraciones' => $junta,
            'presentacion_apertura_tecnica' => $pres,
            'apertura_economica' => $this->habiles->siguienteHabil($pres->copy()->addDay())->setTime(10, 0),
            'fallo' => $this->habiles->sumar($pres, 30)->setTime(12, 0),
        ];
        $existentes = $l->eventos()->pluck('tipo')->all();
        $n = 0;
        foreach ($sugeridos as $tipo => $fecha) {
            if (in_array($tipo, $existentes, true)) continue;
            $l->eventos()->create(['tipo' => $tipo, 'fecha_hora' => $fecha, 'created_by' => auth()->id(),
                'notas' => $tipo === 'fallo' ? 'Fecha máxima legal; ajústala a la que publique la convocante.' : 'Sugerida con los plazos mínimos de la ley.']);
            $n++;
        }
        return $n;
    }

    // ==================== REQUISITOS Y GARANTÍAS ====================

    /** Carga la plantilla de NL sin repetir claves ya capturadas. Devuelve cuántos agregó. */
    public function cargarPlantillaRequisitos(Licitacion $l): int
    {
        $existentes = $l->requisitos()->pluck('clave')->filter()->all();
        $n = 0;
        foreach (self::PLANTILLA_NL as $i => [$sobre, $clave, $descripcion, $fundamento]) {
            if (in_array($clave, $existentes, true)) continue;
            $l->requisitos()->create(['sobre' => $sobre, 'clave' => $clave, 'descripcion' => $descripcion, 'fundamento' => $fundamento, 'orden' => $i + 1]);
            $n++;
        }
        return $n;
    }

    /** Monto base de la propuesta: la versión presentada, si no la última, si no el monto estimado. */
    public function montoPropuesta(Licitacion $l): float
    {
        $ofertas = LicitacionOferta::where('licitacion_id', $l->id);
        $o = (clone $ofertas)->whereNotNull('presentada_at')->orderByDesc('presentada_at')->first() ?? (clone $ofertas)->orderByDesc('version')->first();
        return (float) ($o->importe ?? $l->monto_estimado ?? 0);
    }

    /** Montos sugeridos de cada garantía con los porcentajes de la licitación. Antes del fallo, sobre la propuesta. */
    public function garantiasSugeridas(Licitacion $l): array
    {
        $propuesta = $this->montoPropuesta($l);
        $contrato = (float) ($l->fallo_monto ?: $propuesta);
        $calc = fn (float $base, float $pct) => ['porcentaje' => $pct, 'base' => round($base, 2), 'monto' => round($base * $pct / 100, 2)];

        return [
            'seriedad' => $calc($propuesta, (float) $l->pct_seriedad),
            'anticipo' => $calc($contrato, (float) $l->pct_anticipo_inicio + (float) $l->pct_anticipo_materiales),
            'cumplimiento' => $calc($contrato, (float) $l->pct_cumplimiento),
            'vicios_ocultos' => $calc($contrato, (float) $l->pct_vicios_ocultos),
        ];
    }

    // ==================== APERTURA Y FALLO ====================

    /** Participantes ordenados como los evalúa el criterio binario: solventes primero, del monto más bajo al más alto. */
    public function ranking(Licitacion $l): array
    {
        $lista = $l->participantes()->get()->map(function ($p) {
            $solvente = $p->solvente_tecnica !== false && $p->solvente_economica !== false && $p->monto_propuesta !== null;
            return $p->toArray() + ['solvente' => $solvente];
        })->sortBy([fn ($a, $b) => $b['solvente'] <=> $a['solvente'], fn ($a, $b) => (float) $a['monto_propuesta'] <=> (float) $b['monto_propuesta']])->values();

        $mejor = $lista->first(fn ($p) => $p['solvente']);
        $nuestra = $lista->first(fn ($p) => $p['es_nuestra']);

        return $lista->map(function ($p, $i) use ($mejor, $nuestra) {
            $p['lugar'] = $p['solvente'] ? $i + 1 : null;
            $p['dif_vs_mejor'] = ($mejor && $p['solvente'] && (float) $mejor['monto_propuesta'] > 0)
                ? round(((float) $p['monto_propuesta'] / (float) $mejor['monto_propuesta'] - 1) * 100, 2) : null;
            // Art. 62: si el ganador no firma, se puede adjudicar al siguiente si su diferencia no excede el 10%
            $p['segundo_lugar_10'] = $p['lugar'] === 2 && $p['dif_vs_mejor'] !== null && $p['dif_vs_mejor'] <= 10;
            $p['vs_nuestra'] = ($nuestra && !$p['es_nuestra'] && (float) $nuestra['monto_propuesta'] > 0 && $p['monto_propuesta'] !== null)
                ? round(((float) $p['monto_propuesta'] / (float) $nuestra['monto_propuesta'] - 1) * 100, 2) : null;
            return $p;
        })->all();
    }

    /**
     * Registra el fallo y deja la licitación en su estado final. Es el único camino a Adjudicada / No Adjudicada /
     * Desierta / Cancelada. Si se gana: la versión presentada (cuando hay ofertas), el proyecto y, opcionalmente,
     * copia el catálogo al presupuesto del proyecto con costo y precio de venta.
     */
    public function registrarFallo(Licitacion $licitacion, array $d): Licitacion
    {
        $resultado = $d['resultado'] ?? null;
        if (!isset(self::ESTADO_POR_RESULTADO[$resultado])) {
            throw ValidationException::withMessages(['resultado' => 'Resultado de fallo no válido.']);
        }

        return DB::transaction(function () use ($licitacion, $d, $resultado) {
            $l = Licitacion::lockForUpdate()->findOrFail($licitacion->id);
            if ($l->esFinal()) {
                throw ValidationException::withMessages(['resultado' => 'La licitación ya tiene un resultado final (' . $l->estado . ').']);
            }
            $ofertas = LicitacionOferta::where('licitacion_id', $l->id);
            if ((clone $ofertas)->whereNotNull('adjudicada_at')->exists()) {
                throw ValidationException::withMessages(['resultado' => 'La licitación ya tiene una versión adjudicada.']);
            }

            $monto = isset($d['monto']) && $d['monto'] !== '' ? (float) $d['monto'] : null;
            if ($resultado === 'ganada') {
                $version = null;
                if ((clone $ofertas)->exists()) {
                    $version = (clone $ofertas)->find($d['oferta_id'] ?? 0);
                    if (!$version || !$version->presentada_at) {
                        throw ValidationException::withMessages(['oferta_id' => 'Elige la versión de la oferta que se presentó.']);
                    }
                }
                $proyecto = Proyecto::lockForUpdate()->find($d['proyecto_id'] ?? 0);
                if (!$proyecto) throw ValidationException::withMessages(['proyecto_id' => 'Selecciona el proyecto de la obra.']);

                if (!empty($d['copiar_presupuesto'])) {
                    if (!$version) throw ValidationException::withMessages(['copiar_presupuesto' => 'No hay una oferta con catálogo para copiar.']);
                    $this->copiarPresupuesto($proyecto, $version);
                }
                if ($version) {
                    $version->update(['adjudicada_at' => now(), 'adjudicada_por' => auth()->id(),
                        'referencia_fallo' => $d['referencia'] ?? null, 'proyecto_id' => $proyecto->id]);
                    $monto ??= (float) $version->importe;
                }
                $l->participa = true;
                $l->fecha_participacion ??= now();
                $l->fecha_adjudicacion = now();
                $l->proyecto_id = $proyecto->id;
                $l->fallo_ganador = $d['ganador'] ?? 'Nuestra empresa';
                $l->participantes()->update(['ganador' => false]);
                $l->participantes()->where('es_nuestra', true)->update(['ganador' => true]);
            } else {
                $l->fallo_ganador = $d['ganador'] ?? null;
                if ($resultado === 'perdida' && !empty($d['ganador'])) {
                    $l->participantes()->update(['ganador' => false]);
                    $l->participantes()->where('empresa', $d['ganador'])->update(['ganador' => true]);
                }
            }

            $l->estado = self::ESTADO_POR_RESULTADO[$resultado];
            $l->fallo_resultado = $resultado;
            $l->fallo_fecha = $d['fecha'] ?? now()->toDateString();
            $l->fallo_referencia = $d['referencia'] ?? null;
            $l->fallo_monto = $monto;
            $l->fallo_observaciones = $d['observaciones'] ?? null;
            $l->fallo_por = auth()->id();
            $l->agregarEventoHistorial('Fallo registrado: ' . self::RESULTADOS[$resultado],
                trim(($d['referencia'] ?? '') . ' ' . ($l->fallo_ganador ? '· Ganador: ' . $l->fallo_ganador : '')));
            $l->save();

            if (!$l->eventos()->where('tipo', 'fallo')->exists()) {
                $l->eventos()->create(['tipo' => 'fallo', 'fecha_hora' => Carbon::parse($l->fallo_fecha)->setTime(12, 0), 'created_by' => auth()->id(), 'notas' => 'Registrado con el fallo.']);
            }

            return $l;
        });
    }

    /**
     * Copia el catálogo ofertado al presupuesto del proyecto: precio_unitario = costo (control de compras),
     * precio_venta = precio ofertado (lo que se estima y factura al cliente).
     */
    public function copiarPresupuesto(Proyecto $proyecto, LicitacionOferta $oferta): void
    {
        if ($oferta->moneda !== 'MXN' || (float) $oferta->costo <= 0) {
            throw ValidationException::withMessages(['copiar_presupuesto' => 'Para copiar al control de compras, la oferta debe tener un costo mayor a cero en MXN.']);
        }
        if (ProyectoPartida::withTrashed()->where('proyecto_id', $proyecto->id)->exists()) {
            throw ValidationException::withMessages(['copiar_presupuesto' => 'El proyecto ya tiene partidas o historial. Puedes vincularlo sin copiar el presupuesto.']);
        }

        foreach ($oferta->conceptos as $orden => $concepto) {
            ProyectoPartida::create([
                'proyecto_id' => $proyecto->id,
                'grupo_presupuesto_id' => GrupoPresupuesto::resolver($proyecto->id, [
                    'frente' => $concepto['frente'] ?? null,
                    'partida' => $concepto['partida'],
                    'subpartida' => $concepto['subpartida'] ?? null,
                ]),
                'codigo' => $concepto['codigo'], 'nombre' => $concepto['nombre'],
                'seccion' => $concepto['partida'], 'categoria' => $concepto['categoria'],
                'unidad' => $concepto['unidad'], 'cantidad' => $concepto['cantidad'],
                'precio_unitario' => $concepto['costo_unitario'],
                'precio_venta' => $concepto['precio_unitario'],
                'orden' => $orden,
            ]);
        }
    }
}

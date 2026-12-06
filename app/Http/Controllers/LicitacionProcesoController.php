<?php

namespace App\Http\Controllers;

use App\Models\Licitacion;
use App\Models\LicitacionOferta;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Licitaciones\DiasHabiles;
use App\Services\Licitaciones\Proceso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Proceso de la licitación conforme a la ley: datos del procedimiento, calendario con revisión de plazos,
 * junta de aclaraciones, requisitos de las bases, garantías, acta de apertura y fallo.
 */
class LicitacionProcesoController extends Controller
{
    /** Recursos hijos que se editan igual: crear, editar y borrar con sus reglas. */
    private const RECURSOS = ['eventos', 'aclaraciones', 'requisitos', 'garantias', 'participantes'];

    public function __construct(private Proceso $proceso)
    {
        $this->middleware('auth');
    }

    public function show(Licitacion $licitacion)
    {
        return view('proyectos.licitacion.proceso', [
            'licitacion' => $licitacion,
            'catalogos' => [
                'procedimientos' => Proceso::TIPOS_PROCEDIMIENTO, 'leyes' => Proceso::LEYES, 'ambitos' => Proceso::AMBITOS,
                'modalidades' => Proceso::MODALIDADES, 'criterios' => Proceso::CRITERIOS, 'medios' => Proceso::MEDIOS,
                'eventos' => Proceso::EVENTOS, 'sobres' => Proceso::SOBRES, 'estatus_requisito' => Proceso::ESTATUS_REQUISITO,
                'tipos_garantia' => Proceso::TIPOS_GARANTIA, 'formas_garantia' => Proceso::FORMAS_GARANTIA,
                'estatus_garantia' => Proceso::ESTATUS_GARANTIA, 'resultados' => Proceso::RESULTADOS,
                'tipos_documento' => LicitacionDocumentoController::TIPOS,
            ],
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'proyectos' => Proyecto::orderBy('nombre')->get(['id', 'nombre', 'codigo']),
            'notaHabiles' => DiasHabiles::NOTA,
        ]);
    }

    /** Todo lo que pinta la pantalla en una sola respuesta. */
    public function datos(Licitacion $licitacion)
    {
        Licitacion::refrescarEstados();
        $l = Licitacion::with(['eventos', 'aclaraciones', 'requisitos', 'garantias', 'participantes', 'cliente', 'responsable', 'proyecto'])->findOrFail($licitacion->id);

        $requisitos = $l->requisitos;
        $avance = collect(Proceso::SOBRES)->map(function ($label, $sobre) use ($requisitos) {
            $r = $requisitos->where('sobre', $sobre)->where('estatus', '!=', 'no_aplica');
            return ['label' => $label, 'total' => $r->count(), 'listos' => $r->where('estatus', 'listo')->count(),
                'pendientes_obligatorios' => $r->where('obligatorio', true)->where('estatus', '!=', 'listo')->count()];
        });
        $limite = $this->proceso->limitePresentacion($l);
        $ofertas = LicitacionOferta::where('licitacion_id', $l->id)->orderByDesc('version')
            ->get(['id', 'version', 'moneda', 'costo', 'importe', 'presentada_at', 'acuse', 'adjudicada_at', 'created_at']);

        return response()->json([
            'licitacion' => $l->only([
                'id', 'no_licitacion', 'nombre', 'descripcion', 'estado', 'participa', 'fecha_publicacion', 'fecha_cierre', 'monto_estimado', 'moneda',
                'tipo_procedimiento', 'ley_aplicable', 'ambito', 'municipio', 'area_convocante', 'modalidad_contrato', 'criterio_evaluacion', 'medio',
                'numero_plataforma', 'url_convocatoria', 'origen_recursos', 'capital_contable_minimo', 'costo_bases', 'plazo_ejecucion_dias',
                'pct_seriedad', 'pct_anticipo_inicio', 'pct_anticipo_materiales', 'pct_cumplimiento', 'pct_vicios_ocultos',
                'fallo_fecha', 'fallo_resultado', 'fallo_referencia', 'fallo_monto', 'fallo_ganador', 'fallo_observaciones', 'proyecto_id',
            ]) + [
                'cliente' => $l->nombre_cliente, 'responsable' => $l->nombre_responsable, 'proyecto' => $l->proyecto?->nombre,
                'final' => $l->esFinal(), 'dias_restantes' => $l->dias_restantes,
            ],
            'eventos' => $l->eventos,
            'plazos' => $this->proceso->revisarPlazos($l),
            'limite_presentacion' => $limite?->toIso8601String(),
            'aclaraciones' => $l->aclaraciones,
            'requisitos' => $requisitos,
            'avance_requisitos' => $avance,
            'garantias' => $l->garantias,
            'garantias_sugeridas' => $this->proceso->garantiasSugeridas($l),
            'participantes' => $this->proceso->ranking($l),
            'ofertas' => $ofertas,
            'monto_propuesta' => $this->proceso->montoPropuesta($l),
            'documentos' => collect($l->documentos ?? [])->filter(fn ($d) => !empty($d['id']))->values(),
            'historial' => array_reverse($l->historial_movimientos ?? []),
        ]);
    }

    /** Datos del procedimiento (ley, modalidad, porcentajes de garantías…). */
    public function actualizar(Request $request, Licitacion $licitacion)
    {
        $data = $request->validate([
            'tipo_procedimiento' => ['required', Rule::in(array_keys(Proceso::TIPOS_PROCEDIMIENTO))],
            'ley_aplicable' => ['required', Rule::in(array_keys(Proceso::LEYES))],
            'ambito' => ['required', Rule::in(array_keys(Proceso::AMBITOS))],
            'municipio' => 'nullable|string|max:100',
            'area_convocante' => 'nullable|string|max:200',
            'modalidad_contrato' => ['required', Rule::in(array_keys(Proceso::MODALIDADES))],
            'criterio_evaluacion' => ['required', Rule::in(array_keys(Proceso::CRITERIOS))],
            'medio' => ['required', Rule::in(array_keys(Proceso::MEDIOS))],
            'numero_plataforma' => 'nullable|string|max:100',
            'url_convocatoria' => 'nullable|url|max:500',
            'origen_recursos' => 'nullable|string|max:150',
            'capital_contable_minimo' => 'nullable|numeric|min:0|max:99999999999999',
            'costo_bases' => 'nullable|numeric|min:0|max:999999999999',
            'plazo_ejecucion_dias' => 'nullable|integer|min:1|max:3650',
            'pct_seriedad' => 'required|numeric|min:0|max:100',
            'pct_anticipo_inicio' => 'required|numeric|min:0|max:100',
            'pct_anticipo_materiales' => 'required|numeric|min:0|max:100',
            'pct_cumplimiento' => 'required|numeric|min:0|max:100',
            'pct_vicios_ocultos' => 'required|numeric|min:0|max:100',
        ]);
        if ($data['ley_aplicable'] === 'NL' && $data['criterio_evaluacion'] === 'puntos_porcentajes') {
            throw ValidationException::withMessages(['criterio_evaluacion' => 'La ley de Nuevo León prohíbe evaluar por puntos y porcentajes (art. 32 VII): el criterio es binario.']);
        }
        $licitacion->fill($data);
        $licitacion->agregarEventoHistorial('Datos del procedimiento actualizados');
        $licitacion->save();

        return response()->json(['success' => true, 'message' => 'Datos del procedimiento guardados']);
    }

    public function guardar(Request $request, Licitacion $licitacion, string $recurso, ?int $id = null)
    {
        abort_unless(in_array($recurso, self::RECURSOS, true), 404);
        $data = $request->validate($this->reglas($recurso));
        $this->validarDocumento($licitacion, $data['documento_id'] ?? null);
        if (!empty($data['fecha_emision']) && !empty($data['vigencia_hasta']) && $data['vigencia_hasta'] < $data['fecha_emision']) {
            throw ValidationException::withMessages(['vigencia_hasta' => 'La vigencia no puede terminar antes de la emisión.']);
        }

        $registro = DB::transaction(function () use ($licitacion, $recurso, $id, $data) {
            $relacion = $licitacion->{$recurso}();
            $modelo = $id ? $relacion->findOrFail($id) : $relacion->make();

            if ($recurso === 'aclaraciones' && !$id) {
                // Número consecutivo por licitación (bloqueando la licitación para que no se repita)
                Licitacion::lockForUpdate()->find($licitacion->id);
                $data['numero'] = (int) $licitacion->aclaraciones()->max('numero') + 1;
            }
            if (in_array($recurso, ['eventos', 'aclaraciones', 'garantias'], true) && !$id) $data['created_by'] = auth()->id();
            if ($recurso === 'participantes' && !empty($data['es_nuestra'])) {
                $licitacion->participantes()->when($id, fn ($q) => $q->where('id', '<>', $id))->update(['es_nuestra' => false]);
            }
            if ($recurso === 'requisitos' && !$id && !isset($data['orden'])) {
                $data['orden'] = (int) $licitacion->requisitos()->where('sobre', $data['sobre'])->max('orden') + 1;
            }

            $modelo->fill($data);
            $modelo->licitacion_id = $licitacion->id;
            $modelo->save();

            if ($recurso === 'eventos' && in_array($modelo->tipo, ['publicacion', 'presentacion_apertura_tecnica'], true)) {
                $this->sincronizarFechas($licitacion->fresh(), $modelo);
            }
            return $modelo;
        });

        return response()->json(['success' => true, 'data' => $registro, 'message' => $id ? 'Cambios guardados' : 'Registro agregado']);
    }

    public function eliminar(Licitacion $licitacion, string $recurso, int $id)
    {
        abort_unless(in_array($recurso, self::RECURSOS, true), 404);
        $licitacion->{$recurso}()->findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Registro eliminado']);
    }

    public function calendarioSugerido(Licitacion $licitacion)
    {
        $n = DB::transaction(fn () => $this->proceso->sugerirCalendario($licitacion));
        $this->sincronizarFechas($licitacion->fresh());

        return response()->json(['success' => true, 'message' => $n ? "Se agregaron {$n} evento(s) con los plazos mínimos de la ley" : 'El calendario ya tenía todos los eventos']);
    }

    public function plantillaRequisitos(Licitacion $licitacion)
    {
        $n = DB::transaction(fn () => $this->proceso->cargarPlantillaRequisitos($licitacion));

        return response()->json(['success' => true, 'message' => $n ? "Se cargaron {$n} requisitos de la plantilla de Nuevo León" : 'La plantilla ya estaba cargada']);
    }

    public function fallo(Request $request, Licitacion $licitacion)
    {
        $data = $request->validate([
            'resultado' => ['required', Rule::in(array_keys(Proceso::RESULTADOS))],
            'fecha' => 'required|date|before_or_equal:today',
            'referencia' => 'nullable|string|max:255|required_if:resultado,ganada',
            'monto' => 'nullable|numeric|min:0|max:99999999999999',
            'ganador' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string|max:2000',
            'oferta_id' => 'nullable|integer',
            'proyecto_id' => 'nullable|integer|required_if:resultado,ganada',
            'copiar_presupuesto' => 'nullable|boolean',
        ], ['referencia.required_if' => 'Captura la referencia del acta de fallo.', 'proyecto_id.required_if' => 'Selecciona el proyecto de la obra.']);

        $l = $this->proceso->registrarFallo($licitacion, $data);

        return response()->json(['success' => true, 'message' => 'Fallo registrado: ' . $l->estado]);
    }

    // ==================== apoyo ====================

    private function reglas(string $recurso): array
    {
        return match ($recurso) {
            'eventos' => [
                'tipo' => ['required', Rule::in(array_keys(Proceso::EVENTOS))],
                'fecha_hora' => 'required|date',
                'lugar' => 'nullable|string|max:255',
                'asistio' => 'nullable|boolean',
                'asistente' => 'nullable|string|max:150',
                'notas' => 'nullable|string|max:2000',
            ],
            'aclaraciones' => [
                'origen' => 'required|in:nuestra,otro_licitante,convocante',
                'pregunta' => 'required|string|max:5000',
                'respuesta' => 'nullable|string|max:5000',
                'afecta_propuesta' => 'nullable|boolean',
            ],
            'requisitos' => [
                'sobre' => ['required', Rule::in(array_keys(Proceso::SOBRES))],
                'clave' => 'nullable|string|max:20',
                'descripcion' => 'required|string|max:500',
                'fundamento' => 'nullable|string|max:100',
                'obligatorio' => 'nullable|boolean',
                'responsable_id' => 'nullable|integer|exists:users,id',
                'fecha_compromiso' => 'nullable|date',
                'estatus' => ['required', Rule::in(array_keys(Proceso::ESTATUS_REQUISITO))],
                'documento_id' => 'nullable|uuid',
                'notas' => 'nullable|string|max:2000',
                'orden' => 'nullable|integer|min:0|max:9999',
            ],
            'garantias' => [
                'tipo' => ['required', Rule::in(array_keys(Proceso::TIPOS_GARANTIA))],
                'forma' => ['required', Rule::in(array_keys(Proceso::FORMAS_GARANTIA))],
                'emisor' => 'nullable|string|max:150',
                'numero' => 'nullable|string|max:100',
                'monto' => 'required|numeric|min:0.01|max:99999999999999',
                'porcentaje' => 'nullable|numeric|min:0|max:100',
                'fecha_emision' => 'nullable|date',
                'vigencia_hasta' => 'nullable|date',
                'estatus' => ['required', Rule::in(array_keys(Proceso::ESTATUS_GARANTIA))],
                'documento_id' => 'nullable|uuid',
                'notas' => 'nullable|string|max:2000',
            ],
            'participantes' => [
                'empresa' => 'required|string|max:255',
                'rfc' => ['nullable', 'string', 'max:13', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/iu'],
                'es_nuestra' => 'nullable|boolean',
                'monto_propuesta' => 'nullable|numeric|min:0|max:99999999999999',
                'solvente_tecnica' => 'nullable|boolean',
                'solvente_economica' => 'nullable|boolean',
                'motivo_descalificacion' => 'nullable|string|max:2000',
            ],
        };
    }

    /** Un requisito o una garantía sólo se puede ligar a un archivo del expediente de la misma licitación. */
    private function validarDocumento(Licitacion $licitacion, ?string $documentoId): void
    {
        if ($documentoId && !collect($licitacion->documentos ?? [])->contains('id', $documentoId)) {
            throw ValidationException::withMessages(['documento_id' => 'El documento no está en el expediente de esta licitación.']);
        }
    }

    /**
     * La publicación y la presentación del calendario mandan sobre fecha_publicacion / fecha_cierre, que usan el
     * listado, el estado (Por Vencer / Vencida) y el dashboard.
     */
    private function sincronizarFechas(Licitacion $l, $evento = null): void
    {
        $cambios = [];
        foreach (['publicacion' => 'fecha_publicacion', 'presentacion_apertura_tecnica' => 'fecha_cierre'] as $tipo => $campo) {
            $e = $evento && $evento->tipo === $tipo ? $evento : $l->eventos()->where('tipo', $tipo)->orderBy('fecha_hora')->first();
            if ($e && optional($l->{$campo})->format('Y-m-d') !== $e->fecha_hora->format('Y-m-d')) {
                $cambios[$campo] = $e->fecha_hora->format('Y-m-d');
            }
        }
        if ($cambios) {
            $l->fill($cambios);   // fecha_cierre recalcula el estado abierto
            $l->save();
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Licitacion;
use App\Models\LicitacionOferta;
use App\Models\Proyecto;
use App\Services\Licitaciones\ImportarCatalogo;
use App\Services\Licitaciones\Proceso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LicitacionOfertaController extends Controller
{
    public function index(Request $request)
    {
        $licitaciones = Licitacion::orderByDesc('fecha_publicacion')->get(['id', 'no_licitacion', 'nombre']);
        $licitacion = Licitacion::with('proyecto')->find($request->integer('licitacion'));
        $ofertas = $licitacion ? $this->ofertas($licitacion)->orderByDesc('version')->get() : collect();
        $seleccionada = $ofertas->firstWhere('id', $request->integer('version')) ?? $ofertas->first();
        $tiposDocumento = LicitacionDocumentoController::TIPOS;
        $proyectos = Proyecto::orderBy('nombre')->get(['id', 'nombre', 'codigo']);

        return view('proyectos.licitacion.presupuestos', compact('licitaciones', 'licitacion', 'ofertas', 'seleccionada', 'proyectos', 'tiposDocumento'));
    }

    public function store(Request $request, Licitacion $licitacion)
    {
        return $this->guardarVersion($licitacion, $request->only('moneda', 'conceptos'), 90);
    }

    public function importar(Request $request, Licitacion $licitacion, ImportarCatalogo $importador)
    {
        $request->validate([
            'catalogo' => 'required|file|mimes:csv,txt,xlsx|max:4096',
            'moneda' => 'required|in:MXN,USD,EUR',
        ]);

        return $this->guardarVersion($licitacion, [
            'moneda' => $request->input('moneda'),
            'conceptos' => $importador->leer($request->file('catalogo')),
        ], ImportarCatalogo::MAX_CONCEPTOS);
    }

    public function plantilla()
    {
        return response()->streamDownload(function () {
            $archivo = fopen('php://output', 'wb');
            fputcsv($archivo, ImportarCatalogo::COLUMNAS, ',', '"', '');
            fclose($archivo);
        }, 'plantilla-oferta.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function guardarVersion(Licitacion $licitacion, array $entrada, int $limite)
    {
        $data = Validator::make($entrada, [
            'moneda' => 'required|in:MXN,USD,EUR',
            'conceptos' => 'required|array|min:1|max:' . $limite,
            'conceptos.*' => 'array:frente,partida,subpartida,codigo,nombre,categoria,unidad,cantidad,costo_unitario,precio_unitario',
            'conceptos.*.codigo' => 'required|string|max:50',
            'conceptos.*.nombre' => 'required|string|max:255',
            'conceptos.*.frente' => 'nullable|string|max:100',
            'conceptos.*.partida' => 'required|string|max:100',
            'conceptos.*.subpartida' => 'nullable|string|max:100',
            'conceptos.*.categoria' => 'required|in:materiales,mano_obra,maquinaria,subcontratos,indirectos',
            'conceptos.*.unidad' => 'required|string|max:20',
            'conceptos.*.cantidad' => 'required|numeric|decimal:0,2|min:0.01|max:9999999',
            'conceptos.*.costo_unitario' => 'required|numeric|decimal:0,2|min:0|max:9999999',
            'conceptos.*.precio_unitario' => 'required|numeric|decimal:0,2|min:0|max:9999999',
        ])->validate();

        $conceptos = array_values($data['conceptos']);
        $costo = 0;
        $importe = 0;
        foreach ($conceptos as $concepto) {
            $costoConcepto = (int) round($concepto['cantidad'] * $concepto['costo_unitario'] * 100);
            $importeConcepto = (int) round($concepto['cantidad'] * $concepto['precio_unitario'] * 100);
            if ($costoConcepto > 999999999999) {
                throw ValidationException::withMessages(['conceptos' => 'El costo de un concepto excede el límite del presupuesto de obra.']);
            }
            $costo += $costoConcepto;
            $importe += $importeConcepto;
        }
        if ($importe <= 0 || $importe >= 10000000000000000 || $costo >= 10000000000000000) {
            throw ValidationException::withMessages(['conceptos' => 'Comprueba que el importe ofertado sea positivo y esté dentro del rango permitido.']);
        }

        $oferta = DB::transaction(function () use ($licitacion, $data, $conceptos, $costo, $importe) {
            $licitacion = Licitacion::lockForUpdate()->findOrFail($licitacion->id);
            $this->validarAbierta($licitacion);
            $limite = app(Proceso::class)->limitePresentacion($licitacion);
            if ($limite && now()->greaterThan($limite)) {
                throw ValidationException::withMessages(['conceptos' => 'Ya pasó el límite de presentación (' . $limite->format('d/m/Y H:i') . '). No se pueden crear versiones nuevas.']);
            }

            return $this->ofertas($licitacion)->create([
                'licitacion_id' => $licitacion->id,
                'version' => $this->ofertas($licitacion)->max('version') + 1,
                'moneda' => $data['moneda'],
                'conceptos' => $conceptos,
                'costo' => $costo / 100,
                'importe' => $importe / 100,
                'created_by' => auth()->id(),
            ]);
        });

        return $this->volver($licitacion, $oferta, 'Versión guardada.');
    }

    public function presentar(Request $request, Licitacion $licitacion, int $oferta)
    {
        $data = $request->validate(['acuse' => 'required|string|max:255']);
        $version = DB::transaction(function () use ($licitacion, $oferta, $data) {
            $licitacion = Licitacion::lockForUpdate()->findOrFail($licitacion->id);
            $this->validarAbierta($licitacion);
            $version = $this->ofertas($licitacion)->findOrFail($oferta);
            if ($version->presentada_at) {
                throw ValidationException::withMessages(['oferta' => 'La versión ya fue presentada.']);
            }
            if ($this->ofertas($licitacion)->whereNotNull('presentada_at')->exists()) {
                throw ValidationException::withMessages(['oferta' => 'Ya hay otra versión presentada: sólo se entrega una propuesta.']);
            }
            // El acuse se puede registrar después del acto, pero la versión tuvo que existir antes del límite
            $limite = app(Proceso::class)->limitePresentacion($licitacion);
            if ($limite && $version->created_at->greaterThan($limite)) {
                throw ValidationException::withMessages(['oferta' => 'Esta versión se creó después del límite de presentación (' . $limite->format('d/m/Y H:i') . ').']);
            }
            $version->update(['presentada_at' => now(), 'presentada_por' => auth()->id(), 'acuse' => $data['acuse']]);
            $licitacion->confirmarParticipacion();
            $licitacion->agregarEventoHistorial('Oferta presentada', 'Versión ' . $version->version);
            $licitacion->save();

            return $version;
        });

        return $this->volver($licitacion, $version, 'Presentación registrada.');
    }

    /** Registrar la versión ganadora: es el fallo "ganada" del proceso (un solo camino para adjudicar). */
    public function adjudicar(Request $request, Licitacion $licitacion, int $oferta, Proceso $proceso)
    {
        $data = $request->validate([
            'referencia_fallo' => 'required|string|max:255',
            'proyecto_id' => 'required|integer',
            'copiar_presupuesto' => 'nullable|boolean',
        ]);
        $version = $this->ofertas($licitacion)->findOrFail($oferta);
        if (!$version->presentada_at) {
            throw ValidationException::withMessages(['oferta' => 'Presenta la versión antes de adjudicarla.']);
        }

        $proceso->registrarFallo($licitacion, [
            'resultado' => 'ganada', 'oferta_id' => $version->id, 'proyecto_id' => $data['proyecto_id'],
            'copiar_presupuesto' => (bool) ($data['copiar_presupuesto'] ?? false), 'referencia' => $data['referencia_fallo'],
        ]);

        return $this->volver($licitacion, $version->fresh(), 'Adjudicación vinculada al proyecto.');
    }

    private function validarAbierta(Licitacion $licitacion): void
    {
        if ($licitacion->esFinal()
            || $this->ofertas($licitacion)->whereNotNull('adjudicada_at')->exists()) {
            throw ValidationException::withMessages(['oferta' => 'La licitación ya tiene un resultado final.']);
        }
    }

    private function ofertas(Licitacion $licitacion)
    {
        return LicitacionOferta::where('licitacion_id', $licitacion->id);
    }

    private function volver(Licitacion $licitacion, LicitacionOferta $oferta, string $mensaje)
    {
        return redirect()->route('proyectos.presupuestos_licitacion', [
            'licitacion' => $licitacion->id, 'version' => $oferta->id,
        ])->with('ofertas_estado', $mensaje);
    }
}

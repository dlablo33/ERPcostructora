<?php

namespace App\Http\Controllers;

use App\Models\GrupoPresupuesto;
use App\Models\Licitacion;
use App\Models\LicitacionOferta;
use App\Models\Proyecto;
use App\Models\ProyectoPartida;
use App\Services\Licitaciones\ImportarCatalogo;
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
            $version->update(['presentada_at' => now(), 'presentada_por' => auth()->id(), 'acuse' => $data['acuse']]);
            $licitacion->confirmarParticipacion();
            $licitacion->agregarEventoHistorial('Oferta presentada', 'Versión ' . $version->version);
            $licitacion->save();

            return $version;
        });

        return $this->volver($licitacion, $version, 'Presentación registrada.');
    }

    public function adjudicar(Request $request, Licitacion $licitacion, int $oferta)
    {
        $data = $request->validate([
            'referencia_fallo' => 'required|string|max:255',
            'proyecto_id' => 'required|integer',
            'copiar_presupuesto' => 'nullable|boolean',
        ]);

        $version = DB::transaction(function () use ($licitacion, $oferta, $data) {
            $licitacion = Licitacion::lockForUpdate()->findOrFail($licitacion->id);
            $this->validarAbierta($licitacion);
            $version = $this->ofertas($licitacion)->findOrFail($oferta);
            if (!$version->presentada_at) {
                throw ValidationException::withMessages(['oferta' => 'Presenta la versión antes de adjudicarla.']);
            }
            $proyecto = Proyecto::lockForUpdate()->find($data['proyecto_id']);
            if (!$proyecto) {
                throw ValidationException::withMessages(['proyecto_id' => 'Selecciona un proyecto disponible.']);
            }

            if ($data['copiar_presupuesto'] ?? false) {
                $this->copiarPresupuesto($proyecto, $version);
            }
            $version->update([
                'adjudicada_at' => now(), 'adjudicada_por' => auth()->id(),
                'referencia_fallo' => $data['referencia_fallo'], 'proyecto_id' => $proyecto->id,
            ]);
            $licitacion->adjudicar($proyecto->id);

            return $version;
        });

        return $this->volver($licitacion, $version, 'Adjudicación vinculada al proyecto.');
    }

    private function copiarPresupuesto(Proyecto $proyecto, LicitacionOferta $oferta): void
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
                'precio_unitario' => $concepto['costo_unitario'], 'orden' => $orden,
            ]);
        }
    }

    private function validarAbierta(Licitacion $licitacion): void
    {
        if (in_array($licitacion->estado, ['Adjudicada', 'No Adjudicada', 'Cancelada', 'Rechazada'], true)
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

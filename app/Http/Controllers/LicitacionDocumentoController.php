<?php

namespace App\Http\Controllers;

use App\Models\Licitacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class LicitacionDocumentoController extends Controller
{
    public const TIPOS = [
        'convocatoria' => 'Convocatoria',
        'bases' => 'Bases',
        'anexo' => 'Anexo',
        'aclaraciones' => 'Junta de aclaraciones',
        'propuesta' => 'Propuesta',
        'acuse' => 'Acuse de entrega',
        'fallo' => 'Fallo',
        'contrato' => 'Contrato',
        'garantia' => 'Garantía / fianza',
        'visita' => 'Constancia de visita',
        'otro' => 'Otro',
    ];

    public function store(Request $request, Licitacion $licitacion)
    {
        $datos = $request->validate([
            'tipo_documento' => ['required', Rule::in(array_keys(self::TIPOS))],
            'documentos' => 'required|array|min:1|max:5',
            'documentos.*' => 'required|file|mimes:pdf,docx,xlsx,csv,txt,jpg,jpeg,png|max:15360',
        ]);

        $nuevos = [];
        $rutas = [];
        $directorio = $this->directorio($licitacion);
        try {
            foreach ($datos['documentos'] as $archivo) {
                $id = (string) Str::uuid();
                $ruta = $archivo->storeAs($directorio, $id, 'local');
                if (!$ruta) {
                    throw ValidationException::withMessages(['documentos' => 'No se pudo guardar el documento.']);
                }

                $rutas[] = $ruta;
                $nuevos[] = [
                    'id' => $id,
                    'nombre' => Str::limit($archivo->getClientOriginalName(), 200, ''),
                    'tipo' => $datos['tipo_documento'],
                    'tamano' => $archivo->getSize(),
                    'fecha' => now()->toISOString(),
                    'subido_por' => auth()->id(),
                ];
            }

            DB::transaction(function () use ($licitacion, $nuevos) {
                $actual = Licitacion::lockForUpdate()->findOrFail($licitacion->id);
                $actual->documentos = [...($actual->documentos ?? []), ...$nuevos];
                $actual->agregarEventoHistorial('Documentos agregados', count($nuevos) . ' archivo(s)');
                $actual->save();
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($rutas);
            throw $error;
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $nuevos, 'message' => count($nuevos) . ' documento(s) guardado(s)']);
        }

        return redirect()->route('proyectos.presupuestos_licitacion', ['licitacion' => $licitacion->id])
            ->with('ofertas_estado', 'Documentos guardados.');
    }

    public function descargar(Licitacion $licitacion, string $documento)
    {
        $archivo = collect($licitacion->documentos ?? [])->firstWhere('id', $documento);
        $ruta = $this->directorio($licitacion) . '/' . $documento;

        abort_unless($archivo && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->download($ruta, $archivo['nombre'], [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function directorio(Licitacion $licitacion): string
    {
        return 'licitaciones/' . $licitacion->id . '/documentos';
    }
}

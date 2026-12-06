<?php

namespace App\Http\Controllers;

use App\Services\Contratistas\Cumplimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Expediente de cumplimiento del contratista. Vista: /proyectos/contratistas/{id}/cumplimiento
 */
class CumplimientoContratistaController extends Controller
{
    public function vista($id)
    {
        $c = Cumplimiento::contratista((int) $id);
        return view('proyectos.contratistas.cumplimiento', ['contratista' => $c]);
    }

    public function estado($id)
    {
        return $this->ejecutar(function () use ($id) {
            $ev = Cumplimiento::evaluar((int) $id);
            $claves = array_keys(Cumplimiento::requisitos());
            $usuarios = DB::table('users')->pluck('name', 'id');
            return $ev + [
                'etiquetas' => Cumplimiento::ETIQUETAS,
                'contratos' => DB::table('subcontratos')->where('contratista_id', $id)->whereNull('deleted_at')->whereIn('estatus', ['vigente', 'terminado'])
                    ->orderBy('id')->get(['id', 'folio', 'estatus']),
                'otros' => DB::table('documentos_contratista')->where('contratista_id', $id)->whereNotIn('tipo_documento', $claves)->orderByDesc('id')
                    ->get(['id', 'tipo_documento', 'nombre_original', 'fecha_subida', 'fecha_vencimiento', 'observaciones']),
                'excepciones' => DB::table('cumplimiento_excepciones as x')->leftJoin('subcontratos as s', 's.id', '=', 'x.subcontrato_id')
                    ->where('x.contratista_id', $id)->orderByDesc('x.id')->limit(50)
                    ->get(['x.id', 'x.created_at', 'x.origen', 'x.monto', 'x.motivo', 'x.bloqueos', 'x.autorizado_por', 's.folio as contrato'])
                    ->map(fn ($x) => (array) $x + ['autorizo' => $usuarios[$x->autorizado_por] ?? null, 'lista' => json_decode($x->bloqueos, true)]),
                'es_admin' => (auth()->user()->rol ?? null) === 'Administrador',
            ];
        });
    }

    public function configurar(Request $request, $id)
    {
        return $this->ejecutar(fn () => Cumplimiento::configurar((int) $id, $request->all()) ?? ['message' => 'Datos actualizados']);
    }

    public function subir(Request $request, $id)
    {
        $request->validate(['archivo' => 'required|file|max:10240', 'tipo_documento' => 'required|string']);
        return $this->ejecutar(fn () => ['message' => 'Documento cargado', 'id' => Cumplimiento::subir((int) $id, $request->except('archivo'), $request->file('archivo'))]);
    }

    public function revisar(Request $request, $docId, $accion)
    {
        return $this->ejecutar(fn () => Cumplimiento::revisar((int) $docId, $accion, $request->input('motivo'))
            ?? ['message' => $accion === 'aprobar' ? 'Documento aprobado' : 'Documento rechazado']);
    }

    public function eliminar($docId)
    {
        return $this->ejecutar(function () use ($docId) {
            [$disco, $d] = Cumplimiento::archivo((int) $docId);
            if ($d->estatus === 'aprobado') throw new RuntimeException('Un documento aprobado no se borra: recházalo indicando el motivo');
            $disco->delete($d->ruta_archivo);
            DB::table('documentos_contratista')->where('id', $d->id)->delete();
            return ['message' => 'Documento eliminado'];
        });
    }

    public function descargar($docId)
    {
        try {
            [$disco, $d] = Cumplimiento::archivo((int) $docId);
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }
        return $disco->response($d->ruta_archivo, $d->nombre_original ?: basename($d->ruta_archivo));
    }

    public function semaforos()
    {
        return $this->ejecutar(fn () => ['semaforos' => Cumplimiento::semaforos(), 'bloquear_pagos' => (bool) config('contratistas.bloquear_pagos', true)]);
    }

    private function ejecutar(callable $fn)
    {
        try {
            $r = $fn();
            return response()->json(['success' => true] + (is_array($r) ? $r : []));
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Cumplimiento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error de base de datos'], 500);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Cumplimiento: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado'], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AsignacionContratista;
use App\Services\Contratistas\BitacoraContrato;
use App\Services\Contratistas\Cumplimiento;
use App\Services\Contratistas\Desempeno;
use App\Services\Contratistas\OrdenesTrabajo;
use App\Services\Contratistas\PortalAcceso;
use App\Services\Contratistas\Subcontratos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Operación del contrato desde el ERP: órdenes de trabajo, bitácora del contrato, desempeño del contratista
 * y los accesos a su portal.
 */
class ContratistaOperacionController extends Controller
{
    // ------------------------------------------------------------------ órdenes de trabajo

    public function ordenes($subcontratoId)
    {
        return $this->ejecutar(fn () => ['ordenes' => OrdenesTrabajo::lista(Subcontratos::sc((int) $subcontratoId)->id)]);
    }

    public function crearOrden(Request $request, $subcontratoId)
    {
        return $this->ejecutar(fn () => ['message' => 'Orden de trabajo emitida', 'id' => OrdenesTrabajo::crear((int) $subcontratoId, $request->all())]);
    }

    public function actualizarOrden(Request $request, $id)
    {
        return $this->ejecutar(fn () => OrdenesTrabajo::actualizar((int) $id, $request->all()) ?? ['message' => 'Orden actualizada y emitida de nuevo']);
    }

    public function accionOrden(Request $request, $id, $accion)
    {
        $msg = ['aceptar' => 'Orden aceptada', 'rechazar' => 'Orden rechazada', 'avance' => 'Avance registrado', 'terminar' => 'Orden terminada',
            'verificar' => 'Orden verificada', 'regresar' => 'Orden regresada al contratista', 'cancelar' => 'Orden cancelada'];
        return $this->ejecutar(function () use ($request, $id, $accion, $msg) {
            OrdenesTrabajo::accion((int) $id, $accion, $request->all());
            return ['message' => $msg[$accion] ?? 'Listo'];
        });
    }

    public function pdfOrden($id)
    {
        try {
            $ot = OrdenesTrabajo::ot((int) $id);
        } catch (RuntimeException $e) {
            abort(404);
        }
        $sc = Subcontratos::sc((int) $ot->subcontrato_id);
        $a = AsignacionContratista::with(['contratista.proveedor', 'proyecto'])->findOrFail($sc->asignacion_id);
        $usuarios = DB::table('users')->whereIn('id', array_filter([$ot->created_by, $ot->verificada_por]))->pluck('name', 'id');
        return Pdf::loadView('pdfs.orden-trabajo-contratista', [
            'ot' => $ot, 'sc' => $sc, 'a' => $a, 'usuarios' => $usuarios, 'dias_atraso' => OrdenesTrabajo::diasAtraso($ot),
            'empresa' => \App\Models\Config\CompanyInfo::first(), 'logo' => $this->logo(),
        ])->setPaper('letter')->stream("{$ot->folio}.pdf");
    }

    // ------------------------------------------------------------------ bitácora del contrato

    public function bitacora($subcontratoId)
    {
        return $this->ejecutar(fn () => ['entradas' => BitacoraContrato::lista(Subcontratos::sc((int) $subcontratoId)->id), 'tipos' => BitacoraContrato::TIPOS]);
    }

    public function registrarBitacora(Request $request, $subcontratoId)
    {
        $request->validate(['titulo' => 'required|string|max:200', 'descripcion' => 'required|string|max:5000', 'fotos.*' => 'nullable|image|max:8192']);
        return $this->ejecutar(fn () => ['message' => 'Nota registrada', 'id' => BitacoraContrato::registrar((int) $subcontratoId,
            $request->except('fotos'), (array) $request->file('fotos', []))]);
    }

    public function estadoBitacora(Request $request, $entryId)
    {
        return $this->ejecutar(fn () => BitacoraContrato::cambiarEstado((int) $entryId, (string) $request->input('estado'), $request->input('nota'))
            ?? ['message' => 'Estado actualizado']);
    }

    // ------------------------------------------------------------------ desempeño

    public function vistaDesempeno($contratistaId)
    {
        $c = Cumplimiento::contratista((int) $contratistaId);
        return view('proyectos.contratistas.desempeno', ['contratista' => $c]);
    }

    public function desempeno($contratistaId)
    {
        return $this->ejecutar(fn () => Desempeno::resumen((int) $contratistaId));
    }

    public function evaluar(Request $request, $contratistaId)
    {
        return $this->ejecutar(fn () => ['message' => 'Evaluación registrada', 'id' => Desempeno::evaluar((int) $contratistaId, $request->all())]);
    }

    public function eliminarEvaluacion($id)
    {
        return $this->ejecutar(fn () => Desempeno::eliminar((int) $id) ?? ['message' => 'Evaluación eliminada']);
    }

    // ------------------------------------------------------------------ accesos al portal

    public function accesos($contratistaId)
    {
        return $this->ejecutar(fn () => ['accesos' => PortalAcceso::lista(Cumplimiento::contratista((int) $contratistaId)->id)]);
    }

    public function generarAcceso(Request $request, $contratistaId)
    {
        return $this->ejecutar(function () use ($request, $contratistaId) {
            $r = PortalAcceso::generar((int) $contratistaId, $request->all());
            $msg = 'Enlace generado';
            if ($r['enviado'] === true) $msg .= ' y enviado por correo';
            if ($r['enviado'] === false) $msg .= ', pero no se pudo enviar el correo: compártelo tú';
            return $r + ['message' => $msg];
        });
    }

    public function revocarAcceso($id)
    {
        return $this->ejecutar(fn () => PortalAcceso::revocar((int) $id) ?? ['message' => 'Acceso revocado']);
    }

    private function logo(): ?string
    {
        $empresa = \App\Models\Config\CompanyInfo::first();
        if (!$empresa?->logo_path || !\Storage::disk('public')->exists($empresa->logo_path)) return null;
        $ruta = \Storage::disk('public')->path($empresa->logo_path);
        $mime = mime_content_type($ruta) ?: 'image/png';
        return str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml' ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($ruta)) : null;
    }

    private function ejecutar(callable $fn)
    {
        try {
            $r = $fn();
            return response()->json(['success' => true] + (is_array($r) ? $r : []));
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Contratistas operación: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error de base de datos'], 500);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Contratistas operación: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado'], 500);
        }
    }
}

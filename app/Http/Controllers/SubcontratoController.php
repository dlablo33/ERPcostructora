<?php

namespace App\Http\Controllers;

use App\Models\AsignacionContratista;
use App\Services\Contratistas\CfdiContratista;
use App\Services\Contratistas\EstadoCuenta;
use App\Services\Contratistas\Subcontratos;
use App\Services\Contratistas\TesoreriaContratista;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Contrato del contratista (subcontrato a precios unitarios), convenios, estimaciones y pagos.
 * Vista: /proyectos/contratistas/asignaciones/{id}/contrato
 */
class SubcontratoController extends Controller
{
    public function vista($asignacionId)
    {
        $a = AsignacionContratista::with(['contratista.proveedor', 'proyecto', 'partida'])->findOrFail($asignacionId);
        return view('proyectos.contratistas.contrato', ['asignacion' => $a]);
    }

    /** Todo lo del contrato de una asignación (o null si aún no tiene). */
    public function estado($asignacionId)
    {
        $a = AsignacionContratista::with(['contratista.proveedor', 'proyecto', 'partida'])->findOrFail($asignacionId);
        $sc = DB::table('subcontratos')->where('asignacion_id', $a->id)->whereNull('deleted_at')->first();
        $base = [
            'asignacion' => [
                'id' => $a->id, 'proyecto' => $a->proyecto?->nombre, 'proyecto_id' => $a->proyecto_id, 'partida' => $a->partida?->nombre,
                'partida_id' => $a->partida_id, 'seccion' => $a->seccion, 'fecha_inicio' => $a->fecha_inicio?->toDateString(),
                'fecha_fin' => $a->fecha_fin?->toDateString(), 'presupuesto' => (float) $a->presupuesto_asignado,
                'avance' => (float) $a->avance_porcentaje, 'status' => $a->status,
            ],
            'contratista' => ['id' => $a->contratista_id, 'nombre' => $a->contratista?->nombre_comercial, 'codigo' => $a->contratista?->codigo,
                'rfc' => $a->contratista?->proveedor?->rfc, 'especialidad' => $a->contratista?->especialidad],
            'partidas' => DB::table('proyecto_partidas')->where('proyecto_id', $a->proyecto_id)->whereNull('deleted_at')
                ->orderBy('orden')->get(['id', 'codigo', 'nombre', 'descripcion', 'seccion', 'unidad', 'cantidad', 'precio_unitario']),
            'cuentas' => DB::table('cuentas_bancarias as c')->leftJoin('bancos as b', 'b.id', '=', 'c.banco_id')->where('c.activa', true)->whereNull('c.deleted_at')
                ->orderBy('b.nombre')->get(['c.id', 'b.nombre as banco', 'c.numero_cuenta', 'c.saldo_actual', 'c.proyecto_id']),
        ];
        $ev = \App\Services\Contratistas\Cumplimiento::evaluar((int) $a->contratista_id);
        $base['cumplimiento'] = ['semaforo' => $ev['semaforo'], 'bloquear_pagos' => $ev['bloquear_pagos'], 'es_admin' => (auth()->user()->rol ?? null) === 'Administrador',
            'bloqueos' => \App\Services\Contratistas\Cumplimiento::bloqueos((int) $a->contratista_id, $sc->id ?? null)];
        if (!$sc) return response()->json(['success' => true, 'subcontrato' => null] + $base);

        $acum = Subcontratos::acumulados($sc->id);
        $firmes = DB::table('subcontrato_estimacion_conceptos as l')->join('subcontrato_estimaciones as e', 'e.id', '=', 'l.estimacion_id')
            ->where('e.subcontrato_id', $sc->id)->whereIn('e.estatus', ['autorizada', 'pagada'])->groupBy('l.concepto_id')
            ->selectRaw('l.concepto_id, sum(l.cantidad) c')->pluck('c', 'concepto_id');
        $conceptos = DB::table('subcontrato_conceptos')->where('subcontrato_id', $sc->id)->orderBy('orden')->get()->map(function ($c) use ($acum, $firmes) {
            $c->cantidad = (float) $c->cantidad;
            $c->cantidad_original = (float) $c->cantidad_original;
            $c->precio_unitario = (float) $c->precio_unitario;
            $c->importe = round($c->cantidad * $c->precio_unitario, 2);
            $c->estimado = (float) ($acum[$c->id] ?? 0);
            $c->autorizado = (float) ($firmes[$c->id] ?? 0);
            $c->disponible = round($c->cantidad - $c->estimado, 4);
            $c->avance = $c->cantidad > 0 ? round($c->autorizado / $c->cantidad * 100, 2) : 0;
            return $c;
        });
        $usuarios = DB::table('users')->pluck('name', 'id');
        $estimaciones = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $sc->id)->orderBy('numero')->get()->map(function ($e) use ($usuarios) {
            $e->pagado = round((float) DB::table('pagos_contratista')->where('estimacion_id', $e->id)->whereNull('deleted_at')->sum('monto'), 2);
            $e->revisada_por_nombre = $usuarios[$e->revisada_por] ?? null;
            $e->autorizada_por_nombre = $usuarios[$e->autorizada_por] ?? null;
            $e->lineas = DB::table('subcontrato_estimacion_conceptos')->where('estimacion_id', $e->id)->get(['concepto_id', 'cantidad', 'importe', 'observaciones']);
            return $e;
        });
        return response()->json(['success' => true, 'subcontrato' => $sc, 'conceptos' => $conceptos,
            'convenios' => DB::table('subcontrato_convenios')->where('subcontrato_id', $sc->id)->orderBy('numero')->get(),
            'estimaciones' => $estimaciones,
            'pagos' => DB::table('pagos_contratista as p')->leftJoin('pagos as t', 't.id', '=', 'p.pago_tesoreria_id')
                ->leftJoin('cuentas_bancarias as c', 'c.id', '=', 'p.cuenta_bancaria_id')->leftJoin('bancos as b', 'b.id', '=', 'c.banco_id')
                ->where('p.subcontrato_id', $sc->id)->whereNull('p.deleted_at')->orderBy('p.fecha_pago')->orderBy('p.id')
                ->get(['p.id', 'p.folio', 'p.tipo', 'p.estimacion_id', 'p.fecha_pago', 'p.monto', 'p.forma_pago', 'p.referencia', 'p.observaciones',
                    't.folio as folio_tesoreria', 'b.nombre as banco', 'c.numero_cuenta']),
            'solicitudes' => DB::table('pagos as t')->leftJoin('cuentas_bancarias as c', 'c.id', '=', 't.cuenta_bancaria_id')->leftJoin('bancos as b', 'b.id', '=', 'c.banco_id')
                ->where('t.subcontrato_id', $sc->id)->where('t.estatus', 'pendiente')->whereNull('t.deleted_at')->orderBy('t.id')
                ->get(['t.id', 't.folio', 't.tipo_pago_contratista as tipo', 't.estimacion_subcontrato_id as estimacion_id', 't.fecha_pago', 't.monto', 'b.nombre as banco', 'c.numero_cuenta']),
            'facturas' => DB::table('subcontrato_facturas')->where('subcontrato_id', $sc->id)->whereNull('deleted_at')->orderBy('id')
                ->get(['id', 'tipo', 'estimacion_id', 'uuid', 'serie', 'folio', 'fecha', 'total', 'iva', 'retencion_isr', 'retencion_iva', 'metodo_pago', 'estado_sat', 'estado_sat_at', 'avisos']),
            'estado_cuenta' => Subcontratos::estadoCuenta($sc->id)] + $base);
    }

    public function crear(Request $request, $asignacionId)
    {
        return $this->ejecutar(function () use ($request, $asignacionId) {
            $a = AsignacionContratista::findOrFail($asignacionId);
            $id = Subcontratos::crear($a, $request->all());
            if ($request->filled('conceptos')) Subcontratos::guardarConceptos($id, $request->input('conceptos'));
            return ['message' => 'Contrato creado en borrador', 'id' => $id];
        });
    }

    public function actualizar(Request $request, $id)
    {
        return $this->ejecutar(fn () => Subcontratos::actualizar((int) $id, $request->all()) ?? ['message' => 'Contrato actualizado']);
    }

    public function conceptos(Request $request, $id)
    {
        return $this->ejecutar(fn () => Subcontratos::guardarConceptos((int) $id, (array) $request->input('conceptos', [])) ?? ['message' => 'Catálogo guardado']);
    }

    public function activar($id)
    {
        return $this->ejecutar(fn () => Subcontratos::activar((int) $id) ?? ['message' => 'Contrato vigente: ya se pueden registrar anticipo y estimaciones']);
    }

    public function estatus(Request $request, $id)
    {
        return $this->ejecutar(fn () => Subcontratos::cambiarEstatus((int) $id, (string) $request->input('estatus'), $request->input('fecha_terminacion') ?: null) ?? ['message' => 'Estatus actualizado']);
    }

    public function convenio(Request $request, $id)
    {
        return $this->ejecutar(fn () => ['message' => 'Convenio registrado', 'id' => Subcontratos::convenio((int) $id, $request->all())]);
    }

    public function previsualizar(Request $request, $id)
    {
        return $this->ejecutar(function () use ($request, $id) {
            $lineas = [];
            foreach ((array) $request->input('lineas', []) as $l) $lineas[(int) $l['concepto_id']] = ($lineas[(int) $l['concepto_id']] ?? 0) + (float) $l['cantidad'];
            $pena = $request->input('pena_manual');
            return ['calculo' => Subcontratos::calcular((int) $id, $lineas, (string) $request->input('periodo_inicio'), (string) $request->input('periodo_fin'),
                $request->integer('estimacion_id') ?: null, $pena === null || $pena === '' ? null : (float) $pena)];
        });
    }

    public function guardarEstimacion(Request $request, $id, $estimacionId = null)
    {
        $request->validate(['periodo_inicio' => 'required|date', 'periodo_fin' => 'required|date', 'lineas' => 'required|array|min:1']);
        return $this->ejecutar(fn () => ['message' => $estimacionId ? 'Estimación actualizada' : 'Estimación registrada en borrador',
            'id' => Subcontratos::guardarEstimacion((int) $id, $request->all(), $estimacionId ? (int) $estimacionId : null)]);
    }

    public function actualizarEstimacion(Request $request, $estimacion)
    {
        $scId = DB::table('subcontrato_estimaciones')->where('id', $estimacion)->value('subcontrato_id');
        abort_unless($scId, 404);
        return $this->guardarEstimacion($request, $scId, $estimacion);
    }

    public function accionEstimacion(Request $request, $estimacionId, $accion)
    {
        $mensajes = ['revisar' => 'Estimación revisada', 'autorizar' => 'Estimación autorizada', 'rechazar' => 'Estimación regresada a borrador', 'cancelar' => 'Estimación cancelada'];
        return $this->ejecutar(fn () => Subcontratos::transicion((int) $estimacionId, $accion, $request->input('motivo')) ?? ['message' => $mensajes[$accion] ?? 'Listo']);
    }

    public function pago(Request $request, $id)
    {
        $request->validate(['tipo' => 'required|in:anticipo,estimacion,devolucion_fondo', 'monto' => 'required|numeric|min:0.01',
            'fecha_pago' => 'required|date', 'forma_pago' => 'required|in:transferencia,cheque,efectivo', 'cuenta_bancaria_id' => 'required|integer']);
        return $this->ejecutar(function () use ($request, $id) {
            $r = Subcontratos::registrarPago((int) $id, $request->all());
            return $r + ['message' => $r['aplicado'] ? 'Pago aplicado: salió de la cuenta y quedó en Tesorería' : 'Solicitud enviada a Tesorería para su aplicación'];
        });
    }

    public function eliminarPago($pagoId)
    {
        return $this->ejecutar(fn () => Subcontratos::eliminarPago((int) $pagoId) ?? ['message' => 'Pago eliminado']);
    }

    public function cancelarSolicitud($pagoId)
    {
        return $this->ejecutar(fn () => TesoreriaContratista::cancelarSolicitud((int) $pagoId) ?? ['message' => 'Solicitud cancelada']);
    }

    public function aplicarSolicitud(Request $request, $pagoId)
    {
        return $this->ejecutar(fn () => DB::transaction(fn () => ['message' => 'Pago aplicado', 'id' => TesoreriaContratista::aplicar((int) $pagoId, $request->only('excepcion_motivo'))]));
    }

    // ------------------------------------------------------------------ CFDI del contratista

    public function cargarFactura(Request $request, $id)
    {
        $request->validate(['xml' => 'required|file|max:2048', 'tipo' => 'required|in:anticipo,estimacion', 'estimacion_id' => 'nullable|integer']);
        return $this->ejecutar(function () use ($request, $id) {
            $fid = CfdiContratista::cargar((int) $id, $request->input('tipo'), $request->integer('estimacion_id') ?: null, (string) file_get_contents($request->file('xml')->getRealPath()));
            $f = DB::table('subcontrato_facturas')->find($fid);
            $avisos = json_decode($f->avisos ?: '[]', true);
            return ['id' => $fid, 'avisos' => $avisos, 'message' => 'CFDI ' . $f->uuid . ' validado' . ($avisos ? ' con avisos' : '')];
        });
    }

    public function eliminarFactura($facturaId)
    {
        return $this->ejecutar(fn () => CfdiContratista::eliminar((int) $facturaId) ?? ['message' => 'Factura quitada']);
    }

    public function reconsultarFactura($facturaId)
    {
        return $this->ejecutar(fn () => ['message' => 'Estatus SAT: ' . CfdiContratista::reconsultar((int) $facturaId)]);
    }

    public function xmlFactura($facturaId)
    {
        $f = DB::table('subcontrato_facturas')->where('id', $facturaId)->first();
        abort_unless($f && \Storage::exists($f->xml_path), 404);
        return response(\Storage::get($f->xml_path), 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => 'attachment; filename="' . $f->uuid . '.xml"']);
    }

    // ------------------------------------------------------------------ finiquito y estado de cuenta

    public function finiquito($id)
    {
        $sc = Subcontratos::sc((int) $id);
        abort_unless($sc->estatus === 'terminado', 422, 'El finiquito se emite con el contrato terminado');
        $a = AsignacionContratista::with(['contratista.proveedor', 'proyecto'])->findOrFail($sc->asignacion_id);
        return Pdf::loadView('pdfs.finiquito-subcontrato', [
            'sc' => $sc, 'a' => $a, 'edo' => Subcontratos::estadoCuenta($sc->id), 'empresa' => \App\Models\Config\CompanyInfo::first(), 'logo' => $this->logo(),
            'convenios' => DB::table('subcontrato_convenios')->where('subcontrato_id', $sc->id)->orderBy('numero')->get(),
            'estimaciones' => DB::table('subcontrato_estimaciones')->where('subcontrato_id', $sc->id)->whereIn('estatus', ['autorizada', 'pagada'])->orderBy('numero')->get(),
            'liberable' => Subcontratos::fondoLiberableDesde($sc),
        ])->setPaper('letter')->stream("Finiquito_{$sc->folio}.pdf");
    }

    public function estadoCuenta(Request $request, $contratistaId)
    {
        $desde = $request->input('desde') ?: null;
        $hasta = $request->input('hasta') ?: null;
        $datos = EstadoCuenta::contratista((int) $contratistaId, $desde, $hasta);
        if ($request->boolean('pdf')) {
            return Pdf::loadView('pdfs.estado-cuenta-contratista', $datos + ['empresa' => \App\Models\Config\CompanyInfo::first(), 'logo' => $this->logo()])
                ->setPaper('letter', 'landscape')->stream('Estado_cuenta_' . ($datos['contratista']->codigo ?: $contratistaId) . '.pdf');
        }
        return view('proyectos.contratistas.estado-cuenta', $datos);
    }

    private function logo(): ?string
    {
        $empresa = \App\Models\Config\CompanyInfo::first();
        if (!$empresa?->logo_path || !\Storage::disk('public')->exists($empresa->logo_path)) return null;
        $ruta = \Storage::disk('public')->path($empresa->logo_path);
        $mime = mime_content_type($ruta) ?: 'image/png';
        return str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml' ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($ruta)) : null;
    }

    /** Carátula y generador de la estimación. */
    public function pdfEstimacion($estimacionId)
    {
        $e = DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->first();
        abort_unless($e, 404);
        $sc = Subcontratos::sc($e->subcontrato_id);
        $a = AsignacionContratista::with(['contratista.proveedor', 'proyecto', 'partida'])->findOrFail($sc->asignacion_id);
        $lineas = DB::table('subcontrato_estimacion_conceptos as l')->join('subcontrato_conceptos as c', 'c.id', '=', 'l.concepto_id')
            ->where('l.estimacion_id', $e->id)->orderBy('c.orden')->get(['c.id', 'c.clave', 'c.descripcion', 'c.unidad', 'c.cantidad as contratado',
                'l.cantidad', 'l.precio_unitario', 'l.importe', 'l.observaciones']);
        // Acumulado anterior por concepto (estimaciones previas no canceladas)
        $previas = DB::table('subcontrato_estimacion_conceptos as l')->join('subcontrato_estimaciones as x', 'x.id', '=', 'l.estimacion_id')
            ->where('x.subcontrato_id', $sc->id)->where('x.numero', '<', $e->numero)->where('x.estatus', '!=', 'cancelada')
            ->groupBy('l.concepto_id')->selectRaw('l.concepto_id, sum(l.cantidad) c')->pluck('c', 'concepto_id');
        $usuarios = DB::table('users')->whereIn('id', array_filter([$e->created_by, $e->revisada_por, $e->autorizada_por]))->pluck('name', 'id');
        $empresa = \App\Models\Config\CompanyInfo::first();
        $logo = $this->logo();
        return Pdf::loadView('pdfs.estimacion-subcontrato', [
            'e' => $e, 'sc' => $sc, 'a' => $a, 'lineas' => $lineas, 'previas' => $previas, 'usuarios' => $usuarios,
            'edo' => Subcontratos::estadoCuenta($sc->id), 'empresa' => $empresa, 'logo' => $logo,
        ])->setPaper('letter', 'landscape')->stream("Estimacion_{$sc->folio}_{$e->numero}.pdf");
    }

    private function ejecutar(callable $fn)
    {
        try {
            $r = $fn();
            return response()->json(['success' => true] + (is_array($r) ? $r : []));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'No encontrado'], 404);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Subcontratos: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error de base de datos al guardar'], 500);
        } catch (\App\Services\Contratistas\CumplimientoPendiente $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'cumplimiento' => true, 'bloqueos' => $e->bloqueos], 422);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Subcontratos: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado'], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Contratistas\BitacoraContrato;
use App\Services\Contratistas\CfdiContratista;
use App\Services\Contratistas\Cumplimiento;
use App\Services\Contratistas\OrdenesTrabajo;
use App\Services\Contratistas\PortalAcceso;
use App\Services\Contratistas\Subcontratos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Portal del contratista: entra con su enlace personal y ve solo lo suyo. Captura estimaciones (quedan en
 * borrador para que el residente las revise), carga sus CFDI y documentos de cumplimiento (quedan pendientes de
 * revisión), responde y reporta órdenes de trabajo y escribe en la bitácora de sus contratos.
 */
class PortalContratistaController extends Controller
{
    public function entrar(Request $request, string $token)
    {
        $a = PortalAcceso::entrar($token, $request->ip());
        if (!$a) return response()->view('portal-contratista.invalido', [], 403);
        $request->session()->regenerate();
        $request->session()->put(PortalAcceso::SESION, ['acceso_id' => $a->id, 'contratista_id' => (int) $a->contratista_id]);
        return redirect()->route('portal-contratista.inicio');
    }

    public function salir(Request $request)
    {
        $request->session()->forget(PortalAcceso::SESION);
        $request->session()->regenerateToken();
        return response()->view('portal-contratista.invalido', ['salio' => true]);
    }

    public function inicio(Request $request)
    {
        $acceso = $request->attributes->get('portal_acceso');
        $con = Cumplimiento::contratista($this->cid($request));
        return view('portal-contratista.app', ['contratista' => $con, 'acceso' => $acceso,
            'empresa' => \App\Models\Config\CompanyInfo::first()]);
    }

    /** Resumen: contratos, cumplimiento y pendientes. */
    public function resumen(Request $request)
    {
        return $this->ejecutar(function () use ($request) {
            $cid = $this->cid($request);
            $ev = Cumplimiento::evaluar($cid);
            $contratos = DB::table('subcontratos as s')->leftJoin('proyectos as p', 'p.id', '=', 's.proyecto_id')
                ->where('s.contratista_id', $cid)->whereNull('s.deleted_at')->whereIn('s.estatus', ['vigente', 'terminado'])->orderByDesc('s.id')
                ->get(['s.id', 's.folio', 's.objeto', 's.estatus', 's.fecha_inicio', 's.fecha_fin', 'p.nombre as proyecto'])
                ->map(function ($s) {
                    $edo = Subcontratos::estadoCuenta($s->id);
                    return (array) $s + ['monto' => $edo['monto_vigente'], 'avance' => $edo['avance_fisico'], 'por_pagar' => $edo['por_pagar'],
                        'en_tesoreria' => $edo['en_tesoreria'], 'pagado' => $edo['pagado_total'], 'fin_vigente' => $edo['fin_vigente'],
                        'ot_pendientes' => DB::table('ordenes_trabajo_contratista')->where('subcontrato_id', $s->id)->where('status', 'emitida')->count()];
                })->all();
            return [
                'contratos' => $contratos,
                'cumplimiento' => [
                    'semaforo' => $ev['semaforo'], 'bloqueos' => $ev['bloqueos'], 'tipo_persona' => $ev['tipo_persona'],
                    'requisitos' => array_map(fn ($r) => array_intersect_key($r, array_flip(['clave', 'nombre', 'periodicidad', 'ambito', 'bloquea', 'ayuda', 'folio_label',
                        'pide_resultado', 'dias', 'periodo', 'subcontrato_id', 'contrato', 'estado', 'documento', 'pendiente', 'vence', 'dias_restantes', 'historial'])), $ev['requisitos']),
                ],
                'etiquetas' => Cumplimiento::ETIQUETAS,
            ];
        });
    }

    /** Detalle de un contrato propio. */
    public function contrato(Request $request, $id)
    {
        return $this->ejecutar(function () use ($request, $id) {
            $sc = $this->sc($request, (int) $id);
            $acum = Subcontratos::acumulados($sc->id);
            $conceptos = DB::table('subcontrato_conceptos')->where('subcontrato_id', $sc->id)->orderBy('orden')
                ->get(['id', 'clave', 'descripcion', 'unidad', 'cantidad', 'precio_unitario'])
                ->map(fn ($c) => ['id' => $c->id, 'clave' => $c->clave, 'descripcion' => $c->descripcion, 'unidad' => $c->unidad,
                    'cantidad' => (float) $c->cantidad, 'precio_unitario' => (float) $c->precio_unitario, 'estimado' => (float) ($acum[$c->id] ?? 0),
                    'disponible' => round((float) $c->cantidad - (float) ($acum[$c->id] ?? 0), 4)]);
            $estimaciones = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $sc->id)->orderBy('numero')
                ->get(['id', 'numero', 'periodo_inicio', 'periodo_fin', 'importe', 'iva', 'amortizacion_anticipo', 'iva_amortizacion', 'fondo_garantia', 'pena',
                    'retencion_isr', 'retencion_iva', 'neto', 'estatus', 'factura', 'motivo_rechazo', 'observaciones', 'origen'])
                ->map(fn ($e) => (array) $e + [
                    'pagado' => round((float) DB::table('pagos_contratista')->where('estimacion_id', $e->id)->whereNull('deleted_at')->sum('monto'), 2),
                    'factura_total' => round((float) $e->importe + (float) $e->iva - (float) $e->retencion_isr - (float) $e->retencion_iva, 2),
                    'lineas' => DB::table('subcontrato_estimacion_conceptos')->where('estimacion_id', $e->id)->get(['concepto_id', 'cantidad', 'importe', 'observaciones']),
                ]);
            return [
                'contrato' => ['id' => $sc->id, 'folio' => $sc->folio, 'objeto' => $sc->objeto, 'estatus' => $sc->estatus, 'fecha_inicio' => $sc->fecha_inicio,
                    'fecha_fin' => $sc->fecha_fin, 'anticipo_porcentaje' => (float) $sc->anticipo_porcentaje, 'fondo_garantia_porcentaje' => (float) $sc->fondo_garantia_porcentaje,
                    'iva_tasa' => (float) $sc->iva_tasa, 'proyecto' => DB::table('proyectos')->where('id', $sc->proyecto_id)->value('nombre')],
                'conceptos' => $conceptos,
                'estimaciones' => $estimaciones,
                'facturas' => DB::table('subcontrato_facturas')->where('subcontrato_id', $sc->id)->whereNull('deleted_at')->orderBy('id')
                    ->get(['id', 'tipo', 'estimacion_id', 'uuid', 'serie', 'folio', 'fecha', 'total', 'estado_sat', 'origen']),
                'pagos' => DB::table('pagos_contratista')->where('subcontrato_id', $sc->id)->whereNull('deleted_at')->orderBy('fecha_pago')
                    ->get(['id', 'folio', 'tipo', 'estimacion_id', 'fecha_pago', 'monto', 'forma_pago', 'referencia']),
                'ordenes' => array_map(fn ($o) => array_diff_key($o, array_flip(['created_by', 'verificada_por', 'asignacion_id', 'aceptada_por'])), OrdenesTrabajo::lista($sc->id)),
                'bitacora' => BitacoraContrato::lista($sc->id),
                'estado_cuenta' => array_intersect_key(Subcontratos::estadoCuenta($sc->id), array_flip(['monto_original', 'monto_vigente', 'convenios', 'fin_vigente',
                    'estimado_autorizado', 'estimado_en_tramite', 'por_estimar', 'avance_fisico', 'anticipo_total', 'anticipo_pagado', 'anticipo_por_amortizar',
                    'fondo_retenido', 'fondo_devuelto', 'penas', 'retenciones', 'neto_autorizado', 'pagado_total', 'por_pagar', 'en_tesoreria', 'fondo_liberable_desde'])),
                'anticipo_por_facturar' => $this->anticipoPorFacturar($sc),
                'tipos_bitacora' => BitacoraContrato::TIPOS,
            ];
        });
    }

    public function previsualizar(Request $request, $id)
    {
        return $this->ejecutar(function () use ($request, $id) {
            $sc = $this->sc($request, (int) $id);
            $estId = $request->integer('estimacion_id') ?: null;
            if ($estId) $this->estimacion($request, $estId);
            $c = Subcontratos::calcular($sc->id, $this->lineas($request), (string) $request->input('periodo_inicio'), (string) $request->input('periodo_fin'), $estId);
            unset($c['pena_calculada'], $c['pena_manual']);
            return ['calculo' => $c];
        });
    }

    public function guardarEstimacion(Request $request, $id)
    {
        $request->validate(['periodo_inicio' => 'required|date', 'periodo_fin' => 'required|date', 'lineas' => 'required|array|min:1']);
        return $this->ejecutar(function () use ($request, $id) {
            $sc = $this->sc($request, (int) $id);
            $datos = $request->only(['periodo_inicio', 'periodo_fin', 'lineas', 'observaciones', 'factura']);   // la pena manual es decisión del residente
            $estId = Subcontratos::guardarEstimacion($sc->id, $datos);
            DB::table('subcontrato_estimaciones')->where('id', $estId)->update(['origen' => 'portal', 'created_by' => null]);   // lo capturó el contratista, no un usuario del ERP
            $num = DB::table('subcontrato_estimaciones')->where('id', $estId)->value('numero');
            PortalAcceso::avisar($sc->contratista_id, "capturó la estimación {$num}", "Contrato {$sc->folio}: revísala", "/proyectos/contratistas/asignaciones/{$sc->asignacion_id}/contrato");
            return ['message' => 'Estimación capturada. Queda en borrador hasta que el residente la revise', 'id' => $estId];
        });
    }

    public function actualizarEstimacion(Request $request, $estimacionId)
    {
        $request->validate(['periodo_inicio' => 'required|date', 'periodo_fin' => 'required|date', 'lineas' => 'required|array|min:1']);
        return $this->ejecutar(function () use ($request, $estimacionId) {
            $e = $this->estimacion($request, (int) $estimacionId);
            $datos = $request->only(['periodo_inicio', 'periodo_fin', 'lineas', 'observaciones', 'factura']);
            if ($e->pena_manual) $datos['pena_manual'] = $e->pena;                 // conserva la pena que fijó el residente
            Subcontratos::guardarEstimacion((int) $e->subcontrato_id, $datos, $e->id);
            $sc = Subcontratos::sc((int) $e->subcontrato_id);
            PortalAcceso::avisar($sc->contratista_id, "corrigió la estimación {$e->numero}", "Contrato {$sc->folio}", "/proyectos/contratistas/asignaciones/{$sc->asignacion_id}/contrato");
            return ['message' => 'Estimación actualizada', 'id' => $e->id];
        });
    }

    public function pdfEstimacion(Request $request, $estimacionId)
    {
        try {
            $this->estimacion($request, (int) $estimacionId);
        } catch (RuntimeException $e) {
            abort(404);
        }
        return app(SubcontratoController::class)->pdfEstimacion($estimacionId);
    }

    public function cargarFactura(Request $request, $id)
    {
        $request->validate(['xml' => 'required|file|max:2048', 'tipo' => 'required|in:anticipo,estimacion', 'estimacion_id' => 'nullable|integer']);
        return $this->ejecutar(function () use ($request, $id) {
            $sc = $this->sc($request, (int) $id);
            $estId = $request->integer('estimacion_id') ?: null;
            if ($estId) $this->estimacion($request, $estId);
            $fid = CfdiContratista::cargar($sc->id, $request->input('tipo'), $estId, (string) file_get_contents($request->file('xml')->getRealPath()));
            DB::table('subcontrato_facturas')->where('id', $fid)->update(['origen' => 'portal', 'created_by' => null]);
            $f = DB::table('subcontrato_facturas')->find($fid);
            $avisos = json_decode($f->avisos ?: '[]', true);
            PortalAcceso::avisar($sc->contratista_id, 'cargó una factura', "Contrato {$sc->folio}: CFDI {$f->uuid} por $" . number_format((float) $f->total, 2),
                "/proyectos/contratistas/asignaciones/{$sc->asignacion_id}/contrato");
            return ['id' => $fid, 'avisos' => $avisos, 'message' => 'Factura validada y registrada' . ($avisos ? ' con avisos' : '')];
        });
    }

    public function subirDocumento(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:10240', 'tipo_documento' => 'required|string']);
        return $this->ejecutar(function () use ($request) {
            $cid = $this->cid($request);
            $datos = $request->only(['tipo_documento', 'fecha_emision', 'fecha_vencimiento', 'periodo', 'folio', 'resultado', 'subcontrato_id', 'observaciones']);
            $datos['aprobar'] = false;                                             // lo revisa la empresa
            $docId = Cumplimiento::subir($cid, $datos, $request->file('archivo'));
            DB::table('documentos_contratista')->where('id', $docId)->update(['origen' => 'portal', 'subido_por' => null, 'revisado_por' => null, 'revisado_at' => null]);
            $nombre = Cumplimiento::requisitos()[$datos['tipo_documento']]['nombre'] ?? $datos['tipo_documento'];
            PortalAcceso::avisar($cid, 'subió un documento de cumplimiento', "{$nombre}: pendiente de revisión", "/proyectos/contratistas/{$cid}/cumplimiento");
            return ['message' => 'Documento enviado. Queda pendiente de revisión', 'id' => $docId];
        });
    }

    public function archivoDocumento(Request $request, $docId)
    {
        $d = DB::table('documentos_contratista')->where('id', (int) $docId)->first();
        abort_unless($d && (int) $d->contratista_id === $this->cid($request), 404);
        try {
            [$disco, $d] = Cumplimiento::archivo((int) $docId);
        } catch (RuntimeException $e) {
            abort(404);
        }
        return $disco->response($d->ruta_archivo, $d->nombre_original ?: basename($d->ruta_archivo));
    }

    public function accionOrden(Request $request, $otId, $accion)
    {
        return $this->ejecutar(function () use ($request, $otId, $accion) {
            $cid = $this->cid($request);
            $ot = OrdenesTrabajo::accion((int) $otId, $accion, $request->only(['motivo', 'avance', 'reporte', 'fecha_terminacion']), $cid);
            $textos = ['aceptar' => 'aceptó', 'rechazar' => 'rechazó', 'avance' => 'reportó avance en', 'terminar' => 'reportó terminada'];
            if ($accion !== 'avance' || (int) $ot->avance % 25 === 0) {
                $asig = DB::table('subcontratos')->where('id', $ot->subcontrato_id)->value('asignacion_id');
                PortalAcceso::avisar($cid, ($textos[$accion] ?? $accion) . " la orden {$ot->folio}", $ot->titulo . ($accion === 'rechazar' ? ': ' . $ot->motivo_rechazo : ''),
                    "/proyectos/contratistas/asignaciones/{$asig}/contrato");
            }
            return ['message' => 'Orden ' . ['aceptar' => 'aceptada', 'rechazar' => 'rechazada', 'avance' => 'actualizada', 'terminar' => 'reportada como terminada'][$accion]];
        });
    }

    public function bitacora(Request $request, $id)
    {
        $request->validate(['titulo' => 'required|string|max:200', 'descripcion' => 'required|string|max:5000', 'fotos.*' => 'nullable|image|max:8192']);
        return $this->ejecutar(function () use ($request, $id) {
            $sc = $this->sc($request, (int) $id);
            $acceso = $request->attributes->get('portal_acceso');
            $empresa = DB::table('contratistas')->where('id', $sc->contratista_id)->value('nombre_comercial');
            $datos = $request->only(['tipo', 'titulo', 'descripcion', 'fecha', 'hora', 'personal', 'maquinaria', 'materiales']);
            if (($datos['tipo'] ?? 'nota') === 'acuerdo') throw new RuntimeException('Los acuerdos los registra el residente');
            $entrada = BitacoraContrato::registrar($sc->id, $datos, (array) $request->file('fotos', []), 'portal', "{$acceso->nombre} ({$empresa})");
            PortalAcceso::avisar($sc->contratista_id, 'escribió en la bitácora', "Contrato {$sc->folio}: " . $request->input('titulo'),
                "/proyectos/contratistas/asignaciones/{$sc->asignacion_id}/contrato");
            return ['message' => 'Nota registrada en la bitácora', 'id' => $entrada];
        });
    }

    public function estadoCuenta(Request $request)
    {
        $request->merge(['pdf' => 1]);
        return app(SubcontratoController::class)->estadoCuenta($request, $this->cid($request));
    }

    // ------------------------------------------------------------------ propiedad de los recursos

    private function cid(Request $request): int
    {
        $cid = (int) $request->attributes->get('portal_contratista_id');
        if ($cid <= 0) abort(401);
        return $cid;
    }

    private function sc(Request $request, int $id): object
    {
        $sc = DB::table('subcontratos')->where('id', $id)->where('contratista_id', $this->cid($request))->whereNull('deleted_at')
            ->whereIn('estatus', ['vigente', 'terminado'])->first();
        if (!$sc) throw new RuntimeException('Contrato no encontrado');
        return $sc;
    }

    private function estimacion(Request $request, int $id): object
    {
        $e = DB::table('subcontrato_estimaciones as e')->join('subcontratos as s', 's.id', '=', 'e.subcontrato_id')
            ->where('e.id', $id)->where('s.contratista_id', $this->cid($request))->whereNull('s.deleted_at')->first(['e.*']);
        if (!$e) throw new RuntimeException('Estimación no encontrada');
        return $e;
    }

    private function lineas(Request $request): array
    {
        $lineas = [];
        foreach ((array) $request->input('lineas', []) as $l) $lineas[(int) ($l['concepto_id'] ?? 0)] = ($lineas[(int) ($l['concepto_id'] ?? 0)] ?? 0) + (float) ($l['cantidad'] ?? 0);
        return $lineas;
    }

    private function anticipoPorFacturar(object $sc): float
    {
        $edo = Subcontratos::estadoCuenta($sc->id);
        $facturado = (float) DB::table('subcontrato_facturas')->where('subcontrato_id', $sc->id)->where('tipo', 'anticipo')->whereNull('deleted_at')->sum('total');
        return max(0, round($edo['anticipo_total'] - $facturado, 2));
    }

    private function ejecutar(callable $fn)
    {
        try {
            $r = $fn();
            return response()->json(['success' => true] + (is_array($r) ? $r : []));
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Portal contratista: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'No se pudo guardar. Intenta de nuevo'], 500);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Portal contratista: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error inesperado'], 500);
        }
    }
}

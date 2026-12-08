<?php

namespace App\Http\Controllers;

use App\Services\Licitaciones\ContratoObra;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Contrato de obra con la dependencia (cliente): catálogo, anticipo, estimaciones, convenios,
 * ajuste de costos, CFDI y finiquito. Vistas: /proyectos/contratos-obra
 */
class ContratoObraController extends Controller
{
    public function index(Request $request)
    {
        if ($request->integer('proyecto')) {
            $existente = DB::table('obra_contratos')->where('proyecto_id', $request->integer('proyecto'))->whereNull('deleted_at')
                ->where('estatus', '!=', 'cancelado')->value('id');
            if ($existente) return redirect()->route('proyectos.contratos_obra.vista', $existente);
        }
        $proyectos = DB::table('proyectos as p')->whereNull('p.deleted_at')
            ->whereNotExists(fn ($q) => $q->from('obra_contratos as c')->whereColumn('c.proyecto_id', 'p.id')->whereNull('c.deleted_at')->where('c.estatus', '!=', 'cancelado'))
            ->orderByDesc('p.id')->limit(500)->get(['p.id', 'p.codigo', 'p.nombre']);
        return view('proyectos.contratos-obra.index', ['proyectos' => $proyectos, 'proyectoId' => $request->integer('proyecto') ?: null]);
    }

    public function lista()
    {
        $filas = DB::table('obra_contratos as c')->join('proyectos as p', 'p.id', '=', 'c.proyecto_id')
            ->leftJoin('contactos as k', 'k.contacto_id', '=', 'c.contacto_id')->leftJoin('licitaciones as l', 'l.id', '=', 'c.licitacion_id')
            ->whereNull('c.deleted_at')->orderByDesc('c.id')
            ->get(['c.id', 'c.folio', 'c.numero_contrato', 'c.estatus', 'c.fecha_inicio', 'c.fecha_fin', 'p.nombre as proyecto', 'p.codigo as proyecto_codigo',
                'k.razon_social as cliente', 'l.no_licitacion']);
        foreach ($filas as $f) {
            $e = ContratoObra::estadoCuenta($f->id);
            $f->monto = $e['monto_vigente'];
            $f->avance = $e['avance_financiero'];
            $f->por_cobrar = $e['por_cobrar'];
            $f->vencido = $e['vencido'];
        }
        return response()->json(['success' => true, 'data' => $filas]);
    }

    public function crear(Request $request)
    {
        return $this->ejecutar(fn () => ['message' => 'Contrato creado en borrador', 'id' => ContratoObra::crear($request->all())]);
    }

    public function vista($id)
    {
        $c = ContratoObra::contrato((int) $id);
        $p = DB::table('proyectos')->where('id', $c->proyecto_id)->first();
        return view('proyectos.contratos-obra.contrato', ['contrato' => $c, 'proyecto' => $p]);
    }

    public function datos($id)
    {
        try {
            $c = ContratoObra::contrato((int) $id);
            ContratoObra::sincronizarCobros($c->id);
            $acum = ContratoObra::acumulados($c->id);
            $firmes = DB::table('obra_estimacion_conceptos as l')->join('obra_estimaciones as e', 'e.id', '=', 'l.estimacion_id')
                ->where('e.contrato_id', $c->id)->whereIn('e.estatus', ['autorizada', 'cobrada'])->groupBy('l.concepto_id')
                ->selectRaw('l.concepto_id, sum(l.cantidad) c')->pluck('c', 'concepto_id');
            $conceptos = DB::table('obra_conceptos')->where('contrato_id', $c->id)->orderBy('orden')->get()->map(function ($x) use ($acum, $firmes) {
                foreach (['cantidad', 'cantidad_original', 'precio_unitario'] as $k) $x->{$k} = (float) $x->{$k};
                $x->importe = round($x->cantidad * $x->precio_unitario, 2);
                $x->estimado = (float) ($acum[$x->id] ?? 0);
                $x->autorizado = (float) ($firmes[$x->id] ?? 0);
                $x->disponible = round($x->cantidad - $x->estimado, 4);
                $x->avance = $x->cantidad > 0 ? round($x->autorizado / $x->cantidad * 100, 2) : 0;
                return $x;
            });
            $facturas = DB::table('facturas as f')->leftJoin('cat_series as s', 's.cat_serie_id', '=', 'f.cat_serie_id')
                ->leftJoin('cfdi', 'cfdi.factura_id', '=', 'f.factura_id')->where('f.obra_contrato_id', $c->id)->whereNull('f.deleted_at')
                ->orderBy('f.factura_id')->get(['f.factura_id', 'f.obra_tipo', 'f.obra_estimacion_id', 'f.tipo_comprobante', 's.serie', 'f.folio', 'f.fecha',
                    'f.total', 'f.saldo_disponible', 'f.estatus', 'cfdi.timbrefiscaldigitalUUID as uuid']);
            $estimaciones = DB::table('obra_estimaciones')->where('contrato_id', $c->id)->orderBy('numero')->get()->map(function ($e) {
                $e->lineas = DB::table('obra_estimacion_conceptos')->where('estimacion_id', $e->id)->get(['concepto_id', 'cantidad', 'importe', 'observaciones']);
                $e->retenciones_detalle = json_decode((string) $e->retenciones_detalle, true) ?: [];
                $e->detalle_ajuste = json_decode((string) $e->detalle_ajuste, true) ?: [];
                $e->vencida = $e->estatus === 'autorizada' && $e->fecha_limite_pago && $e->fecha_limite_pago < now()->toDateString();
                return $e;
            });
            $c->retenciones = json_decode((string) $c->retenciones, true) ?: [];
            $c->finiquito = json_decode((string) $c->finiquito, true);
            return response()->json([
                'success' => true, 'contrato' => $c,
                'proyecto' => DB::table('proyectos')->where('id', $c->proyecto_id)->first(['id', 'codigo', 'nombre', 'ubicacion']),
                'licitacion' => $c->licitacion_id ? DB::table('licitaciones')->where('id', $c->licitacion_id)->first(['id', 'no_licitacion', 'nombre', 'area_convocante']) : null,
                'garantias_licitacion' => $c->licitacion_id ? DB::table('licitacion_garantias')->where('licitacion_id', $c->licitacion_id)->whereIn('tipo', ['anticipo', 'cumplimiento', 'vicios_ocultos'])->get() : [],
                'conceptos' => $conceptos,
                'convenios' => DB::table('obra_convenios')->where('contrato_id', $c->id)->orderBy('numero')->get(),
                'ajustes' => DB::table('obra_ajustes')->where('contrato_id', $c->id)->orderBy('numero')->get(),
                'ajuste_pendiente' => ContratoObra::calcularAjustePendiente($c->id),
                'estimaciones' => $estimaciones,
                'facturas' => $facturas,
                'estado' => ContratoObra::estadoCuenta($c->id),
                'clientes' => DB::table('contactos')->whereNull('deleted_at')->orderBy('razon_social')->get(['contacto_id', 'razon_social', 'rfc']),
                'series' => DB::table('cat_series')->where('activo', true)->whereIn('cat_tipo_comprobante', ['I', 'E'])->orderBy('serie')
                    ->get(['cat_serie_id', 'serie', 'descripcion', 'cat_tipo_comprobante']),
                'modalidades' => ContratoObra::MODALIDADES,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function actualizar(Request $request, $id)
    {
        return $this->ejecutar(fn () => ContratoObra::actualizar((int) $id, $request->all()) ?? ['message' => 'Contrato actualizado']);
    }

    public function conceptos(Request $request, $id)
    {
        return $this->ejecutar(fn () => ContratoObra::guardarConceptos((int) $id, (array) $request->input('conceptos', [])) ?? ['message' => 'Catálogo guardado']);
    }

    public function catalogoSugerido($id)
    {
        return $this->ejecutar(function () use ($id) {
            $c = ContratoObra::contrato((int) $id);
            $filas = ContratoObra::catalogoSugerido($c->proyecto_id);
            if (!$filas) throw new RuntimeException('El proyecto no tiene partidas con precio ni oferta adjudicada');
            ContratoObra::guardarConceptos($c->id, $filas);
            return ['message' => count($filas) . ' conceptos cargados del presupuesto'];
        });
    }

    public function activar($id)
    {
        return $this->ejecutar(fn () => ContratoObra::activar((int) $id) ?? ['message' => 'Contrato vigente: ya se pueden registrar anticipo y estimaciones']);
    }

    public function estatus(Request $request, $id)
    {
        return $this->ejecutar(fn () => ContratoObra::cambiarEstatus((int) $id, (string) $request->input('accion'), $request->input('fecha') ?: null) ?? ['message' => 'Estatus actualizado']);
    }

    public function anticipo(Request $request, $id)
    {
        return $this->ejecutar(fn () => ContratoObra::registrarAnticipo((int) $id, $request->all()) ?? ['message' => 'Anticipo registrado']);
    }

    public function convenio(Request $request, $id)
    {
        return $this->ejecutar(fn () => ['message' => 'Convenio registrado', 'id' => ContratoObra::convenio((int) $id, $request->all())]);
    }

    public function guardarAjuste(Request $request, $id, $ajuste = null)
    {
        return $this->ejecutar(fn () => ['message' => 'Ajuste de costos guardado', 'id' => ContratoObra::guardarAjuste((int) $id, $request->all(), $ajuste ? (int) $ajuste : null)]);
    }

    public function resolverAjuste(Request $request, $ajuste, $accion)
    {
        return $this->ejecutar(fn () => ContratoObra::resolverAjuste((int) $ajuste, (string) $accion, $request->input('oficio')) ?? ['message' => 'Ajuste actualizado']);
    }

    public function preview(Request $request, $id)
    {
        return $this->ejecutar(function () use ($request, $id) {
            $lineas = [];
            foreach ((array) $request->input('lineas', []) as $l) $lineas[(int) ($l['concepto_id'] ?? 0)] = ($lineas[(int) ($l['concepto_id'] ?? 0)] ?? 0) + (float) ($l['cantidad'] ?? 0);
            $pena = $request->filled('pena_manual') ? (float) $request->input('pena_manual') : null;
            return ['data' => ContratoObra::calcular((int) $id, $lineas, (string) $request->input('periodo_inicio'), (string) $request->input('periodo_fin'),
                $request->integer('estimacion_id') ?: null, $pena)];
        });
    }

    public function guardarEstimacion(Request $request, $id, $estimacion = null)
    {
        return $this->ejecutar(fn () => ['message' => 'Estimación guardada', 'id' => ContratoObra::guardarEstimacion((int) $id, $request->all(), $estimacion ? (int) $estimacion : null)]);
    }

    public function estimacionAjuste(Request $request, $id)
    {
        return $this->ejecutar(fn () => ['message' => 'Estimación de ajuste de costos creada', 'id' => ContratoObra::crearEstimacionAjuste((int) $id, $request->all())]);
    }

    public function transicion(Request $request, $estimacion, $accion)
    {
        return $this->ejecutar(fn () => ContratoObra::transicion((int) $estimacion, (string) $accion, $request->all()) ?? ['message' => 'Estimación actualizada']);
    }

    public function facturarAnticipo(Request $request, $id)
    {
        return $this->ejecutar(fn () => ['message' => 'Factura de anticipo creada (pendiente de timbrar)', 'factura_id' => ContratoObra::facturarAnticipo((int) $id, $request->all())]);
    }

    public function facturarEstimacion(Request $request, $estimacion)
    {
        return $this->ejecutar(fn () => ['message' => 'Factura de la estimación creada (pendiente de timbrar)', 'factura_id' => ContratoObra::facturarEstimacion((int) $estimacion, $request->all())]);
    }

    public function notaAnticipo(Request $request, $estimacion)
    {
        return $this->ejecutar(fn () => ['message' => 'Nota de aplicación de anticipo creada (pendiente de timbrar)', 'factura_id' => ContratoObra::notaAplicacionAnticipo((int) $estimacion, $request->all())]);
    }

    public function timbrar($factura)
    {
        // El timbrado no va dentro de una transacción: el motor guarda su propio estado
        try {
            $r = ContratoObra::timbrar((int) $factura);
            return response()->json(['success' => true, 'message' => 'CFDI timbrado', 'uuid' => $r['uuid'] ?? null]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('ContratoObra timbrar: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'No se pudo timbrar: ' . $e->getMessage()], 500);
        }
    }

    public function finiquito(Request $request, $id)
    {
        return $this->ejecutar(fn () => ['data' => ContratoObra::finiquito((int) $id, $request->isMethod('post'), $request->all())]
            + ($request->isMethod('post') ? ['message' => 'Finiquito registrado'] : []));
    }

    /** Carátula de la estimación con números generadores, para imprimir. */
    public function imprimir($estimacion)
    {
        $e = ContratoObra::estimacion((int) $estimacion);
        $c = ContratoObra::contrato($e->contrato_id);
        $lineas = DB::table('obra_estimacion_conceptos as l')->join('obra_conceptos as x', 'x.id', '=', 'l.concepto_id')
            ->where('l.estimacion_id', $e->id)->orderBy('x.orden')->get(['x.id', 'x.clave', 'x.descripcion', 'x.unidad', 'x.cantidad as contratado', 'l.cantidad', 'l.precio_unitario', 'l.importe', 'l.observaciones']);
        $previas = DB::table('obra_estimacion_conceptos as l')->join('obra_estimaciones as e', 'e.id', '=', 'l.estimacion_id')
            ->where('e.contrato_id', $c->id)->where('e.numero', '<', $e->numero)->whereIn('e.estatus', ['borrador', 'presentada', 'autorizada', 'cobrada'])
            ->groupBy('l.concepto_id')->selectRaw('l.concepto_id, sum(l.cantidad) c')->pluck('c', 'concepto_id');
        $acumPrevio = (float) DB::table('obra_estimaciones')->where('contrato_id', $c->id)->where('numero', '<', $e->numero)
            ->whereIn('estatus', ['autorizada', 'cobrada'])->where('tipo', 'obra')->sum('importe');
        return view('proyectos.contratos-obra.estimacion', [
            'c' => $c, 'e' => $e, 'lineas' => $lineas, 'previas' => $previas, 'acumPrevio' => $acumPrevio,
            'proyecto' => DB::table('proyectos')->where('id', $c->proyecto_id)->first(),
            'cliente' => DB::table('contactos')->where('contacto_id', $c->contacto_id)->first(),
            'retenciones' => json_decode((string) $e->retenciones_detalle, true) ?: [],
            'detalleAjuste' => json_decode((string) $e->detalle_ajuste, true) ?: [],
            'monto' => ContratoObra::montoContratado($c->id),
            'empresa' => DB::table('datos_generales')->whereNull('deleted_at')->orderByDesc('activo')->first(['razon_social', 'rfc']),
        ]);
    }

    private function ejecutar(callable $fn)
    {
        try {
            $r = DB::transaction(fn () => $fn());
            return response()->json(['success' => true] + (is_array($r) ? $r : []));
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->implode(' ')], 422);
        } catch (\Throwable $e) {
            Log::error('ContratoObra: ' . $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Comprador;
use App\Models\Inmueble;
use App\Models\VentaCobro;
use App\Models\VentaDocumento;
use App\Models\VentaInmueble;
use App\Models\VentaPostventa;
use App\Services\Ventas\EstadoCuenta;
use App\Services\Ventas\Operacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Venta y cobranza de inmuebles: prospectos, apartados, plan de pagos, cobros, expediente, comisiones y postventa. */
class VentaInmuebleController extends Controller
{
    public function index()
    {
        $ventas = VentaInmueble::with(['inmueble.proyecto:id,codigo,nombre', 'comprador:id,nombre,telefono', 'asesor:id,name', 'plan', 'cobros'])
            ->orderByDesc('id')->get();
        $filas = $ventas->map(fn ($v) => $this->fila($v))->values();

        // Cobranza: pagos con saldo de ventas activas, vencidos o que vencen en 30 días
        $cobranza = $ventas->filter(fn ($v) => $v->activa())->flatMap(function ($v) {
            return collect(EstadoCuenta::calcular($v)['filas'])->filter(fn ($f) => $f['saldo'] > 0.009 && $f['fecha'] <= now()->addDays(30)->toDateString())
                ->map(fn ($f) => $f + ['venta_id' => $v->id, 'folio' => $v->folio, 'comprador' => $v->comprador->nombre, 'telefono' => $v->comprador->telefono,
                    'inmueble' => $v->inmueble->nombre ?: $v->inmueble->clave, 'asesor' => $v->asesor?->name]);
        })->sortBy('fecha')->values();

        $compradores = Comprador::with(['asesor:id,name', 'inmuebleInteres:id,clave,nombre'])->withCount(['ventas as ventas_activas' => fn ($q) => $q->whereIn('estatus', Operacion::activas())])
            ->orderByRaw("case estatus when 'prospecto' then 0 when 'comprador' then 1 else 2 end")->orderBy('proximo_contacto')->orderByDesc('id')->get()
            ->map(fn ($c) => $this->filaComprador($c))->values();

        return view('ventas_inmuebles.index', [
            'ventas' => $filas, 'cobranza' => $cobranza, 'compradores' => $compradores, 'catalogos' => $this->catalogos(),
            'usuarios' => $this->usuarios(), 'inmueblesLibres' => $this->inmueblesLibres(),
            'cobradoMes' => (float) VentaCobro::whereNull('anulado_at')->whereBetween('fecha', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('monto'),
            'cobradoMesAnterior' => (float) VentaCobro::whereNull('anulado_at')->whereBetween('fecha', [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()])->sum('monto'),
        ]);
    }

    public function create(Request $request)
    {
        return view('ventas_inmuebles.ficha', $this->datosFicha(null, $request->integer('inmueble') ?: null, $request->integer('comprador') ?: null));
    }

    public function show($id)
    {
        return view('ventas_inmuebles.ficha', $this->datosFicha(VentaInmueble::findOrFail($id)));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'inmueble_id' => 'required|exists:inmuebles,id',
            'comprador_id' => 'nullable|required_without:nuevo_comprador.nombre|exists:compradores,id',
            'nuevo_comprador.nombre' => 'nullable|required_without:comprador_id|string|max:200',
            'nuevo_comprador.telefono' => 'nullable|string|max:30', 'nuevo_comprador.email' => 'nullable|email|max:150',
            'nuevo_comprador.rfc' => 'nullable|string|max:13',
            'asesor_id' => 'nullable|exists:users,id',
            'precio_venta' => 'required|numeric|min:1', 'descuento' => 'nullable|numeric|min:0',
            'monto_apartado' => 'nullable|numeric|min:0', 'fecha_apartado' => 'required|date', 'vence_apartado' => 'nullable|date|after_or_equal:fecha_apartado',
            'forma_pago' => ['required', Rule::in(array_keys(VentaInmueble::FORMAS_PAGO))],
            'institucion_credito' => 'nullable|string|max:120', 'monto_credito' => 'nullable|numeric|min:0',
            'comision_pct' => 'nullable|numeric|min:0|max:20', 'comisionista' => 'nullable|string|max:150',
            'notas' => 'nullable|string|max:3000',
            'cobrar_apartado' => 'boolean', 'forma_cobro' => ['nullable', Rule::in(array_keys(VentaInmueble::FORMAS_COBRO))],
            'cuenta_bancaria_id' => 'nullable|exists:cuentas_bancarias,id',
        ], [
            'comprador_id.required_without' => 'Elige un comprador o captura el nombre de uno nuevo.',
            'nuevo_comprador.nombre.required_without' => 'Elige un comprador o captura el nombre de uno nuevo.',
            'vence_apartado.after_or_equal' => 'El vencimiento del apartado no puede ser antes de la fecha de apartado.',
        ], ['inmueble_id' => 'el inmueble', 'precio_venta' => 'el precio de venta', 'fecha_apartado' => 'la fecha de apartado', 'forma_pago' => 'la forma de pago']);

        if (in_array($d['forma_pago'], ['credito_bancario', 'infonavit', 'fovissste', 'cofinavit'], true)) {
            if (!(($d['monto_credito'] ?? 0) > 0)) throw ValidationException::withMessages(['monto_credito' => 'Captura el monto del crédito.']);
            if ($d['monto_credito'] + ($d['monto_apartado'] ?? 0) > $d['precio_venta']) throw ValidationException::withMessages(['monto_credito' => 'El crédito más el apartado no pueden superar el precio.']);
        }
        $v = DB::transaction(function () use ($d) {
            $compradorId = $d['comprador_id'] ?? Comprador::create(array_filter($d['nuevo_comprador']) + ['estatus' => 'prospecto', 'origen' => 'otro',
                'asesor_id' => $d['asesor_id'] ?? auth()->id(), 'created_by' => auth()->id()])->id;
            $datos = collect($d)->only(['inmueble_id', 'asesor_id', 'precio_venta', 'descuento', 'monto_apartado', 'fecha_apartado', 'vence_apartado',
                'forma_pago', 'institucion_credito', 'monto_credito', 'comision_pct', 'comisionista', 'notas'])->map(fn ($x) => $x ?? null)->all();
            foreach (['descuento', 'monto_apartado', 'monto_credito', 'comision_pct'] as $k) $datos[$k] = $datos[$k] ?? 0;
            $datos['asesor_id'] = $datos['asesor_id'] ?? auth()->id();
            if (in_array($d['forma_pago'], ['contado', 'directo'], true)) $datos['monto_credito'] = 0;
            else $datos['estatus_credito'] = 'en_tramite';
            return Operacion::apartar($datos + ['comprador_id' => $compradorId], (bool) ($d['cobrar_apartado'] ?? false), $d['cuenta_bancaria_id'] ?? null);
        });
        return response()->json(['success' => true, 'message' => "Venta {$v->folio}: inmueble apartado", 'url' => route('inmobiliaria.ventas.show', $v->id)]);
    }

    public function update(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $d = $request->validate([
            'asesor_id' => 'nullable|exists:users,id', 'vence_apartado' => 'nullable|date',
            'precio_venta' => 'sometimes|numeric|min:1', 'descuento' => 'nullable|numeric|min:0',
            'forma_pago' => ['required', Rule::in(array_keys(VentaInmueble::FORMAS_PAGO))],
            'institucion_credito' => 'nullable|string|max:120', 'monto_credito' => 'nullable|numeric|min:0',
            'estatus_credito' => ['nullable', Rule::in(array_keys(VentaInmueble::ESTATUS_CREDITO))],
            'comision_pct' => 'nullable|numeric|min:0|max:20', 'comisionista' => 'nullable|string|max:150',
            'notaria' => 'nullable|string|max:150', 'numero_escritura' => 'nullable|string|max:50', 'fecha_aviso_pld' => 'nullable|date',
            'notas' => 'nullable|string|max:3000',
        ], [], ['precio_venta' => 'el precio de venta']);
        if (isset($d['precio_venta']) && (float) $d['precio_venta'] !== $v->precio_venta && $v->estatus !== 'apartado') {
            throw ValidationException::withMessages(['precio_venta' => 'El precio solo se cambia mientras está apartado; después es el del contrato.']);
        }
        if ($v->estatus === 'cancelada') throw ValidationException::withMessages(['estatus' => 'La venta está cancelada.']);
        foreach (['descuento', 'monto_credito', 'comision_pct'] as $k) $d[$k] = $d[$k] ?? 0;
        $precio = $d['precio_venta'] ?? $v->precio_venta;
        $d['comision_monto'] = round($precio * $d['comision_pct'] / 100, 2);
        if (in_array($d['forma_pago'], ['contado', 'directo'], true)) { $d['monto_credito'] = 0; $d['estatus_credito'] = null; }

        $antes = $v->only(['precio_venta', 'forma_pago', 'estatus_credito', 'comision_monto']);
        $v->update($d + ['updated_by' => auth()->id()]);
        $cambios = collect($antes)->filter(fn ($x, $k) => $v->wasChanged($k))->map(fn ($x, $k) => "$k: " . ($x ?? '—') . ' → ' . ($v->$k ?? '—'));
        $v->registrar('editada', $cambios->isNotEmpty() ? $cambios->implode('; ') : 'Datos actualizados.');
        if ($v->wasChanged('precio_venta') && $v->inmueble && Inmueble::ESTATUS[$v->inmueble->estatus]['vende']) $v->inmueble->update(['precio_venta' => $v->precio_venta]);

        return response()->json(['success' => true, 'message' => 'Cambios guardados'] + $this->paquete($v->fresh()));
    }

    public function cambiarEstatus(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $d = $request->validate([
            'estatus' => ['required', Rule::in(array_keys(VentaInmueble::ESTATUS))],
            'fecha' => 'nullable|date', 'comentario' => 'nullable|string|max:1000', 'motivo_cancelacion' => 'nullable|string|max:1000',
            'penalizacion' => 'nullable|numeric|min:0', 'notaria' => 'nullable|string|max:150', 'numero_escritura' => 'nullable|string|max:50',
        ]);
        $v = Operacion::cambiar($v, $d['estatus'], $d);
        return response()->json(['success' => true, 'message' => 'Venta: ' . VentaInmueble::ESTATUS[$v->estatus]['nombre']] + $this->paquete($v));
    }

    public function guardarPlan(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $d = $request->validate([
            'filas' => 'required|array|min:1|max:360',
            'filas.*.tipo' => ['required', Rule::in(array_keys(VentaInmueble::TIPOS_PLAN))],
            'filas.*.concepto' => 'required|string|max:150',
            'filas.*.fecha_vencimiento' => 'required|date',
            'filas.*.monto' => 'required|numeric|min:0.01',
        ], ['filas.*.fecha_vencimiento.required' => 'Cada pago necesita fecha.', 'filas.*.monto.min' => 'Cada pago debe ser mayor a cero.']);
        Operacion::guardarPlan($v, $d['filas']);
        return response()->json(['success' => true, 'message' => 'Plan de pagos guardado'] + $this->paquete($v->fresh()));
    }

    public function cobrar(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $d = $request->validate([
            'fecha' => 'required|date|before_or_equal:today', 'monto' => 'required|numeric|min:0.01',
            'forma' => ['required', Rule::in(array_keys(VentaInmueble::FORMAS_COBRO))],
            'referencia' => 'nullable|string|max:120', 'cuenta_bancaria_id' => 'nullable|exists:cuentas_bancarias,id', 'notas' => 'nullable|string|max:1000',
        ], ['fecha.before_or_equal' => 'No se registran cobros con fecha futura.'], ['monto' => 'el monto', 'forma' => 'la forma de pago']);
        $c = Operacion::cobrar($v, $d);
        return response()->json(['success' => true, 'message' => 'Cobro registrado' . ($c->deposito_id ? ' y enviado a Tesorería como depósito pendiente' : ''),
            'recibo' => route('inmobiliaria.ventas.recibo', $c->id)] + $this->paquete($v->fresh()));
    }

    public function anularCobro(Request $request, $cobro)
    {
        $c = VentaCobro::findOrFail($cobro);
        $d = $request->validate(['motivo' => 'required|string|max:500'], ['motivo.required' => 'Escribe el motivo de la anulación.']);
        Operacion::anularCobro($c, $d['motivo']);
        return response()->json(['success' => true, 'message' => 'Cobro anulado'] + $this->paquete($c->venta->fresh()));
    }

    public function programarComision(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $d = $request->validate(['proveedor_id' => 'nullable|exists:proveedores,id', 'fecha' => 'required|date']);
        Operacion::programarComision($v, $d['proveedor_id'] ?? null, $d['fecha']);
        return response()->json(['success' => true, 'message' => 'Comisión enviada a Programación de pagos'] + $this->paquete($v->fresh()));
    }

    public function recibo($cobro)
    {
        $c = VentaCobro::with(['venta.inmueble', 'venta.comprador', 'creador:id,name'])->findOrFail($cobro);
        $ec = EstadoCuenta::calcular($c->venta->load(['plan', 'cobros']));
        return view('ventas_inmuebles.recibo', ['c' => $c, 'v' => $c->venta, 'ec' => $ec, 'empresa' => DB::table('company_info')->first(),
            'cat' => $this->catalogos()]);
    }

    public function estadoCuenta($id)
    {
        $v = VentaInmueble::with(['inmueble.proyecto', 'comprador', 'asesor', 'plan', 'cobros'])->findOrFail($id);
        return view('ventas_inmuebles.estado-cuenta', ['v' => $v, 'ec' => EstadoCuenta::calcular($v), 'empresa' => DB::table('company_info')->first(),
            'cat' => $this->catalogos()]);
    }

    // ------------------------------------------------------------------ expediente

    public function subirDocumentos(Request $request, $id)
    {
        $v = VentaInmueble::findOrFail($id);
        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(VentaInmueble::DOCUMENTOS))],
            'archivos' => 'required|array|max:10',
            'archivos.*' => 'file|max:' . InmuebleController::MAX_ARCHIVO_KB,
        ], ['archivos.*.max' => 'Cada archivo puede pesar máximo 20 MB.']);
        foreach ($request->file('archivos') as $f) {
            if (!in_array(strtolower($f->getClientOriginalExtension()), InmuebleController::EXTENSIONES, true)) {
                throw ValidationException::withMessages(['archivos' => "{$f->getClientOriginalName()}: tipo de archivo no permitido."]);
            }
        }
        foreach ($request->file('archivos') as $f) {
            $ruta = $f->storeAs("ventas_inmuebles/{$v->id}", time() . '_' . uniqid() . '.' . strtolower($f->getClientOriginalExtension()), 'local');
            VentaDocumento::create(['venta_id' => $v->id, 'tipo' => $request->tipo, 'nombre_original' => $f->getClientOriginalName(),
                'ruta' => $ruta, 'mime_type' => $f->getMimeType(), 'tamano' => $f->getSize(), 'created_by' => auth()->id()]);
        }
        $v->registrar('documento', VentaInmueble::DOCUMENTOS[$request->tipo]['nombre'] . ': ' . count($request->file('archivos')) . ' archivo(s).');
        return response()->json(['success' => true] + $this->paquete($v->fresh()));
    }

    /** El expediente lleva datos personales: se guarda en el disco privado y solo se sirve aquí. */
    public function verDocumento(Request $request, $doc)
    {
        $a = VentaDocumento::findOrFail($doc);
        abort_unless(Storage::disk('local')->exists($a->ruta), 404);
        return $request->boolean('descargar') || !$a->esImagen()
            ? Storage::disk('local')->download($a->ruta, $a->nombre_original)
            : response()->file(Storage::disk('local')->path($a->ruta), ['Content-Type' => $a->mime_type, 'Cache-Control' => 'private, max-age=3600']);
    }

    public function eliminarDocumento($doc)
    {
        $a = VentaDocumento::findOrFail($doc);
        Storage::disk('local')->delete($a->ruta);
        $a->delete();
        $v = VentaInmueble::findOrFail($a->venta_id);
        $v->registrar('documento', "Documento eliminado: {$a->nombre_original}");
        return response()->json(['success' => true] + $this->paquete($v));
    }

    // ------------------------------------------------------------------ postventa

    public function guardarPostventa(Request $request, $id, $reporte = null)
    {
        $v = VentaInmueble::findOrFail($id);
        if (!in_array($v->estatus, ['escriturada', 'entregada'], true)) {
            throw ValidationException::withMessages(['descripcion' => 'La postventa aplica a inmuebles escriturados o entregados.']);
        }
        $d = $request->validate([
            'categoria' => ['required', Rule::in(array_keys(VentaInmueble::CATEGORIAS_POSTVENTA))], 'descripcion' => 'required|string|max:3000',
            'estatus' => ['nullable', Rule::in(array_keys(VentaInmueble::ESTATUS_POSTVENTA))], 'solucion' => 'nullable|string|max:3000',
            'responsable_id' => 'nullable|exists:users,id', 'fecha_reporte' => 'nullable|date',
        ], [], ['descripcion' => 'la descripción del reporte']);
        $d['estatus'] = $d['estatus'] ?? 'abierto';
        if ($reporte) {
            $p = VentaPostventa::where('venta_id', $v->id)->findOrFail($reporte);
            $d['fecha_cierre'] = $d['estatus'] === 'cerrado' ? ($p->fecha_cierre ?? now()->toDateString()) : null;
            $p->update($d);
        } else {
            $p = VentaPostventa::create($d + ['venta_id' => $v->id, 'fecha_reporte' => $d['fecha_reporte'] ?? now()->toDateString(), 'created_by' => auth()->id()]);
        }
        $v->registrar('postventa', VentaInmueble::CATEGORIAS_POSTVENTA[$p->categoria] . ' · ' . VentaInmueble::ESTATUS_POSTVENTA[$p->estatus]);
        return response()->json(['success' => true] + $this->paquete($v));
    }

    // ------------------------------------------------------------------ compradores

    public function guardarComprador(Request $request, $id = null)
    {
        $d = $request->validate([
            'nombre' => 'required|string|max:200', 'telefono' => 'nullable|string|max:30', 'email' => 'nullable|email|max:150',
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/i'], 'curp' => ['nullable', 'string', 'size:18'],
            'estado_civil' => ['nullable', Rule::in(array_keys(Comprador::ESTADOS_CIVILES))], 'ocupacion' => 'nullable|string|max:120',
            'domicilio' => 'nullable|string|max:500', 'origen' => ['required', Rule::in(array_keys(Comprador::ORIGENES))],
            'estatus' => ['nullable', Rule::in(array_keys(Comprador::ESTATUS))], 'presupuesto' => 'nullable|numeric|min:0',
            'forma_pago_interes' => ['nullable', Rule::in(array_keys(VentaInmueble::FORMAS_PAGO))],
            'inmueble_interes_id' => 'nullable|exists:inmuebles,id', 'interes' => 'nullable|string|max:1000',
            'proximo_contacto' => 'nullable|date', 'asesor_id' => 'nullable|exists:users,id', 'notas' => 'nullable|string|max:3000',
        ], ['rfc.regex' => 'El RFC no tiene un formato válido.', 'curp.size' => 'La CURP tiene 18 caracteres.'], ['nombre' => 'el nombre', 'origen' => 'el origen']);
        foreach (['rfc', 'curp'] as $k) if (!empty($d[$k])) $d[$k] = mb_strtoupper($d[$k]);
        if ($id) {
            $c = Comprador::findOrFail($id);
            $c->update($d);
        } else {
            $c = Comprador::create($d + ['estatus' => $d['estatus'] ?? 'prospecto', 'asesor_id' => $d['asesor_id'] ?? auth()->id(), 'created_by' => auth()->id()]);
        }
        return response()->json(['success' => true, 'message' => 'Comprador guardado',
            'comprador' => $this->filaComprador($c->fresh(['asesor:id,name', 'inmuebleInteres:id,clave,nombre'])->loadCount(['ventas as ventas_activas' => fn ($q) => $q->whereIn('estatus', Operacion::activas())]))]);
    }

    // ------------------------------------------------------------------ apoyo

    private function fila(VentaInmueble $v): array
    {
        $ec = EstadoCuenta::calcular($v);
        return [
            'id' => $v->id, 'folio' => $v->folio, 'estatus' => $v->estatus,
            'inmueble' => $v->inmueble->nombre ?: $v->inmueble->clave, 'clave' => $v->inmueble->clave, 'origen' => $v->inmueble->origen,
            'proyecto' => $v->inmueble->proyecto ? "{$v->inmueble->proyecto->codigo} · {$v->inmueble->proyecto->nombre}" : null,
            'proyecto_id' => $v->inmueble->proyecto_id,
            'comprador' => $v->comprador->nombre, 'asesor' => $v->asesor?->name, 'forma_pago' => $v->forma_pago,
            'precio' => $v->precio_venta, 'cobrado' => $ec['cobrado'], 'saldo' => $ec['saldo'], 'vencido' => $ec['vencido'], 'avance' => $ec['avance'],
            'dias_atraso' => $ec['dias_atraso'], 'siguiente' => $ec['siguiente'],
            'fecha_apartado' => $v->fecha_apartado?->toDateString(), 'vence_apartado' => $v->vence_apartado?->toDateString(),
            'fecha_contrato' => $v->fecha_contrato?->toDateString(), 'fecha_escritura' => $v->fecha_escritura?->toDateString(),
            'comision' => $v->comision_monto, 'comisionista' => $v->comisionista, 'comision_programada' => (bool) $v->comision_programacion_id,
            'url' => route('inmobiliaria.ventas.show', $v->id),
        ];
    }

    private function filaComprador(Comprador $c): array
    {
        return $c->only(['id', 'nombre', 'telefono', 'email', 'rfc', 'curp', 'estado_civil', 'ocupacion', 'domicilio', 'origen', 'estatus',
                'presupuesto', 'forma_pago_interes', 'inmueble_interes_id', 'interes', 'asesor_id', 'notas'])
            + ['proximo_contacto' => $c->proximo_contacto?->toDateString(), 'asesor' => $c->asesor?->name,
                'inmueble_interes' => $c->inmuebleInteres ? ($c->inmuebleInteres->nombre ?: $c->inmuebleInteres->clave) : null,
                'ventas_activas' => (int) ($c->ventas_activas ?? 0)];
    }

    private function paquete(VentaInmueble $v): array
    {
        $v->load(['inmueble.proyecto:id,codigo,nombre', 'comprador', 'plan', 'cobros.creador:id,name', 'documentos', 'historial.usuario:id,name',
            'postventa.responsable:id,name']);
        $ec = EstadoCuenta::calcular($v);
        $uma = VentaInmueble::uma();
        $efectivo = $v->cobros->whereNull('anulado_at')->where('forma', 'efectivo')->sum('monto');
        $prog = $v->comision_programacion_id ? DB::table('programacion_pagos')->where('id', $v->comision_programacion_id)->first(['folio', 'estatus', 'deleted_at']) : null;
        $depositos = DB::table('depositos')->whereIn('id', $v->cobros->pluck('deposito_id')->filter())->get(['id', 'folio', 'estatus', 'deleted_at'])->keyBy('id');

        return [
            'venta' => $v->only(['id', 'folio', 'estatus', 'asesor_id', 'precio_lista', 'descuento', 'precio_venta', 'monto_apartado', 'forma_pago',
                    'institucion_credito', 'monto_credito', 'estatus_credito', 'notaria', 'numero_escritura', 'comision_pct', 'comision_monto', 'comisionista',
                    'motivo_cancelacion', 'penalizacion', 'notas'])
                + collect(['fecha_apartado', 'vence_apartado', 'fecha_contrato', 'fecha_escritura', 'fecha_entrega', 'fecha_aviso_pld'])
                    ->mapWithKeys(fn ($k) => [$k => $v->$k?->toDateString()])->all(),
            'inmueble' => ['id' => $v->inmueble->id, 'clave' => $v->inmueble->clave, 'nombre' => $v->inmueble->nombre, 'estatus' => $v->inmueble->estatus,
                'direccion' => $v->inmueble->direccion(), 'url' => route('inmuebles.show', $v->inmueble->id),
                'proyecto' => $v->inmueble->proyecto ? "{$v->inmueble->proyecto->codigo} · {$v->inmueble->proyecto->nombre}" : null],
            'comprador' => $this->filaComprador($v->comprador),
            'ec' => $ec,
            'plan' => $v->plan->map(fn ($p) => ['tipo' => $p->tipo, 'concepto' => $p->concepto, 'fecha_vencimiento' => $p->fecha_vencimiento->toDateString(), 'monto' => $p->monto])->values(),
            'cobros' => $v->cobros->map(fn ($c) => ['id' => $c->id, 'fecha' => $c->fecha->toDateString(), 'monto' => $c->monto, 'forma' => $c->forma,
                'referencia' => $c->referencia, 'notas' => $c->notas, 'por' => $c->creador?->name, 'anulado' => (bool) $c->anulado_at,
                'motivo_anulacion' => $c->motivo_anulacion, 'recibo' => route('inmobiliaria.ventas.recibo', $c->id),
                'deposito' => ($dep = $depositos[$c->deposito_id] ?? null) ? ['folio' => $dep->folio, 'estatus' => $dep->deleted_at ? 'eliminado' : $dep->estatus] : null])->values(),
            'documentos' => $v->documentos->map(fn ($a) => ['id' => $a->id, 'tipo' => $a->tipo, 'nombre' => $a->nombre_original, 'imagen' => $a->esImagen(),
                'url' => route('inmobiliaria.ventas.documento', $a->id), 'fecha' => $a->created_at?->format('d/m/Y')])->values(),
            'faltantes' => Operacion::documentosFaltantes($v),
            'pld' => [
                'uma' => $uma, 'umbral_aviso' => round(VentaInmueble::UMA_AVISO * $uma, 2), 'requiere_aviso' => $v->precio_venta >= VentaInmueble::UMA_AVISO * $uma,
                'limite_efectivo' => round(VentaInmueble::UMA_EFECTIVO * $uma, 2), 'efectivo' => round($efectivo, 2),
            ],
            'comision' => ['programada' => $prog && !$prog->deleted_at ? ['folio' => $prog->folio, 'estatus' => $prog->estatus] : null],
            'postventa' => $v->postventa->map(fn ($p) => ['id' => $p->id, 'categoria' => $p->categoria, 'descripcion' => $p->descripcion, 'estatus' => $p->estatus,
                'fecha_reporte' => $p->fecha_reporte?->toDateString(), 'fecha_cierre' => $p->fecha_cierre?->toDateString(), 'solucion' => $p->solucion,
                'responsable_id' => $p->responsable_id, 'responsable' => $p->responsable?->name])->values(),
            'historial' => $v->historial->map(fn ($h) => ['accion' => $h->accion, 'de' => $h->estatus_anterior, 'a' => $h->estatus_nuevo, 'comentario' => $h->comentario,
                'usuario' => $h->usuario?->name ?? 'Sistema', 'fecha' => $h->created_at?->timezone('America/Mexico_City')->format('d/m/Y H:i')])->values(),
        ];
    }

    private function catalogos(): array
    {
        return [
            'estatus' => VentaInmueble::ESTATUS, 'formas_pago' => VentaInmueble::FORMAS_PAGO, 'estatus_credito' => VentaInmueble::ESTATUS_CREDITO,
            'tipos_plan' => VentaInmueble::TIPOS_PLAN, 'formas_cobro' => VentaInmueble::FORMAS_COBRO, 'documentos' => VentaInmueble::DOCUMENTOS,
            'categorias_postventa' => VentaInmueble::CATEGORIAS_POSTVENTA, 'estatus_postventa' => VentaInmueble::ESTATUS_POSTVENTA,
            'origenes' => Comprador::ORIGENES, 'estatus_comprador' => Comprador::ESTATUS, 'estados_civiles' => Comprador::ESTADOS_CIVILES,
            'estatus_inmueble' => Inmueble::ESTATUS,
        ];
    }

    private function usuarios()
    {
        return DB::table('users')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name']);
    }

    private function inmueblesLibres()
    {
        return Inmueble::with('proyecto:id,codigo,nombre')->whereIn('estatus', Operacion::APARTABLE)->where('destino', '!=', 'renta')
            ->whereNotExists(fn ($q) => $q->from('inm_ventas as v')->whereColumn('v.inmueble_id', 'inmuebles.id')->whereIn('v.estatus', Operacion::activas())->whereNull('v.deleted_at'))
            ->orderBy('proyecto_id')->orderBy('manzana')->orderByRaw("lpad(coalesce(lote, ''), 5, '0')")->orderBy('clave')
            ->get()->map(fn ($i) => ['id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'estatus' => $i->estatus,
                'precio_lista' => $i->precio_lista, 'proyecto' => $i->proyecto ? $i->proyecto->nombre : null,
                'texto' => ($i->nombre ? "{$i->nombre} · " : '') . $i->clave . ($i->precio_lista ? ' · $' . number_format($i->precio_lista) : '') . ($i->estatus === 'en_obra' ? ' · preventa' : '')])
            ->values();
    }

    private function datosFicha(?VentaInmueble $v, ?int $inmuebleId = null, ?int $compradorId = null): array
    {
        return [
            'paquete' => $v ? $this->paquete($v) : null,
            'nueva' => $v ? null : ['inmueble_id' => $inmuebleId, 'comprador_id' => $compradorId],
            'inmueblesLibres' => $v ? [] : $this->inmueblesLibres(),
            'compradores' => $v ? [] : Comprador::where('estatus', '!=', 'descartado')->orderBy('nombre')->get(['id', 'nombre', 'telefono', 'rfc']),
            'catalogos' => $this->catalogos(),
            'usuarios' => $this->usuarios(),
            'cuentas' => DB::table('cuentas_bancarias as c')->leftJoin('bancos as b', 'c.banco_id', '=', 'b.id')->where('c.activa', true)->whereNull('c.deleted_at')
                ->orderBy('c.id')->get(['c.id', DB::raw("coalesce(b.nombre, 'Banco') || ' · ' || right(c.numero_cuenta, 4) || ' · ' || c.titular as nombre")]),
            'proveedores' => DB::table('proveedores')->whereNull('deleted_at')->orderBy('nombre')->limit(500)->get(['id', 'nombre']),
        ];
    }
}

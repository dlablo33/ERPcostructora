<?php

namespace App\Http\Controllers;

use App\Models\Arrendamiento;
use App\Models\ArrendamientoCargo;
use App\Models\ArrendamientoCobro;
use App\Models\ArrendamientoAjuste;
use App\Models\ArrendamientoDocumento;
use App\Models\ArrendamientoGasto;
use App\Models\ArrendamientoIncidencia;
use App\Models\Inmueble;
use App\Models\Inquilino;
use App\Services\Cfdi\Catalogos;
use App\Services\Cfdi\Pagos;
use App\Services\Rentas\Cobranza;
use App\Services\Rentas\Contrato;
use App\Services\Rentas\Operacion;
use App\Support\Giro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Rentas: contratos de arrendamiento, inquilinos, expediente, inventario de entrega, terminación, cobranza y CFDI. */
class ArrendamientoController extends Controller
{
    public function index()
    {
        $contratos = Arrendamiento::with(['inmueble:id,clave,nombre,tipo,proyecto_id', 'inquilino:id,nombre,telefono', 'responsable:id,name'])
            ->orderByRaw("case estatus when 'vigente' then 0 when 'borrador' then 1 when 'terminado' then 2 else 3 end")->orderBy('fecha_fin')->get();
        $filas = $contratos->map(fn ($a) => $this->fila($a))->values();

        $disponibles = Inmueble::whereIn('destino', ['renta', 'ambos'])->whereIn('estatus', Contrato::RENTABLE)
            ->whereNotExists(fn ($q) => $q->from('arrendamientos as a')->whereColumn('a.inmueble_id', 'inmuebles.id')->whereIn('a.estatus', Arrendamiento::activos())->whereNull('a.deleted_at'))
            ->orderBy('clave')->get(['id', 'clave', 'nombre', 'tipo', 'renta_lista', 'estatus', 'destino']);
        $enRenta = Inmueble::whereIn('destino', ['renta', 'ambos'])->count();

        return view('rentas.index', [
            'contratos' => $filas,
            'disponibles' => $disponibles->map(fn ($i) => ['id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'tipo' => Inmueble::TIPOS[$i->tipo] ?? $i->tipo,
                'renta' => $i->renta_lista, 'url' => route('inmuebles.show', $i->id),
                'nuevo' => route('inmobiliaria.rentas.create', ['inmueble' => $i->id])])->values(),
            'inquilinos' => Inquilino::withCount(['arrendamientos as vigentes' => fn ($q) => $q->where('estatus', 'vigente')])->orderBy('nombre')->get()
                ->map(fn ($q) => $this->filaInquilino($q) + ['vigentes' => (int) $q->vigentes])->values(),
            'totalRentables' => $enRenta,
            'catalogos' => $this->catalogos(),
            'giroActivo' => Giro::rentas(),
        ]);
    }

    public function create(Request $request)
    {
        return view('rentas.ficha', $this->datosFicha(null, $request->integer('inmueble') ?: null));
    }

    public function show($id)
    {
        return view('rentas.ficha', $this->datosFicha(Arrendamiento::findOrFail($id)));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'inmueble_id' => 'required|exists:inmuebles,id',
            'inquilino_id' => 'nullable|exists:inquilinos,id',
            'nuevo_inquilino' => 'nullable|array',
            'nuevo_inquilino.nombre' => 'nullable|string|max:250',
            'nuevo_inquilino.tipo_persona' => ['nullable', Rule::in(array_keys(Inquilino::TIPOS))],
            'nuevo_inquilino.rfc' => 'nullable|string|max:13',
            'nuevo_inquilino.telefono' => 'nullable|string|max:30',
            'nuevo_inquilino.email' => 'nullable|email|max:150',
            'renta_mensual' => 'nullable|numeric|min:0',
            'fecha_inicio' => 'nullable|date',
            'plazo_meses' => 'nullable|integer|min:1|max:600',
            'responsable_id' => 'nullable|exists:users,id',
            'notas' => 'nullable|string|max:3000',
        ], [], ['inmueble_id' => 'el inmueble', 'renta_mensual' => 'la renta', 'fecha_inicio' => 'el inicio', 'plazo_meses' => 'el plazo']);
        $a = Contrato::crear($d);
        return response()->json(['success' => true, 'message' => "Contrato {$a->folio} creado en borrador", 'url' => route('inmobiliaria.rentas.show', $a->id)]);
    }

    public function update(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'inquilino_id' => 'sometimes|required|exists:inquilinos,id',
            'responsable_id' => 'nullable|exists:users,id',
            'fecha_firma' => 'nullable|date',
            'fecha_inicio' => 'sometimes|required|date',
            'fecha_fin' => 'sometimes|required|date',
            'plazo_meses' => 'sometimes|required|integer|min:1|max:600',
            'renovacion_automatica' => 'boolean',
            'uso' => ['sometimes', 'required', Rule::in(array_keys(Inmueble::USOS_RENTA))],
            'renta_mensual' => 'sometimes|required|numeric|min:0',
            'amueblado' => 'boolean',
            'renta_muebles' => 'nullable|numeric|min:0',
            'cuota_mantenimiento' => 'nullable|numeric|min:0',
            'dia_pago' => 'sometimes|required|integer|min:1|max:31',
            'dias_gracia' => 'nullable|integer|min:0|max:30',
            'moratorio_pct' => 'nullable|numeric|min:0|max:20',
            'incremento_tipo' => ['sometimes', 'required', Rule::in(array_keys(Arrendamiento::INCREMENTOS))],
            'incremento_pct' => 'nullable|numeric|min:0|max:50',
            'deposito_meses' => 'nullable|numeric|min:0|max:12',
            'deposito_monto' => 'nullable|numeric|min:0',
            'garantia_tipo' => ['sometimes', 'required', Rule::in(array_keys(Arrendamiento::GARANTIAS))],
            'fiador' => 'nullable|array', 'fiador.nombre' => 'nullable|string|max:200', 'fiador.telefono' => 'nullable|string|max:30',
            'fiador.domicilio' => 'nullable|string|max:500', 'fiador.inmueble_garantia' => 'nullable|string|max:500', 'fiador.folio_registro' => 'nullable|string|max:100',
            'poliza' => 'nullable|array', 'poliza.empresa' => 'nullable|string|max:150', 'poliza.numero' => 'nullable|string|max:60',
            'poliza.vigencia' => 'nullable|date', 'poliza.costo' => 'nullable|numeric|min:0',
            'penalizacion_meses' => 'nullable|numeric|min:0|max:24',
            'uso_permitido' => 'nullable|string|max:1000',
            'servicios' => 'nullable|array', 'servicios.*' => Rule::in(['inquilino', 'arrendador', 'no_aplica']),
            'ocupantes' => 'nullable|integer|min:0|max:999',
            'mascotas' => 'boolean',
            'fecha_aviso_pld' => 'nullable|date',
            'notas' => 'nullable|string|max:3000',
        ], [], ['renta_mensual' => 'la renta', 'fecha_inicio' => 'el inicio', 'fecha_fin' => 'el fin', 'dia_pago' => 'el día de pago',
            'moratorio_pct' => 'el interés moratorio', 'deposito_monto' => 'el depósito', 'renta_muebles' => 'la renta de muebles']);
        foreach (['renta_muebles', 'cuota_mantenimiento', 'dias_gracia', 'moratorio_pct', 'incremento_pct', 'deposito_meses', 'deposito_monto', 'penalizacion_meses'] as $k) {
            if (array_key_exists($k, $d)) $d[$k] = $d[$k] ?? 0;
        }
        $this->ejecutar(fn () => Contrato::actualizar($a, $d));
        return response()->json(['success' => true, 'message' => 'Contrato guardado'] + $this->paquete($a->fresh()));
    }

    public function firmar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['fecha_firma' => 'nullable|date|before_or_equal:today', 'comentario' => 'nullable|string|max:1000'],
            ['fecha_firma.before_or_equal' => 'La firma no puede tener fecha futura.']);
        Contrato::firmar($a, $d);
        return response()->json(['success' => true, 'message' => "Contrato {$a->folio} firmado: el inmueble queda rentado"] + $this->paquete($a->fresh()));
    }

    public function terminar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'fecha' => 'required|date', 'motivo' => ['required', Rule::in(array_keys(Arrendamiento::MOTIVOS_TERMINACION))],
            'comentario' => 'nullable|string|max:2000',
        ], [], ['fecha' => 'la fecha de terminación', 'motivo' => 'el motivo']);
        Contrato::terminar($a, $d);
        return response()->json(['success' => true, 'message' => "Contrato {$a->folio} terminado: el inmueble vuelve a estar disponible para renta"] + $this->paquete($a->fresh()));
    }

    public function cancelar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['motivo' => 'required|string|max:1000'], ['motivo.required' => 'Escribe por qué se cancela.']);
        Contrato::cancelar($a, $d['motivo']);
        return response()->json(['success' => true, 'message' => "Contrato {$a->folio} cancelado"] + $this->paquete($a->fresh()));
    }

    public function entrega(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['fecha' => 'required|date|before_or_equal:today'], ['fecha.before_or_equal' => 'La entrega no puede tener fecha futura.']);
        Contrato::registrarEntrega($a, $d['fecha']);
        return response()->json(['success' => true, 'message' => 'Entrega registrada'] + $this->paquete($a->fresh()));
    }

    public function inventario(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'filas' => 'present|array|max:500',
            'filas.*.area' => 'required|string|max:80', 'filas.*.elemento' => 'required|string|max:200',
            'filas.*.cantidad' => 'nullable|integer|min:1|max:9999',
            'filas.*.estado_entrega' => ['required', Rule::in(array_keys(Arrendamiento::ESTADOS_INVENTARIO))],
            'filas.*.estado_devolucion' => ['nullable', Rule::in(array_keys(Arrendamiento::ESTADOS_INVENTARIO))],
            'filas.*.notas' => 'nullable|string|max:500',
        ], ['filas.*.area.required' => 'Cada elemento necesita su área.', 'filas.*.elemento.required' => 'Cada renglón necesita la descripción del elemento.']);
        Contrato::guardarInventario($a, $d['filas']);
        return response()->json(['success' => true, 'message' => 'Inventario guardado'] + $this->paquete($a->fresh()));
    }

    // ------------------------------------------------------------------ inquilinos

    public function guardarInquilino(Request $request, $id = null)
    {
        $i = $id ? Inquilino::findOrFail($id) : null;
        $d = $request->validate([
            'tipo_persona' => ['required', Rule::in(array_keys(Inquilino::TIPOS))],
            'nombre' => 'required|string|max:250',
            'rfc' => ['nullable', 'string', 'regex:/^[A-Za-zÑñ&]{3,4}\d{6}[A-Za-z0-9]{3}$/'],
            'curp' => 'nullable|string|size:18',
            'regimen_fiscal' => ['nullable', Rule::in(array_keys(Catalogos::REGIMENES))],
            'codigo_postal' => 'nullable|digits:5',
            'uso_cfdi' => ['nullable', Rule::in(array_keys(Catalogos::USOS))],
            'email' => 'nullable|email|max:150', 'telefono' => 'nullable|string|max:30', 'domicilio' => 'nullable|string|max:1000',
            'identificacion_tipo' => ['nullable', Rule::in(array_keys(Inquilino::IDENTIFICACIONES))],
            'identificacion_numero' => 'nullable|string|max:60', 'ocupacion' => 'nullable|string|max:150',
            'ingreso_mensual' => 'nullable|numeric|min:0', 'representante_legal' => 'nullable|string|max:200', 'notas' => 'nullable|string|max:3000',
        ], ['rfc.regex' => 'El RFC no tiene un formato válido.', 'curp.size' => 'La CURP lleva 18 caracteres.', 'codigo_postal.digits' => 'El código postal lleva 5 dígitos.'],
            ['nombre' => 'el nombre', 'tipo_persona' => 'el tipo de persona', 'regimen_fiscal' => 'el régimen fiscal']);
        $d['uso_cfdi'] = $d['uso_cfdi'] ?? 'G03';
        $q = Contrato::guardarInquilino($i, $d);
        $resp = ['success' => true, 'message' => 'Inquilino guardado', 'inquilino' => $this->filaInquilino($q)];
        if ($request->filled('arrendamiento_id') && ($a = Arrendamiento::find($request->integer('arrendamiento_id')))) $resp += $this->paquete($a);
        return response()->json($resp);
    }

    // ------------------------------------------------------------------ expediente

    public function subirDocumentos(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Arrendamiento::DOCUMENTOS))],
            'archivos' => 'required|array|max:10',
            'archivos.*' => 'file|max:' . InmuebleController::MAX_ARCHIVO_KB,
        ], ['archivos.*.max' => 'Cada archivo puede pesar máximo 20 MB.']);
        foreach ($request->file('archivos') as $f) {
            if (!in_array(strtolower($f->getClientOriginalExtension()), InmuebleController::EXTENSIONES, true)) {
                throw ValidationException::withMessages(['archivos' => "{$f->getClientOriginalName()}: tipo de archivo no permitido."]);
            }
        }
        foreach ($request->file('archivos') as $f) {
            $ruta = $f->storeAs("arrendamientos/{$a->id}", time() . '_' . uniqid() . '.' . strtolower($f->getClientOriginalExtension()), 'local');
            ArrendamientoDocumento::create(['arrendamiento_id' => $a->id, 'tipo' => $request->tipo, 'nombre_original' => $f->getClientOriginalName(),
                'ruta' => $ruta, 'mime_type' => $f->getMimeType(), 'tamano' => $f->getSize(), 'created_by' => auth()->id()]);
        }
        $a->registrar('documento', Arrendamiento::DOCUMENTOS[$request->tipo]['nombre'] . ': ' . count($request->file('archivos')) . ' archivo(s).');
        return response()->json(['success' => true, 'message' => 'Documento(s) agregado(s)'] + $this->paquete($a->fresh()));
    }

    /** El expediente lleva datos personales: va en el disco privado y solo se sirve aquí. */
    public function verDocumento(Request $request, $doc)
    {
        $d = ArrendamientoDocumento::findOrFail($doc);
        abort_unless(Storage::disk('local')->exists($d->ruta), 404);
        return $request->boolean('descargar') || !$d->esImagen()
            ? Storage::disk('local')->download($d->ruta, $d->nombre_original)
            : response()->file(Storage::disk('local')->path($d->ruta), ['Content-Type' => $d->mime_type, 'Cache-Control' => 'private, max-age=3600']);
    }

    public function eliminarDocumento($doc)
    {
        $d = ArrendamientoDocumento::findOrFail($doc);
        $a = Arrendamiento::findOrFail($d->arrendamiento_id);
        if ($a->estatus !== 'borrador' && (Arrendamiento::DOCUMENTOS[$d->tipo]['obligatorio'] ?? false)
            && $a->documentos()->where('tipo', $d->tipo)->count() === 1) {
            return response()->json(['success' => false, 'message' => 'Es el único archivo de un documento obligatorio de un contrato firmado: sube el reemplazo antes de eliminarlo.'], 422);
        }
        Storage::disk('local')->delete($d->ruta);
        $d->delete();
        $a->registrar('documento', "Documento eliminado: {$d->nombre_original}");
        return response()->json(['success' => true, 'message' => 'Documento eliminado'] + $this->paquete($a->fresh()));
    }

    // ------------------------------------------------------------------ cobranza y CFDI

    public function generarCargos($id)
    {
        $a = Arrendamiento::findOrFail($id);
        $n = DB::transaction(fn () => Cobranza::generar($a));
        return response()->json(['success' => true, 'message' => $n ? "$n cargo(s) generados" : 'El calendario ya estaba completo'] + $this->paquete($a->fresh()));
    }

    public function cargoExtra(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'tipo' => ['required', Rule::in(['servicio', 'penalizacion', 'danos', 'otro'])], 'concepto' => 'required|string|max:250',
            'importe' => 'required|numeric|min:0.01|max:99999999', 'gravado' => 'boolean', 'fecha_vencimiento' => 'required|date',
        ], [], ['concepto' => 'el concepto', 'importe' => 'el importe', 'fecha_vencimiento' => 'el vencimiento']);
        Cobranza::cargoExtra($a, $d);
        return response()->json(['success' => true, 'message' => 'Cargo registrado'] + $this->paquete($a->fresh()));
    }

    public function cancelarCargo(Request $request, $cargo)
    {
        $c = ArrendamientoCargo::findOrFail($cargo);
        $d = $request->validate(['motivo' => 'required|string|max:250'], ['motivo.required' => 'Escribe por qué se cancela el cargo.']);
        Cobranza::cancelarCargo($c, $d['motivo']);
        return response()->json(['success' => true, 'message' => 'Cargo cancelado'] + $this->paquete($c->arrendamiento));
    }

    public function cargarMoratorios($id)
    {
        $a = Arrendamiento::findOrFail($id);
        $n = Cobranza::cargarMoratorios($a);
        return response()->json(['success' => true, 'message' => "$n cargo(s) de moratorios registrados"] + $this->paquete($a->fresh()));
    }

    public function cobrar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'fecha' => 'required|date|before_or_equal:today', 'monto' => 'required|numeric|min:0.01',
            'forma' => ['required', Rule::in(array_keys(array_filter(Arrendamiento::FORMAS_COBRO, fn ($f) => empty($f['interna']))))], 'referencia' => 'nullable|string|max:120',
            'cuenta_bancaria_id' => 'nullable|exists:cuentas_bancarias,id', 'notas' => 'nullable|string|max:1000',
            'cargos' => 'nullable|array', 'cargos.*' => 'integer',
        ], ['fecha.before_or_equal' => 'El cobro no puede tener fecha futura.'], ['monto' => 'el monto', 'forma' => 'la forma de cobro', 'fecha' => 'la fecha']);
        $c = Cobranza::cobrar($a, $d);
        return response()->json(['success' => true, 'message' => "Cobro {$c->folio} registrado", 'recibo' => route('inmobiliaria.rentas.cobros.recibo', $c->id)] + $this->paquete($a->fresh()));
    }

    public function anularCobro(Request $request, $cobro)
    {
        $c = ArrendamientoCobro::findOrFail($cobro);
        $d = $request->validate(['motivo' => 'required|string|max:250'], ['motivo.required' => 'Escribe por qué se anula el cobro.']);
        Cobranza::anularCobro($c, $d['motivo']);
        return response()->json(['success' => true, 'message' => "Cobro {$c->folio} anulado"] + $this->paquete($c->arrendamiento));
    }

    public function serie(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['cat_serie_id' => ['nullable', Rule::exists('cat_series', 'cat_serie_id')->where('cat_tipo_comprobante', 'I')]], [], ['cat_serie_id' => 'la serie']);
        $a->update(['cat_serie_id' => $d['cat_serie_id'] ?? null]);
        return response()->json(['success' => true, 'message' => 'Serie guardada'] + $this->paquete($a->fresh()));
    }

    public function facturar(Request $request, $cargo)
    {
        $c = ArrendamientoCargo::findOrFail($cargo);
        $d = $request->validate(['cat_serie_id' => 'nullable|integer', 'fecha' => 'nullable|date|before_or_equal:today']);
        Cobranza::facturar($c, $d);
        return response()->json(['success' => true, 'message' => 'Factura creada: revísala y tímbrala'] + $this->paquete($c->arrendamiento));
    }

    /** Timbra con el PAC: emite un CFDI real. */
    public function timbrar($factura)
    {
        $r = Cobranza::timbrar((int) $factura);
        $a = Arrendamiento::findOrFail(DB::table('facturas')->where('factura_id', $factura)->value('arrendamiento_id'));
        return response()->json(['success' => true, 'message' => 'Factura timbrada (UUID ' . $r['uuid'] . ')'] + $this->paquete($a));
    }

    /** Crea (si falta) y timbra el complemento de pago del cobro. */
    public function complemento($cobro)
    {
        $c = ArrendamientoCobro::findOrFail($cobro);
        $cp = Cobranza::complemento($c);
        $r = $cp->estatus === 'Pendiente' ? Pagos::timbrar($cp) : ['success' => true, 'uuid' => $cp->uuid];
        $paq = $this->paquete($c->arrendamiento);
        if (!($r['success'] ?? false)) {
            return response()->json(['success' => false, 'message' => "Complemento {$cp->folio} creado pero no se timbró: " . ($r['error'] ?? 'error del PAC')] + $paq, 422);
        }
        return response()->json(['success' => true, 'message' => "Complemento {$cp->folio} timbrado"] + $paq);
    }

    public function recibo($cobro)
    {
        $c = ArrendamientoCobro::with(['aplicaciones.cargo', 'arrendamiento.inmueble', 'arrendamiento.inquilino'])->findOrFail($cobro);
        return view('rentas.recibo', ['c' => $c, 'a' => $c->arrendamiento, 'empresa' => DB::table('company_info')->first(),
            'ec' => Cobranza::estadoCuenta($c->arrendamiento)]);
    }

    public function estadoCuenta($id)
    {
        $a = Arrendamiento::with(['inmueble', 'inquilino'])->findOrFail($id);
        return view('rentas.estado-cuenta', ['a' => $a, 'ec' => Cobranza::estadoCuenta($a), 'empresa' => DB::table('company_info')->first(),
            'estados' => Cobranza::ESTADOS]);
    }

    // ------------------------------------------------------------------ operación (fase 3)

    public function ajustar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'tipo' => ['required', Rule::in(['inpc', 'convenio'])], 'fecha_aplica' => 'required|date',
            'inpc_inicial_periodo' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'], 'inpc_inicial' => 'nullable|numeric|min:1|max:10000',
            'inpc_final_periodo' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'], 'inpc_final' => 'nullable|numeric|min:1|max:10000',
            'renta_nueva' => 'nullable|numeric|min:1', 'muebles_nueva' => 'nullable|numeric|min:0', 'mantenimiento_nuevo' => 'nullable|numeric|min:0',
            'motivo' => 'nullable|string|max:1000',
        ], ['inpc_inicial_periodo.regex' => 'El mes del INPC va como AAAA-MM.', 'inpc_final_periodo.regex' => 'El mes del INPC va como AAAA-MM.'],
            ['fecha_aplica' => 'la fecha', 'renta_nueva' => 'la nueva renta', 'inpc_inicial' => 'el INPC inicial', 'inpc_final' => 'el INPC final']);
        $j = Operacion::ajustar($a, $d);
        return response()->json(['success' => true, 'message' => ArrendamientoAjuste::TIPOS[$j->tipo] . ' registrado: renta ' . number_format($j->renta_nueva, 2)
            . " desde el {$j->fecha_aplica->format('d/m/Y')}"] + $this->paquete($a->fresh()));
    }

    public function renovar(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['meses' => 'required|integer|min:1|max:120', 'renta_nueva' => 'nullable|numeric|min:1',
            'mantenimiento_nuevo' => 'nullable|numeric|min:0', 'motivo' => 'nullable|string|max:1000'], [], ['meses' => 'los meses', 'renta_nueva' => 'la nueva renta']);
        $j = Operacion::renovar($a, $d);
        return response()->json(['success' => true, 'message' => 'Contrato renovado hasta el ' . $j->fecha_fin_nueva->format('d/m/Y')] + $this->paquete($a->fresh()));
    }

    public function eliminarAjuste($ajuste)
    {
        $j = ArrendamientoAjuste::findOrFail($ajuste);
        Operacion::eliminarAjuste($j);
        return response()->json(['success' => true, 'message' => 'Ajuste eliminado'] + $this->paquete(Arrendamiento::findOrFail($j->arrendamiento_id)));
    }

    private function reglasIncidencia(bool $alta): array
    {
        return [
            'categoria' => [$alta ? 'required' : 'sometimes', Rule::in(array_keys(ArrendamientoIncidencia::CATEGORIAS))],
            'descripcion' => ($alta ? 'required' : 'sometimes') . '|string|max:3000',
            'prioridad' => ['sometimes', Rule::in(array_keys(ArrendamientoIncidencia::PRIORIDADES))],
            'paga' => ['sometimes', Rule::in(array_keys(ArrendamientoIncidencia::PAGA))],
            'estatus' => ['sometimes', Rule::in(array_keys(ArrendamientoIncidencia::ESTATUS))],
            'fecha_reporte' => 'sometimes|date|before_or_equal:today', 'fecha_cierre' => 'nullable|date',
            'solucion' => 'nullable|string|max:3000', 'costo' => 'nullable|numeric|min:0',
            'proveedor_id' => 'nullable|exists:proveedores,id', 'responsable_id' => 'nullable|exists:users,id',
        ];
    }

    public function guardarIncidencia(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate($this->reglasIncidencia(true), [], ['descripcion' => 'la descripción', 'categoria' => 'la categoría']);
        DB::transaction(fn () => Operacion::guardarIncidencia($a, null, $d));
        return response()->json(['success' => true, 'message' => 'Incidencia registrada'] + $this->paquete($a->fresh()));
    }

    public function actualizarIncidencia(Request $request, $incidencia)
    {
        $i = ArrendamientoIncidencia::findOrFail($incidencia);
        $d = $request->validate($this->reglasIncidencia(false));
        DB::transaction(fn () => Operacion::guardarIncidencia($i->arrendamiento, $i, $d));
        return response()->json(['success' => true, 'message' => 'Incidencia actualizada'] + $this->paquete($i->arrendamiento->fresh()));
    }

    public function cargarIncidencia(Request $request, $incidencia)
    {
        $i = ArrendamientoIncidencia::findOrFail($incidencia);
        Operacion::cargarIncidencia($i, $request->boolean('gravado', true));
        return response()->json(['success' => true, 'message' => 'Costo cargado al inquilino'] + $this->paquete($i->arrendamiento->fresh()));
    }

    public function gastoIncidencia(Request $request, $incidencia)
    {
        $i = ArrendamientoIncidencia::findOrFail($incidencia);
        $d = $request->validate(['proveedor_id' => 'nullable|exists:proveedores,id', 'programar' => 'boolean', 'fecha_pago' => 'nullable|date']);
        Operacion::gastoIncidencia($i, $d);
        return response()->json(['success' => true, 'message' => 'Gasto registrado'] + $this->paquete($i->arrendamiento->fresh()));
    }

    public function registrarGasto(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate([
            'fecha' => 'required|date', 'categoria' => ['required', Rule::in(array_keys(ArrendamientoGasto::CATEGORIAS))], 'concepto' => 'required|string|max:250',
            'monto' => 'required|numeric|min:0.01', 'proveedor_id' => 'nullable|exists:proveedores,id', 'programar' => 'boolean', 'fecha_pago' => 'nullable|date',
        ], [], ['concepto' => 'el concepto', 'monto' => 'el monto', 'categoria' => 'la categoría']);
        Operacion::registrarGasto(Inmueble::findOrFail($a->inmueble_id), $a, $d);
        return response()->json(['success' => true, 'message' => 'Gasto registrado'] + $this->paquete($a->fresh()));
    }

    public function eliminarGasto($gasto)
    {
        $g = ArrendamientoGasto::findOrFail($gasto);
        Operacion::eliminarGasto($g);
        $a = $g->arrendamiento_id ? Arrendamiento::find($g->arrendamiento_id) : null;
        return response()->json(['success' => true, 'message' => 'Gasto eliminado'] + ($a ? $this->paquete($a) : []));
    }

    public function recibir(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['fecha' => 'required|date|before_or_equal:today', 'notas' => 'nullable|string|max:3000'],
            ['fecha.before_or_equal' => 'La desocupación no puede tener fecha futura.']);
        Operacion::recibir($a, $d);
        return response()->json(['success' => true, 'message' => 'Recepción del inmueble registrada'] + $this->paquete($a->fresh()));
    }

    public function aplicarDeposito(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['monto' => 'nullable|numeric|min:0.01', 'fecha' => 'nullable|date|before_or_equal:today']);
        $c = Operacion::aplicarDeposito($a, isset($d['monto']) ? (float) $d['monto'] : null, $d['fecha'] ?? null);
        return response()->json(['success' => true, 'message' => "Depósito aplicado ({$c->folio})"] + $this->paquete($a->fresh()));
    }

    public function devolverDeposito(Request $request, $id)
    {
        $a = Arrendamiento::findOrFail($id);
        $d = $request->validate(['monto' => 'nullable|numeric|min:0.01', 'fecha' => 'required|date', 'programar' => 'boolean', 'referencia' => 'nullable|string|max:120']);
        $d['programar'] = $d['programar'] ?? true;
        Operacion::devolverDeposito($a, $d);
        return response()->json(['success' => true, 'message' => 'Devolución del depósito ' . ($d['programar'] ? 'programada en Tesorería' : 'registrada')] + $this->paquete($a->fresh()));
    }

    public function anularDevolucion($id)
    {
        $a = Arrendamiento::findOrFail($id);
        Operacion::anularDevolucion($a);
        return response()->json(['success' => true, 'message' => 'Devolución anulada'] + $this->paquete($a->fresh()));
    }

    // ------------------------------------------------------------------ impresión

    public function imprimir($id)
    {
        $a = Arrendamiento::with(['inmueble', 'inquilino', 'inventario'])->findOrFail($id);
        return view('rentas.contrato', [
            'a' => $a, 'c' => Contrato::calcular($a), 'empresa' => DB::table('company_info')->first(),
            'cat' => $this->catalogos(),
        ]);
    }

    // ------------------------------------------------------------------ apoyo

    /** La edición va en una transacción: si una regla la rechaza, no queda nada a medias. */
    private function ejecutar(callable $fn)
    {
        return DB::transaction($fn);
    }

    private function fila(Arrendamiento $a): array
    {
        $c = Contrato::calcular($a);
        return [
            'id' => $a->id, 'folio' => $a->folio, 'estatus' => $a->estatus,
            'inmueble' => $a->inmueble->nombre ?: $a->inmueble->clave, 'clave' => $a->inmueble->clave, 'tipo' => Inmueble::TIPOS[$a->inmueble->tipo] ?? $a->inmueble->tipo,
            'inquilino' => $a->inquilino->nombre, 'telefono' => $a->inquilino->telefono, 'responsable' => $a->responsable?->name,
            'renta' => $a->renta_mensual, 'total_mensual' => $c['total_mensual'], 'uso' => $a->uso,
            'inicio' => $a->fecha_inicio?->toDateString(), 'fin' => $a->fecha_fin?->toDateString(), 'dias_para_vencer' => $c['dias_para_vencer'],
            'entregado' => (bool) $a->fecha_entrega, 'url' => route('inmobiliaria.rentas.show', $a->id),
            'cobranza' => in_array($a->estatus, ['vigente', 'terminado'], true) ? (function () use ($a) {
                $ec = Cobranza::estadoCuenta($a);
                return ['vencido' => $ec['totales']['vencido'], 'exigible' => $ec['totales']['exigible'], 'pagado' => $ec['totales']['pagado'],
                    'rentas_vencidas' => $ec['totales']['rentas_vencidas'], 'por_facturar' => $ec['totales']['por_facturar'],
                    'deposito_pendiente' => round($ec['totales']['deposito_pactado'] - $ec['totales']['deposito_recibido'], 2), 'antiguedad' => $ec['antiguedad']];
            })() : null,
        ];
    }

    private function filaInquilino(Inquilino $q): array
    {
        return $q->only(['id', 'tipo_persona', 'nombre', 'rfc', 'curp', 'regimen_fiscal', 'codigo_postal', 'uso_cfdi', 'email', 'telefono', 'domicilio',
            'identificacion_tipo', 'identificacion_numero', 'ocupacion', 'ingreso_mensual', 'representante_legal', 'notas']);
    }

    private function paquete(Arrendamiento $a): array
    {
        $a->load(['inmueble.proyecto:id,codigo,nombre', 'inquilino', 'documentos', 'inventario', 'historial.usuario:id,name', 'responsable:id,name']);
        $c = Contrato::calcular($a);
        $fechas = collect(['fecha_firma', 'fecha_inicio', 'fecha_fin', 'fecha_entrega', 'fecha_terminacion', 'fecha_aviso_pld'])
            ->mapWithKeys(fn ($k) => [$k => $a->$k?->toDateString()])->all();
        $i = $a->inmueble;
        return [
            'contrato' => $a->only(['id', 'folio', 'estatus', 'inquilino_id', 'responsable_id', 'plazo_meses', 'renovacion_automatica', 'uso', 'renta_mensual',
                    'amueblado', 'renta_muebles', 'cuota_mantenimiento', 'iva_tasa', 'dia_pago', 'dias_gracia', 'moratorio_pct', 'incremento_tipo', 'incremento_pct',
                    'deposito_meses', 'deposito_monto', 'garantia_tipo', 'penalizacion_meses', 'uso_permitido', 'ocupantes', 'mascotas',
                    'motivo_terminacion', 'comentario_terminacion', 'notas'])
                + $fechas + ['fiador' => $a->fiador ?: new \stdClass, 'poliza' => $a->poliza ?: new \stdClass,
                    'servicios' => ($a->servicios ?: []) + array_fill_keys(array_keys(Arrendamiento::SERVICIOS), 'inquilino')],
            'inmueble' => ['id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'tipo' => Inmueble::TIPOS[$i->tipo] ?? $i->tipo, 'estatus' => $i->estatus,
                'direccion' => $i->direccion(), 'url' => route('inmuebles.show', $i->id), 'renta_lista' => $i->renta_lista, 'uso_sugerido' => $i->usoRenta(),
                'proyecto' => $i->proyecto ? "{$i->proyecto->codigo} · {$i->proyecto->nombre}" : null],
            'inquilino' => $this->filaInquilino($a->inquilino),
            'calculo' => $c,
            'faltantes' => $a->estatus === 'borrador' ? Contrato::faltantes($a) : [],
            'documentos' => $a->documentos->map(fn ($d) => ['id' => $d->id, 'tipo' => $d->tipo, 'nombre' => $d->nombre_original, 'imagen' => $d->esImagen(),
                'url' => route('inmobiliaria.rentas.documento', $d->id), 'fecha' => $d->created_at?->format('d/m/Y')])->values(),
            'inventario' => $a->inventario->map(fn ($r) => $r->only(['area', 'elemento', 'cantidad', 'estado_entrega', 'estado_devolucion', 'notas']))->values(),
            'historial' => $a->historial->map(fn ($h) => ['accion' => $h->accion, 'de' => $h->estatus_anterior, 'a' => $h->estatus_nuevo, 'comentario' => $h->comentario,
                'usuario' => $h->usuario?->name ?? 'Sistema', 'fecha' => $h->created_at?->timezone('America/Mexico_City')->format('d/m/Y H:i')])->values(),
            'imprimir' => route('inmobiliaria.rentas.imprimir', $a->id),
            'cobranza' => in_array($a->estatus, ['vigente', 'terminado'], true) ? Cobranza::estadoCuenta($a) + [
                'cat_serie_id' => $a->cat_serie_id, 'cuenta_predial' => $i->cuenta_predial, 'moratorios' => Cobranza::moratorios($a),
                'estado_cuenta' => route('inmobiliaria.rentas.estado_cuenta', $a->id),
            ] : null,
            'operacion' => in_array($a->estatus, ['vigente', 'terminado'], true) ? $this->operacion($a) : null,
        ];
    }

    private function operacion(Arrendamiento $a): array
    {
        $prov = fn ($id) => $id ? DB::table('proveedores')->where('id', $id)->value('nombre') : null;
        $pp = fn ($id) => $id ? DB::table('programacion_pagos')->where('id', $id)->whereNull('deleted_at')->first(['folio', 'estatus']) : null;
        return [
            'ajustes' => $a->ajustes()->get()->map(fn ($j) => $j->only(['id', 'tipo', 'renta_anterior', 'renta_nueva', 'muebles_anterior', 'muebles_nueva', 'mantenimiento_anterior',
                'mantenimiento_nuevo', 'porcentaje', 'inpc_inicial_periodo', 'inpc_inicial', 'inpc_final_periodo', 'inpc_final', 'cargos_actualizados', 'motivo'])
                + ['fecha_aplica' => $j->fecha_aplica->toDateString(), 'fecha_fin_anterior' => $j->fecha_fin_anterior?->toDateString(), 'fecha_fin_nueva' => $j->fecha_fin_nueva?->toDateString()])->values(),
            'sugerencia_inpc' => Operacion::sugerenciaInpc($a),
            'vigente' => Contrato::calcular($a)['vigente'],
            'incidencias' => $a->incidencias()->with('responsable:id,name')->get()->map(fn ($i) => $i->only(['id', 'categoria', 'descripcion', 'prioridad', 'paga', 'estatus',
                'solucion', 'costo', 'proveedor_id', 'gasto_id', 'cargo_id', 'responsable_id'])
                + ['fecha_reporte' => $i->fecha_reporte->toDateString(), 'fecha_cierre' => $i->fecha_cierre?->toDateString(), 'responsable' => $i->responsable?->name,
                    'proveedor' => $prov($i->proveedor_id), 'cargado' => $i->cargo_id && ArrendamientoCargo::whereKey($i->cargo_id)->whereNull('cancelado_at')->exists()])->values(),
            'gastos' => ArrendamientoGasto::where('arrendamiento_id', $a->id)->orderByDesc('fecha')->orderByDesc('id')->get()->map(fn ($g) => $g->only(['id', 'categoria', 'concepto', 'monto', 'incidencia_id'])
                + ['fecha' => $g->fecha->toDateString(), 'proveedor' => $prov($g->proveedor_id), 'pago' => $pp($g->programacion_pago_id)])->values(),
            'rentabilidad' => Operacion::rentabilidad($a),
            'liquidacion' => Operacion::liquidacion($a),
            'fecha_desocupacion' => $a->fecha_desocupacion?->toDateString(), 'desocupacion_notas' => $a->desocupacion_notas,
            'fecha_devolucion_deposito' => $a->fecha_devolucion_deposito?->toDateString(),
        ];
    }

    private function catalogos(): array
    {
        return [
            'estatus' => Arrendamiento::ESTATUS, 'garantias' => Arrendamiento::GARANTIAS, 'incrementos' => Arrendamiento::INCREMENTOS,
            'motivos' => Arrendamiento::MOTIVOS_TERMINACION, 'servicios' => Arrendamiento::SERVICIOS, 'documentos' => Arrendamiento::DOCUMENTOS,
            'estados_inventario' => Arrendamiento::ESTADOS_INVENTARIO, 'usos' => Inmueble::USOS_RENTA, 'tipos_persona' => Inquilino::TIPOS,
            'identificaciones' => Inquilino::IDENTIFICACIONES, 'regimenes' => Catalogos::REGIMENES, 'usos_cfdi' => Catalogos::USOS,
            'formas_cobro' => Arrendamiento::FORMAS_COBRO, 'estados_cargo' => Cobranza::ESTADOS, 'tipos_cargo' => ArrendamientoCargo::TIPOS,
            'tipos_ajuste' => ArrendamientoAjuste::TIPOS, 'categorias_incidencia' => ArrendamientoIncidencia::CATEGORIAS, 'prioridades' => ArrendamientoIncidencia::PRIORIDADES,
            'estatus_incidencia' => ArrendamientoIncidencia::ESTATUS, 'paga' => ArrendamientoIncidencia::PAGA, 'categorias_gasto' => ArrendamientoGasto::CATEGORIAS,
        ];
    }

    private function datosFicha(?Arrendamiento $a, ?int $inmuebleId = null): array
    {
        $disponibles = $a ? collect() : Inmueble::whereIn('destino', ['renta', 'ambos'])->whereIn('estatus', Contrato::RENTABLE)
            ->whereNotExists(fn ($q) => $q->from('arrendamientos as x')->whereColumn('x.inmueble_id', 'inmuebles.id')->whereIn('x.estatus', Arrendamiento::activos())->whereNull('x.deleted_at'))
            ->orderBy('clave')->get(['id', 'clave', 'nombre', 'renta_lista']);
        return [
            'paquete' => $a ? $this->paquete($a) : null,
            'nuevo' => $a ? null : ['inmueble_id' => $inmuebleId],
            'disponibles' => $disponibles->map(fn ($i) => ['id' => $i->id, 'renta' => $i->renta_lista,
                'texto' => ($i->nombre ? "{$i->nombre} · " : '') . $i->clave . ($i->renta_lista ? ' · $' . number_format($i->renta_lista) . '/mes' : '')])->values(),
            'inquilinos' => Inquilino::orderBy('nombre')->get(['id', 'nombre', 'rfc', 'telefono']),
            'usuarios' => DB::table('users')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name']),
            'catalogos' => $this->catalogos(),
            'cuentas' => $a ? DB::table('cuentas_bancarias as c')->leftJoin('bancos as b', 'c.banco_id', '=', 'b.id')->where('c.activa', true)->whereNull('c.deleted_at')
                ->orderBy('c.id')->get(['c.id', DB::raw("coalesce(b.nombre, 'Banco') || ' · ' || right(c.numero_cuenta, 4) || ' · ' || c.titular as nombre")]) : [],
            'proveedores' => $a ? DB::table('proveedores')->whereNull('deleted_at')->orderBy('nombre')->limit(500)->get(['id', 'nombre']) : [],
            'series' => $a ? DB::table('cat_series')->where('cat_tipo_comprobante', 'I')->where('activo', true)->orderBy('serie')->get(['cat_serie_id as id', 'serie']) : [],
        ];
    }
}

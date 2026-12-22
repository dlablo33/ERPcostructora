<?php

namespace App\Http\Controllers;

use App\Models\Inmueble;
use App\Models\InmuebleArchivo;
use App\Models\InmuebleCosto;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inmuebles\Costeo;
use App\Support\Giro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Inmuebles: inventario de casas, lotes y viviendas con su costo acumulado, estatus y archivos. */
class InmuebleController extends Controller
{
    public const MAX_ARCHIVO_KB = 20480;
    public const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'dwg', 'dxf', 'zip'];

    // ------------------------------------------------------------------ tablero

    public function index()
    {
        $inmuebles = Inmueble::with('proyecto:id,codigo,nombre,modalidad')
            ->orderBy('proyecto_id')->orderBy('manzana')->orderByRaw("lpad(coalesce(lote, ''), 10, '0')")->orderBy('clave')->get();
        $costeo = Costeo::calcular($inmuebles);
        $fotos = InmuebleArchivo::whereIn('inmueble_id', $inmuebles->pluck('id'))->where('tipo', 'foto')
            ->orderBy('id')->get()->unique('inmueble_id')->keyBy('inmueble_id');

        $filas = $inmuebles->map(fn ($i) => $this->fila($i, $costeo[$i->id], $fotos[$i->id] ?? null))->values();

        return view('inmuebles.index', [
            'inmuebles' => $filas,
            'proyectos' => $this->proyectosConInmuebles($inmuebles),
            'proyectosDesarrollo' => Proyecto::where('modalidad', 'desarrollo_propio')->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'catalogos' => $this->catalogos(),
            'giroInmobiliario' => Giro::inmobiliario(),
        ]);
    }

    // ------------------------------------------------------------------ ficha

    public function create(Request $request)
    {
        return view('inmuebles.ficha', [
            'inmueble' => null,
            'datos' => ['proyecto_id' => $request->integer('proyecto') ?: null, 'estatus' => 'adquisicion',
                'origen' => Giro::tiene('remates') && !Giro::tiene('desarrolladora') ? 'remate' : 'desarrollo', 'tipo' => 'casa'],
            'costeo' => null, 'costos' => [], 'archivos' => [], 'historial' => [],
        ] + $this->datosFicha());
    }

    /** Distribución editada en la vista 3D: para este inmueble o para todo su prototipo; null la restablece. */
    public function guardarPlano3d(Request $request, $id)
    {
        $inm = Inmueble::with('prototipoModelo')->findOrFail($id);
        $d = $request->validate([
            'alcance' => ['required', Rule::in(['inmueble', 'prototipo'])],
            'esquema' => 'nullable|array',
            'esquema.niveles' => 'required_with:esquema|array|min:1|max:4',
            'esquema.niveles.*.franjas' => 'required|array|min:1|max:8',
            'esquema.niveles.*.franjas.*.p' => 'required|numeric|gt:0|max:1',
            'esquema.niveles.*.franjas.*.cuartos' => 'required|array|min:1|max:8',
            'esquema.niveles.*.franjas.*.cuartos.*.w' => 'required|numeric|gt:0|max:1',
            'esquema.niveles.*.franjas.*.cuartos.*.nombre' => 'required|string|max:40',
            'esquema.niveles.*.franjas.*.cuartos.*.tipo' => 'nullable|string|max:20',
        ]);
        // Solo se guarda la estructura conocida, sin campos extra
        $esquema = isset($d['esquema']) ? ['niveles' => array_map(fn ($n) => ['franjas' => array_map(fn ($f) => [
            'p' => round((float) $f['p'], 4),
            'cuartos' => array_map(fn ($c) => ['nombre' => trim($c['nombre']), 'tipo' => $c['tipo'] ?? null, 'w' => round((float) $c['w'], 4)], $f['cuartos']),
        ], $n['franjas'])], $d['esquema']['niveles'])] : null;

        if ($d['alcance'] === 'prototipo') {
            $proto = $inm->prototipoModelo ?? throw ValidationException::withMessages(['alcance' => 'El inmueble no tiene prototipo asignado.']);
            $proto->forceFill(['plano_3d' => $esquema])->save();
            // Al guardar para el prototipo, este inmueble deja su distribución propia
            if ($inm->plano_3d) $inm->forceFill(['plano_3d' => null])->save();
            $msg = $esquema ? "Distribución guardada para el prototipo {$proto->nombre}" : "Prototipo {$proto->nombre} vuelve al plano tipo";
        } else {
            $inm->forceFill(['plano_3d' => $esquema])->save();
            $msg = $esquema ? 'Distribución guardada para este inmueble' : 'El inmueble vuelve a la distribución ' . ($inm->prototipoModelo?->plano_3d ? 'del prototipo' : 'tipo');
        }
        $inm->refresh()->load('prototipoModelo');
        return response()->json(['success' => true, 'message' => $msg, 'plano3d' => [
            'esquema' => $inm->plano_3d ?? $inm->prototipoModelo?->plano_3d,
            'origen' => $inm->plano_3d ? 'inmueble' : ($inm->prototipoModelo?->plano_3d ? 'prototipo' : null),
            'prototipo' => $inm->prototipoModelo?->nombre,
        ]]);
    }

    public function show($id)
    {
        $inm = Inmueble::with(['proyecto', 'costos', 'archivos', 'historial.usuario', 'prototipoModelo'])->findOrFail($id);
        return view('inmuebles.ficha', [
            'inmueble' => $inm,
            'modelo3d' => $inm->prototipoModelo?->modelo3d(),
            'plano3d' => [
                'esquema' => $inm->plano_3d ?? $inm->prototipoModelo?->plano_3d,
                'origen' => $inm->plano_3d ? 'inmueble' : ($inm->prototipoModelo?->plano_3d ? 'prototipo' : null),
                'prototipo' => $inm->prototipoModelo?->nombre,
            ],
            'datos' => $inm->only($inm->getFillable()) + ['id' => $inm->id,
                'fecha_adquisicion' => $inm->fecha_adquisicion?->format('Y-m-d'), 'fecha_avaluo' => $inm->fecha_avaluo?->format('Y-m-d')],
            'costeo' => Costeo::uno($inm),
            'costos' => $inm->costos->map(fn ($c) => $this->filaCosto($c))->values(),
            'archivos' => $inm->archivos->map(fn ($a) => $this->filaArchivo($a))->values(),
            'historial' => $inm->historial->map(fn ($h) => [
                'accion' => $h->accion, 'de' => $h->estatus_anterior, 'a' => $h->estatus_nuevo, 'comentario' => $h->comentario,
                'usuario' => $h->usuario->name ?? 'Sistema', 'fecha' => $h->created_at?->timezone('America/Mexico_City')->format('d/m/Y H:i'),
            ])->values(),
        ] + $this->datosFicha($inm));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        if ($msg = Inmueble::conflictoDestino($datos['destino'], $datos['estatus'] ?? 'disponible')) {
            throw ValidationException::withMessages(['destino' => $msg]);
        }
        $inm = DB::transaction(function () use ($datos) {
            DB::select('select pg_advisory_xact_lock(?)', [740002]);
            $datos['clave'] = $datos['clave'] ?? $this->generarClave($datos);
            $this->claveLibre($datos['clave']);
            $inm = Inmueble::create($datos + ['created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $inm->registrar('creado', 'Alta del inmueble.', null, $inm->estatus);
            return $inm;
        });
        return response()->json(['success' => true, 'message' => "Inmueble {$inm->clave} registrado", 'id' => $inm->id,
            'url' => route('inmuebles.show', $inm->id)]);
    }

    public function update(Request $request, $id)
    {
        $inm = Inmueble::findOrFail($id);
        $datos = $this->validar($request, $inm);
        unset($datos['estatus']); // el estatus cambia solo con cambiarEstatus (queda en el historial)
        if ($datos['destino'] === 'venta' && ($arr = \App\Models\Arrendamiento::where('inmueble_id', $inm->id)->whereIn('estatus', \App\Models\Arrendamiento::activos())->first())) {
            throw ValidationException::withMessages(['destino' => "Tiene el contrato de renta {$arr->folio}: no puede quedar solo para venta."]);
        }
        if ($msg = Inmueble::conflictoDestino($datos['destino'], $inm->estatus)) {
            throw ValidationException::withMessages(['destino' => 'Está ' . mb_strtolower(Inmueble::ESTATUS[$inm->estatus]['nombre']) . ': no puede cambiar su destino a '
                . mb_strtolower(Inmueble::DESTINOS[$datos['destino']]) . '. Primero cambia su estatus.']);
        }
        if (!empty($datos['clave']) && $datos['clave'] !== $inm->clave) $this->claveLibre($datos['clave'], $inm->id);
        $datos['clave'] = $datos['clave'] ?? $inm->clave;

        $antes = $inm->only(['precio_lista', 'precio_venta', 'costo_adquisicion', 'proyecto_id', 'destino', 'renta_lista']);
        $inm->update($datos + ['updated_by' => auth()->id()]);
        $cambios = collect($antes)->filter(fn ($v, $k) => (string) $v !== (string) $inm->$k)
            ->map(fn ($v, $k) => ['precio_lista' => 'precio de lista', 'precio_venta' => 'precio de venta',
                'costo_adquisicion' => 'costo de adquisición', 'proyecto_id' => 'proyecto', 'destino' => 'destino', 'renta_lista' => 'renta de lista'][$k] . ': ' . ($v ?? '—') . ' → ' . ($inm->$k ?? '—'));
        $inm->registrar('editado', $cambios->isNotEmpty() ? $cambios->implode('; ') : 'Datos actualizados.');

        return response()->json(['success' => true, 'message' => 'Cambios guardados', 'costeo' => Costeo::uno($inm->fresh())]);
    }

    public function cambiarEstatus(Request $request, $id)
    {
        $inm = Inmueble::findOrFail($id);
        $data = $request->validate([
            'estatus' => ['required', Rule::in(array_keys(Inmueble::ESTATUS))],
            'comentario' => 'nullable|string|max:1000',
            'precio_venta' => 'nullable|numeric|min:0',
        ], [], ['estatus' => 'el estatus', 'precio_venta' => 'el precio de venta']);

        if ($venta = \App\Models\VentaInmueble::where('inmueble_id', $inm->id)->whereIn('estatus', \App\Services\Ventas\Operacion::activas())->first()) {
            return response()->json(['success' => false, 'message' => "Tiene la venta {$venta->folio} (" . mb_strtolower(\App\Models\VentaInmueble::ESTATUS[$venta->estatus]['nombre'])
                . '): el estatus lo lleva la venta. Avánzala o cancélala desde Ventas.'], 422);
        }
        if ($arr = \App\Models\Arrendamiento::where('inmueble_id', $inm->id)->where('estatus', 'vigente')->first()) {
            return response()->json(['success' => false, 'message' => "Tiene el contrato de renta {$arr->folio} vigente: el estatus lo lleva el contrato. Termínalo desde Rentas."], 422);
        }
        if ($data['estatus'] === $inm->estatus) {
            return response()->json(['success' => false, 'message' => 'El inmueble ya tiene ese estatus.'], 422);
        }
        if ($msg = Inmueble::conflictoDestino($inm->destino ?: 'venta', $data['estatus'])) {
            return response()->json(['success' => false, 'message' => $msg], 422);
        }
        $precio = $data['precio_venta'] ?? $inm->precio_venta;
        if (Inmueble::ESTATUS[$data['estatus']]['vende'] && !($precio > 0)) {
            throw ValidationException::withMessages(['precio_venta' => 'Para marcarlo como vendido captura el precio de venta.']);
        }

        $de = $inm->estatus;
        $inm->update(['estatus' => $data['estatus'], 'precio_venta' => $precio ?: null, 'updated_by' => auth()->id()]);
        $inm->registrar('estatus', $data['comentario'] ?? null, $de, $data['estatus']);
        \App\Services\Remates\Embudo::desdeInmueble($inm);

        return response()->json(['success' => true, 'message' => 'Estatus: ' . Inmueble::ESTATUS[$data['estatus']]['nombre'],
            'costeo' => Costeo::uno($inm->fresh())]);
    }

    public function destroy($id)
    {
        if (\App\Models\Arrendamiento::where('inmueble_id', $id)->exists()) {
            return response()->json(['success' => false, 'message' => 'El inmueble tiene contratos de renta registrados: no se puede eliminar.'], 422);
        }
        if (\App\Models\VentaInmueble::where('inmueble_id', $id)->exists()) {
            return response()->json(['success' => false, 'message' => 'El inmueble tiene ventas registradas: no se puede eliminar.'], 422);
        }
        $inm = Inmueble::findOrFail($id);
        if (in_array($inm->estatus, ['apartado', 'rentado'], true) || (Inmueble::ESTATUS[$inm->estatus]['vende'] ?? false)) {
            return response()->json(['success' => false, 'message' => 'No se puede eliminar un inmueble apartado, rentado o vendido.'], 422);
        }
        $inm->registrar('eliminado', 'Se eliminó el inmueble.');
        $inm->delete();
        return response()->json(['success' => true, 'message' => "Inmueble {$inm->clave} eliminado"]);
    }

    // ------------------------------------------------------------------ lotificación

    /** Crea en bloque los lotes de una manzana de un desarrollo (omite los que ya existen). */
    public function generarLotes(Request $request)
    {
        $d = $request->validate([
            'proyecto_id' => 'required|integer|exists:proyectos,id',
            'manzana' => 'required|string|max:20',
            'desde' => 'required|integer|min:1|max:9999',
            'hasta' => 'required|integer|gte:desde|max:9999',
            'tipo' => ['required', Rule::in(array_keys(Inmueble::TIPOS))],
            'prototipo' => 'nullable|string|max:80',
            'm2_terreno' => 'nullable|numeric|min:0',
            'm2_construccion' => 'nullable|numeric|min:0',
            'precio_lista' => 'nullable|numeric|min:0',
            'estatus' => ['nullable', Rule::in(array_keys(Inmueble::ESTATUS))],
        ], [], ['proyecto_id' => 'el desarrollo', 'hasta' => 'el lote final', 'desde' => 'el lote inicial']);
        if (Inmueble::esRenta($d['estatus'] ?? null) || in_array($d['estatus'] ?? null, Inmueble::ESTATUS_VENTA, true)) {
            throw ValidationException::withMessages(['estatus' => 'Los lotes nuevos se crean en adquisición, en obra, disponibles o bloqueados.']);
        }
        if ($d['hasta'] - $d['desde'] > 499) {
            throw ValidationException::withMessages(['hasta' => 'Máximo 500 lotes por vez.']);
        }

        $proyecto = Proyecto::findOrFail($d['proyecto_id']);
        $manzana = mb_strtoupper(trim($d['manzana']));
        $creados = 0; $omitidos = 0;
        DB::transaction(function () use ($d, $proyecto, $manzana, &$creados, &$omitidos) {
            DB::select('select pg_advisory_xact_lock(?)', [740002]);
            $existentes = Inmueble::withTrashed()->where('proyecto_id', $proyecto->id)->where('manzana', $manzana)->pluck('lote')->map(fn ($l) => (string) $l)->all();
            for ($n = $d['desde']; $n <= $d['hasta']; $n++) {
                if (in_array((string) $n, $existentes, true)) { $omitidos++; continue; }
                $clave = "{$proyecto->codigo}-M{$manzana}-L" . str_pad($n, 2, '0', STR_PAD_LEFT);
                if (Inmueble::withTrashed()->where('clave', $clave)->exists()) { $omitidos++; continue; }
                $inm = Inmueble::create([
                    'proyecto_id' => $proyecto->id, 'clave' => $clave, 'tipo' => $d['tipo'], 'origen' => 'desarrollo',
                    'estatus' => $d['estatus'] ?? 'disponible', 'manzana' => $manzana, 'lote' => (string) $n,
                    'prototipo' => $d['prototipo'] ?? null, 'm2_terreno' => $d['m2_terreno'] ?? null,
                    'm2_construccion' => $d['m2_construccion'] ?? null, 'precio_lista' => $d['precio_lista'] ?? null,
                    'municipio' => null, 'created_by' => auth()->id(), 'updated_by' => auth()->id(),
                ]);
                $inm->registrar('creado', "Lotificación de la manzana $manzana.", null, $inm->estatus);
                $creados++;
            }
        });

        return response()->json(['success' => true, 'creados' => $creados, 'omitidos' => $omitidos,
            'message' => "Manzana $manzana: $creados lote(s) creados" . ($omitidos ? ", $omitidos ya existían" : '')]);
    }

    // ------------------------------------------------------------------ costos propios

    public function guardarCosto(Request $request, $id)
    {
        $inm = Inmueble::findOrFail($id);
        $d = $request->validate([
            'categoria' => ['required', Rule::in(array_keys(Inmueble::CATEGORIAS_COSTO))],
            'concepto' => 'required|string|max:200',
            'monto' => 'required|numeric|gt:0',
            'fecha' => 'nullable|date',
            'referencia' => 'nullable|string|max:100',
        ], [], ['categoria' => 'la categoría', 'concepto' => 'el concepto', 'monto' => 'el monto']);
        $c = InmuebleCosto::create($d + ['inmueble_id' => $inm->id, 'created_by' => auth()->id()]);
        $inm->registrar('costo', "Costo agregado: {$c->concepto} $" . number_format($c->monto, 2));
        return response()->json(['success' => true, 'costo' => $this->filaCosto($c), 'costeo' => Costeo::uno($inm)]);
    }

    public function eliminarCosto($id, $costo)
    {
        $inm = Inmueble::findOrFail($id);
        $c = InmuebleCosto::where('inmueble_id', $inm->id)->findOrFail($costo);
        $c->delete();
        $inm->registrar('costo', "Costo eliminado: {$c->concepto} $" . number_format($c->monto, 2));
        return response()->json(['success' => true, 'costeo' => Costeo::uno($inm)]);
    }

    // ------------------------------------------------------------------ archivos y fotos

    public function subirArchivos(Request $request, $id)
    {
        $inm = Inmueble::findOrFail($id);
        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Inmueble::TIPOS_ARCHIVO))],
            'archivos' => 'required|array|max:20',
            'archivos.*' => 'file|max:' . self::MAX_ARCHIVO_KB,
        ], ['archivos.*.max' => 'Cada archivo puede pesar máximo 20 MB.'], ['archivos' => 'los archivos']);

        $nuevos = [];
        foreach ($request->file('archivos') as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            if (!in_array($ext, self::EXTENSIONES, true)) {
                throw ValidationException::withMessages(['archivos' => "{$f->getClientOriginalName()}: tipo de archivo no permitido."]);
            }
        }
        foreach ($request->file('archivos') as $f) {
            $ruta = $f->storeAs("inmuebles/{$inm->id}", time() . '_' . uniqid() . '.' . strtolower($f->getClientOriginalExtension()), 'public');
            $nuevos[] = $this->filaArchivo(InmuebleArchivo::create([
                'inmueble_id' => $inm->id, 'tipo' => $request->tipo, 'nombre_original' => $f->getClientOriginalName(),
                'ruta' => $ruta, 'mime_type' => $f->getMimeType(), 'tamano' => $f->getSize(), 'created_by' => auth()->id(),
            ]));
        }
        $inm->registrar('archivo', count($nuevos) . ' archivo(s) de tipo ' . Inmueble::TIPOS_ARCHIVO[$request->tipo] . '.');
        return response()->json(['success' => true, 'archivos' => $nuevos]);
    }

    public function verArchivo(Request $request, $archivo)
    {
        $a = InmuebleArchivo::findOrFail($archivo);
        abort_unless(Storage::disk('public')->exists($a->ruta), 404);
        return $request->boolean('descargar') || !$a->esImagen()
            ? Storage::disk('public')->download($a->ruta, $a->nombre_original)
            : response()->file(Storage::disk('public')->path($a->ruta), ['Content-Type' => $a->mime_type, 'Cache-Control' => 'private, max-age=86400']);
    }

    public function eliminarArchivo($archivo)
    {
        $a = InmuebleArchivo::findOrFail($archivo);
        Storage::disk('public')->delete($a->ruta);
        $a->delete();
        Inmueble::find($a->inmueble_id)?->registrar('archivo', "Archivo eliminado: {$a->nombre_original}");
        return response()->json(['success' => true]);
    }

    // ------------------------------------------------------------------ apoyo

    private function validar(Request $request, ?Inmueble $actual = null): array
    {
        $d = $request->validate([
            'proyecto_id' => 'nullable|integer|exists:proyectos,id',
            'clave' => 'nullable|string|max:60',
            'nombre' => 'nullable|string|max:150',
            'tipo' => ['required', Rule::in(array_keys(Inmueble::TIPOS))],
            'origen' => ['required', Rule::in(array_keys(Inmueble::ORIGENES))],
            'estatus' => ['nullable', Rule::in(array_keys(Inmueble::ESTATUS))],
            'manzana' => 'nullable|string|max:20',
            'lote' => 'nullable|string|max:20',
            'prototipo' => 'nullable|string|max:80',
            'calle' => 'nullable|string|max:200',
            'num_exterior' => 'nullable|string|max:30',
            'num_interior' => 'nullable|string|max:30',
            'colonia' => 'nullable|string|max:150',
            'municipio' => 'nullable|string|max:120',
            'estado' => 'nullable|string|max:80',
            'codigo_postal' => 'nullable|string|max:10',
            'm2_terreno' => 'nullable|numeric|min:0',
            'm2_construccion' => 'nullable|numeric|min:0',
            'recamaras' => 'nullable|integer|min:0|max:50',
            'banos' => 'nullable|numeric|min:0|max:50',
            'estacionamientos' => 'nullable|integer|min:0|max:50',
            'niveles' => 'nullable|integer|min:0|max:100',
            'precio_lista' => 'nullable|numeric|min:0',
            'precio_venta' => 'nullable|numeric|min:0',
            'costo_adquisicion' => 'nullable|numeric|min:0',
            'fecha_adquisicion' => 'nullable|date',
            'valor_avaluo' => 'nullable|numeric|min:0',
            'fecha_avaluo' => 'nullable|date',
            'descripcion' => 'nullable|string|max:5000',
            'notas' => 'nullable|string|max:5000',
            'responsable_id' => 'nullable|integer|exists:users,id',
            'destino' => ['nullable', Rule::in(array_keys(Inmueble::DESTINOS))],
            'uso_renta' => ['nullable', Rule::in(array_keys(Inmueble::USOS_RENTA))],
            'renta_lista' => 'nullable|numeric|min:0',
            'cuenta_predial' => ['nullable', 'string', 'max:150', 'regex:/^[0-9A-Za-z\-\s]+$/'],
        ], [
            'required' => 'Falta capturar :attribute.', 'numeric' => ':attribute debe ser un número.',
            'min' => ':attribute no puede ser negativo.', 'exists' => ':attribute no es válido.', 'in' => ':attribute no es válido.',
            'date' => ':attribute no es una fecha válida.', 'regex' => ':attribute solo lleva letras, números y guiones.',
        ], [
            'tipo' => 'el tipo', 'origen' => 'el origen', 'proyecto_id' => 'el proyecto', 'm2_terreno' => 'los m² de terreno',
            'm2_construccion' => 'los m² de construcción', 'precio_lista' => 'el precio de lista', 'precio_venta' => 'el precio de venta',
            'costo_adquisicion' => 'el costo de adquisición', 'valor_avaluo' => 'el valor de avalúo', 'responsable_id' => 'el responsable',
            'destino' => 'el destino', 'uso_renta' => 'el uso para renta', 'renta_lista' => 'la renta de lista', 'cuenta_predial' => 'la cuenta predial',
        ]);
        // Sin el giro de arrendamiento el destino no se captura: se conserva el que tenga (o venta)
        $d['destino'] = $d['destino'] ?? ($actual->destino ?? 'venta');
        foreach (['clave', 'manzana'] as $c) if (!empty($d[$c])) $d[$c] = mb_strtoupper(trim($d[$c]));
        $d['costo_adquisicion'] = $d['costo_adquisicion'] ?? 0;
        if (!empty($d['proyecto_id']) && !empty($d['manzana']) && !empty($d['lote'])) {
            $repetido = Inmueble::where('proyecto_id', $d['proyecto_id'])->where('manzana', $d['manzana'])->where('lote', $d['lote'])
                ->when($actual, fn ($q) => $q->where('id', '!=', $actual->id))->value('clave');
            if ($repetido) throw ValidationException::withMessages(['lote' => "La manzana {$d['manzana']} lote {$d['lote']} ya existe ($repetido)."]);
        }
        return $d;
    }

    private function claveLibre(string $clave, ?int $excepto = null): void
    {
        if (Inmueble::withTrashed()->where('clave', $clave)->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))->exists()) {
            throw ValidationException::withMessages(['clave' => "Ya existe un inmueble con la clave $clave."]);
        }
    }

    /** M{manzana}-L{lote} del desarrollo, o INM-AAAA-NNN. */
    private function generarClave(array $d): string
    {
        if (!empty($d['proyecto_id']) && !empty($d['manzana']) && !empty($d['lote'])) {
            $codigo = Proyecto::where('id', $d['proyecto_id'])->value('codigo');
            return "{$codigo}-M{$d['manzana']}-L" . str_pad($d['lote'], 2, '0', STR_PAD_LEFT);
        }
        $prefijo = ($d['origen'] === 'remate' ? 'REM-' : 'INM-') . now()->year . '-';
        $max = Inmueble::withTrashed()->where('clave', 'like', $prefijo . '%')->pluck('clave')
            ->map(fn ($c) => (int) substr($c, strlen($prefijo)))->max() ?? 0;
        return $prefijo . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
    }

    private function fila(Inmueble $i, array $c, ?InmuebleArchivo $foto): array
    {
        return [
            'id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'tipo' => $i->tipo, 'origen' => $i->origen,
            'estatus' => $i->estatus, 'manzana' => $i->manzana, 'lote' => $i->lote, 'prototipo' => $i->prototipo,
            'proyecto_id' => $i->proyecto_id, 'proyecto' => $i->proyecto ? "{$i->proyecto->codigo} · {$i->proyecto->nombre}" : null,
            'direccion' => $i->direccion(), 'm2_terreno' => $i->m2_terreno, 'm2_construccion' => $i->m2_construccion,
            'recamaras' => $i->recamaras, 'banos' => $i->banos, 'precio_lista' => $i->precio_lista, 'precio_venta' => $i->precio_venta,
            'destino' => $i->destino ?: 'venta', 'uso_renta' => $i->usoRenta(), 'renta_lista' => $i->renta_lista, 'cuenta_predial' => $i->cuenta_predial,
            'costo' => $c['total'], 'precio' => $c['precio'], 'utilidad' => $c['utilidad'], 'margen' => $c['margen'],
            'foto' => $foto ? route('inmuebles.archivo', $foto->id) : null,
            'url' => route('inmuebles.show', $i->id),
        ];
    }

    private function filaCosto(InmuebleCosto $c): array
    {
        return ['id' => $c->id, 'categoria' => $c->categoria, 'concepto' => $c->concepto, 'monto' => $c->monto,
            'fecha' => $c->fecha?->format('Y-m-d'), 'referencia' => $c->referencia];
    }

    private function filaArchivo(InmuebleArchivo $a): array
    {
        return ['id' => $a->id, 'tipo' => $a->tipo, 'nombre' => $a->nombre_original, 'tamano' => $a->tamano,
            'imagen' => $a->esImagen(), 'url' => route('inmuebles.archivo', $a->id),
            'descargar' => route('inmuebles.archivo', $a->id) . '?descargar=1'];
    }

    private function proyectosConInmuebles($inmuebles): array
    {
        return Proyecto::whereIn('id', $inmuebles->pluck('proyecto_id')->filter()->unique())->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'modalidad'])->map(fn ($p) => ['id' => $p->id, 'nombre' => "{$p->codigo} · {$p->nombre}",
                'modalidad' => $p->modalidad])->values()->all();
    }

    private function catalogos(): array
    {
        return ['tipos' => Inmueble::TIPOS, 'origenes' => Inmueble::ORIGENES, 'estatus' => $this->estatusVisibles(),
            'destinos' => Inmueble::DESTINOS, 'usosRenta' => Inmueble::USOS_RENTA, 'rentas' => Giro::rentas(),
            'categorias' => Inmueble::CATEGORIAS_COSTO, 'tiposArchivo' => Inmueble::TIPOS_ARCHIVO, 'modalidades' => Giro::MODALIDADES];
    }

    /** Los estatus de renta solo se ofrecen con el giro de arrendamiento (o si algún inmueble ya los usa). */
    private function estatusVisibles(): array
    {
        if (Giro::rentas() || Inmueble::whereIn('estatus', ['en_renta', 'rentado'])->exists()) return Inmueble::ESTATUS;
        return array_filter(Inmueble::ESTATUS, fn ($e) => empty($e['renta']));
    }

    private function datosFicha(?Inmueble $inm = null): array
    {
        $proyectos = Proyecto::where(fn ($q) => $q->where('modalidad', '!=', 'obra_terceros')->when($inm?->proyecto_id, fn ($q2) => $q2->orWhere('id', $inm->proyecto_id)))
            ->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'modalidad']);
        return [
            'proyectos' => $proyectos->map(fn ($p) => ['id' => $p->id, 'nombre' => "{$p->codigo} · {$p->nombre}",
                'modalidad' => $p->modalidad, 'modalidad_nombre' => Giro::MODALIDADES[$p->modalidad]['corto'] ?? ''])->values(),
            'usuarios' => User::whereNull('deleted_at')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name']),
            'catalogos' => $this->catalogos(),
        ];
    }
}

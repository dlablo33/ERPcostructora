<?php

namespace App\Http\Controllers;

use App\Models\Inmueble;
use App\Models\Inversionista;
use App\Models\Remate;
use App\Models\RemateArchivo;
use App\Models\RemateChecklist;
use App\Models\RemateComparable;
use App\Models\RemateInversion;
use App\Services\Inmuebles\Costeo;
use App\Services\Remates\Calculadora;
use App\Services\Remates\Embudo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Embudo de remates: oportunidades, análisis, calculadora de oferta, lista legal, inversionistas. */
class RemateController extends Controller
{
    private const LOCK_FOLIO = 740003;

    public function index()
    {
        $remates = Remate::with(['inmueble', 'responsable:id,name', 'inversiones'])
            ->withCount(['checklist', 'checklist as checklist_hechos_count' => fn ($q) => $q->whereNotNull('completado_at')])
            ->orderByDesc('id')->get();
        $costeo = Costeo::calcular($remates->pluck('inmueble')->filter()->values());
        $fotos = RemateArchivo::whereIn('remate_id', $remates->pluck('id'))->where('mime_type', 'like', 'image/%')
            ->orderBy('id')->get()->unique('remate_id')->keyBy('remate_id');

        return view('remates.index', [
            'remates' => $remates->map(fn ($r) => $this->fila($r, $r->inmueble ? ($costeo[$r->inmueble->id] ?? null) : null, $fotos[$r->id] ?? null))->values(),
            'catalogos' => $this->catalogos(),
        ]);
    }

    public function create()
    {
        return view('remates.ficha', $this->datosFicha());
    }

    public function show($id)
    {
        return view('remates.ficha', $this->datosFicha(Remate::findOrFail($id)));
    }

    public function store(Request $request)
    {
        $d = $this->validar($request);
        $r = DB::transaction(function () use ($d) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK_FOLIO]);
            $pre = 'RMT-' . now()->year . '-';
            $n = Remate::withTrashed()->where('folio', 'like', $pre . '%')->pluck('folio')->map(fn ($f) => (int) substr($f, strlen($pre)))->max() ?? 0;
            $r = Remate::create($d + [
                'folio' => $pre . str_pad($n + 1, 3, '0', STR_PAD_LEFT), 'etapa' => 'detectada', 'etapa_desde' => now(),
                'fecha_deteccion' => $d['fecha_deteccion'] ?? now()->toDateString(),
                'oferta_maxima' => Calculadora::calcular($d)['oferta_maxima'],
                'created_by' => auth()->id(), 'updated_by' => auth()->id(),
            ]);
            $r->crearChecklist();
            $r->registrar('creado', null, null, 'detectada');
            return $r;
        });
        return response()->json(['success' => true, 'message' => "Oportunidad {$r->folio} registrada", 'url' => route('remates.show', $r->id)]);
    }

    public function update(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $d = $this->validar($request, $r);
        DB::transaction(function () use ($r, $d) {
            $antes = $r->only(['valor_mercado', 'oferta_presentada', 'monto_adjudicacion', 'fecha_subasta']);
            $r->fill($d);
            $r->oferta_maxima = Calculadora::calcular($r)['oferta_maxima'];
            $r->updated_by = auth()->id();
            $sucio = array_keys($r->getDirty());
            $r->save();

            if (in_array('monto_adjudicacion', $sucio, true) && $r->inmueble) {
                $r->inmueble->update(['costo_adquisicion' => $r->monto_adjudicacion, 'updated_by' => auth()->id()]);
                $r->inmueble->registrar('editado', "Costo de adquisición actualizado desde el remate {$r->folio}.");
            }
            if (in_array('fecha_subasta', $sucio, true)) {
                RemateChecklist::where('remate_id', $r->id)->where('clave', 'audiencia')->whereNull('completado_at')
                    ->update(['fecha_limite' => $r->fecha_subasta?->toDateString()]);
            }
            $nombres = ['valor_mercado' => 'valor de mercado', 'oferta_presentada' => 'oferta presentada', 'monto_adjudicacion' => 'monto de adjudicación',
                'fecha_subasta' => 'fecha de subasta'];
            $cambios = collect($antes)->filter(fn ($v, $k) => in_array($k, $sucio, true))
                ->map(fn ($v, $k) => $nombres[$k] . ': ' . ($v instanceof \DateTimeInterface ? $v->format('d/m/Y H:i') : ($v ?? '—')) . ' → '
                    . ($r->$k instanceof \DateTimeInterface ? $r->$k->format('d/m/Y H:i') : ($r->$k ?? '—')));
            $r->registrar('editado', $cambios->isNotEmpty() ? $cambios->implode('; ') : 'Datos actualizados.');
        });
        return response()->json(['success' => true, 'message' => 'Cambios guardados'] + $this->paquete($r->fresh()));
    }

    public function cambiarEtapa(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $d = $request->validate([
            'etapa' => ['required', Rule::in(array_keys(Remate::ETAPAS))],
            'comentario' => 'nullable|string|max:1000',
            'motivo_descarte' => 'nullable|string|max:1000',
            'monto_adjudicacion' => 'nullable|numeric|min:0',
            'fecha_adjudicacion' => 'nullable|date',
            'oferta_presentada' => 'nullable|numeric|min:0',
            'precio_venta' => 'nullable|numeric|min:0',
        ], [], ['monto_adjudicacion' => 'el monto de adjudicación', 'fecha_adjudicacion' => 'la fecha de adjudicación', 'precio_venta' => 'el precio de venta']);
        $teniaInmueble = (bool) $r->inmueble_id;
        $r = Embudo::mover($r, $d['etapa'], $d);

        return response()->json(['success' => true, 'message' => 'Etapa: ' . Remate::ETAPAS[$r->etapa]['nombre']
            . (!$teniaInmueble && $r->inmueble_id ? " · se creó el proyecto {$r->proyecto?->codigo} y el inmueble {$r->inmueble?->clave}" : '')]
            + $this->paquete($r));
    }

    public function destroy($id)
    {
        $r = Remate::findOrFail($id);
        if ($r->inmueble_id) {
            return response()->json(['success' => false, 'message' => 'Ya se adquirió: tiene proyecto e inmueble. Descártala o véndela, no se puede eliminar.'], 422);
        }
        $r->registrar('eliminado');
        $r->delete();
        return response()->json(['success' => true, 'message' => "Oportunidad {$r->folio} eliminada"]);
    }

    // ------------------------------------------------------------------ comparables

    public function guardarComparable(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $d = $request->validate([
            'descripcion' => 'required|string|max:200', 'm2_construccion' => 'nullable|numeric|min:0', 'precio' => 'required|numeric|min:1',
            'fuente' => 'nullable|string|max:150', 'url' => 'nullable|url|max:500', 'fecha' => 'nullable|date',
        ], [], ['descripcion' => 'la descripción', 'precio' => 'el precio', 'url' => 'el enlace']);
        RemateComparable::create($d + ['remate_id' => $r->id]);
        return response()->json(['success' => true] + $this->paquete($r));
    }

    public function eliminarComparable($id, $comparable)
    {
        RemateComparable::where('remate_id', $id)->findOrFail($comparable)->delete();
        return response()->json(['success' => true] + $this->paquete(Remate::findOrFail($id)));
    }

    // ------------------------------------------------------------------ lista legal

    public function agregarPaso(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $d = $request->validate([
            'nombre' => 'required|string|max:200', 'grupo' => ['required', Rule::in(array_keys(Remate::GRUPOS_CHECKLIST))],
            'fecha_limite' => 'nullable|date',
        ], [], ['nombre' => 'el paso', 'grupo' => 'el grupo']);
        $orden = (int) RemateChecklist::where('remate_id', $r->id)->where('grupo', $d['grupo'])->max('orden') + 1;
        RemateChecklist::create($d + ['remate_id' => $r->id, 'orden' => $orden]);
        return response()->json(['success' => true] + $this->paquete($r));
    }

    public function actualizarPaso(Request $request, $id, $paso)
    {
        $r = Remate::findOrFail($id);
        $p = RemateChecklist::where('remate_id', $r->id)->findOrFail($paso);
        $d = $request->validate(['hecho' => 'sometimes|boolean', 'fecha_limite' => 'sometimes|nullable|date', 'notas' => 'sometimes|nullable|string|max:1000']);
        if (array_key_exists('hecho', $d)) {
            $p->completado_at = $d['hecho'] ? ($p->completado_at ?? now()) : null;
            $p->completado_por = $d['hecho'] ? ($p->completado_por ?? auth()->id()) : null;
            $r->registrar('lista', ($d['hecho'] ? 'Hecho: ' : 'Reabierto: ') . $p->nombre);
            if ($d['hecho'] && $p->clave === 'posesion' && !$r->fecha_posesion) $r->update(['fecha_posesion' => now()->toDateString()]);
        }
        if (array_key_exists('fecha_limite', $d)) $p->fecha_limite = $d['fecha_limite'];
        if (array_key_exists('notas', $d)) $p->notas = $d['notas'];
        $p->save();
        return response()->json(['success' => true] + $this->paquete($r));
    }

    public function eliminarPaso($id, $paso)
    {
        $p = RemateChecklist::where('remate_id', $id)->findOrFail($paso);
        if ($p->clave) return response()->json(['success' => false, 'message' => 'Los pasos de la lista base no se eliminan; márcalo como hecho o anota que no aplica.'], 422);
        $p->delete();
        return response()->json(['success' => true] + $this->paquete(Remate::findOrFail($id)));
    }

    // ------------------------------------------------------------------ inversionistas

    public function guardarInversion(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $d = $request->validate([
            'inversionista_id' => 'nullable|required_without:nuevo_nombre|exists:inversionistas,id',
            'nuevo_nombre' => 'nullable|required_without:inversionista_id|string|max:200',
            'nuevo_telefono' => 'nullable|string|max:30', 'nuevo_email' => 'nullable|email|max:150',
            'capital' => 'required|numeric|min:1', 'participacion_pct' => 'required|numeric|min:0|max:100',
            'fecha' => 'nullable|date', 'notas' => 'nullable|string|max:1000',
        ], ['inversionista_id.required_without' => 'Elige un inversionista o escribe el nombre de uno nuevo.',
            'nuevo_nombre.required_without' => 'Elige un inversionista o escribe el nombre de uno nuevo.'],
            ['capital' => 'el capital', 'participacion_pct' => 'el % de utilidad']);

        $actual = RemateInversion::where('remate_id', $r->id)->sum('participacion_pct');
        if ($actual + $d['participacion_pct'] > 100) {
            throw ValidationException::withMessages(['participacion_pct' => 'Entre todos los inversionistas no pueden pasar del 100 % de la utilidad (ya van ' . (float) $actual . ' %).']);
        }
        DB::transaction(function () use ($r, $d) {
            $invId = $d['inversionista_id'] ?? Inversionista::create(['nombre' => $d['nuevo_nombre'], 'telefono' => $d['nuevo_telefono'] ?? null,
                'email' => $d['nuevo_email'] ?? null, 'created_by' => auth()->id()])->id;
            $inv = RemateInversion::create(['remate_id' => $r->id, 'inversionista_id' => $invId, 'capital' => $d['capital'],
                'participacion_pct' => $d['participacion_pct'], 'fecha' => $d['fecha'] ?? now()->toDateString(), 'notas' => $d['notas'] ?? null]);
            $r->registrar('inversion', $inv->inversionista->nombre . ': capital $' . number_format($d['capital'], 2) . ", {$d['participacion_pct']} % de la utilidad.");
        });
        return response()->json(['success' => true, 'inversionistas' => $this->listaInversionistas()] + $this->paquete($r));
    }

    public function eliminarInversion($id, $inversion)
    {
        $r = Remate::findOrFail($id);
        $i = RemateInversion::where('remate_id', $r->id)->findOrFail($inversion);
        $r->registrar('inversion', 'Se quitó la inversión de ' . ($i->inversionista?->nombre ?? '—') . '.');
        $i->delete();
        return response()->json(['success' => true] + $this->paquete($r));
    }

    public function inversionistas()
    {
        $inversiones = RemateInversion::with(['remate.inmueble', 'remate.inversiones.inversionista', 'inversionista'])->get();
        $repartos = $inversiones->pluck('remate')->filter()->unique('id')->mapWithKeys(fn ($r) => [$r->id => Calculadora::reparto($r)]);

        $filas = Inversionista::orderBy('nombre')->get()->map(function ($inv) use ($inversiones, $repartos) {
            $suyas = $inversiones->where('inversionista_id', $inv->id)->filter(fn ($i) => $i->remate)->map(function ($i) use ($repartos) {
                $rep = collect($repartos[$i->remate_id]['filas'] ?? [])->firstWhere('id', $i->id);
                return [
                    'remate_id' => $i->remate_id, 'folio' => $i->remate->folio, 'titulo' => $i->remate->titulo, 'etapa' => $i->remate->etapa,
                    'capital' => $i->capital, 'participacion_pct' => $i->participacion_pct, 'fecha' => $i->fecha?->toDateString(),
                    'utilidad' => $rep['utilidad'] ?? 0, 'base' => $repartos[$i->remate_id]['base'] ?? 'estimada',
                    'activo' => !(Remate::ETAPAS[$i->remate->etapa]['cerrada'] ?? false),
                ];
            })->values();
            return [
                'id' => $inv->id, 'nombre' => $inv->nombre, 'rfc' => $inv->rfc, 'telefono' => $inv->telefono, 'email' => $inv->email,
                'banco' => $inv->banco, 'clabe' => $inv->clabe, 'notas' => $inv->notas, 'activo' => $inv->activo,
                'inversiones' => $suyas,
                'capital_activo' => $suyas->where('activo', true)->sum('capital'),
                'capital_total' => $suyas->sum('capital'),
                'utilidad_real' => $suyas->where('base', 'real')->sum('utilidad'),
                'utilidad_estimada' => $suyas->where('base', 'estimada')->where('activo', true)->sum('utilidad'),
            ];
        });
        return view('remates.inversionistas', ['inversionistas' => $filas, 'etapas' => Remate::ETAPAS]);
    }

    public function guardarInversionista(Request $request, $id = null)
    {
        $d = $request->validate([
            'nombre' => 'required|string|max:200', 'rfc' => 'nullable|string|max:13', 'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150', 'banco' => 'nullable|string|max:100', 'clabe' => 'nullable|digits:18',
            'notas' => 'nullable|string|max:2000', 'activo' => 'sometimes|boolean',
        ], ['clabe.digits' => 'La CLABE debe tener 18 dígitos.'], ['nombre' => 'el nombre', 'email' => 'el correo']);
        $inv = $id ? tap(Inversionista::findOrFail($id))->update($d) : Inversionista::create($d + ['created_by' => auth()->id()]);
        return response()->json(['success' => true, 'message' => 'Inversionista guardado', 'id' => $inv->id]);
    }

    // ------------------------------------------------------------------ archivos

    public function subirArchivos(Request $request, $id)
    {
        $r = Remate::findOrFail($id);
        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Remate::TIPOS_ARCHIVO))],
            'archivos' => 'required|array|max:20',
            'archivos.*' => 'file|max:' . InmuebleController::MAX_ARCHIVO_KB,
        ], ['archivos.*.max' => 'Cada archivo puede pesar máximo 20 MB.'], ['archivos' => 'los archivos']);
        foreach ($request->file('archivos') as $f) {
            if (!in_array(strtolower($f->getClientOriginalExtension()), InmuebleController::EXTENSIONES, true)) {
                throw ValidationException::withMessages(['archivos' => "{$f->getClientOriginalName()}: tipo de archivo no permitido."]);
            }
        }
        $nuevos = [];
        foreach ($request->file('archivos') as $f) {
            $ruta = $f->storeAs("remates/{$r->id}", time() . '_' . uniqid() . '.' . strtolower($f->getClientOriginalExtension()), 'public');
            $nuevos[] = $this->filaArchivo(RemateArchivo::create([
                'remate_id' => $r->id, 'tipo' => $request->tipo, 'nombre_original' => $f->getClientOriginalName(),
                'ruta' => $ruta, 'mime_type' => $f->getMimeType(), 'tamano' => $f->getSize(), 'created_by' => auth()->id(),
            ]));
        }
        $r->registrar('archivo', count($nuevos) . ' archivo(s) de tipo ' . Remate::TIPOS_ARCHIVO[$request->tipo] . '.');
        return response()->json(['success' => true, 'archivos' => $nuevos]);
    }

    public function verArchivo(Request $request, $archivo)
    {
        $a = RemateArchivo::findOrFail($archivo);
        abort_unless(Storage::disk('public')->exists($a->ruta), 404);
        return $request->boolean('descargar') || !$a->esImagen()
            ? Storage::disk('public')->download($a->ruta, $a->nombre_original)
            : response()->file(Storage::disk('public')->path($a->ruta), ['Content-Type' => $a->mime_type, 'Cache-Control' => 'private, max-age=86400']);
    }

    public function eliminarArchivo($archivo)
    {
        $a = RemateArchivo::findOrFail($archivo);
        Storage::disk('public')->delete($a->ruta);
        $a->delete();
        Remate::find($a->remate_id)?->registrar('archivo', "Archivo eliminado: {$a->nombre_original}");
        return response()->json(['success' => true]);
    }

    // ------------------------------------------------------------------ apoyo

    private function validar(Request $request, ?Remate $actual = null): array
    {
        $num = 'nullable|numeric|min:0|max:999999999999';
        $d = $request->validate([
            'titulo' => 'required|string|max:200',
            'tipo_inmueble' => ['required', Rule::in(array_keys(Inmueble::TIPOS))],
            'origen_remate' => ['required', Rule::in(array_keys(Remate::ORIGENES))],
            'fuente' => 'nullable|string|max:150', 'expediente' => 'nullable|string|max:100', 'juzgado' => 'nullable|string|max:150',
            'calle' => 'nullable|string|max:150', 'num_exterior' => 'nullable|string|max:20', 'num_interior' => 'nullable|string|max:20',
            'colonia' => 'nullable|string|max:120', 'municipio' => 'nullable|string|max:120', 'estado' => 'nullable|string|max:80',
            'codigo_postal' => 'nullable|string|max:10',
            'm2_terreno' => 'nullable|numeric|min:0|max:9999999', 'm2_construccion' => 'nullable|numeric|min:0|max:9999999',
            'recamaras' => 'nullable|integer|min:0|max:50', 'banos' => 'nullable|numeric|min:0|max:50',
            'ocupacion' => ['required', Rule::in(array_keys(Remate::OCUPACION))],
            'estado_legal' => ['nullable', Rule::in(array_keys(Remate::ESTADOS_LEGALES))],
            'riesgo_legal' => ['required', Rule::in(array_keys(Remate::RIESGOS))],
            'notas_legales' => 'nullable|string|max:5000',
            'precio_base' => $num, 'valor_avaluo' => $num, 'valor_mercado' => $num,
            'adeudos_estimados' => $num, 'costo_legal_estimado' => $num, 'costo_remodelacion_estimado' => $num,
            'costo_desalojo_estimado' => $num, 'costo_mensual_estimado' => $num,
            'meses_estimados' => 'nullable|integer|min:1|max:120',
            'impuestos_pct' => 'nullable|numeric|min:0|max:100', 'comision_pct' => 'nullable|numeric|min:0|max:100',
            'roi_objetivo_pct' => 'nullable|numeric|min:0|max:500',
            'oferta_presentada' => $num, 'monto_adjudicacion' => $num,
            'fecha_deteccion' => 'nullable|date', 'fecha_subasta' => 'nullable|date', 'fecha_adjudicacion' => 'nullable|date',
            'fecha_posesion' => 'nullable|date',
            'notas' => 'nullable|string|max:5000',
            'responsable_id' => 'nullable|exists:users,id',
        ], [
            'titulo.required' => 'Ponle un nombre o referencia a la oportunidad.',
        ], [
            'titulo' => 'el nombre', 'tipo_inmueble' => 'el tipo', 'origen_remate' => 'el origen', 'ocupacion' => 'la ocupación',
            'riesgo_legal' => 'el riesgo legal', 'precio_base' => 'el precio base', 'valor_avaluo' => 'el avalúo', 'valor_mercado' => 'el valor de mercado',
            'meses_estimados' => 'los meses estimados', 'fecha_subasta' => 'la fecha de subasta', 'roi_objetivo_pct' => 'el rendimiento objetivo',
        ]);
        // Los campos de la calculadora tienen valor por defecto en la tabla: vacío = 0 (o el default)
        foreach (['adeudos_estimados', 'costo_legal_estimado', 'costo_remodelacion_estimado', 'costo_desalojo_estimado', 'costo_mensual_estimado'] as $k) {
            $d[$k] = $d[$k] ?? 0;
        }
        foreach (['meses_estimados' => 8, 'impuestos_pct' => 3, 'comision_pct' => 3, 'roi_objetivo_pct' => 25] as $k => $def) {
            $d[$k] = $d[$k] ?? $def;
        }
        return $d;
    }

    private function fila(Remate $r, ?array $c, ?RemateArchivo $foto): array
    {
        $calc = Calculadora::calcular($r);
        return [
            'id' => $r->id, 'folio' => $r->folio, 'titulo' => $r->titulo, 'etapa' => $r->etapa,
            'dias_etapa' => $r->etapa_desde ? (int) $r->etapa_desde->diffInDays(now()) : null,
            'origen' => $r->origen_remate, 'tipo' => $r->tipo_inmueble, 'colonia' => $r->colonia, 'municipio' => $r->municipio,
            'm2_construccion' => $r->m2_construccion, 'riesgo' => $r->riesgo_legal, 'ocupacion' => $r->ocupacion,
            'precio_base' => $r->precio_base, 'valor_mercado' => $r->valor_mercado, 'oferta_maxima' => $calc['oferta_maxima'],
            'oferta' => $calc['oferta'], 'oferta_tipo' => $calc['oferta_tipo'], 'roi' => $calc['roi'], 'semaforo' => $calc['semaforo'],
            'monto_adjudicacion' => $r->monto_adjudicacion,
            'fecha_subasta' => $r->fecha_subasta?->format('Y-m-d H:i'),
            'responsable' => $r->responsable?->name,
            'checklist' => ['hechos' => (int) $r->checklist_hechos_count, 'total' => (int) $r->checklist_count],
            'capital_inversionistas' => $r->inversiones->sum('capital'),
            'inmueble' => $r->inmueble ? ['id' => $r->inmueble->id, 'clave' => $r->inmueble->clave, 'estatus' => $r->inmueble->estatus] : null,
            'real' => $c ? ['total' => $c['total'], 'precio' => $c['precio'], 'utilidad' => $c['utilidad'],
                'roi' => $c['utilidad'] !== null && $c['total'] > 0 ? round($c['utilidad'] / $c['total'] * 100, 1) : null,
                'vendido' => Inmueble::ESTATUS[$r->inmueble->estatus]['vende'] ?? false] : null,
            'foto' => $foto ? route('remates.archivo', $foto->id) : null,
            'motivo_descarte' => $r->motivo_descarte,
        ];
    }

    /** Lo calculado de la ficha (se devuelve tras cada cambio). */
    private function paquete(Remate $r): array
    {
        $r->load(['inmueble', 'proyecto:id,codigo,nombre', 'comparables', 'checklist.completadoPor:id,name', 'historial.usuario:id,name', 'inversiones.inversionista']);
        $comparativo = Calculadora::comparativo($r);
        return [
            'etapa' => $r->etapa,
            'datos' => ['oferta_maxima' => $r->oferta_maxima, 'monto_adjudicacion' => $r->monto_adjudicacion, 'fecha_adjudicacion' => $r->fecha_adjudicacion?->toDateString(),
                'oferta_presentada' => $r->oferta_presentada, 'motivo_descarte' => $r->motivo_descarte, 'fecha_posesion' => $r->fecha_posesion?->toDateString()],
            'calc' => Calculadora::calcular($r),
            'comparativo' => $comparativo,
            'reparto' => Calculadora::reparto($r, $comparativo),
            'vinculos' => [
                'inmueble' => $r->inmueble ? ['id' => $r->inmueble->id, 'clave' => $r->inmueble->clave, 'estatus' => $r->inmueble->estatus,
                    'precio_venta' => $r->inmueble->precio_venta, 'url' => route('inmuebles.show', $r->inmueble->id)] : null,
                'proyecto' => $r->proyecto ? ['id' => $r->proyecto->id, 'nombre' => "{$r->proyecto->codigo} · {$r->proyecto->nombre}",
                    'url' => url("/proyectos/{$r->proyecto->id}/edit")] : null,
            ],
            'comparables' => $r->comparables->map(fn ($c) => ['id' => $c->id, 'descripcion' => $c->descripcion, 'm2_construccion' => $c->m2_construccion,
                'precio' => $c->precio, 'fuente' => $c->fuente, 'url' => $c->url, 'fecha' => $c->fecha?->toDateString(),
                'm2_precio' => $c->m2_construccion > 0 ? round($c->precio / $c->m2_construccion, 2) : null])->values(),
            'checklist' => $r->checklist->map(fn ($p) => ['id' => $p->id, 'clave' => $p->clave, 'nombre' => $p->nombre, 'grupo' => $p->grupo,
                'fecha_limite' => $p->fecha_limite?->toDateString(), 'hecho' => (bool) $p->completado_at,
                'completado' => $p->completado_at?->format('d/m/Y'), 'por' => $p->completadoPor?->name, 'notas' => $p->notas,
                'vencido' => !$p->completado_at && $p->fecha_limite && $p->fecha_limite->lt(today())])->values(),
            'historial' => $r->historial->map(fn ($h) => ['accion' => $h->accion, 'de' => $h->etapa_anterior, 'a' => $h->etapa_nueva,
                'comentario' => $h->comentario, 'usuario' => $h->usuario?->name ?? 'Sistema', 'fecha' => $h->created_at?->timezone('America/Mexico_City')->format('d/m/Y H:i')])->values(),
        ];
    }

    private function filaArchivo(RemateArchivo $a): array
    {
        return ['id' => $a->id, 'tipo' => $a->tipo, 'nombre' => $a->nombre_original, 'tamano' => $a->tamano, 'imagen' => $a->esImagen(),
            'url' => route('remates.archivo', $a->id), 'fecha' => $a->created_at?->format('d/m/Y')];
    }

    private function listaInversionistas(): array
    {
        return Inversionista::where('activo', true)->orderBy('nombre')->get(['id', 'nombre'])->toArray();
    }

    /** La etapa En renta solo aparece con el giro de arrendamiento (o si algún remate ya está en ella). */
    private function etapasVisibles(): array
    {
        if (\App\Support\Giro::rentas() || Remate::where('etapa', 'en_renta')->exists()) return Remate::ETAPAS;
        return array_diff_key(Remate::ETAPAS, ['en_renta' => true]);
    }

    private function catalogos(): array
    {
        return [
            'etapas' => $this->etapasVisibles(), 'origenes' => Remate::ORIGENES, 'ocupacion' => Remate::OCUPACION,
            'estados_legales' => Remate::ESTADOS_LEGALES, 'riesgos' => Remate::RIESGOS, 'grupos' => Remate::GRUPOS_CHECKLIST,
            'tipos' => Inmueble::TIPOS, 'tipos_archivo' => Remate::TIPOS_ARCHIVO, 'estatus_inmueble' => Inmueble::ESTATUS,
        ];
    }

    private function datosFicha(?Remate $r = null): array
    {
        $datos = $r ? collect($r->attributesToArray())->except(['deleted_at'])->all() : null;   // con casts: montos como número
        if ($r) {
            foreach (['fecha_deteccion', 'fecha_adjudicacion', 'fecha_posesion'] as $k) $datos[$k] = $r->$k?->toDateString();
            $datos['fecha_subasta'] = $r->fecha_subasta?->format('Y-m-d\TH:i');
            $datos['direccion'] = $r->direccion();
        }
        return [
            'remate' => $datos,
            'paquete' => $r ? $this->paquete($r) : null,
            'archivos' => $r ? $r->archivos->map(fn ($a) => $this->filaArchivo($a))->values() : [],
            'catalogos' => $this->catalogos(),
            'usuarios' => DB::table('users')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name']),
            'inversionistas' => $this->listaInversionistas(),
        ];
    }
}

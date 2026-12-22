<?php

namespace App\Http\Controllers;

use App\Models\Desarrollo;
use App\Models\DesarrolloTramite;
use App\Models\Inmueble;
use App\Models\Proyecto;
use App\Models\Prototipo;
use App\Models\VentaInmueble;
use App\Services\Desarrollos\Obra;
use App\Services\Inmuebles\Costeo;
use App\Services\Ventas\Operacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Desarrollos con lotes (fase 4 inmobiliaria): terreno y due diligence, prototipos de vivienda, plano de
 * manzanas y lotes, avance de obra por vivienda y reparto de costos (terreno, urbanización y vivienda).
 * Un desarrollo es un proyecto en modalidad desarrollo_propio; sus lotes son inmuebles.
 */
class DesarrolloController extends Controller
{
    private const DISCO = 'local';

    public function index()
    {
        $proyectos = Proyecto::where('modalidad', 'desarrollo_propio')->orderByDesc('id')->get();
        $ids = $proyectos->pluck('id');
        $desarrollos = Desarrollo::whereIn('proyecto_id', $ids)->get()->keyBy('proyecto_id');
        $inmuebles = Inmueble::whereIn('proyecto_id', $ids)->get();
        $costeo = Costeo::calcular($inmuebles);
        $avances = Obra::avances($inmuebles->pluck('id'));
        $tramites = DesarrolloTramite::whereIn('desarrollo_id', $desarrollos->pluck('id'))->get()->groupBy('desarrollo_id');
        $ventas = VentaInmueble::whereIn('inmueble_id', $inmuebles->pluck('id'))->where('estatus', '!=', 'cancelada')->get()->groupBy('inmueble_id');

        $filas = $proyectos->map(function ($p) use ($desarrollos, $inmuebles, $costeo, $avances, $tramites, $ventas) {
            $des = $desarrollos[$p->id] ?? null;
            $lotes = $inmuebles->where('proyecto_id', $p->id);
            $casas = $lotes->filter(fn ($i) => $i->m2_construccion > 0);
            $enObra = $casas->filter(fn ($i) => ($avances[$i->id]['total'] ?? 0) > 0 && ($avances[$i->id]['total'] ?? 0) < 100);
            $tr = $des ? ($tramites[$des->id] ?? collect()) : collect();
            $vendidos = $lotes->filter(fn ($i) => Inmueble::ESTATUS[$i->estatus]['vende'] ?? false);
            return [
                'id' => $p->id, 'codigo' => $p->codigo, 'nombre' => $des?->nombre_comercial ?: $p->nombre, 'proyecto' => $p->nombre,
                'ubicacion' => $des?->ubicacion ?: $p->ubicacion, 'configurado' => (bool) $des, 'url' => route('desarrollos.show', $p->id),
                'lotes' => $lotes->count(), 'casas' => $casas->count(),
                'por_estatus' => $lotes->countBy('estatus')->all(),
                'en_obra' => $enObra->count(),
                'avance' => $casas->count() ? round($casas->avg(fn ($i) => $avances[$i->id]['total'] ?? 0), 1) : null,
                'vendidos' => $vendidos->count(),
                'ventas' => round($lotes->sum(fn ($i) => (float) ($ventas[$i->id] ?? collect())->sum('precio_venta')), 2),
                'invertido' => round($lotes->sum(fn ($i) => $costeo[$i->id]['total'] ?? 0), 2),
                'tramites' => $tr->count(), 'tramites_ok' => $tr->filter->cerrado()->count(),
                'tramites_vencidos' => $tr->filter(fn ($t) => !$t->cerrado() && $t->fecha_limite && $t->fecha_limite->isPast() && !$t->fecha_limite->isToday())->count(),
            ];
        })->values();

        return view('desarrollos.index', ['desarrollos' => $filas, 'estatus' => Inmueble::ESTATUS]);
    }

    public function show($proyecto)
    {
        $p = $this->proyecto($proyecto);
        if (request()->wantsJson()) return response()->json(['success' => true] + $this->paquete($p));
        return view('desarrollos.ficha', ['paquete' => $this->paquete($p), 'catalogos' => $this->catalogos($p)]);
    }

    /** Datos del terreno (crea el desarrollo y su lista de trámites la primera vez). */
    public function guardar(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate([
            'nombre_comercial' => 'nullable|string|max:150', 'ubicacion' => 'nullable|string|max:255',
            'superficie_total' => 'nullable|numeric|min:0', 'superficie_vendible' => 'nullable|numeric|min:0', 'area_vialidades' => 'nullable|numeric|min:0',
            'area_donacion' => 'nullable|numeric|min:0', 'area_verde' => 'nullable|numeric|min:0', 'precio_terreno' => 'nullable|numeric|min:0',
            'fecha_compra_terreno' => 'nullable|date', 'uso_suelo' => 'nullable|string|max:120', 'densidad' => 'nullable|numeric|min:0',
            'viviendas_autorizadas' => 'nullable|integer|min:0', 'clave_catastral' => 'nullable|string|max:80', 'inicio_ventas' => 'nullable|date',
            'notas' => 'nullable|string|max:5000',
        ]);
        $suma = (float) ($d['superficie_vendible'] ?? 0) + (float) ($d['area_vialidades'] ?? 0) + (float) ($d['area_donacion'] ?? 0) + (float) ($d['area_verde'] ?? 0);
        if (!empty($d['superficie_total']) && $suma > $d['superficie_total'] * 1.001) {
            throw ValidationException::withMessages(['superficie_total' => 'Vendible + vialidades + donación + áreas verdes (' . number_format($suma, 2) . ' m²) supera la superficie total del terreno.']);
        }
        DB::transaction(function () use ($p, $d) {
            $des = Desarrollo::where('proyecto_id', $p->id)->first();
            if ($des) {
                $des->update($d + ['updated_by' => auth()->id()]);
            } else {
                $des = Desarrollo::create($d + ['proyecto_id' => $p->id, 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
                $des->crearTramites();
            }
        });
        return $this->ok($p, 'Desarrollo guardado');
    }

    // ------------------------------------------------------------------ trámites

    public function guardarTramite(Request $request, $proyecto, $tramite = null)
    {
        $p = $this->proyecto($proyecto);
        $des = $this->desarrollo($p);
        $d = $request->validate([
            'nombre' => 'required|string|max:200', 'grupo' => ['required', Rule::in(array_keys(Desarrollo::GRUPOS_TRAMITE))],
            'estatus' => ['required', Rule::in(array_keys(Desarrollo::ESTATUS_TRAMITE))], 'dependencia' => 'nullable|string|max:150',
            'folio_oficio' => 'nullable|string|max:80', 'fecha_solicitud' => 'nullable|date', 'fecha_limite' => 'nullable|date',
            'fecha_resolucion' => 'nullable|date', 'vigencia_hasta' => 'nullable|date', 'costo' => 'nullable|numeric|min:0',
            'responsable_id' => 'nullable|integer|exists:users,id', 'notas' => 'nullable|string|max:2000',
        ]);
        if ($d['estatus'] === 'aprobado' && empty($d['fecha_resolucion'])) $d['fecha_resolucion'] = now()->toDateString();
        if ($tramite) {
            $t = DesarrolloTramite::where('desarrollo_id', $des->id)->findOrFail($tramite);
            $t->update($d);
        } else {
            DesarrolloTramite::create($d + ['desarrollo_id' => $des->id, 'orden' => (int) DesarrolloTramite::where('desarrollo_id', $des->id)->max('orden') + 10]);
        }
        return $this->ok($p, 'Trámite guardado');
    }

    public function eliminarTramite($proyecto, $tramite)
    {
        $p = $this->proyecto($proyecto);
        $t = DesarrolloTramite::where('desarrollo_id', $this->desarrollo($p)->id)->findOrFail($tramite);
        if ($t->archivo_ruta) Storage::disk(self::DISCO)->delete($t->archivo_ruta);
        $t->delete();
        return $this->ok($p, 'Trámite eliminado');
    }

    public function archivoTramite(Request $request, $proyecto, $tramite)
    {
        $p = $this->proyecto($proyecto);
        $t = DesarrolloTramite::where('desarrollo_id', $this->desarrollo($p)->id)->findOrFail($tramite);
        $request->validate(['archivo' => 'required|file|max:' . InmuebleController::MAX_ARCHIVO_KB], ['archivo.max' => 'El archivo puede pesar máximo 20 MB.']);
        $f = $request->file('archivo');
        $ext = strtolower($f->getClientOriginalExtension());
        if (!in_array($ext, InmuebleController::EXTENSIONES, true)) throw ValidationException::withMessages(['archivo' => 'Tipo de archivo no permitido.']);
        $ruta = $f->storeAs("desarrollos/{$p->id}", time() . '_' . uniqid() . '.' . $ext, self::DISCO);
        if ($t->archivo_ruta) Storage::disk(self::DISCO)->delete($t->archivo_ruta);
        $t->update(['archivo_ruta' => $ruta, 'archivo_nombre' => $f->getClientOriginalName()]);
        return $this->ok($p, 'Documento adjunto');
    }

    public function verArchivoTramite($tramite)
    {
        $t = DesarrolloTramite::findOrFail($tramite);
        abort_unless($t->archivo_ruta && Storage::disk(self::DISCO)->exists($t->archivo_ruta), 404);
        return Storage::disk(self::DISCO)->response($t->archivo_ruta, $t->archivo_nombre);
    }

    // ------------------------------------------------------------------ prototipos

    public function guardarPrototipo(Request $request, $proyecto, $prototipo = null)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('inm_prototipos', 'nombre')->where('proyecto_id', $p->id)->whereNull('deleted_at')->ignore($prototipo)],
            'm2_construccion' => 'required|numeric|min:1', 'm2_terreno_min' => 'nullable|numeric|min:0', 'recamaras' => 'nullable|integer|min:0|max:20',
            'banos' => 'nullable|numeric|min:0|max:20', 'niveles' => 'nullable|integer|min:1|max:10', 'estacionamientos' => 'nullable|integer|min:0|max:20',
            'costo_m2' => 'nullable|numeric|min:0', 'dias_obra' => 'nullable|integer|min:1|max:2000', 'precio_base' => 'nullable|numeric|min:0',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'descripcion' => 'nullable|string|max:2000',
        ], [], ['nombre' => 'el nombre del prototipo']);
        $d['color'] = $d['color'] ?? '#2563eb';
        DB::transaction(function () use ($p, $d, $prototipo) {
            if (!$prototipo) { Prototipo::create($d + ['proyecto_id' => $p->id]); return; }
            $proto = Prototipo::where('proyecto_id', $p->id)->findOrFail($prototipo);
            $proto->update($d);
            // Las casas que aún no se venden toman los datos nuevos del prototipo
            Inmueble::where('prototipo_id', $proto->id)->whereNotIn('estatus', ['vendido', 'escriturado', 'entregado'])->update([
                'prototipo' => $proto->nombre, 'm2_construccion' => $proto->m2_construccion, 'recamaras' => $proto->recamaras, 'banos' => $proto->banos,
                'niveles' => $proto->niveles, 'estacionamientos' => $proto->estacionamientos, 'updated_at' => now(),
            ]);
        });
        return $this->ok($p, 'Prototipo guardado');
    }

    public function eliminarPrototipo($proyecto, $prototipo)
    {
        $p = $this->proyecto($proyecto);
        $proto = Prototipo::where('proyecto_id', $p->id)->findOrFail($prototipo);
        if ($n = Inmueble::where('prototipo_id', $proto->id)->count()) {
            throw ValidationException::withMessages(['prototipo' => "El prototipo {$proto->nombre} está en $n lote(s): quítaselo antes de eliminarlo."]);
        }
        $proto->delete();
        return $this->ok($p, 'Prototipo eliminado');
    }

    /** Modelo 3D del prototipo: un solo archivo .glb (glTF binario, con texturas incluidas). */
    public function subirModelo(Request $request, $proyecto, $prototipo)
    {
        $p = $this->proyecto($proyecto);
        $proto = Prototipo::where('proyecto_id', $p->id)->findOrFail($prototipo);
        $request->validate(['modelo' => 'required|file|max:' . InmuebleController::MAX_ARCHIVO_KB], ['modelo.max' => 'El modelo puede pesar máximo 20 MB.', 'modelo.uploaded' => 'El archivo no se pudo subir: revisa el límite de tamaño del servidor (upload_max_filesize).']);
        $f = $request->file('modelo');
        $cabeza = file_get_contents($f->getRealPath(), false, null, 0, 4);
        if (strtolower($f->getClientOriginalExtension()) !== 'glb' || $cabeza !== 'glTF') {
            throw ValidationException::withMessages(['modelo' => 'Sube el modelo como .glb (glTF binario). SketchUp, Revit, Blender y la mayoría de los programas 3D lo exportan.']);
        }
        $ruta = $f->storeAs("desarrollos/{$p->id}/prototipos", $proto->id . '_' . time() . '.glb', self::DISCO);
        if ($proto->modelo_ruta) Storage::disk(self::DISCO)->delete($proto->modelo_ruta);
        $proto->update(['modelo_ruta' => $ruta, 'modelo_nombre' => mb_substr($f->getClientOriginalName(), 0, 255)]);
        return $this->ok($p, 'Modelo 3D cargado en ' . $proto->nombre);
    }

    public function girarModelo(Request $request, $proyecto, $prototipo)
    {
        $p = $this->proyecto($proyecto);
        $proto = Prototipo::where('proyecto_id', $p->id)->findOrFail($prototipo);
        $d = $request->validate(['giro' => ['required', 'integer', Rule::in([0, 90, 180, 270])]]);
        $proto->update(['modelo_giro' => $d['giro']]);
        return $this->ok($p, 'Orientación del modelo guardada');
    }

    public function quitarModelo($proyecto, $prototipo)
    {
        $p = $this->proyecto($proyecto);
        $proto = Prototipo::where('proyecto_id', $p->id)->findOrFail($prototipo);
        if ($proto->modelo_ruta) Storage::disk(self::DISCO)->delete($proto->modelo_ruta);
        $proto->update(['modelo_ruta' => null, 'modelo_nombre' => null, 'modelo_giro' => 0]);
        return $this->ok($p, 'Modelo 3D quitado');
    }

    public function verModelo($prototipo)
    {
        $proto = Prototipo::findOrFail($prototipo);
        abort_unless($proto->modelo_ruta && Storage::disk(self::DISCO)->exists($proto->modelo_ruta), 404);
        return Storage::disk(self::DISCO)->response($proto->modelo_ruta, $proto->modelo_nombre, [
            'Content-Type' => 'model/gltf-binary', 'Cache-Control' => 'private, max-age=86400']);
    }

    /** Acomodo de manzanas en la vista 3D (centro en metros y giro); null vuelve al automático. */
    public function guardarAcomodo3d(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $des = $this->desarrollo($p);
        $d = $request->validate([
            'manzanas' => 'nullable|array|max:200',
            'manzanas.*.x' => 'required|numeric|between:-5000,5000',
            'manzanas.*.z' => 'required|numeric|between:-5000,5000',
            'manzanas.*.rot' => ['required', 'integer', Rule::in([0, 90, 180, 270])],
        ]);
        $m = isset($d['manzanas']) ? array_map(fn ($v) => ['x' => round((float) $v['x'], 1), 'z' => round((float) $v['z'], 1), 'rot' => (int) $v['rot']], $d['manzanas']) : null;
        $des->forceFill(['acomodo_3d' => $m ? ['manzanas' => $m] : null])->save();
        return $this->ok($p, $m ? 'Acomodo de manzanas guardado' : 'Acomodo automático restablecido');
    }

    public function asignarPrototipo(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate(['inmuebles' => 'required|array|min:1|max:1000', 'inmuebles.*' => 'integer',
            'prototipo_id' => 'nullable|integer', 'aplicar_precio' => 'boolean']);
        $n = Obra::asignarPrototipo($p->id, $d['inmuebles'], $d['prototipo_id'] ?? null, (bool) ($d['aplicar_precio'] ?? false));
        return $this->ok($p, $d['prototipo_id'] ?? null ? "Prototipo asignado a $n lote(s)" : "$n lote(s) quedan sin vivienda");
    }

    // ------------------------------------------------------------------ obra y precios

    public function avance(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate(['inmuebles' => 'required|array|min:1|max:1000', 'inmuebles.*' => 'integer',
            'etapas' => 'required|array', 'etapas.*' => 'nullable|numeric|min:0|max:100', 'fecha' => 'nullable|date']);
        $ids = Inmueble::where('proyecto_id', $p->id)->whereIn('id', $d['inmuebles'])->pluck('id')->all();
        if (count($ids) !== count(array_unique($d['inmuebles']))) throw ValidationException::withMessages(['inmuebles' => 'Algunos inmuebles no son de este desarrollo.']);
        $etapas = array_filter($d['etapas'], fn ($v) => $v !== null && $v !== '');
        $r = Obra::registrar($ids, $etapas, $d['fecha'] ?? null);
        $msg = "Avance registrado en {$r['actualizados']} vivienda(s)" . ($r['terminadas'] ? '. Terminadas: ' . implode(', ', $r['terminadas']) : '');
        return $this->ok($p, $msg);
    }

    public function precios(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate(['inmuebles' => 'required|array|min:1|max:1000', 'inmuebles.*' => 'integer',
            'modo' => ['required', Rule::in(['fijo', 'porcentaje', 'monto'])], 'valor' => 'required|numeric']);
        $n = 0;
        DB::transaction(function () use ($p, $d, &$n) {
            $lotes = Inmueble::where('proyecto_id', $p->id)->whereIn('id', $d['inmuebles'])->lockForUpdate()->get();
            foreach ($lotes as $inm) {
                if (!in_array($inm->estatus, ['disponible', 'en_obra', 'bloqueado', 'adquisicion'], true)) continue;   // vendidos y apartados conservan su precio
                $antes = (float) $inm->precio_lista;
                $nuevo = match ($d['modo']) { 'fijo' => (float) $d['valor'], 'porcentaje' => $antes * (1 + $d['valor'] / 100), 'monto' => $antes + $d['valor'] };
                $nuevo = round(max(0, $nuevo), -2);
                if ($nuevo == $antes) continue;
                $inm->update(['precio_lista' => $nuevo, 'updated_by' => auth()->id()]);
                $inm->registrar('precio', 'Precio de lista: $' . number_format($antes, 2) . ' → $' . number_format($nuevo, 2) . '.');
                $n++;
            }
        });
        return $this->ok($p, "Precio actualizado en $n inmueble(s)" . ($n < count($d['inmuebles']) ? ' (los apartados y vendidos no cambian)' : ''));
    }

    /** Clasifica los costos del proyecto (destino y, opcional, el inmueble al que se cargan completos). */
    public function clasificarCostos(Request $request, $proyecto)
    {
        $p = $this->proyecto($proyecto);
        $d = $request->validate(['costos' => 'required|array|max:5000', 'costos.*.tabla' => ['required', Rule::in(array_keys(Costeo::TABLAS))],
            'costos.*.id' => 'required|integer', 'costos.*.destino' => ['nullable', Rule::in(array_keys(Costeo::CAPAS))], 'costos.*.inmueble_id' => 'nullable|integer']);
        $validos = Inmueble::where('proyecto_id', $p->id)->pluck('id')->all();
        $n = 0;
        DB::transaction(function () use ($p, $d, $validos, &$n) {
            foreach ($d['costos'] as $c) {
                if (!empty($c['inmueble_id']) && !in_array((int) $c['inmueble_id'], $validos, true)) {
                    throw ValidationException::withMessages(['costos' => 'Un costo apunta a un inmueble de otro proyecto.']);
                }
                $destino = ($c['destino'] ?? null) === 'sin_clasificar' ? null : ($c['destino'] ?? null);
                $n += DB::table($c['tabla'])->where('id', $c['id'])->where('proyecto_id', $p->id)
                    ->update(['destino_inm' => $destino, 'inmueble_id' => $c['inmueble_id'] ?: null]);
            }
        });
        return $this->ok($p, "$n costo(s) clasificados");
    }

    // ------------------------------------------------------------------ armado de datos

    private function proyecto($id): Proyecto
    {
        $p = Proyecto::findOrFail($id);
        abort_unless($p->modalidad === 'desarrollo_propio', 404, 'El proyecto no es un desarrollo propio.');
        return $p;
    }

    private function desarrollo(Proyecto $p): Desarrollo
    {
        return Desarrollo::where('proyecto_id', $p->id)->first()
            ?? throw ValidationException::withMessages(['desarrollo' => 'Primero guarda los datos del terreno del desarrollo.']);
    }

    private function ok(Proyecto $p, string $mensaje)
    {
        return response()->json(['success' => true, 'message' => $mensaje] + $this->paquete($p->fresh()));
    }

    private function paquete(Proyecto $p): array
    {
        $des = Desarrollo::where('proyecto_id', $p->id)->first();
        $inmuebles = Inmueble::where('proyecto_id', $p->id)->get()
            ->sortBy(fn ($i) => sprintf('%-10s%08d%s', $i->manzana ?? '~', (int) $i->lote, $i->clave))->values();
        $costeo = Costeo::calcular($inmuebles);
        $avances = Obra::avances($inmuebles->pluck('id'));
        $prototipos = Prototipo::where('proyecto_id', $p->id)->orderBy('nombre')->get();
        $ventas = VentaInmueble::with('comprador:id,nombre')->whereIn('inmueble_id', $inmuebles->pluck('id'))
            ->whereIn('estatus', Operacion::activas())->get()->keyBy('inmueble_id');

        $lotes = $inmuebles->map(function ($i) use ($costeo, $avances, $ventas) {
            $c = $costeo[$i->id]; $a = $avances[$i->id]; $v = $ventas[$i->id] ?? null;
            // Proyectado: lo ya gastado más lo que falta de construir según el presupuesto del prototipo
            $proyectado = round($c['total'] + ($c['presupuesto_vivienda'] ? $c['presupuesto_vivienda'] * (1 - $a['total'] / 100) : 0), 2);
            return [
                'id' => $i->id, 'clave' => $i->clave, 'manzana' => $i->manzana, 'lote' => $i->lote, 'tipo' => $i->tipo, 'estatus' => $i->estatus,
                'prototipo_id' => $i->prototipo_id, 'prototipo' => $i->prototipo, 'm2_terreno' => $i->m2_terreno, 'm2_construccion' => $i->m2_construccion,
                'niveles' => $i->niveles, 'estacionamientos' => $i->estacionamientos,
                'precio_lista' => $i->precio_lista, 'precio' => $c['precio'], 'avance' => $a['total'], 'etapas' => $a['etapas'], 'actualizado' => $a['actualizado'],
                'obra_inicio' => $i->obra_inicio?->toDateString(), 'obra_terminada' => $i->obra_terminada?->toDateString(),
                'url' => route('inmuebles.show', $i->id),
                'venta' => $v ? ['folio' => $v->folio, 'estatus' => $v->estatus, 'comprador' => $v->comprador?->nombre, 'url' => route('inmobiliaria.ventas.show', $v->id)] : null,
                'apartar' => in_array($i->estatus, Operacion::APARTABLE, true) && $i->seVende() ? route('inmobiliaria.ventas.create', ['inmueble' => $i->id]) : null,
                'costo' => ['capas' => $c['capas'], 'obra' => $c['obra'], 'propios' => $c['adquisicion'] + $c['propios'], 'total' => $c['total'],
                    'utilidad' => $c['utilidad'], 'margen' => $c['margen'], 'presupuesto' => $c['presupuesto_vivienda'], 'proyectado' => $proyectado,
                    'margen_proy' => $c['precio'] > 0 ? round(($c['precio'] - $proyectado) / $c['precio'] * 100, 1) : null],
            ];
        })->values();

        // Renglones de costo del proyecto para clasificarlos
        $costos = collect();
        foreach (['costos_directos' => ['subtotal', 'fecha', "coalesce(proveedor_nombre, '')"], 'costos_indirectos' => ['subtotal', 'fecha', "coalesce(proveedor_nombre, '')"],
                  'gastos_contratista' => ['monto', 'fecha_gasto', "coalesce(proveedor_externo, '')"]] as $tabla => [$monto, $fecha, $prov]) {
            $costos = $costos->concat(DB::table($tabla)->where('proyecto_id', $p->id)->whereNull('deleted_at')
                ->selectRaw("id, '$tabla' as tabla, concepto, $fecha as fecha, $monto as monto, $prov as proveedor, " . ($tabla === 'costos_directos' ? 'categoria' : ($tabla === 'gastos_contratista' ? 'tipo_gasto' : 'categoria')) . ' as categoria, destino_inm, inmueble_id')
                ->get());
        }
        $costos = $costos->sortByDesc('fecha')->values()->map(fn ($c) => ['tabla' => $c->tabla, 'id' => $c->id, 'concepto' => $c->concepto, 'fecha' => $c->fecha,
            'monto' => (float) $c->monto, 'proveedor' => $c->proveedor, 'categoria' => $c->categoria, 'destino' => $c->destino_inm ?: 'sin_clasificar', 'inmueble_id' => $c->inmueble_id]);

        $tramites = $des ? $des->tramites()->with('responsable:id,name')->get()->map(fn ($t) => [
            'id' => $t->id, 'clave' => $t->clave, 'nombre' => $t->nombre, 'grupo' => $t->grupo, 'estatus' => $t->estatus, 'dependencia' => $t->dependencia,
            'folio_oficio' => $t->folio_oficio, 'fecha_solicitud' => $t->fecha_solicitud?->toDateString(), 'fecha_limite' => $t->fecha_limite?->toDateString(),
            'fecha_resolucion' => $t->fecha_resolucion?->toDateString(), 'vigencia_hasta' => $t->vigencia_hasta?->toDateString(), 'costo' => $t->costo,
            'responsable_id' => $t->responsable_id, 'responsable' => $t->responsable?->name, 'notas' => $t->notas,
            'archivo' => $t->archivo_ruta ? ['nombre' => $t->archivo_nombre, 'url' => route('desarrollos.tramites.archivo', $t->id)] : null,
            'vencido' => !$t->cerrado() && $t->fecha_limite && $t->fecha_limite->lt(today()),
            'por_vencer' => !$t->cerrado() && $t->fecha_limite && $t->fecha_limite->gte(today()) && $t->fecha_limite->lte(today()->addDays(15)),
            'vigencia_vence' => $t->estatus === 'aprobado' && $t->vigencia_hasta && $t->vigencia_hasta->lte(today()->addDays(60)),
        ])->values() : collect();

        return [
            'proyecto' => ['id' => $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'ubicacion' => $p->ubicacion, 'url' => url("/proyectos/{$p->id}")],
            'desarrollo' => $des ? collect($des->attributesToArray())->except(['created_at', 'updated_at', 'deleted_at'])
                ->merge(['fecha_compra_terreno' => $des->fecha_compra_terreno?->toDateString(), 'inicio_ventas' => $des->inicio_ventas?->toDateString()])->all() : null,
            'tramites' => $tramites,
            'acomodo3d' => $des?->acomodo_3d,
            'prototipos' => $prototipos->map(fn ($x) => collect($x->attributesToArray())->except(['created_at', 'updated_at', 'deleted_at', 'modelo_ruta', 'modelo_nombre', 'modelo_giro'])->all() + [
                'modelo' => $x->modelo3d(),
                'presupuesto' => $x->presupuesto(), 'lotes' => $lotes->where('prototipo_id', $x->id)->count(),
                'vendidos' => $lotes->where('prototipo_id', $x->id)->filter(fn ($l) => Inmueble::ESTATUS[$l['estatus']]['vende'] ?? false)->count(),
            ])->values(),
            'lotes' => $lotes,
            'costos' => $costos,
            'resumen' => $this->resumen($p, $des, $lotes, $costos),
        ];
    }

    private function resumen(Proyecto $p, ?Desarrollo $des, $lotes, $costos): array
    {
        $vende = fn ($l) => Inmueble::ESTATUS[$l['estatus']]['vende'] ?? false;
        $casas = $lotes->filter(fn ($l) => $l['m2_construccion'] > 0);
        $ingresoVendido = $lotes->filter($vende)->sum('precio');
        $ingresoInventario = $lotes->reject($vende)->sum(fn ($l) => (float) $l['precio']);
        $costoFecha = $lotes->sum(fn ($l) => $l['costo']['total']);
        $porEjercer = $casas->sum(fn ($l) => $l['costo']['presupuesto'] ? $l['costo']['presupuesto'] * (1 - $l['avance'] / 100) : 0);
        $ingresos = $ingresoVendido + $ingresoInventario;

        // Absorción: ventas (apartados y más, sin canceladas) por mes en los últimos 6 meses
        $ventas = VentaInmueble::whereIn('inmueble_id', $lotes->pluck('id'))->where('estatus', '!=', 'cancelada')
            ->where('fecha_apartado', '>=', now()->subMonths(5)->startOfMonth())->get(['fecha_apartado']);
        $meses = [];
        for ($m = 5; $m >= 0; $m--) {
            $f = now()->subMonths($m);
            $meses[] = ['mes' => $f->format('Y-m'), 'ventas' => $ventas->filter(fn ($v) => $v->fecha_apartado->format('Y-m') === $f->format('Y-m'))->count()];
        }
        $ritmo = round(collect($meses)->avg('ventas'), 2);
        $inventario = $lotes->filter(fn ($l) => in_array($l['estatus'], ['disponible', 'en_obra'], true))->count();

        $capas = [];
        foreach (Costeo::CAPAS as $k => $nombre) $capas[$k] = ['nombre' => $nombre, 'total' => round($costos->where('destino', $k)->sum('monto'), 2)];
        $asignadoDirecto = round($costos->whereNotNull('inmueble_id')->sum('monto'), 2);

        return [
            'lotes' => $lotes->count(), 'casas' => $casas->count(), 'lotes_solos' => $lotes->count() - $casas->count(),
            'por_estatus' => $lotes->countBy('estatus')->all(),
            'sin_iniciar' => $casas->where('avance', 0)->count(), 'en_obra' => $casas->filter(fn ($l) => $l['avance'] > 0 && $l['avance'] < 100)->count(),
            'terminadas' => $casas->where('avance', '>=', 100)->count(),
            'avance' => $casas->count() ? round($casas->avg('avance'), 1) : null,
            'm2_lotes' => round($lotes->sum('m2_terreno'), 2),
            'ingreso_vendido' => round($ingresoVendido, 2), 'ingreso_inventario' => round($ingresoInventario, 2), 'ingresos' => round($ingresos, 2),
            'costo_fecha' => round($costoFecha, 2), 'por_ejercer' => round($porEjercer, 2),
            'utilidad' => round($ingresos - $costoFecha - $porEjercer, 2),
            'margen' => $ingresos > 0 ? round(($ingresos - $costoFecha - $porEjercer) / $ingresos * 100, 1) : null,
            'cobrado' => round((float) DB::table('inm_venta_cobros as c')->join('inm_ventas as v', 'c.venta_id', '=', 'v.id')
                ->whereIn('v.inmueble_id', $lotes->pluck('id'))->whereNull('c.anulado_at')->whereNull('v.deleted_at')->sum('c.monto'), 2),
            'absorcion' => $meses, 'ritmo' => $ritmo, 'inventario' => $inventario,
            'meses_agotar' => $ritmo > 0 ? round($inventario / $ritmo, 1) : null,
            'capas' => $capas, 'costo_proyecto' => round($costos->sum('monto'), 2), 'asignado_directo' => $asignadoDirecto,
            'sin_clasificar' => $costos->where('destino', 'sin_clasificar')->whereNull('inmueble_id')->count(),
            'm2_vendible_lotificado' => $des?->superficie_vendible ? round($lotes->sum('m2_terreno') / $des->superficie_vendible * 100, 1) : null,
        ];
    }

    private function catalogos(Proyecto $p): array
    {
        return [
            'estatus' => Inmueble::ESTATUS, 'etapas' => Obra::ETAPAS, 'capas' => Costeo::CAPAS,
            'grupos' => Desarrollo::GRUPOS_TRAMITE, 'estatus_tramite' => Desarrollo::ESTATUS_TRAMITE,
            'usuarios' => DB::table('users')->where('estatus', 'Activo')->orderBy('name')->get(['id', 'name']),
            'tablas' => ['costos_directos' => 'Costo directo', 'costos_indirectos' => 'Costo indirecto', 'gastos_contratista' => 'Contratista'],
            'urls' => [
                'base' => url("/desarrollos/{$p->id}"), 'lotes' => route('inmuebles.generar-lotes'), 'index' => route('desarrollos.index'),
                'costo_directo' => url('/proyectos/' . $p->id),
            ],
        ];
    }
}

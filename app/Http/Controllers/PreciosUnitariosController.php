<?php

namespace App\Http\Controllers;

use App\Models\Licitacion;
use App\Models\LicitacionOferta;
use App\Models\PuConcepto;
use App\Models\PuInsumo;
use App\Models\PuMatriz;
use App\Models\PuPresupuesto;
use App\Services\Licitaciones\Proceso;
use App\Services\PreciosUnitarios\Calculadora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Propuesta económica con precios unitarios: presupuestos, insumos, conceptos con su matriz, sobrecosto,
 * explosión de insumos, programa y formatos. Una versión de oferta de la licitación se genera desde aquí.
 */
class PreciosUnitariosController extends Controller
{
    private const MAX_CONCEPTOS = 2000;
    private const MAX_INSUMOS = 3000;

    public function __construct(private Calculadora $calc)
    {
        $this->middleware('auth');
    }

    // ==================== PRESUPUESTOS ====================

    public function index(Request $request)
    {
        return view('proyectos.precios-unitarios.index', [
            'licitaciones' => Licitacion::orderByDesc('fecha_publicacion')->get(['id', 'no_licitacion', 'nombre', 'estado']),
            'licitacionId' => $request->integer('licitacion') ?: null,
        ]);
    }

    public function lista(Request $request)
    {
        $q = PuPresupuesto::query()->leftJoin('licitaciones as l', 'l.id', '=', 'pu_presupuestos.licitacion_id')
            ->select('pu_presupuestos.*', 'l.no_licitacion', 'l.nombre as licitacion_nombre', 'l.estado as licitacion_estado')
            ->orderByDesc('pu_presupuestos.updated_at');
        if ($request->filled('licitacion')) $q->where('pu_presupuestos.licitacion_id', $request->integer('licitacion'));

        $presupuestos = $q->get();
        $totales = DB::table('pu_conceptos')->whereIn('presupuesto_id', $presupuestos->pluck('id'))->where('es_basico', false)
            ->groupBy('presupuesto_id')->select('presupuesto_id', DB::raw('SUM(ROUND(cantidad * precio_unitario, 2)) as total'), DB::raw('COUNT(*) as conceptos'))
            ->get()->keyBy('presupuesto_id');

        return response()->json(['data' => $presupuestos->map(fn ($p) => $p->only(['id', 'nombre', 'estatus', 'moneda', 'licitacion_id', 'no_licitacion', 'licitacion_nombre', 'licitacion_estado', 'updated_at'])
            + ['total' => (float) ($totales[$p->id]->total ?? 0), 'conceptos' => (int) ($totales[$p->id]->conceptos ?? 0)])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'licitacion_id' => 'nullable|integer|exists:licitaciones,id',
            'copiar_de' => 'nullable|integer|exists:pu_presupuestos,id',
        ]);
        $p = DB::transaction(function () use ($data) {
            $origen = !empty($data['copiar_de']) ? PuPresupuesto::find($data['copiar_de']) : null;
            $l = !empty($data['licitacion_id']) ? Licitacion::find($data['licitacion_id']) : null;
            $p = PuPresupuesto::create([
                'nombre' => $data['nombre'], 'licitacion_id' => $l?->id, 'moneda' => 'MXN', 'fecha_base' => now()->toDateString(),
                'plazo_dias' => $l?->plazo_ejecucion_dias, 'created_by' => auth()->id(),
                'fsr' => $origen?->fsr ?? Calculadora::FSR_OMISION, 'pct_herramienta' => $origen?->pct_herramienta ?? 3,
                'pct_indirectos_oficina' => $origen?->pct_indirectos_oficina ?? 0, 'pct_indirectos_campo' => $origen?->pct_indirectos_campo ?? 0,
                'pct_financiamiento' => $origen?->pct_financiamiento ?? 0, 'pct_utilidad' => $origen?->pct_utilidad ?? 0,
                'pct_cargos_adicionales' => $origen?->pct_cargos_adicionales ?? 0,
            ]);
            if ($origen) $this->copiarInsumosDe($p, $origen);
            return $p;
        });

        return response()->json(['success' => true, 'id' => $p->id, 'message' => 'Presupuesto creado']);
    }

    public function show(PuPresupuesto $presupuesto)
    {
        return view('proyectos.precios-unitarios.editor', [
            'presupuesto' => $presupuesto,
            'licitaciones' => Licitacion::orderByDesc('fecha_publicacion')->get(['id', 'no_licitacion', 'nombre']),
            'tipos' => Calculadora::TIPOS,
        ]);
    }

    /** Todo el presupuesto calculado, en una respuesta. */
    public function datos(PuPresupuesto $presupuesto)
    {
        $p = $presupuesto->fresh('licitacion');
        $insumos = PuInsumo::where('presupuesto_id', $p->id)->orderBy('tipo')->orderBy('clave')->get()->keyBy('id');
        $conceptos = PuConcepto::with('matriz')->where('presupuesto_id', $p->id)->orderBy('orden')->orderBy('id')->get()->keyBy('id');
        $mo = $insumos->where('tipo', 'mano_obra')->mapWithKeys(fn ($i) => [$i->id => $i->costo_real])->all();
        $uso = PuMatriz::whereIn('concepto_id', $conceptos->keys())->whereNotNull('insumo_id')->groupBy('insumo_id')->select('insumo_id', DB::raw('COUNT(*) as n'))->pluck('n', 'insumo_id');

        $usadoEn = [];
        foreach ($conceptos as $o) foreach ($o->matriz as $m) if ($m->basico_id) $usadoEn[$m->basico_id][] = $o->clave;
        $catalogo = $conceptos->where('es_basico', false);
        $cd = $catalogo->sum(fn ($c) => $c->cantidad * $c->costo_directo);
        $total = $catalogo->sum(fn ($c) => round($c->cantidad * $c->precio_unitario, 2));
        $porTipo = [];
        foreach ($catalogo as $c) foreach ($c->desglose ?? [] as $t => $v) $porTipo[$t] = ($porTipo[$t] ?? 0) + $c->cantidad * $v;

        return response()->json([
            'presupuesto' => $p->only(['id', 'nombre', 'licitacion_id', 'moneda', 'plazo_dias', 'periodo_programa', 'estatus', 'notas',
                'pct_indirectos_oficina', 'pct_indirectos_campo', 'pct_financiamiento', 'pct_utilidad', 'pct_cargos_adicionales', 'pct_herramienta', 'indirectos'])
                + ['fecha_base' => $p->fecha_base?->toDateString(), 'fecha_inicio' => $p->fecha_inicio?->toDateString(),
                    'licitacion' => $p->licitacion?->only(['id', 'no_licitacion', 'nombre', 'estado', 'monto_estimado'])],
            'fsr' => $this->calc->fsr($p),
            'factor' => $this->calc->factor($p),
            'insumos' => $insumos->values()->map(fn ($i) => $i->only(['id', 'tipo', 'clave', 'descripcion', 'unidad', 'costo', 'costo_real', 'fsr', 'datos'])
                + ['usos' => (int) ($uso[$i->id] ?? 0), 'ch' => $i->tipo === 'equipo' ? $this->calc->costoHorario($i, $mo) : null]),
            'conceptos' => $conceptos->values()->map(fn ($c) => $c->only(['id', 'es_basico', 'frente', 'partida', 'subpartida', 'clave', 'descripcion', 'unidad', 'cantidad',
                'pct_herramienta', 'costo_directo', 'precio_unitario', 'desglose', 'programa', 'orden'])
                + ['importe' => round($c->cantidad * $c->precio_unitario, 2), 'analisis' => $this->calc->analisis($p, $c, $insumos, $conceptos),
                    'usado_en' => array_values(array_unique($usadoEn[$c->id] ?? []))]),
            'totales' => ['costo_directo' => round($cd, 2), 'total' => round($total, 2), 'por_tipo' => array_map(fn ($v) => round($v, 2), $porTipo),
                'sin_matriz' => $catalogo->filter(fn ($c) => $c->matriz->isEmpty())->count(), 'conceptos' => $catalogo->count()],
            'explosion' => $this->calc->explosion($p, $insumos, $conceptos),
            'programa' => $this->calc->programa($p, $conceptos),
            'ofertas' => $p->licitacion_id ? LicitacionOferta::where('licitacion_id', $p->licitacion_id)->orderByDesc('version')->get(['id', 'version', 'importe', 'presentada_at']) : [],
            'otros' => PuPresupuesto::where('id', '<>', $p->id)->orderByDesc('updated_at')->limit(50)->get(['id', 'nombre']),
            'fsr_omision' => Calculadora::FSR_OMISION,
            'ch_omision' => Calculadora::CH_OMISION,
        ]);
    }

    public function update(Request $request, PuPresupuesto $presupuesto)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'licitacion_id' => 'nullable|integer|exists:licitaciones,id',
            'moneda' => 'required|in:MXN,USD',
            'fecha_base' => 'nullable|date',
            'fecha_inicio' => 'nullable|date',
            'plazo_dias' => 'nullable|integer|min:1|max:3650',
            'periodo_programa' => 'required|in:semana,quincena,mes',
            'estatus' => 'required|in:borrador,revision,cerrado',
            'notas' => 'nullable|string|max:5000',
            'pct_indirectos_oficina' => 'required|numeric|min:0|max:100',
            'pct_indirectos_campo' => 'required|numeric|min:0|max:100',
            'pct_financiamiento' => 'required|numeric|min:-50|max:100',
            'pct_utilidad' => 'required|numeric|min:0|max:100',
            'pct_cargos_adicionales' => 'required|numeric|min:0|max:100',
            'pct_herramienta' => 'required|numeric|min:0|max:100',
            'fsr' => 'required|array',
            'fsr.*' => 'numeric|min:0|max:400',
        ]);
        // Un presupuesto cerrado sólo se puede reabrir; no cambia nada más
        if ($presupuesto->estatus === 'cerrado' && $data['estatus'] === 'cerrado') {
            throw ValidationException::withMessages(['estatus' => 'El presupuesto está cerrado. Cámbialo a borrador o revisión para editarlo.']);
        }
        $data['fsr'] = array_map('floatval', array_intersect_key($data['fsr'], Calculadora::FSR_OMISION)) + Calculadora::FSR_OMISION;

        DB::transaction(function () use ($presupuesto, $data) {
            $presupuesto->update($data);
            $this->calc->recalcular($presupuesto->fresh());
        });

        return response()->json(['success' => true, 'message' => 'Datos guardados y presupuesto recalculado']);
    }

    public function destroy(PuPresupuesto $presupuesto)
    {
        $presupuesto->delete();
        return response()->json(['success' => true, 'message' => 'Presupuesto eliminado']);
    }

    // ==================== INSUMOS ====================

    public function guardarInsumo(Request $request, PuPresupuesto $presupuesto, ?int $insumo = null)
    {
        $this->editable($presupuesto);
        $data = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Calculadora::TIPOS))],
            'clave' => ['required', 'string', 'max:30', Rule::unique('pu_insumos', 'clave')->where('presupuesto_id', $presupuesto->id)->ignore($insumo)],
            'descripcion' => 'required|string|max:500',
            'unidad' => 'required|string|max:20',
            'costo' => 'required|numeric|min:0|max:999999999',
            'fsr' => 'nullable|numeric|min:1|max:5',
            'datos' => 'nullable|array',
            'datos.*' => 'nullable|numeric|min:0|max:999999999',
        ]);
        if ($data['tipo'] === 'equipo') {
            $datos = array_intersect_key($data['datos'] ?? [], Calculadora::CH_OMISION);
            if (!empty($datos['operador_id']) && !PuInsumo::where('presupuesto_id', $presupuesto->id)->where('tipo', 'mano_obra')->whereKey($datos['operador_id'])->exists()) {
                throw ValidationException::withMessages(['datos.operador_id' => 'El operador debe ser una categoría de mano de obra de este presupuesto.']);
            }
            $data['datos'] = array_map(fn ($v) => $v === null || $v === '' ? null : (float) $v, $datos);
            if (!empty($data['datos']['operador_id'])) $data['datos']['operador_id'] = (int) $data['datos']['operador_id'];
        } else {
            $data['datos'] = null;
        }
        if ($data['tipo'] !== 'mano_obra') $data['fsr'] = null;

        $registro = DB::transaction(function () use ($presupuesto, $insumo, $data) {
            $i = $insumo ? PuInsumo::where('presupuesto_id', $presupuesto->id)->findOrFail($insumo) : new PuInsumo();
            if ($insumo && $i->tipo !== $data['tipo'] && $i->tipo === 'mano_obra' && $this->operadorEnUso($presupuesto, $i->id)) {
                throw ValidationException::withMessages(['tipo' => 'Esta categoría es operador de un equipo; quítala del equipo antes de cambiar su tipo.']);
            }
            if (!$insumo && PuInsumo::where('presupuesto_id', $presupuesto->id)->count() >= self::MAX_INSUMOS) {
                throw ValidationException::withMessages(['clave' => 'Se alcanzó el máximo de insumos del presupuesto.']);
            }
            $i->fill($data);
            $i->presupuesto_id = $presupuesto->id;
            $i->save();
            $this->calc->recalcular($presupuesto);
            return $i->fresh();
        });

        return response()->json(['success' => true, 'data' => $registro, 'message' => $insumo ? 'Insumo actualizado' : 'Insumo agregado']);
    }

    public function eliminarInsumo(PuPresupuesto $presupuesto, int $insumo)
    {
        $this->editable($presupuesto);
        $i = PuInsumo::where('presupuesto_id', $presupuesto->id)->findOrFail($insumo);
        $usos = PuMatriz::where('insumo_id', $i->id)->count();
        if ($usos) throw ValidationException::withMessages(['insumo' => "El insumo {$i->clave} está en {$usos} matriz(es); quítalo de ellas primero."]);
        if ($i->tipo === 'mano_obra' && $this->operadorEnUso($presupuesto, $i->id)) {
            throw ValidationException::withMessages(['insumo' => "{$i->clave} es operador de un equipo; cámbialo en el equipo primero."]);
        }
        DB::transaction(function () use ($i, $presupuesto) {
            $i->delete();
            $this->calc->recalcular($presupuesto);
        });
        return response()->json(['success' => true, 'message' => 'Insumo eliminado']);
    }

    /**
     * Pegar insumos desde Excel: una fila por insumo con columnas clave, descripción, unidad, costo (tabuladas).
     * Si la clave ya existe se actualiza.
     */
    public function pegarInsumos(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        $data = $request->validate(['tipo' => ['required', Rule::in(array_keys(Calculadora::TIPOS))], 'texto' => 'required|string|max:500000']);
        $filas = $this->leerFilas($data['texto'], 4);
        $errores = [];
        foreach ($filas as $n => $f) {
            if (count($f) < 4 || $f[0] === '' || $f[1] === '' || $f[2] === '') { $errores[] = 'Fila ' . ($n + 1) . ': faltan columnas (clave, descripción, unidad, costo).'; continue; }
            if (mb_strlen($f[0]) > 30 || mb_strlen($f[2]) > 20) { $errores[] = 'Fila ' . ($n + 1) . ': la clave admite 30 caracteres y la unidad 20.'; continue; }
            if ($this->numero($f[3]) === null) $errores[] = 'Fila ' . ($n + 1) . ": el costo «{$f[3]}» no es un número.";
        }
        if ($errores) throw ValidationException::withMessages(['texto' => array_slice($errores, 0, 10)]);

        [$nuevos, $act] = DB::transaction(function () use ($presupuesto, $filas, $data) {
            $nuevos = $act = 0;
            foreach ($filas as $f) {
                $i = PuInsumo::firstOrNew(['presupuesto_id' => $presupuesto->id, 'clave' => $f[0]]);
                if ($i->exists && $i->tipo !== $data['tipo']) {
                    throw ValidationException::withMessages(['texto' => "La clave {$f[0]} ya existe como " . Calculadora::TIPOS[$i->tipo] . '.']);
                }
                $i->exists ? $act++ : $nuevos++;
                $i->fill(['tipo' => $data['tipo'], 'descripcion' => Str::limit($f[1], 500, ''), 'unidad' => $f[2], 'costo' => $this->numero($f[3])]);
                $i->presupuesto_id = $presupuesto->id;
                $i->save();
            }
            if (PuInsumo::where('presupuesto_id', $presupuesto->id)->count() > self::MAX_INSUMOS) {
                throw ValidationException::withMessages(['texto' => 'Se excede el máximo de ' . self::MAX_INSUMOS . ' insumos.']);
            }
            $this->calc->recalcular($presupuesto);
            return [$nuevos, $act];
        });

        return response()->json(['success' => true, 'message' => "{$nuevos} insumo(s) nuevo(s), {$act} actualizado(s)"]);
    }

    public function copiarInsumos(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        $origen = PuPresupuesto::findOrFail($request->validate(['origen_id' => 'required|integer'])['origen_id']);
        abort_if($origen->id === $presupuesto->id, 422, 'Elige otro presupuesto.');
        $n = DB::transaction(function () use ($presupuesto, $origen) {
            $n = $this->copiarInsumosDe($presupuesto, $origen);
            $this->calc->recalcular($presupuesto);
            return $n;
        });
        return response()->json(['success' => true, 'message' => $n ? "Se copiaron {$n} insumo(s) con sus precios" : 'No había insumos nuevos que copiar']);
    }

    // ==================== CONCEPTOS Y MATRICES ====================

    public function guardarConcepto(Request $request, PuPresupuesto $presupuesto, ?int $concepto = null)
    {
        $this->editable($presupuesto);
        $data = $request->validate([
            'es_basico' => 'required|boolean',
            'frente' => 'nullable|string|max:100',
            'partida' => 'nullable|string|max:100',
            'subpartida' => 'nullable|string|max:100',
            'clave' => ['required', 'string', 'max:50', Rule::unique('pu_conceptos', 'clave')->where('presupuesto_id', $presupuesto->id)->ignore($concepto)],
            'descripcion' => 'required|string|max:5000',
            'unidad' => 'required|string|max:20',
            'cantidad' => 'required|numeric|min:0|max:999999999',
            'pct_herramienta' => 'nullable|numeric|min:0|max:100',
            'orden' => 'nullable|integer|min:0|max:999999',
        ]);
        $registro = DB::transaction(function () use ($presupuesto, $concepto, $data) {
            $c = $concepto ? PuConcepto::where('presupuesto_id', $presupuesto->id)->findOrFail($concepto) : new PuConcepto();
            if ($concepto && $c->es_basico && !$data['es_basico'] && PuMatriz::where('basico_id', $c->id)->exists()) {
                throw ValidationException::withMessages(['es_basico' => 'El básico se usa en otras matrices; quítalo de ellas antes de convertirlo en concepto.']);
            }
            if (!$concepto) {
                if (PuConcepto::where('presupuesto_id', $presupuesto->id)->count() >= self::MAX_CONCEPTOS) {
                    throw ValidationException::withMessages(['clave' => 'Se alcanzó el máximo de conceptos del presupuesto.']);
                }
                $data['orden'] ??= (int) PuConcepto::where('presupuesto_id', $presupuesto->id)->max('orden') + 1;
            }
            if ($data['es_basico']) $data['cantidad'] = 0;
            $c->fill($data);
            $c->presupuesto_id = $presupuesto->id;
            $c->save();
            $this->calc->recalcular($presupuesto);
            return $c->fresh();
        });

        return response()->json(['success' => true, 'data' => $registro, 'message' => $concepto ? 'Concepto actualizado' : 'Concepto agregado']);
    }

    public function eliminarConcepto(PuPresupuesto $presupuesto, int $concepto)
    {
        $this->editable($presupuesto);
        $c = PuConcepto::where('presupuesto_id', $presupuesto->id)->findOrFail($concepto);
        $usos = PuMatriz::where('basico_id', $c->id)->count();
        if ($usos) throw ValidationException::withMessages(['concepto' => "El básico {$c->clave} está en {$usos} matriz(es); quítalo de ellas primero."]);
        DB::transaction(function () use ($c, $presupuesto) {
            $c->delete();
            $this->calc->recalcular($presupuesto);
        });
        return response()->json(['success' => true, 'message' => 'Concepto eliminado']);
    }

    /** Reemplaza la matriz completa de un concepto. */
    public function guardarMatriz(Request $request, PuPresupuesto $presupuesto, int $concepto)
    {
        $this->editable($presupuesto);
        $c = PuConcepto::where('presupuesto_id', $presupuesto->id)->findOrFail($concepto);
        $data = $request->validate([
            'renglones' => 'present|array|max:200',
            'renglones.*.insumo_id' => 'nullable|integer|required_without:renglones.*.basico_id',
            'renglones.*.basico_id' => 'nullable|integer',
            'renglones.*.cantidad' => 'required|numeric|gt:0|max:999999999',
            'renglones.*.desperdicio' => 'nullable|numeric|min:0|max:100',
        ], ['renglones.*.cantidad.gt' => 'Cada renglón necesita una cantidad mayor a cero.']);

        $insumos = PuInsumo::where('presupuesto_id', $presupuesto->id)->pluck('id')->flip();
        $basicos = PuConcepto::where('presupuesto_id', $presupuesto->id)->where('es_basico', true)->pluck('id')->flip();
        foreach ($data['renglones'] as $k => $r) {
            if (!empty($r['insumo_id']) && !isset($insumos[$r['insumo_id']])) throw ValidationException::withMessages(["renglones.$k" => 'Insumo de otro presupuesto.']);
            if (empty($r['insumo_id']) && (!isset($basicos[$r['basico_id'] ?? 0]) || (int) $r['basico_id'] === $c->id)) {
                throw ValidationException::withMessages(["renglones.$k" => 'Elige un básico de este presupuesto distinto al propio concepto.']);
            }
        }

        DB::transaction(function () use ($c, $data, $presupuesto) {
            PuMatriz::where('concepto_id', $c->id)->delete();
            foreach (array_values($data['renglones']) as $k => $r) {
                PuMatriz::create(['concepto_id' => $c->id, 'insumo_id' => ($r['insumo_id'] ?? null) ?: null, 'basico_id' => empty($r['insumo_id']) ? $r['basico_id'] : null,
                    'cantidad' => $r['cantidad'], 'desperdicio' => $r['desperdicio'] ?? 0, 'orden' => $k]);
            }
            $this->calc->recalcular($presupuesto);   // detecta ciclos entre básicos y revierte
        });

        return response()->json(['success' => true, 'message' => 'Análisis guardado']);
    }

    /** Copia la matriz de otro concepto del mismo presupuesto (punto de partida para uno parecido). */
    public function copiarMatriz(Request $request, PuPresupuesto $presupuesto, int $concepto)
    {
        $this->editable($presupuesto);
        $c = PuConcepto::where('presupuesto_id', $presupuesto->id)->findOrFail($concepto);
        $origen = PuConcepto::with('matriz')->where('presupuesto_id', $presupuesto->id)->findOrFail($request->validate(['origen_id' => 'required|integer'])['origen_id']);
        DB::transaction(function () use ($c, $origen, $presupuesto) {
            PuMatriz::where('concepto_id', $c->id)->delete();
            foreach ($origen->matriz as $m) {
                if ($m->basico_id === $c->id) continue;
                PuMatriz::create(['concepto_id' => $c->id, 'insumo_id' => $m->insumo_id, 'basico_id' => $m->basico_id, 'cantidad' => $m->cantidad, 'desperdicio' => $m->desperdicio, 'orden' => $m->orden]);
            }
            $this->calc->recalcular($presupuesto);
        });
        return response()->json(['success' => true, 'message' => "Matriz copiada de {$origen->clave}"]);
    }

    /** Pegar el catálogo de la convocatoria: clave, descripción, unidad, cantidad y, opcional, partida. */
    public function pegarConceptos(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        $texto = $request->validate(['texto' => 'required|string|max:2000000'])['texto'];
        $filas = $this->leerFilas($texto, 5);
        $errores = [];
        foreach ($filas as $n => $f) {
            if (count($f) < 4 || $f[0] === '' || $f[1] === '' || $f[2] === '') { $errores[] = 'Fila ' . ($n + 1) . ': faltan columnas (clave, descripción, unidad, cantidad).'; continue; }
            if (mb_strlen($f[0]) > 50 || mb_strlen($f[2]) > 20) { $errores[] = 'Fila ' . ($n + 1) . ': la clave admite 50 caracteres y la unidad 20.'; continue; }
            if ($this->numero($f[3]) === null) $errores[] = 'Fila ' . ($n + 1) . ": la cantidad «{$f[3]}» no es un número.";
        }
        if ($errores) throw ValidationException::withMessages(['texto' => array_slice($errores, 0, 10)]);

        $r = DB::transaction(fn () => $this->agregarConceptos($presupuesto, array_map(fn ($f) => [
            'clave' => $f[0], 'descripcion' => $f[1], 'unidad' => $f[2], 'cantidad' => $this->numero($f[3]), 'partida' => ($f[4] ?? '') !== '' ? Str::limit($f[4], 100, '') : null,
        ], $filas)));

        return response()->json(['success' => true, 'message' => "{$r[0]} concepto(s) nuevo(s), {$r[1]} actualizado(s)"]);
    }

    /** Toma el catálogo (claves, descripciones, unidades y cantidades) de una versión de oferta de la licitación. */
    public function importarOferta(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        abort_unless($presupuesto->licitacion_id, 422, 'Liga el presupuesto a una licitación.');
        $oferta = LicitacionOferta::where('licitacion_id', $presupuesto->licitacion_id)->findOrFail($request->validate(['oferta_id' => 'required|integer'])['oferta_id']);
        $r = DB::transaction(fn () => $this->agregarConceptos($presupuesto, array_map(fn ($c) => [
            'clave' => $c['codigo'], 'descripcion' => $c['nombre'], 'unidad' => $c['unidad'], 'cantidad' => (float) $c['cantidad'],
            'frente' => $c['frente'] ?? null, 'partida' => $c['partida'] ?? null, 'subpartida' => $c['subpartida'] ?? null,
        ], $oferta->conceptos ?? [])));

        return response()->json(['success' => true, 'message' => "Versión {$oferta->version}: {$r[0]} concepto(s) nuevo(s), {$r[1]} actualizado(s)"]);
    }

    // ==================== PROGRAMA ====================

    /** Guarda los % por periodo de varios conceptos: {conceptos: {id: [pct, pct…]}}. */
    public function guardarPrograma(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        $data = $request->validate(['conceptos' => 'required|array', 'conceptos.*' => 'array|max:600', 'conceptos.*.*' => 'nullable|numeric|min:0|max:100']);
        $ids = PuConcepto::where('presupuesto_id', $presupuesto->id)->where('es_basico', false)->whereIn('id', array_keys($data['conceptos']))->pluck('id')->all();
        DB::transaction(function () use ($ids, $data) {
            foreach ($ids as $id) {
                $pcts = array_map(fn ($v) => round((float) $v, 4), array_values($data['conceptos'][$id]));
                if (array_sum($pcts) > 100.01) throw ValidationException::withMessages(['conceptos' => 'Un concepto no puede programar más del 100%.']);
                PuConcepto::whereKey($id)->update(['programa' => json_encode($pcts)]);
            }
        });
        return response()->json(['success' => true, 'message' => 'Programa guardado']);
    }

    /** Reparte en partes iguales los periodos de [desde, hasta] (1 = primero) a los conceptos indicados o a todos. */
    public function programaUniforme(Request $request, PuPresupuesto $presupuesto)
    {
        $this->editable($presupuesto);
        $n = $this->calc->periodos($presupuesto)['n'];
        if (!$n) throw ValidationException::withMessages(['plazo_dias' => 'Captura el plazo de ejecución para tener periodos.']);
        $data = $request->validate(['ids' => 'nullable|array', 'ids.*' => 'integer', 'desde' => "required|integer|min:1|max:$n", 'hasta' => "required|integer|gte:desde|max:$n"]);
        $q = PuConcepto::where('presupuesto_id', $presupuesto->id)->where('es_basico', false);
        if (!empty($data['ids'])) $q->whereIn('id', $data['ids']);
        $k = $data['hasta'] - $data['desde'] + 1;
        $pcts = [];
        for ($i = 1; $i <= $n; $i++) $pcts[] = $i >= $data['desde'] && $i <= $data['hasta'] ? round(100 / $k, 4) : 0;
        $pcts[$data['hasta'] - 1] = round(100 - round(100 / $k, 4) * ($k - 1), 4);   // el último absorbe el redondeo
        $total = $q->update(['programa' => json_encode($pcts)]);
        return response()->json(['success' => true, 'message' => "{$total} concepto(s) programado(s)"]);
    }

    // ==================== OFERTA Y FORMATOS ====================

    /**
     * Genera una versión de oferta en la licitación con el catálogo calculado: costo = costo directo,
     * precio = precio unitario. Desde ahí sigue el flujo de presentación y fallo.
     */
    public function generarOferta(PuPresupuesto $presupuesto)
    {
        abort_unless($presupuesto->licitacion_id, 422, 'Liga el presupuesto a una licitación.');
        $this->calc->recalcular($presupuesto);
        $conceptos = PuConcepto::with('matriz')->where('presupuesto_id', $presupuesto->id)->where('es_basico', false)->orderBy('orden')->orderBy('id')->get();
        $errores = [];
        foreach ($conceptos as $c) {
            if ($c->cantidad < 0.01) $errores[] = "{$c->clave}: sin cantidad.";
            elseif ($c->precio_unitario <= 0) $errores[] = "{$c->clave}: sin análisis de precio.";
        }
        if ($conceptos->isEmpty()) $errores[] = 'El presupuesto no tiene conceptos.';
        if ($conceptos->count() > 1000) $errores[] = 'Una oferta admite hasta 1,000 conceptos.';
        if ($errores) throw ValidationException::withMessages(['oferta' => array_slice($errores, 0, 15)]);

        $categoria = ['material' => 'materiales', 'mano_obra' => 'mano_obra', 'equipo' => 'maquinaria', 'subcontrato' => 'subcontratos', 'herramienta' => 'materiales'];
        $lineas = $conceptos->map(function ($c) use ($categoria) {
            $d = $c->desglose ?? [];
            arsort($d);
            return [
                'frente' => $c->frente, 'partida' => $c->partida ?: 'General', 'subpartida' => $c->subpartida,
                'codigo' => $c->clave, 'nombre' => Str::limit(preg_replace('/\s+/', ' ', $c->descripcion), 255, ''), 'categoria' => $categoria[array_key_first($d) ?? 'material'] ?? 'materiales',
                'unidad' => $c->unidad, 'cantidad' => round($c->cantidad, 2), 'costo_unitario' => round($c->costo_directo, 2), 'precio_unitario' => round($c->precio_unitario, 2),
            ];
        })->all();
        $costo = array_sum(array_map(fn ($l) => round($l['cantidad'] * $l['costo_unitario'], 2), $lineas));
        $importe = array_sum(array_map(fn ($l) => round($l['cantidad'] * $l['precio_unitario'], 2), $lineas));

        $oferta = DB::transaction(function () use ($presupuesto, $lineas, $costo, $importe) {
            $l = Licitacion::lockForUpdate()->findOrFail($presupuesto->licitacion_id);
            if ($l->esFinal() || LicitacionOferta::where('licitacion_id', $l->id)->whereNotNull('adjudicada_at')->exists()) {
                throw ValidationException::withMessages(['oferta' => 'La licitación ya tiene fallo.']);
            }
            $limite = app(Proceso::class)->limitePresentacion($l);
            if ($limite && now()->greaterThan($limite)) {
                throw ValidationException::withMessages(['oferta' => 'Ya pasó el límite de presentación (' . $limite->format('d/m/Y H:i') . ').']);
            }
            $o = LicitacionOferta::create([
                'licitacion_id' => $l->id, 'version' => (int) LicitacionOferta::where('licitacion_id', $l->id)->max('version') + 1,
                'moneda' => $presupuesto->moneda, 'conceptos' => $lineas, 'costo' => round($costo, 2), 'importe' => round($importe, 2), 'created_by' => auth()->id(),
            ]);
            $l->agregarEventoHistorial('Oferta generada desde precios unitarios', "Versión {$o->version} · {$presupuesto->nombre}");
            $l->save();
            return $o;
        });

        return response()->json(['success' => true, 'message' => "Versión {$oferta->version} creada en la licitación",
            'url' => route('proyectos.presupuestos_licitacion', ['licitacion' => $presupuesto->licitacion_id, 'version' => $oferta->id])]);
    }

    /** Formatos para imprimir o guardar en PDF desde el navegador. */
    public function formato(Request $request, PuPresupuesto $presupuesto)
    {
        $tipo = $request->validate(['tipo' => 'required|in:catalogo,analisis,explosion,fsr,costo_horario,programa,basicos'])['tipo'];
        $datos = $this->datos($presupuesto)->getData(true);

        return view('proyectos.precios-unitarios.formato', ['tipo' => $tipo, 'd' => $datos, 'tipos' => Calculadora::TIPOS]);
    }

    // ==================== apoyo ====================

    private function editable(PuPresupuesto $p): void
    {
        if ($p->estatus === 'cerrado') {
            throw ValidationException::withMessages(['estatus' => 'El presupuesto está cerrado. Cámbialo a borrador para editarlo.']);
        }
    }

    private function operadorEnUso(PuPresupuesto $p, int $insumoId): bool
    {
        return PuInsumo::where('presupuesto_id', $p->id)->where('tipo', 'equipo')->get()
            ->contains(fn ($e) => (int) ($e->datos['operador_id'] ?? 0) === $insumoId);
    }

    private function copiarInsumosDe(PuPresupuesto $destino, PuPresupuesto $origen): int
    {
        $existentes = PuInsumo::where('presupuesto_id', $destino->id)->pluck('id', 'clave');
        $mapa = [];
        $nuevos = [];
        foreach (PuInsumo::where('presupuesto_id', $origen->id)->orderByRaw("tipo = 'equipo'")->get() as $i) {
            if (isset($existentes[$i->clave])) { $mapa[$i->id] = $existentes[$i->clave]; continue; }
            $n = $i->replicate(['presupuesto_id']);
            $n->presupuesto_id = $destino->id;
            $n->save();
            $mapa[$i->id] = $n->id;
            $nuevos[] = $n;
        }
        // El operador de cada equipo copiado apunta a la categoría copiada
        foreach ($nuevos as $n) {
            if ($n->tipo === 'equipo' && !empty($n->datos['operador_id'])) {
                $datos = $n->datos;
                $datos['operador_id'] = $mapa[$datos['operador_id']] ?? null;
                $n->datos = $datos;
                $n->save();
            }
        }
        return count($nuevos);
    }

    /** @return array{0:int,1:int} nuevos, actualizados */
    private function agregarConceptos(PuPresupuesto $p, array $filas): array
    {
        $nuevos = $act = 0;
        $orden = (int) PuConcepto::where('presupuesto_id', $p->id)->max('orden');
        foreach ($filas as $f) {
            $c = PuConcepto::firstOrNew(['presupuesto_id' => $p->id, 'clave' => Str::limit($f['clave'], 50, '')]);
            if ($c->exists && $c->es_basico) throw ValidationException::withMessages(['texto' => "La clave {$f['clave']} ya es un básico."]);
            $c->exists ? $act++ : $nuevos++;
            $c->fill(array_filter([
                'descripcion' => $f['descripcion'], 'unidad' => Str::limit($f['unidad'], 20, ''), 'cantidad' => $f['cantidad'],
                'frente' => $f['frente'] ?? null, 'partida' => $f['partida'] ?? null, 'subpartida' => $f['subpartida'] ?? null,
            ], fn ($v) => $v !== null));
            if (!$c->exists) { $c->es_basico = false; $c->orden = ++$orden; }
            $c->presupuesto_id = $p->id;
            $c->save();
        }
        if (PuConcepto::where('presupuesto_id', $p->id)->count() > self::MAX_CONCEPTOS) {
            throw ValidationException::withMessages(['texto' => 'Se excede el máximo de ' . self::MAX_CONCEPTOS . ' conceptos.']);
        }
        $this->calc->recalcular($p);
        return [$nuevos, $act];
    }

    /** Filas pegadas de Excel (tabuladores) o CSV con «;». Omite un encabezado que diga «clave». */
    private function leerFilas(string $texto, int $columnas): array
    {
        $filas = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($texto)) as $linea) {
            if (trim($linea) === '') continue;
            $sep = str_contains($linea, "\t") ? "\t" : ';';
            $f = array_map('trim', array_slice(str_getcsv($linea, $sep, '"', ''), 0, $columnas));
            if (!$filas && mb_strtolower($f[0] ?? '') === 'clave') continue;
            $filas[] = $f;
        }
        if (!$filas) throw ValidationException::withMessages(['texto' => 'No hay filas que leer.']);
        if (count($filas) > self::MAX_CONCEPTOS) throw ValidationException::withMessages(['texto' => 'Pega a lo más ' . self::MAX_CONCEPTOS . ' filas por vez.']);
        return $filas;
    }

    /** «$1,234.50» → 1234.5; null si no es número. */
    private function numero(?string $v): ?float
    {
        $v = str_replace(['$', ',', ' '], '', (string) $v);
        return is_numeric($v) ? (float) $v : null;
    }
}

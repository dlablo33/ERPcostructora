<?php
// app/Http/Controllers/LicitacionController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Models\Licitacion;
use App\Models\Facturacion\Contacto;
use App\Models\Plantilla;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\LicitacionGarantia;
use App\Models\LicitacionOferta;
use App\Models\LicitacionRequisito;
use App\Services\Licitaciones\Proceso;

class LicitacionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function activas()
    {
        Log::info('=== LICITACIONES: Cargando vista activas ===');
        return view('proyectos.licitacion.activas');
    }

    /**
     * Listado principal con búsqueda, filtros, agrupación y paginación
     */
    public function index(Request $request)
    {
        Log::info('=== LICITACIONES INDEX ===');
        Log::info('URL: ' . $request->fullUrl());
        Log::info('Params: ' . json_encode($request->all()));

        try {
            Licitacion::refrescarEstados();   // los estados por fecha se ponen al día antes de listar
            $query = Licitacion::with(['cliente', 'responsable', 'creador']);

            // ============================================
            // 1. BÚSQUEDA GLOBAL (buscador)
            // ============================================
            if ($request->filled('busqueda')) {
                $busqueda = trim($request->busqueda);
                $query->where(function ($q) use ($busqueda) {
                    $q->where('no_licitacion', 'LIKE', "%{$busqueda}%")
                      ->orWhere('nombre', 'LIKE', "%{$busqueda}%")
                      ->orWhere('observaciones', 'LIKE', "%{$busqueda}%")
                      ->orWhereHas('cliente', function ($cq) use ($busqueda) {
                          $cq->where('razon_social', 'LIKE', "%{$busqueda}%")
                             ->orWhere('rfc', 'LIKE', "%{$busqueda}%");
                      })
                      ->orWhereHas('responsable', function ($rq) use ($busqueda) {
                          $rq->where('nombre', 'LIKE', "%{$busqueda}%")
                             ->orWhere('apellido_paterno', 'LIKE', "%{$busqueda}%")
                             ->orWhere('apellido_materno', 'LIKE', "%{$busqueda}%");
                      });
                });
            }

            // ============================================
            // 2. FILTRO POR ESTADO
            // ============================================
            if ($request->filled('estado')) {
                $estados = is_array($request->estado)
                    ? $request->estado
                    : explode(',', $request->estado);
                $query->whereIn('estado', $estados);
            }

            // ============================================
            // 3. FILTRO POR FECHAS (publicación / cierre)
            // ============================================
            if ($request->filled('fecha_inicio')) {
                $query->whereDate('fecha_publicacion', '>=', $request->fecha_inicio);
            }

            if ($request->filled('fecha_fin')) {
                $query->whereDate('fecha_publicacion', '<=', $request->fecha_fin);
            }

            // Filtro específico por rango de cierre
            if ($request->filled('fecha_cierre_inicio')) {
                $query->whereDate('fecha_cierre', '>=', $request->fecha_cierre_inicio);
            }

            if ($request->filled('fecha_cierre_fin')) {
                $query->whereDate('fecha_cierre', '<=', $request->fecha_cierre_fin);
            }

            // Filtro por rango de monto
            if ($request->filled('monto_min')) {
                $query->where('monto_estimado', '>=', $request->monto_min);
            }

            if ($request->filled('monto_max')) {
                $query->where('monto_estimado', '<=', $request->monto_max);
            }

            // ============================================
            // 4. FILTRO POR CLIENTE / RESPONSABLE
            // ============================================
            if ($request->filled('cliente_id')) {
                $query->where('cliente_id', $request->cliente_id);
            }

            if ($request->filled('responsable_id')) {
                $query->where('responsable_id', $request->responsable_id);
            }

            // ============================================
            // 5. FILTRO POR PARTICIPACIÓN
            // ============================================
            if ($request->filled('participa')) {
                $query->where('participa', filter_var($request->participa, FILTER_VALIDATE_BOOLEAN));
            }

            // ============================================
            // 6. ORDENAMIENTO (sort_by + sort_dir)
            // ============================================
            $sortBy = $request->get('sort_by', 'created_at');
            $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            $columnasPermitidas = [
                'no_licitacion', 'nombre', 'fecha_publicacion',
                'fecha_cierre', 'monto_estimado', 'estado', 'created_at'
            ];

            if (in_array($sortBy, $columnasPermitidas)) {
                $query->orderBy($sortBy, $sortDir);
            } else {
                $query->orderBy('created_at', 'desc');
            }

            // ============================================
            // 7. AGRUPACIÓN (group_by)
            // ============================================
            $groupBy = $request->get('group_by');
            $agrupado = null;

            $perPage = (int) $request->get('per_page', 10);
            $perPage = max(1, min($perPage, 100));

            if ($groupBy && in_array($groupBy, ['estado', 'cliente_id', 'responsable_id', 'moneda'])) {
                // Agrupamos manualmente los resultados
                $todos = $query->get();

                $agrupado = $todos->groupBy(function ($item) use ($groupBy) {
                    switch ($groupBy) {
                        case 'cliente_id':
                            return $item->nombre_cliente ?? ($item->cliente->razon_social ?? 'Sin cliente');
                        case 'responsable_id':
                            return $item->nombre_responsable ?? ($item->responsable->nombre ?? 'Sin responsable');
                        default:
                            return $item->{$groupBy} ?? 'Sin valor';
                    }
                })->map(function ($grupo, $key) {
                    return [
                        'grupo' => $key,
                        'total' => $grupo->count(),
                        'monto_total' => $grupo->sum('monto_estimado'),
                        'items' => $grupo->values(),
                    ];
                })->values();

                // Paginación manual del agrupado
                $page = (int) $request->get('page', 1);
                $total = $agrupado->count();
                $items = $agrupado->slice(($page - 1) * $perPage, $perPage)->values();

                $licitaciones = new \Illuminate\Pagination\LengthAwarePaginator(
                    $items,
                    $total,
                    $perPage,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            } else {
                $licitaciones = $query->paginate($perPage);
            }

            Log::info('Licitaciones encontradas: ' . $licitaciones->total());

            $estadisticas = $this->calcularEstadisticas($request);

            return response()->json([
                'success' => true,
                'data' => $licitaciones,
                'agrupado' => $agrupado,
                'group_by' => $groupBy,
                'estadisticas' => $estadisticas,
                'filtros_aplicados' => $request->only([
                    'busqueda', 'estado', 'fecha_inicio', 'fecha_fin',
                    'fecha_cierre_inicio', 'fecha_cierre_fin',
                    'monto_min', 'monto_max', 'cliente_id', 'responsable_id',
                    'participa', 'sort_by', 'sort_dir', 'group_by'
                ]),
                'message' => 'Licitaciones obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en index: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    public function clientes()
    {
        Log::info('=== LICITACIONES: Obteniendo clientes ===');

        try {
            $clientes = Contacto::where('estatus', true)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->where('tipo', 'cliente')->orWhere('tipo', 'ambos');
                })
                ->select('contacto_id as id', 'razon_social as nombre', 'rfc')
                ->orderBy('razon_social')
                ->get();

            if ($clientes->isEmpty()) {
                $clientes = collect([
                    (object)['id' => 1, 'nombre' => 'Gobierno del Estado', 'rfc' => 'GES123456'],
                    (object)['id' => 2, 'nombre' => 'Municipio de Monterrey', 'rfc' => 'MUN123456'],
                    (object)['id' => 3, 'nombre' => 'CONAGUA', 'rfc' => 'CON123456'],
                    (object)['id' => 4, 'nombre' => 'CFE', 'rfc' => 'CFE123456'],
                    (object)['id' => 5, 'nombre' => 'SEMARNAT', 'rfc' => 'SEM123456'],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $clientes,
                'count' => $clientes->count()
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al obtener clientes: ' . $e->getMessage());

            return response()->json([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nombre' => 'Gobierno del Estado'],
                    ['id' => 2, 'nombre' => 'Municipio de Monterrey'],
                    ['id' => 3, 'nombre' => 'CONAGUA'],
                    ['id' => 4, 'nombre' => 'CFE'],
                    ['id' => 5, 'nombre' => 'SEMARNAT']
                ],
                'count' => 5,
                'warning' => 'Usando datos de prueba: ' . $e->getMessage()
            ]);
        }
    }

    public function responsables()
    {
        Log::info('=== LICITACIONES: Obteniendo responsables ===');

        try {
            $responsables = Plantilla::where('estatus', 'Activo')
                ->select('plantilla_id as id', 'nombre', 'apellido_paterno', 'apellido_materno')
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'nombre_completo' => trim(
                            $item->nombre . ' ' . $item->apellido_paterno . ' ' . $item->apellido_materno
                        )
                    ];
                });

            if ($responsables->isEmpty()) {
                $responsables = collect([
                    (object)['id' => 1, 'nombre_completo' => 'Juan Pérez'],
                    (object)['id' => 2, 'nombre_completo' => 'María García'],
                    (object)['id' => 3, 'nombre_completo' => 'Carlos Rodríguez'],
                    (object)['id' => 4, 'nombre_completo' => 'Ana Martínez'],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $responsables,
                'count' => $responsables->count()
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al obtener responsables: ' . $e->getMessage());

            return response()->json([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nombre_completo' => 'Juan Pérez'],
                    ['id' => 2, 'nombre_completo' => 'María García'],
                    ['id' => 3, 'nombre_completo' => 'Carlos Rodríguez'],
                    ['id' => 4, 'nombre_completo' => 'Ana Martínez']
                ],
                'count' => 4,
                'warning' => 'Usando datos de prueba: ' . $e->getMessage()
            ]);
        }
    }

    public function store(Request $request)
    {
        Log::info('=== LICITACIONES: Creando nueva licitación ===');
        Log::info('Datos recibidos:', $request->all());

        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'no_licitacion' => 'required|string|max:50|unique:licitaciones,no_licitacion',
                'nombre' => 'required|string|max:500',
                'cliente_id' => 'required|exists:contactos,contacto_id',
                'fecha_publicacion' => 'required|date',
                'fecha_cierre' => 'required|date|after_or_equal:fecha_publicacion',
                'monto_estimado' => 'required|numeric|min:0',
                'responsable_id' => 'nullable|exists:plantillas,plantilla_id',
                'observaciones' => 'nullable|string'
            ]);

            $licitacion = Licitacion::create([
    'no_licitacion'   => $request->no_licitacion,
    'nombre'          => $request->nombre,
    'cliente_id'      => $request->cliente_id,
    'proyecto_id'     => $request->filled('proyecto_id') ? (int) $request->proyecto_id : null,  // ✅ NUEVO
    'responsable_id'  => $request->filled('responsable_id') ? (int) $request->responsable_id : null,
    'created_by'      => auth()->id(),
    'fecha_publicacion' => $request->fecha_publicacion,
    'fecha_cierre'      => $request->fecha_cierre,
    'monto_estimado'    => $request->monto_estimado,
    'moneda'            => $request->moneda ?? 'MXN',
    'observaciones'     => $request->observaciones,
    'estado'            => 'En Proceso',
    'participa'         => false,
]);

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => $licitacion->load(['cliente', 'responsable']),
                'message' => 'Licitación creada correctamente'
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR al crear licitación: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al crear: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
{
    try {
        $licitacion = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
            ->leftJoin('plantillas as u', 'l.responsable_id', '=', 'u.plantilla_id')   // el responsable es un empleado (plantillas), no un usuario
            ->where('l.id', $id)
            ->whereNull('l.deleted_at')
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.descripcion',
                'l.fecha_publicacion as fecha',
                'l.fecha_cierre as fecha_limite',
                'l.fecha_participacion',
                'l.fecha_adjudicacion',
                'l.monto_estimado as monto',
                'l.monto_estimado as monto_estimado',
                'l.moneda',
                'l.estado',
                'l.participa',
                'l.observaciones',
                'l.cliente_id',
                'l.proyecto_id',
                'l.responsable_id',
                'c.razon_social as cliente',
                'c.rfc as cliente_rfc',
                DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)') as proyecto"),
                'p.codigo as proyecto_codigo',
                DB::raw("NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno)), '') as responsable")
            )
            ->first();

        if (!$licitacion) {
            return response()->json(['success' => false, 'message' => 'No encontrada'], 404);
        }

        return response()->json(['success' => true, 'data' => $licitacion]);

    } catch (\Exception $e) {
        Log::error('Error show licitación: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

    public function update(Request $request, $id)
{
    try {
        $licitacion = DB::table('licitaciones')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$licitacion) {
            return response()->json(['success' => false, 'message' => 'Licitación no encontrada'], 404);
        }

        // ---- Estados válidos según el CHECK constraint de la BD ----
        $estadosValidos = Licitacion::ESTADOS;

        // Normalizar cualquier forma que llegue → valor canónico en BD
        $estadoMap = [
            'en proceso'     => 'En Proceso',
            'en_proceso'     => 'En Proceso',
            'enproceso'      => 'En Proceso',
            'por vencer'     => 'Por Vencer',
            'por_vencer'     => 'Por Vencer',
            'porvencer'      => 'Por Vencer',
            'vencida'        => 'Vencida',
            'adjudicada'     => 'Adjudicada',
            'no adjudicada'  => 'No Adjudicada',
            'no_adjudicada'  => 'No Adjudicada',
            'noadjudicada'   => 'No Adjudicada',
            'desierta'       => 'Desierta',
            'cancelada'      => 'Cancelada',
        ];

        $data = $request->only([
            'no_licitacion', 'nombre', 'descripcion', 'cliente_id', 'proyecto_id',
            'responsable_id', 'fecha_publicacion', 'fecha_cierre',
            'monto_estimado', 'moneda', 'estado', 'observaciones',
        ]);

        // Normalizar estado si viene
        if (array_key_exists('estado', $data) && $data['estado'] !== null && $data['estado'] !== '') {
            $raw = trim($data['estado']);
            $key = strtolower($raw);

            if (isset($estadoMap[$key])) {
                $data['estado'] = $estadoMap[$key];
            } elseif (in_array($raw, $estadosValidos, true)) {
                $data['estado'] = $raw;  // ya viene en forma canónica
            } else {
                return response()->json([
                    'success' => false,
                    'message' => "Estado '{$raw}' no válido. Permitidos: " . implode(', ', $estadosValidos),
                ], 422);
            }
        }

        // El estado ya no se edita a mano: los abiertos salen de la fecha de cierre y los finales del fallo
        if (array_key_exists('estado', $data)) {
            if ($data['estado'] !== null && $data['estado'] !== '' && $data['estado'] !== $licitacion->estado) {
                return response()->json([
                    'success' => false,
                    'message' => 'El estado no se edita aquí: se calcula con la fecha de cierre y el resultado se registra con el fallo en el proceso de la licitación.',
                ], 422);
            }
            unset($data['estado']);
        }

        // Normalizar nulos / vacíos
        if (array_key_exists('proyecto_id', $data) && $data['proyecto_id'] === '') {
            $data['proyecto_id'] = null;
        }
        if (array_key_exists('monto_estimado', $data) && $data['monto_estimado'] === '') {
            $data['monto_estimado'] = 0;
        }
        if (array_key_exists('fecha_cierre', $data) && empty($data['fecha_cierre'])) {
            $data['fecha_cierre'] = null;
        }
        if (array_key_exists('fecha_publicacion', $data) && empty($data['fecha_publicacion'])) {
            $data['fecha_publicacion'] = null;
        }

        $data['updated_at'] = now();

        DB::table('licitaciones')->where('id', $id)->update($data);
        Licitacion::refrescarEstados();   // por si cambió la fecha de cierre

        return response()->json([
            'success' => true,
            'message' => 'Licitación actualizada correctamente',
            'data'    => DB::table('licitaciones')->where('id', $id)->first(),
        ]);

    } catch (\Exception $e) {
        Log::error('Error update licitación #' . $id . ': ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Error al guardar: ' . $e->getMessage(),
        ], 500);
    }
}

    public function destroy($id)
    {
        try {
            $licitacion = Licitacion::findOrFail($id);
            $licitacion->delete();

            return response()->json([
                'success' => true,
                'message' => 'Licitación eliminada'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Marcar/desmarcar participación. No toca el estado: ése lo da la fecha de cierre o el fallo.
     */
    public function participar(Request $request, $id)
    {
        try {
            $licitacion = DB::transaction(function () use ($id) {
                $licitacion = Licitacion::lockForUpdate()->findOrFail($id);
                if ($licitacion->esFinal()) {
                    throw ValidationException::withMessages(['participa' => 'La licitación ya tiene fallo (' . $licitacion->estado . ').']);
                }
                if ($licitacion->participa && LicitacionOferta::where('licitacion_id', $id)->whereNotNull('presentada_at')->exists()) {
                    throw ValidationException::withMessages(['participa' => 'Ya se presentó una propuesta; no se puede quitar la participación.']);
                }
                $licitacion->participa = !$licitacion->participa;
                $licitacion->fecha_participacion = $licitacion->participa ? now() : null;
                $licitacion->agregarEventoHistorial($licitacion->participa ? 'Participación confirmada' : 'Participación cancelada');
                $licitacion->save();
                return $licitacion;
            });

            return response()->json([
                'success' => true,
                'data' => $licitacion->fresh(['cliente', 'responsable']),
                'participa' => $licitacion->participa,
                'estado' => $licitacion->estado,
                'message' => $licitacion->participa ? 'Participación confirmada.' : 'Participación cancelada.',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Exception $e) {
            Log::error('ERROR al participar: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Antes marcaba "Adjudicada" sin fallo ni proyecto. Ahora el resultado se registra con el fallo del proceso,
     * que exige proyecto, versión presentada y referencia.
     */
    public function ganar(Request $request, $id)
    {
        Licitacion::findOrFail($id);
        return response()->json([
            'success' => false,
            'message' => 'Registra el fallo "Ganada" en el proceso de la licitación (pide proyecto, oferta presentada y referencia del fallo).',
            'redirect' => route('proyectos.licitaciones.proceso.show', $id) . '#fallo',
        ], 422);
    }

    /**
     * Marcar como perdida: se registra como fallo "perdida" con el motivo en las observaciones del fallo.
     */
    public function rechazar(Request $request, $id, Proceso $proceso)
    {
        $request->validate(['motivo' => 'nullable|string|max:500', 'ganador' => 'nullable|string|max:255']);
        try {
            $licitacion = $proceso->registrarFallo(Licitacion::findOrFail($id), [
                'resultado' => 'perdida', 'observaciones' => $request->motivo, 'ganador' => $request->ganador,
            ]);
            return response()->json([
                'success' => true,
                'data' => $licitacion->fresh(['cliente', 'responsable']),
                'message' => 'Fallo registrado: licitación perdida (No Adjudicada).',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }
    }

    /**
     * Cambio manual de estado. Los estados abiertos los calcula la fecha de cierre; Adjudicada y No Adjudicada sólo
     * con el fallo. Aquí únicamente se permite declararla Desierta o Cancelada (también como fallo).
     */
    public function cambiarEstado(Request $request, $id, Proceso $proceso)
    {
        $request->validate(['estado' => 'required|string', 'motivo' => 'nullable|string|max:500']);
        $resultado = ['Desierta' => 'desierta', 'Cancelada' => 'cancelada'][$request->estado] ?? null;
        if (!$resultado) {
            return response()->json([
                'success' => false,
                'message' => in_array($request->estado, ['Adjudicada', 'No Adjudicada'], true)
                    ? 'Adjudicada y No Adjudicada se registran con el fallo en el proceso de la licitación.'
                    : 'Los estados En Proceso, Por Vencer y Vencida se calculan con la fecha de cierre.',
            ], 422);
        }
        try {
            $licitacion = $proceso->registrarFallo(Licitacion::findOrFail($id), ['resultado' => $resultado, 'observaciones' => $request->motivo]);
            return response()->json([
                'success' => true,
                'data' => $licitacion->fresh(['cliente', 'responsable']),
                'message' => 'Estado actualizado a "' . $licitacion->estado . '"',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }
    }

    public function estadisticas(Request $request)
    {
        try {
            $estadisticas = $this->calcularEstadisticas($request);

            return response()->json([
                'success' => true,
                'data' => $estadisticas
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => [
                    'total' => 0,
                    'en_proceso' => 0,
                    'adjudicadas' => 0,
                    'por_vencer' => 0,
                    'monto_total' => 0
                ]
            ]);
        }
    }

    /**
     * Exportar respetando filtros aplicados
     */
    

    /** Quita un documento del expediente (por su id, o por su posición en registros viejos) y borra el archivo. */
    public function eliminarDocumento($id, $index)
    {
        $nombre = DB::transaction(function () use ($id, $index) {
            $licitacion = Licitacion::lockForUpdate()->findOrFail($id);
            $documentos = $licitacion->documentos ?? [];
            $pos = collect($documentos)->search(fn ($d) => ($d['id'] ?? null) === $index);
            if ($pos === false && ctype_digit((string) $index) && isset($documentos[(int) $index])) $pos = (int) $index;
            abort_if($pos === false, 404, 'Documento no encontrado');

            $doc = $documentos[$pos];
            array_splice($documentos, $pos, 1);
            $licitacion->documentos = $documentos;
            $licitacion->agregarEventoHistorial('Documento eliminado', $doc['nombre'] ?? '');
            $licitacion->save();
            // Requisitos y garantías que lo tenían ligado quedan sin archivo
            if (!empty($doc['id'])) {
                LicitacionRequisito::where('licitacion_id', $id)->where('documento_id', $doc['id'])->update(['documento_id' => null]);
                LicitacionGarantia::where('licitacion_id', $id)->where('documento_id', $doc['id'])->update(['documento_id' => null]);
                Storage::disk('local')->delete('licitaciones/' . $id . '/documentos/' . $doc['id']);
            }
            return $doc['nombre'] ?? 'Documento';
        });

        return response()->json(['success' => true, 'message' => $nombre . ' eliminado']);
    }

    private function calcularEstadisticas(Request $request): array
    {
        try {
            $baseQuery = Licitacion::query();

            // Aplicar los mismos filtros de fecha si existen
            if ($request->filled('fecha_inicio')) {
                $baseQuery->whereDate('fecha_publicacion', '>=', $request->fecha_inicio);
            }
            if ($request->filled('fecha_fin')) {
                $baseQuery->whereDate('fecha_publicacion', '<=', $request->fecha_fin);
            }

            $total = (clone $baseQuery)->count();
            $enProceso = (clone $baseQuery)->where('estado', 'En Proceso')->count();
            $adjudicadas = (clone $baseQuery)->where('estado', 'Adjudicada')->count();
            $noAdjudicadas = (clone $baseQuery)->where('estado', 'No Adjudicada')->count();

            $porVencer = (clone $baseQuery)
                ->whereIn('estado', ['En Proceso', 'Por Vencer'])
                ->whereDate('fecha_cierre', '<=', now()->addDays(Licitacion::DIAS_POR_VENCER))
                ->whereDate('fecha_cierre', '>=', now())
                ->count();

            $montoTotal = (clone $baseQuery)->sum('monto_estimado');

            return [
                'total' => $total,
                'en_proceso' => $enProceso,
                'adjudicadas' => $adjudicadas,
                'no_adjudicadas' => $noAdjudicadas,
                'por_vencer' => $porVencer,
                'monto_total' => $montoTotal
            ];

        } catch (\Exception $e) {
            Log::error('ERROR calcularEstadisticas: ' . $e->getMessage());
            return [
                'total' => 0,
                'en_proceso' => 0,
                'adjudicadas' => 0,
                'no_adjudicadas' => 0,
                'por_vencer' => 0,
                'monto_total' => 0
            ];
        }
    }

    // ============================================================
// GET /proyectos/licitaciones/data — endpoint para el dashboard BI
// ============================================================
public function getData(Request $request)
{
    try {
        Licitacion::refrescarEstados();
        $q = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
            ->leftJoin('plantillas as u', 'l.responsable_id', '=', 'u.plantilla_id')   // el responsable es un empleado (plantillas), no un usuario
            ->whereNull('l.deleted_at');

        // ---- Filtros ----
        if ($request->filled('estado')) {
            $q->where('l.estado', $request->estado);
        }
        if ($request->filled('proyecto_id')) {
            $q->where('l.proyecto_id', $request->proyecto_id);
        }
        if ($request->filled('fecha_inicio')) {
            $q->whereDate('l.fecha_publicacion', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $q->whereDate('l.fecha_publicacion', '<=', $request->fecha_fin);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $q->where(function ($sub) use ($s) {
                $sub->where('l.no_licitacion', 'like', "%{$s}%")
                    ->orWhere('l.nombre', 'like', "%{$s}%")
                    ->orWhere('c.razon_social', 'like', "%{$s}%")
                    ->orWhere('p.nombre', 'like', "%{$s}%");
            });
        }

        // ---- Copia para KPIs (sin select) ----
        $kpiQ = clone $q;

        // ---- Data ----
        $data = $q
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.descripcion',
                'l.fecha_publicacion as fecha',
                'l.fecha_cierre as fecha_limite',
                'l.fecha_participacion',
                'l.fecha_adjudicacion',
                'l.monto_estimado as monto',
                'l.moneda',
                'l.estado',
                'l.participa',
                'l.observaciones',
                'l.cliente_id',
                'l.proyecto_id',
                'l.responsable_id',
                'c.razon_social as cliente',
                'c.rfc as cliente_rfc',
                // ✅ fallback: si no hay proyecto, mostramos marcador descriptivo
                DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)') as proyecto"),
                'p.codigo as proyecto_codigo',
                DB::raw("NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno)), '') as responsable")
            )
            ->orderByDesc('l.fecha_publicacion')
            ->orderByDesc('l.id')
            ->get();

        // ---- KPIs ----
        $activas = (clone $kpiQ)
            ->whereIn('l.estado', ['borrador', 'enviada', 'negociacion', 'en proceso', 'en_proceso'])
            ->count();

        $montoCotizado = (clone $kpiQ)->sum('l.monto_estimado');

        $total   = (clone $kpiQ)->count();
        $ganadas = (clone $kpiQ)
            ->whereIn('l.estado', ['ganada', 'adjudicada'])
            ->count();

        $tasaExito = $total > 0 ? round(($ganadas / $total) * 100, 1) : 0;

        $promDias = (clone $kpiQ)
            ->whereIn('l.estado', ['ganada', 'adjudicada'])
            ->whereNotNull('l.fecha_adjudicacion')
            ->whereNotNull('l.fecha_publicacion')
            ->selectRaw("AVG(EXTRACT(EPOCH FROM (l.fecha_adjudicacion::timestamp - l.fecha_publicacion::timestamp)) / 86400) as dias")
            ->value('dias') ?? 0;

        // ---- Charts ----
        $porEstado = (clone $kpiQ)
            ->select('l.estado', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(l.monto_estimado),0) as monto'))
            ->groupBy('l.estado')
            ->get();

        $porProyecto = (clone $kpiQ)
            ->select(DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)') as proyecto"), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)')"))
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $porMes = (clone $kpiQ)
            ->selectRaw("TO_CHAR(l.fecha_publicacion, 'YYYY-MM') as mes, COUNT(*) as total")
            ->whereNotNull('l.fecha_publicacion')
            ->groupByRaw("TO_CHAR(l.fecha_publicacion, 'YYYY-MM')")
            ->orderBy('mes')
            ->get();

        $proximosVencer = (clone $kpiQ)
            ->whereIn('l.estado', ['enviada', 'negociacion', 'en proceso', 'en_proceso', 'por vencer'])
            ->whereNotNull('l.fecha_cierre')
            ->whereBetween('l.fecha_cierre', [now()->toDateString(), now()->addDays(Licitacion::DIAS_POR_VENCER)->toDateString()])
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.fecha_cierre as fecha_limite',
                'l.monto_estimado as monto',
                DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)') as proyecto")
            )
            ->orderBy('l.fecha_cierre')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'kpis'    => [
                'activas'          => $activas,
                'monto_cotizado'   => round((float) $montoCotizado, 2),
                'tasa_exito'       => $tasaExito,
                'tiempo_respuesta' => round((float) $promDias, 1),
                'total'            => $total,
                'ganadas'          => $ganadas,
            ],
            'charts' => [
                'por_estado'      => $porEstado,
                'por_proyecto'    => $porProyecto,
                'por_mes'         => $porMes,
                'proximos_vencer' => $proximosVencer,
            ],
            'total_rows' => $data->count(),
        ]);

    } catch (\Exception $e) {
        Log::error('Error getData licitaciones: ' . $e->getMessage());
        Log::error($e->getTraceAsString());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'data'    => [],
            'kpis'    => ['activas'=>0,'monto_cotizado'=>0,'tasa_exito'=>0,'tiempo_respuesta'=>0,'total'=>0,'ganadas'=>0],
            'charts'  => ['por_estado'=>[],'por_proyecto'=>[],'por_mes'=>[],'proximos_vencer'=>[]],
        ], 500);
    }
}

/**
 * Devuelve la primera columna de la lista que exista en $cols, o null.
 */
private function firstCol(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) return $c;
    }
    return null;
}

// ============================================================
// GET /proyectos/licitaciones/{id}/pdf — botón PDF (TICKET)
// ============================================================
public function pdf($id)
{
    try {
        $licitacion = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
            ->leftJoin('plantillas as u', 'l.responsable_id', '=', 'u.plantilla_id')   // el responsable es un empleado (plantillas), no un usuario
            ->where('l.id', $id)
            ->whereNull('l.deleted_at')
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.descripcion',
                'l.fecha_publicacion as fecha',
                'l.fecha_cierre as fecha_limite',
                'l.monto_estimado as monto_estimado',
                'l.monto_estimado as monto',
                'l.moneda',
                'l.estado',
                'l.observaciones',
                'c.razon_social as cliente',
                'c.rfc as cliente_rfc',
                DB::raw("COALESCE(p.nombre, '(Sin proyecto asignado)') as proyecto"),
                DB::raw("NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno)), '') as responsable")
            )
            ->first();

        if (!$licitacion) {
            abort(404, 'Cotización no encontrada');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.licitacion', [
            'licitacion' => $licitacion,
        ])->setPaper('letter', 'portrait');

        $nombreArchivo = 'Cotizacion_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $licitacion->folio) . '.pdf';

        return $pdf->stream($nombreArchivo);

    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        throw $e;
    } catch (\Exception $e) {
        Log::error('Error PDF licitación #' . $id . ': ' . $e->getMessage());
        abort(500, 'Error al generar PDF: ' . $e->getMessage());
    }
}

// ============================================================
// GET /proyectos/licitaciones/{id}/editar — botón Editar (TICKET)
// ============================================================
public function edit($id)
{
    try {
        $licitacion = DB::table('licitaciones')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$licitacion) return response()->json(['success'=>false,'message'=>'No encontrada'], 404);
        return response()->json(['success'=>true,'data'=>$licitacion]);
    } catch (\Exception $e) {
        return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
    }
}

public function exportar(Request $request)
{
    try {
        $q = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
            ->whereNull('l.deleted_at');

        if ($request->filled('estado'))       $q->where('l.estado', $request->estado);
        if ($request->filled('proyecto_id'))  $q->where('l.proyecto_id', $request->proyecto_id);
        if ($request->filled('fecha_inicio')) $q->whereDate('l.fecha_publicacion', '>=', $request->fecha_inicio);
        if ($request->filled('fecha_fin'))    $q->whereDate('l.fecha_publicacion', '<=', $request->fecha_fin);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $q->where(function ($sub) use ($s) {
                $sub->where('l.no_licitacion', 'like', "%{$s}%")
                    ->orWhere('l.nombre', 'like', "%{$s}%")
                    ->orWhere('c.razon_social', 'like', "%{$s}%");
            });
        }

        $rows = $q->select(
            'l.no_licitacion as folio',
            'l.nombre',
            'l.fecha_publicacion',
            'l.fecha_cierre',
            'l.monto_estimado',
            'l.moneda',
            'l.estado',
            'c.razon_social as cliente',
            'c.rfc as cliente_rfc',
            DB::raw("COALESCE(p.nombre, '') as proyecto"),
            DB::raw("NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno)), '') as responsable")
        )
        ->leftJoin('plantillas as u', 'l.responsable_id', '=', 'u.plantilla_id')   // el responsable es un empleado (plantillas), no un usuario
        ->orderByDesc('l.fecha_publicacion')
        ->get();

        $filename = 'licitaciones_' . now()->format('Ymd_His') . '.csv';

        // Usamos un callback para streamear y añadimos BOM UTF-8 para que Excel respete acentos
        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 → Excel lo detecta y abre con acentos correctos
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Folio',
                'Nombre',
                'Cliente',
                'RFC Cliente',
                'Proyecto',
                'Responsable',
                'Fecha Publicación',
                'Fecha Cierre',
                'Monto',
                'Moneda',
                'Estado',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->folio,
                    $r->nombre,
                    $r->cliente,
                    $r->cliente_rfc,
                    $r->proyecto,
                    $r->responsable,
                    $r->fecha_publicacion ? substr($r->fecha_publicacion, 0, 10) : '',
                    $r->fecha_cierre ? substr($r->fecha_cierre, 0, 10) : '',
                    $r->monto_estimado,
                    $r->moneda,
                    $r->estado,
                ]);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache',
            'Pragma'              => 'no-cache',
        ]);

    } catch (\Exception $e) {
        Log::error('Error exportar licitaciones: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

/**
 * GET /proyectos/licitaciones/dashboard-data
 * Devuelve TODA la información que el dashboard BI necesita en una sola llamada.
 */
public function getDashboardData(Request $request)
{
    try {
        Licitacion::refrescarEstados();
        // ---- Rango de fechas (por defecto mes actual) ----
        $fechaInicio = $request->filled('fecha_inicio')
            ? $request->fecha_inicio
            : now()->startOfMonth()->toDateString();
        $fechaFin = $request->filled('fecha_fin')
            ? $request->fecha_fin
            : now()->endOfMonth()->toDateString();

        // ---- Query base ----
        $baseQuery = function () use ($request, $fechaInicio, $fechaFin) {
            $q = DB::table('licitaciones as l')
                ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
                ->leftJoin('proyectos as p', 'l.proyecto_id', '=', 'p.id')
                ->leftJoin('plantillas as u', 'l.responsable_id', '=', 'u.plantilla_id')   // el responsable es un empleado (plantillas), no un usuario
                ->whereNull('l.deleted_at')
                ->whereBetween('l.fecha_publicacion', [$fechaInicio, $fechaFin]);

            if ($request->filled('estado')) {
                $q->where('l.estado', $request->estado);
            }
            if ($request->filled('proyecto_id')) {
                $q->where('l.proyecto_id', $request->proyecto_id);
            }
            if ($request->filled('search')) {
                $s = trim($request->search);
                $q->where(function ($sub) use ($s) {
                    $sub->where('l.no_licitacion', 'like', "%{$s}%")
                        ->orWhere('l.nombre', 'like', "%{$s}%")
                        ->orWhere('c.razon_social', 'like', "%{$s}%");
                });
            }
            return $q;
        };

        // ============================================================
        // 1. KPIs GLOBALES
        // ============================================================
        $kpis = [
            'total_licitaciones' => $baseQuery()->count(),
            'monto_total'        => round((float) $baseQuery()->sum('l.monto_estimado'), 2),
            'activas'            => $baseQuery()->whereIn('l.estado', ['En Proceso', 'Por Vencer'])->count(),
            'en_proceso'         => $baseQuery()->where('l.estado', 'En Proceso')->count(),
            'por_vencer'         => $baseQuery()->where('l.estado', 'Por Vencer')->count(),
            'adjudicadas'        => $baseQuery()->where('l.estado', 'Adjudicada')->count(),
            'no_adjudicadas'     => $baseQuery()->where('l.estado', 'No Adjudicada')->count(),
            'vencidas'           => $baseQuery()->where('l.estado', 'Vencida')->count(),
        ];

        $resueltas = $kpis['adjudicadas'] + $kpis['no_adjudicadas'];
        $kpis['tasa_exito'] = $resueltas > 0
            ? round(($kpis['adjudicadas'] / $resueltas) * 100, 1)
            : 0;

        $kpis['monto_ganado'] = round((float)
            $baseQuery()->where('l.estado', 'Adjudicada')->sum('l.monto_estimado'), 2);

        // ============================================================
        // 2. LICITACIONES ACTIVAS (todas, para tabla/cards)
        // ============================================================
        $activas = $baseQuery()
            ->whereIn('l.estado', ['En Proceso', 'Por Vencer'])
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.fecha_publicacion',
                'l.fecha_cierre',
                'l.monto_estimado',
                'l.estado',
                'l.moneda',
                'c.razon_social as cliente',
                DB::raw("COALESCE(p.nombre, 'Sin asignar') as proyecto"),
                DB::raw("NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno)), '') as responsable")
            )
            ->orderBy('l.fecha_cierre', 'asc')
            ->limit(50)
            ->get();

        // ============================================================
        // 3. PRÓXIMOS CIERRES (próximos DIAS_POR_VENCER días desde HOY, dentro del rango)
        // ============================================================
        $proximosCierres = $baseQuery()
            ->whereIn('l.estado', ['En Proceso', 'Por Vencer'])
            ->whereNotNull('l.fecha_cierre')
            ->whereBetween('l.fecha_cierre', [now()->toDateString(), now()->addDays(Licitacion::DIAS_POR_VENCER)->toDateString()])
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.fecha_cierre',
                'l.monto_estimado',
                'l.estado',
                'c.razon_social as cliente',
                DB::raw("(l.fecha_cierre::date - CURRENT_DATE) as dias_restantes")
            )
            ->orderBy('l.fecha_cierre', 'asc')
            ->get();

        // ============================================================
        // 4. HISTORIAL (adjudicadas + no adjudicadas)
        // ============================================================
        $historial = $baseQuery()
            ->whereIn('l.estado', ['Adjudicada', 'No Adjudicada', 'Desierta', 'Cancelada', 'Vencida'])
            ->select(
                'l.id',
                'l.no_licitacion as folio',
                'l.nombre',
                'l.fecha_publicacion',
                'l.fecha_adjudicacion',
                'l.monto_estimado',
                'l.estado',
                'c.razon_social as cliente'
            )
            ->orderByDesc('l.fecha_publicacion')
            ->limit(50)
            ->get();

        // ============================================================
        // 5. TOP CLIENTES
        // ============================================================
        $topClientes = $baseQuery()
            ->select(
                'c.razon_social as cliente',
                DB::raw('COUNT(*) as total_licitaciones'),
                DB::raw('COALESCE(SUM(l.monto_estimado), 0) as monto_total'),
                DB::raw("SUM(CASE WHEN l.estado = 'Adjudicada' THEN 1 ELSE 0 END) as ganadas")
            )
            ->whereNotNull('c.razon_social')
            ->groupBy('c.razon_social')
            ->orderByDesc('monto_total')
            ->limit(10)
            ->get();

        // ============================================================
        // 6. DISTRIBUCIÓN POR ESTADO
        // ============================================================
        $porEstado = $baseQuery()
            ->select(
                'l.estado',
                DB::raw('COUNT(*) as total'),
                DB::raw('COALESCE(SUM(l.monto_estimado), 0) as monto')
            )
            ->groupBy('l.estado')
            ->get();

        // ============================================================
        // 7. MONTOS POR MES
        // ============================================================
        $montosPorMes = $baseQuery()
            ->selectRaw("TO_CHAR(l.fecha_publicacion, 'YYYY-MM') as mes,
                         COUNT(*) as total_licitaciones,
                         COALESCE(SUM(l.monto_estimado), 0) as monto_total,
                         SUM(CASE WHEN l.estado = 'Adjudicada' THEN 1 ELSE 0 END) as ganadas")
            ->whereNotNull('l.fecha_publicacion')
            ->groupByRaw("TO_CHAR(l.fecha_publicacion, 'YYYY-MM')")
            ->orderBy('mes')
            ->get();

        // ============================================================
        // 8. PIPELINE POR ESTADO
        // ============================================================
        $pipeline = [
            ['estado' => 'En Proceso',    'label' => 'En Proceso'],
            ['estado' => 'Por Vencer',    'label' => 'Por Vencer'],
            ['estado' => 'Adjudicada',    'label' => 'Adjudicada'],
            ['estado' => 'No Adjudicada', 'label' => 'No Adjudicada'],
            ['estado' => 'Vencida',       'label' => 'Vencida'],
            ['estado' => 'Desierta',      'label' => 'Desierta'],
            ['estado' => 'Cancelada',     'label' => 'Cancelada'],
        ];
        $pipelineData = [];
        $maxMonto = 0;
        foreach ($pipeline as $p) {
            $row = $baseQuery()
                ->where('l.estado', $p['estado'])
                ->select(DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(l.monto_estimado),0) as monto'))
                ->first();
            $monto = (float) ($row->monto ?? 0);
            if ($monto > $maxMonto) $maxMonto = $monto;
            $pipelineData[] = [
                'label' => $p['label'],
                'estado' => $p['estado'],
                'total' => (int) ($row->total ?? 0),
                'monto' => round($monto, 2),
            ];
        }
        foreach ($pipelineData as &$pd) {
            $pd['pct'] = $maxMonto > 0 ? round(($pd['monto'] / $maxMonto) * 100, 1) : 0;
        }
        unset($pd);

        return response()->json([
            'success' => true,
            'filtros' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'estado'       => $request->estado ?? '',
                'proyecto_id'  => $request->proyecto_id ?? '',
            ],
            'kpis'          => $kpis,
            'activas'       => $activas,
            'proximos'      => $proximosCierres,
            'historial'     => $historial,
            'top_clientes'  => $topClientes,
            'por_estado'    => $porEstado,
            'montos_mes'    => $montosPorMes,
            'pipeline'      => $pipelineData,
        ]);

    } catch (\Exception $e) {
        Log::error('Error getDashboardData licitaciones: ' . $e->getMessage());
        Log::error($e->getTraceAsString());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'kpis' => [],
            'activas' => [],
            'proximos' => [],
            'historial' => [],
            'top_clientes' => [],
            'por_estado' => [],
            'montos_mes' => [],
            'pipeline' => [],
        ], 500);
    }
}

}
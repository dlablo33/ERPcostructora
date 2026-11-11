<?php

namespace App\Http\Controllers;

use App\Models\CatTipoExpediente;
use App\Models\Expediente;
use App\Models\Plantilla;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ExpedienteController extends Controller
{
    /* ============================================================
     *  VISTA PRINCIPAL (blade)
     * ============================================================ */
    public function index()
    {
        try {
            $tiposExpediente = CatTipoExpediente::activos()
                                    ->orderBy('nombre')
                                    ->get();

            $empleados = Plantilla::select(
                                'plantilla_id',
                                'nombre',
                                'apellido_paterno',
                                'apellido_materno'
                            )
                            ->orderBy('nombre')
                            ->get();
        } catch (\Exception $e) {
            Log::error('ExpedienteController@index: ' . $e->getMessage());

            $tiposExpediente = collect();
            $empleados = collect();
        }

        return view('expedientes.index', [
            'tiposExpediente' => $tiposExpediente,
            'empleados'       => $empleados,
        ]);
    }

    /* ============================================================
     *  CATÁLOGO DE TIPOS DE EXPEDIENTE
     * ============================================================ */

    /**
     * GET /api/expedientes/tipos
     * Lista los tipos activos. Si la tabla está vacía, siembra
     * automáticamente los tipos base.
     */
    public function tipos()
    {
        try {
            // Siembra automática si el catálogo está vacío
            if (CatTipoExpediente::count() === 0) {
                $this->sembrarTiposBase();
            }

            $tipos = CatTipoExpediente::activos()
                        ->orderBy('nombre')
                        ->get();

            return response()->json([
                'success' => true,
                'data'    => $tipos,
                'total'   => $tipos->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@tipos: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los tipos de expediente',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * POST /api/expedientes/tipos
     * Crea un nuevo tipo desde el modal del blade (botón ➕).
     */
    public function storeTipo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre'               => ['required', 'string', 'max:150', Rule::unique('cat_tipos_expedientes', 'nombre')],
            'descripcion'          => 'nullable|string|max:1000',
            'requiere_comprobante' => 'boolean',
            'dias_maximos'         => 'nullable|integer|min:1|max:365',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tipo = CatTipoExpediente::create([
            'nombre'               => $request->input('nombre'),
            'descripcion'          => $request->input('descripcion'),
            'requiere_comprobante' => (bool) $request->input('requiere_comprobante', false),
            'dias_maximos'         => $request->input('dias_maximos'),
            'activo'               => true,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $tipo,
            'message' => 'Tipo de expediente creado exitosamente',
        ], 201);
    }

    /**
     * PUT /api/expedientes/tipos/{id}
     * Actualiza un tipo existente (para futuras mejoras del blade).
     */
    public function updateTipo(Request $request, $id)
    {
        $tipo = CatTipoExpediente::find($id);

        if (!$tipo) {
            return response()->json([
                'success' => false,
                'message' => 'Tipo no encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nombre'               => ['sometimes', 'required', 'string', 'max:150',
                                        Rule::unique('cat_tipos_expedientes', 'nombre')->ignore($id, 'cat_tipo_expediente_id')],
            'descripcion'          => 'nullable|string|max:1000',
            'requiere_comprobante' => 'boolean',
            'dias_maximos'         => 'nullable|integer|min:1|max:365',
            'activo'               => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tipo->update($request->only([
            'nombre', 'descripcion', 'requiere_comprobante', 'dias_maximos', 'activo',
        ]));

        return response()->json([
            'success' => true,
            'data'    => $tipo->fresh(),
            'message' => 'Tipo actualizado correctamente',
        ]);
    }

    /* ============================================================
     *  DATAGRID (listado con filtros y totales)
     * ============================================================ */

    /**
     * GET /api/expedientes/datagrid
     * Parámetros: buscar, estatus, fecha_desde, fecha_hasta
     */
    public function datagrid(Request $request)
    {
        try {
            $query = Expediente::with(['tipoExpediente', 'empleado']);

            // Búsqueda libre (ID, descripción, nombre de empleado, tipo)
            if ($buscar = $request->input('buscar')) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('expediente_id', 'ilike', "%{$buscar}%")
                      ->orWhere('descripcion', 'ilike', "%{$buscar}%")
                      ->orWhereHas('empleado', function ($qe) use ($buscar) {
                          $qe->where('nombre', 'ilike', "%{$buscar}%")
                             ->orWhere('apellido_paterno', 'ilike', "%{$buscar}%")
                             ->orWhere('apellido_materno', 'ilike', "%{$buscar}%");
                      })
                      ->orWhereHas('tipoExpediente', function ($qt) use ($buscar) {
                          $qt->where('nombre', 'ilike', "%{$buscar}%");
                      });
                });
            }

            // Filtro por estatus
            if ($estatus = $request->input('estatus')) {
                $query->where('estatus', $estatus);
            }

            // Filtro por rango de fechas
            if ($desde = $request->input('fecha_desde')) {
                $query->whereDate('fecha_expediente', '>=', $desde);
            }
            if ($hasta = $request->input('fecha_hasta')) {
                $query->whereDate('fecha_expediente', '<=', $hasta);
            }

            // Totales por estatus (respetan los filtros aplicados)
            $totalesBase = clone $query;
            $totales = $totalesBase->select('estatus', DB::raw('COUNT(*) as total'))
                                   ->groupBy('estatus')
                                   ->pluck('total', 'estatus');

            // Listado final
            $expedientes = $query->orderByDesc('fecha_expediente')
                                 ->orderByDesc('expediente_id')
                                 ->get();

            // Normalización para el JS del blade
            $data = $expedientes->map(function ($exp) {
                $empleado = $exp->empleado;
                $nombreEmpleado = $empleado
                    ? trim(
                        ($empleado->nombre ?? '') . ' ' .
                        ($empleado->apellido_paterno ?? '') . ' ' .
                        ($empleado->apellido_materno ?? '')
                    )
                    : '-';

                $tipoExpediente = $exp->tipoExpediente;

                return [
                    'expediente_id'          => $exp->expediente_id,
                    'plantilla_id'           => $exp->plantilla_id,
                    'cat_tipo_expediente_id' => $exp->cat_tipo_expediente_id,
                    'estatus'                => $exp->estatus,
                    'descripcion'            => $exp->descripcion,
                    'fecha_expediente'       => optional($exp->fecha_expediente)->toDateString(),
                    'fecha'                  => optional($exp->fecha_expediente)->toDateString(),
                    'empleado'               => [
                        'plantilla_id'    => $empleado->plantilla_id ?? null,
                        'nombre_completo' => $nombreEmpleado ?: '-',
                    ],
                    'tipo_expediente'        => [
                        'cat_tipo_expediente_id' => $tipoExpediente->cat_tipo_expediente_id ?? null,
                        'nombre'                 => $tipoExpediente->nombre ?? '-',
                    ],
                    'tipo' => [
                        'nombre' => $tipoExpediente->nombre ?? '-',
                    ],
                ];
            });

            return response()->json([
                'success'    => true,
                'data'       => $data,
                'total'      => $data->count(),
                'pendientes' => (int) ($totales['Pendiente'] ?? 0),
                'aprobadas'  => (int) ($totales['Aprobada']  ?? 0),
                'rechazadas' => (int) ($totales['Rechazada'] ?? 0),
                'resueltas'  => (int) ($totales['Resuelta']  ?? 0),
            ]);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@datagrid: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los expedientes',
                'error'   => config('app.debug') ? $e->getMessage() : null,
                'data'    => [],
                'total'   => 0,
                'pendientes' => 0,
                'aprobadas'  => 0,
                'rechazadas' => 0,
                'resueltas'  => 0,
            ], 500);
        }
    }

    /* ============================================================
     *  CRUD EXPEDIENTES
     * ============================================================ */

    /**
     * GET /api/expedientes/{id}
     */
    public function show($id)
    {
        try {
            $exp = Expediente::with(['tipoExpediente', 'empleado'])->find($id);

            if (!$exp) {
                return response()->json([
                    'success' => false,
                    'message' => 'Expediente no encontrado',
                ], 404);
            }

            $empleado = $exp->empleado;
            $nombreEmpleado = $empleado
                ? trim(
                    ($empleado->nombre ?? '') . ' ' .
                    ($empleado->apellido_paterno ?? '') . ' ' .
                    ($empleado->apellido_materno ?? '')
                )
                : '-';

            return response()->json([
                'success' => true,
                'data'    => [
                    'expediente_id'          => $exp->expediente_id,
                    'plantilla_id'           => $exp->plantilla_id,
                    'cat_tipo_expediente_id' => $exp->cat_tipo_expediente_id,
                    'fecha_expediente'       => optional($exp->fecha_expediente)->toDateString(),
                    'descripcion'            => $exp->descripcion,
                    'estatus'                => $exp->estatus,
                    'comentarios_resolucion' => $exp->comentarios_resolucion,
                    'fecha_autorizacion'     => optional($exp->fecha_autorizacion)->toDateString(),
                    'fecha_resolucion'       => optional($exp->fecha_resolucion)->toDateString(),
                    'empleado'               => [
                        'plantilla_id'    => $empleado->plantilla_id ?? null,
                        'nombre_completo' => $nombreEmpleado ?: '-',
                    ],
                    'tipo_expediente'        => [
                        'cat_tipo_expediente_id' => $exp->tipoExpediente->cat_tipo_expediente_id ?? null,
                        'nombre'                 => $exp->tipoExpediente->nombre ?? '-',
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@show: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar el expediente',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * POST /api/expedientes
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plantilla_id'           => ['required', Rule::exists(Plantilla::class, 'plantilla_id')],
            'cat_tipo_expediente_id' => ['required', Rule::exists(CatTipoExpediente::class, 'cat_tipo_expediente_id')],
            'fecha_expediente'       => 'required|date',
            'descripcion'            => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $exp = Expediente::create([
                'plantilla_id'           => $request->plantilla_id,
                'cat_tipo_expediente_id' => $request->cat_tipo_expediente_id,
                'fecha_expediente'       => $request->fecha_expediente,
                'descripcion'            => $request->descripcion,
                'estatus'                => 'Pendiente',
            ]);

            return response()->json([
                'success' => true,
                'data'    => $exp->fresh(),
                'message' => 'Expediente creado exitosamente',
            ], 201);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@store: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al crear el expediente',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * PUT /api/expedientes/{id}
     */
    public function update(Request $request, $id)
    {
        $exp = Expediente::find($id);

        if (!$exp) {
            return response()->json([
                'success' => false,
                'message' => 'Expediente no encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'plantilla_id'           => ['sometimes', 'required', Rule::exists(Plantilla::class, 'plantilla_id')],
            'cat_tipo_expediente_id' => ['sometimes', 'required', Rule::exists(CatTipoExpediente::class, 'cat_tipo_expediente_id')],
            'fecha_expediente'       => 'sometimes|required|date',
            'descripcion'            => 'sometimes|required|string|max:2000',
            'estatus'                => 'sometimes|in:Pendiente,Aprobada,Rechazada,Resuelta',
            'comentarios_resolucion' => 'nullable|string|max:2000',
            'fecha_resolucion'       => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $exp->update($request->only([
                'plantilla_id', 'cat_tipo_expediente_id', 'fecha_expediente',
                'descripcion', 'estatus', 'comentarios_resolucion', 'fecha_resolucion',
            ]));

            return response()->json([
                'success' => true,
                'data'    => $exp->fresh(),
                'message' => 'Expediente actualizado correctamente',
            ]);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@update: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el expediente',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * DELETE /api/expedientes/{id}
     */
    public function destroy($id)
    {
        $exp = Expediente::find($id);

        if (!$exp) {
            return response()->json([
                'success' => false,
                'message' => 'Expediente no encontrado',
            ], 404);
        }

        try {
            $expedienteId = $exp->expediente_id;
            $exp->delete();

            return response()->json([
                'success' => true,
                'data'    => ['expediente_id' => $expedienteId],
                'message' => 'Expediente eliminado correctamente',
            ]);
        } catch (\Exception $e) {
            Log::error('ExpedienteController@destroy: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el expediente',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /* ============================================================
     *  HELPERS
     * ============================================================ */

    /**
     * Siembra tipos base si el catálogo está vacío.
     * Mismos valores que CatTipoExpedienteSeeder.
     */
    private function sembrarTiposBase(): void
    {
        try {
            // Re-verificar dentro del try por si otra request ya sembró
            if (CatTipoExpediente::count() > 0) {
                return;
            }

            CatTipoExpediente::insert([
                ['nombre' => 'Falta injustificada',        'requiere_comprobante' => false, 'dias_maximos' => null, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Falta justificada',          'requiere_comprobante' => true,  'dias_maximos' => 3,    'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Retardo',                    'requiere_comprobante' => false, 'dias_maximos' => null, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Permiso con goce de sueldo', 'requiere_comprobante' => true,  'dias_maximos' => 5,    'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Permiso sin goce de sueldo', 'requiere_comprobante' => true,  'dias_maximos' => 10,   'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Incapacidad',                'requiere_comprobante' => true,  'dias_maximos' => 365,  'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Vacaciones',                 'requiere_comprobante' => false, 'dias_maximos' => 20,   'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Comisión oficial',           'requiere_comprobante' => true,  'dias_maximos' => 15,   'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Acta administrativa',        'requiere_comprobante' => true,  'dias_maximos' => null, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
                ['nombre' => 'Cambio de área',             'requiere_comprobante' => true,  'dias_maximos' => null, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        } catch (\Exception $e) {
            // Si falla por race condition (unique constraint), ignorar
            Log::warning('ExpedienteController@sembrarTiposBase: ' . $e->getMessage());
        }
    }
}
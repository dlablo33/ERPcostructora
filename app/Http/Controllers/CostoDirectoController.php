<?php

namespace App\Http\Controllers;

use App\Models\CostoDirecto;
use App\Models\CostoDirectoDocumento;
use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Models\Plantilla;
use App\Http\Requests\CostoDirectoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CostoDirectoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Muestra la vista principal de Costos Directos
     */
    public function directos()
    {
        Log::info('=== COSTOS DIRECTOS: Cargando vista ===');
        return view('proyectos.costos.directos');
    }

    /**
     * Lista con filtros, ordenamiento dinámico y estadísticas consistentes.
     */
    public function index(Request $request)
    {
        Log::info('=== COSTOS DIRECTOS INDEX ===');
        Log::info('Filtros recibidos:', $request->all());

        try {
            $query = CostoDirecto::with(['proyecto', 'proveedor', 'empleado', 'creador']);

            $this->aplicarFiltros($query, $request);

            // ✅ ORDENAMIENTO DINÁMICO
            $sortBy  = $request->get('sort_by', 'fecha');
            $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            $columnasPermitidas = [
                'proyecto', 'categoria', 'concepto', 'fecha', 'proveedor',
                'rfc', 'factura', 'descripcion', 'unidad', 'cantidad',
                'precio_unitario', 'subtotal', 'iva', 'total',
                'fecha_pago', 'estatus_pago', 'observaciones',
                'forma_pago', 'referencia_pago',   // ✅ NUEVOS
            ];

            if (!in_array($sortBy, $columnasPermitidas, true)) {
                $sortBy = 'fecha';
            }

            switch ($sortBy) {
                case 'proyecto':
                    $query->leftJoin('proyectos', 'costos_directos.proyecto_id', '=', 'proyectos.id')
                          ->orderBy('proyectos.nombre', $sortDir)
                          ->select('costos_directos.*');
                    break;

                case 'proveedor':
                    $query->leftJoin('proveedores', 'costos_directos.proveedor_id', '=', 'proveedores.id')
                          ->orderByRaw("COALESCE(proveedores.nombre, costos_directos.proveedor_nombre) $sortDir")
                          ->select('costos_directos.*');
                    break;

                case 'estatus_pago':
                    $query->orderBy('estatus_pago', $sortDir);
                    break;

                default:
                    $query->orderBy("costos_directos.{$sortBy}", $sortDir);
                    break;
            }

            // Desempate estable
            if ($sortBy !== 'fecha') {
                $query->orderBy('costos_directos.fecha', 'desc');
            }

            $perPage = (int) $request->get('per_page', 10);
            $costos  = $query->paginate($perPage);

            $estadisticas = $this->calcularEstadisticas($request);

            return response()->json([
                'success'       => true,
                'data'          => $costos,
                'estadisticas'  => $estadisticas,
                'filtros_aplicados' => [
                    'proyectos'    => $request->input('proyecto_id'),
                    'categoria'    => $request->input('categoria'),
                    'estatus_pago' => $request->input('estatus_pago'),
                    'fecha_inicio' => $request->input('fecha_inicio'),
                    'fecha_fin'    => $request->input('fecha_fin'),
                    'sort_by'      => $sortBy,
                    'sort_dir'     => $sortDir,
                ],
                'message' => 'Costos obtenidos correctamente',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en index Costos Directos: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener costos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtiene un costo directo específico por ID
     */
    public function show($id)
    {
        Log::info('=== COSTOS DIRECTOS: Mostrando detalle ID: ' . $id);

        try {
            $costo = CostoDirecto::with(['proyecto', 'proveedor', 'empleado', 'creador', 'documentos'])
                ->findOrFail($id);

            $data = $costo->toArray();

            // ✅ Forzar accessors críticos para el frontend
            $data['nombre_proveedor']  = $costo->nombre_proveedor;
            $data['proveedor_nombre']  = $costo->proveedor_nombre ?? $costo->nombre_proveedor;
            $data['estatus_nombre']    = $costo->estatus_nombre;
            $data['categoria_nombre']  = $costo->categoria_nombre;
            $data['forma_pago_nombre'] = $costo->forma_pago_nombre;   // ✅ NUEVO

            return response()->json([
                'success' => true,
                'data'    => $data,
                'message' => 'Costo obtenido correctamente',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al mostrar costo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Costo no encontrado',
            ], 404);
        }
    }

    /**
     * Almacena un nuevo costo directo
     */
    public function store(CostoDirectoRequest $request)
    {
        Log::info('=== COSTOS DIRECTOS: Creando nuevo costo ===');
        Log::info('Datos recibidos:', $request->all());

        try {
            DB::beginTransaction();

            // ✅ Normalizar proveedor_id vacío a null
            $proveedorId = $request->filled('proveedor_id') ? $request->proveedor_id : null;

            // ✅ Resolver nombre del proveedor en cascada
            $proveedorNombre = $request->input('proveedor_nombre')
                ?? $request->input('proveedor')
                ?? null;

            if (!$proveedorNombre && $proveedorId) {
                $prov = Proveedor::find($proveedorId);
                $proveedorNombre = $prov?->nombre;
            }

            $costo = CostoDirecto::create([
                'proyecto_id'      => $request->proyecto_id,
                'proveedor_id'     => $proveedorId,
                'empleado_id'      => $request->empleado_id,
                'categoria'        => $request->categoria,
                'concepto'         => $request->concepto,
                'fecha'            => $request->fecha,
                'proveedor_nombre' => $proveedorNombre,
                'rfc'              => $request->rfc,
                'factura'          => $request->factura,
                'descripcion'      => $request->descripcion,
                'unidad'           => $request->unidad,
                'cantidad'         => $request->cantidad ?? 1,
                'precio_unitario'  => $request->precio_unitario ?? 0,
                'iva'              => $request->iva ?? 0,
                'fecha_pago'       => $request->fecha_pago,
                'estatus_pago'     => $request->estatus_pago ?? 'pendiente',
                'forma_pago'       => $request->forma_pago,           // ✅ NUEVO
                'referencia_pago'  => $request->referencia_pago,      // ✅ NUEVO
                'observaciones'    => $request->observaciones,
                'created_by'       => auth()->id(),
            ]);

            Log::info('Costo creado con ID: ' . $costo->id);

            if ($request->hasFile('documentos')) {
                foreach ($request->file('documentos') as $file) {
                    $this->subirDocumentoArchivo($file, $costo->id);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'data'    => $costo->load(['proyecto', 'proveedor', 'documentos']),
                'message' => 'Costo directo creado correctamente',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR al crear costo: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error al crear el costo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Actualiza un costo directo existente
     */
    public function update(CostoDirectoRequest $request, $id)
    {
        Log::info('=== COSTOS DIRECTOS: Actualizando ID: ' . $id);
        Log::info('Datos:', $request->all());

        try {
            DB::beginTransaction();

            $costo = CostoDirecto::findOrFail($id);

            $proveedorId = $request->filled('proveedor_id') ? $request->proveedor_id : null;

            $proveedorNombre = $request->input('proveedor_nombre')
                ?? $request->input('proveedor')
                ?? null;

            if (!$proveedorNombre && $proveedorId) {
                $prov = Proveedor::find($proveedorId);
                $proveedorNombre = $prov?->nombre;
            }

            $costo->update([
                'proyecto_id'      => $request->proyecto_id,
                'proveedor_id'     => $proveedorId,
                'empleado_id'      => $request->empleado_id,
                'categoria'        => $request->categoria,
                'concepto'         => $request->concepto,
                'fecha'            => $request->fecha,
                'proveedor_nombre' => $proveedorNombre,
                'rfc'              => $request->rfc,
                'factura'          => $request->factura,
                'descripcion'      => $request->descripcion,
                'unidad'           => $request->unidad,
                'cantidad'         => $request->cantidad ?? 1,
                'precio_unitario'  => $request->precio_unitario ?? 0,
                'iva'              => $request->iva ?? 0,
                'fecha_pago'       => $request->fecha_pago,
                'estatus_pago'     => $request->estatus_pago ?? $costo->estatus_pago,
                'forma_pago'       => $request->forma_pago,           // ✅ NUEVO
                'referencia_pago'  => $request->referencia_pago,      // ✅ NUEVO
                'observaciones'    => $request->observaciones,
            ]);

            Log::info('Costo actualizado ID: ' . $costo->id);

            DB::commit();

            return response()->json([
                'success' => true,
                'data'    => $costo->fresh(['proyecto', 'proveedor', 'documentos']),
                'message' => 'Costo directo actualizado correctamente',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR al actualizar costo: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el costo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Elimina un costo directo (soft delete)
     */
    public function destroy($id)
    {
        Log::info('=== COSTOS DIRECTOS: Eliminando ID: ' . $id);

        try {
            $costo = CostoDirecto::findOrFail($id);

            foreach ($costo->documentos as $documento) {
                Storage::disk('public')->delete($documento->ruta);
                $documento->delete();
            }

            $costo->delete();

            return response()->json([
                'success' => true,
                'message' => 'Costo directo eliminado correctamente',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al eliminar costo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el costo',
            ], 500);
        }
    }

    /**
     * Cambia el estatus de pago de un costo
     */
    public function cambiarEstatusPago(Request $request, $id)
    {
        Log::info('=== COSTOS DIRECTOS: Cambiando estatus ID: ' . $id . ' a: ' . $request->estatus);

        try {
            $costo = CostoDirecto::findOrFail($id);

            if (!$costo->cambiarEstatusPago($request->estatus)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Estatus de pago no válido',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data'    => $costo->fresh(),
                'message' => 'Estatus actualizado a: ' . $costo->estatus_nombre,
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al cambiar estatus: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar el estatus',
            ], 500);
        }
    }

    /**
     * Obtiene estadísticas para el dashboard
     */
    public function estadisticas(Request $request)
    {
        try {
            $estadisticas = $this->calcularEstadisticas($request);

            return response()->json([
                'success' => true,
                'data'    => $estadisticas,
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en estadísticas: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
            ], 500);
        }
    }

    /**
     * Exporta costos a Excel/CSV (respeta filtros y ordenamiento)
     */
    public function exportar(Request $request)
    {
        Log::info('=== COSTOS DIRECTOS: Exportando datos ===');

        try {
            $query = CostoDirecto::with(['proyecto', 'proveedor']);
            $this->aplicarFiltros($query, $request);

            // Respetar ordenamiento
            $sortBy  = $request->get('sort_by', 'fecha');
            $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            $columnasPermitidas = [
                'proyecto', 'categoria', 'concepto', 'fecha', 'proveedor',
                'rfc', 'factura', 'descripcion', 'unidad', 'cantidad',
                'precio_unitario', 'subtotal', 'iva', 'total',
                'fecha_pago', 'estatus_pago', 'observaciones',
                'forma_pago', 'referencia_pago',
            ];

            if (!in_array($sortBy, $columnasPermitidas, true)) {
                $sortBy = 'fecha';
            }

            // Para exportar, ordenar solo por columnas reales simples
            $columnaReal = in_array($sortBy, ['proyecto', 'proveedor'], true) ? 'fecha' : $sortBy;
            $query->orderBy("costos_directos.{$columnaReal}", $sortDir);

            $costos = $query->get();

            $headers = [
                'Proyecto', 'Categoría', 'Concepto', 'Fecha', 'Proveedor',
                'RFC', 'Factura', 'Unidad', 'Cantidad', 'Precio Unit.',
                'Subtotal', 'IVA', 'Total', 'Fecha Pago', 'Estatus',
                'Forma Pago', 'Referencia Pago', 'Observaciones',   // ✅ NUEVOS
            ];

            $rows = $costos->map(function ($costo) {
                return [
                    $costo->proyecto?->nombre ?? '-',
                    $costo->categoria_nombre,
                    $costo->concepto,
                    $costo->fecha?->format('d/m/Y'),
                    $costo->nombre_proveedor,
                    $costo->rfc ?? '-',
                    $costo->factura ?? '-',
                    $costo->unidad ?? '-',
                    $costo->cantidad,
                    $costo->precio_unitario,
                    $costo->subtotal,
                    $costo->iva,
                    $costo->total,
                    $costo->fecha_pago?->format('d/m/Y'),
                    $costo->estatus_nombre,
                    $costo->forma_pago_nombre ?? '-',   // ✅ NUEVO
                    $costo->referencia_pago ?? '-',     // ✅ NUEVO
                    $costo->observaciones ?? '-',
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => [
                    'headers'       => $headers,
                    'rows'          => $rows,
                    'total'         => $costos->count(),
                    'total_general' => $costos->sum('total'),
                ],
                'message' => 'Datos listos para exportar',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al exportar: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar datos',
            ], 500);
        }
    }

    /**
     * Catálogo de proyectos
     */
    public function proyectos()
    {
        try {
            $proyectos = Proyecto::whereIn('status', ['activo', 'en_curso'])
                ->select('id', 'codigo', 'nombre')
                ->orderBy('nombre')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'              => $item->id,
                        'codigo'          => $item->codigo,
                        'nombre'          => $item->nombre,
                        'nombre_completo' => trim(($item->codigo ? $item->codigo . ' - ' : '') . $item->nombre),
                    ];
                });

            return response()->json([
                'success' => true,
                'data'    => $proyectos,
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al obtener proyectos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'data'    => [],
                'message' => 'Error al obtener proyectos',
            ]);
        }
    }

    /**
     * Catálogo de proveedores (por defecto incluye inactivos para mostrar históricos)
     */
    public function proveedores(Request $request)
    {
        try {
            $incluirInactivos = $request->boolean('incluir_inactivos', true);

            $query = Proveedor::select('id', 'nombre', 'rfc', 'activo');

            if (!$incluirInactivos) {
                $query->where('activo', true);
            }

            $proveedores = $query->orderBy('nombre')->get()->map(function ($p) {
                return [
                    'id'     => $p->id,
                    'nombre' => $p->nombre,
                    'rfc'    => $p->rfc,
                    'activo' => (bool) $p->activo,
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => $proveedores,
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al obtener proveedores: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'data'    => [],
                'message' => 'Error al obtener proveedores',
            ]);
        }
    }

    /**
     * Catálogo de empleados (mano de obra)
     */
    public function empleados()
    {
        try {
            $empleados = Plantilla::where('estatus', 'Activo')
                ->select('plantilla_id as id', 'nombre', 'apellido_paterno', 'apellido_materno')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'              => $item->id,
                        'nombre_completo' => trim(
                            $item->nombre . ' ' .
                            ($item->apellido_paterno ?? '') . ' ' .
                            ($item->apellido_materno ?? '')
                        ),
                    ];
                });

            return response()->json([
                'success' => true,
                'data'    => $empleados,
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al obtener empleados: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'data'    => [],
                'message' => 'Error al obtener empleados',
            ]);
        }
    }

    /**
     * Sube un documento para un costo directo
     */
    public function subirDocumento(Request $request, $id)
    {
        Log::info('=== COSTOS DIRECTOS: Subiendo documento para ID: ' . $id);

        try {
            $request->validate([
                'documento' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
            ]);

            $costo = CostoDirecto::findOrFail($id);
            $documento = $this->subirDocumentoArchivo($request->file('documento'), $costo->id);

            return response()->json([
                'success' => true,
                'data'    => $documento,
                'message' => 'Documento subido correctamente',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al subir documento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al subir el documento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Elimina un documento de un costo directo
     */
    public function eliminarDocumento($id, $documentoId)
    {
        Log::info('=== COSTOS DIRECTOS: Eliminando documento ID: ' . $documentoId . ' de costo ID: ' . $id);

        try {
            $documento = CostoDirectoDocumento::where('costo_directo_id', $id)
                ->where('id', $documentoId)
                ->firstOrFail();

            Storage::disk('public')->delete($documento->ruta);
            $documento->delete();

            return response()->json([
                'success' => true,
                'message' => 'Documento eliminado correctamente',
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR al eliminar documento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el documento',
            ], 500);
        }
    }

    /**
     * Descarga un documento
     */
    public function descargarDocumento($id, $documentoId)
    {
        try {
            $documento = CostoDirectoDocumento::where('costo_directo_id', $id)
                ->where('id', $documentoId)
                ->firstOrFail();

            if (!Storage::disk('public')->exists($documento->ruta)) {
                abort(404, 'El archivo no existe');
            }

            return Storage::disk('public')->download($documento->ruta, $documento->nombre_original);

        } catch (\Exception $e) {
            Log::error('ERROR al descargar documento: ' . $e->getMessage());
            abort(404, 'Documento no encontrado');
        }
    }

    // ==================== MÉTODOS PRIVADOS ====================

    /**
     * ✅ Centraliza TODOS los filtros para index(), exportar() y calcularEstadisticas()
     */
    private function aplicarFiltros($query, Request $request): void
    {
        if ($request->filled('busqueda')) {
            $query->buscar($request->busqueda);
        }

        if ($request->filled('proyecto_id')) {
            $proyectos = $request->input('proyecto_id');

            if (is_array($proyectos) && count($proyectos) > 0) {
                $proyectosFiltrados = array_filter($proyectos, fn ($v) => $v !== '' && $v !== null);
                if (count($proyectosFiltrados) > 0) {
                    $query->whereIn('proyecto_id', $proyectosFiltrados);
                }
            } elseif (!is_array($proyectos) && $proyectos !== '' && $proyectos !== null) {
                $query->where('proyecto_id', $proyectos);
            }
        }

        if ($request->filled('categoria') && $request->categoria !== 'todos') {
            $query->byCategoria($request->categoria);
        }

        if ($request->filled('estatus_pago')) {
            $query->byEstatusPago($request->estatus_pago);
        }

        if ($request->filled('forma_pago')) {
            $query->byFormaPago($request->forma_pago);   // ✅ NUEVO
        }

        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $query->byRangoFechas($request->fecha_inicio, $request->fecha_fin);
        }
    }

    /**
     * Calcula las estadísticas para los 4 cuadros (mismos filtros que index)
     */
    private function calcularEstadisticas(Request $request): array
    {
        try {
            $query = CostoDirecto::query();
            $this->aplicarFiltros($query, $request);

            return [
                'total_directos'     => (float) (clone $query)->sum('total'),
                'total_materiales'   => (float) (clone $query)->where('categoria', 'materiales')->sum('total'),
                'total_mano_obra'    => (float) (clone $query)->where('categoria', 'mano_obra')->sum('total'),
                'total_maquinaria'   => (float) (clone $query)->where('categoria', 'maquinaria')->sum('total'),
                'total_subcontratos' => (float) (clone $query)->where('categoria', 'subcontratos')->sum('total'),
                'total_equipos'      => (float) (clone $query)->where('categoria', 'equipos')->sum('total'),
                'count'              => (clone $query)->count(),
                'count_pagados'      => (clone $query)->where('estatus_pago', 'pagado')->count(),
                'count_pendientes'   => (clone $query)->where('estatus_pago', 'pendiente')->count(),
                'count_programados'  => (clone $query)->where('estatus_pago', 'programado')->count(),
                'count_vencidos'     => (clone $query)->where('estatus_pago', 'vencido')->count(),
            ];

        } catch (\Exception $e) {
            Log::error('ERROR calcularEstadisticas: ' . $e->getMessage());
            return [
                'total_directos'     => 0,
                'total_materiales'   => 0,
                'total_mano_obra'    => 0,
                'total_maquinaria'   => 0,
                'total_subcontratos' => 0,
                'total_equipos'      => 0,
                'count'              => 0,
                'count_pagados'      => 0,
                'count_pendientes'   => 0,
                'count_programados'  => 0,
                'count_vencidos'     => 0,
            ];
        }
    }

    /**
     * Sube un documento al almacenamiento
     */
    private function subirDocumentoArchivo($file, $costoId): CostoDirectoDocumento
    {
        $nombreOriginal = $file->getClientOriginalName();
        $extension      = $file->getClientOriginalExtension();
        $nombreUnico    = uniqid() . '_' . time() . '.' . $extension;
        $ruta           = $file->storeAs('costos_directos/documentos', $nombreUnico, 'public');

        return CostoDirectoDocumento::create([
            'costo_directo_id' => $costoId,
            'nombre_original'  => $nombreOriginal,
            'nombre_unico'     => $nombreUnico,
            'ruta'             => $ruta,
            'tipo'             => $file->getMimeType(),
            'tamanio'          => $file->getSize(),
            'orden'            => 0,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Familia;
use App\Models\Subfamilia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\CuentaContable;

class ArticuloController extends Controller
{
    /**
     * Cuentas contables disponibles (catálogo).
     * Si tienes una tabla de cuentas contables, reemplaza esto por una consulta.
     */
    protected function getCatalogoCuentasContables()
    {
        return CuentaContable::activas()
            ->orderBy('codigo')
            ->get()
            ->mapWithKeys(function ($cuenta) {
                return [$cuenta->codigo => $cuenta->codigo . ' - ' . $cuenta->nombre];
            })
            ->toArray();
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $familias = Familia::where('estatus', 'Activo')->orderBy('nombre')->get();
        $subfamilias = Subfamilia::where('estatus', 'Activo')->orderBy('nombre')->get();
        $cuentasContables = $this->getCatalogoCuentasContables();

        return view('almacen.catalogo.articulos', compact('familias', 'subfamilias', 'cuentasContables'));
    }

    /**
     * Get articulos for DataTable with pagination
     */
    public function getArticulos(Request $request)
    {
        try {
            $query = Articulo::with(['familia', 'subfamilia']);

            // Filtros
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('codigo', 'LIKE', "%{$search}%")
                      ->orWhere('descripcion', 'LIKE', "%{$search}%")
                      ->orWhere('numero_parte', 'LIKE', "%{$search}%")
                      ->orWhere('ubicacion', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('familia_id')) {
                $query->where('familia_id', $request->familia_id);
            }

            if ($request->filled('subfamilia_id')) {
                $query->where('subfamilia_id', $request->subfamilia_id);
            }

            if ($request->filled('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            // Paginación
            $perPage = $request->get('per_page', 10);
            $page = $request->get('page', 1);

            $articulos = $query->orderBy('codigo')->paginate($perPage, ['*'], 'page', $page);

            $data = $articulos->getCollection()->map(function ($articulo) {
                return [
                    'id' => $articulo->id,
                    'codigo' => $articulo->codigo,
                    'descripcion' => $articulo->descripcion,
                    'numero_parte' => $articulo->numero_parte,
                    'familia_id' => $articulo->familia_id,
                    'familia_nombre' => $articulo->familia ? $articulo->familia->nombre : '',
                    'subfamilia_id' => $articulo->subfamilia_id,
                    'subfamilia_nombre' => $articulo->subfamilia ? $articulo->subfamilia->nombre : '',
                    'ubicacion' => $articulo->ubicacion,
                    'minimo' => $articulo->minimo,
                    'maximo' => $articulo->maximo,
                    'punto_reorden' => $articulo->punto_reorden,
                    'unidad_medida' => $articulo->unidad_medida,
                    'cuenta_contable' => $articulo->cuenta_contable,
                    'estatus' => $articulo->estatus,
                    'created_at' => $articulo->created_at ? $articulo->created_at->format('d/m/Y') : '',
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => $articulos->total(),
                'per_page' => $articulos->perPage(),
                'current_page' => $articulos->currentPage(),
                'last_page' => $articulos->lastPage()
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getArticulos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar artículos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Genera un código único para el artículo.
     * Usa bloqueo y busca el máximo real con patrón ART-XXXXX para evitar colisiones.
     */
    protected function generarCodigoUnico()
    {
        // Bloqueo pesimista para evitar race conditions
        $ultimo = Articulo::where('codigo', 'LIKE', 'ART-%')
            ->lockForUpdate()
            ->orderByRaw("CAST(SUBSTRING(codigo FROM 5) AS INTEGER) DESC")
            ->first();

        $siguiente = 1;
        if ($ultimo) {
            $siguiente = ((int) substr($ultimo->codigo, 4)) + 1;
        }

        return 'ART-' . str_pad($siguiente, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Store a newly created resource.
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'descripcion' => 'required|string|max:500',
                'familia_id' => 'nullable|exists:familias,id',
                'subfamilia_id' => 'nullable|exists:subfamilias,id',
                'ubicacion' => 'nullable|string|max:50',
                'minimo' => 'nullable|numeric|min:0',
                'maximo' => 'nullable|numeric|min:0',
                'punto_reorden' => 'nullable|numeric|min:0',
                'unidad_medida' => 'nullable|string|max:20',
                'cuenta_contable' => 'nullable|string|max:50',
                'estatus' => 'required|in:Activo,Inactivo'
            ]);

            DB::beginTransaction();

            // Reintentar hasta 5 veces si hay colisión de código
            $intentos = 0;
            $articulo = null;
            while ($intentos < 5) {
                try {
                    $codigo = $this->generarCodigoUnico();

                    $articulo = Articulo::create([
                        'codigo' => $codigo,
                        'descripcion' => $request->descripcion,
                        'numero_parte' => $request->numero_parte,
                        'familia_id' => $request->familia_id,
                        'subfamilia_id' => $request->subfamilia_id,
                        'ubicacion' => $request->ubicacion,
                        'minimo' => $request->minimo ?? 0,
                        'maximo' => $request->maximo ?? 0,
                        'punto_reorden' => $request->punto_reorden ?? 0,
                        'unidad_medida' => $request->unidad_medida,
                        'cuenta_contable' => $request->cuenta_contable,
                        'estatus' => $request->estatus
                    ]);

                    break; // Éxito, salir del bucle
                } catch (\Illuminate\Database\QueryException $qe) {
                    // Si es violación de unique en codigo, reintentar
                    if ($qe->getCode() == '23505' || str_contains($qe->getMessage(), 'articulos_codigo_unique')) {
                        $intentos++;
                        Log::warning("Colisión de código ART al crear artículo, reintento #{$intentos}");
                        if ($intentos >= 5) {
                            throw $qe;
                        }
                        continue;
                    }
                    throw $qe; // Otro error, propagar
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Artículo creado exitosamente',
                'data' => $articulo->load(['familia', 'subfamilia'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear artículo: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al crear artículo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $articulo = Articulo::with(['familia', 'subfamilia'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $articulo->id,
                    'codigo' => $articulo->codigo,
                    'descripcion' => $articulo->descripcion,
                    'numero_parte' => $articulo->numero_parte,
                    'familia_id' => $articulo->familia_id,
                    'familia_nombre' => $articulo->familia ? $articulo->familia->nombre : '',
                    'subfamilia_id' => $articulo->subfamilia_id,
                    'subfamilia_nombre' => $articulo->subfamilia ? $articulo->subfamilia->nombre : '',
                    'ubicacion' => $articulo->ubicacion,
                    'minimo' => $articulo->minimo,
                    'maximo' => $articulo->maximo,
                    'punto_reorden' => $articulo->punto_reorden,
                    'unidad_medida' => $articulo->unidad_medida,
                    'cuenta_contable' => $articulo->cuenta_contable,
                    'estatus' => $articulo->estatus
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Artículo no encontrado'
            ], 404);
        }
    }

    /**
     * Update the specified resource.
     */
    public function update(Request $request, $id)
    {
        try {
            $articulo = Articulo::findOrFail($id);

            $request->validate([
                'descripcion' => 'required|string|max:500',
                'familia_id' => 'nullable|exists:familias,id',
                'subfamilia_id' => 'nullable|exists:subfamilias,id',
                'ubicacion' => 'nullable|string|max:50',
                'minimo' => 'nullable|numeric|min:0',
                'maximo' => 'nullable|numeric|min:0',
                'punto_reorden' => 'nullable|numeric|min:0',
                'unidad_medida' => 'nullable|string|max:20',
                'cuenta_contable' => 'nullable|string|max:50',
                'estatus' => 'required|in:Activo,Inactivo'
            ]);

            DB::beginTransaction();

            $articulo->update([
                'descripcion' => $request->descripcion,
                'numero_parte' => $request->numero_parte,
                'familia_id' => $request->familia_id,
                'subfamilia_id' => $request->subfamilia_id,
                'ubicacion' => $request->ubicacion,
                'minimo' => $request->minimo ?? 0,
                'maximo' => $request->maximo ?? 0,
                'punto_reorden' => $request->punto_reorden ?? 0,
                'unidad_medida' => $request->unidad_medida,
                'cuenta_contable' => $request->cuenta_contable,
                'estatus' => $request->estatus
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Artículo actualizado exitosamente',
                'data' => $articulo->load(['familia', 'subfamilia'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar artículo: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar artículo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource.
     */
    public function destroy($id)
    {
        try {
            $articulo = Articulo::findOrFail($id);
            $articulo->delete();

            return response()->json([
                'success' => true,
                'message' => 'Artículo eliminado exitosamente'
            ]);

        } catch (\Exception $e) {
            Log::error('Error al eliminar artículo: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar artículo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar a Excel (CSV compatible con Excel).
     * Respeta los mismos filtros que getArticulos().
     */
    public function exportar(Request $request)
    {
        try {
            $query = Articulo::with(['familia', 'subfamilia']);

            // Mismos filtros que getArticulos
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('codigo', 'LIKE', "%{$search}%")
                      ->orWhere('descripcion', 'LIKE', "%{$search}%")
                      ->orWhere('numero_parte', 'LIKE', "%{$search}%")
                      ->orWhere('ubicacion', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('familia_id')) {
                $query->where('familia_id', $request->familia_id);
            }

            if ($request->filled('subfamilia_id')) {
                $query->where('subfamilia_id', $request->subfamilia_id);
            }

            if ($request->filled('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            $articulos = $query->orderBy('codigo')->get();

            $filename = 'articulos_' . date('Ymd_His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($articulos) {
                $out = fopen('php://output', 'w');

                // BOM UTF-8 para que Excel respete acentos y caracteres especiales
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

                // Encabezados
                fputcsv($out, [
                    'Estatus',
                    'Código',
                    'Familia',
                    'Subfamilia',
                    'Descripción',
                    'N° Parte',
                    'Ubicación',
                    'Mínimo',
                    'Máximo',
                    'Reorden',
                    'Unidad',
                    'Cuenta Contable',
                ]);

                // Filas
                foreach ($articulos as $a) {
                    fputcsv($out, [
                        $a->estatus,
                        $a->codigo,
                        $a->familia->nombre ?? '',
                        $a->subfamilia->nombre ?? '',
                        $a->descripcion,
                        $a->numero_parte,
                        $a->ubicacion,
                        $a->minimo,
                        $a->maximo,
                        $a->punto_reorden,
                        $a->unidad_medida,
                        $a->cuenta_contable,
                    ]);
                }

                fclose($out);
            };

            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            Log::error('Error al exportar artículos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subfamilias by familia
     */
    public function getSubfamiliasByFamilia($familiaId)
    {
        try {
            $subfamilias = Subfamilia::where('familia_id', $familiaId)
                ->where('estatus', 'Activo')
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre']);

            return response()->json([
                'success' => true,
                'data' => $subfamilias
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar subfamilias'
            ], 500);
        }
    }

    /**
     * Obtener catálogo de cuentas contables (para el selector del frontend).
     */
    public function getCuentasContables()
    {
        return response()->json([
            'success' => true,
            'data' => $this->getCatalogoCuentasContables()
        ]);
    }

    /**
     * Crear artículo temporalmente (para recepción de compras)
     */
    public function crearTemporal(Request $request)
    {
        try {
            Log::info('Crear artículo temporal llamado', $request->all());

            $request->validate([
                'codigo' => 'required|string|max:50',
                'descripcion' => 'required|string|max:500',
                'unidad_medida' => 'nullable|string|max:20'
            ]);

            // Verificar si ya existe por código
            $existente = Articulo::where('codigo', $request->codigo)->first();

            if ($existente) {
                return response()->json([
                    'success' => true,
                    'message' => 'Artículo ya existe',
                    'data' => ['id' => $existente->id]
                ]);
            }

            // Crear nuevo artículo
            $articulo = Articulo::create([
                'codigo' => $request->codigo,
                'descripcion' => $request->descripcion,
                'unidad_medida' => $request->unidad_medida ?? 'Pieza',
                'estatus' => 'Activo',
                'minimo' => 0,
                'maximo' => 0,
                'punto_reorden' => 0,
                'numero_parte' => $request->codigo
            ]);

            Log::info('Artículo creado temporalmente', ['id' => $articulo->id, 'codigo' => $articulo->codigo]);

            return response()->json([
                'success' => true,
                'message' => 'Artículo creado temporalmente',
                'data' => ['id' => $articulo->id]
            ]);

        } catch (\Exception $e) {
            Log::error('Error al crear artículo temporal: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function buscarOCrear(Request $request)
    {
        $request->validate([
            'codigo'        => 'required|string|max:100',
            'descripcion'   => 'required|string|max:255',
            'unidad_medida' => 'nullable|string|max:50',
        ]);

        $articulo = Articulo::firstOrCreate(
            ['codigo' => $request->codigo],
            [
                'descripcion'   => $request->descripcion,
                'unidad_medida' => $request->unidad_medida ?? 'Pieza',
            ]
        );

        return response()->json([
            'success' => true,
            'data'    => $articulo,
            'created' => $articulo->wasRecentlyCreated,
        ]);
    }
}
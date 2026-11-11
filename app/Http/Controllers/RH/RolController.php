<?php

namespace App\Http\Controllers\RH;

use App\Models\Rol;
use App\Models\Puesto;
use App\Models\Area;
use App\Models\Permiso; // NUEVO
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\RH\RolRequest;

use App\Exports\RolesExport;
use Maatwebsite\Excel\Facades\Excel;

class RolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $roles = Rol::with('permisos')
                        ->whereNull('deleted_at')
                        ->get();

            $totalRoles = $roles->count();
            $rolesActivos = $roles->where('estatus', 'Activo')->count();
            $rolesInactivos = $roles->where('estatus', 'Inactivo')->count();

            $puestos = Puesto::with('area')
                            ->whereNull('deleted_at')
                            ->orderBy('nombre')
                            ->get();

            $puestosFormateados = $puestos->map(function($puesto) {
                return [
                    'id' => $puesto->id,
                    'folio' => $puesto->folio,
                    'nombre' => $puesto->nombre,
                    'descripcion' => $puesto->descripcion,
                    'area_id' => $puesto->area_id,
                    'area_nombre' => $puesto->area ? $puesto->area->nombre : 'Sin área',
                    'estatus' => $puesto->estatus,
                    'created_at' => $puesto->created_at,
                    'updated_at' => $puesto->updated_at
                ];
            });

            $totalPuestos = $puestos->count();
            $puestosActivos = $puestos->where('estatus', 'Activo')->count();
            $puestosInactivos = $puestos->where('estatus', 'Inactivo')->count();

            $areas = Area::whereNull('deleted_at')
                        ->orderBy('nombre')
                        ->get(['id', 'nombre', 'folio']);

            // Permisos disponibles para el modal de crear/editar rol
            $permisos = Permiso::whereNull('deleted_at')
                        ->orderBy('modulo')
                        ->orderBy('nombre')
                        ->get(['id', 'nombre', 'slug', 'modulo', 'descripcion']);

            \Log::info('RolController@index - Datos cargados', [
                'roles_count' => $roles->count(),
                'puestos_count' => $puestos->count(),
                'areas_count' => $areas->count(),
                'permisos_count' => $permisos->count()
            ]);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'roles' => $roles,
                        'totalRoles' => $totalRoles,
                        'rolesActivos' => $rolesActivos,
                        'rolesInactivos' => $rolesInactivos,
                        'puestos' => $puestosFormateados,
                        'totalPuestos' => $totalPuestos,
                        'puestosActivos' => $puestosActivos,
                        'puestosInactivos' => $puestosInactivos,
                        'areas' => $areas,
                        'permisos' => $permisos // NUEVO
                    ]
                ]);
            }

            return view('rh.catalogos.roles', compact(
                'roles',
                'totalRoles',
                'rolesActivos',
                'rolesInactivos',
                'puestos',
                'totalPuestos',
                'puestosActivos',
                'puestosInactivos',
                'areas',
                'permisos' // NUEVO
            ));

        } catch (\Exception $e) {
            \Log::error('Error en RolController@index: ' . $e->getMessage());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al cargar los datos: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al cargar los datos: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $permisos = Permiso::whereNull('deleted_at')
                    ->orderBy('modulo')
                    ->orderBy('nombre')
                    ->get();

        return view('rh.catalogos.roles-create', compact('permisos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RolRequest $request)
    {
        try {
            \Log::info('Intentando crear rol con datos:', $request->validated());

            $data = $request->validated();

            // Separar permisos del resto de campos del rol
            $permisosIds = $data['permisos'] ?? [];
            unset($data['permisos']);

            $rol = Rol::create($data);

            // Sincronizar permisos (relación many-to-many)
            if (!empty($permisosIds)) {
                $rol->permisos()->sync($permisosIds);
            }

            $rol->load('permisos');

            \Log::info('Rol creado exitosamente:', [
                'id' => $rol->id,
                'folio' => $rol->folio,
                'permisos_asignados' => count($permisosIds)
            ]);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rol creado exitosamente',
                    'data' => $rol
                ], 201);
            }

            return redirect()->route('roles.index')
                ->with('success', 'Rol creado exitosamente');

        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::warning('Error de validación al crear rol:', $e->errors());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors()
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();

        } catch (\Exception $e) {
            \Log::error('Error al crear rol: ' . $e->getMessage());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el rol: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al crear el rol: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     *
     * TICKET #1 RESUELTO:
     * - Para peticiones API devuelve JSON con los permisos del rol.
     * - Para peticiones web redirige a la vista unificada 'roles'
     *   con un parámetro que indica abrir el modal de detalle,
     *   así la vista es la MISMA que las demás del sistema.
     */
    public function show($id, Request $request)
    {
        try {
            \Log::info('Mostrando rol ID: ' . $id);

            $rol = Rol::with('permisos')->find($id);

            if (!$rol) {
                \Log::error('Rol no encontrado con ID: ' . $id);

                if ($request->wantsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Rol no encontrado'
                    ], 404);
                }

                return redirect()->route('roles.index')
                    ->with('error', 'Rol no encontrado');
            }

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'data' => $rol
                ]);
            }

            // Cambio clave: redirigir a la MISMA vista del listado
            // abriendo el modal de detalle (mismo estilo que el resto del sistema).
            return redirect()->route('roles.index', ['ver' => $rol->id]);

        } catch (\Exception $e) {
            \Log::error('Error al mostrar rol: ' . $e->getMessage());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al cargar el rol: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->route('roles.index')
                ->with('error', 'Error al cargar el rol: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Rol $rol)
    {
        $rol->load('permisos');
        $permisos = Permiso::whereNull('deleted_at')
                    ->orderBy('modulo')
                    ->orderBy('nombre')
                    ->get();

        return view('rh.catalogos.roles-edit', compact('rol', 'permisos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RolRequest $request, $id)
    {
        try {
            \Log::info('=== INICIO ACTUALIZACIÓN ROL ===');
            \Log::info('ID recibido en URL: ' . $id);

            if (is_numeric($id)) {
                $id = (int) $id;
            }

            $rol = Rol::find($id);

            if (!$rol) {
                \Log::error('Rol no encontrado con ID: ' . $id);

                if ($request->wantsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Rol no encontrado'
                    ], 404);
                }

                return back()->with('error', 'Rol no encontrado');
            }

            \Log::info('Rol encontrado:', ['folio_actual' => $rol->folio]);

            $data = $request->validated();
            $permisosIds = $data['permisos'] ?? null;
            unset($data['permisos']);

            $rol->update($data);

            // Sincronizar permisos si se enviaron
            if (!is_null($permisosIds)) {
                $rol->permisos()->sync($permisosIds);
            }

            $rol->load('permisos');

            \Log::info('Rol actualizado exitosamente');

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rol actualizado exitosamente',
                    'data' => $rol
                ]);
            }

            return redirect()->route('roles.index')
                ->with('success', 'Rol actualizado exitosamente');

        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::warning('Error de validación al actualizar rol:', $e->errors());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors()
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();

        } catch (\Exception $e) {
            \Log::error('Error al actualizar rol: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el rol: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al actualizar el rol: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id, Request $request)
    {
        try {
            \Log::info('=== INICIO ELIMINACIÓN ROL ===');
            \Log::info('ID recibido: ' . $id);

            if (is_numeric($id)) {
                $id = (int) $id;
            }

            $rol = Rol::find($id);

            if (!$rol) {
                \Log::error('Rol no encontrado con ID: ' . $id);
                return response()->json([
                    'success' => false,
                    'message' => 'Rol no encontrado'
                ], 404);
            }

            // Desvincular permisos antes de eliminar
            $rol->permisos()->detach();

            if ($rol->trashed()) {
                $rol->forceDelete();
                \Log::info('Eliminación física forzada realizada');
            } else {
                $deleted = $rol->delete();
                \Log::info('Resultado de delete(): ' . ($deleted ? 'true' : 'false'));
            }

            \Log::info('=== FIN ELIMINACIÓN ROL ===');

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rol eliminado exitosamente'
                ]);
            }

            return redirect()->route('roles.index')
                ->with('success', 'Rol eliminado exitosamente');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar rol: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el rol: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al eliminar el rol: ' . $e->getMessage());
        }
    }

    /**
     * NUEVO: Listar permisos disponibles para el modal de rol.
     * GET /api/roles/permisos
     */
    public function getPermisos(Request $request)
    {
        try {
            $permisos = Permiso::whereNull('deleted_at')
                        ->orderBy('modulo')
                        ->orderBy('nombre')
                        ->get(['id', 'nombre', 'slug', 'modulo', 'descripcion']);

            // Agrupar por módulo para facilitar el render en el front
            $agrupados = $permisos->groupBy('modulo')->map(function ($items, $modulo) {
                return [
                    'modulo' => $modulo ?: 'General',
                    'permisos' => $items->values()
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => $permisos,
                'agrupados' => $agrupados
            ]);

        } catch (\Exception $e) {
            \Log::error('Error al obtener permisos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar permisos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * NUEVO: Obtener permisos asignados a un rol específico.
     * GET /api/roles/{id}/permisos
     */
    public function getPermisosByRol($id, Request $request)
    {
        try {
            $rol = Rol::with('permisos')->find($id);

            if (!$rol) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rol no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'rol' => $rol,
                    'permisos_ids' => $rol->permisos->pluck('id')->values(),
                    'permisos' => $rol->permisos
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Error al obtener permisos del rol: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar permisos del rol: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export to Excel
     */
    public function exportExcel(Request $request)
    {
        try {
            $buscar = $request->buscar;

            \Log::info('Exportando roles a Excel', ['buscar' => $buscar]);

            $nombreArchivo = 'roles_' . date('Y-m-d_His') . '.xlsx';

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Exportación completada',
                    'download_url' => route('roles.export.download', ['buscar' => $buscar])
                ]);
            }

            return Excel::download(new RolesExport($buscar), $nombreArchivo);

        } catch (\Exception $e) {
            \Log::error('Error al exportar roles: ' . $e->getMessage());

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al exportar: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error al exportar: ' . $e->getMessage());
        }
    }

    /**
     * Download Excel file for Roles
     */
    public function downloadExcel(Request $request)
    {
        try {
            $buscar = $request->buscar;
            $nombreArchivo = 'roles_' . date('Y-m-d_His') . '.xlsx';

            return Excel::download(new RolesExport($buscar), $nombreArchivo);

        } catch (\Exception $e) {
            \Log::error('Error al descargar Excel: ' . $e->getMessage());
            return back()->with('error', 'Error al descargar: ' . $e->getMessage());
        }
    }
}
<?php

namespace App\Http\Controllers\RH;

use App\Models\Plantilla;
use App\Models\Area;
use App\Models\Puesto;
use App\Models\EmpleadoDocumento;
use App\Models\CatTipoOperador;
use App\Models\CatTipoLicencia;
use App\Models\CatBanco;
use App\Models\CatTipoCuenta;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Exports\TablaExport;
use App\Services\Cfdi\Nominas;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlantillaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            // Obtener plantillas con el scope DataGrid
            $plantillas = $this->consultaListado()->get();
            
            $totalPlantillas = $plantillas->count();
            $activos = $plantillas->whereIn('estatus', ['1', 'Activo'])->count();
            $inactivos = $plantillas->whereIn('estatus', ['0', 'Inactivo', 'Baja'])->count();

            // Obtener áreas para el select
            $areas = Area::whereNull('deleted_at')
                        ->orderBy('nombre')
                        ->get(['id', 'nombre', 'folio']);

            // Obtener puestos con sus áreas relacionadas
            $puestos = Puesto::with('area')
                            ->whereNull('deleted_at')
                            ->orderBy('nombre')
                            ->get(['id', 'nombre', 'area_id', 'folio']);

            // Obtener catálogos adicionales
            $tiposOperador = CatTipoOperador::where('activo', true)
                                            ->where('borrado_logico', false)
                                            ->get();
            $tiposLicencia = CatTipoLicencia::where('activo', true)
                                            ->where('borrado_logico', false)
                                            ->get();
            $bancos = CatBanco::activos()
                              ->ordenado('nombre_corto')
                              ->get();
            $tiposCuenta = CatTipoCuenta::activos()
                                        ->orderBy('descripcion')
                                        ->get();

            // Obtener usuarios coordinadores para el select
            $coordinadores = $this->getCoordinadoresList();

            Log::info('PlantillaController@index - Datos cargados', [
                'plantillas_count' => $plantillas->count(),
                'areas_count' => $areas->count(),
                'puestos_count' => $puestos->count(),
                'bancos_count' => $bancos->count(),
                'tipos_cuenta_count' => $tiposCuenta->count(),
                'coordinadores_count' => $coordinadores->count()
            ]);

            // Si es petición API
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'plantillas' => $plantillas,
                        'totalPlantillas' => $totalPlantillas,
                        'activos' => $activos,
                        'inactivos' => $inactivos,
                        'areas' => $areas,
                        'puestos' => $puestos,
                        'tiposOperador' => $tiposOperador,
                        'tiposLicencia' => $tiposLicencia,
                        'bancos' => $bancos,
                        'tiposCuenta' => $tiposCuenta,
                        'coordinadores' => $coordinadores
                    ]
                ]);
            }

            // Vista web
            return view('rh.gestion.plantilla', compact(
                'plantillas', 
                'totalPlantillas', 
                'activos', 
                'inactivos',
                'areas',
                'puestos',
                'tiposOperador',
                'tiposLicencia',
                'bancos',
                'tiposCuenta',
                'coordinadores'
            ));

        } catch (\Exception $e) {
            Log::error('Error en PlantillaController@index: ' . $e->getMessage());
            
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
     * Get all areas for select (API)
     */
    public function getAreas(Request $request)
    {
        try {
            $areas = Area::whereNull('deleted_at')
                        ->orderBy('nombre')
                        ->get(['id', 'nombre', 'folio']);

            Log::info('Áreas obtenidas vía API:', ['count' => $areas->count()]);

            return response()->json([
                'success' => true,
                'data' => $areas
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener áreas: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar áreas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all bancos for select (API)
     */
    public function getBancos(Request $request)
    {
        try {
            $bancos = CatBanco::activos()
                              ->ordenado('nombre_corto')
                              ->get(['clave', 'nombre_corto', 'descripcion']);

            Log::info('Bancos obtenidos vía API:', ['count' => $bancos->count()]);

            return response()->json([
                'success' => true,
                'data' => $bancos
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener bancos: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar bancos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all tipos de cuenta for select (API)
     */
    public function getTiposCuenta(Request $request)
    {
        try {
            $tiposCuenta = CatTipoCuenta::activos()
                                        ->orderBy('descripcion')
                                        ->get(['cat_tipo_cuenta_id', 'descripcion', 'clave_sat']);

            Log::info('Tipos de cuenta obtenidos vía API:', ['count' => $tiposCuenta->count()]);

            return response()->json([
                'success' => true,
                'data' => $tiposCuenta
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener tipos de cuenta: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar tipos de cuenta: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all coordinadores for select (usuarios del sistema)
     */
    public function getCoordinadores(Request $request)
    {
        try {
            $coordinadores = $this->getCoordinadoresList();

            return response()->json([
                'success' => true,
                'data' => $coordinadores
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener coordinadores: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar coordinadores: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of coordinadores (users with coordinator roles)
     * Helper method to get coordinadores from User model
     */
    private function getCoordinadoresList()
    {
        // Obtener usuarios del sistema que tengan rol de coordinador o administrador
        $coordinadores = User::select('id', 'name', 'email', 'empleado', 'rol')
            ->whereNull('deleted_at')
            ->where('estatus', 'Activo')
            ->where(function($query) {
                $query->where('rol', 'Coordinador')
                      ->orWhere('rol', 'Administrador')
                      ->orWhere('rol', 'Supervisor')
                      ->orWhere('rol', 'Gerente'); // Ajusta según tus roles
            })
            ->orderBy('name')
            ->get()
            ->map(function($user) {
                // Formatear nombre completo con información adicional
                $nombreCompleto = $user->name;
                
                // Agregar información de empleado si existe
                if ($user->empleado) {
                    $nombreCompleto .= " (Empleado: {$user->empleado})";
                }
                
                // Agregar rol si no es coordinador
                if ($user->rol && $user->rol !== 'Coordinador') {
                    $nombreCompleto .= " - {$user->rol}";
                }
                
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'nombre_completo' => $nombreCompleto,
                    'email' => $user->email,
                    'rol' => $user->rol,
                    'empleado' => $user->empleado
                ];
            });

        Log::info('Lista de coordinadores obtenida:', [
            'count' => $coordinadores->count(),
            'roles' => $coordinadores->pluck('rol')->unique()->values()
        ]);

        return $coordinadores;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $archivosNuevos = [];
        try {
            DB::beginTransaction();
            
            Log::info('=== INICIO CREACIÓN EMPLEADO ===');
            
            // Validar que coordinador_id exista en users si se proporciona
            if ($request->has('coordinador_id') && !empty($request->coordinador_id)) {
                $coordinadorExists = User::where('id', $request->coordinador_id)
                                         ->whereNull('deleted_at')
                                         ->exists();
                
                if (!$coordinadorExists) {
                    throw new \Exception('El coordinador seleccionado no existe o no está activo');
                }
            }
            
            // Obtener datos del request
            $data = $this->prepareData($request);
            
            
            // Crear empleado
            $plantilla = Plantilla::create($data);
            
            // Procesar documentos
            $this->processDocuments($request, $plantilla, $archivosNuevos);
            
            DB::commit();
            $archivosNuevos = [];
            
            Log::info('Empleado creado exitosamente:', ['id' => $plantilla->plantilla_id]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                $plantilla->load([
                    'area', 
                    'puesto', 
                    'documentos', 
                    'tipoOperador', 
                    'tipoLicencia', 
                    'banco', 
                    'tipoCuenta',
                    'coordinador'
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Empleado creado exitosamente',
                    'data' => $plantilla
                ], 201);
            }
            
            return redirect()->route('plantilla.index')
                ->with('success', 'Empleado creado exitosamente');
                
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Storage::disk('local')->delete($archivosNuevos);
            Log::warning('Error de validación al crear empleado', ['campos' => array_keys($e->errors())]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return back()->withErrors($e->errors())->withInput();
            
        } catch (\Exception $e) {
            DB::rollBack();
            Storage::disk('local')->delete($archivosNuevos);
            Log::error('Error al crear empleado', ['tipo' => get_class($e)]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo crear el empleado.'
                ], 500);
            }
            
            return back()->with('error', 'No se pudo crear el empleado.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id, Request $request)
    {
        try {
            Log::info('Mostrando empleado ID: ' . $id);
            
            $plantilla = Plantilla::with([
                'area', 
                'puesto', 
                'documentos',
                'tipoOperador',
                'tipoLicencia',
                'banco',
                'tipoCuenta',
                'coordinador', // Ahora carga la relación con User
                'pais',
                'estadoRel',
                'municipioRel',
                'colonia',
                'localidad',
                'codigoPostal',
                'tipoContrato',
                'tipoJornada',
                'periodicidadPago',
                'regimen'
            ])->find($id);
            
            if (!$plantilla) {
                Log::error('Empleado no encontrado con ID: ' . $id);
                
                if ($request->wantsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Empleado no encontrado'
                    ], 404);
                }
                
                return abort(404, 'Empleado no encontrado');
            }
            
            // Log para depuración
            Log::info('Datos del empleado cargados:', [
                'id' => $plantilla->plantilla_id,
                'banco' => $plantilla->banco?->nombre_corto,
                'tipo_cuenta' => $plantilla->tipoCuenta?->descripcion,
                'area' => $plantilla->area?->nombre,
                'puesto' => $plantilla->puesto?->nombre,
                'coordinador' => $plantilla->coordinador?->name
            ]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'data' => $plantilla,
                    'faltantes_nomina' => Nominas::faltantesEmpleado($plantilla),
                ]);
            }
            
            return view('rh.gestion.plantilla-show', compact('plantilla'));
            
        } catch (\Exception $e) {
            Log::error('Error al mostrar empleado: ' . $e->getMessage());
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al cargar el empleado: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->with('error', 'Error al cargar el empleado: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $archivosNuevos = [];
        try {
            DB::beginTransaction();
            
            Log::info('=== INICIO ACTUALIZACIÓN EMPLEADO ===');
            Log::info('ID recibido: ' . $id);
            
            // Validar que coordinador_id exista en users si se proporciona
            if ($request->has('coordinador_id') && !empty($request->coordinador_id)) {
                $coordinadorExists = User::where('id', $request->coordinador_id)
                                         ->whereNull('deleted_at')
                                         ->exists();
                
                if (!$coordinadorExists) {
                    throw new \Exception('El coordinador seleccionado no existe o no está activo');
                }
            }
            
            if (is_numeric($id)) {
                $id = (int) $id;
            }
            
            $plantilla = Plantilla::lockForUpdate()->find($id);
            
            if (!$plantilla) {
                DB::rollBack();
                Log::error('Empleado no encontrado con ID: ' . $id);
                
                if ($request->wantsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Empleado no encontrado'
                    ], 404);
                }
                
                return back()->with('error', 'Empleado no encontrado');
            }
            
            // Preparar datos
            $data = $this->prepareData($request, $plantilla);
            
            // Actualizar empleado
            $plantilla->update($data);
            
            // Procesar nuevos documentos
            $this->processDocuments($request, $plantilla, $archivosNuevos);
            
            DB::commit();
            $archivosNuevos = [];
            
            Log::info('Empleado actualizado exitosamente');
            
            if ($request->wantsJson() || $request->is('api/*')) {
                $plantilla->load([
                    'area', 
                    'puesto', 
                    'documentos', 
                    'tipoOperador', 
                    'tipoLicencia', 
                    'banco', 
                    'tipoCuenta',
                    'coordinador'
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Empleado actualizado exitosamente',
                    'data' => $plantilla
                ]);
            }
            
            return redirect()->route('plantilla.index')
                ->with('success', 'Empleado actualizado exitosamente');
                
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Storage::disk('local')->delete($archivosNuevos);
            Log::warning('Error de validación al actualizar empleado', ['campos' => array_keys($e->errors())]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return back()->withErrors($e->errors())->withInput();
            
        } catch (\Exception $e) {
            DB::rollBack();
            Storage::disk('local')->delete($archivosNuevos);
            Log::error('Error al actualizar empleado', ['tipo' => get_class($e)]);
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo actualizar el empleado.'
                ], 500);
            }
            
            return back()->with('error', 'No se pudo actualizar el empleado.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id, Request $request)
    {
        $plantilla = Plantilla::findOrFail($id);
        $plantilla->update(['estatus' => 'Baja']);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => 'Empleado dado de baja.']);
        }

        return redirect()->route('plantilla.index')->with('success', 'Empleado dado de baja.');
    }

    private function prepareData(Request $request, ?Plantilla $actual = null): array
    {
        $campos = [
            'nombre', 'apellido_paterno', 'apellido_materno', 'estatus', 'numero_empleado_interno',
            'fecha_ingreso', 'reclutador', 'rfc', 'curp', 'numero_seguro_social', 'alias', 'fecha_nacimiento',
            'correo', 'celular', 'contacto_emergencia', 'numero_emergencia', 'calle', 'num_exterior', 'num_interior',
            'satcat_codigos_postales_codigo_postal', 'satcat_paises_clave', 'estado', 'municipio',
            'satcat_colonias_clave', 'satcat_localidades_clave', 'cat_area_id', 'cat_puesto_id', 'sueldo',
            'coordinador_id', 'operador', 'cat_tipo_operador_id', 'cat_tipo_licencia_id', 'numero_licencia',
            'vencimiento_licencia', 'satcat_nomina_contratos_clave', 'satcat_nomina_jornadas_clave',
            'satcat_nomina_periodicidades_clave', 'satcat_nomina_regimenes_clave', 'cat_bancos_clave',
            'cat_tipo_cuenta_id', 'cuenta', 'propietario', 'cuenta_sucursal', 'dias_vacaciones', 'prima_vacacional',
            'aguinaldo', 'bono_asistencia', 'bono_productividad', 'aplica_asistencia', 'fonacot',
            'pension_alimenticia', 'fecha_baja', 'motivo_baja_id', 'monto_mensual_infonavit', 'monto_diario_infonavit',
        ];
        $data = $request->only($campos);
        $booleanos = ['operador', 'bono_asistencia', 'bono_productividad', 'aplica_asistencia', 'fonacot', 'pension_alimenticia'];
        foreach (array_intersect_key($data, array_flip($booleanos)) as $campo => $valor) {
            $data[$campo] = filter_var($valor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $valor;
        }
        $data = array_map(fn ($valor) => is_string($valor) ? (trim($valor) === '' ? null : trim($valor)) : $valor, $data);

        $reglas = array_fill_keys($campos, 'nullable|string|max:255');
        $numeroEmpleado = Rule::unique('plantillas', 'numero_empleado_interno');
        if ($actual) {
            $numeroEmpleado->ignore($actual->getKey(), 'plantilla_id');
        }
        $reglas = array_replace($reglas, [
            'nombre' => $actual ? 'sometimes|required|string|max:255' : 'required|string|max:255',
            'estatus' => 'sometimes|required|in:1,0,Activo,Inactivo,Vacaciones,Baja',
            'correo' => 'nullable|email|max:255',
            'numero_empleado_interno' => ['nullable', 'string', 'max:50', $numeroEmpleado],
            'cat_area_id' => 'nullable|integer|exists:areas,id',
            'cat_puesto_id' => 'nullable|integer|exists:puestos,id',
            'coordinador_id' => 'nullable|integer|exists:users,id',
            'cat_tipo_operador_id' => 'nullable|integer',
            'cat_tipo_licencia_id' => 'nullable|integer',
            'cat_tipo_cuenta_id' => 'nullable|integer',
            'motivo_baja_id' => 'nullable|integer',
            'rfc' => 'nullable|string|max:20',
            'curp' => 'nullable|string|max:20',
            'satcat_codigos_postales_codigo_postal' => 'nullable|digits:5',
            'satcat_nomina_contratos_clave' => 'nullable|exists:satcat_nomina_contratos,clave',
            'satcat_nomina_jornadas_clave' => 'nullable|exists:satcat_nomina_jornadas,clave',
            'satcat_nomina_periodicidades_clave' => 'nullable|exists:satcat_nomina_periodicidades,clave',
            'satcat_nomina_regimenes_clave' => ['nullable', Rule::in(array_keys(\App\Models\SatcatNominaRegimen::DESCRIPCIONES))],
            'dias_vacaciones' => 'nullable|integer|min:0',
        ]);
        foreach (['fecha_ingreso', 'fecha_nacimiento', 'fecha_baja', 'vencimiento_licencia'] as $campo) {
            $reglas[$campo] = 'nullable|date';
        }
        foreach (['sueldo', 'prima_vacacional', 'aguinaldo', 'monto_mensual_infonavit', 'monto_diario_infonavit'] as $campo) {
            $reglas[$campo] = 'nullable|numeric|min:0|max:99999999.99';
        }
        foreach ($booleanos as $campo) {
            $reglas[$campo] = 'boolean';
        }
        $data = Validator::make($data, $reglas)->validate();

        if (array_key_exists('cat_area_id', $data) || array_key_exists('cat_puesto_id', $data)) {
            $area = array_key_exists('cat_area_id', $data) ? $data['cat_area_id'] : $actual?->cat_area_id;
            $puesto = array_key_exists('cat_puesto_id', $data) ? $data['cat_puesto_id'] : $actual?->cat_puesto_id;
            if ($puesto && !Puesto::whereKey($puesto)->where('area_id', $area)->exists()) {
                throw ValidationException::withMessages(['cat_puesto_id' => 'El puesto debe pertenecer al área seleccionada.']);
            }
        }

        return $data;
    }

    private function consultaListado()
    {
        return Plantilla::query()->leftJoin('areas', 'plantillas.cat_area_id', '=', 'areas.id')
            ->leftJoin('puestos', 'plantillas.cat_puesto_id', '=', 'puestos.id')
            ->leftJoin('users', 'plantillas.coordinador_id', '=', 'users.id')
            ->select([
                'plantillas.plantilla_id', 'plantillas.numero_empleado_interno', 'plantillas.nombre',
                'plantillas.apellido_paterno', 'plantillas.apellido_materno', 'plantillas.estatus', 'plantillas.operador',
                'areas.nombre as area_nombre', 'puestos.nombre as puesto_nombre', 'users.name as coordinador_nombre',
            ])->orderBy('plantillas.nombre')->orderBy('plantillas.plantilla_id');
    }

    private function processDocuments(Request $request, Plantilla $plantilla, array &$archivosNuevos): void
    {
        $documentos = $request->input('documentos', []);
        if (is_string($documentos)) {
            $documentos = json_decode($documentos, true);
        }
        Validator::make(['documentos' => $documentos], [
            'documentos' => 'array|list|max:20',
            'documentos.*.nombre' => 'required|string|max:150|distinct',
            'documentos.*.tieneArchivo' => 'required|boolean',
        ])->validate();

        foreach ($documentos as $indice => $datos) {
            $nombre = trim($datos['nombre']);
            if ($nombre === '') {
                throw ValidationException::withMessages(['documentos' => 'Captura el nombre de cada documento.']);
            }
            $documento = $plantilla->documentos()->firstOrNew(['nombre_documento' => $nombre]);
            if ($datos['tieneArchivo']) {
                $campo = 'documentos_archivo_' . $indice;
                $archivo = $request->validate([$campo => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'])[$campo];
                $this->guardarDocumento($documento, $archivo, $plantilla->getKey(), $archivosNuevos);
            } elseif (!$documento->exists) {
                $documento->fill(['tipo_archivo' => 'pending', 'tamanio' => 0])->save();
            }
        }
    }

    private function guardarDocumento(EmpleadoDocumento $documento, $archivo, int $empleadoId, array &$archivosNuevos): void
    {
        $ruta = $archivo->store('documentos/empleados/' . $empleadoId, 'local');
        if (!$ruta) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo guardar el documento.']);
        }

        $archivosNuevos[] = $ruta;
        $anterior = $documento->archivo;
        $documento->fill(['archivo' => $ruta, 'tipo_archivo' => $archivo->extension(), 'tamanio' => $archivo->getSize()])->save();
        if ($anterior) {
            DB::afterCommit(function () use ($anterior) {
                Storage::disk('local')->delete($anterior);
            });
        }
    }

    /**
     * Get data for grid view with filters
     */
    public function getDataGrid(Request $request)
    {
        try {
            $query = $this->consultaListado();
            
            // Aplicar filtros
            if ($request->has('buscar') && $request->buscar) {
                $query->buscar($request->buscar);
            }
            
            if ($request->has('estatus') && $request->estatus !== '') {
                if ($request->estatus === 'Activo') {
                    $query->whereIn('plantillas.estatus', ['1', 'Activo']);
                } elseif ($request->estatus === 'Inactivo') {
                    $query->whereIn('plantillas.estatus', ['0', 'Inactivo', 'Baja']);
                }
            }
            
            if ($request->has('operador') && $request->operador !== '') {
                $query->where('operador', $request->operador === 'true');
            }
            
            $plantillas = $query->get()->each->append(['nombre_completo', 'estatus_txt']);
            
            return response()->json([
                'success' => true,
                'data' => $plantillas,
                'total' => $plantillas->count(),
                'activos' => $plantillas->whereIn('estatus', ['1', 'Activo'])->count(),
                'inactivos' => $plantillas->whereIn('estatus', ['0', 'Inactivo', 'Baja'])->count(),
                'operadores' => $plantillas->where('operador', true)->count()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error en getDataGrid: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los datos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get puestos by area for dynamic select
     */
    public function getPuestosByArea(Request $request)
    {
        try {
            $areaId = $request->area_id;
            
            Log::info('Obteniendo puestos para área ID: ' . $areaId);
            
            if (!$areaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID de área no proporcionado'
                ], 400);
            }
            
            $puestos = Puesto::where('area_id', $areaId)
                            ->whereNull('deleted_at')
                            ->where('estatus', 'Activo')
                            ->orderBy('nombre')
                            ->get(['id', 'nombre', 'folio']);
            
            Log::info('Puestos encontrados: ' . $puestos->count());
            
            return response()->json([
                'success' => true,
                'data' => $puestos
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error al obtener puestos por área: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar puestos: ' . $e->getMessage()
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
            
            
            $nombreArchivo = 'plantilla_' . date('Y-m-d_His') . '.xlsx';
            
            // Para peticiones API, devolver JSON
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Exportación completada',
                    'download_url' => route('plantilla.export.download', ['buscar' => $buscar])
                ]);
            }
            
            // Para peticiones web, devolver el archivo directamente
            return Excel::download($this->reportePlantilla($buscar), $nombreArchivo);
            
        } catch (\Exception $e) {
            Log::error('Error al exportar plantilla: ' . $e->getMessage());
            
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
     * Download Excel file
     */
    public function downloadExcel(Request $request)
    {
        try {
            $buscar = $request->buscar;
            $nombreArchivo = 'plantilla_' . date('Y-m-d_His') . '.xlsx';
            
            return Excel::download($this->reportePlantilla($buscar), $nombreArchivo);
            
        } catch (\Exception $e) {
            Log::error('Error al descargar Excel: ' . $e->getMessage());
            return back()->with('error', 'Error al descargar: ' . $e->getMessage());
        }
    }
    
    /**
     * Subir archivo físico de documento (endpoint separado)
     */
    private function reportePlantilla(?string $buscar): TablaExport
    {
        $filas = $this->consultaListado()->buscar($buscar)->get()->map(fn ($empleado) => [
            $empleado->numero_empleado_interno,
            $empleado->nombre_completo,
            $empleado->area_nombre,
            $empleado->puesto_nombre,
            $empleado->coordinador_nombre,
            $empleado->estatus_txt,
        ])->all();

        return new TablaExport(['No. interno', 'Nombre', 'Área', 'Puesto', 'Coordinador', 'Estatus'], $filas, 'Plantilla');
    }

    public function subirArchivoDocumento(Request $request, $id)
    {
        $datos = $request->validate([
            'documento_id' => 'required|integer',
            'archivo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $archivosNuevos = [];
        try {
            $documento = DB::transaction(function () use ($datos, $id, &$archivosNuevos) {
                $documento = EmpleadoDocumento::where('plantilla_id', $id)->lockForUpdate()->findOrFail($datos['documento_id']);
                $this->guardarDocumento($documento, $datos['archivo'], (int) $id, $archivosNuevos);
                return $documento;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($archivosNuevos);
            throw $error;
        }

        return response()->json([
            'success' => true,
            'message' => 'Archivo subido correctamente.',
            'data' => ['id' => $documento->id, 'ruta' => url("/api/plantilla/{$id}/documentos/{$documento->id}/descargar")],
        ]);
    }

    /**
     * Obtener documentos de un empleado
     */
    public function getDocumentos($id)
    {
        try {
            $plantilla = Plantilla::find($id);
            
            if (!$plantilla) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empleado no encontrado'
                ], 404);
            }
            
            $documentos = $plantilla->documentos()->get();
            
            return response()->json([
                'success' => true,
                'data' => $documentos,
                'message' => 'Documentos obtenidos correctamente'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error al obtener documentos: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener documentos: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Eliminar un documento
     */
    public function eliminarDocumento($empleadoId, $documentoId)
    {
        $documento = EmpleadoDocumento::where('plantilla_id', $empleadoId)->findOrFail($documentoId);
        $documento->delete();
        if ($documento->archivo) {
            $this->discoDocumento($documento)->delete($documento->archivo);
        }

        return response()->json(['success' => true, 'message' => 'Documento eliminado correctamente.']);
    }

    public function descargarDocumento($empleadoId, $documentoId)
    {
        $documento = EmpleadoDocumento::where('plantilla_id', $empleadoId)->findOrFail($documentoId);
        abort_unless($documento->archivo, 404);
        $disco = $this->discoDocumento($documento);
        abort_unless($disco->exists($documento->archivo), 404);

        return $disco->download($documento->archivo, $documento->nombre_documento . '.' . $documento->tipo_archivo, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function discoDocumento(EmpleadoDocumento $documento)
    {
        $privado = Storage::disk('local');
        return $privado->exists($documento->archivo) ? $privado : Storage::disk('public');
    }
}

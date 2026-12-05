<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\ProyectoEquipo;
use App\Models\ProyectoDocumento;
use App\Models\ProyectoCosto;
use App\Models\ProyectoFlujoEfectivo;
use App\Models\User;
use App\Models\ProyectoPartida;
use App\Models\Facturacion\Contacto;
use App\Services\Notificaciones\Notificador;
use App\Services\Tareas\Tareas;
use App\Support\Giro;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProyectoController extends Controller
{
    /** Tipos de documento del proyecto (los mismos que acepta subirDocumento). */
    public const TIPOS_DOC = [
        'contrato' => 'Contrato',
        'anexos' => 'Anexos técnicos',
        'planos' => 'Planos',
        'presupuesto' => 'Presupuesto / catálogo de conceptos',
        'programa' => 'Programa de obra',
    ];
    public const EXTENSIONES_DOC = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'dwg', 'dxf', 'jpg', 'jpeg', 'png', 'zip', 'rar', 'mpp'];
    public const MAX_DOC_KB = 20480;
    /** Llave del bloqueo de Postgres que serializa la asignación de códigos de proyecto. */
    private const LOCK_CODIGO = 740001;

    /**
     * Muestra la cartera de proyectos (listado)
     */
    public function index(Request $request)
    {
        $query = Proyecto::with(['responsable', 'costos']);
        
        // Filtros
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('prioridad') && $request->prioridad) {
            $query->where('prioridad', $request->prioridad);
        }
        
        if ($request->has('search') && $request->search) {
            $search = '%' . addcslashes($request->search, '%_\\') . '%';
            $query->where(function($q) use ($search) {
                $q->where('nombre', 'ILIKE', $search)
                  ->orWhere('codigo', 'ILIKE', $search)
                  ->orWhere('cliente_nombre', 'ILIKE', $search);
            });
        }
        
        $proyectos = $query->orderBy('created_at', 'desc')->get();
        
        return view('proyectos.gestion.cartera', compact('proyectos'));
    }

    /**
     * Formulario de alta de proyecto
     */
    public function create()
    {
        return view('proyectos.gestion.alta', ['codigo' => $this->generarCodigoProyecto()] + $this->catalogosVista());
    }

    /**
     * Guarda un proyecto nuevo (activo o borrador). Los errores de captura regresan como 422 con el
     * detalle por campo; el código se asigna bajo bloqueo para que dos altas simultáneas no lo repitan.
     */
    public function store(Request $request)
    {
        $status = $request->status === 'borrador' ? 'borrador' : 'activo';
        $this->validarProyecto($request, null, $status);

        $archivos = [];
        try {
            [$proyecto, $avisos] = DB::transaction(function () use ($request, $status, &$archivos) {
                $avisos = [];
                $codigo = $this->asignarCodigo($request->codigo, null, $avisos);
                $cliente = $this->resolverCliente($request, $status, $avisos);

                $datos = $this->prepararDatosProyecto($request) + $cliente;
                $datos['codigo'] = $codigo;
                $datos['status'] = $status;
                $proyecto = Proyecto::create($datos);

                $this->guardarEquipo($proyecto->id, $request->equipo);
                if ($request->filled('costos')) {
                    $this->guardarCostos($proyecto->id, $request->costos);
                }
                // documentos[tipo][]: hasFile() no detecta arreglos anidados, por eso se revisa file() directo
                if ($docs = array_filter((array) $request->file('documentos', []))) {
                    $archivos = $this->guardarDocumentos($proyecto->id, $docs);
                }
                return [$proyecto, $avisos];
            });
        } catch (ValidationException $e) {
            $this->borrarArchivos($archivos);
            throw $e;
        } catch (\Throwable $e) {
            $this->borrarArchivos($archivos);
            Log::error('Error al guardar proyecto: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'No se pudo guardar el proyecto: ' . $e->getMessage()], 500);
        }

        if ($status === 'activo') $this->avisarProyectoCreado($proyecto);
        Tareas::sincronizarLuego('proyectos.*');

        return response()->json($this->respuestaGuardado($proyecto, $status === 'borrador'
            ? 'Borrador guardado. Puedes terminarlo después desde la cartera.'
            : 'Proyecto creado correctamente.', $avisos));
    }

    /**
     * Muestra los detalles de un proyecto
     */
    public function show($id)
    {
        // Validar que el ID sea numérico
        if (!is_numeric($id)) {
            abort(404, 'Proyecto no encontrado');
        }
        
        try {
            $proyecto = Proyecto::with(['responsable', 'equipo', 'documentos', 'costos', 'flujoEfectivo'])
                ->findOrFail($id);
            
            return view('proyectos.show', compact('proyecto'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Proyecto no encontrado');
        }
    }

    /**
     * Muestra el formulario para editar un proyecto
     */
    public function edit($id)
    {
        $proyecto = Proyecto::with(['equipo', 'costos', 'documentos', 'contacto'])->findOrFail($id);
        $codigo = $proyecto->codigo;
        
        // Reutiliza la vista de alta en modo edición: los campos se precargan con estos datos
        // (claves = id de cada campo del formulario) y se guarda con PUT /proyectos/{id}.
        $fecha = fn ($v) => $v ? substr((string) $v, 0, 10) : null;
        $datosEdicion = [
            'id' => $proyecto->id,
            'campos' => [
                'modalidad' => $proyecto->modalidad ?: 'obra_terceros',
                'codigo' => $proyecto->codigo, 'nombre_proyecto' => $proyecto->nombre,
                'tipo_proyecto' => $proyecto->tipo_proyecto, 'categoria' => $proyecto->categoria,
                'prioridad' => $proyecto->prioridad, 'ubicacion' => $proyecto->ubicacion,
                'direccion' => $proyecto->direccion, 'fecha_inicio' => $fecha($proyecto->fecha_inicio),
                'fecha_fin' => $fecha($proyecto->fecha_fin), 'descripcion' => $proyecto->descripcion,
                'estado_inicial' => $proyecto->estado, 'moneda' => $proyecto->moneda,
                'tipo_cambio' => $proyecto->tipo_cambio, 'unidad_negocio_id' => $proyecto->unidad_negocio_id,
                'contacto_id' => $proyecto->contacto_id, 'cliente_nombre' => $proyecto->cliente_nombre,
                'cliente_rfc' => $proyecto->cliente_rfc, 'cliente_email' => $proyecto->cliente_email,
                'cliente_telefono' => $proyecto->cliente_telefono, 'cliente_contacto' => $proyecto->cliente_contacto,
                'cliente_cargo' => $proyecto->cliente_cargo, 'cliente_regimen_fiscal' => $proyecto->cliente_regimen_fiscal,
                'cliente_uso_cfdi' => $proyecto->cliente_uso_cfdi, 'cliente_forma_pago' => $proyecto->cliente_forma_pago,
                'cliente_metodo_pago' => $proyecto->cliente_metodo_pago, 'cliente_direccion' => $proyecto->cliente_direccion,
                'numero_contrato' => $proyecto->numero_contrato,
                'fecha_firma' => $fecha($proyecto->fecha_firma), 'tipo_contrato' => $proyecto->tipo_contrato,
                'forma_pago' => $proyecto->forma_pago, 'plazo_pago' => $proyecto->plazo_pago,
                'responsable' => $proyecto->responsable_id, 'cargo_responsable' => $proyecto->cargo_responsable,
                'email_responsable' => $proyecto->email_responsable, 'presupuesto_total' => $proyecto->presupuesto_total,
                'anticipo' => $proyecto->anticipo, 'margen' => $proyecto->margen, 'fondo_reserva' => $proyecto->fondo_reserva,
            ],
            'status' => $proyecto->status,
            'contacto' => $proyecto->contacto ? ['contacto_id' => $proyecto->contacto->contacto_id,
                'razon_social' => $proyecto->contacto->razon_social, 'rfc' => $proyecto->contacto->rfc] : null,
            'equipo' => $proyecto->equipo->map(fn ($m) => [
                'user_id' => $m->user_id, 'nombre' => $m->nombre, 'rol' => $m->rol,
                'departamento' => $m->departamento, 'dedicacion' => $m->dedicacion,
            ])->values(),
            'costos' => [
                'materiales' => $proyecto->costos->materiales ?? null, 'mano_obra' => $proyecto->costos->mano_obra ?? null,
                'maquinaria' => $proyecto->costos->maquinaria ?? null, 'gastos_indirectos' => $proyecto->costos->gastos_indirectos ?? null,
            ],
            'documentos' => $proyecto->documentos->map(fn ($d) => [
                'id' => $d->id, 'tipo' => $d->tipo, 'nombre' => $d->nombre_original, 'tamano' => $d->{'tamaño'},
                'url' => route('proyectos.descargar-documento', $d->id),
            ])->values(),
        ];

        $incluir = array_filter(array_merge([$proyecto->responsable_id], $proyecto->equipo->pluck('user_id')->all()));
        return view('proyectos.gestion.alta', compact('proyecto', 'codigo', 'datosEdicion') + $this->catalogosVista($incluir, $proyecto->modalidad));
    }

    /**
     * Actualiza un proyecto existente. Un borrador puede activarse aquí; un proyecto activo no vuelve a borrador.
     */
    public function update(Request $request, $id)
    {
        $proyecto = Proyecto::findOrFail($id);
        $eraBorrador = $proyecto->status === 'borrador';
        $status = $request->status === 'borrador' && $eraBorrador ? 'borrador'
            : ($eraBorrador || $proyecto->status === 'activo' ? 'activo' : $proyecto->status);
        $this->validarProyecto($request, $proyecto->id, $status === 'borrador' ? 'borrador' : 'activo');

        $archivos = [];
        try {
            $avisos = DB::transaction(function () use ($request, $proyecto, $status, &$archivos) {
                $avisos = [];
                $codigo = $this->asignarCodigo($request->codigo, $proyecto, $avisos);
                $cliente = $this->resolverCliente($request, $status === 'borrador' ? 'borrador' : 'activo', $avisos);

                $datos = $this->prepararDatosProyecto($request) + $cliente;
                unset($datos['created_by']);
                $datos['codigo'] = $codigo;
                $datos['status'] = $status;
                $proyecto->update($datos);

                ProyectoEquipo::where('proyecto_id', $proyecto->id)->delete();
                $this->guardarEquipo($proyecto->id, $request->equipo);

                if ($request->filled('costos')) {
                    ProyectoCosto::updateOrCreate(['proyecto_id' => $proyecto->id], $this->prepararDatosCostos($request));
                }
                // documentos[tipo][]: hasFile() no detecta arreglos anidados, por eso se revisa file() directo
                if ($docs = array_filter((array) $request->file('documentos', []))) {
                    $archivos = $this->guardarDocumentos($proyecto->id, $docs);
                }
                return $avisos;
            });
        } catch (ValidationException $e) {
            $this->borrarArchivos($archivos);
            throw $e;
        } catch (\Throwable $e) {
            $this->borrarArchivos($archivos);
            Log::error('Error al actualizar proyecto: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'No se pudo actualizar el proyecto: ' . $e->getMessage()], 500);
        }

        $proyecto->refresh();
        if ($eraBorrador && $status === 'activo') $this->avisarProyectoCreado($proyecto);
        Tareas::sincronizarLuego('proyectos.*');

        return response()->json($this->respuestaGuardado($proyecto, $eraBorrador && $status === 'activo'
            ? 'Proyecto activado correctamente.'
            : ($status === 'borrador' ? 'Borrador actualizado.' : 'Proyecto actualizado correctamente.'), $avisos));
    }

    /**
     * Elimina un proyecto
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            
            $proyecto = Proyecto::findOrFail($id);
            
            // Eliminar documentos físicos
            $documentos = ProyectoDocumento::where('proyecto_id', $id)->get();
            foreach ($documentos as $doc) {
                if (Storage::disk('public')->exists($doc->ruta)) {
                    Storage::disk('public')->delete($doc->ruta);
                }
            }
            
            // Eliminar registros relacionados
            ProyectoEquipo::where('proyecto_id', $id)->delete();
            ProyectoDocumento::where('proyecto_id', $id)->delete();
            ProyectoCosto::where('proyecto_id', $id)->delete();
            ProyectoFlujoEfectivo::where('proyecto_id', $id)->delete();
            
            // Eliminar proyecto
            $proyecto->delete();
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Proyecto eliminado correctamente'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al eliminar proyecto: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el proyecto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Busca clientes en el catálogo de contactos (razón social, nombre comercial o RFC).
     */
    public function buscarCliente(Request $request)
    {
        $termino = trim((string) $request->get('q'));
        if (mb_strlen($termino) < 2) {
            return response()->json([]);
        }
        $like = '%' . addcslashes($termino, '%_\\') . '%';

        $clientes = Contacto::where('tipo', 'cliente')->where('estatus', true)
            ->where(fn ($q) => $q->where('razon_social', 'ILIKE', $like)
                ->orWhere('nombre_comercial', 'ILIKE', $like)
                ->orWhere('rfc', 'ILIKE', $like))
            ->orderBy('razon_social')->limit(10)->get();

        return response()->json($clientes->map(function ($c) {
            // Persona de contacto: la del último proyecto de este cliente, si hay
            $ultimo = Proyecto::where('contacto_id', $c->contacto_id)->latest('id')->first(['cliente_contacto', 'cliente_cargo']);
            $direccion = trim(implode(', ', array_filter([
                trim(($c->calle ?? '') . ' ' . ($c->num_exterior ?? '') . ($c->num_interior ? ' int. ' . $c->num_interior : '')),
                $c->colonia, $c->codigo_postal ? 'CP ' . $c->codigo_postal : null, $c->municipio, $c->estado,
            ])));
            return [
                'contacto_id' => $c->contacto_id,
                'razon_social' => $c->razon_social,
                'nombre_comercial' => $c->nombre_comercial,
                'rfc' => $c->rfc,
                'email' => $c->email_facturacion,
                'telefono' => $c->telefono,
                'regimen_fiscal' => $c->satcat_regimen_fiscal_clave,
                'uso_cfdi' => $c->satcat_uso_cfdi_clave,
                'forma_pago' => $c->satcat_formas_pago_clave,
                'metodo_pago' => $c->satcat_metodos_pago_clave,
                'direccion' => $direccion,
                'dias_credito' => $c->dias_credito,
                'contacto' => $ultimo->cliente_contacto ?? null,
                'cargo' => $ultimo->cliente_cargo ?? null,
                'proyectos' => Proyecto::where('contacto_id', $c->contacto_id)->count(),
            ];
        }));
    }

    /**
     * Sube un documento al proyecto
     */
    public function subirDocumento(Request $request, $proyecto_id)
    {
        try {
            $request->validate([
                'archivo' => 'required|file|max:' . self::MAX_DOC_KB,
                'tipo' => 'required|string|in:' . implode(',', array_keys(self::TIPOS_DOC)),
            ]);
            Proyecto::findOrFail($proyecto_id);
            $rutas = $this->guardarDocumentos($proyecto_id, [$request->tipo => [$request->file('archivo')]]);
            Tareas::sincronizarLuego('proyectos.subir_contrato');

            return response()->json([
                'success' => true,
                'message' => 'Documento subido correctamente',
                'documento' => ProyectoDocumento::where('ruta', $rutas[0])->first(),
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error al subir documento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al subir el documento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Descarga un documento del proyecto
     */
    public function descargarDocumento($id)
    {
        try {
            $documento = ProyectoDocumento::findOrFail($id);
            
            if (!Storage::disk('public')->exists($documento->ruta)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El archivo no existe'
                ], 404);
            }
            
            return Storage::disk('public')->download($documento->ruta, $documento->nombre_original);
            
        } catch (\Exception $e) {
            Log::error('Error al descargar documento: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar el documento'
            ], 500);
        }
    }

    /**
     * Elimina un documento del proyecto
     */
    public function eliminarDocumento($id)
    {
        try {
            $documento = ProyectoDocumento::findOrFail($id);
            
            // Eliminar archivo físico
            if (Storage::disk('public')->exists($documento->ruta)) {
                Storage::disk('public')->delete($documento->ruta);
            }
            
            // Eliminar registro
            $documento->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Documento eliminado correctamente'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error al eliminar documento: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el documento'
            ], 500);
        }
    }

    /**
     * Muestra el dashboard de proyectos
     */
    public function dashboard()
    {
        $totalProyectos = Proyecto::count();
        $proyectosActivos = Proyecto::where('status', 'activo')->count();
        $proyectosBorrador = Proyecto::where('status', 'borrador')->count();
        $proyectosCancelados = Proyecto::where('status', 'cancelado')->count();
        
        $presupuestoTotal = Proyecto::sum('presupuesto_total');
        $presupuestoActivo = Proyecto::where('status', 'activo')->sum('presupuesto_total');
        
        $proyectosPorPrioridad = Proyecto::select('prioridad', DB::raw('count(*) as total'))
            ->groupBy('prioridad')
            ->get();
        
        return view('proyectos.dashboard', compact(
            'totalProyectos', 'proyectosActivos', 'proyectosBorrador', 
            'proyectosCancelados', 'presupuestoTotal', 'presupuestoActivo',
            'proyectosPorPrioridad'
        ));
    }

    /**
     * Siguiente código PRO-AAAA-NNN: el consecutivo más alto del año (incluidos los proyectos
     * eliminados, para no repetir un código ya usado) más uno.
     */
    private function generarCodigoProyecto()
    {
        $prefijo = 'PRO-' . now()->year . '-';
        $max = Proyecto::withTrashed()->where('codigo', 'like', $prefijo . '%')->pluck('codigo')
            ->map(fn ($c) => preg_match('/^\d+$/', substr($c, strlen($prefijo))) ? (int) substr($c, strlen($prefijo)) : 0)
            ->max() ?? 0;

        return $prefijo . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Código definitivo, ya dentro de la transacción y con bloqueo. Si el sugerido (PRO-AAAA-NNN) lo tomó
     * otra alta mientras se capturaba, se asigna el siguiente libre y se avisa; un código escrito a mano
     * que ya existe es un error de captura.
     */
    private function asignarCodigo($codigo, ?Proyecto $actual, array &$avisos): string
    {
        DB::select('select pg_advisory_xact_lock(?)', [self::LOCK_CODIGO]);
        $codigo = trim((string) $codigo);
        if ($actual && ($codigo === '' || $codigo === $actual->codigo)) return $actual->codigo;

        $ocupado = $codigo !== '' && Proyecto::withTrashed()->where('codigo', $codigo)
            ->when($actual, fn ($q) => $q->where('id', '!=', $actual->id))->exists();
        if ($codigo === '' || ($ocupado && preg_match('/^PRO-\d{4}-\d+$/', $codigo) && !$actual)) {
            $nuevo = $this->generarCodigoProyecto();
            if ($codigo !== '') $avisos[] = "El código $codigo ya se había usado; se asignó $nuevo.";
            return $nuevo;
        }
        if ($ocupado) {
            throw ValidationException::withMessages(['codigo' => "Ya existe un proyecto con el código $codigo."]);
        }
        return $codigo;
    }

    /**
     * Valida los datos del proyecto. Un borrador solo necesita nombre; un proyecto activo necesita lo
     * que usan Presupuesto, Facturación y los estados de resultados (cliente fiscal, unidad de negocio…).
     */
    private function validarProyecto(Request $request, $id = null, string $status = 'activo')
    {
        $req = $status === 'borrador' ? 'nullable' : 'required';
        // Proyecto propio (desarrollo o remate): el cliente es la propia empresa y no hay contrato de obra
        $reqCliente = $status === 'borrador' || Giro::esPropio($request->modalidad) ? 'nullable' : 'required';
        $rules = [
            'codigo' => 'nullable|string|max:50',
            'modalidad' => 'nullable|in:' . implode(',', array_keys(Giro::MODALIDADES)),
            'nombre_proyecto' => 'required|string|max:255',
            'tipo_proyecto' => "$req|string|max:100",
            'categoria' => 'nullable|string|max:100',
            'prioridad' => "$req|in:alta,media,baja",
            'unidad_negocio_id' => "$req|integer|exists:cat_unidades_negocio,cat_unidad_negocio_id",
            'ubicacion' => "$req|string|max:255",
            'direccion' => 'nullable|string',
            'fecha_inicio' => "$req|date",
            'fecha_fin' => "$req|date" . ($request->filled('fecha_inicio') ? '|after_or_equal:fecha_inicio' : ''),
            'descripcion' => 'nullable|string',
            'estado_inicial' => 'nullable|in:activo,en_curso,pendiente,en_espera',
            'moneda' => 'nullable|string|size:3',
            'tipo_cambio' => 'nullable|numeric|min:0',
            'contacto_id' => 'nullable|integer|exists:contactos,contacto_id',
            'cliente_nombre' => "$reqCliente|string|max:255",
            'cliente_rfc' => ["$reqCliente", 'string', 'max:13', 'regex:/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/iu'],
            'cliente_email' => 'nullable|email|max:255',
            'cliente_telefono' => 'nullable|string|max:50',
            'cliente_contacto' => 'nullable|string|max:255',
            'cliente_cargo' => 'nullable|string|max:255',
            'cliente_regimen_fiscal' => "$reqCliente|string|max:10",
            'cliente_uso_cfdi' => "$reqCliente|string|max:10",
            'cliente_forma_pago' => 'nullable|string|max:10',
            'cliente_metodo_pago' => 'nullable|in:PUE,PPD',
            'cliente_direccion' => 'nullable|string|max:500',
            'numero_contrato' => "$reqCliente|string|max:100",
            'fecha_firma' => 'nullable|date',
            'tipo_contrato' => 'nullable|string|max:100',
            'forma_pago' => 'nullable|string|max:100',
            'plazo_pago' => 'nullable|integer|min:0',
            'responsable' => "$req|integer|exists:users,id",
            'presupuesto_total' => "$req|numeric|" . ($status === 'borrador' ? 'min:0' : 'gt:0'),
            'anticipo' => 'nullable|numeric|min:0|max:100',
            'margen' => 'nullable|numeric|min:0|max:100',
            'fondo_reserva' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:borrador,activo,cancelado',
            'documentos' => 'nullable|array',
            'documentos.*' => 'array',
            'documentos.*.*' => 'file|max:' . self::MAX_DOC_KB,
        ];
        $mensajes = [
            'required' => 'Falta capturar :attribute.',
            'date' => ':attribute no es una fecha válida.',
            'after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'numeric' => ':attribute debe ser un número.',
            'integer' => ':attribute debe ser un número entero.',
            'gt' => ':attribute debe ser mayor a 0.',
            'min' => ':attribute no puede ser menor a :min.',
            'max.numeric' => ':attribute no puede ser mayor a :max.',
            'max.string' => ':attribute admite máximo :max caracteres.',
            'max.file' => 'El archivo excede el tamaño máximo de ' . (self::MAX_DOC_KB / 1024) . ' MB.',
            'email' => 'El correo del cliente no es válido.',
            'exists' => ':attribute no es válido.',
            'in' => ':attribute no es válido.',
            'size' => ':attribute debe tener :size caracteres.',
            'file' => 'Uno de los documentos no se pudo subir.',
            'cliente_rfc.regex' => 'El RFC del cliente no tiene un formato válido (12 o 13 caracteres, p. ej. ABC010101AB1).',
        ];
        $nombres = [
            'nombre_proyecto' => 'el nombre del proyecto', 'tipo_proyecto' => 'el tipo de proyecto', 'prioridad' => 'la prioridad',
            'unidad_negocio_id' => 'la unidad de negocio', 'ubicacion' => 'la ubicación', 'fecha_inicio' => 'la fecha de inicio',
            'fecha_fin' => 'la fecha de fin', 'cliente_nombre' => 'el nombre del cliente', 'cliente_rfc' => 'el RFC del cliente',
            'cliente_regimen_fiscal' => 'el régimen fiscal del cliente', 'cliente_uso_cfdi' => 'el uso de CFDI',
            'cliente_metodo_pago' => 'el método de pago', 'numero_contrato' => 'el número de contrato',
            'responsable' => 'el responsable', 'presupuesto_total' => 'el presupuesto total', 'anticipo' => 'el anticipo',
            'margen' => 'el margen', 'fondo_reserva' => 'el fondo de reserva', 'tipo_cambio' => 'el tipo de cambio',
            'plazo_pago' => 'el plazo de pago', 'modalidad' => 'la modalidad', 'moneda' => 'la moneda', 'contacto_id' => 'el cliente seleccionado',
        ];
        $datos = $request->validate($rules, $mensajes, $nombres);

        // Extensiones permitidas por tipo de documento
        foreach ((array) $request->file('documentos', []) as $tipo => $archivos) {
            if (!isset(self::TIPOS_DOC[$tipo])) {
                throw ValidationException::withMessages(['documentos' => "Tipo de documento no válido: $tipo."]);
            }
            foreach ((array) $archivos as $a) {
                $ext = strtolower($a->getClientOriginalExtension());
                if (!in_array($ext, self::EXTENSIONES_DOC, true)) {
                    throw ValidationException::withMessages(['documentos' => "El archivo {$a->getClientOriginalName()} no es de un tipo permitido."]);
                }
            }
        }
        return $datos;
    }

    /**
     * Prepara los datos del proyecto para guardar
     */
    private function prepararDatosProyecto(Request $request)
    {
        $responsable = $request->responsable ? User::find($request->responsable) : null;
        $num = fn ($v, $def = 0) => $v === null || $v === '' ? $def : $v;
        // En un proyecto propio sin cliente capturado, el cliente es la propia empresa
        $modalidad = $request->modalidad ?: 'obra_terceros';
        $empresa = Giro::esPropio($modalidad) && !$request->filled('cliente_nombre')
            ? DB::table('company_info')->first(['razon_social', 'rfc']) : null;
        return [
            'modalidad' => $modalidad,
            'codigo' => $request->codigo,
            'nombre' => $request->nombre_proyecto,
            'tipo_proyecto' => $request->tipo_proyecto,
            'categoria' => $request->categoria,
            'prioridad' => $request->prioridad ?: 'media',
            'unidad_negocio_id' => $request->unidad_negocio_id ?: null,
            'ubicacion' => $request->ubicacion,
            'direccion' => $request->direccion,
            'fecha_inicio' => $request->fecha_inicio ?: null,
            'fecha_fin' => $request->fecha_fin ?: null,
            'descripcion' => $request->descripcion,
            'estado' => $request->estado_inicial ?: 'pendiente',
            'moneda' => $request->moneda ?: 'MXN',
            'tipo_cambio' => $num($request->tipo_cambio, 1),
            'cliente_nombre' => $empresa ? $empresa->razon_social : $request->cliente_nombre,
            'cliente_rfc' => $empresa ? $empresa->rfc : ($request->cliente_rfc ? mb_strtoupper(trim($request->cliente_rfc)) : null),
            'cliente_email' => $request->cliente_email,
            'cliente_telefono' => $request->cliente_telefono,
            'cliente_contacto' => $request->cliente_contacto,
            'cliente_cargo' => $request->cliente_cargo,
            'cliente_regimen_fiscal' => $request->cliente_regimen_fiscal,
            'cliente_uso_cfdi' => $request->cliente_uso_cfdi,
            'cliente_forma_pago' => $request->cliente_forma_pago,
            'cliente_metodo_pago' => $request->cliente_metodo_pago,
            'cliente_direccion' => $request->cliente_direccion,
            'numero_contrato' => $request->numero_contrato,
            'fecha_firma' => $request->fecha_firma ?: null,
            'tipo_contrato' => $request->tipo_contrato,
            'forma_pago' => $request->forma_pago,
            'plazo_pago' => $request->plazo_pago ?: null,
            'responsable_id' => $responsable?->id,
            // Cargo y correo se toman del usuario, no de lo que mande el formulario
            'cargo_responsable' => $responsable ? ($responsable->rol ?: $request->cargo_responsable) : null,
            'email_responsable' => $responsable?->email,
            'presupuesto_total' => $num($request->presupuesto_total),
            'anticipo' => $num($request->anticipo),
            'margen' => $num($request->margen),
            'fondo_reserva' => $num($request->fondo_reserva),
            'status' => $request->status ?? 'activo',
            'created_by' => auth()->id()
        ];
    }

    /**
     * Liga el proyecto al catálogo de contactos. Con cliente elegido se usa ese contacto; en un proyecto
     * activo con cliente nuevo se busca por RFC (salvo los RFC genéricos) y, si no existe, se da de alta,
     * para que Facturación y Cuentas por cobrar lo encuentren.
     */
    private function resolverCliente(Request $request, string $status, array &$avisos): array
    {
        if ($request->filled('contacto_id')) {
            return ['contacto_id' => (int) $request->contacto_id];
        }
        $rfc = mb_strtoupper(trim((string) $request->cliente_rfc));
        if ($status === 'borrador' || $rfc === '' || !$request->filled('cliente_nombre') || Giro::esPropio($request->modalidad)) {
            return ['contacto_id' => null];
        }

        $genericos = ['XAXX010101000', 'XEXX010101000'];
        $existente = Contacto::where('tipo', 'cliente')->whereRaw('upper(rfc) = ?', [$rfc])
            ->when(in_array($rfc, $genericos, true), fn ($q) => $q->whereRaw('upper(razon_social) = ?', [mb_strtoupper(trim($request->cliente_nombre))]))
            ->first();
        if ($existente) {
            $avisos[] = "Se ligó al cliente {$existente->razon_social} que ya estaba en el catálogo (mismo RFC).";
            return ['contacto_id' => $existente->contacto_id];
        }

        $nuevo = Contacto::create([
            'razon_social' => trim($request->cliente_nombre),
            'nombre_comercial' => trim($request->cliente_nombre),
            'rfc' => $rfc,
            'email_facturacion' => $request->cliente_email,
            'telefono' => $request->cliente_telefono,
            'satcat_regimen_fiscal_clave' => $request->cliente_regimen_fiscal,
            'satcat_uso_cfdi_clave' => $request->cliente_uso_cfdi,
            'satcat_formas_pago_clave' => $request->cliente_forma_pago,
            'satcat_metodos_pago_clave' => $request->cliente_metodo_pago,
            'calle' => $request->cliente_direccion ? mb_substr($request->cliente_direccion, 0, 250) : null,
            'pais' => 'MEX',
            'tipo' => 'cliente',
            'dias_credito' => (int) ($request->plazo_pago ?: 0),
            'limite_credito' => 0,
            'estatus' => true,
        ]);
        $avisos[] = "Se dio de alta al cliente {$nuevo->razon_social} en el catálogo de contactos.";
        return ['contacto_id' => $nuevo->contacto_id];
    }

    /** Aviso "proyecto.creado" al responsable, al equipo y a los roles de la regla. */
    private function avisarProyectoCreado(Proyecto $p): void
    {
        $involucrados = array_merge([$p->responsable_id], ProyectoEquipo::where('proyecto_id', $p->id)->pluck('user_id')->all());
        Notificador::disparar('proyecto.creado', [
            'vars' => [
                'codigo' => $p->codigo, 'proyecto' => $p->nombre, 'cliente' => $p->cliente_nombre ?: '—',
                'responsable' => $p->responsable_id ? (User::where('id', $p->responsable_id)->value('name') ?? '—') : '—',
                'inicio' => Notificador::fecha($p->fecha_inicio), 'fin' => Notificador::fecha($p->fecha_fin),
                'presupuesto' => Notificador::dinero($p->presupuesto_total),
            ],
            'url' => "/proyectos/{$p->id}/edit",
            'involucrados' => array_values(array_filter($involucrados)),
            'clave' => "proyecto.creado:{$p->id}",
        ]);
    }

    private function respuestaGuardado(Proyecto $p, string $mensaje, array $avisos): array
    {
        $pendientes = [];
        if ($p->status === 'borrador') {
            $pendientes[] = 'Completar los datos y activar el proyecto.';
        } else {
            if (!ProyectoPartida::where('proyecto_id', $p->id)->exists()) $pendientes[] = 'Capturar el presupuesto por partidas.';
            if (!Giro::esPropio($p->modalidad) && !ProyectoDocumento::where('proyecto_id', $p->id)->where('tipo', 'contrato')->exists()) $pendientes[] = 'Subir el contrato firmado.';
        }
        return [
            'success' => true,
            'message' => $mensaje,
            'avisos' => $avisos,
            'pendientes' => $pendientes,
            'proyecto_id' => $p->id,
            'proyecto_codigo' => $p->codigo,
            'proyecto_nombre' => $p->nombre,
            'status' => $p->status,
            'urls' => [
                'editar' => route('proyectos.edit', $p->id),
                'presupuesto' => route('proyectos.presupuesto_proyecto') . '?proyecto=' . $p->id,
                'cartera' => route('proyectos.cartera'),
                'alta' => route('proyectos.alta'),
            ],
        ];
    }

    /** Catálogos del formulario. $incluir: usuarios inactivos que ya están en el proyecto (para no perderlos al editar). */
    private function catalogosVista(array $incluir = [], ?string $modalidad = null): array
    {
        $empresa = DB::table('company_info')->first(['razon_social', 'rfc']);
        $usuarios = User::whereNull('deleted_at')
            ->where(fn ($q) => $q->where('estatus', 'Activo')->when($incluir, fn ($q2) => $q2->orWhereIn('id', $incluir)))
            ->orderBy('name')->get(['id', 'name', 'email', 'rol', 'estatus']);

        return [
            'modalidades' => Giro::modalidades($modalidad),
            'empresa' => ['razon_social' => $empresa->razon_social ?? config('app.name'), 'rfc' => $empresa->rfc ?? null],
            'usuarios' => $usuarios,
            'unidades' => DB::table('cat_unidades_negocio')->where('activo', true)->where('borrado_logico', false)
                ->whereNull('deleted_at')->orderBy('descripcion')->get(['cat_unidad_negocio_id as id', 'descripcion', 'clave']),
            'tiposDocumento' => self::TIPOS_DOC,
            'maxDocMb' => self::MAX_DOC_KB / 1024,
            'regimenes' => [
                '601' => 'General de Ley Personas Morales', '603' => 'Personas Morales con Fines no Lucrativos',
                '605' => 'Sueldos y Salarios', '606' => 'Arrendamiento', '612' => 'Personas Físicas con Actividades Empresariales y Profesionales',
                '616' => 'Sin obligaciones fiscales', '620' => 'Sociedades Cooperativas de Producción', '621' => 'Incorporación Fiscal',
                '622' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras', '623' => 'Opcional para Grupos de Sociedades',
                '624' => 'Coordinados', '626' => 'Régimen Simplificado de Confianza',
            ],
            'usosCfdi' => [
                'G01' => 'Adquisición de mercancías', 'G03' => 'Gastos en general', 'I01' => 'Construcciones',
                'I03' => 'Equipo de transporte', 'I08' => 'Otra maquinaria y equipo', 'P01' => 'Por definir', 'S01' => 'Sin efectos fiscales',
                'CP01' => 'Pagos',
            ],
            'formasPagoSat' => [
                '01' => 'Efectivo', '02' => 'Cheque nominativo', '03' => 'Transferencia electrónica', '04' => 'Tarjeta de crédito',
                '28' => 'Tarjeta de débito', '17' => 'Compensación', '99' => 'Por definir',
            ],
        ];
    }

    /**
     * Guarda el equipo del proyecto. Cada miembro puede ser un usuario del sistema (user_id) o una
     * persona externa capturada por nombre.
     */
    private function guardarEquipo($proyectoId, $equipoJson)
    {
        $equipo = is_string($equipoJson) ? json_decode($equipoJson, true) : $equipoJson;
        if (!is_array($equipo)) return;

        $usuarios = User::whereIn('id', array_filter(array_column($equipo, 'user_id')))->pluck('name', 'id');
        foreach ($equipo as $miembro) {
            $userId = !empty($miembro['user_id']) && isset($usuarios[$miembro['user_id']]) ? (int) $miembro['user_id'] : null;
            $nombre = $userId ? $usuarios[$userId] : trim((string) ($miembro['nombre'] ?? ''));
            $rol = trim((string) ($miembro['rol'] ?? ''));
            if ($nombre === '' || $rol === '') continue;
            ProyectoEquipo::create([
                'proyecto_id' => $proyectoId,
                'user_id' => $userId,
                'nombre' => mb_substr($nombre, 0, 255),
                'rol' => mb_substr($rol, 0, 255),
                'departamento' => trim((string) ($miembro['departamento'] ?? '')) ?: 'General',
                'dedicacion' => max(1, min(100, (int) ($miembro['dedicacion'] ?? 100))),
            ]);
        }
    }

    /**
     * Guarda los costos del proyecto
     */
    private function guardarCostos($proyectoId, $costosJson)
    {
        $costos = is_string($costosJson) ? json_decode($costosJson, true) : $costosJson;
        
        if (is_array($costos)) {
            ProyectoCosto::create([
                'proyecto_id' => $proyectoId,
                'materiales' => $costos['materiales'] ?? 0,
                'mano_obra' => $costos['mano_obra'] ?? 0,
                'maquinaria' => $costos['maquinaria'] ?? 0,
                'gastos_indirectos' => $costos['gastos_indirectos'] ?? 0
            ]);
        }
    }

    /**
     * Prepara los datos de costos
     */
    private function prepararDatosCostos(Request $request)
    {
        $costos = [];
        
        if ($request->has('costos')) {
            $costosData = is_string($request->costos) ? json_decode($request->costos, true) : $request->costos;
            $costos = [
                'materiales' => $costosData['materiales'] ?? 0,
                'mano_obra' => $costosData['mano_obra'] ?? 0,
                'maquinaria' => $costosData['maquinaria'] ?? 0,
                'gastos_indirectos' => $costosData['gastos_indirectos'] ?? 0
            ];
        }
        
        return $costos;
    }

    /**
     * Guarda los documentos del proyecto. Regresa las rutas guardadas (para borrarlas si la operación falla).
     */
    private function guardarDocumentos($proyectoId, $documentos): array
    {
        $rutas = [];
        foreach ($documentos as $tipo => $archivos) {
            foreach ((is_array($archivos) ? $archivos : [$archivos]) as $archivo) {
                $extension = strtolower($archivo->getClientOriginalExtension());
                $ruta = $archivo->storeAs("proyectos/{$proyectoId}/documentos", time() . '_' . uniqid() . '.' . $extension, 'public');
                $rutas[] = $ruta;

                ProyectoDocumento::create([
                    'proyecto_id' => $proyectoId,
                    'tipo' => $tipo,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'ruta' => $ruta,
                    'mime_type' => $archivo->getMimeType(),
                    'tamaño' => $archivo->getSize()
                ]);
            }
        }
        return $rutas;
    }

    private function borrarArchivos(array $rutas): void
    {
        foreach ($rutas as $r) {
            try { Storage::disk('public')->delete($r); } catch (\Throwable $e) {}
        }
    }

    /**
     * Obtiene datos para edición (AJAX)
     */
    public function editData($id)
    {
        $proyecto = Proyecto::findOrFail($id);
        return response()->json([
            'success' => true,
            'proyecto' => $proyecto
        ]);
    }

    /**
     * Obtiene detalle del proyecto (AJAX)
     */
    public function getDetalle($id)
    {
        $proyecto = Proyecto::with(['responsable', 'equipo', 'costos'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'proyecto' => $proyecto
        ]);
    }
}
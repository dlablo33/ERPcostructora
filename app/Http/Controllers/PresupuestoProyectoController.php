<?php
// app/Http/Controllers/PresupuestoProyectoController.php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\GrupoPresupuesto;
use App\Models\ProyectoPartida;
use App\Models\EstimacionesPartida;
use App\Models\MovimientoBancario;
use App\Models\CategoriaGasto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class PresupuestoProyectoController extends Controller
{
    /**
     * Catálogo de unidades disponibles (Ticket #3)
     */
    const UNIDADES = [
        'm'   => 'Metro (m)',
        'm2'  => 'Metro cuadrado (m²)',
        'm3'  => 'Metro cúbico (m³)',
        'ml'  => 'Metro lineal (ml)',
        'kg'  => 'Kilogramo (kg)',
        'ton' => 'Tonelada (ton)',
        'pza' => 'Pieza (pza)',
        'lote'=> 'Lote',
        'juego'=>'Juego',
        'global'=>'Global',
        'día' => 'Día',
        'hora'=> 'Hora',
        'mes' => 'Mes',
        'servicio' => 'Servicio',
        'viaje'    => 'Viaje',
        'saco'     => 'Saco',
        'cubeta'   => 'Cubeta',
        'rollo'    => 'Rollo',
        'caja'     => 'Caja',
        'paquete'  => 'Paquete',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    private function partidasDelProyecto(Proyecto $proyecto)
    {
        return ProyectoPartida::where('proyecto_id', $proyecto->id)
            ->where('activa', true)
            ->with(['ultimaEstimacion', 'grupoPresupuesto.padre.padre'])
            ->withSum('estimaciones as total_cantidad_ejecutada', 'cantidad_ejecutada')
            ->withSum(['movimientos as total_egresos' => fn ($query) => $query
                ->where('tipo', 'egreso')->where('status', 'aplicado')], 'monto');
    }

    private function filterSection($query, string $section)
    {
        if ($section === 'Sin sección') {
            return $query->where(fn ($group) => $group->whereNull('seccion')->orWhereIn('seccion', ['', $section]));
        }

        return $query->where('seccion', $section);
    }

    private function avanceDe(ProyectoPartida $partida): float
    {
        return max(0, min((float) $partida->ultimaEstimacion?->avance_porcentaje, 100));
    }

    private function devengadoDe(ProyectoPartida $partida, float $avance): float
    {
        return round($partida->importe * $avance / 100, 2);
    }

    /**
     * Muestra la vista principal del presupuesto
     */
    public function index(Proyecto $proyecto)
    {
        $secciones = ProyectoPartida::where('proyecto_id', $proyecto->id)
            ->where('activa', true)
            ->select('seccion')
            ->distinct()
            ->orderBy('seccion')
            ->pluck('seccion')
            ->toArray();

        return view('proyectos.presupuestos.presupuesto', compact('proyecto', 'secciones'));
    }

    /**
     * Obtiene los datos generales del presupuesto (reales vs presupuesto)
     */
    public function getPresupuesto(Proyecto $proyecto)
    {
        try {
            $partidas = $this->partidasDelProyecto($proyecto)
                ->get();

            $presupuestoTotal = $partidas->sum('importe');

            $ejecutadoTotal = 0;
            $ejecutadoPorCategoria = [];
            $cantidadEjecutadaGlobal = 0;
            $cantidadPresupuestadaGlobal = $partidas->sum('cantidad');
            $partidasConAvance = 0;

            foreach ($partidas as $partida) {
                $ultimaEstimacion = $partida->ultimaEstimacion;

                if ($ultimaEstimacion) {
                    $avanceAcumulado = $this->avanceDe($partida);
                    $montoDevengado = $this->devengadoDe($partida, $avanceAcumulado);

                    $ejecutadoTotal += $montoDevengado;

                    $cantidadEjecutada = min($partida->total_cantidad_ejecutada ?? 0, $partida->cantidad);
                    $cantidadEjecutadaGlobal += $cantidadEjecutada;
                    $partidasConAvance += (int) ($avanceAcumulado > 0);

                    $categoria = $partida->categoria;
                    if (!isset($ejecutadoPorCategoria[$categoria])) {
                        $ejecutadoPorCategoria[$categoria] = 0;
                    }
                    $ejecutadoPorCategoria[$categoria] += $montoDevengado;
                }
            }

            $pendienteTotal = $presupuestoTotal - $ejecutadoTotal;
            if ($pendienteTotal < 0) $pendienteTotal = 0;

            $avanceGlobal = $presupuestoTotal > 0 ? min(round(($ejecutadoTotal / $presupuestoTotal) * 100, 1), 100) : 0;

            $avanceGlobalCantidad = $partidas->pluck('unidad')->unique()->count() === 1 && $cantidadPresupuestadaGlobal > 0
                ? min(round(($cantidadEjecutadaGlobal / $cantidadPresupuestadaGlobal) * 100, 1), 100)
                : null;

            $categorias = [
                'materiales'   => ['nombre' => 'Materiales',         'color' => '#2378e1', 'presupuesto' => 0, 'ejecutado' => 0],
                'mano_obra'    => ['nombre' => 'Mano de Obra',       'color' => '#28a745', 'presupuesto' => 0, 'ejecutado' => 0],
                'maquinaria'   => ['nombre' => 'Maquinaria',         'color' => '#ffc107', 'presupuesto' => 0, 'ejecutado' => 0],
                'subcontratos' => ['nombre' => 'Subcontratos',       'color' => '#17a2b8', 'presupuesto' => 0, 'ejecutado' => 0],
                'indirectos'   => ['nombre' => 'Gastos Indirectos',  'color' => '#6c757d', 'presupuesto' => 0, 'ejecutado' => 0],
            ];

            foreach ($partidas as $partida) {
                $categoria = $partida->categoria;
                if (isset($categorias[$categoria])) {
                    $categorias[$categoria]['presupuesto'] += $partida->importe;
                }
            }

            foreach ($categorias as $key => $data) {
                $categorias[$key]['ejecutado'] = $ejecutadoPorCategoria[$key] ?? 0;
                $categorias[$key]['pendiente'] = max($categorias[$key]['presupuesto'] - $categorias[$key]['ejecutado'], 0);
                $categorias[$key]['avance'] = $categorias[$key]['presupuesto'] > 0
                    ? min(round(($categorias[$key]['ejecutado'] / $categorias[$key]['presupuesto']) * 100, 1), 100)
                    : 0;
            }

            $partidasActivas = $partidas->count();

            return response()->json([
                'success' => true,
                'proyecto' => [
                    'id' => $proyecto->id,
                    'codigo' => $proyecto->codigo,
                    'nombre' => $proyecto->nombre,
                    'tipo_proyecto' => $proyecto->tipo_proyecto,
                    'cliente_nombre' => $proyecto->cliente_nombre ?? '-',
                    'cliente_rfc' => $proyecto->cliente_rfc ?? '-',
                    'ubicacion' => $proyecto->ubicacion ?? '-',
                    'fecha_inicio' => $proyecto->fecha_inicio ? $proyecto->fecha_inicio->format('d/m/Y') : '-',
                    'fecha_fin' => $proyecto->fecha_fin ? $proyecto->fecha_fin->format('d/m/Y') : '-',
                    'presupuesto_total' => round($presupuestoTotal, 2),
                    'ejecutado_total' => round($ejecutadoTotal, 2),
                    'costo_incurrido' => $partidas->contains(fn ($partida) => $partida->total_egresos !== null)
                        ? round($partidas->sum('total_egresos'), 2) : null,
                    'pendiente_total' => round($pendienteTotal, 2),
                    'avance_global' => $avanceGlobal,
                    'avance_global_cantidad' => $avanceGlobalCantidad,
                    'partidas_activas' => $partidasActivas,
                    'partidas_con_avance' => $partidasConAvance,
                ],
                'categorias' => $categorias,
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getPresupuesto: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar el presupuesto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene la lista de partidas del proyecto con sus avances
     */
    public function getPartidas(Proyecto $proyecto, Request $request)
    {
        try {
            $query = $this->partidasDelProyecto($proyecto);

            if ($request->has('seccion') && $request->seccion && $request->seccion !== '') {
                $this->filterSection($query, $request->seccion);
            }

            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('codigo', 'like', "%{$search}%")
                      ->orWhere('nombre', 'like', "%{$search}%");
                });
            }

            $query->orderBy('seccion')->orderBy('orden', 'asc')->orderBy('codigo', 'asc');
            $partidas = $query->get();

            $compromisos = DB::table('requisiciones')
                ->where('proyecto_id', $proyecto->id)->whereNull('deleted_at')
                ->whereNotNull('importe_comprometido')
                ->groupBy('partida_id')->selectRaw('partida_id, SUM(importe_comprometido) AS total')
                ->pluck('total', 'partida_id');
            $facturas = DB::table('facturas as f')->join('requisiciones as r', 'f.requisicion_id', '=', 'r.id')
                ->where('r.proyecto_id', $proyecto->id)->whereNull('f.deleted_at')->where('f.estatus', '<>', 3)
                ->groupBy('r.partida_id')->selectRaw(
                    'r.partida_id, SUM(f.subtotal) AS facturado, SUM(CASE WHEN f.poliza_contable_id IS NOT NULL THEN f.subtotal ELSE 0 END) AS con_poliza'
                )->get()->keyBy('partida_id');

            $partidasArray = [];
            foreach ($partidas as $partida) {
                $avance = 0;
                $cantidadEjecutada = 0;
                $costoIncurrido = 0;

                $ultimaEstimacion = $partida->ultimaEstimacion;

                if ($ultimaEstimacion) {
                    $avance = $this->avanceDe($partida);
                    $cantidadEjecutada = $partida->total_cantidad_ejecutada ?? 0;
                    $cantidadEjecutada = min($cantidadEjecutada, $partida->cantidad);
                }

                $costoIncurrido = $partida->total_egresos;

                $ejecutado = $this->devengadoDe($partida, $avance);
                $pendiente = max($partida->importe - $ejecutado, 0);

                $indiceRendimiento = 0;
                if ($avance > 0 && $costoIncurrido > 0 && $partida->importe > 0) {
                    $avanceFinanciero = ($costoIncurrido / $partida->importe) * 100;
                    $indiceRendimiento = $avanceFinanciero > 0 ? round($avance / $avanceFinanciero, 2) : 0;
                }

                $partidasArray[] = [
                    'id' => $partida->id,
                    'codigo' => $partida->codigo,
                    'nombre' => $partida->nombre,
                    'descripcion' => $partida->descripcion,
                    'seccion' => $partida->seccion ?: 'Sin sección',
                    'ruta' => $partida->rutaPresupuesto(),
                    'categoria' => $partida->categoria,                      // ✅ FIX Ticket #1
                    'categoria_nombre' => $partida->categoria_nombre,        // ✅ FIX Ticket #1
                    'unidad' => $partida->unidad,
                    'unidad_label' => self::UNIDADES[$partida->unidad] ?? $partida->unidad, // ✅ FIX Ticket #3
                    'cantidad' => floatval($partida->cantidad),
                    'cantidad_ejecutada' => round($cantidadEjecutada, 2),
                    'precio_unitario' => floatval($partida->precio_unitario),
                    'importe' => $partida->importe,
                    'compras_autorizadas' => (float) ($compromisos[$partida->id] ?? 0),
                    'compras_facturadas' => (float) ($facturas[$partida->id]->facturado ?? 0),
                    'compras_con_poliza' => (float) ($facturas[$partida->id]->con_poliza ?? 0),
                    'saldo_para_compras' => round($partida->importe - ($compromisos[$partida->id] ?? 0), 2),
                    'ejecutado' => round($ejecutado, 2),
                    'pendiente' => round($pendiente, 2),
                    'avance' => $avance,
                    'costo_incurrido' => $costoIncurrido === null ? null : round((float) $costoIncurrido, 2),
                    'indice_rendimiento' => $indiceRendimiento,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $partidasArray,
                'total' => count($partidasArray),
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getPartidas: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar las partidas: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Obtiene las partidas de una sección específica
     * ✅ FIX Ticket #1: se agrega 'categoria' (raw) además de 'categoria_nombre'
     * ✅ FIX Ticket #3: se agrega 'unidad_label'
     */
    public function getPartidasPorSeccion(Proyecto $proyecto, $seccion)
    {
        try {
            $partidas = $this->filterSection($this->partidasDelProyecto($proyecto), $seccion)
                ->orderBy('orden', 'asc')
                ->orderBy('codigo', 'asc')
                ->get();

            $partidasArray = [];
            foreach ($partidas as $partida) {
                $ultimaEstimacion = $partida->ultimaEstimacion;

                $avance = $ultimaEstimacion ? $this->avanceDe($partida) : 0;
                $ejecutado = $this->devengadoDe($partida, $avance);
                $cantidadEjecutada = min($partida->total_cantidad_ejecutada ?? 0, $partida->cantidad);

                $partidasArray[] = [
                    'id' => $partida->id,
                    'codigo' => $partida->codigo,
                    'nombre' => $partida->nombre,
                    'descripcion' => $partida->descripcion,
                    'seccion' => $partida->seccion,
                    'ruta' => $partida->rutaPresupuesto(),
                    'categoria' => $partida->categoria,                   // ✅ FIX Ticket #1 (raw)
                    'categoria_nombre' => $partida->categoria_nombre,     // ✅ FIX Ticket #1 (label)
                    'unidad' => $partida->unidad,
                    'unidad_label' => self::UNIDADES[$partida->unidad] ?? $partida->unidad, // ✅ FIX Ticket #3
                    'cantidad' => floatval($partida->cantidad),
                    'cantidad_ejecutada' => round($cantidadEjecutada, 2),
                    'precio_unitario' => floatval($partida->precio_unitario),
                    'importe' => $partida->importe,
                    'ejecutado' => round($ejecutado, 2),
                    'pendiente' => round($partida->importe - $ejecutado, 2),
                    'avance' => $avance,
                    'orden' => $partida->orden,
                ];
            }

            return response()->json([
                'success' => true,
                'seccion' => $seccion,
                'data' => $partidasArray,
                'total' => count($partidasArray),
                'presupuesto_total' => collect($partidasArray)->sum('importe'),
                'ejecutado_total' => collect($partidasArray)->sum('ejecutado'),
                'avance_promedio' => collect($partidasArray)->avg('avance'),
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getPartidasPorSeccion: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar las partidas de la sección: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene el resumen del proyecto por secciones
     * ✅ FIX Ticket #1: se agrega 'categoria' (raw) además de 'categoria_nombre'
     */
    public function getResumenPorSeccion(Proyecto $proyecto, Request $request)
    {
        try {
            $partidas = $this->partidasDelProyecto($proyecto)
                ->get();

            $resumen = [];

            foreach ($partidas as $partida) {
                $seccion = $partida->seccion ?: 'Sin sección';
                $ultimaEstimacion = $partida->ultimaEstimacion;

                $avance = $ultimaEstimacion ? $this->avanceDe($partida) : 0;
                $ejecutado = $this->devengadoDe($partida, $avance);

                if (!isset($resumen[$seccion])) {
                    $resumen[$seccion] = [
                        'presupuesto' => 0,
                        'ejecutado' => 0,
                        'pendiente' => 0,
                        'partidas' => 0,
                        'avance' => 0,
                    ];
                }

                $resumen[$seccion]['presupuesto'] += $partida->importe;
                $resumen[$seccion]['ejecutado'] += $ejecutado;
                $resumen[$seccion]['pendiente'] += max($partida->importe - $ejecutado, 0);
                $resumen[$seccion]['partidas']++;
            }

            foreach ($resumen as $key => $value) {
                if ($value['presupuesto'] > 0) {
                    $resumen[$key]['avance'] = min(round(($value['ejecutado'] / $value['presupuesto']) * 100, 1), 100);
                }
            }

            return response()->json([
                'success' => true,
                'data' => $resumen
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getResumenPorSeccion: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene el resumen del proyecto por categorías
     */
    public function getResumenPorCategoria(Proyecto $proyecto)
    {
        try {
            $resumen = ProyectoPartida::getResumenPorCategoria($proyecto->id);
            return response()->json(['success' => true, 'data' => $resumen]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Almacena una nueva partida
     */
    public function storePartida(Request $request, Proyecto $proyecto)
    {
        try {
            $validated = $request->validate([
                'codigo' => 'required|string|max:50',
                'nombre' => 'required|string|max:255',
                'descripcion' => 'nullable|string',
                'seccion' => 'nullable|required_with:subpartida|string|max:100',
                'frente' => 'nullable|string|max:100',
                'subpartida' => 'nullable|string|max:100',
                'categoria' => 'required|string|in:materiales,mano_obra,maquinaria,subcontratos,indirectos',
                'unidad' => 'required|string|max:20',
                'cantidad' => 'required|numeric|min:0',
                'precio_unitario' => 'required|numeric|min:0',
                'orden' => 'nullable|integer|min:0',
            ]);

            DB::beginTransaction();

            $partida = ProyectoPartida::create([
                'proyecto_id' => $proyecto->id,
                'grupo_presupuesto_id' => GrupoPresupuesto::resolver($proyecto->id, [
                    'frente' => $validated['frente'] ?? null,
                    'partida' => $validated['seccion'] ?? null,
                    'subpartida' => $validated['subpartida'] ?? null,
                ]),
                'codigo' => $validated['codigo'],
                'nombre' => $validated['nombre'],
                'descripcion' => $validated['descripcion'] ?? null,
                'seccion' => $validated['seccion'] ?? null,
                'categoria' => $validated['categoria'],
                'unidad' => $validated['unidad'],
                'cantidad' => $validated['cantidad'],
                'precio_unitario' => $validated['precio_unitario'],
                'orden' => $validated['orden'] ?? 0,
                'activa' => true,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Partida creada exitosamente',
                'data' => $partida
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en storePartida: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la partida: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza una partida existente
     */
    public function updatePartida(Request $request, Proyecto $proyecto, $partidaId)
    {
        try {
            $validated = $request->validate([
                'codigo' => 'required|string|max:50',
                'nombre' => 'required|string|max:255',
                'descripcion' => 'nullable|string',
                'seccion' => 'nullable|string|max:100',
                'frente' => 'nullable|string|max:100',
                'subpartida' => 'nullable|string|max:100',
                'categoria' => 'required|string|in:materiales,mano_obra,maquinaria,subcontratos,indirectos',
                'unidad' => 'required|string|max:20',
                'cantidad' => 'required|numeric|min:0',
                'precio_unitario' => 'required|numeric|min:0',
                'orden' => 'nullable|integer|min:0',
                'activa' => 'nullable|boolean',
            ]);

            DB::beginTransaction();
            $partida = ProyectoPartida::where('proyecto_id', $proyecto->id)->lockForUpdate()->findOrFail($partidaId);
            $comprometido = (float) DB::table('requisiciones')->where('partida_id', $partida->id)
                ->whereNull('deleted_at')->sum('importe_comprometido');
            if ($comprometido > 0 && (round($validated['cantidad'] * $validated['precio_unitario'], 2) < $comprometido
                    || !(bool) ($validated['activa'] ?? true))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cantidad' => 'El presupuesto debe cubrir las compras autorizadas de la partida.',
                ]);
            }

            $rutaActual = $partida->rutaPresupuesto();
            $ruta = [
                'frente' => $rutaActual['frente']['nombre'] ?? null,
                'seccion' => $partida->seccion,
                'subpartida' => $rutaActual['subpartida']['nombre'] ?? null,
            ];
            $ruta = array_replace($ruta, array_intersect_key($validated, $ruta));

            if (filled($ruta['subpartida']) && blank($ruta['seccion'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'seccion' => 'Selecciona una partida para la subpartida.',
                ]);
            }

            $validated['grupo_presupuesto_id'] = GrupoPresupuesto::resolver($proyecto->id, [
                'frente' => $ruta['frente'],
                'partida' => $ruta['seccion'],
                'subpartida' => $ruta['subpartida'],
            ]);
            unset($validated['frente'], $validated['subpartida']);
            $partida->update($validated);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Partida actualizada exitosamente',
                'data' => $partida
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en updatePartida: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la partida: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina una partida
     */
    public function destroyPartida(Proyecto $proyecto, $partidaId)
    {
        try {
            DB::beginTransaction();
            $partida = ProyectoPartida::where('proyecto_id', $proyecto->id)->lockForUpdate()->findOrFail($partidaId);

            if (DB::table('requisiciones')->where('partida_id', $partida->id)
                ->whereNull('deleted_at')->whereNotNull('importe_comprometido')->exists()) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La partida tiene compras autorizadas.'], 422);
            }

            if ($partida->movimientos()->count() > 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar la partida porque tiene movimientos asociados'
                ], 422);
            }

            if ($partida->estimaciones()->count() > 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar la partida porque tiene estimaciones asociadas'
                ], 422);
            }

            $partida->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Partida eliminada exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en destroyPartida: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la partida: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene las secciones disponibles
     */
    public function getSecciones(Proyecto $proyecto)
    {
        try {
            $secciones = ProyectoPartida::where('proyecto_id', $proyecto->id)
                ->where('activa', true)
                ->select('seccion')
                ->distinct()
                ->orderBy('seccion')
                ->pluck('seccion')
                ->toArray();

            return response()->json(['success' => true, 'data' => $secciones]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtiene las categorías disponibles
     */
    public function getCategorias()
    {
        return response()->json([
            'success' => true,
            'data' => [
                ['value' => 'materiales',   'label' => 'Materiales',        'color' => '#2378e1'],
                ['value' => 'mano_obra',    'label' => 'Mano de Obra',      'color' => '#28a745'],
                ['value' => 'maquinaria',   'label' => 'Maquinaria',        'color' => '#ffc107'],
                ['value' => 'subcontratos', 'label' => 'Subcontratos',      'color' => '#17a2b8'],
                ['value' => 'indirectos',   'label' => 'Gastos Indirectos', 'color' => '#6c757d'],
            ]
        ]);
    }

    /**
     * Obtiene el catálogo de unidades (Ticket #3)
     */
    public function getUnidades()
    {
        $unidades = [];
        foreach (self::UNIDADES as $value => $label) {
            $unidades[] = ['value' => $value, 'label' => $label];
        }

        return response()->json([
            'success' => true,
            'data' => $unidades
        ]);
    }

    /**
     * Obtiene una partida específica
     * ✅ FIX Ticket #1: se agrega 'categoria' (raw)
     * ✅ FIX Ticket #3: se agrega 'unidad_label'
     */
    public function getPartida(Proyecto $proyecto, $partidaId)
    {
        try {
            $partida = ProyectoPartida::where('proyecto_id', $proyecto->id)
                ->findOrFail($partidaId);

            $ultimaEstimacion = EstimacionesPartida::where('partida_id', $partida->id)
                ->orderBy('fecha', 'desc')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $partida->id,
                    'codigo' => $partida->codigo,
                    'nombre' => $partida->nombre,
                    'descripcion' => $partida->descripcion,
                    'seccion' => $partida->seccion,
                    'ruta' => $partida->rutaPresupuesto(),
                    'categoria' => $partida->categoria,                    // ✅ FIX Ticket #1
                    'categoria_nombre' => $partida->categoria_nombre,      // ✅ FIX Ticket #1
                    'unidad' => $partida->unidad,
                    'unidad_label' => self::UNIDADES[$partida->unidad] ?? $partida->unidad, // ✅ FIX Ticket #3
                    'cantidad' => floatval($partida->cantidad),
                    'precio_unitario' => floatval($partida->precio_unitario),
                    'importe' => $partida->importe,
                    'orden' => $partida->orden,
                    'activa' => $partida->activa,
                    'avance_actual' => $ultimaEstimacion ? min($ultimaEstimacion->avance_porcentaje, 100) : 0,
                    'cantidad_ejecutada' => min($partida->estimaciones()->sum('cantidad_ejecutada'), $partida->cantidad),
                    'monto_devengado' => $ultimaEstimacion ? (min($ultimaEstimacion->avance_porcentaje, 100) / 100) * $partida->importe : 0,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Partida no encontrada'], 404);
        }
    }

    /**
     * Exporta el presupuesto a Excel
     */
   

public function exportarExcel(Proyecto $proyecto, ?Request $request = null)
{
    $filters = $request?->validate([
        'seccion' => 'nullable|string|max:100',
        'search' => 'nullable|string|max:255',
    ]) ?? [];

    try {
        $query = $this->partidasDelProyecto($proyecto);
        if (!empty($filters['seccion'])) {
            $this->filterSection($query, $filters['seccion']);
        }
        if (isset($filters['search']) && $filters['search'] !== '') {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['search']));
            $query->where(fn ($part) => $part->whereRaw("LOWER(codigo) LIKE ? ESCAPE '!'", ["%{$term}%"])
                ->orWhereRaw("LOWER(nombre) LIKE ? ESCAPE '!'", ["%{$term}%"]));
        }
        $partidas = $query->orderBy('seccion')->orderBy('orden')->orderBy('codigo')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Presupuesto');

        // --- Encabezados ---
        $headers = [
            'A1' => 'Partida',
            'B1' => 'Código',
            'C1' => 'Concepto',
            'D1' => 'Categoría',
            'E1' => 'Unidad',
            'F1' => 'Cantidad Presupuestada',
            'G1' => 'Cantidad Ejecutada',
            'H1' => 'P.U.',
            'I1' => 'Presupuesto',
            'J1' => 'Avance %',
            'K1' => 'Devengado',
            'L1' => 'Pendiente',
            'M1' => 'Egresos aplicados',
            'N1' => 'Frente',
            'O1' => 'Subpartida',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValueExplicit($cell, $label, DataType::TYPE_STRING);
        }

        // Estilo del encabezado
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '083CAE'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        // --- Datos ---
        $row = 2;
        foreach ($partidas as $partida) {
            $ultimaEstimacion = $partida->ultimaEstimacion;

            $avance = $ultimaEstimacion ? $this->avanceDe($partida) : 0;
            $ejecutado = $this->devengadoDe($partida, $avance);
            $cantidadEjecutada = min($partida->total_cantidad_ejecutada ?? 0, $partida->cantidad);

            // Sanitizar textos que empiezan por = + - @ (inyección de fórmulas)
            $safe = function ($txt) {
                $txt = (string) $txt;
                return preg_match('/^[=+\-@]/', $txt) ? "'" . $txt : $txt;
            };

            $sheet->setCellValueExplicit("A{$row}", $safe($partida->seccion ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $safe($partida->codigo), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $safe($partida->nombre), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $safe($partida->categoria_nombre), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", $safe(self::UNIDADES[$partida->unidad] ?? $partida->unidad), DataType::TYPE_STRING);
            $sheet->setCellValue("F{$row}", (float) $partida->cantidad);
            $sheet->setCellValue("G{$row}", (float) $cantidadEjecutada);
            $sheet->setCellValue("H{$row}", (float) $partida->precio_unitario);
            $sheet->setCellValue("I{$row}", (float) $partida->importe);
            $sheet->setCellValue("J{$row}", (float) $avance);
            $sheet->setCellValue("K{$row}", (float) $ejecutado);
            $sheet->setCellValue("L{$row}", (float) ($partida->importe - $ejecutado));

            if ($partida->total_egresos !== null) {
                $sheet->setCellValue("M{$row}", (float) $partida->total_egresos);
            }
            $ruta = $partida->rutaPresupuesto();
            $sheet->setCellValueExplicit("N{$row}", $safe($ruta['frente']['nombre'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("O{$row}", $safe($ruta['subpartida']['nombre'] ?? ''), DataType::TYPE_STRING);
            $row++;
        }

        // Formato numérico (moneda y porcentaje)
        $lastRow = $row - 1;
        if ($lastRow >= 2) {
            $sheet->getStyle("F2:G{$lastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("H2:I{$lastRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle("K2:M{$lastRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle("J2:J{$lastRow}")->getNumberFormat()->setFormatCode('0.0"%"');
        }

        // Anchos de columna automáticos
        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "presupuesto_{$proyecto->codigo}_" . date('Y-m-d') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);

    } catch (\Exception $e) {
        Log::error('Error en exportarExcel: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
}
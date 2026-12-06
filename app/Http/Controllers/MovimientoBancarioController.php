<?php
// app/Http/Controllers/MovimientoBancarioController.php
namespace App\Http\Controllers;

use App\Models\MovimientoBancario;
use App\Models\CuentaBancaria;
use App\Models\Proyecto;
use App\Models\TipoIngreso;
use App\Models\TipoEgreso;
use App\Models\CategoriaGasto;
use App\Models\MetodoPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MovimientoBancarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = MovimientoBancario::with(['cuentaBancaria', 'proyecto', 'tipoIngreso', 'tipoEgreso', 'categoriaGasto', 'metodoPago', 'creador']);
        
        if ($request->has('proyecto_id') && $request->proyecto_id) {
            $query->where('proyecto_id', $request->proyecto_id);
        }
        
        if ($request->has('cuenta_id') && $request->cuenta_id) {
            $query->where('cuenta_bancaria_id', $request->cuenta_id);
        }
        
        if ($request->has('tipo') && $request->tipo) {
            $query->where('tipo', $request->tipo);
        }
        
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('fecha_inicio') && $request->fecha_inicio) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }
        
        if ($request->has('fecha_fin') && $request->fecha_fin) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }
        
        $movimientos = $query->orderBy('fecha', 'desc')->paginate(20);
        
        $cuentas = CuentaBancaria::where('activa', true)->get();
        $proyectos = Proyecto::where('status', 'activo')->get();
        $tiposIngreso = TipoIngreso::where('activo', true)->get();
        $tiposEgreso = TipoEgreso::where('activo', true)->get();
        $metodosPago = MetodoPago::where('activo', true)->get();
        
        return view('administracion.tesoreria.movimientos.index', compact('movimientos', 'cuentas', 'proyectos', 'tiposIngreso', 'tiposEgreso', 'metodosPago'));
    }

    public function create(Request $request)
    {
        $proyectoId = $request->get('proyecto_id');
        $cuentas = CuentaBancaria::with('banco', 'moneda')
            ->when($proyectoId, function($q) use ($proyectoId) {
                return $q->where('proyecto_id', $proyectoId);
            })
            ->where('activa', true)
            ->get();
            
        $proyectos = Proyecto::where('status', 'activo')->get();
        $tiposIngreso = TipoIngreso::where('activo', true)->get();
        $tiposEgreso = TipoEgreso::where('activo', true)->get();
        $metodosPago = MetodoPago::where('activo', true)->get();
        
        return view('administracion.tesoreria.movimientos.create', compact('cuentas', 'proyectos', 'tiposIngreso', 'tiposEgreso', 'metodosPago', 'proyectoId'));
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'cuenta_bancaria_id' => 'required|exists:cuentas_bancarias,id',
                'proyecto_id' => 'required|exists:proyectos,id',
                'tipo' => 'required|in:ingreso,egreso',
                'tipo_ingreso_id' => 'required_if:tipo,ingreso|nullable|exists:tipos_ingreso,id',
                'tipo_egreso_id' => 'required_if:tipo,egreso|nullable|exists:tipos_egreso,id',
                'categoria_gasto_id' => 'nullable|exists:categorias_gastos,id',
                'metodo_pago_id' => 'required|exists:metodos_pago,id',
                'monto' => 'required|numeric|min:0.01',
                'fecha' => 'required|date',
                'concepto' => 'required|string|max:500',
                'referencia' => 'nullable|string|max:100',
                'comprobante' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
                'observaciones' => 'nullable|string',
                'status' => 'nullable|in:pendiente,aplicado'
            ]);

            DB::beginTransaction();
            
            if ($request->hasFile('comprobante')) {
                $archivo = $request->file('comprobante');
                $nombreArchivo = time() . '_' . $archivo->getClientOriginalName();
                $ruta = $archivo->storeAs('comprobantes', $nombreArchivo, 'public');
                $validated['comprobante'] = $ruta;
            }
            
            $validated['created_by'] = auth()->id();
            $validated['status'] = $validated['status'] ?? 'pendiente';
            
            $movimiento = MovimientoBancario::create($validated);
            
            if ($movimiento->status === 'aplicado') {
                $movimiento->aplicar();
            }
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado exitosamente',
                'movimiento' => $movimiento
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear movimiento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $movimiento = MovimientoBancario::with(['cuentaBancaria.banco', 'cuentaBancaria.moneda', 'proyecto', 'tipoIngreso', 'tipoEgreso', 'categoriaGasto', 'metodoPago', 'creador'])
            ->findOrFail($id);
            
        return view('administracion.tesoreria.movimientos.show', compact('movimiento'));
    }

    /**
     * ✅ NUEVO: Detalle del movimiento en JSON (para el modal).
     */
    public function detalleJson($id)
    {
        try {
            $movimiento = MovimientoBancario::with([
                'cuentaBancaria.banco',
                'cuentaBancaria.moneda',
                'proyecto',
                'tipoIngreso',
                'tipoEgreso',
                'categoriaGasto',
                'metodoPago',
                'creador'
            ])->findOrFail($id);

            // Detectar cargo/abono según el campo `tipo` (igual que en getDataForEstadosCuenta)
            $esCargo = in_array($movimiento->tipo, ['cargo', 'egreso', 'pago', 'retiro', 'compra', 'gasto']);
            $esAbono = in_array($movimiento->tipo, ['abono', 'ingreso', 'deposito', 'transferencia_recibida', 'pago_recibido']);

            $monto = floatval($movimiento->monto);

            return response()->json([
                'success' => true,
                'data' => [
                    'id'            => $movimiento->id,
                    'fecha'         => $movimiento->fecha,
                    'folio'         => $movimiento->folio ?? ('MOV-' . str_pad($movimiento->id, 6, '0', STR_PAD_LEFT)),
                    'referencia'    => $movimiento->referencia ?? '-',
                    'ref_bancaria'  => $movimiento->referencia_bancaria ?? '-',
                    'origen'        => $movimiento->origen ?? $movimiento->tipo ?? '-',
                    'descripcion'   => $movimiento->descripcion ?? $movimiento->concepto ?? '-',
                    'concepto'      => $movimiento->concepto ?? '-',
                    'observaciones' => $movimiento->observaciones ?? '-',
                    'cargos'        => $esCargo ? $monto : 0,
                    'abonos'        => $esAbono ? $monto : 0,
                    'monto'         => $monto,
                    'tipo'          => $movimiento->tipo,
                    'status'        => $movimiento->status ?? '-',
                    'saldo_final'   => null, // se recalcula en el listado
                    'banco'         => optional($movimiento->cuentaBancaria->banco ?? null)->nombre,
                    'numero_cuenta' => optional($movimiento->cuentaBancaria ?? null)->numero_cuenta,
                    'moneda'        => optional($movimiento->cuentaBancaria->moneda ?? null)->nombre,
                    'proyecto'      => optional($movimiento->proyecto ?? null)->nombre,
                    'tipo_ingreso'  => optional($movimiento->tipoIngreso ?? null)->nombre,
                    'tipo_egreso'   => optional($movimiento->tipoEgreso ?? null)->nombre,
                    'categoria'     => optional($movimiento->categoriaGasto ?? null)->nombre,
                    'metodo_pago'   => optional($movimiento->metodoPago ?? null)->nombre,
                    'creador'       => optional($movimiento->creador ?? null)->name,
                    'created_at'    => $movimiento->created_at,
                    'updated_at'    => $movimiento->updated_at,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Movimiento no encontrado.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error en detalleJson: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener detalle: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function edit($id)
    {
        $movimiento = MovimientoBancario::findOrFail($id);
        
        if ($movimiento->status !== 'pendiente') {
            return redirect()->route('movimientos.index')->with('error', 'Solo se pueden editar movimientos pendientes');
        }
        
        $cuentas = CuentaBancaria::with('banco', 'moneda')->where('activa', true)->get();
        $proyectos = Proyecto::where('status', 'activo')->get();
        $tiposIngreso = TipoIngreso::where('activo', true)->get();
        $tiposEgreso = TipoEgreso::where('activo', true)->get();
        $metodosPago = MetodoPago::where('activo', true)->get();
        
        return view('administracion.tesoreria.movimientos.edit', compact('movimiento', 'cuentas', 'proyectos', 'tiposIngreso', 'tiposEgreso', 'metodosPago'));
    }

    public function update(Request $request, $id)
    {
        try {
            $movimiento = MovimientoBancario::findOrFail($id);
            
            if ($movimiento->status !== 'pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden editar movimientos pendientes'
                ], 422);
            }
            
            $validated = $request->validate([
                'cuenta_bancaria_id' => 'required|exists:cuentas_bancarias,id',
                'proyecto_id' => 'required|exists:proyectos,id',
                'tipo' => 'required|in:ingreso,egreso',
                'tipo_ingreso_id' => 'required_if:tipo,ingreso|nullable|exists:tipos_ingreso,id',
                'tipo_egreso_id' => 'required_if:tipo,egreso|nullable|exists:tipos_egreso,id',
                'categoria_gasto_id' => 'nullable|exists:categorias_gastos,id',
                'metodo_pago_id' => 'required|exists:metodos_pago,id',
                'monto' => 'required|numeric|min:0.01',
                'fecha' => 'required|date',
                'concepto' => 'required|string|max:500',
                'referencia' => 'nullable|string|max:100',
                'observaciones' => 'nullable|string'
            ]);

            DB::beginTransaction();
            $movimiento->update($validated);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento actualizado exitosamente',
                'movimiento' => $movimiento
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar movimiento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            $movimiento = MovimientoBancario::findOrFail($id);
            
            if ($movimiento->status !== 'pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden eliminar movimientos pendientes'
                ], 422);
            }
            
            if ($movimiento->comprobante && Storage::disk('public')->exists($movimiento->comprobante)) {
                Storage::disk('public')->delete($movimiento->comprobante);
            }
            
            $movimiento->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento eliminado exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al eliminar movimiento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function aplicar($id)
    {
        try {
            DB::beginTransaction();
            $movimiento = MovimientoBancario::findOrFail($id);
            
            if ($movimiento->status !== 'pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'El movimiento ya está ' . $movimiento->status
                ], 422);
            }
            
            $movimiento->aplicar();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento aplicado exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al aplicar movimiento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al aplicar movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function cancelar(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $movimiento = MovimientoBancario::lockForUpdate()->findOrFail($id);
            
            if ($movimiento->status !== 'aplicado') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden cancelar movimientos aplicados'
                ], 422);
            }
            
            $pago = \App\Models\Pago::where('movimiento_cxp_id', $movimiento->id)->lockForUpdate()->first();
            if ($pago) {
                \App\Services\FacturasPorPagar::revertir($pago, $movimiento, $request->user()->id);
            } else {
                $movimiento->cancelar();
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento cancelado exitosamente'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al cancelar movimiento: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cancelar movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getCategoriasPorTipoEgreso($tipoEgresoId)
    {
        $categorias = CategoriaGasto::where('tipo_egreso_id', $tipoEgresoId)
            ->where('activo', true)
            ->get();
        return response()->json($categorias);
    }

    public function getSaldoCuenta($cuentaId)
    {
        $cuenta = CuentaBancaria::findOrFail($cuentaId);
        return response()->json([
            'saldo_actual' => $cuenta->saldo_actual,
            'moneda' => $cuenta->moneda->simbolo
        ]);
    }

    // ==================================================================
    // ================  VISTA ESTADOS DE CUENTA  =======================
    // ==================================================================

    public function getDataForEstadosCuenta(Request $request)
    {
        try {
            $query = MovimientoBancario::with(['cuentaBancaria.banco', 'cuentaBancaria.moneda']);
            
            $cuentaId = null;
            if ($request->has('cuenta_id') && $request->cuenta_id != '0' && $request->cuenta_id != 'null') {
                $cuentaId = $request->cuenta_id;
                $query->where('cuenta_bancaria_id', $cuentaId);
            }
            
            $fechaInicio = $request->has('fecha_inicio') && $request->fecha_inicio ? $request->fecha_inicio : date('Y-m-01');
            $fechaFin = $request->has('fecha_fin') && $request->fecha_fin ? $request->fecha_fin : date('Y-m-t');
            
            $query->whereDate('fecha', '>=', $fechaInicio)
                  ->whereDate('fecha', '<=', $fechaFin);
            
            if ($request->has('busqueda') && $request->busqueda) {
                $busqueda = $request->busqueda;
                $query->where(function($q) use ($busqueda) {
                    $q->where('folio', 'like', "%{$busqueda}%")
                      ->orWhere('referencia', 'like', "%{$busqueda}%")
                      ->orWhere('referencia_bancaria', 'like', "%{$busqueda}%")
                      ->orWhere('origen', 'like', "%{$busqueda}%")
                      ->orWhere('descripcion', 'like', "%{$busqueda}%")
                      ->orWhere('concepto', 'like', "%{$busqueda}%");
                });
            }
            
            $movimientos = $query->orderBy('fecha', 'asc')->orderBy('id', 'asc')->get();
            
            $saldoInicial = $this->calcularSaldoInicial($cuentaId, $fechaInicio);
            
            $data = [];
            $saldoCorrido = $saldoInicial;
            
            foreach ($movimientos as $movimiento) {
                $esCargo = in_array($movimiento->tipo, ['cargo', 'egreso', 'pago', 'retiro', 'compra', 'gasto']);
                $esAbono = in_array($movimiento->tipo, ['abono', 'ingreso', 'deposito', 'transferencia_recibida', 'pago_recibido']);
                
                $monto = floatval($movimiento->monto);
                
                if ($esCargo) {
                    $saldoCorrido -= $monto;
                } elseif ($esAbono) {
                    $saldoCorrido += $monto;
                }
                
                $data[] = [
                    'id' => $movimiento->id,
                    'fecha' => $movimiento->fecha,
                    'folio' => $movimiento->folio ?? 'MOV-' . str_pad($movimiento->id, 6, '0', STR_PAD_LEFT),
                    'referencia' => $movimiento->referencia ?? '-',
                    'ref_bancaria' => $movimiento->referencia_bancaria ?? '-',
                    'origen' => $movimiento->origen ?? $movimiento->tipo ?? '-',
                    'descripcion' => $movimiento->descripcion ?? $movimiento->concepto ?? '-',
                    'cargos' => $esCargo ? $monto : 0,
                    'abonos' => $esAbono ? $monto : 0,
                    'saldo_final' => round($saldoCorrido, 2),
                    'banco_id' => $movimiento->cuentaBancaria->banco_id ?? null,
                    'banco' => $movimiento->cuentaBancaria->banco->nombre ?? '',
                    'cuenta' => $movimiento->cuentaBancaria->numero_cuenta ?? '',
                ];
            }
            
            $totalCargos = array_sum(array_column($data, 'cargos'));
            $totalAbonos = array_sum(array_column($data, 'abonos'));
            $saldoFinal = count($data) > 0 ? end($data)['saldo_final'] : $saldoInicial;
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'resumen' => [
                    'saldo_inicial' => round($saldoInicial, 2),
                    'total_cargos' => round($totalCargos, 2),
                    'total_abonos' => round($totalAbonos, 2),
                    'saldo_final' => round($saldoFinal, 2)
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error en getDataForEstadosCuenta: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los datos: ' . $e->getMessage()
            ], 500);
        }
    }
    
    private function calcularSaldoInicial($cuentaId, $fechaInicio)
    {
        try {
            if (!$cuentaId) {
                $cuentas = CuentaBancaria::where('activa', true)->get();
                $saldoTotal = 0;
                
                foreach ($cuentas as $cuenta) {
                    $saldoBase = floatval($cuenta->saldo_inicial ?? 0);
                    
                    $movimientosPrevios = MovimientoBancario::where('cuenta_bancaria_id', $cuenta->id)
                        ->whereDate('fecha', '<', $fechaInicio)
                        ->get();
                    
                    $saldoCorrido = $saldoBase;
                    foreach ($movimientosPrevios as $mov) {
                        $esCargo = in_array($mov->tipo, ['cargo', 'egreso', 'pago', 'retiro', 'compra', 'gasto']);
                        $esAbono = in_array($mov->tipo, ['abono', 'ingreso', 'deposito', 'transferencia_recibida', 'pago_recibido']);
                        
                        if ($esCargo) {
                            $saldoCorrido -= floatval($mov->monto);
                        } elseif ($esAbono) {
                            $saldoCorrido += floatval($mov->monto);
                        }
                    }
                    
                    $saldoTotal += $saldoCorrido;
                }
                
                return $saldoTotal;
            }
            
            $cuenta = CuentaBancaria::find($cuentaId);
            if (!$cuenta) {
                return 0;
            }
            
            $saldoBase = floatval($cuenta->saldo_inicial ?? 0);
            
            $movimientosPrevios = MovimientoBancario::where('cuenta_bancaria_id', $cuentaId)
                ->whereDate('fecha', '<', $fechaInicio)
                ->get();
            
            $saldoCorrido = $saldoBase;
            foreach ($movimientosPrevios as $mov) {
                $esCargo = in_array($mov->tipo, ['cargo', 'egreso', 'pago', 'retiro', 'compra', 'gasto']);
                $esAbono = in_array($mov->tipo, ['abono', 'ingreso', 'deposito', 'transferencia_recibida', 'pago_recibido']);
                
                if ($esCargo) {
                    $saldoCorrido -= floatval($mov->monto);
                } elseif ($esAbono) {
                    $saldoCorrido += floatval($mov->monto);
                }
            }
            
            return $saldoCorrido;
            
        } catch (\Exception $e) {
            Log::error('Error calculando saldo inicial: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * PDF del movimiento.
     */
    public function pdf($id)
    {
        $movimiento = MovimientoBancario::with([
            'cuentaBancaria.banco',
            'cuentaBancaria.moneda',
            'proyecto',
            'tipoIngreso',
            'tipoEgreso',
            'categoriaGasto',
            'metodoPago',
            'creador'
        ])->findOrFail($id);

        // DomPDF si está disponible
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'administracion.tesoreria.movimientos.pdf',
                compact('movimiento')
            );
            $pdf->setPaper('letter', 'portrait');

            return $pdf->download("movimiento_{$movimiento->id}.pdf");
        }

        // Fallback: HTML imprimible
        return response()
            ->view('administracion.tesoreria.movimientos.pdf', compact('movimiento'))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\PolizaContable;
use App\Models\Proyecto;
use App\Models\CuentaContable;
use App\Models\MovimientoPoliza;
use App\Exports\TablaExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PolizaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $cuentas = CuentaContable::all();
            $fechaInicio = date('Y-m-01');
            $fechaFin = date('Y-m-d');
            
            return view('conta.registros.polizas', compact('cuentas', 'fechaInicio', 'fechaFin'));
        } catch (\Exception $e) {
            Log::error('Error en index: ' . $e->getMessage());
            return view('conta.registros.polizas', ['cuentas' => [], 'fechaInicio' => date('Y-m-01'), 'fechaFin' => date('Y-m-d')]);
        }
    }

    /**
     * Get data for the polizas table with filters.
     */
    public function getData(Request $request)
    {
        try {
            $polizas = $this->consultarPolizas($request);
            
            // Formatear datos - USANDO LOS MONTOS DE LA TABLA polizas_contables
            $data = [];
            foreach ($polizas as $poliza) {
                $data[] = [
                    'poliza_contable_id' => $poliza->poliza_contable_id,
                    'folio' => $poliza->folio,
                    'estatus' => 'Registrado',
                    'fecha' => $poliza->fecha?->format('Y-m-d'),
                    'descripcion' => $poliza->descripcion ?? '-',
                    'origen' => $poliza->origen ?? '-',
                    'folio_origen' => $poliza->origen_id ?? '-',
                    'tipo_poliza' => $poliza->tipo ?? 'diario',
                    'carta_porte_id' => '-',
                    'proyecto_id' => $poliza->proyecto_id,
                    'proyecto_nombre' => $poliza->proyecto ? $poliza->proyecto->nombre : null,
                    'monto_cargo' => floatval($poliza->total_debe ?? 0),
                    'monto_abono' => floatval($poliza->total_haber ?? 0),
                    'verificado' => false
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en getData: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los datos: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Pólizas con los filtros de la pantalla (fechas y proyecto); la usan la tabla y el Excel.
     */
    private function consultarPolizas(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', '2026-01-01');
        $fechaFin = $request->get('fecha_fin', '2026-01-31');
        $proyectoId = $request->get('proyecto_id');

        $query = PolizaContable::with('proyecto')->whereBetween('fecha', [$fechaInicio, $fechaFin]);
        if ($proyectoId && $proyectoId !== 'null') {
            $query->where('proyecto_id', $proyectoId);
        }

        return $query->orderBy('fecha', 'desc')->orderBy('poliza_contable_id', 'desc')->get();
    }

    /**
     * Get poliza by ID for editing.
     */
    public function show($id)
    {
        try {
            $poliza = PolizaContable::with('movimientos')
                ->where('poliza_contable_id', $id)
                ->firstOrFail();

            $cuentas = CuentaContable::whereIn('id', $poliza->movimientos->pluck('cuenta_contable_id')->filter())
                ->get(['id', 'codigo', 'nombre'])->keyBy('id');
            $movimientos = $poliza->movimientos->map(function($movimiento) use ($cuentas) {
                return [
                    'cuenta_codigo' => $cuentas[$movimiento->cuenta_contable_id]->codigo ?? null,
                    'cuenta_nombre' => $cuentas[$movimiento->cuenta_contable_id]->nombre ?? null,
                    'id' => $movimiento->id,
                    'cuenta_contable_id' => $movimiento->cuenta_contable_id,
                    'debe' => floatval($movimiento->debe),
                    'haber' => floatval($movimiento->haber),
                    'descripcion' => $movimiento->descripcion ?? ''
                ];
            });

            return response()->json([
                'success' => true,
                'poliza' => [
                    'poliza_contable_id' => $poliza->poliza_contable_id,
                    'id' => $poliza->poliza_contable_id,
                    'folio' => $poliza->folio,
                    'tipo' => $poliza->tipo,
                    'fecha' => $poliza->fecha?->format('Y-m-d'),
                    'origen' => $poliza->origen,
                    'origen_id' => $poliza->origen_id,
                    'descripcion' => $poliza->descripcion,
                    'proyecto_id' => $poliza->proyecto_id,
                    'total_debe' => floatval($poliza->total_debe ?? 0),
                    'total_haber' => floatval($poliza->total_haber ?? 0)
                ],
                'movimientos' => $movimientos
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en show: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created poliza in storage.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'fecha' => 'required|date',
                'origen' => 'required|string|max:100',
                'origen_id' => 'nullable|integer',
                'descripcion' => 'required|string',
                'proyecto_id' => 'nullable|exists:proyectos,id',
                'total_debe' => 'required|numeric',
                'total_haber' => 'required|numeric',
                'movimientos' => 'required|array|min:1',
                'movimientos.*.cuenta_contable_id' => 'required|exists:cuentas_contables,id',
                'movimientos.*.debe' => 'required|numeric|min:0',
                'movimientos.*.haber' => 'required|numeric|min:0',
                'movimientos.*.descripcion' => 'nullable|string'
            ], [
                'origen_id.integer' => 'El folio de origen debe ser un número.',
                'movimientos.*.cuenta_contable_id.required' => 'Seleccione la cuenta contable de cada movimiento.',
            ]);

            if (abs($validated['total_debe'] - $validated['total_haber']) > 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'La póliza no está balanceada'
                ], 422);
            }

            $facturaCompra = null;
            if ($validated['origen'] === 'Factura de compra') {
                $facturaCompra = DB::table('facturas')->where('factura_id', $validated['origen_id'] ?? null)
                    ->where('tipo_factura', 'proveedor')->whereNotNull('requisicion_id')
                    ->whereNull('deleted_at')->where('estatus', '<>', 3)->lockForUpdate()->first();
                if (!$facturaCompra || $facturaCompra->poliza_contable_id) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'La factura de compra no existe o ya tiene póliza vinculada.'], 422);
                }

                $debe = collect($validated['movimientos'])->sum(fn ($movimiento) => (int) round($movimiento['debe'] * 100));
                $haber = collect($validated['movimientos'])->sum(fn ($movimiento) => (int) round($movimiento['haber'] * 100));
                if ($debe !== $haber || $debe !== (int) round($facturaCompra->total * 100)) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Los cargos y abonos deben coincidir con el total de la factura.'], 422);
                }

                $validated['total_debe'] = $debe / 100;
                $validated['total_haber'] = $haber / 100;
                $validated['proyecto_id'] = $facturaCompra->proyecto_id;
            }

            $periodo = date('Ym', strtotime($validated['fecha']));
            $prefijo = "P-{$periodo}-";

            if (DB::getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(?, ?)', [1198567, (int) $periodo]);
            }

            $ultimoNumero = DB::table('polizas_contables')->where('folio', 'like', $prefijo . '%')
                ->pluck('folio')->reduce(function (int $maximo, string $folio) use ($prefijo) {
                    $consecutivo = substr($folio, strlen($prefijo));
                    return ctype_digit($consecutivo) ? max($maximo, (int) $consecutivo) : $maximo;
                }, 0);
            $folio = $prefijo . str_pad((string) ($ultimoNumero + 1), 4, '0', STR_PAD_LEFT);

            $poliza = PolizaContable::create([
                'folio' => $folio,
                'fecha' => $validated['fecha'],
                'origen' => $validated['origen'],
                'origen_id' => $validated['origen_id'] ?? null,
                'descripcion' => $validated['descripcion'],
                'proyecto_id' => !empty($validated['proyecto_id']) ? $validated['proyecto_id'] : null,
                'total_debe' => $validated['total_debe'],
                'total_haber' => $validated['total_haber'],
                'tipo' => 'diario',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['movimientos'] as $movimiento) {
                if (!empty($movimiento['cuenta_contable_id'])) {
                    MovimientoPoliza::create([
                        'poliza_contable_id' => $poliza->poliza_contable_id,
                        'cuenta_contable_id' => $movimiento['cuenta_contable_id'],
                        'debe' => $movimiento['debe'] ?? 0,
                        'haber' => $movimiento['haber'] ?? 0,
                        'descripcion' => $movimiento['descripcion'] ?? ''
                    ]);
                }
            }

            if ($facturaCompra) {
                DB::table('facturas')->where('factura_id', $facturaCompra->factura_id)
                    ->update(['poliza_contable_id' => $poliza->poliza_contable_id, 'updated_at' => now()]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Póliza creada exitosamente'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Datos inválidos',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR en store: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified poliza in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $poliza = PolizaContable::where('poliza_contable_id', $id)->firstOrFail();
            if ($poliza->origen === 'Factura de compra') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La póliza está vinculada a una factura de compra.'], 422);
            }


            $validated = $request->validate([
                'fecha' => 'required|date',
                'origen' => 'required|string',
                'origen_id' => 'nullable|integer',
                'descripcion' => 'required|string',
                'proyecto_id' => 'nullable|exists:proyectos,id',
                'total_debe' => 'required|numeric',
                'total_haber' => 'required|numeric',
                'movimientos' => 'required|array',
                'movimientos.*.cuenta_contable_id' => 'required|exists:cuentas_contables,id',
                'movimientos.*.debe' => 'required|numeric|min:0',
                'movimientos.*.haber' => 'required|numeric|min:0',
                'movimientos.*.descripcion' => 'nullable|string'
            ], [
                'origen_id.integer' => 'El folio de origen debe ser un número.',
                'movimientos.*.cuenta_contable_id.required' => 'Seleccione la cuenta contable de cada movimiento.',
            ]);

            if ($validated['origen'] === 'Factura de compra') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Crea una nueva póliza para vincular la factura de compra.'], 422);
            }

            if (abs($validated['total_debe'] - $validated['total_haber']) > 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'La póliza no está balanceada'
                ], 422);
            }

            $poliza->update([
                'fecha' => $validated['fecha'],
                'origen' => $validated['origen'],
                'origen_id' => $validated['origen_id'] ?? null,
                'descripcion' => $validated['descripcion'],
                'proyecto_id' => !empty($validated['proyecto_id']) ? $validated['proyecto_id'] : null,
                'total_debe' => $validated['total_debe'],
                'total_haber' => $validated['total_haber'],
            ]);

            MovimientoPoliza::where('poliza_contable_id', $poliza->poliza_contable_id)->delete();

            foreach ($validated['movimientos'] as $movimiento) {
                if (!empty($movimiento['cuenta_contable_id'])) {
                    MovimientoPoliza::create([
                        'poliza_contable_id' => $poliza->poliza_contable_id,
                        'cuenta_contable_id' => $movimiento['cuenta_contable_id'],
                        'debe' => $movimiento['debe'] ?? 0,
                        'haber' => $movimiento['haber'] ?? 0,
                        'descripcion' => $movimiento['descripcion'] ?? ''
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Póliza actualizada exitosamente'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Datos inválidos',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR en update: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified poliza from storage.
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $poliza = PolizaContable::where('poliza_contable_id', $id)->firstOrFail();
            if ($poliza->origen === 'Factura de compra') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La póliza está vinculada a una factura de compra.'], 422);
            }


            if ($poliza->estatus === 'Contabilizado') {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar una póliza contabilizada'
                ], 422);
            }

            MovimientoPoliza::where('poliza_contable_id', $poliza->poliza_contable_id)->delete();
            $poliza->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Póliza eliminada exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ERROR en destroy: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of proyectos for the filter.
     */
    public function getProyectosLista()
    {
        try {
            $proyectos = Proyecto::where('status', 'activo')
                ->select('id', 'codigo', 'nombre')
                ->orderBy('codigo')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $proyectos
            ]);

        } catch (\Exception $e) {
            Log::error('ERROR en getProyectosLista: ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }
    }

    /**
     * Get list of cuentas contables.
     */
    public function getCuentasContables()
{
    try {
        // ✅ Devuelve TODAS las columnas para que sirva tanto a Pólizas como a Cuentas Contables
        $cuentas = CuentaContable::orderBy('codigo')->get();
        return response()->json([
            'success' => true,
            'data'    => $cuentas
        ]);
    } catch (\Exception $e) {
        \Log::error('Error getCuentasContables: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

    /**
     * Export polizas to Excel.
     */
    public function exportExcel(Request $request)
    {
        try {
            $filas = $this->consultarPolizas($request)->map(fn ($p) => [
                $p->folio,
                $p->estatus ?? 'Registrado',
                $p->fecha ? \Carbon\Carbon::parse($p->fecha)->format('d/m/Y') : '',
                $p->descripcion ?? '',
                $p->origen ?? '',
                $p->origen_id ?? '',
                $p->tipo ?? 'diario',
                $p->carta_porte_id ?? '',
                $p->proyecto?->nombre ?? '',
                (float) ($p->total_debe ?? 0),
                (float) ($p->total_haber ?? 0),
            ])->all();

            $nombre = 'polizas_' . $request->get('fecha_inicio', 'inicio') . '_' . $request->get('fecha_fin', 'fin') . '.xlsx';
            return Excel::download(new TablaExport(
                ['Folio', 'Estatus', 'Fecha', 'Descripción', 'Origen', 'Folio Origen', 'Tipo', 'Carta Porte', 'Proyecto', 'Cargos', 'Abonos'],
                $filas, 'Pólizas', monedas: [9, 10], totales: [9, 10]
            ), $nombre);
        } catch (\Exception $e) {
            Log::error('ERROR en exportExcel: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
<?php
// app/Http/Controllers/ContrareciboController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\CodigoSat;

class ContrareciboController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Vista principal de contrarecibos
     */
    public function indexView()
    {
        $codigosSatIngresos = $this->obtenerCodigosSatIngreso();

        // DEBUG TEMPORAL (puedes quitar el Log después de verificar)
        Log::info('indexView Contrarecibos - Codigos SAT cargados: ' . $codigosSatIngresos->count());

        return view('contrarecibos.index', compact('codigosSatIngresos'));
    }

    /**
     * Obtener datos para la tabla de contrarecibos
     */
    public function getData(Request $request)
    {
        try {
            $query = DB::table('contrarecibos as c')
                ->leftJoin('contactos as cont', 'c.contacto_id', '=', 'cont.contacto_id')
                ->leftJoin('users as u', 'c.created_by', '=', 'u.id')
                ->leftJoin('codigos_sat as cs', 'c.codigo_sat_id', '=', 'cs.id')
                ->select(
                    'c.contrarecibo_id',
                    'c.folio',
                    'c.fecha_pago as fecha',
                    'c.monto',
                    'c.forma_pago',
                    'c.referencia_bancaria',
                    'c.estatus',
                    'c.observaciones',
                    'c.codigo_sat_id',
                    'cont.razon_social as cliente',
                    'cont.rfc',
                    'u.name as usuario',
                    'cs.codigo_agrupador as codigo_sat_codigo',
                    'cs.nombre_cuenta as codigo_sat_nombre'
                )
                ->whereNull('c.deleted_at');

            if ($request->fecha_inicio) {
                $query->whereDate('c.fecha_pago', '>=', $request->fecha_inicio);
            }
            if ($request->fecha_fin) {
                $query->whereDate('c.fecha_pago', '<=', $request->fecha_fin);
            }
            if ($request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('c.folio', 'like', "%{$request->search}%")
                      ->orWhere('cont.razon_social', 'like', "%{$request->search}%")
                      ->orWhere('cont.rfc', 'like', "%{$request->search}%")
                      ->orWhere('c.referencia_bancaria', 'like', "%{$request->search}%");
                });
            }

            $contrarecibos = $query->orderBy('c.fecha_pago', 'desc')->get();

            foreach ($contrarecibos as $cr) {
                $estatusMap = [1 => 'Pendiente', 19 => 'Aplicado', 21 => 'Cancelado'];
                $cr->estatus_texto = $estatusMap[$cr->estatus] ?? 'Pendiente';
            }

            $stats = [
                'total' => $contrarecibos->count(),
                'pendientes' => $contrarecibos->where('estatus', 1)->count(),
                'aplicados' => $contrarecibos->where('estatus', 19)->count(),
                'cancelados' => $contrarecibos->where('estatus', 21)->count(),
                'monto_total' => $contrarecibos->sum('monto'),
            ];

            return response()->json([
                'success' => true,
                'data' => $contrarecibos,
                'stats' => $stats,
                'total_rows' => $contrarecibos->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getData Contrarecibos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [],
                'stats' => ['total' => 0, 'pendientes' => 0, 'aplicados' => 0, 'cancelados' => 0, 'monto_total' => 0],
            ], 500);
        }
    }

    /**
     * FIX Ticket 1: facturas disponibles para pago filtradas por cliente
     * Endpoint: /admin/api/facturas-para-pago
     */
    public function facturasParaPago(Request $request)
    {
        try {
            $clienteId = $request->query('cliente_id');

            $query = DB::table('facturas as f')
                ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
                ->leftJoin('cat_series as s', 'f.cat_serie_id', '=', 's.cat_serie_id')
                ->select(
                    'f.factura_id',
                    'f.folio',
                    'f.total',
                    'f.saldo_disponible',
                    'f.fecha',
                    'f.tipo_comprobante',
                    'f.estatus',
                    'f.contacto_id',
                    'c.razon_social as cliente_nombre',
                    'c.rfc as cliente_rfc',
                    's.serie'
                )
                ->where('f.tipo_comprobante', 'I')->where('f.tipo_factura', 'cliente')
                ->where('f.estatus', 19)->whereNull('f.deleted_at')
                ->where(function ($q) {
                    $q->where('f.saldo_disponible', '>', 0)
                      ->orWhereNull('f.saldo_disponible');
                });

            if ($clienteId) {
                $query->where('f.contacto_id', $clienteId);
            }

            $facturas = $query->orderBy('f.fecha', 'desc')->get();

            $saldos = app(\App\Services\Cobranza\SaldoFactura::class);
            $movimientos = $saldos->movimientos($facturas->pluck('factura_id')->all());
            $facturas = $facturas->map(function ($f) use ($saldos, $movimientos) {
                $saldo = $saldos->calcular($f, $movimientos->get($f->factura_id, collect()));
                $f->saldo_disponible = $saldo['saldo_pendiente'];
                $f->saldo_restante = $saldo['saldo_pendiente'];
                $f->total = (float) $f->total;
                return $f;
            })->filter(function ($f) {
                return $f->saldo_disponible > 0;
            })->values();

            return response()->json($facturas);

        } catch (\Exception $e) {
            Log::error('Error en facturasParaPago: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Guardar nuevo contrarecibo
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'contacto_id' => 'required|exists:contactos,contacto_id',
                'fecha_pago' => 'required|date',
                'monto' => 'required|numeric|min:0.01',
                'forma_pago' => 'nullable|string',
                'referencia_bancaria' => 'nullable|string',
                'observaciones' => 'nullable|string',
                'codigo_sat_id' => 'required|exists:codigos_sat,id',
                'facturas' => 'required|array|min:1',
                'facturas.*.factura_id' => 'required|integer|distinct|exists:facturas,factura_id',
                'facturas.*.monto' => 'required|numeric|min:0.01',
            ]);

            $montos = collect($validated['facturas'])->mapWithKeys(fn ($factura) => [
                (int) $factura['factura_id'] => (int) round($factura['monto'] * 100),
            ]);
            if ($montos->sum() > (int) round($validated['monto'] * 100)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'facturas' => 'El importe aplicado supera el monto del contrarrecibo.',
                ]);
            }
            $facturas = DB::table('facturas')->whereIntegerInRaw('factura_id', $montos->keys()->all())
                ->where('contacto_id', $validated['contacto_id'])->where('tipo_factura', 'cliente')
                ->where('tipo_comprobante', 'I')->where('estatus', 19)->whereNull('deleted_at')
                ->orderBy('factura_id')->lockForUpdate()->get()->keyBy('factura_id');
            if ($facturas->count() !== $montos->count() || $facturas->pluck('cat_monedas_clave')->unique()->count() > 1) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'facturas' => 'Selecciona facturas vigentes del cliente y de una sola moneda.',
                ]);
            }
            $saldos = app(\App\Services\Cobranza\SaldoFactura::class);
            $movimientos = $saldos->movimientos($facturas->keys()->all());
            $nuevosSaldos = [];
            foreach ($facturas as $id => $factura) {
                $saldo = $saldos->calcular($factura, $movimientos->get($id, collect()));
                $disponible = (int) round($saldo['saldo_pendiente'] * 100);
                if ($montos[$id] > $disponible) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'facturas' => 'El importe aplicado supera el saldo de una de las facturas.',
                    ]);
                }
                $nuevosSaldos[$id] = ($disponible - $montos[$id]) / 100;
            }

            $ultimo = DB::table('contrarecibos')->max('contrarecibo_id') ?? 0;
            $folio = 'CR-' . str_pad($ultimo + 1, 6, '0', STR_PAD_LEFT);

            $contrareciboId = DB::table('contrarecibos')->insertGetId([
                'folio' => $folio,
                'serie' => 'CR',
                'fecha_pago' => $request->fecha_pago,
                'contacto_id' => $request->contacto_id,
                'monto' => $request->monto,
                'saldo_aplicado' => $montos->sum() / 100,
                'forma_pago' => $request->forma_pago,
                'referencia_bancaria' => $request->referencia_bancaria,
                'observaciones' => $request->observaciones,
                'codigo_sat_id' => $request->codigo_sat_id,
                'estatus' => 19,
                'created_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ], 'contrarecibo_id');

            foreach ($montos as $facturaId => $monto) {
                DB::table('contrarecibo_facturas')->insert([
                    'contrarecibo_id' => $contrareciboId,
                    'factura_id' => $facturaId,
                    'monto_aplicado' => $monto / 100,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('facturas')->where('factura_id', $facturaId)
                    ->update(['saldo_disponible' => $nuevosSaldos[$facturaId]]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Contrarecibo creado correctamente',
                'contrarecibo_id' => $contrareciboId,
                'folio' => $folio,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al guardar contrarecibo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mostrar un contrarecibo específico
     */
    public function show($id)
    {
        try {
            $contrarecibo = DB::table('contrarecibos as c')
                ->leftJoin('contactos as cont', 'c.contacto_id', '=', 'cont.contacto_id')
                ->leftJoin('codigos_sat as cs', 'c.codigo_sat_id', '=', 'cs.id')
                ->where('c.contrarecibo_id', $id)
                ->select('c.*', 'cont.razon_social as cliente', 'cs.codigo_agrupador as codigo_sat_codigo', 'cs.nombre_cuenta as codigo_sat_nombre')
                ->first();

            if (!$contrarecibo) {
                return response()->json(['success' => false, 'message' => 'Contrarecibo no encontrado'], 404);
            }

            $facturas = DB::table('contrarecibo_facturas as cf')
                ->leftJoin('facturas as f', 'cf.factura_id', '=', 'f.factura_id')
                ->leftJoin('cat_series as cs', 'f.cat_serie_id', '=', 'cs.cat_serie_id')
                ->where('cf.contrarecibo_id', $id)
                ->select('cf.*', 'f.folio', 'cs.serie')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $contrarecibo,
                'facturas' => $facturas,
            ]);
        } catch (\Exception $e) {
            Log::error('Error en show Contrarecibo: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar contrarecibo
     */
    public function update(Request $request, $id)
    {
        try {
            $contrarecibo = DB::table('contrarecibos')->where('contrarecibo_id', $id)->first();

            if (!$contrarecibo) {
                return response()->json(['success' => false, 'message' => 'Contrarecibo no encontrado'], 404);
            }

            if ($contrarecibo->estatus == 19) {
                return response()->json(['success' => false, 'message' => 'No se puede editar un contrarecibo aplicado'], 422);
            }

            $validated = $request->validate([
                'fecha_pago' => 'required|date',
                'monto' => 'required|numeric|min:0.01',
                'forma_pago' => 'nullable|string',
                'referencia_bancaria' => 'nullable|string',
                'observaciones' => 'nullable|string',
                'codigo_sat_id' => 'required|exists:codigos_sat,id',
            ]);

            DB::table('contrarecibos')
                ->where('contrarecibo_id', $id)
                ->update([
                    'fecha_pago' => $request->fecha_pago,
                    'monto' => $request->monto,
                    'saldo_aplicado' => $request->monto,
                    'forma_pago' => $request->forma_pago,
                    'referencia_bancaria' => $request->referencia_bancaria,
                    'observaciones' => $request->observaciones,
                    'codigo_sat_id' => $request->codigo_sat_id,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Contrarecibo actualizado correctamente',
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error al actualizar contrarecibo: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar contrarecibo (soft delete)
     */
    public function destroy($id)
    {
        try {
            $contrarecibo = DB::table('contrarecibos')->where('contrarecibo_id', $id)->first();

            if (!$contrarecibo) {
                return response()->json(['success' => false, 'message' => 'Contrarecibo no encontrado'], 404);
            }

            if ($contrarecibo->estatus == 19) {
                return response()->json(['success' => false, 'message' => 'No se puede eliminar un contrarecibo aplicado'], 422);
            }

            DB::table('contrarecibos')->where('contrarecibo_id', $id)->update(['deleted_at' => now()]);

            return response()->json(['success' => true, 'message' => 'Contrarecibo eliminado']);
        } catch (\Exception $e) {
            Log::error('Error al eliminar contrarecibo: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener códigos SAT disponibles para el select (endpoint JSON)
     */
    public function getCodigosSat()
    {
        try {
            $codigosSat = $this->obtenerCodigosSatIngreso();

            return response()->json([
                'success' => true,
                'data' => $codigosSat,
                'total' => $codigosSat->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error en getCodigosSat: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }

    /**
     * Helper robusto para códigos SAT de ingreso.
     * Como ya confirmamos que la tabla tiene 617 filas y 54 con tipo='I',
     * este método debe devolver las 54 sin problema.
     */
    private function obtenerCodigosSatIngreso()
{
    // Log de inicio siempre
    Log::info('=== INICIO obtenerCodigosSatIngreso ===');

    // Diagnóstico directo con Query Builder (evita modelo)
    $totalTabla = DB::table('codigos_sat')->count();
    Log::info("Tabla codigos_sat total: {$totalTabla}");

    $totalTipoI = DB::table('codigos_sat')->where('tipo', 'I')->count();
    Log::info("Tabla codigos_sat tipo I: {$totalTipoI}");

    // Mostrar un ejemplo de fila
    $ejemplo = DB::table('codigos_sat')->limit(1)->first();
    Log::info("Ejemplo fila: " . json_encode($ejemplo));

    // Query principal
    $codigos = DB::table('codigos_sat')
        ->where('tipo', 'I')
        ->orderBy('codigo_agrupador')
        ->get();

    Log::info("Query devolvió: " . $codigos->count() . " códigos");

    if ($codigos->isEmpty()) {
        Log::warning('VACÍO — devolviendo todos los códigos como fallback');
        $codigos = DB::table('codigos_sat')->orderBy('codigo_agrupador')->get();
        Log::info("Fallback devolvió: " . $codigos->count() . " códigos");
    }

    Log::info('=== FIN obtenerCodigosSatIngreso ===');

    return $codigos;
}
}
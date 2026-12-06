<?php

namespace App\Http\Controllers;

use App\Models\ComplementoPago;
use App\Services\Cfdi\Pagos;
use App\Models\Facturacion\Contacto;
use App\Models\Pago;
use App\Models\Contrarecibo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ComplementoPagoController extends Controller
{
    /**
     * Vista principal (para el blade)
     */
    public function vista()
    {
        return view('conta.fiscal.complementos');
    }

    /**
     * Display a listing of the resource (API)
     */
    public function index(Request $request)
    {
        try {
            $search      = $request->input('search', '');
            $fechaInicio = $request->input('fecha_inicio', date('Y-m-01'));
            $fechaFin    = $request->input('fecha_fin', date('Y-m-t'));
            $estatus     = $request->input('estatus', '');
            $page        = (int) $request->input('page', 1);
            $perPage     = (int) $request->input('per_page', 10);
            $sortKey     = $request->input('sort_key', 'fecha_pago');
            $sortDir     = $request->input('sort_dir', 'desc');

            $query = ComplementoPago::with(['cliente', 'cfdi', 'pago', 'contrarecibo'])
                ->whereNull('deleted_at');

            if (!empty($search)) {
                $query->buscar($search);
            }
            if (!empty($fechaInicio) && !empty($fechaFin)) {
                $query->entreFechas($fechaInicio, $fechaFin);
            }
            if (!empty($estatus)) {
                $query->porEstatus($estatus);
            }

            $sortDirSql = $sortDir === 'asc' ? 'asc' : 'desc';
            if (in_array($sortKey, ['monto', 'fecha_pago', 'folio'], true)) {
                $query->orderBy($sortKey, $sortDirSql);
            } else {
                $query->orderBy('fecha_pago', 'desc');
            }

            $complementos = $query->paginate($perPage, ['*'], 'page', $page);

            $kpis = $this->calcularKPIs($search, $fechaInicio, $fechaFin, $estatus);
            $complementosTransformados = $this->transformarComplementos($complementos);

            return response()->json([
                'success' => true,
                'data' => [
                    'complementos' => $complementosTransformados,
                    'pagination' => [
                        'current_page' => $complementos->currentPage(),
                        'per_page'     => $complementos->perPage(),
                        'total'        => $complementos->total(),
                        'last_page'    => $complementos->lastPage(),
                        'from'         => $complementos->firstItem(),
                        'to'           => $complementos->lastItem(),
                    ],
                    'kpis' => $kpis,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error en ComplementoPagoController@index: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los complementos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Calcular KPIs para el dashboard
     */
    private function calcularKPIs($search, $fechaInicio, $fechaFin, $estatus)
    {
        $query = ComplementoPago::whereNull('deleted_at');

        if (!empty($search)) {
            $query->buscar($search);
        }
        if (!empty($fechaInicio) && !empty($fechaFin)) {
            $query->entreFechas($fechaInicio, $fechaFin);
        }
        if (!empty($estatus)) {
            $query->porEstatus($estatus);
        }

        $total      = $query->count();
        $montoTotal = $query->sum('monto');

        $porTimbrar = ComplementoPago::whereNull('deleted_at')
            ->when(!empty($search), fn($q) => $q->buscar($search))
            ->when(!empty($fechaInicio) && !empty($fechaFin), fn($q) => $q->entreFechas($fechaInicio, $fechaFin))
            ->where('estatus', 'Pendiente')
            ->count();

        $timbrados = ComplementoPago::whereNull('deleted_at')
            ->when(!empty($search), fn($q) => $q->buscar($search))
            ->when(!empty($fechaInicio) && !empty($fechaFin), fn($q) => $q->entreFechas($fechaInicio, $fechaFin))
            ->where('estatus', 'Timbrado')
            ->count();

        return [
            'total'                  => $total,
            'total_formateado'       => number_format($total, 0),
            'monto_total'            => $montoTotal,
            'monto_total_formateado' => '$' . number_format($montoTotal, 2),
            'por_timbrar'            => $porTimbrar,
            'timbrados'              => $timbrados,
            'cancelados'             => max(0, $total - $porTimbrar - $timbrados),
        ];
    }

    /**
     * Transformar complementos para la vista
     */
    private function transformarComplementos($complementos)
    {
        return $complementos->map(function ($complemento) {
            return [
                'id'                    => $complemento->id,
                'folio'                 => $complemento->folio,
                'cliente'               => $complemento->cliente_nombre,
                'rfc'                   => $complemento->rfc ?? ($complemento->cliente ? $complemento->cliente->rfc : '-'),
                'fecha_pago'            => $complemento->fecha_pago ? $complemento->fecha_pago->format('Y-m-d') : date('Y-m-d'),
                'fecha_lista'           => $complemento->fecha_lista,
                'documento_relacionado' => $complemento->documento_relacionado ?? '-',
                'forma_pago'            => $complemento->forma_pago ?? 'Transferencia',
                'cuenta_banco'          => $complemento->cuenta_banco ?? null,
                'monto'                 => $complemento->monto,
                'monto_formateado'      => $complemento->monto_formateado,
                'estatus'               => $complemento->estatus,
                'badge_class'           => $complemento->badge_class,
                'uuid'                  => $complemento->uuid ?? '-',
                'cfdi_id'               => $complemento->cfdi_id,
                'pago_id'               => $complemento->pago_id,
                'contrarecibo_id'       => $complemento->contrarecibo_id,
                'factura_id'            => $complemento->factura_id ?? null,
            ];
        });
    }

    /**
     * ============================================================
     * STORE — fix "bigint undefined" + cuenta_banco + factura_id
     * ============================================================
     */
    public function store(Request $request)
    {
        try {
            $rawCliente = $request->input('cliente_id');
            if ($rawCliente === 'undefined' || $rawCliente === 'null' || $rawCliente === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe seleccionar un cliente válido.',
                ], 422);
            }

            $validated = $request->validate([
                'cliente_id'            => 'required|integer|min:1|exists:contactos,contacto_id',
                'fecha_pago'            => 'required|date',
                'monto'                 => 'required|numeric|min:0.01',
                'documento_relacionado' => 'nullable|string|max:50',
                'forma_pago'            => 'nullable|string|max:50',
                'num_operacion'         => ['nullable', 'string', 'max:100', 'not_regex:/[|\x00-\x1F]/'],
                'cuenta_banco'          => 'nullable|string|max:100',
                'factura_id'            => 'nullable|integer|min:1',
                'facturas_ids'          => 'nullable|array',
                'facturas_ids.*'        => 'integer|min:1',
            ]);

            $clienteId = (int) $validated['cliente_id'];
            $userId    = auth()->id() ? (int) auth()->id() : null;

            $cliente = DB::table('contactos')
                ->where('contacto_id', $clienteId)
                ->first();
            $rfc = $cliente->rfc ?? null;

            $facturaId = isset($validated['factura_id']) ? (int) $validated['factura_id'] : null;
            if ($facturaId) {
                $facturaValida = $this->validarFacturaDeCliente($facturaId, $clienteId);
                if (!$facturaValida) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La factura seleccionada no pertenece al cliente o no existe.',
                    ], 422);
                }
            }

            $folio = ComplementoPago::generarFolio();

            $tieneCuentaBanco = Schema::hasColumn('complementos_pago', 'cuenta_banco');
            $tieneFacturaId   = Schema::hasColumn('complementos_pago', 'factura_id');

            $payload = [
                'folio'                 => $folio,
                'cliente_id'            => $clienteId,
                'rfc'                   => $rfc,
                'fecha_pago'            => $validated['fecha_pago'],
                'documento_relacionado' => $validated['documento_relacionado'] ?? null,
                'forma_pago'            => $validated['forma_pago'] ?? 'Transferencia',
                'monto'                 => $validated['monto'],
                'estatus'               => 'Pendiente',
                'created_by'            => $userId,
            ];

            if ($tieneCuentaBanco) {
                $payload['cuenta_banco'] = $validated['cuenta_banco'] ?? null;
            }

            $facturaIdFinal = $facturaId;
            if (!$facturaIdFinal && !empty($validated['facturas_ids'])) {
                $facturaIdFinal = (int) $validated['facturas_ids'][0];
            }
            if ($facturaIdFinal && $tieneFacturaId) {
                $payload['factura_id'] = $facturaIdFinal;
            }

            $facturaIds = $validated['facturas_ids'] ?? ($facturaId ? [$facturaId] : []);
            $payload['num_operacion'] = $validated['num_operacion'] ?? null;
            $payload['forma_pago_sat'] = Pagos::claveForma($payload['forma_pago']);
            try {
                $complemento = DB::transaction(function () use ($payload, $facturaIds) {
                    $c = ComplementoPago::create($payload);
                    if ($facturaIds) Pagos::asignar($c, $facturaIds);
                    return $c;
                });
            } catch (\RuntimeException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Complemento de pago registrado correctamente',
                'data'    => $complemento,
            ]);

        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos: ' . $ve->validator->errors()->first(),
                'errors'  => $ve->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error en ComplementoPagoController@store: ' . $e->getMessage(), [
                'payload' => $request->all(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el complemento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $complemento = ComplementoPago::with(['cliente', 'cfdi', 'pago', 'contrarecibo'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id'                    => $complemento->id,
                    'folio'                 => $complemento->folio,
                    'cliente_id'            => $complemento->cliente_id,
                    'cliente_nombre'        => $complemento->cliente_nombre,
                    'rfc'                   => $complemento->rfc,
                    'fecha_pago'            => $complemento->fecha_pago->format('Y-m-d'),
                    'fecha_formateada'      => $complemento->fecha_pago_formateada,
                    'documento_relacionado' => $complemento->documento_relacionado,
                    'forma_pago'            => $complemento->forma_pago,
                    'cuenta_banco'          => $complemento->cuenta_banco ?? null,
                    'monto'                 => $complemento->monto,
                    'monto_formateado'      => $complemento->monto_formateado,
                    'estatus'               => $complemento->estatus,
                    'uuid'                  => $complemento->uuid,
                    'cfdi_id'               => $complemento->cfdi_id,
                    'factura_id'            => Pagos::documentos($complemento->id)->first()->factura_id ?? null,
                    'forma_pago_sat'        => $complemento->forma_pago_sat,
                    'num_operacion'         => $complemento->num_operacion,
                    'tiene_xml'             => (bool) $complemento->xml,
                    'pac_ambiente'          => $complemento->pac_ambiente,
                    'documentos'            => Pagos::documentos($complemento->id),
                    'created_at'            => $complemento->created_at->format('d/m/Y H:i:s'),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Complemento no encontrado',
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage. Solo complementos pendientes; vuelve a repartir el pago entre las facturas.
     */
    public function update(Request $request, $id)
    {
        $complemento = ComplementoPago::findOrFail($id);
        if ($complemento->estatus !== 'Pendiente') {
            return response()->json(['success' => false, 'message' => 'Solo se pueden editar complementos pendientes de timbrar'], 422);
        }
        $validated = $request->validate([
            'fecha_pago'            => 'sometimes|required|date',
            'monto'                 => 'sometimes|required|numeric|min:0.01',
            'documento_relacionado' => 'nullable|string|max:50',
            'forma_pago'            => 'nullable|string|max:50',
            'num_operacion'         => ['nullable', 'string', 'max:100', 'not_regex:/[|\x00-\x1F]/'],
            'factura_id'            => 'nullable|integer|min:1',
            'facturas_ids'          => 'nullable|array',
            'facturas_ids.*'        => 'integer|min:1',
        ]);
        $facturaIds = $validated['facturas_ids'] ?? (!empty($validated['factura_id']) ? [$validated['factura_id']] : null);
        unset($validated['factura_id'], $validated['facturas_ids']);
        if (array_key_exists('forma_pago', $validated)) $validated['forma_pago_sat'] = Pagos::claveForma($validated['forma_pago']);

        try {
            DB::transaction(function () use ($complemento, $validated, $facturaIds) {
                $complemento->update($validated);
                $ids = $facturaIds ?? Pagos::documentos($complemento->id)->pluck('factura_id')->all();
                if ($ids) Pagos::asignar($complemento->fresh(), $ids);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return response()->json(['success' => true, 'message' => 'Complemento actualizado correctamente']);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $complemento = ComplementoPago::findOrFail($id);

            if ($complemento->estatus !== 'Pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar un complemento timbrado o cancelado',
                ], 400);
            }

            $complemento->delete();

            return response()->json([
                'success' => true,
                'message' => 'Complemento eliminado correctamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Timbrar complemento de pago (Pagos 2.0) con el PAC
     */
    public function timbrar($id)
    {
        $complemento = ComplementoPago::find($id);
        if (!$complemento) return response()->json(['success' => false, 'message' => 'Complemento no encontrado'], 404);
        $r = Pagos::timbrar($complemento);
        return $r['success']
            ? response()->json(['success' => true, 'message' => 'Complemento timbrado correctamente', 'data' => ['uuid' => $r['uuid'], 'estatus' => 'Timbrado']])
            : response()->json(['success' => false, 'message' => $r['error']], 422);
    }

    /**
     * Cancelar complemento de pago ante el SAT
     */
    public function cancelar(Request $request, $id)
    {
        $complemento = ComplementoPago::find($id);
        if (!$complemento) return response()->json(['success' => false, 'message' => 'Complemento no encontrado'], 404);
        $r = Pagos::cancelar($complemento, (string) $request->input('motivo_sat', '02'), $request->input('folio_sustitucion'));
        return $r['success']
            ? response()->json(['success' => true, 'message' => $r['mensaje']])
            : response()->json(['success' => false, 'message' => $r['error']], 422);
    }

    /**
     * Descargar el XML timbrado
     */
    public function xml($id)
    {
        $complemento = ComplementoPago::findOrFail($id);
        if (!$complemento->xml) abort(404, 'El complemento no tiene XML timbrado');
        return response($complemento->xml, 200, ['Content-Type' => 'application/xml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="ComplementoPago_' . $complemento->folio . '_' . $complemento->uuid . '.xml"']);
    }

    /** Representación impresa con QR, sellos y cadena original (o borrador si aún no se timbra). */
    public function pdf($id)
    {
        $complemento = ComplementoPago::findOrFail($id);
        try {
            return \App\Services\Cfdi\Representacion::complemento($complemento);
        } catch (\Throwable $e) {
            Log::error('Error al generar PDF del complemento ' . $id . ': ' . $e->getMessage());
            return response()->json(['error' => 'No se pudo generar el PDF: ' . $e->getMessage()], 500);
        }
    }

    /**
     * KPIs en tiempo real
     */
    public function getKPIs(Request $request)
    {
        try {
            $search      = $request->input('search', '');
            $fechaInicio = $request->input('fecha_inicio', date('Y-m-01'));
            $fechaFin    = $request->input('fecha_fin', date('Y-m-t'));
            $estatus     = $request->input('estatus', '');

            $kpis = $this->calcularKPIs($search, $fechaInicio, $fechaFin, $estatus);

            return response()->json(['success' => true, 'data' => $kpis]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener clientes para el select
     */
    public function getClientes(Request $request)
    {
        try {
            $search = $request->input('search', '');

            $query = DB::table('contactos')
                ->select('contacto_id as id', 'razon_social', 'rfc')
                ->where('estatus', true)
                ->where(function ($q) {
                    $q->where('tipo', 'cliente')
                      ->orWhere('tipo', 'ambos');
                })
                ->whereNull('deleted_at');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('razon_social', 'LIKE', "%{$search}%")
                      ->orWhere('rfc', 'LIKE', "%{$search}%");
                });
            }

            $clientes = $query->orderBy('razon_social')->limit(50)->get();

            $clientes = $clientes->map(fn($c) => [
                'contacto_id'  => (int) $c->id,
                'id'           => (int) $c->id,
                'razon_social' => $c->razon_social,
                'rfc'          => $c->rfc,
            ]);

            return response()->json(['success' => true, 'data' => $clientes]);

        } catch (\Exception $e) {
            Log::error('Error en getClientes: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Facturas del cliente que admiten complemento de pago: ingreso, PPD, timbradas y con saldo fiscal pendiente.
     */
    public function getFacturasCliente(Request $request)
    {
        $clienteId = (int) $request->input('cliente_id');
        if ($clienteId <= 0) return response()->json(['success' => false, 'message' => 'Cliente inválido'], 422);
        return response()->json(['success' => true, 'data' => Pagos::facturasPendientes($clienteId)]);
    }

    /**
     * Cuentas bancarias para el select
     */
    public function getCuentasBanco(Request $request)
    {
        try {
            $tabla = null;
            foreach (['cuentas_bancarias', 'cuentas_banco', 'bancos_cuentas', 'cat_cuentas_bancarias', 'cuentas'] as $t) {
                if (Schema::hasTable($t)) { $tabla = $t; break; }
            }

            if (!$tabla) {
                return response()->json(['success' => true, 'data' => [], 'meta' => ['tabla' => null]]);
            }

            $columnas = Schema::getColumnListing($tabla);

            $pick = function (array $candidatas) use ($columnas) {
                foreach ($candidatas as $c) {
                    if (in_array($c, $columnas, true)) return $c;
                }
                return null;
            };

            $colId     = $pick(['id', 'cuenta_bancaria_id', 'cuenta_id', 'id_cuenta']);
            $colNombre = $pick(['nombre', 'alias', 'descripcion', 'titular']);
            $colBanco  = $pick(['banco', 'banco_nombre', 'nombre_banco', 'banco_id']);
            $colCuenta = $pick(['numero_cuenta', 'cuenta', 'no_cuenta', 'num_cuenta']);
            $colClabe  = $pick(['clabe', 'clabe_interbancaria']);
            $colActivo = $pick(['activo', 'estatus', 'status']);

            if (!$colId) {
                return response()->json([
                    'success' => true,
                    'data'    => [],
                    'message' => "La tabla {$tabla} no tiene PK reconocible.",
                    'meta'    => ['columnas' => $columnas],
                ]);
            }

            $select = [
                DB::raw("\"{$tabla}\".\"{$colId}\" as id"),
                DB::raw($colNombre ? "\"{$tabla}\".\"{$colNombre}\" as nombre"        : "NULL as nombre"),
                DB::raw($colBanco  ? "\"{$tabla}\".\"{$colBanco}\" as banco"          : "NULL as banco"),
                DB::raw($colCuenta ? "\"{$tabla}\".\"{$colCuenta}\" as numero_cuenta" : "NULL as numero_cuenta"),
                DB::raw($colClabe  ? "\"{$tabla}\".\"{$colClabe}\" as clabe"          : "NULL as clabe"),
            ];

            $query = DB::table($tabla)->select($select);

            if ($colActivo) {
                $query->where(function ($q) use ($tabla, $colActivo) {
                    $q->where("{$tabla}.{$colActivo}", true)
                      ->orWhere("{$tabla}.{$colActivo}", 1)
                      ->orWhere("{$tabla}.{$colActivo}", 'activo')
                      ->orWhere("{$tabla}.{$colActivo}", 'Activo');
                });
            }

            $cuentas = $query->get();

            return response()->json([
                'success' => true,
                'data'    => $cuentas,
                'meta'    => [
                    'tabla'    => $tabla,
                    'columnas' => [
                        'id'     => $colId,
                        'nombre' => $colNombre,
                        'banco'  => $colBanco,
                        'cuenta' => $colCuenta,
                        'clabe'  => $colClabe,
                    ],
                    'total' => $cuentas->count(),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error en getCuentasBanco: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Exportar a Excel
     */
    public function exportarExcel(Request $request)
    {
        try {
            $search      = $request->input('search', '');
            $fechaInicio = $request->input('fecha_inicio', date('Y-m-01'));
            $fechaFin    = $request->input('fecha_fin', date('Y-m-t'));
            $estatus     = $request->input('estatus', '');

            $query = ComplementoPago::with(['cliente'])->whereNull('deleted_at');

            if (!empty($search)) {
                $query->buscar($search);
            }
            if (!empty($fechaInicio) && !empty($fechaFin)) {
                $query->entreFechas($fechaInicio, $fechaFin);
            }
            if (!empty($estatus)) {
                $query->porEstatus($estatus);
            }

            $sortKey = $request->input('sort_key', 'fecha_pago');
            $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';
            in_array($sortKey, ['monto', 'fecha_pago', 'folio'], true)
                ? $query->orderBy($sortKey, $sortDir)
                : $query->orderBy('fecha_pago', 'desc');

            $filas = $query->get()->map(fn ($c) => [
                $c->folio,
                $c->cliente ? $c->cliente->razon_social : '-',
                $c->rfc ?? '-',
                $c->fecha_pago ? $c->fecha_pago->format('d/m/Y') : '-',
                $c->documento_relacionado ?? '-',
                $c->forma_pago ?? '-',
                $c->cuenta_banco ?? '-',
                (float) $c->monto,
                $c->estatus,
                $c->uuid ?? '-',
            ])->all();

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\TablaExport(
                ['Folio', 'Cliente', 'RFC', 'Fecha pago', 'Documento relacionado', 'Forma de pago', 'Cuenta banco', 'Monto', 'Estado', 'UUID'],
                $filas, 'Complementos de pago', monedas: [7], totales: [7]
            ), 'complementos_pago_' . ($fechaInicio ?: 'todo') . '_' . ($fechaFin ?: date('Y-m-d')) . '.xlsx');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al exportar: ' . $e->getMessage()]);
        }
    }

    /**
     * Método de prueba
     */
    public function test()
    {
        try {
            $tableExists = Schema::hasTable('complementos_pago');
            $count = $tableExists ? ComplementoPago::count() : 0;

            return response()->json([
                'success'       => true,
                'message'       => 'API Complementos de Pago funcionando correctamente',
                'table_exists'  => $tableExists,
                'records_count' => $count,
                'timestamp'     => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /* ============================================================
     * HELPERS internos
     * ============================================================ */

    private function detectarTablaFacturas(): ?string
    {
        foreach ([
            'facturas',
            'facturacion_facturas',
            'facturas_clientes',
            'cfdi_facturas',
            'facturas_emitidas',
        ] as $t) {
            if (Schema::hasTable($t)) return $t;
        }
        return null;
    }

    private function detectarColumnaCliente(string $tabla): ?string
    {
        foreach (['contacto_id', 'cliente_id', 'id_cliente', 'receptor_id'] as $c) {
            if (Schema::hasColumn($tabla, $c)) return $c;
        }
        return null;
    }

    private function validarFacturaDeCliente(int $facturaId, int $clienteId): bool
    {
        $tabla = $this->detectarTablaFacturas();
        if (!$tabla) return true;

        $colCliente = $this->detectarColumnaCliente($tabla);
        if (!$colCliente) return true;

        $colPk = Schema::hasColumn($tabla, 'factura_id') ? 'factura_id' : 'id';

        return DB::table($tabla)
            ->where($colPk, $facturaId)
            ->where($colCliente, $clienteId)
            ->exists();
    }
}
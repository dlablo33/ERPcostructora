<?php

namespace App\Http\Controllers\RH;

use App\Http\Controllers\Controller;
use App\Mail\ReciboNominaMail;
use App\Models\ReciboNomina;
use App\Models\Nomina;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Services\Cfdi\Nominas;
use App\Services\Cfdi\Representacion;

class ReciboNominaController extends Controller
{
    /**
     * Listado principal de recibos de nómina.
     */
    public function index(Request $request)
{
    try {
        $query = ReciboNomina::query()->with(['empleado']);

        // -------- Filtros --------
        if ($request->filled('periodo')) {
            $query->where('periodo', $request->periodo);
        }

        if ($request->filled('anio')) {
            $query->whereYear('fecha_pago', $request->anio);
        }

        if ($request->filled('estatus_timbrado')) {
            $query->where('estatus_timbrado', $request->estatus_timbrado);
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('folio', 'like', "%{$buscar}%")
                  ->orWhere('empleado_nombre', 'like', "%{$buscar}%")
                  ->orWhere('rfc', 'like', "%{$buscar}%")
                  ->orWhere('uuid', 'like', "%{$buscar}%");
            });
        }

        // -------- Ordenamiento --------
        $sortBy    = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $columnasPermitidas = [
            'folio', 'uuid', 'empleado_nombre', 'rfc', 'periodo',
            'fecha_pago', 'total_percepciones', 'total_deducciones',
            'neto_pagar', 'estatus_timbrado', 'fecha_timbrado', 'created_at',
        ];
        if (in_array($sortBy, $columnasPermitidas, true)) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $recibos = $query->paginate(25)->appends($request->query());

        // -------- KPIs --------
        $kpisQuery = clone $query;
        $kpis = [
            'total'              => (clone $kpisQuery)->count(),
            'por_timbrar'        => (clone $kpisQuery)->where('estatus_timbrado', 'Por Timbrar')->count(),
            'timbrados'          => (clone $kpisQuery)->where('estatus_timbrado', 'Timbrado')->count(),
            'cancelados'         => (clone $kpisQuery)->where('estatus_timbrado', 'Cancelado')->count(),
            'total_percepciones' => (float) (clone $kpisQuery)->sum('total_percepciones'),
            'total_deducciones'  => (float) (clone $kpisQuery)->sum('total_deducciones'),
            'total_neto'         => (float) (clone $kpisQuery)->sum('neto_pagar'),
        ];

        $resumenEstatus = [
            'timbrados'   => $kpis['timbrados'],
            'por_timbrar' => $kpis['por_timbrar'],
            'cancelados'  => $kpis['cancelados'],
        ];

        // -------- Catálogos para filtros --------
        $periodos = ReciboNomina::select('periodo')
            ->distinct()
            ->orderBy('periodo', 'desc')
            ->pluck('periodo')
            ->filter()
            ->values();

        // ⚠️ FIX: YEAR() no existe en PostgreSQL. Usar EXTRACT.
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $anioExpr = "EXTRACT(YEAR FROM fecha_pago)::int as anio";
        } elseif ($driver === 'sqlsrv') {
            $anioExpr = "YEAR(fecha_pago) as anio";
        } else {
            // mysql / mariadb / sqlite
            $anioExpr = "YEAR(fecha_pago) as anio";
        }

        $anios = ReciboNomina::selectRaw($anioExpr)
            ->whereNotNull('fecha_pago')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->filter()
            ->values();

        $filtros = [
            'periodo'          => $request->get('periodo', ''),
            'anio'             => $request->get('anio', ''),
            'estatus_timbrado' => $request->get('estatus_timbrado', ''),
            'buscar'           => $request->get('buscar', ''),
        ];

        return view('rh.nomina.recibos', compact(
            'recibos', 'kpis', 'resumenEstatus', 'periodos', 'anios', 'filtros'
        ));
    } catch (\Throwable $e) {
        Log::error('ReciboNomina@index: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        return back()->with('error', 'Error al cargar los recibos: ' . $e->getMessage());
    }
}

    /**
     * Listado de nóminas disponibles para generar recibos.
     * GET /rh/recibos/nominas
     */
    public function nominasDisponibles(Request $request)
    {
        try {
            $query = Nomina::query()
                ->with('empleado')
                ->whereDoesntHave('recibo')
                ->where('estatus', Nomina::ESTATUS_PAGADA);

            if ($request->filled('buscar')) {
                $buscar = $request->buscar;
                $query->where(function ($q) use ($buscar) {
                    $q->where('folio', 'like', "%{$buscar}%")
                      ->orWhere('empleado_nombre', 'like', "%{$buscar}%")
                      ->orWhereHas('empleado', fn ($empleado) => $empleado->where('rfc', 'like', "%{$buscar}%"));
                });
            }

            $nominas = $query->orderBy('fecha_pago', 'desc')->limit(200)->get()->map(function ($n) {
                return [
                    'id'              => $n->id,
                    'folio'           => $n->folio ?? '—',
                    'empleado_nombre' => $n->empleado_nombre ?? ($n->empleado->nombre_completo ?? '—'),
                    'neto_pagar'      => (float) ($n->neto_pagar ?? 0),
                    'fecha_pago'      => $n->fecha_pago ? Carbon::parse($n->fecha_pago)->format('Y-m-d') : null,
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => $nominas,
            ]);
        } catch (\Throwable $e) {
            Log::error('ReciboNomina@nominasDisponibles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener nóminas: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Genera recibos a partir de nóminas seleccionadas.
     * POST /rh/recibos/generar
     */
    public function generar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nomina_ids'   => 'required|array|min:1',
            'nomina_ids.*' => ['integer', Rule::exists(Nomina::class, 'id')->where('estatus', Nomina::ESTATUS_PAGADA)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos: ' . $validator->errors()->first(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $generados = 0;
            $errores   = [];

            foreach ($request->nomina_ids as $nominaId) {
                $nomina = Nomina::with('empleado')->where('estatus', Nomina::ESTATUS_PAGADA)->lockForUpdate()->find($nominaId);

                if (!$nomina) {
                    $errores[] = "Nómina pagada ID {$nominaId} no encontrada";
                    continue;
                }

                if ($nomina->tieneRecibo()) {
                    $errores[] = "Nómina {$nomina->folio} ya tiene recibo";
                    continue;
                }

                $empleado = $nomina->empleado;

                ReciboNomina::create([
                    'nomina_id'          => $nomina->id,
                    'empleado_id'        => $nomina->empleado_id,
                    'folio'              => $this->generarFolio(),
                    'uuid'               => null,
                    'empleado_nombre'    => $empleado->nombre_completo ?? $nomina->empleado_nombre,
                    'rfc'                => $empleado->rfc ?? $nomina->rfc,
                    'curp'               => $empleado->curp ?? null,
                    'nss'                => $empleado->numero_seguro_social ?? null,
                    'puesto'             => $nomina->puesto,
                    'area'               => null,
                    'periodo'            => ucfirst($nomina->periodo_tipo) . ' ' . $nomina->periodo_inicio?->format('d/m/Y') . ' - ' . $nomina->periodo_fin?->format('d/m/Y'),
                    'fecha_pago'         => $nomina->fecha_pago ?? $nomina->periodo_fin,
                    'fecha_inicio'       => $nomina->periodo_inicio,
                    'fecha_fin'          => $nomina->periodo_fin,
                    'dias_pagados'       => (int) round((float) $nomina->dias_trabajados),
                    'total_percepciones' => $nomina->total_percepciones ?? 0,
                    'total_deducciones'  => $nomina->total_deducciones ?? 0,
                    'neto_pagar'         => $nomina->neto_pagar ?? 0,
                    'estatus_timbrado'   => 'Por Timbrar',
                ]);
                $generados++;
            }

            DB::commit();

            $msg = "Se generaron {$generados} recibo(s).";
            if (!empty($errores)) {
                $msg .= ' Avisos: ' . implode('; ', $errores);
            }

            return response()->json([
                'success'   => true,
                'message'   => $msg,
                'generados' => $generados,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('ReciboNomina@generar: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al generar recibos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ver detalle de un recibo (JSON para modal).
     * GET /rh/recibos/{id}
     */
    public function show($id)
    {
        try {
            $recibo = ReciboNomina::with('empleado')->find($id);

            if (!$recibo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Recibo no encontrado',
                ], 404);
            }

            $data = [
                'id'                    => $recibo->id,
                'folio'                 => $recibo->folio,
                'uuid'                  => $recibo->uuid,
                'uuid_corto'            => $recibo->uuid ? Str::limit($recibo->uuid, 8, '…') : null,
                'empleado_nombre'       => $recibo->empleado_nombre,
                'rfc'                   => $recibo->rfc,
                'curp'                  => $recibo->curp,
                'nss'                   => $recibo->nss,
                'puesto'                => $recibo->puesto,
                'area'                  => $recibo->area,
                'periodo'               => $recibo->periodo,
                'fecha_pago'            => $recibo->fecha_pago ? Carbon::parse($recibo->fecha_pago)->toDateString() : null,
                'fecha_pago_formateada' => $recibo->fecha_pago ? Carbon::parse($recibo->fecha_pago)->format('d/m/Y') : '—',
                'fecha_inicio'          => $recibo->fecha_inicio ? Carbon::parse($recibo->fecha_inicio)->toDateString() : null,
                'fecha_fin'             => $recibo->fecha_fin ? Carbon::parse($recibo->fecha_fin)->toDateString() : null,
                'dias_pagados'          => (int) ($recibo->dias_pagados ?? 0),
                'total_percepciones'    => (float) $recibo->total_percepciones,
                'total_deducciones'     => (float) $recibo->total_deducciones,
                'neto_pagar'            => (float) $recibo->neto_pagar,
                'estatus_timbrado'      => $recibo->estatus_timbrado,
                'estatus_color'         => $this->colorEstatus($recibo->estatus_timbrado),
                'estatus_text_color'    => $this->textColorEstatus($recibo->estatus_timbrado),
                'estatus_icono'         => $this->iconoEstatus($recibo->estatus_timbrado),
                'fecha_timbrado'        => $recibo->fecha_timbrado ? Carbon::parse($recibo->fecha_timbrado)->toDateTimeString() : null,
                'observaciones'         => $recibo->observaciones,
            ];

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('ReciboNomina@show: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar el recibo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Timbra uno o varios recibos.
     * POST /rh/recibos/timbrar
     */
    public function timbrar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:recibos_nomina,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // El recibo se timbra a través de su nómina: CFDI 4.0 tipo N con complemento de nómina 1.2
        $timbrados = 0;
        $errores = [];
        foreach (ReciboNomina::whereIn('id', $request->ids)->get() as $recibo) {
            if ($recibo->estatus_timbrado !== ReciboNomina::ESTATUS_POR_TIMBRAR) {
                $errores[] = "Recibo {$recibo->folio} no está 'Por Timbrar'";
                continue;
            }
            $nomina = $recibo->nomina_id ? Nomina::find($recibo->nomina_id) : null;
            if (!$nomina) {
                $errores[] = "Recibo {$recibo->folio}: no tiene una nómina calculada";
                continue;
            }
            $r = Nominas::timbrar($nomina);
            $r['success'] ? $timbrados++ : $errores[] = "Recibo {$recibo->folio}: {$r['error']}";
        }

        if ($timbrados === 0) {
            return response()->json(['success' => false, 'message' => 'No se timbró ningún recibo. ' . implode('; ', $errores)], 422);
        }
        return response()->json([
            'success' => true,
            'message' => "Se timbraron {$timbrados} recibo(s)." . (!empty($errores) ? ' Avisos: ' . implode('; ', $errores) : ''),
        ]);
    }

    /**
     * Cancela el timbrado de un recibo.
     * POST /rh/recibos/{id}/cancelar
     */
    public function cancelar(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'motivo'            => 'required|string|min:2|max:255',
            'motivo_sat'        => 'nullable|in:01,02,03,04',
            'folio_sustitucion' => 'nullable|string|max:40',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Motivo inválido: ' . $validator->errors()->first()], 422);
        }
        $recibo = ReciboNomina::find($id);
        if (!$recibo) return response()->json(['success' => false, 'message' => 'Recibo no encontrado'], 404);
        if ($recibo->estatus_timbrado !== ReciboNomina::ESTATUS_TIMBRADO) {
            return response()->json(['success' => false, 'message' => "Solo se pueden cancelar recibos con estatus 'Timbrado'. Actual: {$recibo->estatus_timbrado}"], 422);
        }

        $nomina = $recibo->nomina_id ? Nomina::find($recibo->nomina_id) : null;
        if (!$nomina || $nomina->uuid !== $recibo->uuid || !$nomina->xml) {
            // Recibos de la versión anterior (UUID simulado): no existe timbre real que cancelar ante el SAT
            $recibo->update([
                'estatus_timbrado' => ReciboNomina::ESTATUS_CANCELADO,
                'cancelado_por' => auth()->id(),
                'motivo_cancelacion' => $request->motivo,
                'observaciones' => trim(($recibo->observaciones ?? '') . "\n[Cancelado " . now()->format('d/m/Y H:i') . "] Sin timbre real. Motivo: " . $request->motivo),
            ]);
            return response()->json(['success' => true, 'message' => "Recibo {$recibo->folio} cancelado (no tenía timbre real)."]);
        }
        $motivoSat = $request->input('motivo_sat') ?: (preg_match('/^0[1-4]$/', trim($request->motivo)) ? trim($request->motivo) : '02');
        $r = Nominas::cancelar($nomina, $motivoSat, $request->input('folio_sustitucion'));
        if (!$r['success']) return response()->json(['success' => false, 'message' => $r['error']], 422);
        $recibo->refresh()->update([
            'observaciones' => trim(($recibo->observaciones ?? '') . "\n[Cancelado " . now()->format('d/m/Y H:i') . "] Motivo: " . $request->motivo),
        ]);
        return response()->json(['success' => true, 'message' => "Recibo {$recibo->folio} cancelado ante el SAT."]);
    }

    /**
     * Re-timbra un recibo cancelado.
     * POST /rh/recibos/{id}/retimbrar
     */
    public function retimbrar($id)
    {
        $recibo = ReciboNomina::find($id);
        if (!$recibo) return response()->json(['success' => false, 'message' => 'Recibo no encontrado'], 404);
        if ($recibo->estatus_timbrado !== ReciboNomina::ESTATUS_CANCELADO) {
            return response()->json(['success' => false, 'message' => "Solo se pueden re-timbrar recibos 'Cancelado'. Actual: {$recibo->estatus_timbrado}"], 422);
        }
        $nomina = $recibo->nomina_id ? Nomina::find($recibo->nomina_id) : null;
        if (!$nomina) return response()->json(['success' => false, 'message' => 'El recibo no tiene una nómina calculada'], 422);
        // Se emite un CFDI nuevo (UUID nuevo) con el cálculo vigente de la nómina
        $r = Nominas::timbrar($nomina);
        return response()->json(['success' => $r['success'], 'message' => $r['success']
            ? "Recibo {$recibo->folio} timbrado de nuevo. UUID {$r['uuid']}" : $r['error']], $r['success'] ? 200 : 422);
    }

    /**
     * Actualiza un recibo (solo si está Por Timbrar).
     * PUT /rh/recibos/{id}
     */
    public function update(Request $request, $id)
    {
        $recibo = ReciboNomina::find($id);

        if (!$recibo) {
            return response()->json(['success' => false, 'message' => 'Recibo no encontrado'], 404);
        }

        if ($recibo->estatus_timbrado !== 'Por Timbrar') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden editar recibos con estatus "Por Timbrar".',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'empleado_nombre'    => 'required|string|max:255',
            'rfc'                => 'required|string|max:13',
            'curp'               => 'nullable|string|max:18',
            'puesto'             => 'nullable|string|max:255',
            'area'               => 'nullable|string|max:255',
            'total_percepciones' => 'required|numeric|min:0',
            'total_deducciones'  => 'required|numeric|min:0',
            'neto_pagar'         => 'required|numeric|min:0',
            'observaciones'      => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $recibo->update($validator->validated());

            return response()->json([
                'success' => true,
                'message' => 'Recibo actualizado correctamente.',
                'data'    => $recibo->fresh(),
            ]);
        } catch (\Throwable $e) {
            Log::error("ReciboNomina@update id={$id}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Elimina un recibo (solo si está Por Timbrar).
     * DELETE /rh/recibos/{id}
     */
    public function destroy($id)
    {
        try {
            $recibo = ReciboNomina::find($id);

            if (!$recibo) {
                return response()->json(['success' => false, 'message' => 'Recibo no encontrado'], 404);
            }

            if ($recibo->estatus_timbrado !== 'Por Timbrar') {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden eliminar recibos con estatus "Por Timbrar".',
                ], 422);
            }

            $folio = $recibo->folio;
            $recibo->delete();

            return response()->json([
                'success' => true,
                'message' => "Recibo {$folio} eliminado correctamente.",
            ]);
        } catch (\Throwable $e) {
            Log::error("ReciboNomina@destroy id={$id}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Descarga PDF del recibo.
     * GET /rh/recibos/{id}/pdf
     */
    public function pdf($id)
    {
        try {
            $recibo = ReciboNomina::with('empleado')->find($id);

            if (!$recibo) {
                abort(404, 'Recibo no encontrado');
            }

            $nomina = $recibo->nomina_id ? Nomina::find($recibo->nomina_id) : null;
            if ($nomina && $nomina->xml && $nomina->uuid === $recibo->uuid) return Representacion::nomina($nomina);

            // Si no tienes DomPDF instalado, comenta esto y devuelve un HTML
            // composer require barryvdh/laravel-dompdf
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('rh.recibos.pdf', compact('recibo'))
                ->setPaper('letter', 'portrait');

            return $pdf->download("recibo-{$recibo->folio}.pdf");
        } catch (\Throwable $e) {
            Log::error("ReciboNomina@pdf id={$id}: " . $e->getMessage());
            abort(500, 'Error al generar PDF: ' . $e->getMessage());
        }
    }

    /**
     * Envía el recibo por correo.
     * POST /rh/recibos/{id}/enviar
     */
    public function enviarCorreo($id)
    {
        try {
            $recibo = ReciboNomina::with(['empleado', 'nomina'])->find($id);

            if (!$recibo) {
                return response()->json(['success' => false, 'message' => 'Recibo no encontrado'], 404);
            }

            $email = $recibo->empleado?->correo;
            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El empleado no tiene un correo válido en la plantilla.',
                ], 422);
            }

            $nomina = $recibo->nomina;
            if ($recibo->estatus_timbrado !== 'Timbrado' || !$recibo->uuid
                || !$nomina?->xml || $nomina->uuid !== $recibo->uuid) {
                return response()->json([
                    'success' => false,
                    'message' => 'El envío requiere un recibo timbrado con su XML asociado.',
                ], 422);
            }

            $mailer = config('mail.default');
            $configuracion = config("mail.mailers.{$mailer}", []);
            $transportes = [$configuracion['transport'] ?? null];
            foreach ($configuracion['mailers'] ?? [] as $alterno) {
                $transportes[] = config("mail.mailers.{$alterno}.transport");
            }
            if (array_intersect($transportes, [null, 'log', 'array'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Configura un transporte de correo real para enviar recibos de nómina.',
                ], 503);
            }

            $pdf = Representacion::nomina($nomina)->getContent();
            $folio = preg_replace('/[^\w-]/', '_', $recibo->folio);
            $enviado = Mail::to($email)->send(new ReciboNominaMail($folio, $pdf, $nomina->xml));

            if (!$enviado) {
                return response()->json(['success' => false, 'message' => 'El transporte no confirmó el envío del recibo.'], 503);
            }

            return response()->json([
                'success' => true,
                'message' => 'El recibo fue enviado al correo registrado del empleado.',
            ]);
        } catch (\Throwable $e) {
            Log::error("ReciboNomina@enviarCorreo id={$id}", ['tipo' => get_class($e)]);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar el recibo. Revisa la configuración del correo o vuelve a intentarlo.',
            ], 500);
        }
    }

    /**
     * Exporta a Excel respetando filtros activos.
     * GET /rh/recibos/exportar
     */
    public function exportar(Request $request)
    {
        try {
            // Si tienes maatwebsite/excel instalado, usa la clase Export.
            // Si no, este fallback genera un CSV simple que SÍ descarga bien.
            if (class_exists(\App\Exports\RecibosNominaExport::class)) {
                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\RecibosNominaExport($request->all()),
                    'recibos-nomina-' . now()->format('Ymd-His') . '.xlsx'
                );
            }

            // Fallback CSV
            $query = ReciboNomina::query();

            if ($request->filled('periodo')) {
                $query->where('periodo', $request->periodo);
            }
            if ($request->filled('anio')) {
                $query->whereYear('fecha_pago', $request->anio);
            }
            if ($request->filled('estatus_timbrado')) {
                $query->where('estatus_timbrado', $request->estatus_timbrado);
            }
            if ($request->filled('buscar')) {
                $b = $request->buscar;
                $query->where(function ($q) use ($b) {
                    $q->where('folio', 'like', "%{$b}%")
                      ->orWhere('empleado_nombre', 'like', "%{$b}%")
                      ->orWhere('rfc', 'like', "%{$b}%");
                });
            }

            $recibos = $query->orderBy('created_at', 'desc')->get();
            $filename = 'recibos-nomina-' . now()->format('Ymd-His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];

            $callback = function () use ($recibos) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 para Excel
                fputcsv($out, [
                    'Folio', 'UUID', 'Empleado', 'RFC', 'Período',
                    'Fecha Pago', 'Percepciones', 'Deducciones', 'Neto',
                    'Estatus', 'Fecha Timbrado'
                ]);
                foreach ($recibos as $r) {
                    fputcsv($out, [
                        $r->folio,
                        $r->uuid,
                        $r->empleado_nombre,
                        $r->rfc,
                        $r->periodo,
                        $r->fecha_pago,
                        $r->total_percepciones,
                        $r->total_deducciones,
                        $r->neto_pagar,
                        $r->estatus_timbrado,
                        $r->fecha_timbrado,
                    ]);
                }
                fclose($out);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            Log::error('ReciboNomina@exportar: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Error al exportar: ' . $e->getMessage());
        }
    }

    // ==========================================================
    // Helpers internos
    // ==========================================================

    private function generarFolio(): string
    {
        $anio = now()->format('Y');
        $ultimo = ReciboNomina::whereYear('created_at', now()->year)->count() + 1;
        return sprintf('REC-%s-%05d', $anio, $ultimo);
    }

    private function colorEstatus(string $estatus): string
    {
        switch ($estatus) {
            case 'Timbrado':    return '#28a745';
            case 'Por Timbrar': return '#ffc107';
            case 'Cancelado':   return '#dc3545';
            case 'Error':       return '#6c757d';
            default:            return '#6c757d';
        }
    }

    private function textColorEstatus(string $estatus): string
    {
        return $estatus === 'Por Timbrar' ? '#212529' : '#ffffff';
    }

    private function iconoEstatus(string $estatus): string
    {
        switch ($estatus) {
            case 'Timbrado':    return 'fa-check-circle';
            case 'Por Timbrar': return 'fa-clock';
            case 'Cancelado':   return 'fa-times-circle';
            case 'Error':       return 'fa-exclamation-triangle';
            default:            return 'fa-circle';
        }
    }
}
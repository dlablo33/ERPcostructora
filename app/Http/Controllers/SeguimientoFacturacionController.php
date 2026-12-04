<?php

namespace App\Http\Controllers;

use App\Exports\TablaExport;
use App\Http\Controllers\Facturacion\PendienteFacturacionController;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * BI → Facturación → Seguimiento.
 * Recorre el ciclo de ingreso: lo pendiente por facturar (estimaciones y notas de venta),
 * las facturas emitidas a clientes y su cobranza (contrarecibos aplicados y saldo).
 */
class SeguimientoFacturacionController extends Controller
{
    private const ESTATUS = [1 => 'Pendiente', 2 => 'Pagada', 10 => 'Timbrando', 19 => 'Timbrada', 21 => 'Cancelada'];

    public function index()
    {
        return view('bi.facturacion.seguimiento', [
            'proyectos' => DB::table('proyectos')->whereNull('deleted_at')->orderBy('nombre')->get(['id', 'nombre']),
            'clientes' => DB::table('contactos')->whereNull('deleted_at')->orderBy('razon_social')->get(['contacto_id', 'razon_social']),
        ]);
    }

    public function data(Request $request)
    {
        return response()->json(['success' => true] + $this->construir($request));
    }

    public function excel(Request $request)
    {
        $d = $this->construir($request);
        $filas = array_map(fn ($r) => [
            $r['cliente'], $r['proyecto'], $r['etapa'], $r['concepto'], $r['fecha_origen'],
            $r['factura'], $r['fecha_factura'], $r['vencimiento'], $r['facturado'],
            $r['cobros_texto'], $r['cobrado'], $r['saldo'], $r['estatus'],
        ], $d['registros']);

        return Excel::download(new TablaExport(
            ['Cliente', 'Proyecto', 'Etapa', 'Concepto', 'Fecha origen', 'Factura', 'Fecha factura', 'Vencimiento',
                'Facturado / Por facturar', 'Cobros', 'Cobrado', 'Saldo', 'Estatus'],
            $filas,
            'Seguimiento de facturación ' . $d['periodo']['inicio'] . ' a ' . $d['periodo']['fin'],
            [8, 10, 11],
            [8, 10, 11],
        ), 'seguimiento_facturacion_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function pdf(Request $request)
    {
        $d = $this->construir($request);
        $m = fn ($v) => '$' . number_format((float) $v, 2);
        $k = $d['kpis'];

        return Pdf::loadView('pdfs.reporte-tabla', [
            'titulo' => 'Seguimiento de facturación',
            'subtitulo' => 'Periodo: ' . $d['periodo']['inicio'] . ' a ' . $d['periodo']['fin']
                . ' · Por facturar ' . $m($k['por_facturar']) . ' · Facturado ' . $m($k['facturado'])
                . ' · Cobrado ' . $m($k['cobrado']) . ' · Saldo ' . $m($k['saldo']),
            'columnas' => [
                ['label' => 'Cliente', 'width' => '15%'], ['label' => 'Proyecto', 'width' => '13%'],
                ['label' => 'Concepto', 'width' => '14%'], ['label' => 'Factura', 'width' => '8%'],
                ['label' => 'Fecha', 'width' => '8%'], ['label' => 'Monto', 'align' => 'right', 'width' => '10%'],
                ['label' => 'Cobros', 'width' => '12%'], ['label' => 'Cobrado', 'align' => 'right', 'width' => '10%'],
                ['label' => 'Saldo', 'align' => 'right', 'width' => '10%'],
            ],
            'filas' => array_map(fn ($r) => [
                $r['cliente'], $r['proyecto'], $r['concepto'], $r['factura'] ?: '—',
                $r['fecha_factura'] ?: $r['fecha_origen'], $m($r['facturado']), $r['cobros_texto'] ?: '—',
                $m($r['cobrado']), $m($r['saldo']),
            ], $d['registros']),
            'nota' => 'Estatus de cobranza: ' . collect($d['registros'])->countBy('estatus')
                ->map(fn ($n, $e) => "$e: $n")->implode(' · '),
        ])->setPaper('letter', 'landscape')->stream('seguimiento_facturacion.pdf');
    }

    private function construir(Request $request): array
    {
        $fecha = fn ($v, $def) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $def;
        $inicio = $fecha($request->get('fecha_inicio'), now()->startOfYear()->toDateString());
        $fin = $fecha($request->get('fecha_fin'), now()->endOfYear()->toDateString());
        $proyecto = $request->filled('proyecto_id') ? (int) $request->get('proyecto_id') : null;
        $cliente = $request->filled('cliente_id') ? (int) $request->get('cliente_id') : null;
        $hoy = now()->toDateString();

        // ---- Facturas de cliente (ingreso) no canceladas ----
        $q = DB::table('facturas as f')
            ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'f.proyecto_id', '=', 'p.id')
            ->leftJoin('cat_series as s', 'f.cat_serie_id', '=', 's.cat_serie_id')
            ->whereNull('f.deleted_at')
            ->where('f.tipo_comprobante', 'I')
            ->where('f.tipo_factura', 'cliente')
            ->where('f.estatus', '!=', 21)
            ->where('f.total', '>', 0)
            ->whereBetween('f.fecha', [$inicio, $fin]);
        if ($proyecto) $q->where('f.proyecto_id', $proyecto);
        if ($cliente) $q->where('f.contacto_id', $cliente);

        $facturas = $q->orderBy('f.fecha')->orderBy('f.factura_id')->get([
            'f.factura_id', 'f.folio', 's.serie', 'f.fecha', 'f.fecha_vencimiento', 'f.total', 'f.saldo_disponible',
            'f.estatus', 'f.tipo_cambio', 'f.cat_monedas_clave as moneda', 'f.proyecto_id', 'f.contacto_id',
            'c.razon_social as cliente', 'p.nombre as proyecto',
        ]);

        $cobros = DB::table('contrarecibo_facturas as cf')
            ->join('contrarecibos as cr', 'cf.contrarecibo_id', '=', 'cr.contrarecibo_id')
            ->whereIn('cf.factura_id', $facturas->pluck('factura_id')->all() ?: [0])
            ->orderBy('cr.fecha_pago')
            ->get(['cf.factura_id', 'cr.folio', 'cr.fecha_pago', 'cr.forma_pago', 'cf.monto_aplicado'])
            ->groupBy('factura_id');

        $registros = [];
        foreach ($facturas as $f) {
            $tc = ($f->moneda && $f->moneda !== 'MXN' && (float) $f->tipo_cambio > 0) ? (float) $f->tipo_cambio : 1;
            $total = round((float) $f->total * $tc, 2);
            $saldo = round(max(0, (float) $f->saldo_disponible) * $tc, 2);
            $cobrado = round($total - $saldo, 2);
            $lista = ($cobros[$f->factura_id] ?? collect())->map(fn ($c) => [
                'folio' => $c->folio, 'fecha' => substr((string) $c->fecha_pago, 0, 10),
                'forma_pago' => $c->forma_pago, 'monto' => round((float) $c->monto_aplicado * $tc, 2),
            ])->values()->all();
            $vence = $f->fecha_vencimiento ? substr((string) $f->fecha_vencimiento, 0, 10) : null;

            if ($saldo <= 0) $estatus = 'Cobrada';
            elseif ($vence && $vence < $hoy) $estatus = 'Vencida';
            elseif ($cobrado > 0) $estatus = 'Cobro parcial';
            else $estatus = 'Por cobrar';

            $registros[] = [
                'etapa' => 'Facturado',
                'cliente' => $f->cliente ?: 'Sin cliente',
                'proyecto' => $f->proyecto ?: 'Sin proyecto',
                'concepto' => 'Factura ' . mb_strtolower(self::ESTATUS[$f->estatus] ?? 'Pendiente'),
                'fecha_origen' => substr((string) $f->fecha, 0, 10),
                'factura_id' => $f->factura_id,
                'factura' => trim(($f->serie ? $f->serie . '-' : '') . $f->folio),
                'fecha_factura' => substr((string) $f->fecha, 0, 10),
                'vencimiento' => $vence,
                'facturado' => $total,
                'cobros' => $lista,
                'cobros_texto' => $lista
                    ? implode(', ', array_map(fn ($c) => $c['folio'] . ' (' . $c['fecha'] . ')', $lista))
                    : ($cobrado > 0 ? 'Saldada sin recibo registrado' : ''),
                'cobrado' => $cobrado,
                'saldo' => $saldo,
                'estatus' => $estatus,
                'estatus_factura' => self::ESTATUS[$f->estatus] ?? 'Pendiente',
            ];
        }

        // ---- Pendiente por facturar (estimaciones y notas de venta sin factura) ----
        $pendientes = (new PendienteFacturacionController())->getData(new Request(array_filter([
            'fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'proyecto_id' => $proyecto, 'cliente_id' => $cliente,
        ])))->getData(true)['data'] ?? [];

        foreach ($pendientes as $p) {
            if ((float) ($p['monto'] ?? 0) <= 0) continue;
            $registros[] = [
                'etapa' => 'Por facturar',
                'cliente' => ($p['cliente'] ?? '') ?: 'Sin cliente',
                'proyecto' => ($p['proyecto'] ?? '') ?: 'Sin proyecto',
                'concepto' => $p['concepto'] ?? 'Pendiente',
                'fecha_origen' => substr((string) ($p['fecha_estimacion'] ?? ''), 0, 10),
                'factura_id' => null,
                'factura' => '',
                'fecha_factura' => '',
                'vencimiento' => !empty($p['fecha_limite']) ? substr((string) $p['fecha_limite'], 0, 10) : null,
                'facturado' => round((float) $p['monto'], 2),
                'cobros' => [],
                'cobros_texto' => '',
                'cobrado' => 0,
                'saldo' => 0,
                'estatus' => 'Por facturar',
                'estatus_factura' => '',
            ];
        }

        usort($registros, fn ($a, $b) => [$a['cliente'], $a['fecha_origen']] <=> [$b['cliente'], $b['fecha_origen']]);

        $col = collect($registros);
        $fact = $col->where('etapa', 'Facturado');
        $porFacturar = $col->where('etapa', 'Por facturar');

        return [
            'periodo' => ['inicio' => $inicio, 'fin' => $fin],
            'kpis' => [
                'por_facturar' => round($porFacturar->sum('facturado'), 2),
                'facturado' => round($fact->sum('facturado'), 2),
                'cobrado' => round($fact->sum('cobrado'), 2),
                'saldo' => round($fact->sum('saldo'), 2),
                'vencido' => round($fact->where('estatus', 'Vencida')->sum('saldo'), 2),
                'n_por_facturar' => $porFacturar->count(),
                'n_facturas' => $fact->count(),
                'n_cobradas' => $fact->where('estatus', 'Cobrada')->count(),
                'n_parciales' => $fact->where('estatus', 'Cobro parcial')->count(),
                'n_vencidas' => $fact->where('estatus', 'Vencida')->count(),
                'n_clientes' => $col->pluck('cliente')->unique()->count(),
                'n_proyectos' => $col->pluck('proyecto')->unique()->count(),
                'n_cobros' => $fact->sum(fn ($r) => count($r['cobros'])),
            ],
            'registros' => $registros,
        ];
    }
}

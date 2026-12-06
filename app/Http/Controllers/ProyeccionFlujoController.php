<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Facturacion\PendienteFacturacionController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BI → Cobranza → Proyección de Flujo.
 *
 * Ingresos esperados: facturas de cliente con saldo (a su vencimiento) y lo pendiente por
 * facturar (estimaciones / notas de venta, cobro estimado 30 días después de su fecha límite).
 * Egresos esperados: programación de pagos con saldo, facturas de proveedor con saldo y
 * gastos fijos recurrentes. Lo ya vencido se proyecta al primer mes del periodo.
 */
class ProyeccionFlujoController extends Controller
{
    private const DIAS_CREDITO = 30;

    public function index()
    {
        return view('bi.cobranza.proyecciones', [
            'proyectos' => DB::table('proyectos')->whereNull('deleted_at')->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function data(Request $request)
    {
        $fecha = fn ($v, $def) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $def;
        $inicio = $fecha($request->get('fecha_inicio'), now()->startOfMonth()->toDateString());
        $fin = $fecha($request->get('fecha_fin'), now()->addMonths(5)->endOfMonth()->toDateString());
        if ($inicio > $fin) [$inicio, $fin] = [$fin, $inicio];
        $proyecto = $request->filled('proyecto_id') ? (int) $request->get('proyecto_id') : null;
        $hoy = now()->toDateString();

        $partidas = collect()
            ->merge($this->cuentasPorCobrar($proyecto))
            ->merge($this->porFacturar($proyecto))
            ->merge($this->pagosProgramados($proyecto))
            ->merge($this->facturasProveedor($proyecto))
            ->merge($this->gastosFijos($proyecto, $inicio, $fin));

        // Lo vencido (o esperado antes del inicio) se proyecta al inicio del periodo.
        $partidas = $partidas
            ->map(function ($p) use ($inicio, $hoy) {
                $p['vencido'] = $p['fecha'] < $hoy;
                $p['fecha_proyectada'] = max($p['fecha'], $inicio);
                return $p;
            })
            ->filter(fn ($p) => $p['monto'] > 0 && $p['fecha_proyectada'] <= $fin)
            ->sortBy('fecha_proyectada')
            ->values();

        $ingresos = $partidas->where('tipo', 'ingreso');
        $egresos = $partidas->where('tipo', 'egreso');
        $saldoBancos = (float) DB::table('cuentas_bancarias')->whereNull('deleted_at')->sum('saldo_actual');

        // Serie mensual con saldo acumulado
        $meses = [];
        $acumulado = $saldoBancos;
        for ($m = Carbon::parse($inicio)->startOfMonth(); $m->toDateString() <= $fin; $m->addMonth()) {
            $clave = $m->format('Y-m');
            $delMes = $partidas->filter(fn ($p) => substr($p['fecha_proyectada'], 0, 7) === $clave);
            $ing = round($delMes->where('tipo', 'ingreso')->sum('monto'), 2);
            $egr = round($delMes->where('tipo', 'egreso')->sum('monto'), 2);
            $acumulado += $ing - $egr;
            $meses[] = [
                'mes' => $clave,
                'etiqueta' => ucfirst($m->locale('es')->translatedFormat('M Y')),
                'ingresos' => $ing,
                'egresos' => $egr,
                'neto' => round($ing - $egr, 2),
                'saldo' => round($acumulado, 2),
            ];
        }

        $agrupar = fn ($col, $campo) => $col->groupBy($campo)
            ->map(fn ($g, $k) => ['nombre' => $k, 'monto' => round($g->sum('monto'), 2), 'cantidad' => $g->count()])
            ->sortByDesc('monto')->values();

        $porProyecto = $partidas->groupBy('proyecto')->map(fn ($g, $k) => [
            'nombre' => $k,
            'ingresos' => round($g->where('tipo', 'ingreso')->sum('monto'), 2),
            'egresos' => round($g->where('tipo', 'egreso')->sum('monto'), 2),
        ])->map(fn ($r) => $r + ['neto' => round($r['ingresos'] - $r['egresos'], 2)])
            ->sortByDesc(fn ($r) => $r['ingresos'] + $r['egresos'])->values();

        $totIng = round($ingresos->sum('monto'), 2);
        $totEgr = round($egresos->sum('monto'), 2);

        return response()->json([
            'success' => true,
            'periodo' => ['inicio' => $inicio, 'fin' => $fin],
            'kpis' => [
                'saldo_bancos' => round($saldoBancos, 2),
                'ingresos' => $totIng,
                'egresos' => $totEgr,
                'neto' => round($totIng - $totEgr, 2),
                'saldo_final' => round($saldoBancos + $totIng - $totEgr, 2),
                'ingresos_vencidos' => round($ingresos->where('vencido', true)->sum('monto'), 2),
                'egresos_vencidos' => round($egresos->where('vencido', true)->sum('monto'), 2),
                'n_ingresos' => $ingresos->count(),
                'n_egresos' => $egresos->count(),
            ],
            'meses' => $meses,
            'composicion' => [
                'ingresos' => $agrupar($ingresos, 'categoria'),
                'egresos' => $agrupar($egresos, 'categoria'),
            ],
            'por_proyecto' => $porProyecto,
            'partidas' => $partidas,
        ]);
    }

    private function partida(string $tipo, string $categoria, $fecha, float $monto, array $extra): array
    {
        return [
            'tipo' => $tipo,
            'categoria' => $categoria,
            'fecha' => substr((string) $fecha, 0, 10),
            'monto' => round($monto, 2),
            'proyecto' => $extra['proyecto'] ?? null ?: 'Sin proyecto',
            'tercero' => $extra['tercero'] ?? null ?: '—',
            'concepto' => $extra['concepto'] ?? $categoria,
            'referencia' => $extra['referencia'] ?? '',
            'estatus' => $extra['estatus'] ?? '',
        ];
    }

    private function cuentasPorCobrar(?int $proyecto)
    {
        $q = DB::table('facturas as f')
            ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'f.proyecto_id', '=', 'p.id')
            ->whereNull('f.deleted_at')
            ->where('f.tipo_factura', 'cliente')
            ->where('f.tipo_comprobante', 'I')
            ->where('f.estatus', '!=', 21)
            ->where('f.saldo_disponible', '>', 0);
        if ($proyecto) $q->where('f.proyecto_id', $proyecto);

        return $q->get(['f.folio', 'f.fecha', 'f.fecha_vencimiento', 'f.saldo_disponible', 'f.tipo_cambio',
            'f.cat_monedas_clave as moneda', 'c.razon_social', 'p.nombre as proyecto'])
            ->map(function ($f) {
                $tc = ($f->moneda && $f->moneda !== 'MXN' && (float) $f->tipo_cambio > 0) ? (float) $f->tipo_cambio : 1;
                $vence = $f->fecha_vencimiento ?: Carbon::parse($f->fecha)->addDays(self::DIAS_CREDITO)->toDateString();
                return $this->partida('ingreso', 'Facturas por cobrar', $vence, (float) $f->saldo_disponible * $tc, [
                    'proyecto' => $f->proyecto, 'tercero' => $f->razon_social,
                    'concepto' => 'Cobro factura ' . $f->folio, 'referencia' => $f->folio, 'estatus' => 'Facturado',
                ]);
            });
    }

    private function porFacturar(?int $proyecto)
    {
        $req = new Request(array_filter(['proyecto_id' => $proyecto]));
        $items = (new PendienteFacturacionController())->getData($req)->getData(true)['data'] ?? [];

        return collect($items)->map(function ($i) {
            $base = $i['fecha_limite'] ?? null ?: ($i['fecha_estimacion'] ?? null) ?: now()->toDateString();
            return $this->partida('ingreso',
                ($i['tipo'] ?? '') === 'adicional' ? 'Notas de venta por facturar' : 'Estimaciones por facturar',
                Carbon::parse($base)->addDays(self::DIAS_CREDITO)->toDateString(),
                (float) ($i['monto'] ?? 0), [
                    'proyecto' => $i['proyecto'] ?? null, 'tercero' => $i['cliente'] ?? null,
                    'concepto' => $i['concepto'] ?? 'Por facturar', 'estatus' => 'Por facturar',
                ]);
        });
    }

    private function pagosProgramados(?int $proyecto)
    {
        $q = DB::table('programacion_pagos as pp')
            ->leftJoin('proveedores as pr', 'pp.proveedor_id', '=', 'pr.id')
            ->leftJoin('proyectos as p', 'pp.proyecto_id', '=', 'p.id')
            ->whereNull('pp.deleted_at')
            ->whereNotIn('pp.estatus', ['Pagado', 'Cancelado'])
            ->whereRaw('COALESCE(pp.saldo, pp.monto) > 0');
        if ($proyecto) $q->where('pp.proyecto_id', $proyecto);

        return $q->get(['pp.folio', 'pp.estatus', 'pp.descripcion', 'pp.fecha', 'pp.fecha_estimada_pago',
            DB::raw('COALESCE(pp.saldo, pp.monto) as pendiente'), 'pr.nombre as proveedor', 'p.nombre as proyecto'])
            ->map(fn ($r) => $this->partida('egreso', 'Pagos programados', $r->fecha_estimada_pago ?: $r->fecha,
                (float) $r->pendiente, [
                    'proyecto' => $r->proyecto, 'tercero' => $r->proveedor,
                    'concepto' => trim($r->folio . ' ' . $r->descripcion), 'referencia' => $r->folio, 'estatus' => $r->estatus,
                ]));
    }

    private function facturasProveedor(?int $proyecto)
    {
        $q = DB::table('facturas as f')
            ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->leftJoin('proyectos as p', 'f.proyecto_id', '=', 'p.id')
            ->whereNull('f.deleted_at')
            ->where('f.tipo_factura', 'proveedor')
            ->where('f.estatus', '!=', 21)
            ->where('f.saldo_disponible', '>', 0);
        if ($proyecto) $q->where('f.proyecto_id', $proyecto);

        return $q->get(['f.folio', 'f.fecha', 'f.fecha_vencimiento', 'f.saldo_disponible', 'c.razon_social', 'p.nombre as proyecto'])
            ->map(fn ($f) => $this->partida('egreso', 'Facturas de proveedor',
                $f->fecha_vencimiento ?: Carbon::parse($f->fecha)->addDays(self::DIAS_CREDITO)->toDateString(),
                (float) $f->saldo_disponible, [
                    'proyecto' => $f->proyecto, 'tercero' => $f->razon_social,
                    'concepto' => 'Pago factura ' . $f->folio, 'referencia' => $f->folio, 'estatus' => 'Por pagar',
                ]));
    }

    /** Genera las ocurrencias de cada gasto fijo activo dentro del periodo. */
    private function gastosFijos(?int $proyecto, string $inicio, string $fin)
    {
        $q = DB::table('gastos_fijos as g')
            ->leftJoin('proveedores as pr', 'g.proveedor_id', '=', 'pr.id')
            ->leftJoin('proyectos as p', 'g.proyecto_id', '=', 'p.id')
            ->whereNull('g.deleted_at')
            ->where('g.estatus', 'Activo')
            ->where('g.importe', '>', 0);
        if ($proyecto) $q->where('g.proyecto_id', $proyecto);

        $pasos = \App\Models\CatalogoAdministracion::opciones('periodicidad', true)
            ->keyBy(fn ($opcion) => mb_strtolower($opcion->clave));
        $hoy = now()->toDateString();
        $out = collect();

        foreach ($q->get(['g.descripcion', 'g.importe', 'g.fecha_inicio', 'g.fecha_fin', 'g.periodicidad', 'g.dia_cobro',
            'pr.nombre as proveedor', 'p.nombre as proyecto']) as $g) {
            $periodicidad = $pasos->get(mb_strtolower((string) $g->periodicidad));
            $dias = $periodicidad?->unidad === 'dias' ? $periodicidad->intervalo : 0;
            $meses = $dias ? 0 : ($periodicidad?->intervalo ?? 1);
            $limite = min($fin, $g->fecha_fin ?: $fin);
            $f = Carbon::parse($g->fecha_inicio ?: $inicio);
            if ($meses && $g->dia_cobro) $f->day(min((int) $g->dia_cobro, $f->daysInMonth));
            // Solo ocurrencias desde hoy (o el inicio del periodo si es futuro): las pasadas ya se pagaron como gasto.
            $desde = max($inicio, $hoy);
            for ($n = 0; $f->toDateString() <= $limite && $n < 400; $n++) {
                if ($f->toDateString() >= $desde) {
                    $out->push($this->partida('egreso', 'Gastos fijos', $f->toDateString(), (float) $g->importe, [
                        'proyecto' => $g->proyecto, 'tercero' => $g->proveedor,
                        'concepto' => $g->descripcion . ' (' . ($periodicidad?->nombre ?? ($g->periodicidad ?: 'Mensual')) . ')', 'estatus' => 'Recurrente',
                    ]));
                }
                $dias ? $f->addDays($dias) : $f->addMonthsNoOverflow($meses);
            }
        }

        return $out;
    }
}

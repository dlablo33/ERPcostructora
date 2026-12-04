<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BI → Cobranza → Historial de Pagos.
 * Fuente: depósitos de Tesorería (ingresos aplicados a cuentas bancarias).
 */
class HistorialPagosController extends Controller
{
    public function index()
    {
        return view('bi.cobranza.historial', [
            'proyectos' => DB::table('proyectos')->whereNull('deleted_at')->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'tiposIngreso' => DB::table('tipos_ingreso')->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'cuentasBancarias' => $this->cuentas()->get(),
        ]);
    }

    public function data(Request $request)
    {
        $fecha = fn ($v, $def) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $def;
        $inicio = $fecha($request->get('fecha_inicio'), now()->startOfYear()->toDateString());
        $fin = $fecha($request->get('fecha_fin'), now()->endOfYear()->toDateString());

        $base = DB::table('depositos as d')
            ->leftJoin('proyectos as p', 'd.proyecto_id', '=', 'p.id')
            ->leftJoin('tipos_ingreso as ti', 'd.tipo_ingreso_id', '=', 'ti.id')
            ->leftJoin('cuentas_bancarias as cb', 'd.cuenta_bancaria_id', '=', 'cb.id')
            ->leftJoin('bancos as b', 'cb.banco_id', '=', 'b.id')
            ->whereNull('d.deleted_at')
            ->whereBetween('d.fecha', [$inicio, $fin]);

        foreach (['proyecto_id', 'tipo_ingreso_id', 'cuenta_bancaria_id'] as $campo) {
            if ($request->filled($campo)) {
                $campo === 'proyecto_id' && $request->get($campo) === 'sin'
                    ? $base->whereNull('d.proyecto_id')
                    : $base->where("d.$campo", (int) $request->get($campo));
            }
        }
        if ($request->filled('buscar')) {
            $t = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->get('buscar')) . '%';
            $base->where(fn ($q) => $q->where('d.folio', 'ILIKE', $t)->orWhere('d.concepto', 'ILIKE', $t)
                ->orWhere('d.referencia', 'ILIKE', $t)->orWhere('p.nombre', 'ILIKE', $t)->orWhere('ti.nombre', 'ILIKE', $t));
        }

        $cuentaNombre = "COALESCE(b.nombre, 'Banco') || ' - ' || COALESCE(cb.numero_cuenta, '')";
        $registros = (clone $base)
            ->select('d.id', 'd.folio', 'd.fecha', 'd.monto', 'd.concepto', 'd.referencia', 'd.estatus', 'd.observaciones',
                'p.nombre as proyecto', 'ti.nombre as tipo_ingreso', DB::raw("$cuentaNombre as cuenta"))
            ->orderByDesc('d.fecha')->orderByDesc('d.id')
            ->get()
            ->map(function ($r) {
                $r->monto = (float) $r->monto;
                return $r;
            });

        $total = $registros->sum('monto');
        $mesFin = Carbon::parse($fin);
        $delMes = $registros->filter(fn ($r) => Carbon::parse($r->fecha)->isSameMonth($mesFin))->sum('monto');

        $agrupar = fn (string $campo) => $registros->groupBy(fn ($r) => $r->$campo ?: 'Sin asignar')
            ->map(fn ($g, $nombre) => ['nombre' => $nombre, 'total' => round($g->sum('monto'), 2), 'cantidad' => $g->count()])
            ->sortByDesc('total')->values();

        $evolucion = $registros->groupBy(fn ($r) => substr($r->fecha, 0, 7))
            ->map(fn ($g, $mes) => ['mes' => $mes, 'total' => round($g->sum('monto'), 2), 'cantidad' => $g->count()])
            ->sortKeys()->values();

        return response()->json([
            'success' => true,
            'periodo' => ['inicio' => $inicio, 'fin' => $fin],
            'kpis' => [
                'total' => round($total, 2),
                'del_mes' => round($delMes, 2),
                'mes' => $mesFin->format('Y-m'),
                'promedio' => $registros->count() ? round($total / $registros->count(), 2) : 0,
                'cantidad' => $registros->count(),
            ],
            'evolucion' => $evolucion,
            'por_cuenta' => $agrupar('cuenta'),
            'por_tipo' => $agrupar('tipo_ingreso'),
            'por_proyecto' => $agrupar('proyecto'),
            'registros' => $registros,
        ]);
    }

    private function cuentas()
    {
        return DB::table('cuentas_bancarias as cb')
            ->leftJoin('bancos as b', 'cb.banco_id', '=', 'b.id')
            ->whereNull('cb.deleted_at')
            ->orderBy('b.nombre')
            ->select('cb.id', DB::raw("COALESCE(b.nombre, 'Banco') || ' - ' || COALESCE(cb.numero_cuenta, '') as nombre"));
    }
}

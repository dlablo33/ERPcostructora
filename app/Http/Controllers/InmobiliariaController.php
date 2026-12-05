<?php

namespace App\Http\Controllers;

use App\Services\Inmuebles\Contabilidad;
use App\Services\Inmuebles\Indicadores;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** BI y contabilidad del giro inmobiliario (fase 5): tablero de indicadores y cierre contable mensual. */
class InmobiliariaController extends Controller
{
    public function bi(Request $request)
    {
        $anio = (int) $request->input('anio', now()->year);
        if ($anio < 2000 || $anio > now()->year + 1) $anio = now()->year;
        return view('inmobiliaria.bi', ['datos' => Indicadores::calcular($anio)]);
    }

    public function contabilidad(Request $request)
    {
        $periodo = $this->periodo($request->input('periodo'));
        return view('inmobiliaria.contabilidad', ['paquete' => $this->paquete($periodo), 'catalogo' => $this->catalogo()]);
    }

    public function vistaPrevia(Request $request)
    {
        return response()->json(['success' => true] + $this->paquete($this->periodo($request->input('periodo'))));
    }

    public function guardarCuentas(Request $request)
    {
        $request->validate(['cuentas' => 'required|array']);
        Contabilidad::guardarCuentas($request->input('cuentas'));
        return response()->json(['success' => true, 'message' => 'Cuentas guardadas'] + $this->paquete($this->periodo($request->input('periodo'))));
    }

    public function crearCuentas(Request $request)
    {
        $creadas = Contabilidad::crearFaltantes();
        return response()->json(['success' => true, 'catalogo' => $this->catalogo(),
            'message' => $creadas ? 'Cuentas creadas: ' . implode(', ', $creadas) : 'Todas las cuentas ya estaban asignadas']
            + $this->paquete($this->periodo($request->input('periodo'))));
    }

    public function generar(Request $request)
    {
        $d = $request->validate(['periodo' => 'required|date_format:Y-m', 'proyectos' => 'nullable|array', 'proyectos.*' => 'integer']);
        $periodo = $this->periodo($d['periodo']);
        $r = Contabilidad::generar($periodo, $d['proyectos'] ?? null);
        if (!$r['polizas'] && $r['omitidos']) throw ValidationException::withMessages(['cierre' => $r['omitidos']]);
        $msg = $r['polizas'] ? count($r['polizas']) . ' póliza(s) generadas' : 'No había movimientos por registrar';
        return response()->json(['success' => true, 'message' => $msg, 'omitidos' => $r['omitidos']] + $this->paquete($periodo));
    }

    public function deshacer(Request $request, $poliza)
    {
        Contabilidad::deshacer((int) $poliza);
        return response()->json(['success' => true, 'message' => 'Póliza del cierre eliminada'] + $this->paquete($this->periodo($request->input('periodo'))));
    }

    private function periodo(?string $p): string
    {
        if (!$p || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p)) return now()->format('Y-m');
        return $p > now()->format('Y-m') ? now()->format('Y-m') : $p;
    }

    private function paquete(string $periodo): array
    {
        $polizas = DB::table('polizas_contables as p')->leftJoin('proyectos as pr', 'pr.id', '=', 'p.proyecto_id')
            ->where('p.origen', Contabilidad::ORIGEN)->whereNull('p.deleted_at')->orderByDesc('p.fecha')->orderByDesc('p.poliza_contable_id')->limit(200)
            ->get(['p.poliza_contable_id as id', 'p.folio', 'p.fecha', 'p.descripcion', 'p.total_debe', 'p.proyecto_id', 'pr.nombre as proyecto']);
        $movs = DB::table('movimientos_poliza as m')->leftJoin('cuentas_contables as c', 'c.id', '=', 'm.cuenta_contable_id')
            ->whereIn('m.poliza_contable_id', $polizas->pluck('id'))->whereNull('m.deleted_at')
            ->get(['m.poliza_contable_id', 'm.debe', 'm.haber', 'c.codigo', 'c.nombre'])->groupBy('poliza_contable_id');
        // La última de cada proyecto es la que se puede deshacer
        $ultimas = $polizas->groupBy('proyecto_id')->map(fn ($g) => $g->first()->id)->values()->all();
        return [
            'periodo' => $periodo, 'fecha' => Contabilidad::fechaCierre($periodo),
            'cierre' => Contabilidad::preparar($periodo),
            'cuentas' => Contabilidad::cuentas(),
            'saldos' => Contabilidad::saldos(),
            'polizas' => $polizas->map(fn ($p) => (array) $p + ['ultima' => in_array($p->id, $ultimas, true),
                'movimientos' => ($movs[$p->id] ?? collect())->map(fn ($m) => (array) $m)->values()])->values(),
        ];
    }

    private function catalogo(): array
    {
        return [
            'conceptos' => collect(Contabilidad::CUENTAS)->map(fn ($c, $k) => ['clave' => $k, 'codigo' => $c[0], 'nombre' => $c[1], 'tipo' => $c[2], 'uso' => $c[4]])->values(),
            'cuentas' => DB::table('cuentas_contables')->whereNull('deleted_at')->where('activa', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre', 'tipo']),
            'url_polizas' => route('conta.polizas'),
        ];
    }
}

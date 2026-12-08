<?php

namespace App\Http\Controllers;

use App\Models\Inmueble;
use App\Services\Rentas\Contabilidad;
use App\Services\Rentas\Indicadores;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Rentas, fase 4: tablero de rentas y cierre contable mensual del arrendamiento. */
class RentasAnalisisController extends Controller
{
    public function tablero(Request $request)
    {
        $anio = (int) $request->input('anio', now()->year);
        if ($anio < 2000 || $anio > now()->year + 1) $anio = now()->year;
        return view('rentas.tablero', ['datos' => Indicadores::calcular($anio)]);
    }

    public function contabilidad(Request $request)
    {
        return view('rentas.contabilidad', ['paquete' => $this->paquete($this->periodo($request->input('periodo'))), 'catalogo' => $this->catalogo()]);
    }

    public function vistaPrevia(Request $request)
    {
        return response()->json(['success' => true] + $this->paquete($this->periodo($request->input('periodo'))));
    }

    public function guardarCuentas(Request $request)
    {
        $request->validate(['cuentas' => 'required|array']);
        Contabilidad::guardarCuentas($request->input('cuentas'));
        return $this->ok('Cuentas guardadas', $request);
    }

    public function crearCuentas(Request $request)
    {
        $creadas = Contabilidad::crearFaltantes();
        return response()->json(['success' => true, 'catalogo' => $this->catalogo(),
            'message' => $creadas ? 'Cuentas creadas: ' . implode(', ', $creadas) : 'Todas las cuentas ya estaban asignadas']
            + $this->paquete($this->periodo($request->input('periodo'))));
    }

    public function parametros(Request $request)
    {
        $d = $request->validate(['tasa' => 'required|numeric|min:0|max:100', 'terreno_pct' => 'required|numeric|min:0|max:100'],
            [], ['tasa' => 'la tasa de depreciación', 'terreno_pct' => 'el % de terreno']);
        Contabilidad::guardarParametros($d);
        return $this->ok('Parámetros guardados', $request);
    }

    public function terreno(Request $request, $inmueble)
    {
        $d = $request->validate(['terreno_pct' => 'nullable|numeric|min:0|max:100'], [], ['terreno_pct' => 'el % de terreno']);
        $i = Inmueble::findOrFail($inmueble);
        Contabilidad::guardarTerreno($i, isset($d['terreno_pct']) ? (float) $d['terreno_pct'] : null);
        return $this->ok("Terreno de {$i->clave} actualizado", $request);
    }

    public function generar(Request $request)
    {
        $d = $request->validate(['periodo' => 'required|date_format:Y-m']);
        $p = Contabilidad::generar($this->periodo($d['periodo']));
        return $this->ok($p ? "Póliza {$p['folio']} generada" : 'No había movimientos por registrar', $request, $d['periodo']);
    }

    public function deshacer(Request $request, $poliza)
    {
        Contabilidad::deshacer((int) $poliza);
        return $this->ok('Póliza del cierre eliminada', $request);
    }

    private function ok(string $mensaje, Request $request, ?string $periodo = null)
    {
        return response()->json(['success' => true, 'message' => $mensaje] + $this->paquete($this->periodo($periodo ?? $request->input('periodo'))));
    }

    private function periodo(?string $p): string
    {
        if (!$p || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p)) return now()->format('Y-m');
        return $p > now()->format('Y-m') ? now()->format('Y-m') : $p;
    }

    private function paquete(string $periodo): array
    {
        $polizas = DB::table('polizas_contables')->where('origen', Contabilidad::ORIGEN)->whereNull('deleted_at')
            ->orderByDesc('fecha')->orderByDesc('poliza_contable_id')->limit(120)
            ->get(['poliza_contable_id as id', 'folio', 'fecha', 'descripcion', 'total_debe']);
        $movs = DB::table('movimientos_poliza as m')->leftJoin('cuentas_contables as c', 'c.id', '=', 'm.cuenta_contable_id')
            ->whereIn('m.poliza_contable_id', $polizas->pluck('id'))->whereNull('m.deleted_at')
            ->get(['m.poliza_contable_id', 'm.debe', 'm.haber', 'c.codigo', 'c.nombre'])->groupBy('poliza_contable_id');
        $ultima = $polizas->first()?->id;
        return [
            'periodo' => $periodo,
            'cierre' => Contabilidad::preparar($periodo),
            'cuentas' => Contabilidad::cuentas(),
            'parametros' => Contabilidad::parametros(),
            'saldos' => Contabilidad::saldos(),
            'polizas' => $polizas->map(fn ($p) => (array) $p + ['ultima' => $p->id === $ultima,
                'movimientos' => ($movs[$p->id] ?? collect())->map(fn ($m) => (array) $m)->values()])->values(),
        ];
    }

    private function catalogo(): array
    {
        return [
            'conceptos' => collect(Contabilidad::CUENTAS)->map(fn ($c, $k) => ['clave' => $k, 'codigo' => $c[0], 'nombre' => $c[1], 'tipo' => $c[2], 'uso' => $c[4]])->values(),
            'cuentas' => DB::table('cuentas_contables')->whereNull('deleted_at')->where('activa', true)->orderBy('codigo')->get(['id', 'codigo', 'nombre', 'tipo']),
            'url_polizas' => route('conta.polizas'),
            'url_inmobiliaria' => route('inmobiliaria.contabilidad'),
        ];
    }
}

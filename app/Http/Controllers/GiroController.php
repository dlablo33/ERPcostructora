<?php

namespace App\Http\Controllers;

use App\Support\Giro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Configuración › Giro de la empresa. */
class GiroController extends Controller
{
    public function index()
    {
        $porModalidad = DB::table('proyectos')->whereNull('deleted_at')
            ->selectRaw("coalesce(modalidad, 'obra_terceros') as modalidad, count(*) as total")
            ->groupBy('modalidad')->pluck('total', 'modalidad');

        $enRenta = DB::table('inmuebles')->whereNull('deleted_at')->whereIn('destino', ['renta', 'ambos'])->count();

        return view('config.giro', [
            'enRenta' => $enRenta,
            'giros' => Giro::GIROS,
            'activos' => Giro::activos(),
            'modalidades' => Giro::MODALIDADES,
            'porModalidad' => $porModalidad,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'giros' => 'required|array|min:1',
            'giros.*' => 'in:' . implode(',', array_keys(Giro::GIROS)),
        ], ['giros.required' => 'Elige al menos un giro.', 'giros.min' => 'Elige al menos un giro.']);

        // No se puede quitar un giro que tiene proyectos vigentes: se perderían de vista sus opciones
        $enUso = [];
        foreach (Giro::GIROS as $clave => $g) {
            if (in_array($clave, $data['giros'], true) || $clave === 'constructora') continue;
            if ($g['modalidad'] === null) {
                // Arrendamiento: no tiene modalidad de proyecto; se protege por los inmuebles rentados
                if (DB::table('inmuebles')->whereNull('deleted_at')->where('estatus', 'rentado')->exists()) $enUso[] = $g['nombre'];
                continue;
            }
            if (DB::table('proyectos')->whereNull('deleted_at')->where('modalidad', $g['modalidad'])->exists()) {
                $enUso[] = $g['nombre'];
            }
        }
        if ($enUso) {
            return response()->json(['success' => false,
                'message' => 'No se puede desactivar ' . implode(' y ', $enUso) . ': hay proyectos de esa modalidad o inmuebles rentados.'], 422);
        }

        $activos = Giro::guardar($data['giros'], auth()->id());
        return response()->json(['success' => true, 'message' => 'Giro actualizado', 'activos' => $activos]);
    }
}

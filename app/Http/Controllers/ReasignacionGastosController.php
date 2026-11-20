<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GastoProyecto;
use App\Models\GastoReasignacion;
use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Models\CategoriaGasto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReasignacionGastosController extends Controller
{
    public function index()
    {
        $gastos = GastoProyecto::with(['proyecto', 'proveedor', 'categoria', 'creador'])
            ->orderBy('fecha', 'desc')
            ->get()
            ->map(function ($g) {
                return [
                    'id'           => $g->id,
                    'folio'        => $g->folio,
                    'fecha'        => $g->fecha ? \Carbon\Carbon::parse($g->fecha)->format('Y-m-d') : null,
                    'proyecto_id'  => $g->proyecto_id,
                    'proyecto'     => $g->proyecto->nombre ?? 'Sin proyecto',
                    'proveedor_id' => $g->proveedor_id,
                    'proveedor'    => $g->proveedor->nombre ?? 'Sin proveedor',
                    'categoria_id' => $g->categoria_id,
                    'categoria'    => $g->categoria->nombre ?? 'Sin categoría',
                    'partida'      => $g->partida,
                    'notas'        => $g->notas,
                    'monto'        => (float) $g->monto,
                    'estatus'      => $g->estatus,
                    'avance'       => $g->avance,
                    'creado_por'   => $g->creador->name ?? 'Sistema',
                    'created_by'   => $g->created_by,
                ];
            });

        $proyectos   = Proyecto::orderBy('nombre')->get(['id', 'nombre']);
        $proveedores = Proveedor::orderBy('nombre')->get(['id', 'nombre']);
        $categorias  = CategoriaGasto::orderBy('nombre')->get(['id', 'nombre']);

        return view('administracion.presupuestos.reasignacion', compact(
            'gastos', 'proyectos', 'proveedores', 'categorias'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'gasto_proyecto_id'    => 'required|exists:gastos_proyecto,id',
            'proyecto_destino_id'  => 'required|exists:proyectos,id',
            'proveedor_destino_id' => 'nullable|exists:proveedores,id',
            'motivo'               => 'nullable|string|max:500',
        ]);

        $gasto = GastoProyecto::findOrFail($data['gasto_proyecto_id']);

        DB::transaction(function () use ($gasto, $data) {
            GastoReasignacion::create([
                'gasto_proyecto_id'    => $gasto->id,
                'proyecto_origen_id'   => $gasto->proyecto_id,
                'proyecto_destino_id'  => $data['proyecto_destino_id'],
                'proveedor_origen_id'  => $gasto->proveedor_id,
                'proveedor_destino_id' => $data['proveedor_destino_id'] ?? null,
                'monto'                => $gasto->monto,
                'motivo'               => $data['motivo'] ?? null,
                'reasignado_por'       => Auth::id(),
            ]);

            $gasto->proyecto_id = $data['proyecto_destino_id'];
            if (!empty($data['proveedor_destino_id'])) {
                $gasto->proveedor_id = $data['proveedor_destino_id'];
            }
            $gasto->save();
        });

        return response()->json(['ok' => true, 'msg' => 'Gasto reasignado correctamente.']);
    }

    public function update(Request $request, $id)
    {
        $gasto = GastoProyecto::findOrFail($id);

        $data = $request->validate([
            'estatus' => 'sometimes|string|max:50',
            'notas'   => 'sometimes|nullable|string',
            'monto'   => 'sometimes|numeric|min:0',
            'partida' => 'sometimes|nullable|string|max:255',
        ]);

        $gasto->update($data);

        return response()->json(['ok' => true, 'msg' => 'Gasto actualizado.']);
    }

    public function destroy($id)
    {
        $gasto = GastoProyecto::findOrFail($id);
        $gasto->delete();

        return response()->json(['ok' => true, 'msg' => 'Gasto eliminado.']);
    }
}
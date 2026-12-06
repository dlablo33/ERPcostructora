<?php

namespace App\Http\Controllers;

use App\Models\CatalogoAdministracion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogoAdministracionController extends Controller
{
    public function pantalla(Request $request)
    {
        $administrador = in_array($request->user()?->rol, ['Administrador', 'admin', 'super_admin'], true);
        $grupos = $administrador ? CatalogoAdministracion::GRUPOS : [];
        $grupo = $request->query('grupo');
        $catalogos = $grupos ? CatalogoAdministracion::query()->orderBy('nombre')->get()->groupBy('grupo') : collect();

        return view('administracion.cuentasavanzadas.cuentasavanzadas', [
            'gruposInternos' => $grupos,
            'catalogosInternos' => $catalogos,
            'grupoActivo' => is_string($grupo) && isset($grupos[$grupo]) ? $grupo : null,
        ]);
    }

    public function index(Request $request)
    {
        $grupo = $request->query('grupo', 'periodicidad');
        abort_unless(is_string($grupo) && isset(CatalogoAdministracion::GRUPOS[$grupo]), 404);

        return redirect()->route('admin.catalogos.index', compact('grupo'));
    }

    public function store(Request $request, string $grupo)
    {
        abort_unless(isset(CatalogoAdministracion::GRUPOS[$grupo]), 404);

        $maximo = $grupo === 'periodicidad' ? 20 : 50;
        $clave = $request->input('clave');
        if (is_string($clave)) {
            $request->merge(['clave' => match ($grupo) {
                'flujo' => strtoupper($clave),
                default => strtolower($clave),
            }]);
        }

        $datos = $this->validar($request, $grupo, [
            'bail', 'required', 'string', "max:{$maximo}", 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/D',
            Rule::unique(CatalogoAdministracion::class, 'clave')->where('grupo', $grupo),
            function ($atributo, $valor, $error) use ($grupo) {
                if (CatalogoAdministracion::where('grupo', $grupo)
                    ->whereRaw('LOWER(clave) = ?', [strtolower($valor)])->exists()) {
                    $error('La clave ya existe en este catálogo.');
                }
            },
        ]);

        CatalogoAdministracion::create(array_merge($datos, ['grupo' => $grupo, 'activo' => true]));

        return $this->respuesta($request, $grupo, 'Opción registrada.');
    }

    public function update(Request $request, CatalogoAdministracion $opcion)
    {
        $grupo = $opcion->grupo;
        $datos = $this->validar($request, $grupo);
        $datos['activo'] = $request->boolean('activo');

        $opcion->update($datos);

        return $this->respuesta($request, $grupo, 'Opción actualizada.');
    }

    private function respuesta(Request $request, string $grupo, string $mensaje)
    {
        $request->session()->flash('catalogo_status', $mensaje);
        $url = route('admin.catalogos.index', compact('grupo'), false);

        return $request->expectsJson()
            ? response()->json(['url' => $url])
            : redirect($url);
    }

    private function validar(Request $request, string $grupo, ?array $reglasClave = null): array
    {
        $reglas = ['nombre' => 'required|string|max:100', 'activo' => 'sometimes|boolean'];
        if ($reglasClave !== null) {
            $reglas['clave'] = $reglasClave;
        }
        if ($grupo === 'periodicidad') {
            $reglas['intervalo'] = 'required|integer|between:1,365';
            $reglas['unidad'] = 'required|in:dias,meses';
        }

        return $request->validate($reglas);
    }
}

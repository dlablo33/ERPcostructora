<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Models\Config\CompanyInfo;
use App\Models\Facturacion\DatosGenerales;
use App\Services\Cfdi\Catalogos;
use App\Services\Cfdi\Csd;
use App\Services\Cfdi\Emisor;
use App\Services\Cfdi\PacSw;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Configuración → Empresa → Facturación electrónica: la empresa captura sus datos fiscales de emisor,
 * sube su CSD (.cer, .key y contraseña) y sus credenciales del PAC, y prueba que todo funcione.
 */
class EmisorCfdiController extends Controller
{
    public function estado(Request $request)
    {
        $emisores = DatosGenerales::where('activo', true)->orderBy('datos_generales_id')->get();
        $sel = $emisores->firstWhere('datos_generales_id', (int) $request->input('emisor')) ?? $emisores->first();
        return response()->json([
            'success'   => true,
            'emisores'  => $emisores->map(fn ($e) => ['id' => $e->datos_generales_id, 'nombre' => $e->razon_social, 'rfc' => $e->rfc])->values(),
            'emisor'    => $sel ? $this->paquete($sel) : null,
            'regimenes' => Catalogos::regimenes(),
            'empresa'   => $this->empresa(),
        ]);
    }

    public function guardarDatos(Request $request)
    {
        $d = $request->validate([
            'id'            => 'nullable|integer|exists:datos_generales,datos_generales_id',
            'razon_social'  => 'required|string|max:150',
            'rfc'           => ['required', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}$/iu'],
            'regimen'       => ['required', 'string', fn ($a, $v, $fail) => Catalogos::claveRegimenValida((string) $v) ? null : $fail('Régimen fiscal inválido')],
            'codigo_postal' => 'required|digits:5',
            'pac_ambiente'  => 'required|in:pruebas,produccion',
            'pac_usuario'   => 'nullable|string|max:150',
            'pac_password'  => 'nullable|string|max:200',
            'registro_patronal'  => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9]{1,20}$/i'],
            'riesgo_puesto'      => 'nullable|in:1,2,3,4,5',
            'entidad_federativa' => 'nullable|in:' . implode(',', array_keys(\App\Services\Cfdi\Nominas::ESTADOS)),
        ], ['rfc.regex' => 'El RFC no tiene un formato válido', 'codigo_postal.digits' => 'El código postal debe tener 5 dígitos']);

        $rfc = strtoupper(trim($d['rfc']));
        $emisor = !empty($d['id']) ? DatosGenerales::findOrFail($d['id']) : null;
        if ($emisor && $emisor->certificado_rfc && $emisor->certificado_rfc !== $rfc) {
            throw ValidationException::withMessages(['rfc' => "El CSD cargado es del RFC {$emisor->certificado_rfc}. Sube el CSD del nuevo RFC antes de cambiarlo."]);
        }
        $dup = DatosGenerales::where('rfc', $rfc)->when($emisor, fn ($q) => $q->where('datos_generales_id', '!=', $emisor->datos_generales_id))->exists();
        if ($dup) throw ValidationException::withMessages(['rfc' => 'Ya existe otro emisor con ese RFC']);

        $datos = [
            'razon_social' => mb_strtoupper(trim($d['razon_social'])),
            'rfc' => $rfc,
            'satcat_regimen_fiscal_clave' => $d['regimen'],
            'codigo_postal' => $d['codigo_postal'],
            'pac_ambiente' => $d['pac_ambiente'],
            'pac_usuario' => trim((string) ($d['pac_usuario'] ?? '')) ?: null,
            // Nómina: registro patronal del IMSS, clase de riesgo y entidad donde se presta el servicio
            'registro_patronal' => strtoupper(trim((string) ($d['registro_patronal'] ?? ''))) ?: null,
            'riesgo_puesto' => $d['riesgo_puesto'] ?? null,
            'entidad_federativa' => $d['entidad_federativa'] ?? null,
        ];
        if (($d['pac_password'] ?? '') !== '') $datos['pac_password'] = Emisor::cifrar($d['pac_password']);
        if (!$datos['pac_usuario']) $datos['pac_password'] = null;

        if ($emisor) {
            $emisor->update($datos);
        } else {
            // Primer emisor: se completa el domicilio con la información de la empresa
            $c = CompanyInfo::first();
            $emisor = DatosGenerales::create($datos + [
                'calle' => $c->calle ?? '', 'num_exterior' => $c->num_exterior ?? '', 'num_interior' => $c->num_interior ?? null,
                'colonia' => $c->colonia ?? '', 'municipio' => $c->municipio ?? '', 'estado' => $c->estado ?? '',
                'pais' => 'MEX', 'activo' => true,
            ]);
        }
        return response()->json(['success' => true, 'message' => 'Datos del emisor guardados', 'emisor' => $this->paquete($emisor->fresh())]);
    }

    public function subirCsd(Request $request)
    {
        $request->validate([
            'id'       => 'required|integer|exists:datos_generales,datos_generales_id',
            'cer'      => 'required|file|max:20',
            'key'      => 'required|file|max:20',
            'password' => 'required|string|max:200',
        ], ['cer.required' => 'Selecciona el archivo .cer', 'key.required' => 'Selecciona el archivo .key', 'password.required' => 'Escribe la contraseña de la llave privada']);

        $cerFile = $request->file('cer');
        $keyFile = $request->file('key');
        if (strtolower($cerFile->getClientOriginalExtension()) !== 'cer') throw ValidationException::withMessages(['cer' => 'El certificado debe ser un archivo .cer']);
        if (strtolower($keyFile->getClientOriginalExtension()) !== 'key') throw ValidationException::withMessages(['key' => 'La llave privada debe ser un archivo .key']);

        $emisor = DatosGenerales::findOrFail($request->input('id'));
        $cer = file_get_contents($cerFile->getRealPath());
        $key = file_get_contents($keyFile->getRealPath());
        try {
            $info = Csd::inspeccionar($cer, $key, $request->input('password'));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['csd' => $e->getMessage()]);
        }
        if ($emisor->rfc && strtoupper($emisor->rfc) !== $info['rfc']) {
            throw ValidationException::withMessages(['csd' => "El CSD es del RFC {$info['rfc']} y el emisor está capturado con {$emisor->rfc}. Corrige el RFC o sube el CSD correcto."]);
        }

        $carpeta = Emisor::carpeta($emisor->datos_generales_id);
        $anteriores = array_filter([$emisor->certificado_cer, $emisor->certificado_key]);
        $rutaCer = "{$carpeta}/{$info['no_serie']}.cer";
        $rutaKey = "{$carpeta}/{$info['no_serie']}.key.enc";
        Storage::put($rutaCer, $cer);
        Storage::put($rutaKey, Crypt::encryptString($key));   // la llave se guarda cifrada con la llave de la aplicación

        $emisor->update([
            'rfc' => $info['rfc'],
            'razon_social' => $emisor->razon_social ?: mb_strtoupper($info['nombre']),
            'certificado_cer' => $rutaCer,
            'certificado_key' => $rutaKey,
            'certificado_password' => Emisor::cifrar($request->input('password')),
            'certificado_no_serie' => $info['no_serie'],
            'certificado_rfc' => $info['rfc'],
            'certificado_vigencia_desde' => $info['desde'],
            'certificado_vigencia_hasta' => $info['hasta'],
            'certificado_subido_at' => now(),
        ]);
        foreach ($anteriores as $ruta) {
            if (!in_array($ruta, [$rutaCer, $rutaKey], true) && str_starts_with($ruta, $carpeta . '/')) Storage::delete($ruta);
        }

        return response()->json(['success' => true, 'message' => "CSD {$info['no_serie']} cargado. Vigente hasta el " . $info['hasta']->format('d/m/Y'),
            'emisor' => $this->paquete($emisor->fresh())]);
    }

    public function probar(Request $request)
    {
        $request->validate(['id' => 'required|integer|exists:datos_generales,datos_generales_id']);
        $dg = DatosGenerales::findOrFail($request->input('id'));
        $e = Emisor::para($dg);
        $pasos = [];

        $pasos[] = ['paso' => 'Datos fiscales del emisor', 'ok' => !array_filter($e->faltantes(), fn ($f) => !str_contains($f, 'CSD') && !str_contains($f, 'PAC')),
            'detalle' => implode('; ', array_filter($e->faltantes(), fn ($f) => !str_contains($f, 'CSD') && !str_contains($f, 'PAC'))) ?: "{$e->rfc} · régimen {$e->regimen} · CP {$e->cp}"];

        if ($e->tieneCsd()) {
            try {
                $info = Csd::inspeccionar($e->cerPem(), $e->keyPem(), $e->password());
                $okRfc = $info['rfc'] === $e->rfc;
                $pasos[] = ['paso' => 'Certificado de sello digital', 'ok' => $okRfc,
                    'detalle' => $okRfc ? "No. {$info['no_serie']}, vigente hasta " . $info['hasta']->format('d/m/Y') . ' · la llave y la contraseña son correctas'
                        : "El CSD es del RFC {$info['rfc']}, distinto al del emisor"];
            } catch (\Throwable $ex) {
                $pasos[] = ['paso' => 'Certificado de sello digital', 'ok' => false, 'detalle' => $ex->getMessage()];
            }
        } else {
            $pasos[] = ['paso' => 'Certificado de sello digital', 'ok' => false, 'detalle' => 'No se ha subido el CSD'];
        }

        if ($e->tienePac()) {
            try {
                $r = PacSw::para($e)->probar();
                $pasos[] = ['paso' => 'Conexión con el PAC (SW Sapien)', 'ok' => true,
                    'detalle' => 'Credenciales correctas · ambiente de ' . ($r['ambiente'] === 'produccion' ? 'producción' : 'pruebas')
                        . ($r['timbres'] !== null ? " · timbres disponibles: {$r['timbres']}" : '')];
            } catch (\Throwable $ex) {
                $pasos[] = ['paso' => 'Conexión con el PAC (SW Sapien)', 'ok' => false, 'detalle' => $ex->getMessage()];
            }
        } else {
            $pasos[] = ['paso' => 'Conexión con el PAC (SW Sapien)', 'ok' => false, 'detalle' => 'Faltan usuario y contraseña del PAC'];
        }

        $ok = !in_array(false, array_column($pasos, 'ok'), true);
        return response()->json(['success' => true, 'listo' => $ok, 'pasos' => $pasos,
            'message' => $ok ? 'Todo listo para timbrar' : 'Hay puntos por corregir']);
    }

    private function paquete(DatosGenerales $dg): array
    {
        $e = Emisor::para($dg);
        $csd = null;
        if ($e->tieneCsd()) {
            try {
                $c = Csd::datosCer($e->cerPem());
                $csd = [
                    'origen' => $e->origenCsd, 'rfc' => $c['rfc'], 'no_serie' => $c['no_serie'],
                    'desde' => $c['desde']->toDateString(), 'hasta' => $c['hasta']->toDateString(),
                    'dias' => (int) now()->startOfDay()->diffInDays($c['hasta']->copy()->startOfDay(), false),
                    'es_csd' => $c['es_csd'], 'subido' => $dg->certificado_subido_at?->format('Y-m-d H:i'),
                ];
            } catch (\Throwable $ex) {
                $csd = ['origen' => $e->origenCsd, 'error' => $ex->getMessage()];
            }
        }
        return [
            'id' => $dg->datos_generales_id,
            'razon_social' => $dg->razon_social, 'rfc' => $dg->rfc,
            'regimen' => $dg->satcat_regimen_fiscal_clave, 'codigo_postal' => $dg->codigo_postal,
            'pac_ambiente' => $dg->pac_ambiente ?: 'pruebas', 'pac_usuario' => $dg->pac_usuario,
            'pac_password_guardada' => (bool) $dg->pac_password,
            'registro_patronal' => $dg->registro_patronal, 'riesgo_puesto' => $dg->riesgo_puesto, 'entidad_federativa' => $dg->entidad_federativa,
            'pac' => ['origen' => $e->origenPac, 'ambiente' => $e->ambiente],
            'csd' => $csd,
            'series' => DB::table('cat_series')->where('datos_generales_id', $dg->datos_generales_id)->where('activo', true)
                ->orderBy('serie')->pluck('serie'),
            'faltantes' => $e->faltantes(),
        ];
    }

    private function empresa(): ?array
    {
        $c = CompanyInfo::first();
        return $c ? ['razon_social' => $c->razon_social, 'rfc' => $c->rfc, 'codigo_postal' => $c->codigo_postal] : null;
    }
}

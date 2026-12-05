<?php

namespace App\Services\Cfdi;

use App\Models\Facturacion\DatosGenerales;
use App\Models\Facturacion\Factura;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Todo lo que un emisor necesita para timbrar: datos fiscales, CSD y credenciales del PAC.
 * Lo que el emisor subió desde Configuración → Empresa tiene prioridad; si le falta el CSD o el PAC,
 * se usa la configuración del servidor (.env) como respaldo.
 */
class Emisor
{
    public ?DatosGenerales $datos;
    public string $rfc = '';
    public string $nombre = '';
    public string $regimen = '';
    public string $cp = '';

    public string $ambiente = 'pruebas';
    public string $pacUrl = '';
    public string $pacUsuario = '';
    public string $pacPassword = '';
    public string $consultaUrl = '';
    public ?string $origenPac = null;   // emisor | servidor

    public ?string $origenCsd = null;   // emisor | servidor
    private ?string $cer = null;
    private ?string $key = null;
    private string $password = '';

    public static function paraFactura(Factura $factura): self
    {
        return self::para($factura->serie?->datosGenerales);
    }

    public static function para(?DatosGenerales $dg): self
    {
        $e = new self();
        $e->datos = $dg;
        if ($dg) {
            $e->rfc = strtoupper(trim((string) $dg->rfc));
            $e->nombre = trim((string) $dg->razon_social);
            $e->regimen = (string) $dg->satcat_regimen_fiscal_clave;
            $e->cp = trim((string) $dg->codigo_postal);
        }
        $e->cargarPac();
        $e->cargarCsd();
        return $e;
    }

    /** Ruta en storage/app donde se guardan los archivos del CSD de un emisor. */
    public static function carpeta(int $datosGeneralesId): string
    {
        return 'csd/' . $datosGeneralesId;
    }

    private function cargarPac(): void
    {
        $dg = $this->datos;
        $urls = config('cfdi.pac.urls');
        $consulta = config('cfdi.pac.consulta');
        if ($dg && $dg->pac_usuario && $dg->pac_password) {
            $this->origenPac = 'emisor';
            $this->ambiente = $dg->pac_ambiente === 'produccion' ? 'produccion' : 'pruebas';
            $this->pacUrl = $urls[$this->ambiente];
            $this->pacUsuario = $dg->pac_usuario;
            $this->pacPassword = self::descifrar($dg->pac_password);
        } elseif (config('cfdi.pac.user') && config('cfdi.pac.password')) {
            $this->origenPac = 'servidor';
            $this->pacUrl = rtrim((string) config('cfdi.pac.url'), '/');
            $this->ambiente = str_contains($this->pacUrl, '.test.') ? 'pruebas' : 'produccion';
            $this->pacUsuario = (string) config('cfdi.pac.user');
            $this->pacPassword = (string) config('cfdi.pac.password');
        }
        $this->consultaUrl = $consulta[$this->ambiente];
    }

    private function cargarCsd(): void
    {
        $dg = $this->datos;
        if ($dg && $dg->certificado_cer && $dg->certificado_key && Storage::exists($dg->certificado_cer) && Storage::exists($dg->certificado_key)) {
            $this->origenCsd = 'emisor';
            $this->cer = Storage::get($dg->certificado_cer);
            $this->key = Crypt::decryptString(Storage::get($dg->certificado_key));
            $this->password = self::descifrar($dg->certificado_password);
            return;
        }
        $cerPath = (string) config('cfdi.certificates.cer_path');
        $keyPath = (string) config('cfdi.certificates.key_path');
        if ($cerPath && $keyPath && Storage::exists($cerPath) && Storage::exists($keyPath)) {
            $this->origenCsd = 'servidor';
            $this->cer = Storage::get($cerPath);
            // Para cancelar el PAC pide la .key original (DER); si existe junto al .pem, se prefiere
            $der = preg_replace('/\.pem$/', '', $keyPath);
            $this->key = ($der !== $keyPath && Storage::exists($der)) ? Storage::get($der) : Storage::get($keyPath);
            $this->password = (string) config('cfdi.certificates.password');
        }
    }

    public function tieneCsd(): bool
    {
        return $this->cer !== null && $this->key !== null;
    }

    public function tienePac(): bool
    {
        return $this->pacUsuario !== '' && $this->pacPassword !== '';
    }

    public function cerPem(): string
    {
        $this->exigirCsd();
        return Csd::cerPem($this->cer);
    }

    public function keyPem(): string
    {
        $this->exigirCsd();
        return Csd::keyPem($this->key);
    }

    public function cerDer(): string
    {
        $this->exigirCsd();
        $pem = Csd::cerPem($this->cer);
        return base64_decode(preg_replace('/-----[A-Z ]+-----|\s+/', '', $pem));
    }

    public function keyDer(): string
    {
        $this->exigirCsd();
        return Csd::keyDer($this->key);
    }

    public function password(): string
    {
        return $this->password;
    }

    /** Lista de lo que falta para poder timbrar (vacía = listo). */
    public function faltantes(): array
    {
        $f = [];
        if (!$this->datos) $f[] = 'La serie no tiene emisor (datos generales) asignado';
        if (!preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}$/u', $this->rfc)) $f[] = 'RFC del emisor inválido';
        if ($this->nombre === '') $f[] = 'Falta la razón social del emisor';
        if ($this->regimen === '') $f[] = 'Falta el régimen fiscal del emisor';
        if (!preg_match('/^\d{5}$/', $this->cp)) $f[] = 'Falta el código postal del domicilio fiscal del emisor';
        if (!$this->tieneCsd()) $f[] = 'No se ha subido el certificado de sello digital (CSD)';
        if (!$this->tienePac()) $f[] = 'Faltan las credenciales del PAC';
        return $f;
    }

    public function exigirListo(): void
    {
        if ($f = $this->faltantes()) {
            throw new RuntimeException('El emisor no está listo para timbrar: ' . implode('; ', $f) . '. Complétalo en Configuración → Empresa.');
        }
    }

    private function exigirCsd(): void
    {
        if (!$this->tieneCsd()) throw new RuntimeException('No se ha subido el certificado de sello digital (CSD) del emisor');
    }

    public static function cifrar(?string $valor): ?string
    {
        return $valor === null || $valor === '' ? null : Crypt::encryptString($valor);
    }

    /** Acepta valores cifrados y, por compatibilidad, texto plano guardado antes del cifrado. */
    public static function descifrar(?string $valor): string
    {
        if ($valor === null || $valor === '') return '';
        try {
            return Crypt::decryptString($valor);
        } catch (\Throwable) {
            return $valor;
        }
    }
}

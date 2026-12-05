<?php

namespace App\Services\Cfdi;

use RuntimeException;

/**
 * Lectura y validación del Certificado de Sello Digital (CSD) que entrega el SAT:
 * .cer en DER y .key en PKCS#8 DER cifrado con la contraseña de la llave.
 */
class Csd
{
    public static function cerPem(string $cer): string
    {
        if (str_contains($cer, '-----BEGIN CERTIFICATE-----')) return $cer;
        return "-----BEGIN CERTIFICATE-----\n" . chunk_split(base64_encode($cer), 64, "\n") . "-----END CERTIFICATE-----\n";
    }

    /** La .key del SAT es PKCS#8 cifrado en DER: basta envolverla en PEM, sin descifrarla. */
    public static function keyPem(string $key): string
    {
        if (str_contains($key, '-----BEGIN')) return $key;
        return "-----BEGIN ENCRYPTED PRIVATE KEY-----\n" . chunk_split(base64_encode($key), 64, "\n") . "-----END ENCRYPTED PRIVATE KEY-----\n";
    }

    /** DER de la llave cifrada (lo que pide el PAC para cancelar). */
    public static function keyDer(string $key): string
    {
        if (!str_contains($key, '-----BEGIN')) return $key;
        if (!preg_match('/-----BEGIN ENCRYPTED PRIVATE KEY-----(.+?)-----END ENCRYPTED PRIVATE KEY-----/s', $key, $m)) {
            throw new RuntimeException('La llave privada no está cifrada; sube el archivo .key original del SAT');
        }
        return base64_decode(preg_replace('/\s+/', '', $m[1]));
    }

    /**
     * Revisa que el par .cer/.key sirva para sellar y devuelve sus datos.
     * Lanza RuntimeException con un mensaje para el usuario si algo no cuadra.
     *
     * @return array{rfc:string, nombre:string, no_serie:string, desde:\Carbon\Carbon, hasta:\Carbon\Carbon, sucursal:string}
     */
    public static function inspeccionar(string $cer, string $key, string $password): array
    {
        [$x509, $info] = self::leer($cer);

        $subject = $info['subject'] ?? [];
        // x500UniqueIdentifier = "RFC / RFC del representante"
        $uid = $subject['x500UniqueIdentifier'] ?? ($subject['2.5.4.45'] ?? '');
        $uid = is_array($uid) ? reset($uid) : $uid;
        $rfc = strtoupper(trim(explode('/', (string) $uid)[0]));
        if ($rfc === '') throw new RuntimeException('El certificado no trae RFC: ¿es un certificado del SAT?');

        // El CSD trae la sucursal (OU); la e.firma no. Con la e.firma no se puede timbrar.
        $ou = $subject['OU'] ?? '';
        $ou = is_array($ou) ? implode(' ', $ou) : (string) $ou;
        if (trim($ou) === '') {
            throw new RuntimeException('Este certificado es de e.firma (FIEL). Para timbrar se necesita el Certificado de Sello Digital (CSD)');
        }

        $desde = \Carbon\Carbon::createFromTimestamp($info['validFrom_time_t']);
        $hasta = \Carbon\Carbon::createFromTimestamp($info['validTo_time_t']);
        if ($hasta->isPast()) throw new RuntimeException('El certificado venció el ' . $hasta->format('d/m/Y'));
        if ($desde->isFuture()) throw new RuntimeException('El certificado entra en vigor hasta el ' . $desde->format('d/m/Y'));

        $llave = @openssl_pkey_get_private(self::keyPem($key), $password);
        if (!$llave) throw new RuntimeException('La contraseña de la llave privada es incorrecta o el archivo .key está dañado');
        if (!openssl_x509_check_private_key($x509, $llave)) {
            throw new RuntimeException('La llave privada (.key) no corresponde a este certificado (.cer)');
        }

        $nombre = $subject['CN'] ?? ($subject['name'] ?? ($subject['O'] ?? ''));
        return [
            'rfc'      => $rfc,
            'nombre'   => is_array($nombre) ? reset($nombre) : (string) $nombre,
            'no_serie' => self::noSerie($info),
            'desde'    => $desde,
            'hasta'    => $hasta,
            'sucursal' => trim($ou),
        ];
    }

    /** Datos del certificado sin validar la llave (para mostrar el estado). */
    public static function datosCer(string $cer): array
    {
        [, $info] = self::leer($cer);
        $subject = $info['subject'] ?? [];
        $uid = $subject['x500UniqueIdentifier'] ?? ($subject['2.5.4.45'] ?? '');
        $uid = is_array($uid) ? reset($uid) : $uid;
        $ou = $subject['OU'] ?? '';
        return [
            'rfc'      => strtoupper(trim(explode('/', (string) $uid)[0])),
            'no_serie' => self::noSerie($info),
            'desde'    => \Carbon\Carbon::createFromTimestamp($info['validFrom_time_t']),
            'hasta'    => \Carbon\Carbon::createFromTimestamp($info['validTo_time_t']),
            'es_csd'   => trim(is_array($ou) ? implode(' ', $ou) : (string) $ou) !== '',
        ];
    }

    private static function leer(string $cer): array
    {
        $x509 = @openssl_x509_read(self::cerPem($cer));
        if (!$x509) throw new RuntimeException('El archivo .cer no es un certificado válido');
        $info = openssl_x509_parse($x509);
        if (!$info) throw new RuntimeException('No se pudo leer el certificado');
        return [$x509, $info];
    }

    /** El SAT usa como número de certificado los bytes del serial leídos como texto (20 dígitos). */
    private static function noSerie(array $info): string
    {
        $hex = $info['serialNumberHex'] ?? '';
        if ($hex === '' && isset($info['serialNumber'])) {
            $hex = self::decimalAHex((string) $info['serialNumber']);
        }
        if (strlen($hex) % 2) $hex = '0' . $hex;
        $texto = @hex2bin($hex) ?: '';
        return ctype_digit($texto) ? $texto : $hex;
    }

    private static function decimalAHex(string $dec): string
    {
        if (function_exists('gmp_init')) return gmp_strval(gmp_init($dec, 10), 16);
        if (function_exists('bcmod')) {
            $hex = '';
            while (bccomp($dec, '0') > 0) {
                $hex = dechex((int) bcmod($dec, '16')) . $hex;
                $dec = bcdiv($dec, '16', 0);
            }
            return $hex;
        }
        return '';
    }
}

<?php

namespace App\Services\Cfdi;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cliente del PAC SW Sapien (REST). Timbra XML ya sellado, cancela con CSD y consulta el estatus en el SAT.
 */
class PacSw
{
    public function __construct(private Emisor $emisor) {}

    public static function para(Emisor $emisor): self
    {
        if (!$emisor->tienePac()) throw new RuntimeException('Faltan las credenciales del PAC. Captúralas en Configuración → Empresa.');
        return new self($emisor);
    }

    private function claveToken(): string
    {
        return 'sw_token_' . md5($this->emisor->pacUrl . '|' . $this->emisor->pacUsuario . '|' . $this->emisor->pacPassword);
    }

    public function token(bool $renovar = false): string
    {
        if ($renovar) Cache::forget($this->claveToken());
        return Cache::remember($this->claveToken(), now()->addMinutes(110), function () {
            try {
                $r = Http::timeout(30)->connectTimeout(10)->acceptJson()
                    ->post($this->emisor->pacUrl . '/v2/security/authenticate', [
                        'user' => $this->emisor->pacUsuario, 'password' => $this->emisor->pacPassword,
                    ]);
            } catch (ConnectionException $e) {
                throw new RuntimeException('No hay conexión con el PAC: ' . $e->getMessage());
            }
            $data = $r->json() ?? [];
            if (!$r->successful() || ($data['status'] ?? '') !== 'success' || empty($data['data']['token'])) {
                throw new RuntimeException('El PAC rechazó las credenciales: ' . ($data['message'] ?? ('HTTP ' . $r->status())));
            }
            return $data['data']['token'];
        });
    }

    /** Ejecuta una llamada autenticada; si el token caducó, lo renueva y reintenta una vez. */
    private function llamar(callable $peticion): Response
    {
        try {
            $r = $peticion($this->token());
            if ($r->status() === 401) $r = $peticion($this->token(true));
            return $r;
        } catch (ConnectionException $e) {
            throw new RuntimeException('No hay conexión con el PAC: ' . $e->getMessage());
        }
    }

    /** Verifica que las credenciales funcionen. */
    public function probar(): array
    {
        $this->token(true);
        $saldo = null;
        try {
            $r = $this->llamar(fn ($t) => Http::withToken($t)->timeout(20)->acceptJson()
                ->get($this->emisor->pacUrl . '/management/api/balance'));
            $d = $r->json('data') ?? [];
            $saldo = $d['stampsBalance'] ?? ($d['saldoTimbres'] ?? null);
        } catch (\Throwable) {
            // El saldo es informativo: algunas cuentas no tienen acceso al servicio de saldos
        }
        return ['ok' => true, 'ambiente' => $this->emisor->ambiente, 'timbres' => $saldo];
    }

    /**
     * Timbra un XML sellado. Devuelve ['ok'=>true, 'uuid', 'cfdi', 'fechaTimbrado', ...] o ['ok'=>false, 'error', 'codigo'].
     * Si el XML ya se había timbrado (código 307), SW devuelve el timbre original y se toma como éxito.
     */
    public function timbrar(string $xml): array
    {
        $r = $this->llamar(fn ($t) => Http::withToken($t)->timeout(90)->connectTimeout(10)->acceptJson()
            ->attach('xml', $xml, 'cfdi.xml')
            ->post($this->emisor->pacUrl . '/cfdi33/stamp/v4'));

        $d = $r->json() ?? [];
        if (($d['status'] ?? '') === 'success' && !empty($d['data']['uuid'])) {
            return ['ok' => true, 'duplicado' => false] + $d['data'];
        }
        $msg = (string) ($d['message'] ?? ('HTTP ' . $r->status()));
        if (!empty($d['data']['uuid']) && !empty($d['data']['cfdi'])) {
            return ['ok' => true, 'duplicado' => true] + $d['data'];
        }
        Log::warning('PAC timbrado rechazado', ['status' => $r->status(), 'message' => $msg, 'detail' => $d['messageDetail'] ?? null]);
        return ['ok' => false, 'error' => $msg, 'detalle' => $d['messageDetail'] ?? null, 'codigo' => $this->codigo($msg)];
    }

    /** Solicita la cancelación. 201 = solicitud recibida, 202 = ya estaba cancelado. */
    public function cancelar(string $uuid, string $motivo, ?string $folioSustitucion): array
    {
        $payload = [
            'uuid'     => $uuid,
            'password' => $this->emisor->password(),
            'rfc'      => $this->emisor->rfc,
            'motivo'   => $motivo,
            'b64Cer'   => base64_encode($this->emisor->cerDer()),
            'b64Key'   => base64_encode($this->emisor->keyDer()),
        ];
        if ($motivo === '01') $payload['folioSustitucion'] = $folioSustitucion;

        $r = $this->llamar(fn ($t) => Http::withToken($t)->timeout(90)->connectTimeout(10)->acceptJson()
            ->post($this->emisor->pacUrl . '/cfdi33/cancel/csd', $payload));
        $d = $r->json() ?? [];
        if (($d['status'] ?? '') !== 'success') {
            $msg = (string) ($d['message'] ?? ('HTTP ' . $r->status()));
            return ['ok' => false, 'error' => $msg, 'detalle' => $d['messageDetail'] ?? null, 'codigo' => $this->codigo($msg)];
        }
        // El SAT puede devolver el UUID en mayúsculas
        $codigo = null;
        foreach ((array) ($d['data']['uuid'] ?? []) as $u => $c) {
            if (strcasecmp((string) $u, $uuid) === 0) { $codigo = (string) $c; break; }
        }
        if (!in_array($codigo, ['201', '202'], true)) {
            return ['ok' => false, 'codigo' => $codigo, 'error' => 'El SAT rechazó la cancelación (código ' . ($codigo ?: 'sin código') . ')'];
        }
        return ['ok' => true, 'codigo' => $codigo, 'acuse' => $d['data']['acuse'] ?? null];
    }

    /**
     * Consulta el estatus en el SAT (servicio público de consulta de CFDI).
     * Devuelve estado (Vigente | Cancelado | No Encontrado), es_cancelable y estatus_cancelacion.
     */
    public function consultar(string $rfcEmisor, string $rfcReceptor, float $total, string $uuid, ?string $sello): array
    {
        $tt = number_format($total, 6, '.', '');
        $fe = $sello ? substr($sello, -8) : '';
        $expr = '?re=' . htmlspecialchars($rfcEmisor, ENT_XML1) . '&rr=' . htmlspecialchars($rfcReceptor, ENT_XML1)
            . '&tt=' . $tt . '&id=' . strtoupper($uuid) . '&fe=' . $fe;
        $soap = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">'
            . '<soapenv:Header/><soapenv:Body><tem:Consulta><tem:expresionImpresa><![CDATA[' . $expr . ']]></tem:expresionImpresa>'
            . '</tem:Consulta></soapenv:Body></soapenv:Envelope>';
        try {
            $r = Http::timeout(30)->connectTimeout(10)->withHeaders([
                'SOAPAction' => 'http://tempuri.org/IConsultaCFDIService/Consulta',
            ])->withBody($soap, 'text/xml; charset=utf-8')->post($this->emisor->consultaUrl);
        } catch (ConnectionException $e) {
            throw new RuntimeException('No hay conexión con el servicio de consulta del SAT: ' . $e->getMessage());
        }
        if (!$r->successful()) throw new RuntimeException('Consulta SAT: HTTP ' . $r->status());

        $leer = function (string $nodo) use ($r): string {
            return preg_match('/<(?:\w+:)?' . $nodo . '>([^<]*)</', $r->body(), $m) ? html_entity_decode(trim($m[1])) : '';
        };
        $estado = $leer('Estado');
        if ($estado === '') throw new RuntimeException('Respuesta no reconocida del servicio de consulta del SAT');
        return [
            'estado'              => $estado,
            'codigo_estatus'      => $leer('CodigoEstatus'),
            'es_cancelable'       => $leer('EsCancelable'),
            'estatus_cancelacion' => $leer('EstatusCancelacion'),
        ];
    }

    private function codigo(string $msg): ?string
    {
        return preg_match('/^\s*(CFDI\d+|\d{3})\b/', $msg, $m) ? $m[1] : null;
    }
}

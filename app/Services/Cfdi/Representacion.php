<?php

namespace App\Services\Cfdi;

use App\Models\ComplementoPago;
use App\Models\Config\CompanyInfo;
use App\Models\Facturacion\Factura;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Representación impresa (PDF) de un CFDI 4.0, armada a partir del XML timbrado: lleva el código QR de verificación,
 * folio fiscal, números de certificado, sello del CFDI, sello del SAT y la cadena original del complemento de certificación.
 * Sirve para facturas (I), notas de crédito (E) y complementos de pago (P). Sin timbre se imprime un borrador sin validez fiscal.
 */
class Representacion
{
    public const URL_VERIFICACION = 'https://verificacfdi.facturaelectronica.sat.gob.mx/default.aspx';

    // ------------------------------------------------------------------ entradas

    public static function factura(Factura $factura)
    {
        $factura->loadMissing(['serie', 'contacto', 'conceptos', 'sucursal']);
        $d = $factura->xml && preg_match('/TimbreFiscalDigital/', $factura->xml)
            ? self::desdeXml($factura->xml)
            : self::borradorFactura($factura);
        $d['estatus'] = match ((int) $factura->estatus) { 21 => 'CANCELADO', 19 => 'VIGENTE', default => 'BORRADOR' };
        $d['observaciones'] = trim((string) $factura->observaciones);
        $d['cancelacion'] = DB::table('cfdi')->where('factura_id', $factura->factura_id)->value('cancelacion_estatus');
        $titulo = ($d['tipo'] === 'E' ? 'NotaCredito_' : 'Factura_') . trim(($d['serie'] ?? '') . '-' . ($d['folio'] ?? $factura->factura_id), '-');
        return self::pdf($d, $titulo);
    }

    public static function complemento(ComplementoPago $cp)
    {
        $d = $cp->xml ? self::desdeXml($cp->xml) : self::borradorComplemento($cp);
        $d['estatus'] = match ($cp->estatus) { 'Cancelado' => 'CANCELADO', 'Timbrado' => 'VIGENTE', default => 'BORRADOR' };
        $d['observaciones'] = '';
        $d['cancelacion'] = null;
        return self::pdf($d, 'ComplementoPago_' . $cp->folio);
    }

    public static function nomina(\App\Models\Nomina $n)
    {
        $d = self::desdeXml($n->xml);
        $d['estatus'] = $n->estatus_cfdi === 'Cancelada' ? 'CANCELADO' : 'VIGENTE';
        $d['observaciones'] = trim((string) $n->observaciones);
        $d['cancelacion'] = null;
        return self::pdf($d, 'Nomina_' . $n->folio);
    }

    public static function pdf(array $d, string $nombre)
    {
        $d['empresa'] = self::empresa();
        return Pdf::loadView('pdfs.cfdi-impreso', ['d' => $d])->setPaper('letter')->stream(preg_replace('/[^\w\-]/', '_', $nombre) . '.pdf');
    }

    // ------------------------------------------------------------------ lectura del XML

    public static function desdeXml(string $xml): array
    {
        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xml)) throw new \RuntimeException('El XML del comprobante no es válido');
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $xp->registerNamespace('tfd', 'http://www.sat.gob.mx/TimbreFiscalDigital');
        $xp->registerNamespace('pago20', 'http://www.sat.gob.mx/Pagos20');
        $xp->registerNamespace('nomina12', 'http://www.sat.gob.mx/nomina12');
        $at = fn (?\DOMNode $n) => $n ? collect(iterator_to_array($n->attributes))->mapWithKeys(fn ($a) => [$a->name => $a->value])->all() : [];
        $uno = fn (string $q, $ctx = null) => $xp->query($q, $ctx)->item(0);

        $c = $at($uno('/cfdi:Comprobante'));
        $emisor = $at($uno('/cfdi:Comprobante/cfdi:Emisor'));
        $receptor = $at($uno('/cfdi:Comprobante/cfdi:Receptor'));
        $tfd = $at($uno('//tfd:TimbreFiscalDigital'));

        $conceptos = [];
        foreach ($xp->query('/cfdi:Comprobante/cfdi:Conceptos/cfdi:Concepto') as $n) {
            $k = $at($n);
            $k['traslados'] = array_map($at, iterator_to_array($xp->query('cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado', $n)));
            $k['retenciones'] = array_map($at, iterator_to_array($xp->query('cfdi:Impuestos/cfdi:Retenciones/cfdi:Retencion', $n)));
            $conceptos[] = $k;
        }
        $relacionados = [];
        foreach ($xp->query('/cfdi:Comprobante/cfdi:CfdiRelacionados') as $n) {
            foreach ($xp->query('cfdi:CfdiRelacionado', $n) as $r) $relacionados[] = ['tipo' => $n->getAttribute('TipoRelacion'), 'uuid' => $r->getAttribute('UUID')];
        }
        $imp = $uno('/cfdi:Comprobante/cfdi:Impuestos');
        $traslados = array_map($at, iterator_to_array($xp->query('/cfdi:Comprobante/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado')));
        $retenciones = array_map($at, iterator_to_array($xp->query('/cfdi:Comprobante/cfdi:Impuestos/cfdi:Retenciones/cfdi:Retencion')));

        $pagos = [];
        foreach ($xp->query('//pago20:Pagos/pago20:Pago') as $p) {
            $pago = $at($p);
            $pago['documentos'] = array_map($at, iterator_to_array($xp->query('pago20:DoctoRelacionado', $p)));
            $pagos[] = $pago;
        }
        $totalesPagos = $at($uno('//pago20:Pagos/pago20:Totales'));

        $nomina = null;
        if ($nodo = $uno('//nomina12:Nomina')) {
            $lista = fn (string $q) => array_map($at, iterator_to_array($xp->query($q, $nodo)));
            $otros = [];
            foreach ($xp->query('nomina12:OtrosPagos/nomina12:OtroPago', $nodo) as $o) {
                $otros[] = $at($o) + ['SubsidioCausado' => $xp->evaluate('string(nomina12:SubsidioAlEmpleo/@SubsidioCausado)', $o)];
            }
            $nomina = $at($nodo) + [
                'emisor' => $at($uno('nomina12:Emisor', $nodo)),
                'receptor' => $at($uno('nomina12:Receptor', $nodo)),
                'percepciones_totales' => $at($uno('nomina12:Percepciones', $nodo)),
                'percepciones' => $lista('nomina12:Percepciones/nomina12:Percepcion'),
                'deducciones_totales' => $at($uno('nomina12:Deducciones', $nodo)),
                'deducciones' => $lista('nomina12:Deducciones/nomina12:Deduccion'),
                'otros_pagos' => $otros,
            ];
        }

        $sello = $c['Sello'] ?? '';
        $total = (float) ($c['Total'] ?? 0);
        // La cadena original y el QR usan el UUID tal como viene en el timbre (el sello del SAT se calculó sobre él)
        $uuidXml = $tfd['UUID'] ?? '';
        $uuid = strtoupper($uuidXml);
        $d = [
            'timbrado' => $uuid !== '',
            'tipo' => $c['TipoDeComprobante'] ?? 'I',
            'version' => $c['Version'] ?? '4.0',
            'serie' => $c['Serie'] ?? null, 'folio' => $c['Folio'] ?? null,
            'fecha' => $c['Fecha'] ?? null, 'lugar' => $c['LugarExpedicion'] ?? null,
            'forma_pago' => $c['FormaPago'] ?? null, 'metodo_pago' => $c['MetodoPago'] ?? null,
            'moneda' => $c['Moneda'] ?? 'MXN', 'tipo_cambio' => $c['TipoCambio'] ?? null, 'exportacion' => $c['Exportacion'] ?? null,
            'subtotal' => (float) ($c['SubTotal'] ?? 0), 'descuento' => (float) ($c['Descuento'] ?? 0), 'total' => $total,
            'trasladados' => $imp ? (float) $imp->getAttribute('TotalImpuestosTrasladados') : 0,
            'retenidos' => $imp ? (float) $imp->getAttribute('TotalImpuestosRetenidos') : 0,
            'traslados' => $traslados, 'retenciones' => $retenciones,
            'no_certificado' => $c['NoCertificado'] ?? null, 'sello' => $sello,
            'global' => $at($uno('/cfdi:Comprobante/cfdi:InformacionGlobal')),
            'emisor' => $emisor, 'receptor' => $receptor,
            'conceptos' => $conceptos, 'relacionados' => $relacionados,
            'pagos' => $pagos, 'totales_pagos' => $totalesPagos, 'nomina' => $nomina,
            'uuid' => $uuid, 'fecha_timbrado' => $tfd['FechaTimbrado'] ?? null, 'rfc_pac' => $tfd['RfcProvCertif'] ?? null,
            'no_certificado_sat' => $tfd['NoCertificadoSAT'] ?? null, 'sello_sat' => $tfd['SelloSAT'] ?? null,
            'cadena_tfd' => $uuid ? self::cadenaTfd($tfd) : null,
        ];
        $d['qr_url'] = $uuid ? self::urlVerificacion($uuidXml, $emisor['Rfc'] ?? '', $receptor['Rfc'] ?? '', $total, $sello) : null;
        $d['qr'] = $d['qr_url'] ? self::qr($d['qr_url']) : null;
        $d['total_letra'] = $d['tipo'] === 'P' ? null : self::letras($total, $d['moneda']);
        return $d;
    }

    /** Cadena original del complemento de certificación digital del SAT (TFD 1.1). */
    public static function cadenaTfd(array $t): string
    {
        $campos = array_filter([$t['Version'] ?? '1.1', $t['UUID'] ?? '', $t['FechaTimbrado'] ?? '', $t['RfcProvCertif'] ?? '',
            $t['Leyenda'] ?? null, $t['SelloCFD'] ?? '', $t['NoCertificadoSAT'] ?? ''], fn ($v) => $v !== null && $v !== '');
        return '||' . implode('|', $campos) . '||';
    }

    /** URL del QR según el Anexo 20 (id, re, rr, tt, fe = últimos 8 caracteres del sello). */
    public static function urlVerificacion(string $uuid, string $re, string $rr, float $total, string $sello): string
    {
        $tt = rtrim(number_format($total, 6, '.', ''), '0');
        if (str_ends_with($tt, '.')) $tt .= '0';
        return self::URL_VERIFICACION . '?id=' . $uuid . '&re=' . htmlspecialchars($re, ENT_XML1) . '&rr=' . htmlspecialchars($rr, ENT_XML1)
            . '&tt=' . $tt . '&fe=' . substr($sello, -8);
    }

    public static function qr(string $texto): string
    {
        return (new Builder(data: $texto, size: 300, margin: 0, errorCorrectionLevel: ErrorCorrectionLevel::Medium))->build()->getDataUri();
    }

    // ------------------------------------------------------------------ borradores (sin timbre)

    private static function borradorFactura(Factura $f): array
    {
        $e = Emisor::paraFactura($f);
        $cli = $f->contacto;
        $conceptos = $f->conceptos->map(function ($it) {
            $base = abs((float) $it->importe) - abs((float) $it->descuento);
            return ['ClaveProdServ' => $it->satcat_clave_productos_clave, 'Cantidad' => abs((float) $it->cantidad),
                'ClaveUnidad' => $it->satcat_unidades_clave, 'Descripcion' => $it->descripcion, 'ValorUnitario' => abs((float) $it->valor_unitario),
                'Importe' => abs((float) $it->importe), 'Descuento' => abs((float) $it->descuento), 'ObjetoImp' => '02',
                'traslados' => [['Impuesto' => '002', 'TipoFactor' => 'Tasa', 'TasaOCuota' => number_format(($it->tasa_iva ?? 16) / 100, 6), 'Base' => $base,
                    'Importe' => round($base * ($it->tasa_iva ?? 16) / 100, 2)]], 'retenciones' => []];
        })->all();
        $tipo = $f->tipo_comprobante ?: 'I';
        $total = abs((float) $f->total) + ($tipo === 'I' ? (float) $f->retencion_garantia : 0);
        return [
            'timbrado' => false, 'tipo' => $tipo, 'version' => '4.0', 'serie' => $f->serie?->serie, 'folio' => $f->folio,
            'fecha' => $f->fecha?->format('Y-m-d\TH:i:s'), 'lugar' => $f->sucursal?->codigo_postal ?: $e->cp,
            'forma_pago' => $f->satcat_formas_pago_clave, 'metodo_pago' => $tipo === 'E' ? 'PUE' : $f->satcat_metodos_pago_clave,
            'moneda' => $f->cat_monedas_clave ?: 'MXN', 'tipo_cambio' => null, 'exportacion' => '01',
            'subtotal' => abs((float) $f->subtotal), 'descuento' => abs((float) $f->descuento), 'total' => $total,
            'trasladados' => abs((float) $f->iva), 'retenidos' => (float) $f->retencion_iva + (float) $f->retencion_isr,
            'traslados' => [], 'retenciones' => array_values(array_filter([
                (float) $f->retencion_isr > 0 ? ['Impuesto' => '001', 'Importe' => (float) $f->retencion_isr] : null,
                (float) $f->retencion_iva > 0 ? ['Impuesto' => '002', 'Importe' => (float) $f->retencion_iva] : null])),
            'no_certificado' => null, 'sello' => null, 'global' => [],
            'emisor' => ['Rfc' => $e->rfc, 'Nombre' => $e->nombre, 'RegimenFiscal' => $e->regimen],
            'receptor' => ['Rfc' => $cli?->rfc, 'Nombre' => $cli?->razon_social, 'DomicilioFiscalReceptor' => $cli?->codigo_postal,
                'RegimenFiscalReceptor' => $f->satcat_regimen_fiscal_clave ?: $cli?->satcat_regimen_fiscal_clave,
                'UsoCFDI' => $tipo === 'E' ? 'G02' : ($f->satcat_uso_cfdi_clave ?: $cli?->satcat_uso_cfdi_clave)],
            'conceptos' => $conceptos, 'relacionados' => [], 'pagos' => [], 'totales_pagos' => [],
            'uuid' => null, 'fecha_timbrado' => null, 'rfc_pac' => null, 'no_certificado_sat' => null, 'sello_sat' => null,
            'cadena_tfd' => null, 'qr_url' => null, 'qr' => null, 'total_letra' => self::letras($total, $f->cat_monedas_clave ?: 'MXN'),
        ];
    }

    private static function borradorComplemento(ComplementoPago $cp): array
    {
        $docs = Pagos::documentos($cp->id);
        $primera = $docs->isNotEmpty() ? Factura::with(['serie', 'contacto'])->find($docs->first()->factura_id) : null;
        $e = Emisor::para($primera?->serie?->datosGenerales);
        $cli = $cp->cliente;
        return [
            'timbrado' => false, 'tipo' => 'P', 'version' => '4.0', 'serie' => null, 'folio' => $cp->folio,
            'fecha' => $cp->created_at?->format('Y-m-d\TH:i:s'), 'lugar' => $e->cp, 'forma_pago' => null, 'metodo_pago' => null,
            'moneda' => 'XXX', 'tipo_cambio' => null, 'exportacion' => '01', 'subtotal' => 0, 'descuento' => 0, 'total' => 0,
            'trasladados' => 0, 'retenidos' => 0, 'traslados' => [], 'retenciones' => [], 'no_certificado' => null, 'sello' => null, 'global' => [],
            'emisor' => ['Rfc' => $e->rfc, 'Nombre' => $e->nombre, 'RegimenFiscal' => $e->regimen],
            'receptor' => ['Rfc' => $cli?->rfc ?? $cp->rfc, 'Nombre' => $cli?->razon_social, 'DomicilioFiscalReceptor' => $cli?->codigo_postal,
                'RegimenFiscalReceptor' => $cli?->satcat_regimen_fiscal_clave, 'UsoCFDI' => 'CP01'],
            'conceptos' => [['ClaveProdServ' => '84111506', 'Cantidad' => 1, 'ClaveUnidad' => 'ACT', 'Descripcion' => 'Pago', 'ValorUnitario' => 0,
                'Importe' => 0, 'ObjetoImp' => '01', 'traslados' => [], 'retenciones' => []]],
            'relacionados' => [],
            'pagos' => [['FechaPago' => $cp->fecha_pago?->format('Y-m-d') . 'T12:00:00', 'FormaDePagoP' => $cp->forma_pago_sat ?: Pagos::claveForma($cp->forma_pago),
                'MonedaP' => 'MXN', 'Monto' => (float) $cp->monto, 'NumOperacion' => $cp->num_operacion,
                'documentos' => $docs->map(function ($x) use ($cp) {
                    // Aún sin timbrar: parcialidad y saldos como quedarían si se timbrara hoy
                    $saldoAnt = Pagos::saldoFiscal((int) $x->factura_id, (int) $cp->id);
                    return ['IdDocumento' => strtoupper($x->uuid ?: (string) DB::table('cfdi')->where('factura_id', $x->factura_id)->value('timbrefiscaldigitalUUID')),
                        'Serie' => $x->serie, 'Folio' => $x->folio, 'NumParcialidad' => Pagos::pagosTimbrados((int) $x->factura_id, (int) $cp->id)->count() + 1,
                        'ImpSaldoAnt' => $saldoAnt, 'ImpPagado' => $x->imp_pagado, 'ImpSaldoInsoluto' => round($saldoAnt - (float) $x->imp_pagado, 2)];
                })->all()]],
            'totales_pagos' => ['MontoTotalPagos' => (float) $cp->monto],
            'uuid' => null, 'fecha_timbrado' => null, 'rfc_pac' => null, 'no_certificado_sat' => null, 'sello_sat' => null,
            'cadena_tfd' => null, 'qr_url' => null, 'qr' => null, 'total_letra' => null,
        ];
    }

    // ------------------------------------------------------------------ apoyo

    private static function empresa(): array
    {
        $c = CompanyInfo::first();
        $logo = null;
        if ($c?->logo_path && Storage::disk('public')->exists($c->logo_path)) {
            $ruta = Storage::disk('public')->path($c->logo_path);
            $mime = mime_content_type($ruta) ?: 'image/png';
            if (str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml') $logo = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($ruta));
        }
        return [
            'logo' => $logo,
            'nombre_comercial' => $c?->nombre_comercial,
            'domicilio' => $c ? $c->full_address : null,
            'telefono' => $c?->telefono, 'email' => $c?->email_facturacion ?: $c?->email,
        ];
    }

    /** Importe con letra: "MIL DOSCIENTOS TREINTA Y CUATRO PESOS 56/100 M.N." */
    public static function letras(float $monto, string $moneda = 'MXN'): string
    {
        $monto = round(abs($monto), 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);
        $palabras = $entero === 0 ? 'CERO' : self::numero($entero);
        $nombres = ['MXN' => ['PESO', 'PESOS', 'M.N.'], 'USD' => ['DÓLAR', 'DÓLARES', 'USD'], 'EUR' => ['EURO', 'EUROS', 'EUR']];
        [$sing, $plur, $suf] = $nombres[$moneda] ?? [$moneda, $moneda, $moneda];
        if (preg_match('/(MILLON|MILLONES)$/', $palabras)) $palabras .= ' DE';
        return trim($palabras . ' ' . ($entero === 1 ? $sing : $plur) . ' ' . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT) . '/100 ' . $suf);
    }

    private static function numero(int $n): string
    {
        $u = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE',
            'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIÚN', 'VEINTIDÓS', 'VEINTITRÉS', 'VEINTICUATRO', 'VEINTICINCO',
            'VEINTISÉIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
        $d = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
        $c = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
        if ($n >= 1000000) {
            $m = intdiv($n, 1000000);
            $r = $n % 1000000;
            return trim(($m === 1 ? 'UN MILLÓN' : self::numero($m) . ' MILLONES') . ($r ? ' ' . self::numero($r) : ''));
        }
        if ($n >= 1000) {
            $m = intdiv($n, 1000);
            $r = $n % 1000;
            return trim(($m === 1 ? 'MIL' : self::numero($m) . ' MIL') . ($r ? ' ' . self::numero($r) : ''));
        }
        if ($n >= 100) {
            if ($n === 100) return 'CIEN';
            $r = $n % 100;
            return trim($c[intdiv($n, 100)] . ($r ? ' ' . self::numero($r) : ''));
        }
        if ($n < 30) return $u[$n];
        $r = $n % 10;
        return $d[intdiv($n, 10)] . ($r ? ' Y ' . $u[$r] : '');
    }
}

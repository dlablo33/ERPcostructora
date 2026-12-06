<?php

namespace App\Services\Contratistas;

use App\Models\Facturacion\DatosGenerales;
use App\Services\Cfdi\Emisor;
use App\Services\Cfdi\PacSw;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * CFDI que el contratista emite por el anticipo o por una estimación: se lee el XML, se compara contra lo
 * autorizado y se consulta su estatus en el SAT. Sin CFDI válido no se paga la estimación.
 */
class CfdiContratista
{
    private const NS_CFDI = 'http://www.sat.gob.mx/cfd/4';
    private const NS_TFD = 'http://www.sat.gob.mx/TimbreFiscalDigital';
    private const TOLERANCIA = 1.00;   // pesos: diferencias de redondeo por concepto

    /** Lee los datos fiscales del XML. */
    public static function leer(string $xml): array
    {
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) throw new RuntimeException('El archivo no es un XML válido');

        $c = $dom->documentElement;
        if (!$c || $c->localName !== 'Comprobante') throw new RuntimeException('El XML no es un CFDI');
        if ($c->namespaceURI !== self::NS_CFDI || $c->getAttribute('Version') !== '4.0') throw new RuntimeException('Solo se aceptan CFDI versión 4.0');
        $uno = fn (string $ns, string $tag, ?\DOMElement $en = null) => ($en ?? $dom)->getElementsByTagNameNS($ns, $tag)->item(0);
        $tfd = $uno(self::NS_TFD, 'TimbreFiscalDigital');
        if (!$tfd || !$tfd->getAttribute('UUID')) throw new RuntimeException('El CFDI no está timbrado (falta el timbre fiscal digital)');
        $emisor = $uno(self::NS_CFDI, 'Emisor');
        $receptor = $uno(self::NS_CFDI, 'Receptor');
        if (!$emisor || !$receptor) throw new RuntimeException('El CFDI no tiene emisor o receptor');

        // Impuestos a nivel comprobante (hijo directo de Comprobante, no los de cada concepto)
        $iva = $retIsr = $retIva = 0.0;
        foreach ($c->childNodes as $n) {
            if (!($n instanceof \DOMElement) || $n->localName !== 'Impuestos') continue;
            foreach ($n->getElementsByTagNameNS(self::NS_CFDI, 'Traslado') as $tr) {
                if ($tr->getAttribute('Impuesto') === '002') $iva += (float) $tr->getAttribute('Importe');
            }
            foreach ($n->getElementsByTagNameNS(self::NS_CFDI, 'Retencion') as $r) {
                if ($r->getAttribute('Impuesto') === '001') $retIsr += (float) $r->getAttribute('Importe');
                if ($r->getAttribute('Impuesto') === '002') $retIva += (float) $r->getAttribute('Importe');
            }
        }
        return [
            'uuid' => strtoupper($tfd->getAttribute('UUID')),
            'tipo' => $c->getAttribute('TipoDeComprobante'),
            'serie' => $c->getAttribute('Serie') ?: null,
            'folio' => $c->getAttribute('Folio') ?: null,
            'fecha' => str_replace('T', ' ', $c->getAttribute('Fecha')),
            'moneda' => $c->getAttribute('Moneda'),
            'subtotal' => round((float) $c->getAttribute('SubTotal'), 2),
            'descuento' => round((float) $c->getAttribute('Descuento'), 2),
            'total' => round((float) $c->getAttribute('Total'), 2),
            'metodo_pago' => $c->getAttribute('MetodoPago') ?: null,
            'forma_pago' => $c->getAttribute('FormaPago') ?: null,
            'sello' => $c->getAttribute('Sello'),
            'rfc_emisor' => strtoupper($emisor->getAttribute('Rfc')),
            'nombre_emisor' => $emisor->getAttribute('Nombre'),
            'rfc_receptor' => strtoupper($receptor->getAttribute('Rfc')),
            'uso_cfdi' => $receptor->getAttribute('UsoCFDI'),
            'iva' => round($iva, 2), 'retencion_isr' => round($retIsr, 2), 'retencion_iva' => round($retIva, 2),
        ];
    }

    /**
     * Valida y guarda el CFDI. $tipo: anticipo | estimacion.
     * Devuelve el id de subcontrato_facturas.
     */
    public static function cargar(int $subcontratoId, string $tipo, ?int $estimacionId, string $xml): int
    {
        $sc = Subcontratos::sc($subcontratoId);
        $d = self::leer($xml);
        $avisos = [];

        if ($d['tipo'] !== 'I') throw new RuntimeException('El CFDI debe ser de tipo Ingreso (I); se recibió ' . $d['tipo']);
        if ($d['moneda'] !== 'MXN') throw new RuntimeException('El CFDI debe estar en pesos (MXN)');

        // Emisor = contratista
        $rfcContratista = strtoupper(trim((string) DB::table('contratistas as c')->leftJoin('proveedores as p', 'p.id', '=', 'c.proveedor_id')
            ->where('c.id', $sc->contratista_id)->value('p.rfc')));
        if ($rfcContratista === '') throw new RuntimeException('El contratista no tiene RFC: captúralo en su proveedor para poder validar sus facturas');
        if ($d['rfc_emisor'] !== $rfcContratista) throw new RuntimeException("El CFDI lo emitió {$d['rfc_emisor']} y el contratista tiene RFC {$rfcContratista}");

        // Receptor = alguna de nuestras razones sociales
        $nuestros = DatosGenerales::query()->pluck('rfc')->map(fn ($r) => strtoupper(trim((string) $r)))->filter()->all();
        if (!in_array($d['rfc_receptor'], $nuestros, true)) throw new RuntimeException("El CFDI está a nombre de {$d['rfc_receptor']}, que no es RFC de la empresa");

        // UUID único
        if (DB::table('subcontrato_facturas')->where('uuid', $d['uuid'])->whereNull('deleted_at')->exists()) throw new RuntimeException("El CFDI {$d['uuid']} ya está registrado");

        $base = round($d['subtotal'] - $d['descuento'], 2);
        if ($tipo === 'estimacion') {
            $e = DB::table('subcontrato_estimaciones')->where('id', (int) $estimacionId)->where('subcontrato_id', $sc->id)->first();
            if (!$e) throw new RuntimeException('Estimación no encontrada');
            if (!in_array($e->estatus, ['revisada', 'autorizada'], true)) throw new RuntimeException('La factura se carga a una estimación revisada o autorizada');
            if (DB::table('subcontrato_facturas')->where('estimacion_id', $e->id)->whereNull('deleted_at')->exists()) throw new RuntimeException("La estimación {$e->numero} ya tiene factura");
            $esperado = ['base' => (float) $e->importe, 'iva' => (float) $e->iva, 'retencion_isr' => (float) $e->retencion_isr, 'retencion_iva' => (float) $e->retencion_iva,
                'total' => round((float) $e->importe + (float) $e->iva - (float) $e->retencion_isr - (float) $e->retencion_iva, 2)];
            $nombres = ['base' => 'el subtotal', 'iva' => 'el IVA', 'retencion_isr' => 'la retención de ISR', 'retencion_iva' => 'la retención de IVA', 'total' => 'el total'];
            $real = ['base' => $base, 'iva' => $d['iva'], 'retencion_isr' => $d['retencion_isr'], 'retencion_iva' => $d['retencion_iva'], 'total' => $d['total']];
            foreach ($esperado as $k => $v) {
                $dif = round($real[$k] - $v, 2);
                if (abs($dif) > self::TOLERANCIA) {
                    throw new RuntimeException("En {$nombres[$k]} el CFDI trae $" . number_format($real[$k], 2) . ' y la estimación ' . $e->numero . ' $' . number_format($v, 2));
                }
                if (abs($dif) >= 0.01) $avisos[] = "Diferencia de redondeo en {$nombres[$k]}: $" . number_format($dif, 2);
            }
        } elseif ($tipo === 'anticipo') {
            $estimacionId = null;
            $edo = Subcontratos::estadoCuenta($sc->id);
            $facturado = (float) DB::table('subcontrato_facturas')->where('subcontrato_id', $sc->id)->where('tipo', 'anticipo')->whereNull('deleted_at')->sum('total');
            $pendiente = round($edo['anticipo_total'] - $facturado, 2);
            if ($pendiente <= 0) throw new RuntimeException('El anticipo ya está facturado completo');
            if ($d['total'] - $pendiente > self::TOLERANCIA) throw new RuntimeException('El CFDI ($' . number_format($d['total'], 2) . ') rebasa el anticipo por facturar ($' . number_format($pendiente, 2) . ')');
        } else {
            throw new RuntimeException('Tipo de factura inválido');
        }
        if ($d['metodo_pago'] === 'PPD') $avisos[] = 'Factura PPD: al pagarla el contratista debe emitir complemento de pago';

        // Estatus ante el SAT: si está cancelado no se acepta; si no se puede consultar queda "sin verificar"
        $estado = self::consultarSat($d);
        if (strcasecmp($estado, 'Cancelado') === 0) throw new RuntimeException('El SAT reporta este CFDI como cancelado');
        if ($estado !== 'Vigente') $avisos[] = "Estatus SAT: {$estado}";

        $ruta = 'contratistas/cfdi/' . $sc->contratista_id . '/' . $d['uuid'] . '.xml';
        Storage::put($ruta, $xml);
        $id = DB::table('subcontrato_facturas')->insertGetId([
            'subcontrato_id' => $sc->id, 'estimacion_id' => $estimacionId, 'tipo' => $tipo, 'uuid' => $d['uuid'], 'serie' => $d['serie'], 'folio' => $d['folio'],
            'fecha' => $d['fecha'], 'rfc_emisor' => $d['rfc_emisor'], 'nombre_emisor' => mb_substr((string) $d['nombre_emisor'], 0, 300), 'rfc_receptor' => $d['rfc_receptor'],
            'subtotal' => $d['subtotal'], 'descuento' => $d['descuento'], 'iva' => $d['iva'], 'retencion_isr' => $d['retencion_isr'], 'retencion_iva' => $d['retencion_iva'],
            'total' => $d['total'], 'metodo_pago' => $d['metodo_pago'], 'forma_pago' => $d['forma_pago'], 'uso_cfdi' => $d['uso_cfdi'], 'xml_path' => $ruta,
            'estado_sat' => $estado, 'estado_sat_at' => now(), 'avisos' => json_encode($avisos, JSON_UNESCAPED_UNICODE),
            'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($estimacionId) {
            DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->update(['factura' => trim(($d['serie'] ?? '') . ' ' . ($d['folio'] ?? '')) ?: $d['uuid'], 'updated_at' => now()]);
        }
        return $id;
    }

    /** Quita un CFDI mientras no se haya pagado lo que ampara. */
    public static function eliminar(int $facturaId): void
    {
        $f = DB::table('subcontrato_facturas')->where('id', $facturaId)->whereNull('deleted_at')->first();
        if (!$f) throw new RuntimeException('Factura no encontrada');
        if ($f->estimacion_id) {
            $pagos = DB::table('pagos_contratista')->where('estimacion_id', $f->estimacion_id)->whereNull('deleted_at')->exists()
                || DB::table('pagos')->where('estimacion_subcontrato_id', $f->estimacion_id)->where('estatus', 'pendiente')->whereNull('deleted_at')->exists();
            if ($pagos) throw new RuntimeException('La estimación ya tiene pagos o solicitudes en Tesorería con esta factura');
            DB::table('subcontrato_estimaciones')->where('id', $f->estimacion_id)->update(['factura' => null, 'updated_at' => now()]);
        }
        DB::table('subcontrato_facturas')->where('id', $facturaId)->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    public static function reconsultar(int $facturaId): string
    {
        $f = DB::table('subcontrato_facturas')->where('id', $facturaId)->whereNull('deleted_at')->first();
        if (!$f) throw new RuntimeException('Factura no encontrada');
        $d = self::leer((string) Storage::get($f->xml_path));
        $estado = self::consultarSat($d);
        DB::table('subcontrato_facturas')->where('id', $facturaId)->update(['estado_sat' => $estado, 'estado_sat_at' => now(), 'updated_at' => now()]);
        return $estado;
    }

    private static function consultarSat(array $d): string
    {
        try {
            $dg = DatosGenerales::query()->whereRaw('upper(trim(rfc)) = ?', [$d['rfc_receptor']])->first();
            $r = (new PacSw(Emisor::para($dg)))->consultar($d['rfc_emisor'], $d['rfc_receptor'], $d['total'], $d['uuid'], $d['sello']);
            return mb_substr($r['estado'] ?: 'sin verificar', 0, 30);
        } catch (\Throwable $e) {
            Log::info('CFDI contratista ' . $d['uuid'] . ': no se pudo consultar el SAT: ' . $e->getMessage());
            return 'sin verificar';
        }
    }
}

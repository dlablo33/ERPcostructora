<?php

namespace App\Services\Cfdi\Constructores;

use App\Models\Facturacion\Factura;
use App\Services\Cfdi\Emisor;
use Carbon\Carbon;
use CfdiUtils\CfdiCreator40;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Arma el CFDI 4.0 de ingreso (tipo I) de una factura, sin sellar.
 * Respeta descuentos, la tasa de IVA de cada concepto, las retenciones de IVA/ISR de la factura,
 * los CFDI relacionados (re-factura = sustitución 04) y las reglas de público en general.
 */
class Ingreso
{
    public const RFC_GENERICO = 'XAXX010101000';
    public const RFC_EXTRANJERO = 'XEXX010101000';

    public static function crear(Factura $factura, Emisor $emisor, Carbon $fecha): CfdiCreator40
    {
        $factura->loadMissing(['contacto', 'sucursal', 'serie', 'conceptos']);
        $cliente = $factura->contacto;
        if (!$cliente) throw new RuntimeException('La factura no tiene cliente');
        if ($factura->conceptos->isEmpty()) throw new RuntimeException('La factura no tiene conceptos');

        $lugar = preg_match('/^\d{5}$/', (string) $factura->sucursal?->codigo_postal) ? $factura->sucursal->codigo_postal : $emisor->cp;
        $metodo = $factura->satcat_metodos_pago_clave ?: 'PUE';
        $moneda = $factura->cat_monedas_clave ?: 'MXN';

        $atributos = [
            'Serie'             => $factura->serie?->serie,
            'Folio'             => ltrim((string) $factura->folio, '0') ?: (string) $factura->folio,
            'Fecha'             => $fecha->format('Y-m-d\TH:i:s'),
            // Con pago en parcialidades o diferido la forma de pago es "por definir"
            'FormaPago'         => $metodo === 'PPD' ? '99' : ($factura->satcat_formas_pago_clave ?: '99'),
            'Moneda'            => $moneda,
            'TipoDeComprobante' => 'I',
            'Exportacion'       => '01',
            'MetodoPago'        => $metodo,
            'LugarExpedicion'   => $lugar,
        ];
        if ($moneda !== 'MXN' && $moneda !== 'XXX') {
            $atributos['TipoCambio'] = number_format((float) $factura->tipo_cambio ?: 1, 6, '.', '');
        }

        $creator = new CfdiCreator40(array_filter($atributos, fn ($v) => $v !== null && $v !== ''));
        $c = $creator->comprobante();

        // --- CFDI relacionados ---
        foreach (self::relacionados($factura) as $tipo => $uuids) {
            $rel = $c->addCfdiRelacionados(['TipoRelacion' => $tipo]);
            foreach ($uuids as $uuid) $rel->addCfdiRelacionado(['UUID' => strtoupper($uuid)]);
        }

        // --- Receptor ---
        $rfc = strtoupper(trim((string) $cliente->rfc));
        $nombre = trim((string) $cliente->razon_social);
        $generico = $rfc === self::RFC_GENERICO;
        if ($generico) {
            // RFC genérico: régimen 616, uso S01 y domicilio = lugar de expedición
            if (mb_strtoupper($nombre) === 'PUBLICO EN GENERAL' || mb_strtoupper($nombre) === 'PÚBLICO EN GENERAL') {
                $nombre = 'PUBLICO EN GENERAL';
                $c->addInformacionGlobal([
                    'Periodicidad' => '04',
                    'Meses'        => $fecha->format('m'),
                    'Año'          => $fecha->format('Y'),
                ]);
            }
            $receptor = ['Rfc' => $rfc, 'Nombre' => $nombre, 'DomicilioFiscalReceptor' => $lugar,
                'RegimenFiscalReceptor' => '616', 'UsoCFDI' => 'S01'];
        } else {
            $cp = trim((string) $cliente->codigo_postal);
            $regimen = $factura->satcat_regimen_fiscal_clave ?: $cliente->satcat_regimen_fiscal_clave;
            $uso = $factura->satcat_uso_cfdi_clave ?: ($cliente->satcat_uso_cfdi_clave ?: 'G03');
            $faltan = [];
            if (!preg_match('/^([A-ZÑ&]{3,4}\d{6}[A-Z\d]{3})$/u', $rfc)) $faltan[] = 'RFC válido';
            if ($nombre === '') $faltan[] = 'razón social';
            if (!preg_match('/^\d{5}$/', $cp)) $faltan[] = 'código postal fiscal';
            if (!$regimen) $faltan[] = 'régimen fiscal';
            if ($faltan) {
                throw new RuntimeException('Al cliente "' . ($nombre ?: $rfc) . '" le falta: ' . implode(', ', $faltan)
                    . '. Deben coincidir con su constancia de situación fiscal.');
            }
            $receptor = ['Rfc' => $rfc, 'Nombre' => mb_strtoupper($nombre), 'DomicilioFiscalReceptor' => $cp,
                'RegimenFiscalReceptor' => $regimen, 'UsoCFDI' => $uso];
        }

        $c->addEmisor(['Rfc' => $emisor->rfc, 'Nombre' => mb_strtoupper($emisor->nombre), 'RegimenFiscal' => $emisor->regimen]);
        $c->addReceptor($receptor);

        // --- Conceptos ---
        $conceptos = $factura->conceptos->map(function ($it) {
            $cantidad = round((float) $it->cantidad, 6);
            $unitario = round((float) $it->valor_unitario, 6);
            $importe = round($cantidad * $unitario, 2);
            $descuento = min(round((float) $it->descuento, 2), $importe);
            $tasa = $it->tasa_iva === null ? 0.16 : round((float) $it->tasa_iva / 100, 6);
            $base = round($importe - $descuento, 2);
            return (object) compact('it', 'cantidad', 'unitario', 'importe', 'descuento', 'tasa', 'base');
        });
        $baseTotal = $conceptos->sum('base');
        if ($baseTotal <= 0) throw new RuntimeException('El importe de la factura debe ser mayor a cero');

        // Retenciones capturadas como monto en la factura: se reparten como tasa sobre la base de cada concepto
        $tasaRetIva = round((float) $factura->retencion_iva / $baseTotal, 6);
        $tasaRetIsr = round((float) $factura->retencion_isr / $baseTotal, 6);
        if ($tasaRetIva > 0.16) throw new RuntimeException('La retención de IVA no puede ser mayor al 16% de la base');
        if ($tasaRetIsr > 0.35) throw new RuntimeException('La retención de ISR no puede ser mayor al 35% de la base');

        foreach ($conceptos as $k) {
            $atr = [
                'ClaveProdServ' => $k->it->satcat_clave_productos_clave ?: '72151500',
                'Cantidad'      => self::num($k->cantidad),
                'ClaveUnidad'   => $k->it->satcat_unidades_clave ?: 'E48',
                'Descripcion'   => mb_substr(trim(preg_replace('/\s+/', ' ', (string) $k->it->descripcion)), 0, 1000),
                'ValorUnitario' => self::num($k->unitario),
                'Importe'       => number_format($k->importe, 2, '.', ''),
                'ObjetoImp'     => '02',
            ];
            if ($k->descuento > 0) $atr['Descuento'] = number_format($k->descuento, 2, '.', '');
            $concepto = $c->addConcepto($atr);

            $concepto->addTraslado([
                'Base'       => number_format($k->base, 2, '.', ''),
                'Impuesto'   => '002',
                'TipoFactor' => 'Tasa',
                'TasaOCuota' => number_format($k->tasa, 6, '.', ''),
                'Importe'    => number_format(round($k->base * $k->tasa, 2), 2, '.', ''),
            ]);
            foreach ([['001', $tasaRetIsr], ['002', $tasaRetIva]] as [$impuesto, $tasa]) {
                if ($tasa <= 0) continue;
                $concepto->addRetencion([
                    'Base'       => number_format($k->base, 2, '.', ''),
                    'Impuesto'   => $impuesto,
                    'TipoFactor' => 'Tasa',
                    'TasaOCuota' => number_format($tasa, 6, '.', ''),
                    'Importe'    => number_format(round($k->base * $tasa, 2), 2, '.', ''),
                ]);
            }
        }

        $creator->addSumasConceptos(null, 2);
        return $creator;
    }

    /** @return array<string, string[]> tipo de relación => UUIDs */
    public static function relacionados(Factura $factura): array
    {
        $rel = [];
        if ($factura->factura_origen_id) {
            $uuid = DB::table('cfdi')->where('factura_id', $factura->factura_origen_id)->value('timbrefiscaldigitalUUID');
            if ($uuid) $rel['04'][] = $uuid;
        }
        $otros = DB::table('factura_relacionado')->where('factura_id', $factura->factura_id)
            ->where(fn ($q) => $q->whereNull('borrado_logico')->orWhere('borrado_logico', false))
            ->whereNotNull('timbrefiscaldigitalUUID')->get(['timbrefiscaldigitalUUID', 'satcat_tipo_relacion_clave']);
        foreach ($otros as $o) {
            $tipo = $o->satcat_tipo_relacion_clave ?: '04';
            $rel[$tipo][] = $o->timbrefiscaldigitalUUID;
        }
        return array_map(fn ($u) => array_values(array_unique(array_map('strtoupper', $u))), $rel);
    }

    private static function num(float $n): string
    {
        $s = rtrim(rtrim(number_format($n, 6, '.', ''), '0'), '.');
        return $s === '' ? '0' : $s;
    }
}

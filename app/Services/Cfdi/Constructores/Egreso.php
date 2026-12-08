<?php

namespace App\Services\Cfdi\Constructores;

use App\Models\Facturacion\Factura;
use App\Services\Cfdi\Emisor;
use Carbon\Carbon;
use CfdiUtils\CfdiCreator40;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Nota de crédito (CFDI 4.0 tipo E) relacionada con la factura de ingreso que disminuye (TipoRelacion 01).
 * En la base de datos la nota se guarda en negativo; el XML lleva importes positivos.
 * Si la factura original tenía retenciones, la nota las revierte en la misma proporción.
 */
class Egreso
{
    /** Clave SAT para descuentos y bonificaciones cuando el concepto no trae una propia. */
    public const CLAVE_BONIFICACION = '84111506';

    public static function crear(Factura $nota, Emisor $emisor, Carbon $fecha): CfdiCreator40
    {
        $nota->loadMissing(['contacto', 'sucursal', 'serie', 'conceptos']);
        if (!$nota->contacto) throw new RuntimeException('La nota de crédito no tiene cliente');
        if ($nota->conceptos->isEmpty()) throw new RuntimeException('La nota de crédito no tiene conceptos');

        $original = $nota->factura_relacionada_id ? Factura::with('conceptos')->find($nota->factura_relacionada_id) : null;
        if (!$original) throw new RuntimeException('La nota de crédito no tiene factura relacionada');
        $uuidOriginal = DB::table('cfdi')->where('factura_id', $original->factura_id)->value('timbrefiscaldigitalUUID');
        if (!$uuidOriginal || (int) $original->estatus !== 19) {
            throw new RuntimeException('La factura relacionada debe estar timbrada y vigente');
        }

        $lugar = preg_match('/^\d{5}$/', (string) $nota->sucursal?->codigo_postal) ? $nota->sucursal->codigo_postal : $emisor->cp;
        $moneda = $nota->cat_monedas_clave ?: 'MXN';
        // La nota se paga "de contado" (PUE). Si la factura aún no se pagaba (forma 99), la nota compensa el saldo (17)
        $forma = $nota->satcat_formas_pago_clave && $nota->satcat_formas_pago_clave !== '99' ? $nota->satcat_formas_pago_clave : '17';

        $atributos = [
            'Serie'             => $nota->serie?->serie,
            'Folio'             => ltrim((string) $nota->folio, '0') ?: (string) $nota->folio,
            'Fecha'             => $fecha->format('Y-m-d\TH:i:s'),
            'FormaPago'         => $forma,
            'Moneda'            => $moneda,
            'TipoDeComprobante' => 'E',
            'Exportacion'       => '01',
            'MetodoPago'        => 'PUE',
            'LugarExpedicion'   => $lugar,
        ];
        if ($moneda !== 'MXN') $atributos['TipoCambio'] = number_format((float) $nota->tipo_cambio ?: 1, 6, '.', '');

        $creator = new CfdiCreator40(array_filter($atributos, fn ($v) => $v !== null && $v !== ''));
        $c = $creator->comprobante();

        $relacionados = Ingreso::relacionados($nota);
        // La aplicación de anticipo de un contrato de obra se relaciona con 07 (CFDI por aplicación de anticipo)
        $tipoRel = $nota->obra_tipo === 'aplicacion_anticipo' ? '07' : '01';
        $relacionados[$tipoRel] = array_values(array_unique(array_merge([strtoupper($uuidOriginal)], $relacionados[$tipoRel] ?? [])));
        foreach ($relacionados as $tipo => $uuids) {
            $rel = $c->addCfdiRelacionados(['TipoRelacion' => $tipo]);
            foreach ($uuids as $uuid) $rel->addCfdiRelacionado(['UUID' => $uuid]);
        }

        $c->addEmisor(['Rfc' => $emisor->rfc, 'Nombre' => mb_strtoupper($emisor->nombre), 'RegimenFiscal' => $emisor->regimen]);
        $c->addReceptor(Ingreso::receptor($nota, $c, $lugar, $fecha, 'G02'));

        if (Ingreso::baseTotal($nota) <= 0) throw new RuntimeException('El importe de la nota de crédito debe ser mayor a cero');
        $baseOriginal = Ingreso::baseTotal($original);
        $retIva = $baseOriginal > 0 ? round((float) $original->retencion_iva / $baseOriginal, 6) : 0;
        $retIsr = $baseOriginal > 0 ? round((float) $original->retencion_isr / $baseOriginal, 6) : 0;

        // Conceptos con la clave genérica de servicios contables se emiten como bonificación
        $genericos = $nota->conceptos->every(fn ($it) => in_array($it->satcat_clave_productos_clave, [null, '', '84111500'], true));
        Ingreso::conceptos($c, $nota, $retIva, $retIsr, $genericos ? self::CLAVE_BONIFICACION : null, $genericos ? 'ACT' : null);

        $creator->addSumasConceptos(null, 2);
        return $creator;
    }
}

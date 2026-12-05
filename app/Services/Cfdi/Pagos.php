<?php

namespace App\Services\Cfdi;

use App\Models\ComplementoPago;
use App\Models\Facturacion\Factura;
use Carbon\Carbon;
use CfdiUtils\CfdiCreator40;
use CfdiUtils\Elements\Pagos20\Pagos as NodoPagos;
use CfdiUtils\SumasPagos20\PagosWriter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Complemento de pago 2.0 (CFDI tipo P): reparte un cobro entre facturas PPD timbradas, calcula parcialidad,
 * saldo anterior, pagado e insoluto de cada una, timbra, cancela y consulta.
 *
 * El saldo fiscal de una factura = total − notas de crédito timbradas − pagos ya amparados por complementos timbrados.
 * Es independiente de saldo_disponible (que también mueve la cobranza).
 */
class Pagos
{
    private const LOCK = 740011;

    public const FORMAS = [
        '01' => 'Efectivo', '02' => 'Cheque nominativo', '03' => 'Transferencia electrónica', '04' => 'Tarjeta de crédito',
        '05' => 'Monedero electrónico', '06' => 'Dinero electrónico', '08' => 'Vales de despensa', '12' => 'Dación en pago',
        '13' => 'Pago por subrogación', '14' => 'Pago por consignación', '15' => 'Condonación', '17' => 'Compensación',
        '23' => 'Novación', '24' => 'Confusión', '25' => 'Remisión de deuda', '26' => 'Prescripción o caducidad',
        '27' => 'A satisfacción del acreedor', '28' => 'Tarjeta de débito', '29' => 'Tarjeta de servicios', '30' => 'Aplicación de anticipos',
        '31' => 'Intermediario pagos',
    ];

    /** Convierte la forma de pago capturada como texto ("Transferencia", "Cheque"...) a la clave del SAT. */
    public static function claveForma(?string $valor): ?string
    {
        $v = trim((string) $valor);
        if (isset(self::FORMAS[$v])) return $v;
        $mapa = ['efectivo' => '01', 'cheque' => '02', 'transferencia' => '03', 'spei' => '03', 'tarjeta' => '04',
            'tarjeta de crédito' => '04', 'tarjeta de credito' => '04', 'tarjeta de débito' => '28', 'tarjeta de debito' => '28',
            'compensación' => '17', 'compensacion' => '17', 'anticipo' => '30'];
        return $mapa[mb_strtolower($v)] ?? null;
    }

    // ------------------------------------------------------------------ saldos

    /** Saldo fiscal pendiente de una factura (lo que todavía puede amparar un complemento). */
    public static function saldoFiscal(int $facturaId, ?int $excluirComplemento = null): float
    {
        $f = DB::table('facturas')->where('factura_id', $facturaId)->first(['total']);
        if (!$f) return 0.0;
        $notas = (float) DB::table('facturas')->where('factura_relacionada_id', $facturaId)->where('tipo_comprobante', 'E')
            ->where('estatus', Motor::TIMBRADA)->whereNull('deleted_at')->sum(DB::raw('abs(total)'));
        $pagado = (float) self::pagosTimbrados($facturaId, $excluirComplemento)->sum('imp_pagado');
        return round(max(0, (float) $f->total - $notas - $pagado), 2);
    }

    private static function pagosTimbrados(int $facturaId, ?int $excluir = null): Collection
    {
        return DB::table('complemento_pago_documentos as d')->join('complementos_pago as c', 'c.id', '=', 'd.complemento_pago_id')
            ->where('d.factura_id', $facturaId)->where('c.estatus', 'Timbrado')->whereNull('c.deleted_at')
            ->when($excluir, fn ($q) => $q->where('c.id', '!=', $excluir))
            ->get(['d.imp_pagado', 'd.num_parcialidad']);
    }

    /** Facturas del cliente que admiten complemento: ingreso, PPD, timbradas y con saldo fiscal. */
    public static function facturasPendientes(int $clienteId): Collection
    {
        return Factura::with('serie')->where('contacto_id', $clienteId)->where('tipo_comprobante', 'I')
            ->where('satcat_metodos_pago_clave', 'PPD')->where('estatus', Motor::TIMBRADA)->whereNull('deleted_at')
            ->orderBy('fecha')->orderBy('factura_id')->get()
            ->map(fn ($f) => ['id' => $f->factura_id, 'folio' => trim(($f->serie?->serie ?? '') . '-' . $f->folio, '-'),
                'fecha' => $f->fecha?->toDateString(), 'total' => (float) $f->total, 'saldo' => self::saldoFiscal($f->factura_id),
                'moneda' => $f->cat_monedas_clave ?: 'MXN'])
            ->filter(fn ($f) => $f['saldo'] > 0)->values();
    }

    // ------------------------------------------------------------------ documentos

    /**
     * Reparte el monto del cobro entre las facturas indicadas (en el orden dado, hasta su saldo) y guarda los documentos.
     * Lanza RuntimeException si una factura no admite complemento o el monto excede la suma de saldos.
     */
    public static function asignar(ComplementoPago $cp, array $facturaIds): void
    {
        $facturaIds = array_values(array_unique(array_map('intval', $facturaIds)));
        if (!$facturaIds) throw new RuntimeException('Selecciona al menos una factura que ampare el pago');
        $facturas = Factura::whereIn('factura_id', $facturaIds)->get()->keyBy('factura_id');

        $restante = round((float) $cp->monto, 2);
        $filas = [];
        foreach ($facturaIds as $id) {
            $f = $facturas[$id] ?? null;
            if (!$f) throw new RuntimeException("La factura #{$id} no existe");
            $nombre = $f->folio;
            if ((int) $f->contacto_id !== (int) $cp->cliente_id) throw new RuntimeException("La factura {$nombre} es de otro cliente");
            if ($f->tipo_comprobante !== 'I') throw new RuntimeException("El documento {$nombre} no es una factura de ingreso");
            if ((int) $f->estatus !== Motor::TIMBRADA) throw new RuntimeException("La factura {$nombre} no está timbrada");
            if ($f->satcat_metodos_pago_clave !== 'PPD') {
                throw new RuntimeException("La factura {$nombre} es PUE (pago en una exhibición): no lleva complemento de pago");
            }
            if (($f->cat_monedas_clave ?: 'MXN') !== 'MXN') throw new RuntimeException("La factura {$nombre} no es en pesos; por ahora los complementos son en MXN");
            if ($restante <= 0) break;
            $saldo = self::saldoFiscal($id, $cp->id);
            if ($saldo <= 0) throw new RuntimeException("La factura {$nombre} ya no tiene saldo por pagar");
            $pagado = min($saldo, $restante);
            $restante = round($restante - $pagado, 2);
            $filas[] = ['factura_id' => $id, 'imp_pagado' => $pagado];
        }
        if ($restante > 0.009) {
            throw new RuntimeException('El monto excede el saldo de las facturas seleccionadas por $' . number_format($restante, 2));
        }

        DB::table('complemento_pago_documentos')->where('complemento_pago_id', $cp->id)->delete();
        foreach ($filas as $f) {
            DB::table('complemento_pago_documentos')->insert($f + ['complemento_pago_id' => $cp->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        $cp->forceFill(['forma_pago_sat' => self::claveForma($cp->forma_pago) ?? $cp->forma_pago_sat])->save();
    }

    public static function documentos(int $complementoId): Collection
    {
        return DB::table('complemento_pago_documentos as d')->leftJoin('facturas as f', 'f.factura_id', '=', 'd.factura_id')
            ->leftJoin('cat_series as s', 's.cat_serie_id', '=', 'f.cat_serie_id')
            ->where('d.complemento_pago_id', $complementoId)->orderBy('d.id')
            ->get(['d.*', 'f.folio', 's.serie', 'f.total']);
    }

    // ------------------------------------------------------------------ timbrar

    public static function timbrar(ComplementoPago $cp): array
    {
        if (!Motor::bloquear((int) $cp->id, self::LOCK)) return ['success' => false, 'error' => 'El complemento ya se está timbrando en otra sesión'];
        try {
            $cp->refresh();
            if ($cp->estatus !== 'Pendiente') return ['success' => false, 'error' => 'El complemento ya está timbrado o cancelado'];
            $docs = self::documentos($cp->id);
            if ($docs->isEmpty()) {
                return ['success' => false, 'error' => 'El complemento no tiene facturas relacionadas. Edítalo y selecciona las facturas que paga.'];
            }
            $forma = $cp->forma_pago_sat ?: self::claveForma($cp->forma_pago);
            if (!$forma) return ['success' => false, 'error' => 'Forma de pago no reconocida: ' . $cp->forma_pago];
            if ($forma === '99') return ['success' => false, 'error' => 'El complemento necesita la forma real del pago (no "por definir")'];

            $facturas = Factura::with(['serie.datosGenerales', 'contacto', 'sucursal'])->whereIn('factura_id', $docs->pluck('factura_id'))->get()->keyBy('factura_id');
            $primera = $facturas[$docs->first()->factura_id];
            $emisor = Emisor::paraFactura($primera);
            $emisor->exigirListo();
            foreach ($facturas as $f) {
                if ($f->serie?->datos_generales_id !== $primera->serie?->datos_generales_id) {
                    return ['success' => false, 'error' => 'Las facturas del complemento deben ser del mismo emisor'];
                }
            }

            // Parcialidad y saldos al momento de timbrar
            $calculo = [];
            foreach ($docs as $d) {
                $f = $facturas[$d->factura_id];
                if ((int) $f->estatus !== Motor::TIMBRADA) return ['success' => false, 'error' => "La factura {$f->folio} ya no está vigente"];
                $previos = self::pagosTimbrados($f->factura_id, $cp->id);
                $saldoAnt = self::saldoFiscal($f->factura_id, $cp->id);
                $pagado = round((float) $d->imp_pagado, 2);
                if ($pagado - $saldoAnt > 0.009) {
                    return ['success' => false, 'error' => "El pago a la factura {$f->folio} (\$" . number_format($pagado, 2) . ') excede su saldo ($' . number_format($saldoAnt, 2) . ')'];
                }
                $calculo[$d->id] = ['factura' => $f, 'parcialidad' => $previos->count() + 1, 'saldo_ant' => $saldoAnt,
                    'pagado' => $pagado, 'insoluto' => round($saldoAnt - $pagado, 2)];
            }

            $fecha = now('America/Mexico_City')->subMinute();
            $xml = Motor::sellar(self::construir($cp, $emisor, $fecha, $forma, $calculo, $primera), $emisor);
            $r = PacSw::para($emisor)->timbrar($xml);
            if (!$r['ok']) return ['success' => false, 'error' => Motor::mensajePac($r)];
            Storage::put('cfdi/pagos/' . $cp->id . '/' . strtoupper($r['uuid']) . '.xml', $r['cfdi']);

            DB::transaction(function () use ($cp, $r, $calculo, $emisor, $forma) {
                foreach ($calculo as $docId => $k) {
                    DB::table('complemento_pago_documentos')->where('id', $docId)->update([
                        'uuid' => DB::table('cfdi')->where('factura_id', $k['factura']->factura_id)->value('timbrefiscaldigitalUUID'),
                        'num_parcialidad' => $k['parcialidad'], 'imp_saldo_ant' => $k['saldo_ant'],
                        'imp_saldo_insoluto' => $k['insoluto'], 'updated_at' => now(),
                    ]);
                }
                $cp->forceFill([
                    'uuid' => strtoupper($r['uuid']), 'estatus' => 'Timbrado', 'xml' => $r['cfdi'], 'forma_pago_sat' => $forma,
                    'sello' => Motor::atributo($r['cfdi'], 'cfdi:Comprobante', 'Sello'),
                    'fecha_timbrado' => $r['fechaTimbrado'] ?? now(), 'pac_ambiente' => $emisor->ambiente,
                    'datos_generales_id' => $emisor->datos?->datos_generales_id, 'rfc' => Motor::atributo($r['cfdi'], 'cfdi:Receptor', 'Rfc'),
                ])->save();
            });
            return ['success' => true, 'uuid' => strtoupper($r['uuid'])];
        } catch (\Throwable $e) {
            Log::error('Complemento de pago #' . $cp->id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            Motor::liberar((int) $cp->id, self::LOCK);
        }
    }

    /** XML sin sellar del complemento (tipo P con Pagos 2.0). */
    private static function construir(ComplementoPago $cp, Emisor $emisor, Carbon $fecha, string $forma, array $calculo, Factura $primera): CfdiCreator40
    {
        $lugar = preg_match('/^\d{5}$/', (string) $primera->sucursal?->codigo_postal) ? $primera->sucursal->codigo_postal : $emisor->cp;
        [$serie, $folio] = preg_match('/^([A-Z]+)-?(.+)$/i', (string) $cp->folio, $m) ? [$m[1], $m[2]] : ['CP', (string) $cp->id];

        $creator = new CfdiCreator40([
            'Serie' => mb_substr($serie, 0, 25), 'Folio' => mb_substr($folio, 0, 40), 'Fecha' => $fecha->format('Y-m-d\TH:i:s'),
            'SubTotal' => '0', 'Moneda' => 'XXX', 'Total' => '0', 'TipoDeComprobante' => 'P', 'Exportacion' => '01',
            'LugarExpedicion' => $lugar,
        ]);
        $c = $creator->comprobante();
        $c->addEmisor(['Rfc' => $emisor->rfc, 'Nombre' => mb_strtoupper($emisor->nombre), 'RegimenFiscal' => $emisor->regimen]);
        $receptor = Constructores\Ingreso::receptor($primera, new class { public function addInformacionGlobal($a) {} }, $lugar, $fecha, 'CP01');
        $receptor['UsoCFDI'] = 'CP01';
        $c->addReceptor($receptor);
        $c->addConcepto(['ClaveProdServ' => '84111506', 'Cantidad' => '1', 'ClaveUnidad' => 'ACT', 'Descripcion' => 'Pago',
            'ValorUnitario' => '0', 'Importe' => '0', 'ObjetoImp' => '01']);

        $pagos = new NodoPagos();
        $pago = $pagos->addPago(array_filter([
            'FechaPago' => Carbon::parse($cp->fecha_pago)->format('Y-m-d') . 'T12:00:00',
            'FormaDePagoP' => $forma, 'MonedaP' => 'MXN', 'TipoCambioP' => '1',
            'Monto' => number_format(array_sum(array_column($calculo, 'pagado')), 2, '.', ''),
            'NumOperacion' => $cp->num_operacion ? mb_substr($cp->num_operacion, 0, 100) : null,
        ], fn ($v) => $v !== null && $v !== ''));

        foreach ($calculo as $k) {
            $f = $k['factura'];
            $uuid = DB::table('cfdi')->where('factura_id', $f->factura_id)->value('timbrefiscaldigitalUUID');
            if (!$uuid) throw new RuntimeException("La factura {$f->folio} no tiene UUID");
            $impuestos = self::impuestosDocumento((string) $f->xml, $k['pagado']);
            $dr = $pago->addDoctoRelacionado(array_filter([
                'IdDocumento' => strtoupper($uuid), 'Serie' => $f->serie?->serie,
                'Folio' => ltrim((string) $f->folio, '0') ?: (string) $f->folio, 'MonedaDR' => 'MXN', 'EquivalenciaDR' => '1',
                'NumParcialidad' => (string) $k['parcialidad'],
                'ImpSaldoAnt' => number_format($k['saldo_ant'], 2, '.', ''), 'ImpPagado' => number_format($k['pagado'], 2, '.', ''),
                'ImpSaldoInsoluto' => number_format($k['insoluto'], 2, '.', ''),
                'ObjetoImpDR' => $impuestos ? '02' : '01',
            ], fn ($v) => $v !== null && $v !== ''));
            if ($impuestos) {
                $idr = $dr->addImpuestosDR();
                foreach ($impuestos as $i) {
                    if ($i['tipo'] === 'R') {
                        $idr->addRetencionesDR()->addRetencionDR(['BaseDR' => $i['base'], 'ImpuestoDR' => $i['impuesto'],
                            'TipoFactorDR' => $i['factor'], 'TasaOCuotaDR' => $i['tasa'], 'ImporteDR' => $i['importe']]);
                    }
                }
                foreach ($impuestos as $i) {
                    if ($i['tipo'] === 'T') {
                        $idr->addTrasladosDR()->addTrasladoDR(array_filter(['BaseDR' => $i['base'], 'ImpuestoDR' => $i['impuesto'],
                            'TipoFactorDR' => $i['factor'], 'TasaOCuotaDR' => $i['tasa'], 'ImporteDR' => $i['importe']], fn ($v) => $v !== null));
                    }
                }
            }
        }
        PagosWriter::calculateAndPut($pagos);
        $c->addComplemento($pagos);
        return $creator;
    }

    /**
     * Impuestos del documento pagado, proporcionales al pago: se agrupan los impuestos de los conceptos del XML timbrado
     * por (tipo, impuesto, factor, tasa) y se multiplican por ImpPagado / Total.
     */
    public static function impuestosDocumento(string $xml, float $pagado): array
    {
        if ($xml === '') throw new RuntimeException('La factura no tiene XML timbrado');
        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xml)) throw new RuntimeException('El XML de la factura no es válido');
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $total = (float) $xp->evaluate('string(/cfdi:Comprobante/@Total)');
        if ($total <= 0) return [];
        $factor = $pagado / $total;

        $grupos = [];
        foreach (['T' => '//cfdi:Concepto/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado', 'R' => '//cfdi:Concepto/cfdi:Impuestos/cfdi:Retenciones/cfdi:Retencion'] as $tipo => $ruta) {
            foreach ($xp->query($ruta) as $n) {
                $k = implode('|', [$tipo, $n->getAttribute('Impuesto'), $n->getAttribute('TipoFactor'), $n->getAttribute('TasaOCuota')]);
                $grupos[$k] ??= ['tipo' => $tipo, 'impuesto' => $n->getAttribute('Impuesto'), 'factor' => $n->getAttribute('TipoFactor'),
                    'tasa' => $n->getAttribute('TasaOCuota'), 'base' => 0.0, 'importe' => 0.0];
                $grupos[$k]['base'] += (float) $n->getAttribute('Base');
                $grupos[$k]['importe'] += (float) $n->getAttribute('Importe');
            }
        }
        return array_values(array_map(function ($g) use ($factor) {
            $base = round($g['base'] * $factor, 6);
            $exento = $g['factor'] === 'Exento';
            return [
                'tipo' => $g['tipo'], 'impuesto' => $g['impuesto'], 'factor' => $g['factor'], 'tasa' => $exento ? null : $g['tasa'],
                'base' => number_format($base, 6, '.', ''),
                'importe' => $exento ? null : number_format(round($base * (float) $g['tasa'], 6), 6, '.', ''),
            ];
        }, $grupos));
    }

    // ------------------------------------------------------------------ cancelar / consultar

    /** Los complementos de pago se cancelan sin aceptación del receptor. */
    public static function cancelar(ComplementoPago $cp, string $motivo = '02', ?string $folioSustitucion = null): array
    {
        if (!isset(Motor::MOTIVOS[$motivo])) return ['success' => false, 'error' => 'Motivo de cancelación inválido'];
        $folioSustitucion = $motivo === '01' ? strtoupper(trim((string) $folioSustitucion)) : null;
        if ($motivo === '01' && !preg_match('/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/', $folioSustitucion)) {
            return ['success' => false, 'error' => 'El motivo 01 requiere el UUID del complemento que sustituye a éste'];
        }
        if (!Motor::bloquear((int) $cp->id, self::LOCK)) return ['success' => false, 'error' => 'El complemento se está procesando en otra sesión'];
        try {
            $cp->refresh();
            if ($cp->estatus !== 'Timbrado') return ['success' => false, 'error' => 'Solo se pueden cancelar complementos timbrados'];
            // Complementos de la demo o de versiones anteriores: no tienen timbre real que cancelar
            if (!$cp->xml || !preg_match('/^[0-9A-F]{8}-[0-9A-F]{4}-/i', (string) $cp->uuid)) {
                $cp->forceFill(['estatus' => 'Cancelado', 'cancelacion_estatus' => 'Sin timbre real', 'cancelada_at' => now()])->save();
                return ['success' => true, 'mensaje' => 'El complemento no tenía timbre real; se marcó como cancelado'];
            }
            $doc = DB::table('complemento_pago_documentos')->where('complemento_pago_id', $cp->id)->first();
            $emisor = Emisor::para(\App\Models\Facturacion\DatosGenerales::find($cp->datos_generales_id)
                ?? Factura::find($doc?->factura_id)?->serie?->datosGenerales);
            $emisor->exigirListo();
            $r = PacSw::para($emisor)->cancelar($cp->uuid, $motivo, $folioSustitucion);
            if (!$r['ok']) return ['success' => false, 'error' => Motor::mensajePac($r)];
            if (!empty($r['acuse'])) {
                $acuse = str_contains($r['acuse'], '<') ? $r['acuse'] : (base64_decode($r['acuse'], true) ?: $r['acuse']);
                Storage::put("acuses_cancelacion/pagos/{$cp->id}.xml", $acuse);
            }
            $cp->forceFill(['estatus' => 'Cancelado', 'cancelacion_estatus' => 'Cancelado', 'cancelacion_motivo' => $motivo,
                'cancelacion_folio_sustitucion' => $folioSustitucion, 'cancelada_at' => now()])->save();
            return ['success' => true, 'codigo' => $r['codigo'], 'mensaje' => 'Complemento cancelado ante el SAT'];
        } catch (\Throwable $e) {
            Log::error('Cancelar complemento #' . $cp->id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            Motor::liberar((int) $cp->id, self::LOCK);
        }
    }
}

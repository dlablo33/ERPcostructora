<?php

namespace App\Services\Cfdi;

use App\Models\Facturacion\CFDI;
use App\Models\Facturacion\Factura;
use App\Services\Cfdi\Constructores\Egreso;
use App\Services\Cfdi\Constructores\Ingreso;
use Carbon\Carbon;
use CfdiUtils\Certificado\Certificado;
use CfdiUtils\CfdiCreator40;
use CfdiUtils\XmlResolver\XmlResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Motor único de timbrado CFDI 4.0: arma, sella, valida, timbra, cancela y consulta.
 * Todas las pantallas (facturación, CFDI, sincronización) pasan por aquí.
 *
 * Estatus de la factura: 1 pendiente, 10 timbrando, 19 timbrada (vigente), 21 cancelada.
 * Una cancelación que el receptor debe aceptar deja la factura vigente (19) con cfdi.cancelacion_estatus = 'En proceso'
 * hasta que el SAT la resuelva (la sincronización diaria la consulta).
 */
class Motor
{
    public const PENDIENTE = 1;
    public const TIMBRANDO = 10;
    public const TIMBRADA = 19;
    public const CANCELADA = 21;

    public const MOTIVOS = [
        '01' => 'Comprobante emitido con errores con relación',
        '02' => 'Comprobante emitido con errores sin relación',
        '03' => 'No se llevó a cabo la operación',
        '04' => 'Operación nominativa relacionada en una factura global',
    ];

    private const LOCK = 740010;

    // ------------------------------------------------------------------ timbrar

    /** @return array{success:bool, uuid?:string, xml?:string, error?:string, duplicado?:bool} */
    public static function timbrar(Factura $factura): array
    {
        $id = (int) $factura->factura_id;
        if (!self::bloquear($id)) return ['success' => false, 'error' => 'La factura ya se está timbrando en otra sesión'];

        try {
            $factura->refresh();
            $estatus = (int) $factura->estatus;
            if ($estatus === self::TIMBRADA) return ['success' => false, 'error' => 'La factura ya está timbrada'];
            if ($estatus === self::CANCELADA) return ['success' => false, 'error' => 'La factura está cancelada'];
            if (!in_array($factura->tipo_comprobante ?: 'I', ['I', 'E'], true)) {
                return ['success' => false, 'error' => 'El motor timbra facturas (I) y notas de crédito (E); este comprobante es tipo ' . $factura->tipo_comprobante];
            }
            $previo = CFDI::where('factura_id', $id)->whereNotNull('timbrefiscaldigitalUUID')->first();
            if ($previo && !$previo->cancelada_at) {
                self::marcar($id, self::TIMBRADA);
                return ['success' => false, 'error' => 'La factura ya tenía timbre (UUID ' . $previo->timbrefiscaldigitalUUID . ')'];
            }

            self::marcar($id, self::TIMBRANDO);
            $emisor = Emisor::paraFactura($factura);

            // Si un intento anterior timbró pero no alcanzó a guardar, se recupera ese timbre en lugar de timbrar otra vez
            $r = self::timbrePendiente($id);
            if ($r) {
                $fecha = Carbon::parse(self::atributo($r['cfdi'], 'cfdi:Comprobante', 'Fecha'));
                $xml = $r['cfdi'];
            } else {
                $emisor->exigirListo();
                $fecha = self::fechaEmision($factura);
                $xml = self::sellar(self::construir($factura, $emisor, $fecha), $emisor);

                $r = PacSw::para($emisor)->timbrar($xml);
                if (!$r['ok']) {
                    self::marcar($id, self::PENDIENTE);
                    return ['success' => false, 'error' => self::mensajePac($r)];
                }
                // Respaldo inmediato del timbre: es un documento fiscal emitido aunque falle lo que sigue
                Storage::put(self::rutaTimbre($id, $r['uuid']), $r['cfdi']);
            }

            DB::transaction(function () use ($factura, $r, $emisor, $fecha, $xml) {
                self::guardarTimbre($factura, $r, $emisor, $fecha, $xml);
            });
            self::bitacora($id, 'timbrado', ['uuid' => $r['uuid'], 'ambiente' => $emisor->ambiente, 'duplicado' => $r['duplicado']]);

            return ['success' => true, 'uuid' => strtoupper($r['uuid']), 'xml' => $r['cfdi'], 'duplicado' => $r['duplicado']];
        } catch (\Throwable $e) {
            self::marcar($id, self::PENDIENTE, [self::TIMBRANDO]);
            Log::error('CFDI timbrar #' . $id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            self::liberar($id);
        }
    }

    /** Arma, sella y valida el XML sin enviarlo al PAC (vista previa / diagnóstico). */
    public static function prevalidar(Factura $factura): array
    {
        try {
            $emisor = Emisor::paraFactura($factura);
            if (!$emisor->tieneCsd()) throw new RuntimeException('No se ha subido el CSD del emisor');
            $xml = self::sellar(self::construir($factura, $emisor, self::fechaEmision($factura)), $emisor);
            return ['success' => true, 'xml' => $xml];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private static function construir(Factura $factura, Emisor $emisor, Carbon $fecha): CfdiCreator40
    {
        return ($factura->tipo_comprobante ?: 'I') === 'E' ? Egreso::crear($factura, $emisor, $fecha) : Ingreso::crear($factura, $emisor, $fecha);
    }

    public static function sellar(CfdiCreator40 $creator, Emisor $emisor): string
    {
        $certificado = new Certificado($emisor->cerPem());
        if (strtoupper($certificado->getRfc()) !== $emisor->rfc) {
            throw new RuntimeException('El CSD pertenece al RFC ' . $certificado->getRfc() . ' y el emisor es ' . $emisor->rfc);
        }
        $creator->putCertificado($certificado, false);
        $resolver = config('cfdi.xsd_path');
        if ($resolver && is_dir($resolver)) $creator->setXmlResolver(new XmlResolver($resolver));

        try {
            $creator->addSello($emisor->keyPem(), $emisor->password());
        } catch (\RuntimeException $e) {
            throw new RuntimeException('No se pudo sellar con el CSD: revisa la contraseña de la llave privada en Configuración → Empresa');
        }
        $creator->moveSatDefinitionsToComprobante();

        if (config('cfdi.debug')) Storage::put('cfdi_debug.xml', $creator->asXml());

        $asserts = $creator->validate();
        if ($asserts->hasErrors()) {
            $errores = [];
            foreach ($asserts->errors() as $a) $errores[] = $a->getCode() . ' ' . $a->getTitle() . ($a->getExplanation() ? ': ' . $a->getExplanation() : '');
            throw new RuntimeException('El XML no pasa la validación del SAT: ' . implode(' | ', $errores));
        }
        return $creator->asXml();
    }

    /**
     * El SAT solo acepta comprobantes con fecha de las últimas 72 horas.
     * Si la factura es de hoy se usa la hora actual; si es más vieja que el límite se emite con la fecha actual.
     */
    public static function fechaEmision(Factura $factura): Carbon
    {
        $ahora = now('America/Mexico_City')->subMinute();
        if (!$factura->fecha) return $ahora;
        $dia = Carbon::parse($factura->fecha->format('Y-m-d'), 'America/Mexico_City');
        if ($dia->isAfter($ahora->copy()->endOfDay())) throw new RuntimeException('La fecha de la factura no puede ser futura');
        if ($dia->isSameDay($ahora)) return $ahora;
        $f = $dia->copy()->setTime(12, 0);
        return $f->lt($ahora->copy()->subHours(70)) ? $ahora : $f;
    }

    private static function guardarTimbre(Factura $factura, array $r, Emisor $emisor, Carbon $fecha, string $xmlSellado): void
    {
        $xml = $r['cfdi'] ?? $xmlSellado;
        $sello = self::atributo($xml, 'cfdi:Comprobante', 'Sello');
        $totales = [
            'SubTotal' => self::atributo($xml, 'cfdi:Comprobante', 'SubTotal'),
            'Total'    => self::atributo($xml, 'cfdi:Comprobante', 'Total'),
        ];
        CFDI::updateOrCreate(['factura_id' => $factura->factura_id], [
            'timbrefiscaldigitalUUID'             => strtoupper($r['uuid']),
            'timbrefiscaldigitalFechaTimbrado'    => $r['fechaTimbrado'] ?? now(),
            'timbrefiscaldigitalSelloCFD'         => $r['selloCFDI'] ?? $sello,
            'timbrefiscaldigitalSelloSAT'         => $r['selloSAT'] ?? null,
            'timbrefiscaldigitalNoCertificadoSAT' => $r['noCertificadoSAT'] ?? null,
            'comprobanteSerie'                    => $factura->serie?->serie,
            'comprobanteFolio'                    => $factura->folio,
            'comprobanteFecha'                    => $fecha->toDateString(),
            'comprobanteMoneda'                   => $factura->cat_monedas_clave ?: 'MXN',
            'comprobanteTipoCambio'               => $factura->tipo_cambio ?: 1,
            'comprobanteSubTotal'                 => $totales['SubTotal'] ?? $factura->subtotal,
            'comprobanteTotal'                    => $totales['Total'] ?? $factura->total,
            'comprobanteTipoDeComprobante'        => $factura->tipo_comprobante ?: 'I',
            'comprobanteMetodoPago'               => self::atributo($xml, 'cfdi:Comprobante', 'MetodoPago'),
            'comprobanteFormaPago'                => self::atributo($xml, 'cfdi:Comprobante', 'FormaPago'),
            'comprobanteNoCertificado'            => $r['noCertificadoCFDI'] ?? self::atributo($xml, 'cfdi:Comprobante', 'NoCertificado'),
            'comprobanteSello'                    => $sello,
            'emisorRfc'                           => $emisor->rfc,
            'receptorRfc'                         => self::atributo($xml, 'cfdi:Receptor', 'Rfc'),
            'cadena_original'                     => $r['cadenaOriginalSAT'] ?? null,
            'pac_ambiente'                        => $emisor->ambiente,
            'cancelacion_estatus'                 => null,
            'cancelada_at'                        => null,
        ]);
        DB::table('facturas')->where('factura_id', $factura->factura_id)->update([
            'xml' => $xml, 'version' => 4, 'estatus' => self::TIMBRADA,
            'fecha' => $fecha->toDateString(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------ cancelar

    /**
     * Solicita la cancelación al SAT. Si el receptor debe aceptarla, la factura sigue vigente con la cancelación "En proceso".
     * @return array{success:bool, estatus?:int, en_proceso?:bool, codigo?:string, mensaje?:string, error?:string}
     */
    public static function cancelar(Factura $factura, string $motivo, ?string $folioSustitucion = null): array
    {
        $id = (int) $factura->factura_id;
        if (!isset(self::MOTIVOS[$motivo])) return ['success' => false, 'error' => 'Motivo de cancelación inválido'];
        $folioSustitucion = $folioSustitucion ? strtoupper(trim($folioSustitucion)) : null;
        if ($motivo === '01') {
            if (!$folioSustitucion || !preg_match('/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/', $folioSustitucion)) {
                return ['success' => false, 'error' => 'El motivo 01 requiere el UUID de la factura que sustituye a ésta'];
            }
        } else {
            $folioSustitucion = null;
        }
        if (!self::bloquear($id)) return ['success' => false, 'error' => 'La factura se está procesando en otra sesión'];

        try {
            $factura->refresh();
            if ((int) $factura->estatus === self::CANCELADA) return ['success' => false, 'error' => 'La factura ya está cancelada'];
            if ((int) $factura->estatus !== self::TIMBRADA) return ['success' => false, 'error' => 'Solo se pueden cancelar facturas timbradas'];
            $cfdi = CFDI::where('factura_id', $id)->first();
            if (!$cfdi || !$cfdi->timbrefiscaldigitalUUID) return ['success' => false, 'error' => 'La factura no tiene UUID timbrado'];
            if ($folioSustitucion && strcasecmp($folioSustitucion, $cfdi->timbrefiscaldigitalUUID) === 0) {
                return ['success' => false, 'error' => 'El folio de sustitución no puede ser la misma factura'];
            }
            // El SAT no deja cancelar una factura con notas de crédito o complementos de pago vigentes relacionados
            if (($factura->tipo_comprobante ?: 'I') === 'I') {
                $notas = DB::table('facturas')->where('factura_relacionada_id', $id)->where('tipo_comprobante', 'E')
                    ->where('estatus', self::TIMBRADA)->whereNull('deleted_at')->pluck('folio');
                if ($notas->isNotEmpty()) return ['success' => false, 'error' => 'Primero cancela las notas de crédito vigentes de esta factura: ' . $notas->implode(', ')];
                $pagos = DB::table('complemento_pago_documentos as d')->join('complementos_pago as c', 'c.id', '=', 'd.complemento_pago_id')
                    ->where('d.factura_id', $id)->where('c.estatus', 'Timbrado')->whereNull('c.deleted_at')->pluck('c.folio');
                if ($pagos->isNotEmpty()) return ['success' => false, 'error' => 'Primero cancela los complementos de pago vigentes de esta factura: ' . $pagos->implode(', ')];
            }
            if ($cfdi->cancelacion_estatus === 'En proceso') {
                $c = self::consultar($factura);
                return ['success' => false, 'error' => 'Ya hay una solicitud de cancelación en proceso (el receptor debe aceptarla). Estado SAT: '
                    . ($c['estado'] ?? 'sin respuesta')];
            }

            $emisor = Emisor::paraFactura($factura);
            $emisor->exigirListo();
            $r = PacSw::para($emisor)->cancelar($cfdi->timbrefiscaldigitalUUID, $motivo, $folioSustitucion);
            if (!$r['ok']) return ['success' => false, 'error' => self::mensajePac($r)];

            if (!empty($r['acuse'])) {
                $acuse = str_contains($r['acuse'], '<') ? $r['acuse'] : (base64_decode($r['acuse'], true) ?: $r['acuse']);
                Storage::put("acuses_cancelacion/{$id}.xml", $acuse);
            }
            $cfdi->update([
                'cancelacion_motivo' => $motivo, 'cancelacion_folio_sustitucion' => $folioSustitucion,
                'cancelacion_solicitada_at' => now(), 'cancelacion_estatus' => 'En proceso',
            ]);

            // ¿Quedó cancelada de inmediato o espera la aceptación del receptor?
            $enProceso = false;
            try {
                $sat = PacSw::para($emisor)->consultar($emisor->rfc, (string) $cfdi->receptorRfc, (float) $cfdi->comprobanteTotal,
                    $cfdi->timbrefiscaldigitalUUID, $cfdi->comprobanteSello);
                $enProceso = strcasecmp($sat['estado'], 'Cancelado') !== 0
                    && (stripos($sat['estatus_cancelacion'], 'proceso') !== false || stripos($sat['es_cancelable'], 'con aceptaci') !== false);
            } catch (\Throwable $e) {
                Log::info('CFDI cancelar #' . $id . ': no se pudo consultar el estatus tras cancelar: ' . $e->getMessage());
            }

            if ($enProceso) {
                self::bitacora($id, 'cancelacion_solicitada', ['motivo' => $motivo, 'folio_sustitucion' => $folioSustitucion, 'codigo_sat' => $r['codigo']]);
                return ['success' => true, 'en_proceso' => true, 'estatus' => self::TIMBRADA, 'codigo' => $r['codigo'],
                    'mensaje' => 'Solicitud enviada. El receptor tiene 72 horas para aceptarla; mientras tanto la factura sigue vigente.'];
            }

            self::confirmarCancelacion($factura, $cfdi);
            self::bitacora($id, 'cancelacion', ['motivo' => $motivo, 'folio_sustitucion' => $folioSustitucion, 'codigo_sat' => $r['codigo']]);
            return ['success' => true, 'en_proceso' => false, 'estatus' => self::CANCELADA, 'codigo' => $r['codigo'], 'mensaje' => (($factura->tipo_comprobante ?: 'I') === 'E' ? 'Nota de crédito cancelada' : 'Factura cancelada') . ' ante el SAT'];
        } catch (\Throwable $e) {
            Log::error('CFDI cancelar #' . $id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            self::liberar($id);
        }
    }

    private static function confirmarCancelacion(Factura $factura, CFDI $cfdi): void
    {
        DB::transaction(function () use ($factura, $cfdi) {
            $cfdi->update(['cancelacion_estatus' => 'Cancelado', 'cancelada_at' => now()]);
            DB::table('facturas')->where('factura_id', $factura->factura_id)
                ->update(['estatus' => self::CANCELADA, 'saldo_disponible' => 0, 'updated_at' => now()]);
            // Al cancelar una nota de crédito, su importe vuelve al saldo de la factura que disminuía
            if ($factura->tipo_comprobante === 'E' && $factura->factura_relacionada_id) {
                $original = DB::table('facturas')->where('factura_id', $factura->factura_relacionada_id)->lockForUpdate()->first();
                if ($original && (int) $original->estatus !== self::CANCELADA) {
                    $saldo = min((float) $original->total, (float) $original->saldo_disponible + abs((float) $factura->total));
                    DB::table('facturas')->where('factura_id', $original->factura_id)->update(['saldo_disponible' => $saldo, 'updated_at' => now()]);
                }
            }
        });
    }

    // ------------------------------------------------------------------ consultar

    /**
     * Consulta el estatus en el SAT y, si $actualizar, alinea la factura:
     * Cancelado → cancela; solicitud rechazada → la cancelación se descarta y la factura sigue vigente.
     */
    public static function consultar(Factura $factura, bool $actualizar = true): array
    {
        try {
            $cfdi = CFDI::where('factura_id', $factura->factura_id)->first();
            if (!$cfdi || !$cfdi->timbrefiscaldigitalUUID) return ['success' => false, 'error' => 'La factura no tiene UUID timbrado'];
            $emisor = Emisor::paraFactura($factura);
            $sat = PacSw::para($emisor)->consultar($cfdi->emisorRfc ?: $emisor->rfc, (string) ($cfdi->receptorRfc ?: $factura->contacto?->rfc),
                (float) $cfdi->comprobanteTotal, $cfdi->timbrefiscaldigitalUUID, $cfdi->comprobanteSello ?: $cfdi->timbrefiscaldigitalSelloCFD);

            $antes = (int) $factura->estatus;
            $accion = null;
            if ($actualizar) {
                if (strcasecmp($sat['estado'], 'Cancelado') === 0 && $antes !== self::CANCELADA) {
                    self::confirmarCancelacion($factura, $cfdi);
                    self::bitacora($factura->factura_id, 'cancelacion', ['origen' => 'consulta SAT', 'estatus_cancelacion' => $sat['estatus_cancelacion']]);
                    $accion = 'cancelada';
                } elseif (strcasecmp($sat['estado'], 'Vigente') === 0 && $cfdi->cancelacion_estatus === 'En proceso'
                    && stripos($sat['estatus_cancelacion'], 'rechaz') !== false) {
                    $cfdi->update(['cancelacion_estatus' => 'Rechazada']);
                    self::bitacora($factura->factura_id, 'cancelacion_rechazada', ['estatus_cancelacion' => $sat['estatus_cancelacion']]);
                    $accion = 'rechazada';
                }
            }
            return ['success' => true, 'accion' => $accion, 'estatus_local' => $antes,
                'estatus_nuevo' => $accion === 'cancelada' ? self::CANCELADA : $antes,
                'cancelacion' => $cfdi->fresh()->cancelacion_estatus] + $sat;
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ------------------------------------------------------------------ apoyo

    private static function rutaTimbre(int $facturaId, string $uuid): string
    {
        return "cfdi/timbrados/{$facturaId}/" . strtoupper($uuid) . '.xml';
    }

    /** Timbre guardado en disco que no llegó a la base de datos (p. ej. se cayó la conexión tras timbrar). */
    private static function timbrePendiente(int $facturaId): ?array
    {
        foreach (Storage::files("cfdi/timbrados/{$facturaId}") as $archivo) {
            $xml = Storage::get($archivo);
            $uuid = self::atributo($xml, 'tfd:TimbreFiscalDigital', 'UUID');
            if (!$uuid || DB::table('cfdi')->whereRaw('upper("timbrefiscaldigitalUUID") = ?', [strtoupper($uuid)])->exists()) continue;
            Log::warning("CFDI: se recupera el timbre {$uuid} de la factura #{$facturaId} que no se había guardado");
            return ['ok' => true, 'duplicado' => true, 'uuid' => $uuid, 'cfdi' => $xml,
                'fechaTimbrado' => self::atributo($xml, 'tfd:TimbreFiscalDigital', 'FechaTimbrado'),
                'selloCFDI' => self::atributo($xml, 'tfd:TimbreFiscalDigital', 'SelloCFD'),
                'selloSAT' => self::atributo($xml, 'tfd:TimbreFiscalDigital', 'SelloSAT'),
                'noCertificadoSAT' => self::atributo($xml, 'tfd:TimbreFiscalDigital', 'NoCertificadoSAT')];
        }
        return null;
    }

    public static function bloquear(int $id, int $clave = self::LOCK): bool
    {
        return (bool) DB::selectOne('select pg_try_advisory_lock(?, ?) as ok', [$clave, $id])->ok;
    }

    public static function liberar(int $id, int $clave = self::LOCK): void
    {
        DB::selectOne('select pg_advisory_unlock(?, ?) as ok', [$clave, $id]);
    }

    private static function marcar(int $id, int $estatus, ?array $soloSi = null): void
    {
        $q = DB::table('facturas')->where('factura_id', $id);
        if ($soloSi) $q->whereIn('estatus', $soloSi);
        $q->update(['estatus' => $estatus, 'updated_at' => now()]);
    }

    public static function mensajePac(array $r): string
    {
        $m = $r['error'] ?? 'Error del PAC';
        if (!empty($r['detalle']) && !str_contains($m, (string) $r['detalle'])) $m .= ' — ' . $r['detalle'];
        return $m;
    }

    public static function atributo(string $xml, string $nodo, string $attr): ?string
    {
        return preg_match('/<' . preg_quote($nodo, '/') . '\b[^>]*\s' . $attr . '="([^"]*)"/s', $xml, $m) ? html_entity_decode($m[1], ENT_XML1) : null;
    }

    private static function bitacora(int $facturaId, string $accion, array $detalle): void
    {
        if (!Schema::hasTable('bitacora_factura')) return;
        try {
            DB::table('bitacora_factura')->insert([
                'factura_id' => $facturaId, 'accion' => $accion,
                'detalle' => json_encode($detalle + ['user_id' => Auth::id(), 'fecha' => now()->toDateTimeString()], JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('bitacora_factura: ' . $e->getMessage());
        }
    }
}

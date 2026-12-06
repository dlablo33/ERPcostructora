<?php

namespace App\Services\Cfdi;

use App\Models\Facturacion\DatosGenerales;
use App\Models\Nomina;
use App\Models\Plantilla;
use App\Models\ReciboNomina;
use App\Services\Nomina\Calculadora;
use Carbon\Carbon;
use CfdiUtils\CfdiCreator40;
use CfdiUtils\Elements\Nomina12\Nomina as Nomina12;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Recibo de nómina timbrado: CFDI 4.0 tipo N con el complemento de nómina 1.2 (TipoNomina O),
 * armado con el desglose que guardó la Calculadora. Usa el mismo CSD y PAC del emisor que la facturación.
 */
class Nominas
{
    private const LOCK = 740012;

    public const ESTADOS = [
        'AGU' => 'Aguascalientes', 'BCN' => 'Baja California', 'BCS' => 'Baja California Sur', 'CAM' => 'Campeche', 'CHP' => 'Chiapas',
        'CHH' => 'Chihuahua', 'CMX' => 'Ciudad de México', 'COA' => 'Coahuila', 'COL' => 'Colima', 'DUR' => 'Durango', 'GUA' => 'Guanajuato',
        'GRO' => 'Guerrero', 'HID' => 'Hidalgo', 'JAL' => 'Jalisco', 'MEX' => 'Estado de México', 'MIC' => 'Michoacán', 'MOR' => 'Morelos',
        'NAY' => 'Nayarit', 'NLE' => 'Nuevo León', 'OAX' => 'Oaxaca', 'PUE' => 'Puebla', 'QUE' => 'Querétaro', 'ROO' => 'Quintana Roo',
        'SLP' => 'San Luis Potosí', 'SIN' => 'Sinaloa', 'SON' => 'Sonora', 'TAB' => 'Tabasco', 'TAM' => 'Tamaulipas', 'TLA' => 'Tlaxcala',
        'VER' => 'Veracruz', 'YUC' => 'Yucatán', 'ZAC' => 'Zacatecas',
    ];

    // ------------------------------------------------------------------ emisor / validación previa

    public static function emisor(Nomina $n): Emisor
    {
        $id = $n->datos_generales_id ?: Plantilla::where('plantilla_id', $n->empleado_id)->value('datos_generales_id');
        $dg = $id ? DatosGenerales::find($id) : null;
        $dg ??= DatosGenerales::where('activo', true)->orderBy('datos_generales_id')->first() ?? DatosGenerales::orderBy('datos_generales_id')->first();
        return Emisor::para($dg);
    }

    /** Lo que le falta a la nómina (o al empleado o a la empresa) para poder timbrarse. */
    public static function faltantes(Nomina $n, ?Emisor $emisor = null): array
    {
        $f = [];
        $e = Plantilla::where('plantilla_id', $n->empleado_id)->first();
        if (!$e) return ['El empleado de la nómina ya no existe'];
        if (!$n->detalle) $f[] = 'Recalcula la nómina: se calculó con el método anterior y no tiene el desglose fiscal';
        $f = array_merge($f, self::faltantesEmpleado($e));
        $regimen = $e->satcat_nomina_regimenes_clave ?: '02';
        $contrato = $e->satcat_nomina_contratos_clave ?: '01';
        if (self::conSeguridadSocial($regimen, $contrato)) {
            $emisor ??= self::emisor($n);
            if (!self::registroPatronal($emisor)) $f[] = 'Registro patronal de la empresa (Configuración → Empresa → Facturación electrónica)';
        }
        if ((float) $n->neto_pagar < 0) $f[] = 'El neto a pagar no puede ser negativo';
        return $f;
    }

    public static function faltantesEmpleado(Plantilla $empleado): array
    {
        $faltantes = [];
        $rfc = mb_strtoupper(trim((string) $empleado->rfc));
        if (!preg_match('/^[A-ZÑ&]{4}\d{6}[A-Z\d]{3}$/u', $rfc) || in_array($rfc, ['XAXX010101000', 'XEXX010101000'], true)) {
            $faltantes[] = 'RFC del empleado (13 caracteres, persona física; no el genérico)';
        }
        if (!preg_match('/^[A-Z][AEIOUX][A-Z]{2}\d{6}[HM][A-Z]{5}[0-9A-Z]\d$/', strtoupper(trim((string) $empleado->curp)))) {
            $faltantes[] = 'CURP del empleado';
        }
        if (!preg_match('/^\d{5}$/', (string) $empleado->satcat_codigos_postales_codigo_postal)) {
            $faltantes[] = 'Código postal fiscal del empleado';
        }
        if (self::conSeguridadSocial($empleado->satcat_nomina_regimenes_clave ?: '02', $empleado->satcat_nomina_contratos_clave ?: '01')) {
            if (!preg_match('/^\d{1,15}$/', (string) $empleado->numero_seguro_social)) $faltantes[] = 'NSS del empleado';
            if (!$empleado->fecha_ingreso) $faltantes[] = 'Fecha de ingreso del empleado';
        }

        return $faltantes;
    }

    private static function conSeguridadSocial(string $regimen, string $contrato): bool
    {
        return $regimen === '02' && (int) $contrato >= 1 && (int) $contrato <= 8;
    }

    private static function registroPatronal(Emisor $emisor): ?string
    {
        return trim((string) ($emisor->datos?->registro_patronal ?: env('CFDI_REGISTRO_PATRONAL', ''))) ?: null;
    }

    // ------------------------------------------------------------------ timbrar

    public static function timbrar(Nomina $n): array
    {
        if (!Motor::bloquear((int) $n->id, self::LOCK)) return ['success' => false, 'error' => 'La nómina se está timbrando en otra sesión'];
        try {
            $n->refresh();
            if ($n->estatus_cfdi === 'Timbrada') return ['success' => false, 'error' => "La nómina {$n->folio} ya está timbrada"];
            if ($n->estatus === Nomina::ESTATUS_CANCELADA) return ['success' => false, 'error' => "La nómina {$n->folio} está cancelada"];
            $emisor = self::emisor($n);
            $emisor->exigirListo();
            if ($faltan = self::faltantes($n, $emisor)) {
                return ['success' => false, 'error' => "{$n->empleado_nombre}: falta " . implode(', ', $faltan)];
            }

            $pendiente = self::timbrePendiente($n);
            if ($pendiente) {
                $r = $pendiente;
            } else {
                $xml = Motor::sellar(self::construir($n, $emisor, now('America/Mexico_City')->subMinute()), $emisor);
                $r = PacSw::para($emisor)->timbrar($xml);
                if (!$r['ok']) return ['success' => false, 'error' => "{$n->empleado_nombre}: " . Motor::mensajePac($r)];
                Storage::put(self::ruta($n->id, $r['uuid']), $r['cfdi']);
            }
            self::guardar($n, $r, $emisor);
            return ['success' => true, 'uuid' => strtoupper($r['uuid'])];
        } catch (\Throwable $e) {
            Log::error('Timbrar nómina #' . $n->id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => "{$n->empleado_nombre}: " . $e->getMessage()];
        } finally {
            Motor::liberar((int) $n->id, self::LOCK);
        }
    }

    /** XML sin sellar (CFDI N + nómina 1.2) a partir del desglose del cálculo. */
    public static function construir(Nomina $n, Emisor $emisor, Carbon $fecha): CfdiCreator40
    {
        $d = is_array($n->detalle) ? $n->detalle : json_decode((string) $n->detalle, true);
        if (!$d) throw new RuntimeException('La nómina no tiene el desglose del cálculo');
        $e = Plantilla::where('plantilla_id', $n->empleado_id)->firstOrFail();
        $t = $d['totales'];
        $subtotal = round($t['percepciones'] + $t['otros_pagos'], 2);
        $descuento = round($t['deducciones'], 2);
        $num = fn ($v) => number_format((float) $v, 2, '.', '');

        $creator = new CfdiCreator40(array_filter([
            'Serie' => 'NOM', 'Folio' => (string) $n->id, 'Fecha' => $fecha->format('Y-m-d\TH:i:s'),
            'SubTotal' => $num($subtotal), 'Descuento' => $descuento > 0 ? $num($descuento) : null,
            'Moneda' => 'MXN', 'Total' => $num($subtotal - $descuento), 'TipoDeComprobante' => 'N', 'Exportacion' => '01',
            'MetodoPago' => 'PUE', 'LugarExpedicion' => $emisor->cp,
        ], fn ($v) => $v !== null));
        $c = $creator->comprobante();
        $c->addEmisor(['Rfc' => $emisor->rfc, 'Nombre' => mb_strtoupper($emisor->nombre), 'RegimenFiscal' => $emisor->regimen]);
        $c->addReceptor([
            'Rfc' => mb_strtoupper(trim($e->rfc)), 'Nombre' => self::nombreFiscal($e),
            'DomicilioFiscalReceptor' => $e->satcat_codigos_postales_codigo_postal, 'RegimenFiscalReceptor' => '605', 'UsoCFDI' => 'CN01',
        ]);
        $c->addConcepto(array_filter([
            'ClaveProdServ' => '84111505', 'Cantidad' => '1', 'ClaveUnidad' => 'ACT', 'Descripcion' => 'Pago de nómina',
            'ValorUnitario' => $num($subtotal), 'Importe' => $num($subtotal), 'Descuento' => $descuento > 0 ? $num($descuento) : null, 'ObjetoImp' => '01',
        ], fn ($v) => $v !== null));

        $periodo = $d['periodo'];
        $regimen = $e->satcat_nomina_regimenes_clave ?: '02';
        $contrato = $e->satcat_nomina_contratos_clave ?: '01';
        $nomina = new Nomina12(array_filter([
            'TipoNomina' => 'O', 'FechaPago' => $periodo['fecha_pago'], 'FechaInicialPago' => $periodo['inicio'], 'FechaFinalPago' => $periodo['fin'],
            'NumDiasPagados' => number_format((float) $periodo['dias_pagados'], 3, '.', ''),
            'TotalPercepciones' => $t['percepciones'] > 0 ? $num($t['percepciones']) : null,
            'TotalDeducciones' => $t['deducciones'] > 0 ? $num($t['deducciones']) : null,
            'TotalOtrosPagos' => !empty($d['otros_pagos']) ? $num($t['otros_pagos']) : null,
        ], fn ($v) => $v !== null));

        $seguridad = self::conSeguridadSocial($regimen, $contrato);
        if ($seguridad) $nomina->addEmisor(['RegistroPatronal' => self::registroPatronal($emisor)]);

        $receptor = [
            'Curp' => strtoupper(trim($e->curp)), 'TipoContrato' => $contrato, 'Sindicalizado' => 'No',
            'TipoJornada' => $e->satcat_nomina_jornadas_clave ?: '01', 'TipoRegimen' => $regimen,
            'NumEmpleado' => mb_substr((string) ($e->numero_empleado_interno ?: $e->plantilla_id), 0, 15),
            'Puesto' => $n->puesto && $n->puesto !== 'Sin puesto' ? mb_substr($n->puesto, 0, 100) : null,
            'PeriodicidadPago' => $e->satcat_nomina_periodicidades_clave ?: (Calculadora::PERIODICIDAD_SAT[$n->periodo_tipo] ?? '99'),
            'ClaveEntFed' => self::entidad($e, $emisor),
        ];
        if ($seguridad) {
            $ingreso = Carbon::parse($e->fecha_ingreso);
            $semanas = intdiv($ingreso->diffInDays(Carbon::parse($periodo['fin'])) + 1, 7);
            $receptor += [
                'NumSeguridadSocial' => (string) $e->numero_seguro_social,
                'FechaInicioRelLaboral' => $ingreso->toDateString(),
                'Antigüedad' => 'P' . $semanas . 'W',
                'RiesgoPuesto' => $emisor->datos?->riesgo_puesto ?: '1',
                'SalarioBaseCotApor' => $num($d['salario']['sbc']),
                'SalarioDiarioIntegrado' => $num($d['salario']['sdi']),
            ];
        }
        $nomina->addReceptor(array_filter($receptor, fn ($v) => $v !== null && $v !== ''));

        if (!empty($d['percepciones'])) {
            $p = $nomina->addPercepciones(['TotalSueldos' => $num($t['sueldos']), 'TotalGravado' => $num($t['gravado']), 'TotalExento' => $num($t['exento'])]);
            foreach ($d['percepciones'] as $x) {
                $p->addPercepcion(['TipoPercepcion' => $x['tipo'], 'Clave' => self::clave($x['clave']), 'Concepto' => mb_substr($x['concepto'], 0, 100),
                    'ImporteGravado' => $num($x['gravado']), 'ImporteExento' => $num($x['exento'])]);
            }
        }
        if (!empty($d['deducciones'])) {
            $ded = $nomina->addDeducciones(array_filter([
                'TotalOtrasDeducciones' => $t['otras_deducciones'] > 0 ? $num($t['otras_deducciones']) : null,
                'TotalImpuestosRetenidos' => $t['impuestos_retenidos'] > 0 ? $num($t['impuestos_retenidos']) : null,
            ], fn ($v) => $v !== null));
            foreach ($d['deducciones'] as $x) {
                $ded->addDeduccion(['TipoDeduccion' => $x['tipo'], 'Clave' => self::clave($x['clave']), 'Concepto' => mb_substr($x['concepto'], 0, 100), 'Importe' => $num($x['importe'])]);
            }
        }
        if (!empty($d['otros_pagos'])) {
            $op = $nomina->addOtrosPagos();
            foreach ($d['otros_pagos'] as $x) {
                $nodo = $op->addOtrosPago(['TipoOtroPago' => $x['tipo'], 'Clave' => self::clave($x['clave']), 'Concepto' => mb_substr($x['concepto'], 0, 100), 'Importe' => $num($x['importe'])]);
                if ($x['tipo'] === '002') $nodo->addSubsidioAlEmpleo(['SubsidioCausado' => $num($x['subsidio_causado'] ?? 0)]);
            }
        }
        $c->addComplemento($nomina);
        return $creator;
    }

    private static function guardar(Nomina $n, array $r, Emisor $emisor): void
    {
        $uuid = strtoupper($r['uuid']);
        $xml = $r['cfdi'];
        DB::transaction(function () use ($n, $r, $emisor, $uuid, $xml) {
            $n->forceFill([
                'uuid' => $uuid, 'estatus_cfdi' => 'Timbrada', 'xml' => $xml, 'sello' => Motor::atributo($xml, 'cfdi:Comprobante', 'Sello'),
                'fecha_timbrado' => $r['fechaTimbrado'] ?? now(), 'pac_ambiente' => $emisor->ambiente,
                'datos_generales_id' => $emisor->datos?->datos_generales_id,
                'cancelacion_motivo' => null, 'cancelacion_folio_sustitucion' => null, 'cancelada_at' => null,
            ])->save();
            self::aplicarPrestamos($n);

            $tfd = Representacion::desdeXml($xml);
            $recibo = ReciboNomina::where('nomina_id', $n->id)->first() ?? new ReciboNomina(['nomina_id' => $n->id, 'folio' => ReciboNomina::generarFolio()]);
            $e = Plantilla::where('plantilla_id', $n->empleado_id)->first();
            $recibo->forceFill([
                'empleado_id' => $n->empleado_id, 'empleado_nombre' => $n->empleado_nombre, 'rfc' => $e?->rfc, 'curp' => $e?->curp,
                'nss' => $e?->numero_seguro_social, 'puesto' => $n->puesto,
                'periodo' => ucfirst($n->periodo_tipo) . ' ' . $n->periodo_inicio?->format('d/m/Y') . ' - ' . $n->periodo_fin?->format('d/m/Y'),
                'fecha_inicio' => $n->periodo_inicio, 'fecha_fin' => $n->periodo_fin, 'fecha_pago' => $n->fecha_pago ?? $n->periodo_fin,
                'dias_pagados' => (int) round((float) $n->dias_trabajados), 'total_percepciones' => $n->total_percepciones,
                'total_deducciones' => $n->total_deducciones, 'neto_pagar' => $n->neto_pagar,
                'uuid' => $uuid, 'estatus_timbrado' => ReciboNomina::ESTATUS_TIMBRADO, 'fecha_timbrado' => $r['fechaTimbrado'] ?? now(),
                'sello_cfd' => $tfd['sello'], 'sello_sat' => $tfd['sello_sat'], 'no_certificado_sat' => $tfd['no_certificado_sat'],
                'cadena_original' => $tfd['cadena_tfd'], 'xml_path' => self::ruta($n->id, $uuid),
                'empresa_razon_social' => $emisor->nombre, 'empresa_rfc' => $emisor->rfc, 'empresa_regimen_fiscal' => $emisor->regimen,
                'timbrado_por' => auth()->id(), 'created_by' => $recibo->created_by ?? auth()->id(),
            ])->save();
        });
    }

    // ------------------------------------------------------------------ cancelar

    /** Los CFDI de nómina se cancelan sin aceptación del receptor. */
    public static function cancelar(Nomina $n, string $motivo = '02', ?string $folioSustitucion = null): array
    {
        if (!isset(Motor::MOTIVOS[$motivo])) return ['success' => false, 'error' => 'Motivo de cancelación inválido'];
        $folioSustitucion = $motivo === '01' ? strtoupper(trim((string) $folioSustitucion)) : null;
        if ($motivo === '01' && !preg_match('/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/', (string) $folioSustitucion)) {
            return ['success' => false, 'error' => 'El motivo 01 requiere el UUID del recibo que sustituye a éste'];
        }
        if (!Motor::bloquear((int) $n->id, self::LOCK)) return ['success' => false, 'error' => 'La nómina se está procesando en otra sesión'];
        try {
            $n->refresh();
            if ($n->estatus_cfdi !== 'Timbrada' || !$n->uuid) return ['success' => false, 'error' => 'La nómina no está timbrada'];
            $emisor = self::emisor($n);
            $emisor->exigirListo();
            $r = PacSw::para($emisor)->cancelar($n->uuid, $motivo, $folioSustitucion);
            if (!$r['ok']) return ['success' => false, 'error' => Motor::mensajePac($r)];
            if (!empty($r['acuse'])) {
                $acuse = str_contains($r['acuse'], '<') ? $r['acuse'] : (base64_decode($r['acuse'], true) ?: $r['acuse']);
                Storage::put("acuses_cancelacion/nomina/{$n->id}_{$n->uuid}.xml", $acuse);
            }
            DB::transaction(function () use ($n, $motivo, $folioSustitucion) {
                self::revertirPrestamos($n);
                $n->forceFill(['estatus_cfdi' => 'Cancelada', 'cancelacion_motivo' => $motivo,
                    'cancelacion_folio_sustitucion' => $folioSustitucion, 'cancelada_at' => now()])->save();
                ReciboNomina::where('nomina_id', $n->id)->where('uuid', $n->uuid)->update([
                    'estatus_timbrado' => ReciboNomina::ESTATUS_CANCELADO, 'cancelado_por' => auth()->id(),
                    'motivo_cancelacion' => $motivo . ' - ' . Motor::MOTIVOS[$motivo], 'updated_at' => now(),
                ]);
            });
            if (Storage::exists(self::ruta($n->id, $n->uuid))) Storage::move(self::ruta($n->id, $n->uuid), self::ruta($n->id, $n->uuid) . '.cancelado');
            return ['success' => true, 'codigo' => $r['codigo'] ?? null, 'mensaje' => 'Recibo de nómina cancelado ante el SAT'];
        } catch (\Throwable $e) {
            Log::error('Cancelar nómina #' . $n->id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            Motor::liberar((int) $n->id, self::LOCK);
        }
    }

    // ------------------------------------------------------------------ préstamos

    /** Descuenta del saldo de los préstamos los abonos de la nómina (una sola vez). */
    public static function aplicarPrestamos(Nomina $n): void
    {
        if ($n->prestamos_aplicados) return;
        $d = is_array($n->detalle) ? $n->detalle : json_decode((string) $n->detalle, true);
        foreach ($d['deducciones'] ?? [] as $x) {
            if (empty($x['prestamo_id'])) continue;
            $p = DB::table('prestamos')->where('id', $x['prestamo_id'])->lockForUpdate()->first();
            if (!$p) continue;
            $restante = round(max(0, (float) $p->monto_restante - (float) $x['importe']), 2);
            DB::table('prestamos')->where('id', $p->id)->update(['monto_restante' => $restante,
                'estatus' => $restante <= 0 ? 'Liquidado' : $p->estatus, 'updated_at' => now()]);
        }
        $n->forceFill(['prestamos_aplicados' => true])->save();
    }

    public static function revertirPrestamos(Nomina $n): void
    {
        if (!$n->prestamos_aplicados) return;
        $d = is_array($n->detalle) ? $n->detalle : json_decode((string) $n->detalle, true);
        foreach ($d['deducciones'] ?? [] as $x) {
            if (empty($x['prestamo_id'])) continue;
            $p = DB::table('prestamos')->where('id', $x['prestamo_id'])->lockForUpdate()->first();
            if (!$p) continue;
            DB::table('prestamos')->where('id', $p->id)->update(['monto_restante' => round((float) $p->monto_restante + (float) $x['importe'], 2),
                'estatus' => $p->estatus === 'Liquidado' ? 'Activo' : $p->estatus, 'updated_at' => now()]);
        }
        $n->forceFill(['prestamos_aplicados' => false])->save();
    }

    // ------------------------------------------------------------------ apoyo

    private static function ruta(int $id, string $uuid): string
    {
        return 'cfdi/nomina/' . $id . '/' . strtoupper($uuid) . '.xml';
    }

    /** Si el PAC timbró pero no se alcanzó a guardar, se recupera el XML en lugar de timbrar otra vez. */
    private static function timbrePendiente(Nomina $n): ?array
    {
        foreach (Storage::files('cfdi/nomina/' . $n->id) as $f) {
            if (!str_ends_with($f, '.xml')) continue;
            $xml = Storage::get($f);
            $uuid = Motor::atributo($xml, 'tfd:TimbreFiscalDigital', 'UUID');
            if ($uuid) return ['ok' => true, 'uuid' => $uuid, 'cfdi' => $xml, 'fechaTimbrado' => Motor::atributo($xml, 'tfd:TimbreFiscalDigital', 'FechaTimbrado')];
        }
        return null;
    }

    /** Nombre como en la constancia: mayúsculas y sin acentos (la Ñ se conserva). */
    private static function nombreFiscal(Plantilla $e): string
    {
        $n = mb_strtoupper(trim(preg_replace('/\s+/', ' ', implode(' ', array_filter([$e->nombre, $e->apellido_paterno, $e->apellido_materno])))));
        return strtr($n, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']);
    }

    private static function clave(string $c): string
    {
        $c = preg_replace('/[^A-Za-z0-9]/', '', $c);
        return str_pad(mb_substr($c, 0, 15), 3, '0', STR_PAD_LEFT);
    }

    /** Entidad federativa donde se presta el servicio (c_Estado). */
    private static function entidad(Plantilla $e, Emisor $emisor): string
    {
        foreach ([$e->satcat_estados_clave, $e->estado, $emisor->datos?->entidad_federativa, $emisor->datos?->estado] as $v) {
            $v = trim((string) $v);
            if ($v === '') continue;
            if (isset(self::ESTADOS[strtoupper($v)])) return strtoupper($v);
            $buscar = mb_strtolower(strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']));
            foreach (self::ESTADOS as $clave => $nombre) {
                $n = mb_strtolower(strtr($nombre, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']));
                if ($buscar === $n || str_contains($buscar, $n)) return $clave;
            }
        }
        return 'CMX';
    }
}

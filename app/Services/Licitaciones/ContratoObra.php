<?php

namespace App\Services\Licitaciones;

use App\Models\Facturacion\Factura;
use App\Services\Cfdi\Motor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Contrato de obra con la dependencia (cliente), fase 3 de licitaciones. Reglas tomadas de la
 * Ley de Obras Públicas para el Estado y Municipios de Nuevo León:
 *
 *  - Catálogo de venta a precios unitarios (del presupuesto del proyecto o de la oferta adjudicada).
 *  - Anticipo: % del monto original. Se factura con CFDI de anticipo (84111506) y se amortiza en cada
 *    estimación en la misma proporción; la última estimación amortiza el resto.
 *  - Estimación: cantidades × PU en periodos no mayores a un mes, sin traslaparse.
 *      base       = importe + ajuste de costos
 *      neto       = base + IVA − amortización (+ su IVA) − retenciones (p. ej. 5 al millar) − penas
 *    Flujo: borrador → presentada → autorizada (corre el plazo de pago en días hábiles) → cobrada.
 *  - Convenios: si en conjunto rebasan el 25 % del monto o del plazo se exige dictamen.
 *  - Ajuste de costos: factores autorizados por la dependencia, acumulados contra la fecha de la propuesta.
 *    Se aplican a la obra ejecutada desde su vigencia, sin la parte cubierta por el anticipo.
 *    Si se autoriza un factor ya estimado, la diferencia se cobra con una estimación de ajuste.
 *  - CFDI: estimación (ingreso PPD, relacionada 07 con el anticipo) y aplicación de anticipo (egreso 07).
 *  - Recepción y finiquito: cierra saldos y deja vigente la garantía de vicios ocultos.
 */
class ContratoObra
{
    public const ESTATUS = ['borrador', 'vigente', 'terminado', 'finiquitado', 'cancelado'];
    public const EST_ESTATUS = ['borrador', 'presentada', 'autorizada', 'cobrada', 'cancelada'];
    public const MODALIDADES = ['precio_unitario' => 'Precios unitarios', 'precio_alzado' => 'Precio alzado', 'mixto' => 'Mixto'];
    public const RETENCIONES_OMISION = [
        ['clave' => '5_millar', 'nombre' => 'Inspección, vigilancia y control (5 al millar)', 'porcentaje' => 0.5],
    ];
    public const CLAVE_ANTICIPO = '84111506';
    private const VIVAS = ['borrador', 'presentada', 'autorizada', 'cobrada'];
    private const FIRMES = ['autorizada', 'cobrada'];
    private const TOL = 0.00005;

    // ------------------------------------------------------------------ contrato

    public static function crear(array $d): int
    {
        $proyectoId = (int) ($d['proyecto_id'] ?? 0);
        $p = DB::table('proyectos')->where('id', $proyectoId)->whereNull('deleted_at')->first();
        if (!$p) throw new RuntimeException('Proyecto no encontrado');
        if (DB::table('obra_contratos')->where('proyecto_id', $proyectoId)->whereNull('deleted_at')->where('estatus', '!=', 'cancelado')->exists()) {
            throw new RuntimeException('El proyecto ya tiene contrato con la dependencia');
        }
        $l = DB::table('licitaciones')->where('proyecto_id', $proyectoId)->whereNull('deleted_at')->orderByDesc('id')->first();
        // Lo que ya se pactó en la licitación es el punto de partida
        $d += array_filter([
            'contacto_id' => $l->cliente_id ?? $p->contacto_id,
            'objeto' => $l->nombre ?? $p->nombre,
            'numero_contrato' => $p->numero_contrato,
            'fecha_firma' => $p->fecha_firma,
            'fecha_inicio' => $p->fecha_inicio,
            'fecha_fin' => $p->fecha_fin,
            'anticipo_porcentaje' => $l ? (float) $l->pct_anticipo_inicio + (float) $l->pct_anticipo_materiales : ((float) $p->anticipo ?: null),
            'pct_cumplimiento' => $l->pct_cumplimiento ?? null,
            'pct_vicios_ocultos' => $l->pct_vicios_ocultos ?? null,
            'modalidad' => $l->modalidad_contrato ?? null,
            'uso_cfdi' => $p->cliente_uso_cfdi,
        ], fn ($v) => $v !== null && $v !== '');
        if ($l) {
            // Las pólizas que ya se tramitaron en la licitación pasan al contrato
            foreach (['anticipo', 'cumplimiento', 'vicios_ocultos'] as $tipo) {
                $num = DB::table('licitacion_garantias')->where('licitacion_id', $l->id)->where('tipo', $tipo)
                    ->whereNotIn('estatus', ['cancelada', 'devuelta'])->orderByDesc('id')->value('numero');
                if ($num && empty($d['fianza_' . $tipo])) $d['fianza_' . $tipo] = $num;
            }
        }
        if (empty($d['fecha_fin']) && !empty($d['fecha_inicio']) && !empty($l->plazo_ejecucion_dias)) {
            $d['fecha_fin'] = Carbon::parse($d['fecha_inicio'])->addDays((int) $l->plazo_ejecucion_dias - 1)->toDateString();
        }
        return DB::transaction(function () use ($d, $proyectoId, $l) {
            $id = DB::table('obra_contratos')->insertGetId(self::datos($d) + [
                'proyecto_id' => $proyectoId, 'licitacion_id' => $l->id ?? null, 'folio' => 'CO-TMP-' . uniqid(),
                'estatus' => 'borrador', 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('obra_contratos')->where('id', $id)->update(['folio' => 'CO-' . now()->format('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT)]);
            $sugerido = self::catalogoSugerido($proyectoId);
            if ($sugerido) self::guardarConceptos($id, $sugerido);
            return $id;
        });
    }

    public static function actualizar(int $id, array $d): void
    {
        $c = self::contrato($id);
        if (in_array($c->estatus, ['finiquitado', 'cancelado'], true)) throw new RuntimeException("El contrato está {$c->estatus}");
        $datos = self::datos($d + (array) $c);
        if ($c->estatus !== 'borrador' && DB::table('obra_estimaciones')->where('contrato_id', $id)->where('estatus', '!=', 'cancelada')->exists()) {
            foreach (['anticipo_porcentaje', 'iva_tasa', 'fecha_fin', 'pena_diaria_porcentaje', 'pena_tope_porcentaje'] as $k) {
                if (!self::igual($datos[$k], $c->{$k})) {
                    throw new RuntimeException('El contrato ya tiene estimaciones: anticipo, IVA, penas y fecha de término solo cambian por convenio');
                }
            }
            if (json_encode(json_decode($datos['retenciones'], true)) !== json_encode(json_decode((string) $c->retenciones, true))) {
                throw new RuntimeException('El contrato ya tiene estimaciones: las retenciones no se cambian');
            }
        }
        DB::table('obra_contratos')->where('id', $id)->update($datos + ['updated_at' => now()]);
    }

    private static function igual($a, $b): bool
    {
        if (is_numeric($a) && is_numeric($b)) return abs((float) $a - (float) $b) < self::TOL;
        return (string) $a === (string) $b;
    }

    private static function datos(array $d): array
    {
        $num = fn ($k, $def = 0) => isset($d[$k]) && $d[$k] !== '' && $d[$k] !== null ? round((float) $d[$k], 4) : $def;
        $txt = fn ($k, $max) => isset($d[$k]) && trim((string) $d[$k]) !== '' ? mb_substr(trim((string) $d[$k]), 0, $max) : null;
        $fecha = fn ($k) => !empty($d[$k]) ? Carbon::parse($d[$k])->toDateString() : null;

        $ret = $d['retenciones'] ?? null;
        if (is_string($ret)) $ret = json_decode($ret, true);
        if (!is_array($ret)) $ret = self::RETENCIONES_OMISION;
        $retenciones = [];
        foreach ($ret as $r) {
            $nombre = trim((string) ($r['nombre'] ?? ''));
            $pct = round((float) ($r['porcentaje'] ?? 0), 4);
            if ($nombre === '' && $pct == 0) continue;
            if ($nombre === '' || $pct <= 0 || $pct > 10) throw new RuntimeException('Cada retención necesita nombre y un porcentaje entre 0 y 10');
            $retenciones[] = ['clave' => mb_substr((string) ($r['clave'] ?? \Illuminate\Support\Str::slug($nombre, '_')), 0, 30), 'nombre' => mb_substr($nombre, 0, 120), 'porcentaje' => $pct];
        }

        $r = [
            'contacto_id' => ($d['contacto_id'] ?? null) ?: null,
            'numero_contrato' => $txt('numero_contrato', 120), 'objeto' => $txt('objeto', 1000),
            'modalidad' => isset(self::MODALIDADES[$d['modalidad'] ?? '']) ? $d['modalidad'] : 'precio_unitario',
            'fecha_firma' => $fecha('fecha_firma'), 'fecha_inicio' => $fecha('fecha_inicio'), 'fecha_fin' => $fecha('fecha_fin'),
            'iva_tasa' => $num('iva_tasa', 16), 'anticipo_porcentaje' => $num('anticipo_porcentaje'),
            'retenciones' => json_encode($retenciones, JSON_UNESCAPED_UNICODE),
            'pena_diaria_porcentaje' => $num('pena_diaria_porcentaje'), 'pena_tope_porcentaje' => $num('pena_tope_porcentaje', 10),
            'pct_cumplimiento' => $num('pct_cumplimiento', 10), 'pct_vicios_ocultos' => $num('pct_vicios_ocultos', 10),
            'fianza_anticipo' => $txt('fianza_anticipo', 120), 'fianza_cumplimiento' => $txt('fianza_cumplimiento', 120),
            'fianza_vicios_ocultos' => $txt('fianza_vicios_ocultos', 120),
            'garantia_meses' => isset($d['garantia_meses']) && $d['garantia_meses'] !== '' ? (int) $d['garantia_meses'] : 12,
            'plazo_pago_dias_habiles' => isset($d['plazo_pago_dias_habiles']) && $d['plazo_pago_dias_habiles'] !== '' ? (int) $d['plazo_pago_dias_habiles'] : 20,
            'cat_serie_id' => ($d['cat_serie_id'] ?? null) ?: null,
            'clave_prod_serv' => preg_match('/^\d{8}$/', (string) ($d['clave_prod_serv'] ?? '')) ? $d['clave_prod_serv'] : '72121400',
            'uso_cfdi' => preg_match('/^[A-Z]\d{2}$/', (string) ($d['uso_cfdi'] ?? '')) ? $d['uso_cfdi'] : 'G03',
            'observaciones' => $txt('observaciones', 5000),
        ];
        foreach (['iva_tasa' => 100, 'anticipo_porcentaje' => 100, 'pena_diaria_porcentaje' => 100, 'pena_tope_porcentaje' => 100,
                  'pct_cumplimiento' => 100, 'pct_vicios_ocultos' => 100] as $k => $max) {
            if ($r[$k] < 0 || $r[$k] > $max) throw new RuntimeException("Valor fuera de rango: {$k}");
        }
        if ($r['garantia_meses'] < 0 || $r['garantia_meses'] > 120) throw new RuntimeException('Periodo de garantía fuera de rango');
        if ($r['plazo_pago_dias_habiles'] < 1 || $r['plazo_pago_dias_habiles'] > 120) throw new RuntimeException('Plazo de pago fuera de rango');
        if ($r['fecha_inicio'] && $r['fecha_fin'] && $r['fecha_fin'] < $r['fecha_inicio']) throw new RuntimeException('La fecha de término es anterior al inicio');
        if ($r['contacto_id'] && !DB::table('contactos')->where('contacto_id', $r['contacto_id'])->exists()) throw new RuntimeException('Cliente no encontrado');
        if ($r['cat_serie_id'] && DB::table('cat_series')->where('cat_serie_id', $r['cat_serie_id'])->value('cat_tipo_comprobante') !== 'I') {
            throw new RuntimeException('La serie de facturación debe ser de ingreso');
        }
        return $r;
    }

    /** Catálogo de venta: partidas del proyecto a precio de venta o, si no hay, la oferta adjudicada. */
    public static function catalogoSugerido(int $proyectoId): array
    {
        $partidas = DB::table('proyecto_partidas')->where('proyecto_id', $proyectoId)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('activa')->orWhere('activa', true))->orderBy('orden')->orderBy('id')->get();
        $filas = [];
        foreach ($partidas as $p) {
            $pu = (float) ($p->precio_venta ?? 0) > 0 ? (float) $p->precio_venta : (float) $p->precio_unitario;
            if ((float) $p->cantidad <= 0 || $pu <= 0) continue;
            $filas[] = ['partida_id' => $p->id, 'clave' => $p->codigo ?: ('P-' . $p->id), 'descripcion' => $p->descripcion ?: $p->nombre,
                'unidad' => $p->unidad ?: 'LOTE', 'cantidad' => (float) $p->cantidad, 'precio_unitario' => $pu];
        }
        if ($filas) return $filas;
        $oferta = DB::table('licitacion_ofertas')->where('proyecto_id', $proyectoId)->whereNotNull('adjudicada_at')->orderByDesc('id')->first()
            ?? DB::table('licitacion_ofertas as o')->join('licitaciones as l', 'l.id', '=', 'o.licitacion_id')->where('l.proyecto_id', $proyectoId)
                ->whereNotNull('o.adjudicada_at')->orderByDesc('o.id')->select('o.*')->first();
        foreach (json_decode((string) ($oferta->conceptos ?? '[]'), true) ?: [] as $c) {
            if ((float) ($c['cantidad'] ?? 0) <= 0 || (float) ($c['precio_unitario'] ?? 0) <= 0) continue;
            $filas[] = ['clave' => $c['codigo'] ?? '', 'descripcion' => $c['nombre'] ?? '', 'unidad' => $c['unidad'] ?? 'LOTE',
                'cantidad' => (float) $c['cantidad'], 'precio_unitario' => (float) $c['precio_unitario']];
        }
        return $filas;
    }

    /** Reemplaza el catálogo (solo en borrador). */
    public static function guardarConceptos(int $id, array $filas): void
    {
        $c = self::contrato($id);
        if ($c->estatus !== 'borrador') throw new RuntimeException('El catálogo solo se edita en borrador; con el contrato vigente los cambios van por convenio');
        $claves = [];
        $limpias = [];
        foreach (array_values($filas) as $i => $f) {
            $clave = trim((string) ($f['clave'] ?? ''));
            $desc = trim((string) ($f['descripcion'] ?? ''));
            $unidad = trim((string) ($f['unidad'] ?? ''));
            $cant = (float) ($f['cantidad'] ?? 0);
            $pu = (float) ($f['precio_unitario'] ?? 0);
            if ($clave === '' && $desc === '') continue;
            $n = $i + 1;
            if ($clave === '' || $desc === '' || $unidad === '') throw new RuntimeException("Concepto {$n}: clave, descripción y unidad son obligatorias");
            if ($cant <= 0 || $pu <= 0) throw new RuntimeException("Concepto {$clave}: cantidad y precio unitario deben ser mayores a cero");
            if (isset($claves[mb_strtoupper($clave)])) throw new RuntimeException("La clave {$clave} está repetida");
            $claves[mb_strtoupper($clave)] = true;
            $limpias[] = ['contrato_id' => $id, 'partida_id' => ($f['partida_id'] ?? null) ?: null, 'clave' => mb_substr($clave, 0, 40),
                'descripcion' => mb_substr($desc, 0, 2000), 'unidad' => mb_substr($unidad, 0, 20), 'cantidad_original' => round($cant, 4),
                'cantidad' => round($cant, 4), 'precio_unitario' => round($pu, 4), 'origen' => 'contrato', 'orden' => count($limpias) + 1,
                'created_at' => now(), 'updated_at' => now()];
        }
        DB::transaction(function () use ($id, $limpias) {
            DB::table('obra_conceptos')->where('contrato_id', $id)->delete();
            foreach (array_chunk($limpias, 500) as $bloque) DB::table('obra_conceptos')->insert($bloque);
        });
    }

    public static function activar(int $id): void
    {
        $c = self::contrato($id);
        if ($c->estatus !== 'borrador') throw new RuntimeException('El contrato ya está ' . $c->estatus);
        $faltan = [];
        if (!DB::table('obra_conceptos')->where('contrato_id', $id)->exists()) $faltan[] = 'catálogo de conceptos';
        if (!$c->fecha_inicio || !$c->fecha_fin) $faltan[] = 'fechas de inicio y término';
        if (!$c->contacto_id) $faltan[] = 'dependencia (cliente)';
        if (!$c->numero_contrato) $faltan[] = 'número de contrato';
        if ($faltan) throw new RuntimeException('Para activar el contrato falta: ' . implode(', ', $faltan));
        DB::table('obra_contratos')->where('id', $id)->update(['estatus' => 'vigente', 'updated_at' => now()]);
    }

    /** recibir (acta de recepción física) | reabrir | cancelar */
    public static function cambiarEstatus(int $id, string $accion, ?string $fecha = null): void
    {
        $c = self::contrato($id);
        $est = DB::table('obra_estimaciones')->where('contrato_id', $id);
        if ($accion === 'recibir') {
            if ($c->estatus !== 'vigente') throw new RuntimeException('Solo se recibe un contrato vigente');
            $abiertas = (clone $est)->where('estatus', 'borrador')->count();
            if ($abiertas) throw new RuntimeException("Hay {$abiertas} estimación(es) en borrador: preséntalas o cancélalas antes de la recepción");
            DB::table('obra_contratos')->where('id', $id)->update(['estatus' => 'terminado', 'fecha_recepcion' => $fecha ?: now()->toDateString(), 'updated_at' => now()]);
        } elseif ($accion === 'reabrir') {
            if ($c->estatus !== 'terminado') throw new RuntimeException('Solo se reabre un contrato recibido y sin finiquito');
            DB::table('obra_contratos')->where('id', $id)->update(['estatus' => 'vigente', 'fecha_recepcion' => null, 'updated_at' => now()]);
        } elseif ($accion === 'cancelar') {
            if (!in_array($c->estatus, ['borrador', 'vigente'], true)) throw new RuntimeException('El contrato ya está ' . $c->estatus);
            if ((clone $est)->where('estatus', '!=', 'cancelada')->exists()) throw new RuntimeException('El contrato tiene estimaciones: cancélalas o recíbelo y haz el finiquito');
            if (self::facturasVivas($id)->exists()) throw new RuntimeException('El contrato tiene facturas vigentes');
            DB::table('obra_contratos')->where('id', $id)->update(['estatus' => 'cancelado', 'updated_at' => now()]);
        } else {
            throw new RuntimeException('Acción inválida');
        }
    }

    // ------------------------------------------------------------------ anticipo

    public static function registrarAnticipo(int $id, array $d): void
    {
        $c = self::contrato($id);
        if (!in_array($c->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('El anticipo se registra con el contrato vigente');
        $monto = round((float) ($d['monto'] ?? 0), 2);
        $base = self::anticipoBase($c);
        if ($monto < 0 || $monto - $base > 0.009) throw new RuntimeException('El anticipo pactado es $' . number_format($base, 2) . ' sin IVA');
        $amortizado = (float) DB::table('obra_estimaciones')->where('contrato_id', $id)->whereIn('estatus', self::VIVAS)->sum('amortizacion_anticipo');
        if ($monto + 0.009 < $amortizado) throw new RuntimeException('Ya se amortizaron $' . number_format($amortizado, 2) . ' en estimaciones');
        DB::table('obra_contratos')->where('id', $id)->update(['anticipo_recibido' => $monto,
            'anticipo_fecha' => $monto > 0 ? ($d['fecha'] ?? now()->toDateString()) : null, 'updated_at' => now()]);
    }

    public static function anticipoBase(object $c): float
    {
        return round(self::montoContratado($c->id, true) * (float) $c->anticipo_porcentaje / 100, 2);
    }

    // ------------------------------------------------------------------ convenios

    /**
     * $lineas: [['concepto_id' => x, 'cantidad' => ±delta]] o
     * [['nuevo' => true, 'clave', 'descripcion', 'unidad', 'precio_unitario', 'cantidad']] (concepto extraordinario).
     */
    public static function convenio(int $id, array $d): int
    {
        $c = self::contrato($id);
        if ($c->estatus !== 'vigente') throw new RuntimeException('Los convenios se hacen sobre un contrato vigente');
        $motivo = trim((string) ($d['motivo'] ?? ''));
        if ($motivo === '') throw new RuntimeException('Indica el motivo del convenio');
        $dias = (int) ($d['dias_plazo'] ?? 0);
        $lineas = array_values(array_filter($d['lineas'] ?? [], fn ($l) => abs((float) ($l['cantidad'] ?? 0)) > self::TOL));
        if (!$lineas && $dias === 0) throw new RuntimeException('El convenio no cambia cantidades ni plazo');
        $dictamen = trim((string) ($d['dictamen'] ?? ''));

        return DB::transaction(function () use ($id, $c, $d, $motivo, $dias, $lineas, $dictamen) {
            $conceptos = DB::table('obra_conceptos')->where('contrato_id', $id)->lockForUpdate()->get()->keyBy('id');
            $acum = self::acumulados($id);
            $importe = 0.0;
            $registro = [];
            foreach ($lineas as $l) {
                $delta = round((float) $l['cantidad'], 4);
                if (!empty($l['nuevo'])) {
                    $clave = trim((string) ($l['clave'] ?? ''));
                    $pu = round((float) ($l['precio_unitario'] ?? 0), 4);
                    if ($clave === '' || trim((string) ($l['descripcion'] ?? '')) === '' || trim((string) ($l['unidad'] ?? '')) === '' || $pu <= 0 || $delta <= 0) {
                        throw new RuntimeException('Concepto extraordinario incompleto: clave, descripción, unidad, precio y cantidad positiva');
                    }
                    if ($conceptos->contains(fn ($x) => mb_strtoupper($x->clave) === mb_strtoupper($clave))) throw new RuntimeException("La clave {$clave} ya existe en el contrato");
                    $cid = DB::table('obra_conceptos')->insertGetId(['contrato_id' => $id, 'clave' => mb_substr($clave, 0, 40),
                        'descripcion' => mb_substr(trim($l['descripcion']), 0, 2000), 'unidad' => mb_substr(trim($l['unidad']), 0, 20),
                        'cantidad_original' => 0, 'cantidad' => $delta, 'precio_unitario' => $pu, 'origen' => 'extraordinario',
                        'orden' => (int) $conceptos->max('orden') + 1 + count($registro), 'created_at' => now(), 'updated_at' => now()]);
                    $importe += $delta * $pu;
                    $registro[] = ['concepto_id' => $cid, 'clave' => $clave, 'cantidad' => $delta, 'precio_unitario' => $pu, 'nuevo' => true];
                    continue;
                }
                $x = $conceptos[(int) ($l['concepto_id'] ?? 0)] ?? null;
                if (!$x) throw new RuntimeException('Concepto inexistente en el convenio');
                $nueva = round((float) $x->cantidad + $delta, 4);
                $estimado = $acum[$x->id] ?? 0;
                if ($nueva < -self::TOL) throw new RuntimeException("{$x->clave}: la deductiva deja la cantidad en negativo");
                if ($nueva + self::TOL < $estimado) throw new RuntimeException("{$x->clave}: no se puede reducir por debajo de lo ya estimado (" . self::fmt($estimado) . " {$x->unidad})");
                DB::table('obra_conceptos')->where('id', $x->id)->update(['cantidad' => $nueva, 'updated_at' => now()]);
                $importe += $delta * (float) $x->precio_unitario;
                $registro[] = ['concepto_id' => $x->id, 'clave' => $x->clave, 'cantidad' => $delta, 'precio_unitario' => (float) $x->precio_unitario];
            }
            $importe = round($importe, 2);

            // Límite del 25 % (monto o plazo, conjunta o separadamente)
            $original = self::montoContratado($id, true);
            $variacionMonto = (float) DB::table('obra_convenios')->where('contrato_id', $id)->sum('importe') + $importe;
            $plazoOriginal = (int) Carbon::parse($c->fecha_inicio)->diffInDays(Carbon::parse($c->fecha_fin)) + 1;
            $variacionPlazo = (int) DB::table('obra_convenios')->where('contrato_id', $id)->sum('dias_plazo') + $dias;
            $excede = ($original > 0 && abs($variacionMonto) / $original > 0.25 + self::TOL) || ($plazoOriginal > 0 && abs($variacionPlazo) / $plazoOriginal > 0.25 + self::TOL);
            if ($excede && $dictamen === '') {
                throw new RuntimeException('Con este convenio las modificaciones rebasan el 25 % del monto (' . self::pct($variacionMonto, $original) . ') o del plazo ('
                    . self::pct($variacionPlazo, $plazoOriginal) . '). Captura el dictamen técnico que lo justifica y la autorización correspondiente.');
            }

            $tipo = $registro && $dias ? 'mixto' : ($dias ? 'plazo' : 'monto');
            return DB::table('obra_convenios')->insertGetId([
                'contrato_id' => $id, 'numero' => (int) DB::table('obra_convenios')->where('contrato_id', $id)->max('numero') + 1,
                'tipo' => $tipo, 'fecha' => $d['fecha'] ?? now()->toDateString(), 'dias_plazo' => $dias, 'importe' => $importe,
                'motivo' => mb_substr($motivo, 0, 1000), 'dictamen' => $dictamen !== '' ? mb_substr($dictamen, 0, 1000) : null, 'excede_25' => $excede,
                'lineas' => json_encode($registro, JSON_UNESCAPED_UNICODE), 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    // ------------------------------------------------------------------ ajuste de costos

    public static function guardarAjuste(int $id, array $d, ?int $ajusteId = null): int
    {
        $c = self::contrato($id);
        if (!in_array($c->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('El ajuste de costos se tramita con el contrato vigente o recibido');
        $factor = round((float) ($d['factor'] ?? 0), 6);
        if (abs($factor) <= 0.000001 || abs($factor) > 2) throw new RuntimeException('Captura el factor de ajuste (ej. 0.0345 = +3.45 %)');
        if (empty($d['vigente_desde'])) throw new RuntimeException('Indica desde cuándo aplica el factor');
        $fila = ['fecha_solicitud' => $d['fecha_solicitud'] ?? now()->toDateString(), 'vigente_desde' => Carbon::parse($d['vigente_desde'])->toDateString(),
            'factor' => $factor, 'metodo' => isset($d['metodo']) ? mb_substr((string) $d['metodo'], 0, 300) : null,
            'oficio' => isset($d['oficio']) ? mb_substr((string) $d['oficio'], 0, 120) : null, 'observaciones' => $d['observaciones'] ?? null, 'updated_at' => now()];
        if ($ajusteId) {
            $a = DB::table('obra_ajustes')->where('id', $ajusteId)->where('contrato_id', $id)->first();
            if (!$a) throw new RuntimeException('Ajuste no encontrado');
            if ($a->estatus !== 'solicitado') throw new RuntimeException('Solo se edita un ajuste en trámite');
            DB::table('obra_ajustes')->where('id', $ajusteId)->update($fila);
            return $ajusteId;
        }
        return DB::table('obra_ajustes')->insertGetId($fila + ['contrato_id' => $id, 'estatus' => 'solicitado', 'created_by' => auth()->id(), 'created_at' => now(),
            'numero' => (int) DB::table('obra_ajustes')->where('contrato_id', $id)->max('numero') + 1]);
    }

    /** autorizar (con oficio) | rechazar | eliminar */
    public static function resolverAjuste(int $ajusteId, string $accion, ?string $oficio = null): void
    {
        $a = DB::table('obra_ajustes')->where('id', $ajusteId)->first();
        if (!$a) throw new RuntimeException('Ajuste no encontrado');
        if ($accion === 'autorizar') {
            if ($a->estatus !== 'solicitado') throw new RuntimeException('El ajuste ya está ' . $a->estatus);
            $oficio = trim((string) ($oficio ?: $a->oficio));
            if ($oficio === '') throw new RuntimeException('Captura el oficio de autorización de la dependencia');
            DB::table('obra_ajustes')->where('id', $ajusteId)->update(['estatus' => 'autorizado', 'oficio' => mb_substr($oficio, 0, 120), 'updated_at' => now()]);
        } elseif ($accion === 'rechazar') {
            if ($a->estatus !== 'solicitado') throw new RuntimeException('El ajuste ya está ' . $a->estatus);
            DB::table('obra_ajustes')->where('id', $ajusteId)->update(['estatus' => 'rechazado', 'updated_at' => now()]);
        } elseif ($accion === 'eliminar') {
            if ($a->estatus === 'autorizado') {
                // Un factor autorizado que ya se cobró no se puede quitar sin descuadrar las estimaciones
                $usado = DB::table('obra_estimaciones')->where('contrato_id', $a->contrato_id)->whereIn('estatus', self::VIVAS)
                    ->where(fn ($q) => $q->where('tipo', 'ajuste')->orWhere('factor_ajuste', '!=', 0))->exists();
                if ($usado) throw new RuntimeException('El factor ya se aplicó en estimaciones');
            }
            DB::table('obra_ajustes')->where('id', $ajusteId)->delete();
        } else {
            throw new RuntimeException('Acción inválida');
        }
    }

    /** Factor acumulado autorizado vigente para obra ejecutada a partir de $fecha. */
    public static function factorVigente(int $id, string $fecha): float
    {
        return (float) (DB::table('obra_ajustes')->where('contrato_id', $id)->where('estatus', 'autorizado')
            ->where('vigente_desde', '<=', $fecha)->orderByDesc('vigente_desde')->orderByDesc('numero')->value('factor') ?? 0);
    }

    // ------------------------------------------------------------------ estimaciones

    /**
     * Calcula una estimación de obra sin guardarla. $lineas: [concepto_id => cantidad].
     * $excluir: id de la estimación que se edita (no cuenta en acumulados).
     */
    public static function calcular(int $id, array $lineas, string $inicio, string $fin, ?int $excluir = null, ?float $penaManual = null): array
    {
        $c = self::contrato($id);
        if (trim($inicio) === '' || trim($fin) === '') throw new RuntimeException('Indica el periodo de la estimación');
        $ini = Carbon::parse($inicio)->startOfDay();
        $fn = Carbon::parse($fin)->startOfDay();
        if ($fn->lt($ini)) throw new RuntimeException('El periodo termina antes de empezar');
        if ($fn->gt($ini->copy()->addMonthNoOverflow()->subDay())) throw new RuntimeException('El periodo de una estimación no puede ser mayor a un mes');
        if ($c->fecha_inicio && $ini->lt(Carbon::parse($c->fecha_inicio))) throw new RuntimeException('El periodo empieza antes del inicio del contrato');
        $traslape = DB::table('obra_estimaciones')->where('contrato_id', $id)->where('tipo', 'obra')->whereIn('estatus', self::VIVAS)
            ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir))
            ->where('periodo_inicio', '<=', $fn->toDateString())->where('periodo_fin', '>=', $ini->toDateString())->value('numero');
        if ($traslape) throw new RuntimeException("El periodo se traslapa con la estimación {$traslape}");

        $conceptos = DB::table('obra_conceptos')->where('contrato_id', $id)->get()->keyBy('id');
        $acum = self::acumulados($id, $excluir);
        $detalle = [];
        $importe = 0.0;
        foreach ($lineas as $cid => $cant) {
            $cant = round((float) $cant, 4);
            if (abs($cant) <= self::TOL) continue;
            $x = $conceptos[(int) $cid] ?? null;
            if (!$x) throw new RuntimeException('Concepto inexistente en la estimación');
            if ($cant < 0) throw new RuntimeException("{$x->clave}: la cantidad estimada no puede ser negativa");
            $anterior = $acum[$x->id] ?? 0;
            if ($anterior + $cant > (float) $x->cantidad + self::TOL) {
                throw new RuntimeException("{$x->clave}: se estiman " . self::fmt($anterior + $cant) . " {$x->unidad} y el contrato tiene " . self::fmt((float) $x->cantidad)
                    . ' (disponible ' . self::fmt(max(0, (float) $x->cantidad - $anterior)) . '). Haz un convenio.');
            }
            $imp = round($cant * (float) $x->precio_unitario, 2);
            $importe += $imp;
            $detalle[] = ['concepto_id' => $x->id, 'clave' => $x->clave, 'descripcion' => $x->descripcion, 'unidad' => $x->unidad,
                'cantidad' => $cant, 'precio_unitario' => (float) $x->precio_unitario, 'importe' => $imp,
                'anterior' => $anterior, 'acumulado' => round($anterior + $cant, 4), 'contratado' => (float) $x->cantidad];
        }
        $importe = round($importe, 2);
        $pctAnt = (float) $c->anticipo_porcentaje / 100;

        // Ajuste de costos sobre la obra no cubierta por el anticipo
        $factor = self::factorVigente($id, $ini->toDateString());
        $ajuste = round($importe * $factor * (1 - $pctAnt), 2);

        // Amortización proporcional; la estimación que agota el contrato amortiza el resto
        $vivasPrevias = DB::table('obra_estimaciones')->where('contrato_id', $id)->whereIn('estatus', self::VIVAS)->when($excluir, fn ($q) => $q->where('id', '!=', $excluir));
        $pendienteAnt = max(0, round((float) $c->anticipo_recibido - (float) (clone $vivasPrevias)->sum('amortizacion_anticipo'), 2));
        $amort = min($pendienteAnt, round($importe * $pctAnt, 2));
        $contratado = self::montoContratado($id);
        $estimadoPrevio = (float) (clone $vivasPrevias)->where('tipo', 'obra')->sum('importe');
        if ($importe > 0 && $estimadoPrevio + $importe >= $contratado - 0.01) $amort = min($pendienteAnt, $importe);

        // Penas por atraso: días del periodo posteriores al término vigente, con tope sobre el monto vigente
        $finVigente = self::fechaFinVigente($c);
        $dias = 0;
        if ($finVigente) {
            $desde = $ini->copy()->max($finVigente->copy()->addDay());
            if ($desde->lte($fn)) $dias = (int) $desde->diffInDays($fn) + 1;
        }
        $topePena = max(0, round($contratado * (float) $c->pena_tope_porcentaje / 100 - (float) (clone $vivasPrevias)->sum('pena'), 2));
        $penaCalculada = min($topePena, round($importe * (float) $c->pena_diaria_porcentaje / 100 * $dias, 2));
        $pena = $penaManual !== null ? round(max(0, $penaManual), 2) : $penaCalculada;

        return self::totales($c, $importe, $ajuste, $amort, $pena) + [
            'conceptos' => $detalle, 'factor_ajuste' => $factor, 'pena_calculada' => $penaCalculada, 'dias_atraso' => $dias,
            'pena_manual' => $penaManual !== null, 'anticipo_pendiente' => $pendienteAnt, 'fin_vigente' => $finVigente?->toDateString(),
        ];
    }

    private static function totales(object $c, float $importe, float $ajuste, float $amort, float $pena): array
    {
        $tasa = (float) $c->iva_tasa / 100;
        $base = round($importe + $ajuste, 2);
        $retDet = [];
        $ret = 0.0;
        foreach (json_decode((string) $c->retenciones, true) ?: [] as $r) {
            $m = round($base * (float) $r['porcentaje'] / 100, 2);
            $retDet[] = ['clave' => $r['clave'], 'nombre' => $r['nombre'], 'porcentaje' => (float) $r['porcentaje'], 'monto' => $m];
            $ret += $m;
        }
        $iva = round($base * $tasa, 2);
        $ivaAmort = round($amort * $tasa, 2);
        $neto = round($base + $iva - $amort - $ivaAmort - $ret - $pena, 2);
        if ($neto < 0) throw new RuntimeException('Las deducciones superan el importe de la estimación');
        return ['importe' => $importe, 'ajuste_costos' => $ajuste, 'base' => $base, 'iva' => $iva, 'amortizacion_anticipo' => $amort,
            'iva_amortizacion' => $ivaAmort, 'retenciones' => round($ret, 2), 'retenciones_detalle' => $retDet, 'pena' => $pena, 'neto' => $neto,
            'factura_total' => round($base + $iva, 2)];
    }

    public static function guardarEstimacion(int $id, array $d, ?int $estimacionId = null): int
    {
        $c = self::contrato($id);
        if (!in_array($c->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('Solo se estima sobre contratos vigentes o recibidos');
        if ($estimacionId) {
            $e = DB::table('obra_estimaciones')->where('id', $estimacionId)->where('contrato_id', $id)->first();
            if (!$e) throw new RuntimeException('Estimación no encontrada');
            if ($e->estatus !== 'borrador' || $e->tipo !== 'obra') throw new RuntimeException('Solo se editan estimaciones de obra en borrador');
        }
        if (empty($d['periodo_inicio']) || empty($d['periodo_fin'])) throw new RuntimeException('Indica el periodo de la estimación');
        $lineas = [];
        $obs = [];
        foreach ($d['lineas'] ?? [] as $l) {
            $cid = (int) ($l['concepto_id'] ?? 0);
            $lineas[$cid] = ($lineas[$cid] ?? 0) + (float) ($l['cantidad'] ?? 0);
            if (!empty($l['observaciones'])) $obs[$cid] = mb_substr((string) $l['observaciones'], 0, 500);
        }
        $penaManual = isset($d['pena_manual']) && $d['pena_manual'] !== null && $d['pena_manual'] !== '' ? (float) $d['pena_manual'] : null;

        return DB::transaction(function () use ($id, $d, $estimacionId, $lineas, $obs, $penaManual) {
            DB::table('obra_contratos')->where('id', $id)->lockForUpdate()->first();
            $x = self::calcular($id, $lineas, $d['periodo_inicio'], $d['periodo_fin'], $estimacionId, $penaManual);
            if ($x['importe'] <= 0) throw new RuntimeException('La estimación no tiene cantidades');
            $fila = self::filaEstimacion($x) + ['periodo_inicio' => $d['periodo_inicio'], 'periodo_fin' => $d['periodo_fin'],
                'dias_atraso' => $x['dias_atraso'], 'pena_manual' => $x['pena_manual'], 'factor_ajuste' => $x['factor_ajuste'],
                'observaciones' => $d['observaciones'] ?? null];
            if ($estimacionId) {
                DB::table('obra_estimaciones')->where('id', $estimacionId)->update($fila + ['motivo_rechazo' => null]);
                DB::table('obra_estimacion_conceptos')->where('estimacion_id', $estimacionId)->delete();
            } else {
                $estimacionId = DB::table('obra_estimaciones')->insertGetId($fila + ['contrato_id' => $id, 'tipo' => 'obra',
                    'numero' => (int) DB::table('obra_estimaciones')->where('contrato_id', $id)->max('numero') + 1,
                    'estatus' => 'borrador', 'created_by' => auth()->id(), 'created_at' => now()]);
            }
            DB::table('obra_estimacion_conceptos')->insert(array_map(fn ($l) => [
                'estimacion_id' => $estimacionId, 'concepto_id' => $l['concepto_id'], 'cantidad' => $l['cantidad'],
                'precio_unitario' => $l['precio_unitario'], 'importe' => $l['importe'], 'observaciones' => $obs[$l['concepto_id']] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ], $x['conceptos']));
            return $estimacionId;
        });
    }

    private static function filaEstimacion(array $x): array
    {
        return ['importe' => $x['importe'], 'ajuste_costos' => $x['ajuste_costos'], 'amortizacion_anticipo' => $x['amortizacion_anticipo'],
            'retenciones' => $x['retenciones'], 'retenciones_detalle' => json_encode($x['retenciones_detalle'], JSON_UNESCAPED_UNICODE),
            'pena' => $x['pena'], 'iva' => $x['iva'], 'iva_amortizacion' => $x['iva_amortizacion'], 'neto' => $x['neto'], 'updated_at' => now()];
    }

    /** Diferencias de ajuste por factores autorizados después de estimar. */
    public static function calcularAjustePendiente(int $id): array
    {
        $c = self::contrato($id);
        $pctAnt = (float) $c->anticipo_porcentaje / 100;
        $obra = DB::table('obra_estimaciones')->where('contrato_id', $id)->where('tipo', 'obra')->whereIn('estatus', self::VIVAS)->orderBy('numero')->get();
        $aplicadoExtra = [];
        foreach (DB::table('obra_estimaciones')->where('contrato_id', $id)->where('tipo', 'ajuste')->whereIn('estatus', self::VIVAS)->pluck('detalle_ajuste') as $j) {
            foreach (json_decode((string) $j, true) ?: [] as $r) $aplicadoExtra[$r['estimacion_id']] = ($aplicadoExtra[$r['estimacion_id']] ?? 0) + (float) $r['diferencia_factor'];
        }
        $detalle = [];
        $total = 0.0;
        foreach ($obra as $e) {
            $aplicado = round((float) $e->factor_ajuste + ($aplicadoExtra[$e->id] ?? 0), 6);
            $correcto = self::factorVigente($id, Carbon::parse($e->periodo_inicio)->toDateString());
            $dif = round($correcto - $aplicado, 6);
            if (abs($dif) < 0.000001) continue;
            $monto = round((float) $e->importe * $dif * (1 - $pctAnt), 2);
            $detalle[] = ['estimacion_id' => $e->id, 'numero' => $e->numero, 'importe' => (float) $e->importe, 'factor_aplicado' => $aplicado,
                'factor_vigente' => $correcto, 'diferencia_factor' => $dif, 'monto' => $monto];
            $total += $monto;
        }
        return ['detalle' => $detalle, 'total' => round($total, 2)];
    }

    public static function crearEstimacionAjuste(int $id, array $d): int
    {
        $c = self::contrato($id);
        if (!in_array($c->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('El contrato no admite estimaciones');
        return DB::transaction(function () use ($id, $c, $d) {
            DB::table('obra_contratos')->where('id', $id)->lockForUpdate()->first();
            $p = self::calcularAjustePendiente($id);
            if (!$p['detalle']) throw new RuntimeException('No hay diferencias de ajuste de costos por cobrar');
            if ($p['total'] <= 0) throw new RuntimeException('El ajuste resulta a la baja ($' . number_format($p['total'], 2) . '): aplícalo con una nota de crédito desde Facturación');
            $x = self::totales($c, 0, $p['total'], 0, 0);
            $periodos = DB::table('obra_estimaciones')->whereIn('id', array_column($p['detalle'], 'estimacion_id'));
            return DB::table('obra_estimaciones')->insertGetId(self::filaEstimacion($x) + [
                'contrato_id' => $id, 'tipo' => 'ajuste', 'numero' => (int) DB::table('obra_estimaciones')->where('contrato_id', $id)->max('numero') + 1,
                'periodo_inicio' => (clone $periodos)->min('periodo_inicio'), 'periodo_fin' => (clone $periodos)->max('periodo_fin'),
                'detalle_ajuste' => json_encode($p['detalle'], JSON_UNESCAPED_UNICODE), 'observaciones' => $d['observaciones'] ?? null,
                'estatus' => 'borrador', 'created_by' => auth()->id(), 'created_at' => now(),
            ]);
        });
    }

    /** presentar | autorizar | rechazar | cancelar | cobrar | descobrar */
    public static function transicion(int $estimacionId, string $accion, array $d = []): void
    {
        DB::transaction(function () use ($estimacionId, $accion, $d) {
            $e = DB::table('obra_estimaciones')->where('id', $estimacionId)->lockForUpdate()->first();
            if (!$e) throw new RuntimeException('Estimación no encontrada');
            $c = self::contrato($e->contrato_id);
            $fecha = !empty($d['fecha']) ? Carbon::parse($d['fecha'])->toDateString() : now()->toDateString();
            $upd = match ($accion) {
                'presentar' => $e->estatus === 'borrador' ? ['estatus' => 'presentada', 'fecha_presentacion' => $fecha]
                    : throw new RuntimeException('Solo se presenta una estimación en borrador'),
                'autorizar' => $e->estatus === 'presentada' ? ['estatus' => 'autorizada', 'fecha_autorizacion' => $fecha,
                        'fecha_limite_pago' => (new DiasHabiles())->sumar(Carbon::parse($fecha), (int) $c->plazo_pago_dias_habiles)->toDateString()]
                    : throw new RuntimeException('La estimación debe estar presentada para autorizarse'),
                'rechazar' => in_array($e->estatus, ['presentada', 'autorizada'], true)
                    ? ['estatus' => 'borrador', 'motivo_rechazo' => trim((string) ($d['motivo'] ?? '')) ?: 'Sin motivo', 'rechazos' => (int) $e->rechazos + 1,
                        'fecha_presentacion' => null, 'fecha_autorizacion' => null, 'fecha_limite_pago' => null]
                    : throw new RuntimeException('Solo se rechaza una estimación presentada o autorizada'),
                'cancelar' => !in_array($e->estatus, ['cancelada', 'cobrada'], true)
                    ? ['estatus' => 'cancelada', 'motivo_rechazo' => trim((string) ($d['motivo'] ?? '')) ?: null]
                    : throw new RuntimeException('La estimación ya está ' . $e->estatus),
                'cobrar' => $e->estatus === 'autorizada' ? ['estatus' => 'cobrada', 'fecha_cobro' => $fecha]
                    : throw new RuntimeException('Solo se marca como cobrada una estimación autorizada'),
                'descobrar' => $e->estatus === 'cobrada' && $c->estatus !== 'finiquitado' ? ['estatus' => 'autorizada', 'fecha_cobro' => null]
                    : throw new RuntimeException('La estimación no está cobrada o el contrato ya está finiquitado'),
                default => throw new RuntimeException('Acción inválida'),
            };
            if (in_array($accion, ['rechazar', 'cancelar'], true)) {
                if ($c->estatus === 'finiquitado') throw new RuntimeException('El contrato ya está finiquitado');
                if ($accion === 'cancelar') {
                    $posteriores = DB::table('obra_estimaciones')->where('contrato_id', $e->contrato_id)->where('numero', '>', $e->numero)->where('estatus', '!=', 'cancelada')->count();
                    if ($posteriores) throw new RuntimeException('Cancela primero las estimaciones posteriores');
                }
                // La factura ampara la estimación autorizada: si cambia, el CFDI se cancela antes
                self::liberarFacturas($e);
                $upd += ['factura_id' => null, 'nota_anticipo_id' => null];
            }
            DB::table('obra_estimaciones')->where('id', $e->id)->update($upd + ['updated_at' => now()]);
        });
    }

    private static function liberarFacturas(object $e): void
    {
        foreach (array_filter([$e->nota_anticipo_id, $e->factura_id]) as $fid) {
            $f = DB::table('facturas')->where('factura_id', $fid)->whereNull('deleted_at')->first();
            if (!$f) continue;
            if (in_array((int) $f->estatus, [10, 19, 20], true)) {
                throw new RuntimeException("La estimación tiene el CFDI {$f->folio} timbrado: cancélalo primero en Facturación");
            }
            if ((int) $f->estatus === 1) {
                DB::table('facturas')->where('factura_id', $fid)->update(['deleted_at' => now(), 'updated_at' => now()]);
                if ($f->tipo_comprobante === 'E' && $f->factura_relacionada_id) {
                    DB::table('facturas')->where('factura_id', $f->factura_relacionada_id)->increment('saldo_disponible', abs((float) $f->total));
                }
            }
        }
    }

    /** Marca como cobradas las estimaciones cuya factura ya quedó liquidada (saldo = retenciones + penas). */
    public static function sincronizarCobros(int $id): void
    {
        $abiertas = DB::table('obra_estimaciones as e')->join('facturas as f', 'f.factura_id', '=', 'e.factura_id')
            ->where('e.contrato_id', $id)->where('e.estatus', 'autorizada')->where('f.estatus', 19)->whereNull('f.deleted_at')
            ->get(['e.id', 'e.retenciones', 'e.pena', 'e.amortizacion_anticipo', 'e.iva_amortizacion', 'e.nota_anticipo_id', 'f.saldo_disponible']);
        foreach ($abiertas as $a) {
            $tolerado = (float) $a->retenciones + (float) $a->pena + ($a->nota_anticipo_id ? 0 : (float) $a->amortizacion_anticipo + (float) $a->iva_amortizacion);
            if ((float) $a->saldo_disponible <= $tolerado + 0.01) {
                DB::table('obra_estimaciones')->where('id', $a->id)->update(['estatus' => 'cobrada', 'fecha_cobro' => now()->toDateString(), 'updated_at' => now()]);
            }
        }
    }

    // ------------------------------------------------------------------ facturación CFDI

    public static function facturarAnticipo(int $id, array $d = []): int
    {
        $c = self::contrato($id);
        if (!in_array($c->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('El anticipo se factura con el contrato vigente');
        if (self::facturasVivas($id)->where('obra_tipo', 'anticipo')->exists()) throw new RuntimeException('El anticipo ya tiene factura');
        $base = round((float) ($d['monto'] ?? 0) ?: self::anticipoBase($c), 2);
        if ($base <= 0) throw new RuntimeException('El contrato no tiene anticipo');
        if ($base - self::anticipoBase($c) > 0.009) throw new RuntimeException('El anticipo pactado es $' . number_format(self::anticipoBase($c), 2));
        return self::insertarFactura($c, 'anticipo', null, [[
            'descripcion' => 'Anticipo del contrato ' . $c->numero_contrato . ' (' . self::fmt((float) $c->anticipo_porcentaje) . ' %). ' . $c->objeto,
            'cantidad' => 1, 'valor' => $base, 'descuento' => 0, 'clave' => self::CLAVE_ANTICIPO, 'unidad' => 'ACT',
        ]], 'PUE', $d['forma_pago'] ?? '03', $d);
    }

    public static function facturarEstimacion(int $estimacionId, array $d = []): int
    {
        $e = self::estimacion($estimacionId);
        $c = self::contrato($e->contrato_id);
        if (!in_array($e->estatus, ['autorizada', 'cobrada'], true)) throw new RuntimeException('Se factura la estimación autorizada por la dependencia');
        if ($e->factura_id && DB::table('facturas')->where('factura_id', $e->factura_id)->whereNull('deleted_at')->where('estatus', '!=', 21)->exists()) {
            throw new RuntimeException('La estimación ya tiene factura');
        }
        $periodo = Carbon::parse($e->periodo_inicio)->format('d/m/Y') . ' al ' . Carbon::parse($e->periodo_fin)->format('d/m/Y');
        $conceptos = [];
        if ($e->tipo === 'obra') {
            $ajuste = (float) $e->ajuste_costos;
            $conceptos[] = ['descripcion' => "Estimación No. {$e->numero} del contrato {$c->numero_contrato}, periodo {$periodo}. {$c->objeto}"
                    . ($ajuste < 0 ? ' Incluye ajuste de costos a la baja.' : ''),
                'cantidad' => 1, 'valor' => (float) $e->importe, 'descuento' => $ajuste < 0 ? -$ajuste : 0];
            if ($ajuste > 0) {
                $conceptos[] = ['descripcion' => "Ajuste de costos de la estimación No. {$e->numero} (factor " . self::fmt((float) $e->factor_ajuste) . ')',
                    'cantidad' => 1, 'valor' => $ajuste, 'descuento' => 0];
            }
        } else {
            $conceptos[] = ['descripcion' => "Estimación No. {$e->numero} de ajuste de costos del contrato {$c->numero_contrato}, periodo {$periodo}",
                'cantidad' => 1, 'valor' => (float) $e->ajuste_costos, 'descuento' => 0];
        }
        return DB::transaction(function () use ($c, $e, $conceptos, $d) {
            $fid = self::insertarFactura($c, 'estimacion', $e, $conceptos, 'PPD', '99', $d);
            // Si se amortiza anticipo, la factura se relaciona (07) con el CFDI del anticipo
            if ((float) $e->amortizacion_anticipo > 0) {
                $ant = self::facturasVivas($c->id)->where('obra_tipo', 'anticipo')->where('estatus', 19)->first();
                $uuid = $ant ? DB::table('cfdi')->where('factura_id', $ant->factura_id)->value('timbrefiscaldigitalUUID') : null;
                if ($uuid) {
                    DB::table('factura_relacionado')->insert(['factura_id' => $fid, 'relacion_factura_id' => $ant->factura_id, 'folio' => $ant->folio,
                        'timbrefiscaldigitalUUID' => strtoupper($uuid), 'satcat_tipo_relacion_clave' => '07', 'borrado_logico' => false,
                        'created_at' => now(), 'updated_at' => now()]);
                }
            }
            DB::table('obra_estimaciones')->where('id', $e->id)->update(['factura_id' => $fid, 'updated_at' => now()]);
            return $fid;
        });
    }

    /** CFDI de egreso por la aplicación del anticipo amortizado en la estimación (relación 07). */
    public static function notaAplicacionAnticipo(int $estimacionId, array $d = []): int
    {
        $e = self::estimacion($estimacionId);
        $c = self::contrato($e->contrato_id);
        if ((float) $e->amortizacion_anticipo <= 0) throw new RuntimeException('La estimación no amortiza anticipo');
        if ($e->nota_anticipo_id && DB::table('facturas')->where('factura_id', $e->nota_anticipo_id)->whereNull('deleted_at')->where('estatus', '!=', 21)->exists()) {
            throw new RuntimeException('La estimación ya tiene su nota de aplicación de anticipo');
        }
        $f = $e->factura_id ? DB::table('facturas')->where('factura_id', $e->factura_id)->whereNull('deleted_at')->first() : null;
        if (!$f || (int) $f->estatus !== 19) throw new RuntimeException('Timbra primero la factura de la estimación');
        $total = round((float) $e->amortizacion_anticipo + (float) $e->iva_amortizacion, 2);
        if ($total - (float) $f->saldo_disponible > 0.009) throw new RuntimeException('El saldo de la factura no alcanza para aplicar el anticipo');
        $serie = $d['cat_serie_id'] ?? DB::table('cat_series')->where('cat_tipo_comprobante', 'E')->where('activo', true)->orderBy('cat_serie_id')->value('cat_serie_id');
        if (!$serie) throw new RuntimeException('No hay serie de egreso activa');

        return DB::transaction(function () use ($c, $e, $f, $total, $serie) {
            $fid = self::insertarFactura($c, 'aplicacion_anticipo', $e, [[
                'descripcion' => "Aplicación de anticipo en la estimación No. {$e->numero} del contrato {$c->numero_contrato}",
                'cantidad' => 1, 'valor' => (float) $e->amortizacion_anticipo, 'descuento' => 0, 'clave' => self::CLAVE_ANTICIPO, 'unidad' => 'ACT',
            ]], 'PUE', '30', ['cat_serie_id' => $serie], 'E', $f);
            DB::table('facturas')->where('factura_id', $f->factura_id)->update(['saldo_disponible' => max(0, round((float) $f->saldo_disponible - $total, 2)), 'updated_at' => now()]);
            DB::table('obra_estimaciones')->where('id', $e->id)->update(['nota_anticipo_id' => $fid, 'updated_at' => now()]);
            return $fid;
        });
    }

    private static function insertarFactura(object $c, string $tipo, ?object $e, array $conceptos, string $metodo, string $forma, array $d, string $tipoComp = 'I', ?object $origen = null): int
    {
        if (!$c->contacto_id) throw new RuntimeException('El contrato no tiene dependencia (cliente) para facturar');
        $contacto = DB::table('contactos')->where('contacto_id', $c->contacto_id)->first();
        $serieId = ($d['cat_serie_id'] ?? null) ?: $c->cat_serie_id;
        if (!$serieId) throw new RuntimeException('Elige la serie de facturación en los datos del contrato');
        $serie = DB::table('cat_series')->where('cat_serie_id', $serieId)->lockForUpdate()->first();
        if (!$serie || !$serie->activo) throw new RuntimeException('Serie no encontrada o inactiva');
        if ($serie->cat_tipo_comprobante !== $tipoComp) throw new RuntimeException("La serie {$serie->serie} no es de tipo {$tipoComp}");
        $folio = str_pad((string) (($serie->folio_actual ?? 0) + 1), 6, '0', STR_PAD_LEFT);
        $tasa = (float) $c->iva_tasa / 100;
        $signo = $tipoComp === 'E' ? -1 : 1;

        $subtotal = 0.0; $descuento = 0.0; $iva = 0.0;
        foreach ($conceptos as $k => $x) {
            $importe = round($x['cantidad'] * $x['valor'], 2);
            $base = round($importe - $x['descuento'], 2);
            $conceptos[$k] += ['importe' => $importe, 'base' => $base, 'iva' => round($base * $tasa, 2)];
            $subtotal += $importe; $descuento += $x['descuento']; $iva += round($base * $tasa, 2);
        }
        $total = round($subtotal - $descuento + $iva, 2);

        $fid = DB::table('facturas')->insertGetId([
            'contacto_id' => $c->contacto_id, 'proyecto_id' => $c->proyecto_id, 'cat_serie_id' => $serieId,
            'cat_sucursal_id' => DB::table('cat_sucursales')->where('estatus', true)->value('cat_sucursal_id') ?? 1,
            'folio' => $folio, 'fecha' => $d['fecha'] ?? now()->toDateString(), 'fecha_vencimiento' => $e->fecha_limite_pago ?? null,
            'cat_monedas_clave' => 'MXN', 'tipo_cambio' => 1,
            'subtotal' => $signo * round($subtotal, 2), 'descuento' => round($descuento, 2), 'iva' => $signo * round($iva, 2), 'total' => $signo * $total,
            'saldo_disponible' => $tipoComp === 'I' ? $total : 0,
            'satcat_uso_cfdi_clave' => $tipoComp === 'E' ? 'G02' : ($c->uso_cfdi ?: 'G03'),
            'satcat_formas_pago_clave' => $forma, 'satcat_metodos_pago_clave' => $metodo,
            'satcat_regimen_fiscal_clave' => $contacto->satcat_regimen_fiscal_clave ?? '603',
            'tipo_comprobante' => $tipoComp, 'factura_relacionada_id' => $origen->factura_id ?? null,
            'motivo_nota_credito' => $tipoComp === 'E' ? 'Aplicación de anticipo' : null,
            'observaciones' => "Contrato {$c->numero_contrato} ({$c->folio})" . ($e ? ", estimación {$e->numero}" : ''),
            'obra_contrato_id' => $c->id, 'obra_estimacion_id' => $e->id ?? null, 'obra_tipo' => $tipo,
            'estatus' => 1, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
        ], 'factura_id');
        foreach ($conceptos as $x) {
            DB::table('facturas_conceptos')->insert([
                'factura_id' => $fid, 'descripcion' => mb_substr($x['descripcion'], 0, 1000), 'cantidad' => $x['cantidad'],
                'satcat_unidades_clave' => $x['unidad'] ?? 'E48', 'satcat_clave_productos_clave' => $x['clave'] ?? $c->clave_prod_serv,
                'valor_unitario' => $x['valor'], 'descuento' => $x['descuento'], 'importe' => $signo * $x['importe'],
                'subtotal' => $signo * $x['base'], 'iva' => $signo * $x['iva'], 'tasa_iva' => (float) $c->iva_tasa,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('cat_series')->where('cat_serie_id', $serieId)->update(['folio_actual' => ($serie->folio_actual ?? 0) + 1]);
        return $fid;
    }

    /** Timbra una factura del contrato con el motor CFDI. */
    public static function timbrar(int $facturaId): array
    {
        $f = Factura::whereNotNull('obra_contrato_id')->find($facturaId);
        if (!$f) throw new RuntimeException('Factura del contrato no encontrada');
        if ((int) $f->estatus !== 1) throw new RuntimeException('La factura no está pendiente de timbrar');
        $r = Motor::timbrar($f);
        if (!($r['success'] ?? false)) throw new RuntimeException($r['error'] ?? 'No se pudo timbrar');
        return $r;
    }

    public static function facturasVivas(int $id)
    {
        return DB::table('facturas')->where('obra_contrato_id', $id)->whereNull('deleted_at')->where('estatus', '!=', 21);
    }

    // ------------------------------------------------------------------ finiquito

    public static function finiquito(int $id, bool $guardar = false, array $d = []): array
    {
        $c = self::contrato($id);
        if ($guardar && $c->estatus !== 'terminado') throw new RuntimeException('El finiquito se elabora con el contrato recibido');
        $edo = self::estadoCuenta($id);
        $pendientes = DB::table('obra_estimaciones')->where('contrato_id', $id)->whereIn('estatus', ['borrador', 'presentada'])->count();
        $avisos = [];
        if ($pendientes) $avisos[] = "Hay {$pendientes} estimación(es) sin autorizar";
        if ($edo['anticipo_por_amortizar'] > 0.009) $avisos[] = 'Queda anticipo sin amortizar: $' . number_format($edo['anticipo_por_amortizar'], 2) . ' (se reintegra o se descuenta en el finiquito)';
        if ($edo['ajuste_pendiente'] > 0.009) $avisos[] = 'Hay ajuste de costos autorizado sin estimar: $' . number_format($edo['ajuste_pendiente'], 2);
        $sinFactura = DB::table('obra_estimaciones')->where('contrato_id', $id)->whereIn('estatus', self::FIRMES)
            ->where(fn ($q) => $q->whereNull('factura_id')->orWhereNotIn('factura_id', self::facturasVivas($id)->where('estatus', 19)->select('factura_id')))->count();
        if ($sinFactura) $avisos[] = "{$sinFactura} estimación(es) autorizada(s) sin CFDI timbrado";

        $f = [
            'fecha' => $d['fecha'] ?? now()->toDateString(),
            'monto_original' => $edo['monto_original'], 'monto_vigente' => $edo['monto_vigente'], 'convenios' => $edo['convenios'],
            'ejecutado' => $edo['estimado_autorizado'], 'no_ejecutado' => round($edo['monto_vigente'] - $edo['estimado_autorizado'], 2),
            'ajuste_costos' => $edo['ajustes'], 'anticipo_recibido' => (float) $c->anticipo_recibido, 'anticipo_amortizado' => $edo['anticipo_amortizado'],
            'anticipo_por_reintegrar' => max(0, $edo['anticipo_por_amortizar']), 'retenciones' => $edo['retenciones'], 'penas' => $edo['penas'],
            'cobrado' => $edo['cobrado'], 'por_cobrar' => $edo['por_cobrar'],
            'saldo' => round($edo['por_cobrar'] - max(0, $edo['anticipo_por_amortizar']) * (1 + (float) $c->iva_tasa / 100), 2),
            'fecha_recepcion' => $c->fecha_recepcion,
            'vicios_ocultos_hasta' => $c->fecha_recepcion ? Carbon::parse($c->fecha_recepcion)->addMonths((int) $c->garantia_meses)->toDateString() : null,
            'fianza_vicios_ocultos' => $c->fianza_vicios_ocultos, 'monto_vicios_ocultos' => $edo['garantia_vicios_ocultos'],
            'observaciones' => $d['observaciones'] ?? null, 'avisos' => $avisos,
        ];
        if ($guardar) {
            if ($pendientes) throw new RuntimeException("Hay {$pendientes} estimación(es) sin autorizar: autorízalas o cancélalas antes del finiquito");
            if (!$c->fianza_vicios_ocultos && empty($d['sin_fianza'])) throw new RuntimeException('Registra la fianza de vicios ocultos antes del finiquito');
            DB::table('obra_contratos')->where('id', $id)->update(['estatus' => 'finiquitado', 'fecha_finiquito' => $f['fecha'],
                'finiquito' => json_encode($f, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        return $f;
    }

    // ------------------------------------------------------------------ consultas

    public static function contrato(int $id): object
    {
        $c = DB::table('obra_contratos')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$c) throw new RuntimeException('Contrato no encontrado');
        return $c;
    }

    public static function estimacion(int $id): object
    {
        $e = DB::table('obra_estimaciones')->where('id', $id)->first();
        if (!$e) throw new RuntimeException('Estimación no encontrada');
        return $e;
    }

    public static function montoContratado(int $id, bool $original = false): float
    {
        $campo = $original ? 'cantidad_original' : 'cantidad';
        return round((float) DB::table('obra_conceptos')->where('contrato_id', $id)->sum(DB::raw("{$campo} * precio_unitario")), 2);
    }

    public static function fechaFinVigente(object $c): ?Carbon
    {
        if (!$c->fecha_fin) return null;
        return Carbon::parse($c->fecha_fin)->addDays((int) DB::table('obra_convenios')->where('contrato_id', $c->id)->sum('dias_plazo'));
    }

    public static function acumulados(int $id, ?int $excluir = null): array
    {
        return DB::table('obra_estimacion_conceptos as l')->join('obra_estimaciones as e', 'e.id', '=', 'l.estimacion_id')
            ->where('e.contrato_id', $id)->whereIn('e.estatus', self::VIVAS)->when($excluir, fn ($q) => $q->where('e.id', '!=', $excluir))
            ->groupBy('l.concepto_id')->selectRaw('l.concepto_id, sum(l.cantidad) as c')->pluck('c', 'concepto_id')->map(fn ($v) => (float) $v)->all();
    }

    public static function estadoCuenta(int $id): array
    {
        $c = self::contrato($id);
        $original = self::montoContratado($id, true);
        $vigente = self::montoContratado($id);
        $est = DB::table('obra_estimaciones')->where('contrato_id', $id);
        $firmes = (clone $est)->whereIn('estatus', self::FIRMES);
        $vivas = (clone $est)->whereIn('estatus', self::VIVAS);
        $iva = (float) $c->iva_tasa;
        $anticipoBase = round($original * (float) $c->anticipo_porcentaje / 100, 2);
        $estimadoFirme = round((float) (clone $firmes)->where('tipo', 'obra')->sum('importe'), 2);
        $plazoOriginal = $c->fecha_inicio && $c->fecha_fin ? (int) Carbon::parse($c->fecha_inicio)->diffInDays(Carbon::parse($c->fecha_fin)) + 1 : 0;
        $diasConvenio = (int) DB::table('obra_convenios')->where('contrato_id', $id)->sum('dias_plazo');
        $hoy = now()->toDateString();
        return [
            'iva_tasa' => $iva,
            'monto_original' => $original,
            'monto_vigente' => $vigente,
            'convenios' => round($vigente - $original, 2),
            'variacion_monto' => $original > 0 ? round(($vigente - $original) / $original * 100, 2) : 0,
            'plazo_original' => $plazoOriginal,
            'dias_convenio' => $diasConvenio,
            'variacion_plazo' => $plazoOriginal > 0 ? round($diasConvenio / $plazoOriginal * 100, 2) : 0,
            'fin_vigente' => self::fechaFinVigente($c)?->toDateString(),
            'estimado_autorizado' => $estimadoFirme,
            'estimado_en_tramite' => round((float) (clone $est)->where('tipo', 'obra')->whereIn('estatus', ['borrador', 'presentada'])->sum('importe'), 2),
            'por_estimar' => round($vigente - (float) (clone $vivas)->where('tipo', 'obra')->sum('importe'), 2),
            'avance_financiero' => $vigente > 0 ? round($estimadoFirme / $vigente * 100, 2) : 0,
            'anticipo_base' => $anticipoBase,
            'anticipo_total' => round($anticipoBase * (1 + $iva / 100), 2),
            'anticipo_recibido' => (float) $c->anticipo_recibido,
            'anticipo_amortizado' => round((float) (clone $firmes)->sum('amortizacion_anticipo'), 2),
            'anticipo_por_amortizar' => round((float) $c->anticipo_recibido - (float) (clone $vivas)->sum('amortizacion_anticipo'), 2),
            'ajustes' => round((float) (clone $firmes)->sum('ajuste_costos'), 2),
            'ajuste_pendiente' => self::calcularAjustePendiente($id)['total'],
            'retenciones' => round((float) (clone $firmes)->sum('retenciones'), 2),
            'penas' => round((float) (clone $firmes)->sum('pena'), 2),
            'neto_autorizado' => round((float) (clone $firmes)->sum('neto'), 2),
            'cobrado' => round((float) (clone $est)->where('estatus', 'cobrada')->sum('neto'), 2),
            'por_cobrar' => round((float) (clone $est)->where('estatus', 'autorizada')->sum('neto'), 2),
            'vencido' => round((float) (clone $est)->where('estatus', 'autorizada')->where('fecha_limite_pago', '<', $hoy)->sum('neto'), 2),
            'facturado' => round((float) self::facturasVivas($id)->where('estatus', 19)->where('tipo_comprobante', 'I')->sum('total'), 2),
            'garantia_cumplimiento' => round($vigente * (float) $c->pct_cumplimiento / 100 * (1 + $iva / 100), 2),
            'garantia_vicios_ocultos' => round($estimadoFirme * (float) $c->pct_vicios_ocultos / 100 * (1 + $iva / 100), 2),
            'vicios_ocultos_hasta' => $c->fecha_recepcion ? Carbon::parse($c->fecha_recepcion)->addMonths((int) $c->garantia_meses)->toDateString() : null,
        ];
    }

    private static function pct(float $v, float $base): string
    {
        return $base > 0 ? number_format(abs($v) / $base * 100, 2) . ' %' : '—';
    }

    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 6, '.', ','), '0'), '.');
    }
}

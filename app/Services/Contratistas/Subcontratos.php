<?php

namespace App\Services\Contratistas;

use App\Models\AsignacionContratista;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Contrato de obra con el contratista (subcontrato a precios unitarios) y sus estimaciones.
 *
 *  Monto contratado vigente = Σ cantidad vigente × PU (contrato ± convenios).
 *  Anticipo = % sobre el monto original; se paga con IVA y se amortiza en cada estimación en la misma proporción.
 *  Estimación:  importe (cantidades ejecutadas × PU)
 *             + IVA
 *             − amortización del anticipo (+ su IVA)   [solo sobre lo efectivamente anticipado]
 *             − fondo de garantía (% del importe)
 *             − penas por atraso (% del importe por día después de la fecha de término vigente, con tope)
 *             − retenciones de ISR / IVA (según el régimen del contratista)
 *             = neto a pagar
 *  Flujo: borrador → revisada (residente) → autorizada (gerencia) → pagada.  Rechazar regresa a borrador.
 *  El avance físico de la asignación = importe estimado autorizado / monto contratado vigente.
 */
class Subcontratos
{
    public const ESTATUS = ['borrador', 'vigente', 'terminado', 'cancelado'];
    public const EST_ESTATUS = ['borrador', 'revisada', 'autorizada', 'pagada', 'cancelada'];
    /** Estimaciones que cuentan para acumulados, amortización y fondo. */
    private const VIVAS = ['borrador', 'revisada', 'autorizada', 'pagada'];
    private const FIRMES = ['autorizada', 'pagada'];
    private const TOL = 0.00005;

    // ------------------------------------------------------------------ contrato

    public static function crear(AsignacionContratista $a, array $d): int
    {
        if (DB::table('subcontratos')->where('asignacion_id', $a->id)->whereNull('deleted_at')->exists()) {
            throw new RuntimeException('La asignación ya tiene contrato');
        }
        return DB::transaction(function () use ($a, $d) {
            $id = DB::table('subcontratos')->insertGetId(self::datos($d) + [
                'asignacion_id' => $a->id, 'contratista_id' => $a->contratista_id, 'proyecto_id' => $a->proyecto_id,
                'folio' => 'SC-TMP-' . uniqid(), 'estatus' => 'borrador', 'created_by' => auth()->id(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('subcontratos')->where('id', $id)->update(['folio' => 'SC-' . now()->format('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT)]);
            return $id;
        });
    }

    public static function actualizar(int $id, array $d): void
    {
        $sc = self::sc($id);
        if (in_array($sc->estatus, ['terminado', 'cancelado'], true)) throw new RuntimeException("El contrato está {$sc->estatus}");
        $datos = self::datos($d);
        if ($sc->estatus !== 'borrador') {
            // Con estimaciones ya hechas no se cambian las reglas económicas: eso va por convenio
            $hay = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->where('estatus', '!=', 'cancelada')->exists();
            if ($hay) {
                foreach (['anticipo_porcentaje', 'fondo_garantia_porcentaje', 'retencion_isr_porcentaje', 'retencion_iva_porcentaje', 'iva_tasa', 'fecha_fin'] as $k) {
                    if (array_key_exists($k, $datos) && (string) $datos[$k] !== (string) $sc->{$k}
                        && !(is_numeric($datos[$k]) && is_numeric($sc->{$k}) && abs((float) $datos[$k] - (float) $sc->{$k}) < self::TOL)) {
                        throw new RuntimeException('El contrato ya tiene estimaciones: anticipo, fondo, retenciones, IVA y fecha de término solo cambian por convenio');
                    }
                }
            }
        }
        DB::table('subcontratos')->where('id', $id)->update($datos + ['updated_at' => now()]);
    }

    private static function datos(array $d): array
    {
        $num = fn ($k, $def = 0) => isset($d[$k]) && $d[$k] !== '' ? round((float) $d[$k], 4) : $def;
        $r = [
            'objeto' => isset($d['objeto']) ? mb_substr(trim((string) $d['objeto']), 0, 500) : null,
            'fecha_firma' => $d['fecha_firma'] ?? null, 'fecha_inicio' => $d['fecha_inicio'] ?? null, 'fecha_fin' => $d['fecha_fin'] ?? null,
            'iva_tasa' => $num('iva_tasa', 16), 'anticipo_porcentaje' => $num('anticipo_porcentaje'),
            'fondo_garantia_porcentaje' => $num('fondo_garantia_porcentaje', 5),
            'retencion_isr_porcentaje' => $num('retencion_isr_porcentaje'), 'retencion_iva_porcentaje' => $num('retencion_iva_porcentaje'),
            'pena_diaria_porcentaje' => $num('pena_diaria_porcentaje'), 'pena_tope_porcentaje' => $num('pena_tope_porcentaje', 10),
            'fianza_anticipo' => $d['fianza_anticipo'] ?? null, 'fianza_cumplimiento' => $d['fianza_cumplimiento'] ?? null,
            'fianza_vicios_ocultos' => $d['fianza_vicios_ocultos'] ?? null, 'observaciones' => $d['observaciones'] ?? null,
            'garantia_meses' => isset($d['garantia_meses']) && $d['garantia_meses'] !== '' ? (int) $d['garantia_meses'] : 12,
            'cuenta_bancaria_id' => ($d['cuenta_bancaria_id'] ?? null) ?: null, 'codigo_sat_id' => ($d['codigo_sat_id'] ?? null) ?: null,
        ];
        if ($r['garantia_meses'] < 0 || $r['garantia_meses'] > 120) throw new RuntimeException('Periodo de garantía fuera de rango');
        foreach (['iva_tasa' => 100, 'anticipo_porcentaje' => 100, 'fondo_garantia_porcentaje' => 100, 'retencion_isr_porcentaje' => 35,
                  'retencion_iva_porcentaje' => 16, 'pena_diaria_porcentaje' => 100, 'pena_tope_porcentaje' => 100] as $k => $max) {
            if ($r[$k] < 0 || $r[$k] > $max) throw new RuntimeException("Valor fuera de rango: {$k}");
        }
        if ($r['fecha_inicio'] && $r['fecha_fin'] && $r['fecha_fin'] < $r['fecha_inicio']) throw new RuntimeException('La fecha de término es anterior al inicio');
        return $r;
    }

    /** Reemplaza el catálogo de conceptos (solo en borrador). */
    public static function guardarConceptos(int $id, array $filas): void
    {
        $sc = self::sc($id);
        if ($sc->estatus !== 'borrador') throw new RuntimeException('El catálogo solo se edita en borrador; con el contrato vigente los cambios van por convenio');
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
            $limpias[] = ['subcontrato_id' => $id, 'partida_id' => ($f['partida_id'] ?? null) ?: null, 'clave' => mb_substr($clave, 0, 40),
                'descripcion' => mb_substr($desc, 0, 1000), 'unidad' => mb_substr($unidad, 0, 20), 'cantidad_original' => round($cant, 4),
                'cantidad' => round($cant, 4), 'precio_unitario' => round($pu, 4), 'origen' => 'contrato', 'orden' => count($limpias) + 1,
                'created_at' => now(), 'updated_at' => now()];
        }
        DB::transaction(function () use ($id, $limpias) {
            DB::table('subcontrato_conceptos')->where('subcontrato_id', $id)->delete();
            if ($limpias) DB::table('subcontrato_conceptos')->insert($limpias);
        });
    }

    public static function activar(int $id): void
    {
        $sc = self::sc($id);
        if ($sc->estatus !== 'borrador') throw new RuntimeException('El contrato ya está ' . $sc->estatus);
        if (!DB::table('subcontrato_conceptos')->where('subcontrato_id', $id)->exists()) throw new RuntimeException('Captura el catálogo de conceptos antes de activar el contrato');
        if (!$sc->fecha_inicio || !$sc->fecha_fin) throw new RuntimeException('El contrato necesita fecha de inicio y de término');
        DB::table('subcontratos')->where('id', $id)->update(['estatus' => 'vigente', 'updated_at' => now()]);
    }

    public static function cambiarEstatus(int $id, string $estatus, ?string $fechaTerminacion = null): void
    {
        $sc = self::sc($id);
        if (!in_array($estatus, ['terminado', 'cancelado', 'vigente'], true)) throw new RuntimeException('Estatus inválido');
        $abiertas = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->whereIn('estatus', ['borrador', 'revisada'])->count();
        if ($estatus === 'terminado' && $abiertas) throw new RuntimeException("Hay {$abiertas} estimación(es) sin autorizar o cancelar");
        if ($estatus === 'cancelado' && DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->whereIn('estatus', self::FIRMES)->exists()) {
            throw new RuntimeException('El contrato tiene estimaciones autorizadas: termínalo en lugar de cancelarlo');
        }
        if ($estatus === 'vigente' && $sc->estatus !== 'terminado') throw new RuntimeException('Solo se reabre un contrato terminado');
        if ($estatus === 'vigente' && DB::table('pagos_contratista')->where('subcontrato_id', $id)->where('tipo', 'devolucion_fondo')->whereNull('deleted_at')->exists()) {
            throw new RuntimeException('Ya se devolvió fondo de garantía: el contrato no se puede reabrir');
        }
        if ($estatus === 'cancelado' && TesoreriaContratista::solicitado($id, 'anticipo') > 0) throw new RuntimeException('Hay solicitudes de anticipo pendientes en Tesorería');
        $fecha = match ($estatus) {
            'terminado' => $fechaTerminacion ?: now()->toDateString(),
            default => null,
        };
        DB::table('subcontratos')->where('id', $id)->update(['estatus' => $estatus, 'fecha_terminacion' => $fecha, 'updated_at' => now()]);
    }

    // ------------------------------------------------------------------ convenios

    /**
     * Convenio modificatorio. $lineas: [['concepto_id' => x, 'cantidad' => ±delta]] o
     * [['nuevo' => true, 'clave', 'descripcion', 'unidad', 'precio_unitario', 'cantidad' => n]] (concepto extraordinario).
     */
    public static function convenio(int $id, array $d): int
    {
        $sc = self::sc($id);
        if ($sc->estatus !== 'vigente') throw new RuntimeException('Los convenios se hacen sobre un contrato vigente');
        $motivo = trim((string) ($d['motivo'] ?? ''));
        if ($motivo === '') throw new RuntimeException('Indica el motivo del convenio');
        $dias = (int) ($d['dias_plazo'] ?? 0);
        $lineas = array_values(array_filter($d['lineas'] ?? [], fn ($l) => abs((float) ($l['cantidad'] ?? 0)) > self::TOL));
        if (!$lineas && $dias === 0) throw new RuntimeException('El convenio no cambia cantidades ni plazo');

        return DB::transaction(function () use ($id, $sc, $d, $motivo, $dias, $lineas) {
            $conceptos = DB::table('subcontrato_conceptos')->where('subcontrato_id', $id)->lockForUpdate()->get()->keyBy('id');
            $acum = self::acumulados($id);
            $importe = 0.0;
            $registro = [];
            foreach ($lineas as $l) {
                $delta = round((float) $l['cantidad'], 4);
                if (!empty($l['nuevo'])) {
                    $clave = trim((string) ($l['clave'] ?? ''));
                    if ($clave === '' || trim((string) ($l['descripcion'] ?? '')) === '' || trim((string) ($l['unidad'] ?? '')) === '' || (float) ($l['precio_unitario'] ?? 0) <= 0 || $delta <= 0) {
                        throw new RuntimeException('Concepto extraordinario incompleto: clave, descripción, unidad, precio y cantidad positiva');
                    }
                    if ($conceptos->contains(fn ($c) => mb_strtoupper($c->clave) === mb_strtoupper($clave))) throw new RuntimeException("La clave {$clave} ya existe en el contrato");
                    $cid = DB::table('subcontrato_conceptos')->insertGetId(['subcontrato_id' => $id, 'clave' => mb_substr($clave, 0, 40),
                        'descripcion' => mb_substr(trim($l['descripcion']), 0, 1000), 'unidad' => mb_substr(trim($l['unidad']), 0, 20),
                        'cantidad_original' => 0, 'cantidad' => $delta, 'precio_unitario' => round((float) $l['precio_unitario'], 4),
                        'origen' => 'aditiva', 'orden' => $conceptos->max('orden') + 1, 'created_at' => now(), 'updated_at' => now()]);
                    $importe += $delta * (float) $l['precio_unitario'];
                    $registro[] = ['concepto_id' => $cid, 'clave' => $clave, 'cantidad' => $delta, 'precio_unitario' => (float) $l['precio_unitario'], 'nuevo' => true];
                    continue;
                }
                $c = $conceptos[(int) ($l['concepto_id'] ?? 0)] ?? null;
                if (!$c) throw new RuntimeException('Concepto inexistente en el convenio');
                $nueva = round((float) $c->cantidad + $delta, 4);
                $estimado = $acum[$c->id] ?? 0;
                if ($nueva < -self::TOL) throw new RuntimeException("{$c->clave}: la deductiva deja la cantidad en negativo");
                if ($nueva + self::TOL < $estimado) throw new RuntimeException("{$c->clave}: no se puede reducir por debajo de lo ya estimado (" . self::fmt($estimado) . " {$c->unidad})");
                DB::table('subcontrato_conceptos')->where('id', $c->id)->update(['cantidad' => $nueva, 'updated_at' => now()]);
                $importe += $delta * (float) $c->precio_unitario;
                $registro[] = ['concepto_id' => $c->id, 'clave' => $c->clave, 'cantidad' => $delta, 'precio_unitario' => (float) $c->precio_unitario];
            }
            $tipo = $registro && $dias ? 'mixto' : ($dias ? 'plazo' : 'monto');
            return DB::table('subcontrato_convenios')->insertGetId([
                'subcontrato_id' => $id, 'numero' => (int) DB::table('subcontrato_convenios')->where('subcontrato_id', $id)->max('numero') + 1,
                'tipo' => $tipo, 'fecha' => $d['fecha'] ?? now()->toDateString(), 'dias_plazo' => $dias, 'importe' => round($importe, 2),
                'motivo' => mb_substr($motivo, 0, 1000), 'lineas' => json_encode($registro, JSON_UNESCAPED_UNICODE), 'created_by' => auth()->id(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    // ------------------------------------------------------------------ estimaciones

    /**
     * Calcula una estimación sin guardarla. $lineas: [concepto_id => cantidad].
     * $excluir: id de la estimación que se está editando (no cuenta en acumulados).
     */
    public static function calcular(int $id, array $lineas, string $inicio, string $fin, ?int $excluir = null, ?float $penaManual = null): array
    {
        $sc = self::sc($id);
        $conceptos = DB::table('subcontrato_conceptos')->where('subcontrato_id', $id)->get()->keyBy('id');
        $acum = self::acumulados($id, $excluir);
        if (Carbon::parse($fin)->lt(Carbon::parse($inicio))) throw new RuntimeException('El periodo termina antes de empezar');

        $detalle = [];
        $importe = 0.0;
        foreach ($lineas as $cid => $cant) {
            $cant = round((float) $cant, 4);
            if (abs($cant) <= self::TOL) continue;
            $c = $conceptos[(int) $cid] ?? null;
            if (!$c) throw new RuntimeException('Concepto inexistente en la estimación');
            if ($cant < 0) throw new RuntimeException("{$c->clave}: la cantidad estimada no puede ser negativa");
            $anterior = $acum[$c->id] ?? 0;
            if ($anterior + $cant > (float) $c->cantidad + self::TOL) {
                throw new RuntimeException("{$c->clave}: se estiman " . self::fmt($anterior + $cant) . " {$c->unidad} y el contrato tiene " . self::fmt((float) $c->cantidad)
                    . ' (disponible ' . self::fmt(max(0, (float) $c->cantidad - $anterior)) . '). Haz un convenio aditivo.');
            }
            $imp = round($cant * (float) $c->precio_unitario, 2);
            $importe += $imp;
            $detalle[] = ['concepto_id' => $c->id, 'clave' => $c->clave, 'descripcion' => $c->descripcion, 'unidad' => $c->unidad,
                'cantidad' => $cant, 'precio_unitario' => (float) $c->precio_unitario, 'importe' => $imp,
                'anterior' => $anterior, 'acumulado' => round($anterior + $cant, 4), 'contratado' => (float) $c->cantidad];
        }
        $importe = round($importe, 2);
        $tasaIva = (float) $sc->iva_tasa / 100;

        // Amortización: proporcional al % de anticipo, nunca más de lo anticipado y pendiente; en la estimación que cierra el contrato se amortiza el resto
        $anticipado = self::anticipoPagadoBase($sc);
        $amortizado = (float) DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->whereIn('estatus', self::VIVAS)
            ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir))->sum('amortizacion_anticipo');
        $pendienteAnt = max(0, round($anticipado - $amortizado, 2));
        $amort = min($pendienteAnt, round($importe * (float) $sc->anticipo_porcentaje / 100, 2));
        $contratado = self::montoContratado($id);
        $estimadoPrevio = (float) DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->whereIn('estatus', self::VIVAS)
            ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir))->sum('importe');
        if ($importe > 0 && $estimadoPrevio + $importe >= $contratado - 0.01) $amort = min($pendienteAnt, $importe);

        // Penas por atraso: días del periodo posteriores al término vigente
        $finVigente = self::fechaFinVigente($sc);
        $dias = 0;
        if ($finVigente) {
            $desde = Carbon::parse($inicio)->max($finVigente->copy()->addDay());
            if ($desde->lte(Carbon::parse($fin))) $dias = $desde->diffInDays(Carbon::parse($fin)) + 1;
        }
        $penasPrevias = (float) DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->whereIn('estatus', self::VIVAS)
            ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir))->sum('pena');
        $topePena = max(0, round($contratado * (float) $sc->pena_tope_porcentaje / 100 - $penasPrevias, 2));
        $penaCalculada = min($topePena, round($importe * (float) $sc->pena_diaria_porcentaje / 100 * $dias, 2));
        $pena = $penaManual !== null ? round(max(0, $penaManual), 2) : $penaCalculada;

        $iva = round($importe * $tasaIva, 2);
        $ivaAmort = round($amort * $tasaIva, 2);
        $fondo = round($importe * (float) $sc->fondo_garantia_porcentaje / 100, 2);
        $retIsr = round($importe * (float) $sc->retencion_isr_porcentaje / 100, 2);
        $retIva = round($importe * (float) $sc->retencion_iva_porcentaje / 100, 2);
        $neto = round($importe + $iva - $amort - $ivaAmort - $fondo - $pena - $retIsr - $retIva, 2);
        if ($neto < 0) throw new RuntimeException('Las deducciones superan el importe de la estimación');

        return [
            'conceptos' => $detalle, 'importe' => $importe, 'iva' => $iva, 'amortizacion_anticipo' => $amort, 'iva_amortizacion' => $ivaAmort,
            'fondo_garantia' => $fondo, 'pena' => $pena, 'pena_calculada' => $penaCalculada, 'dias_atraso' => $dias, 'pena_manual' => $penaManual !== null,
            'retencion_isr' => $retIsr, 'retencion_iva' => $retIva, 'neto' => $neto,
            'factura_total' => round($importe + $iva - $retIsr - $retIva, 2),
            'anticipo_pendiente' => $pendienteAnt, 'fin_vigente' => $finVigente?->toDateString(),
        ];
    }

    public static function guardarEstimacion(int $id, array $d, ?int $estimacionId = null): int
    {
        $sc = self::sc($id);
        if ($sc->estatus !== 'vigente') throw new RuntimeException('Solo se estima sobre contratos vigentes');
        if ($estimacionId) {
            $e = DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->where('subcontrato_id', $id)->first();
            if (!$e) throw new RuntimeException('Estimación no encontrada');
            if ($e->estatus !== 'borrador') throw new RuntimeException('Solo se editan estimaciones en borrador');
        }
        $lineas = [];
        foreach ($d['lineas'] ?? [] as $l) $lineas[(int) $l['concepto_id']] = ($lineas[(int) $l['concepto_id']] ?? 0) + (float) $l['cantidad'];
        $obs = [];
        foreach ($d['lineas'] ?? [] as $l) if (!empty($l['observaciones'])) $obs[(int) $l['concepto_id']] = mb_substr((string) $l['observaciones'], 0, 500);
        $penaManual = isset($d['pena_manual']) && $d['pena_manual'] !== null && $d['pena_manual'] !== '' ? (float) $d['pena_manual'] : null;

        return DB::transaction(function () use ($id, $d, $estimacionId, $lineas, $obs, $penaManual) {
            DB::table('subcontratos')->where('id', $id)->lockForUpdate()->first();
            $c = self::calcular($id, $lineas, $d['periodo_inicio'], $d['periodo_fin'], $estimacionId, $penaManual);
            if ($c['importe'] <= 0) throw new RuntimeException('La estimación no tiene cantidades');
            $fila = [
                'periodo_inicio' => $d['periodo_inicio'], 'periodo_fin' => $d['periodo_fin'],
                'importe' => $c['importe'], 'amortizacion_anticipo' => $c['amortizacion_anticipo'], 'fondo_garantia' => $c['fondo_garantia'],
                'pena' => $c['pena'], 'dias_atraso' => $c['dias_atraso'], 'pena_manual' => $c['pena_manual'], 'iva' => $c['iva'],
                'iva_amortizacion' => $c['iva_amortizacion'], 'retencion_isr' => $c['retencion_isr'], 'retencion_iva' => $c['retencion_iva'],
                'neto' => $c['neto'], 'factura' => $d['factura'] ?? null, 'observaciones' => $d['observaciones'] ?? null, 'updated_at' => now(),
            ];
            if ($estimacionId) {
                DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->update($fila + ['motivo_rechazo' => null]);
                DB::table('subcontrato_estimacion_conceptos')->where('estimacion_id', $estimacionId)->delete();
            } else {
                $estimacionId = DB::table('subcontrato_estimaciones')->insertGetId($fila + [
                    'subcontrato_id' => $id, 'numero' => (int) DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id)->max('numero') + 1,
                    'estatus' => 'borrador', 'created_by' => auth()->id(), 'created_at' => now(),
                ]);
            }
            DB::table('subcontrato_estimacion_conceptos')->insert(array_map(fn ($x) => [
                'estimacion_id' => $estimacionId, 'concepto_id' => $x['concepto_id'], 'cantidad' => $x['cantidad'],
                'precio_unitario' => $x['precio_unitario'], 'importe' => $x['importe'], 'observaciones' => $obs[$x['concepto_id']] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ], $c['conceptos']));
            return $estimacionId;
        });
    }

    /** revisar | autorizar | rechazar | cancelar */
    public static function transicion(int $estimacionId, string $accion, ?string $motivo = null): void
    {
        DB::transaction(function () use ($estimacionId, $accion, $motivo) {
            $e = DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->lockForUpdate()->first();
            if (!$e) throw new RuntimeException('Estimación no encontrada');
            $sc = self::sc($e->subcontrato_id);
            $pagado = (float) DB::table('pagos_contratista')->where('estimacion_id', $e->id)->whereNull('deleted_at')->sum('monto')
                + TesoreriaContratista::solicitado($e->subcontrato_id, 'estimacion', $e->id);
            $upd = match ($accion) {
                'revisar' => $e->estatus === 'borrador' ? ['estatus' => 'revisada', 'revisada_por' => auth()->id(), 'revisada_at' => now()]
                    : throw new RuntimeException('Solo se revisa una estimación en borrador'),
                'autorizar' => $e->estatus === 'revisada' ? ['estatus' => 'autorizada', 'autorizada_por' => auth()->id(), 'autorizada_at' => now()]
                    : throw new RuntimeException('La estimación debe estar revisada para autorizarse'),
                'rechazar' => in_array($e->estatus, ['revisada', 'autorizada'], true) && $pagado <= 0
                    ? ['estatus' => 'borrador', 'motivo_rechazo' => trim((string) $motivo) ?: 'Sin motivo', 'rechazos' => (int) $e->rechazos + 1, 'revisada_por' => null, 'revisada_at' => null,
                        'autorizada_por' => null, 'autorizada_at' => null]
                    : throw new RuntimeException($pagado > 0 ? 'La estimación ya tiene pagos o solicitudes en Tesorería' : 'Solo se rechaza una estimación revisada o autorizada'),
                'cancelar' => $e->estatus !== 'cancelada' && $e->estatus !== 'pagada' && $pagado <= 0
                    ? ['estatus' => 'cancelada', 'motivo_rechazo' => trim((string) $motivo) ?: null]
                    : throw new RuntimeException($pagado > 0 || $e->estatus === 'pagada' ? 'La estimación ya tiene pagos o solicitudes en Tesorería' : 'La estimación ya está cancelada'),
                default => throw new RuntimeException('Acción inválida'),
            };
            if ($accion === 'cancelar' && $e->estatus !== 'cancelada') {
                // Cancelar una estimación intermedia descuadraría los acumulados de las posteriores
                $posteriores = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $e->subcontrato_id)->where('numero', '>', $e->numero)
                    ->where('estatus', '!=', 'cancelada')->count();
                if ($posteriores) throw new RuntimeException('Cancela primero las estimaciones posteriores');
            }
            if (in_array($accion, ['rechazar', 'cancelar'], true)) {
                // La factura ampara los importes autorizados; si la estimación cambia, el contratista refactura
                DB::table('subcontrato_facturas')->where('estimacion_id', $e->id)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);
                $upd['factura'] = null;
            }
            DB::table('subcontrato_estimaciones')->where('id', $e->id)->update($upd + ['updated_at' => now()]);
            self::actualizarAvance($sc->asignacion_id);
        });
    }

    // ------------------------------------------------------------------ pagos

    /**
     * Pago al contratista por Tesorería. tipo: anticipo | estimacion | devolucion_fondo.
     * Con aplicar=true sale de la cuenta en ese momento; si no, queda como solicitud pendiente en Tesorería.
     */
    public static function registrarPago(int $id, array $d): array
    {
        $sc = self::sc($id);
        $tipo = $d['tipo'] ?? '';
        $monto = round((float) ($d['monto'] ?? 0), 2);
        if ($monto <= 0) throw new RuntimeException('El monto debe ser mayor a cero');
        if (!isset(TesoreriaContratista::FORMAS[$d['forma_pago'] ?? ''])) throw new RuntimeException('Forma de pago inválida');
        $aplicar = filter_var($d['aplicar'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return DB::transaction(function () use ($sc, $tipo, $monto, $d, $aplicar) {
            DB::table('subcontratos')->where('id', $sc->id)->lockForUpdate()->first();
            $e = null;
            if ($tipo === 'estimacion') {
                $e = DB::table('subcontrato_estimaciones')->where('id', (int) ($d['estimacion_id'] ?? 0))->where('subcontrato_id', $sc->id)->lockForUpdate()->first();
            }
            if ($tipo === 'devolucion_fondo') self::validarLiberacionFondo($sc, $d);
            self::validarMonto($sc, $tipo, $e, $monto);
            if ($tipo === 'estimacion' && !DB::table('subcontrato_facturas')->where('estimacion_id', $e->id)->whereNull('deleted_at')->exists()) {
                throw new RuntimeException("Carga el CFDI del contratista de la estimación {$e->numero} antes de pagarla");
            }
            $excepcion = Cumplimiento::exigir($sc->contratista_id, $sc->id, $monto, 'contrato', $d);
            $sol = TesoreriaContratista::solicitar($sc, $tipo, $e, $monto, $d);
            if ($excepcion) DB::table('cumplimiento_excepciones')->where('id', $excepcion)->update(['pago_tesoreria_id' => $sol->id]);
            if (!$aplicar) return ['solicitud_id' => $sol->id, 'aplicado' => false];
            return ['solicitud_id' => $sol->id, 'aplicado' => true, 'id' => TesoreriaContratista::aplicar($sol->id)];
        });
    }

    /** Topes de cada tipo de pago contando lo pagado y lo que ya está solicitado en Tesorería. */
    private static function validarMonto(object $sc, string $tipo, ?object $e, float $monto, ?int $excluirSolicitud = null): void
    {
        $edo = self::estadoCuenta($sc->id);
        if ($tipo === 'anticipo') {
            if ($sc->estatus !== 'vigente') throw new RuntimeException('El anticipo se paga con el contrato vigente');
            $pend = round($edo['anticipo_total'] - $edo['anticipo_pagado'] - TesoreriaContratista::solicitado($sc->id, 'anticipo', null, $excluirSolicitud), 2);
            if ($monto - $pend > 0.009) throw new RuntimeException('El anticipo pendiente es $' . number_format(max(0, $pend), 2) . ' (con IVA, descontando solicitudes en Tesorería)');
        } elseif ($tipo === 'estimacion') {
            if (!$e || $e->estatus !== 'autorizada') throw new RuntimeException('Solo se pagan estimaciones autorizadas');
            $pagado = (float) DB::table('pagos_contratista')->where('estimacion_id', $e->id)->whereNull('deleted_at')->sum('monto');
            $pend = round((float) $e->neto - $pagado - TesoreriaContratista::solicitado($sc->id, 'estimacion', $e->id, $excluirSolicitud), 2);
            if ($monto - $pend > 0.009) throw new RuntimeException("La estimación {$e->numero} tiene pendiente $" . number_format(max(0, $pend), 2) . ' (descontando solicitudes en Tesorería)');
        } elseif ($tipo === 'devolucion_fondo') {
            $pend = round($edo['fondo_retenido'] - $edo['fondo_devuelto'] - TesoreriaContratista::solicitado($sc->id, 'devolucion_fondo', null, $excluirSolicitud), 2);
            if ($monto - $pend > 0.009) throw new RuntimeException('El fondo de garantía por devolver es $' . number_format(max(0, $pend), 2));
        } else {
            throw new RuntimeException('Tipo de pago inválido');
        }
    }

    /** El fondo se devuelve con el contrato terminado y vencida la garantía (o anticipado, con motivo). */
    private static function validarLiberacionFondo(object $sc, array $d): void
    {
        if ($sc->estatus !== 'terminado') throw new RuntimeException('El fondo de garantía se devuelve con el contrato terminado');
        $libera = self::fondoLiberableDesde($sc);
        if ($libera && now()->startOfDay()->lt($libera)) {
            $anticipada = filter_var($d['anticipada'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (!$anticipada || trim((string) ($d['observaciones'] ?? '')) === '') {
                throw new RuntimeException('La garantía vence el ' . $libera->format('d/m/Y') . '. Para devolver antes marca la devolución como anticipada e indica el motivo');
            }
        }
    }

    public static function fondoLiberableDesde(object $sc): ?Carbon
    {
        return $sc->fecha_terminacion ? Carbon::parse($sc->fecha_terminacion)->addMonths((int) $sc->garantia_meses) : null;
    }

    /** Registra el pago del contratista a partir de un pago de Tesorería ya aplicado. Devuelve el id de pagos_contratista. */
    public static function registrarAplicado(int $pagoTesoreriaId, ?int $movimientoId): int
    {
        $p = DB::table('pagos')->where('id', $pagoTesoreriaId)->first();
        if (!$p || !$p->subcontrato_id) throw new RuntimeException('Pago de Tesorería no ligado a un contrato');
        $ya = DB::table('pagos_contratista')->where('pago_tesoreria_id', $p->id)->whereNull('deleted_at')->value('id');
        if ($ya) return (int) $ya;
        $sc = self::sc($p->subcontrato_id);
        DB::table('subcontratos')->where('id', $sc->id)->lockForUpdate()->first();
        $e = $p->estimacion_subcontrato_id ? DB::table('subcontrato_estimaciones')->where('id', $p->estimacion_subcontrato_id)->lockForUpdate()->first() : null;
        // Se revalida al aplicar: Tesorería pudo editar el monto, la estimación pudo cambiar o el cumplimiento vencer
        self::validarMonto($sc, $p->tipo_pago_contratista, $e, (float) $p->monto, $p->id);
        Cumplimiento::exigir($sc->contratista_id, $sc->id, (float) $p->monto, 'contrato', [], $p->id);
        $forma = strtolower((string) DB::table('metodos_pago')->where('id', $p->metodo_pago_id)->value('nombre'));
        $pid = DB::table('pagos_contratista')->insertGetId([
            'contratista_id' => $sc->contratista_id, 'asignacion_id' => $sc->asignacion_id, 'subcontrato_id' => $sc->id,
            'estimacion_id' => $e->id ?? null, 'tipo' => $p->tipo_pago_contratista, 'folio' => self::folioPago(), 'fecha_pago' => $p->fecha_pago,
            'monto' => $p->monto, 'forma_pago' => isset(TesoreriaContratista::FORMAS[$forma]) ? $forma : 'transferencia', 'referencia' => $p->referencia,
            'observaciones' => $p->observaciones, 'pago_tesoreria_id' => $p->id, 'cuenta_bancaria_id' => $p->cuenta_bancaria_id,
            'movimiento_bancario_id' => $movimientoId, 'created_by' => auth()->id() ?? $p->created_by, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($e) self::marcarPagada($e->id);
        DB::table('cumplimiento_excepciones')->where('pago_tesoreria_id', $p->id)->update(['pago_contratista_id' => $pid, 'updated_at' => now()]);
        return $pid;
    }

    public static function eliminarPago(int $pagoId): void
    {
        DB::transaction(function () use ($pagoId) {
            $p = DB::table('pagos_contratista')->where('id', $pagoId)->whereNull('deleted_at')->lockForUpdate()->first();
            if (!$p || !$p->subcontrato_id) throw new RuntimeException('Pago no encontrado');
            if ($p->tipo === 'anticipo') {
                $edo = self::estadoCuenta($p->subcontrato_id);
                $amortizado = (float) DB::table('subcontrato_estimaciones')->where('subcontrato_id', $p->subcontrato_id)->whereIn('estatus', self::VIVAS)->sum('amortizacion_anticipo');
                if ($edo['anticipo_pagado'] - (float) $p->monto < $amortizado * (1 + $edo['iva_tasa'] / 100) - 0.01) {
                    throw new RuntimeException('Ese anticipo ya se amortizó en estimaciones; cancela esas estimaciones primero');
                }
            }
            if ($p->pago_tesoreria_id) TesoreriaContratista::reversar($p);
            DB::table('pagos_contratista')->where('id', $pagoId)->update(['deleted_at' => now(), 'updated_at' => now()]);
            if ($p->estimacion_id) self::marcarPagada($p->estimacion_id);
        });
    }

    private static function marcarPagada(int $estimacionId): void
    {
        $e = DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->first();
        $pagado = (float) DB::table('pagos_contratista')->where('estimacion_id', $estimacionId)->whereNull('deleted_at')->sum('monto');
        $completa = $pagado >= (float) $e->neto - 0.009;
        if ($completa && $e->estatus === 'autorizada') {
            DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->update(['estatus' => 'pagada', 'pagada_at' => now(), 'updated_at' => now()]);
        } elseif (!$completa && $e->estatus === 'pagada') {
            DB::table('subcontrato_estimaciones')->where('id', $estimacionId)->update(['estatus' => 'autorizada', 'pagada_at' => null, 'updated_at' => now()]);
        }
    }

    public static function folioPago(): string
    {
        $prefijo = 'PAG-' . now()->format('Ymd') . '-';
        $ultimo = DB::table('pagos_contratista')->where('folio', 'like', $prefijo . '%')->orderByDesc('folio')->value('folio');
        return $prefijo . str_pad((string) ($ultimo ? (int) substr($ultimo, -4) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------------------ consultas

    public static function sc(int $id): object
    {
        $sc = DB::table('subcontratos')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$sc) throw new RuntimeException('Contrato no encontrado');
        return $sc;
    }

    public static function montoContratado(int $id, bool $original = false): float
    {
        $campo = $original ? 'cantidad_original' : 'cantidad';
        return round((float) DB::table('subcontrato_conceptos')->where('subcontrato_id', $id)->sum(DB::raw("{$campo} * precio_unitario")), 2);
    }

    public static function fechaFinVigente(object $sc): ?Carbon
    {
        if (!$sc->fecha_fin) return null;
        return Carbon::parse($sc->fecha_fin)->addDays((int) DB::table('subcontrato_convenios')->where('subcontrato_id', $sc->id)->sum('dias_plazo'));
    }

    /** Cantidades estimadas por concepto en estimaciones vivas (no canceladas). */
    public static function acumulados(int $id, ?int $excluir = null): array
    {
        return DB::table('subcontrato_estimacion_conceptos as l')->join('subcontrato_estimaciones as e', 'e.id', '=', 'l.estimacion_id')
            ->where('e.subcontrato_id', $id)->whereIn('e.estatus', self::VIVAS)->when($excluir, fn ($q) => $q->where('e.id', '!=', $excluir))
            ->groupBy('l.concepto_id')->selectRaw('l.concepto_id, sum(l.cantidad) as c')->pluck('c', 'concepto_id')->map(fn ($v) => (float) $v)->all();
    }

    private static function anticipoPagadoBase(object $sc): float
    {
        $pagado = (float) DB::table('pagos_contratista')->where('subcontrato_id', $sc->id)->where('tipo', 'anticipo')->whereNull('deleted_at')->sum('monto');
        return round($pagado / (1 + (float) $sc->iva_tasa / 100), 2);
    }

    public static function estadoCuenta(int $id): array
    {
        $sc = self::sc($id);
        $original = self::montoContratado($id, true);
        $vigente = self::montoContratado($id);
        $est = DB::table('subcontrato_estimaciones')->where('subcontrato_id', $id);
        $firmes = (clone $est)->whereIn('estatus', self::FIRMES);
        $vivas = (clone $est)->whereIn('estatus', self::VIVAS);
        $pagos = DB::table('pagos_contratista')->where('subcontrato_id', $id)->whereNull('deleted_at');
        $iva = (float) $sc->iva_tasa;
        $anticipoBase = round($original * (float) $sc->anticipo_porcentaje / 100, 2);
        $estimadoFirme = round((float) (clone $firmes)->sum('importe'), 2);
        $netoFirme = round((float) (clone $firmes)->sum('neto'), 2);
        $pagadoEstimaciones = round((float) (clone $pagos)->where('tipo', 'estimacion')->sum('monto'), 2);
        return [
            'iva_tasa' => $iva,
            'monto_original' => $original,
            'monto_vigente' => $vigente,
            'convenios' => round($vigente - $original, 2),
            'fin_vigente' => self::fechaFinVigente($sc)?->toDateString(),
            'estimado_autorizado' => $estimadoFirme,
            'estimado_en_tramite' => round((float) (clone $est)->whereIn('estatus', ['borrador', 'revisada'])->sum('importe'), 2),
            'por_estimar' => round($vigente - (float) (clone $vivas)->sum('importe'), 2),
            'avance_fisico' => $vigente > 0 ? round($estimadoFirme / $vigente * 100, 2) : 0,
            'anticipo_base' => $anticipoBase,
            'anticipo_total' => round($anticipoBase * (1 + $iva / 100), 2),
            'anticipo_pagado' => round((float) (clone $pagos)->where('tipo', 'anticipo')->sum('monto'), 2),
            'anticipo_amortizado' => round((float) (clone $firmes)->sum('amortizacion_anticipo'), 2),
            'anticipo_por_amortizar' => round(self::anticipoPagadoBase($sc) - (float) (clone $vivas)->sum('amortizacion_anticipo'), 2),
            'fondo_retenido' => round((float) (clone $firmes)->sum('fondo_garantia'), 2),
            'fondo_devuelto' => round((float) (clone $pagos)->where('tipo', 'devolucion_fondo')->sum('monto'), 2),
            'penas' => round((float) (clone $firmes)->sum('pena'), 2),
            'retenciones' => round((float) (clone $firmes)->sum(DB::raw('retencion_isr + retencion_iva')), 2),
            'neto_autorizado' => $netoFirme,
            'pagado_estimaciones' => $pagadoEstimaciones,
            'por_pagar' => round($netoFirme - $pagadoEstimaciones, 2),
            'pagado_total' => round((float) (clone $pagos)->sum('monto'), 2),
            'en_tesoreria' => round((float) DB::table('pagos')->where('subcontrato_id', $id)->where('estatus', 'pendiente')->whereNull('deleted_at')->sum('monto'), 2),
            'fondo_liberable_desde' => self::fondoLiberableDesde($sc)?->toDateString(),
        ];
    }

    /** Avance físico de la asignación a partir de lo estimado y autorizado. */
    public static function actualizarAvance(int $asignacionId): void
    {
        $sc = DB::table('subcontratos')->where('asignacion_id', $asignacionId)->whereNull('deleted_at')->first();
        if (!$sc) return;
        $edo = self::estadoCuenta($sc->id);
        $actual = DB::table('asignaciones_contratistas')->where('id', $asignacionId)->value('status');
        $status = match (true) {
            in_array($actual, ['pausado', 'cancelado'], true) => $actual,
            $edo['avance_fisico'] >= 99.995 => 'finalizado',
            $edo['avance_fisico'] > 0 => 'en_progreso',
            $actual === 'finalizado' => 'en_progreso',
            default => $actual,
        };
        DB::table('asignaciones_contratistas')->where('id', $asignacionId)->update([
            'avance_porcentaje' => min(100, $edo['avance_fisico']), 'status' => $status, 'updated_at' => now(),
        ]);
    }

    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 4, '.', ','), '0'), '.');
    }
}

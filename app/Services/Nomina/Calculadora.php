<?php

namespace App\Services\Nomina;

use App\Models\Plantilla;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Cálculo de nómina ordinaria conforme a la LISR y la LSS:
 *  - Salario diario y SDI (factor de integración con aguinaldo y prima vacacional de ley, vacaciones LFT 2023).
 *  - Días pagados = días del periodo − faltas (listas de asistencia / asistencias), recortados por ingreso o baja.
 *  - Vacaciones del periodo con su prima vacacional (exenta hasta 15 UMA).
 *  - Conceptos capturados al empleado para el periodo (nomina_percepciones / nomina_deducciones / nomina_otros_pagos).
 *  - ISR: tarifa mensual del art. 96 proporcional a los días del periodo (÷ 30.4), menos subsidio para el empleo.
 *  - IMSS cuota obrera sobre el SBC (tope 25 UMA); el patrón la absorbe si el trabajador gana el salario mínimo.
 *  - Infonavit (descuento diario capturado) y préstamos activos de la empresa.
 * Devuelve el detalle por concepto con las claves del SAT, listo para el CFDI de nómina 1.2.
 */
class Calculadora
{
    public const DIAS = ['semanal' => 7, 'catorcenal' => 14, 'quincenal' => 15, 'mensual' => 30];
    public const PERIODICIDAD_SAT = ['semanal' => '02', 'catorcenal' => '03', 'quincenal' => '04', 'mensual' => '05'];

    public const PERCEPCIONES = [
        '001' => 'Sueldos, Salarios Rayas y Jornales', '002' => 'Gratificación Anual (Aguinaldo)', '003' => 'Participación de los Trabajadores en las Utilidades PTU',
        '004' => 'Reembolso de Gastos Médicos Dentales y Hospitalarios', '005' => 'Fondo de Ahorro', '010' => 'Premios por puntualidad',
        '019' => 'Horas extra', '020' => 'Prima dominical', '021' => 'Prima vacacional', '028' => 'Comisiones', '029' => 'Vales de despensa',
        '038' => 'Otros ingresos por salarios', '049' => 'Premios por asistencia',
    ];
    public const DEDUCCIONES = [
        '001' => 'Seguridad social', '002' => 'ISR', '003' => 'Aportaciones a retiro, cesantía en edad avanzada y vejez', '004' => 'Otros',
        '005' => 'Aportaciones a Fondo de vivienda', '006' => 'Descuento por incapacidad', '007' => 'Pensión alimenticia', '010' => 'Pago por crédito de vivienda',
        '011' => 'Pago de abonos INFONAVIT', '012' => 'Anticipo de salarios', '019' => 'Cuotas sindicales', '020' => 'Ausencia (Ausentismo)',
        '021' => 'Cuotas obrero patronales',
    ];
    public const OTROS_PAGOS = ['001' => 'Reintegro de ISR pagado en exceso', '002' => 'Subsidio para el empleo', '003' => 'Viáticos', '999' => 'Pagos distintos'];

    // ------------------------------------------------------------------ parámetros

    public static function parametros(Carbon $fecha): array
    {
        $anios = config('nomina.anios');
        $anio = $fecha->year;
        if (!isset($anios[$anio])) {
            $anio = max(array_filter(array_keys($anios), fn ($a) => $a <= $fecha->year) ?: [min(array_keys($anios))]);
        }
        $p = $anios[$anio];
        // La UMA nueva entra en vigor el 1 de febrero; en enero rige la del año anterior
        $p['uma_vigente'] = $fecha->month === 1 && isset($anios[$anio - 1]) ? $anios[$anio - 1]['uma'] : $p['uma'];
        $sub = $p['subsidio'];
        $porcentaje = $fecha->month === 1 && isset($sub['enero']) ? $sub['enero']['porcentaje'] : $sub['porcentaje'];
        $p['subsidio_mensual'] = round($p['uma_vigente'] * 30.4 * $porcentaje / 100, 2);
        $p['anio'] = $anio;
        return $p;
    }

    /** ISR de la tarifa mensual del art. 96 aplicada a un periodo de $dias (límites y cuotas × dias/30.4). */
    public static function isr(float $base, array $tarifa, float $factor): array
    {
        if ($base <= 0) return ['isr' => 0.0, 'limite' => 0.0, 'cuota' => 0.0, 'tasa' => 0.0];
        $fila = $tarifa[0];
        foreach ($tarifa as $f) if ($base >= round($f[0] * $factor, 2)) $fila = $f;
        $limite = round($fila[0] * $factor, 2);
        $cuota = round($fila[1] * $factor, 2);
        $isr = round(($base - $limite) * $fila[2] / 100 + $cuota, 2);
        return ['isr' => max(0, $isr), 'limite' => $limite, 'cuota' => $cuota, 'tasa' => $fila[2]];
    }

    /** Días de vacaciones por año de servicio (LFT, reforma 2023). */
    public static function diasVacaciones(int $anios): int
    {
        $anios = max(1, $anios);
        if ($anios <= 5) return 10 + 2 * $anios;           // 12, 14, 16, 18, 20
        return 20 + 2 * (intdiv($anios - 6, 5) + 1);        // 6-10: 22, 11-15: 24, ...
    }

    // ------------------------------------------------------------------ cálculo

    /**
     * @param array $opciones descontar_faltas (bool, default true), fecha_pago (Y-m-d)
     */
    public static function calcular(Plantilla $e, Carbon $inicio, Carbon $fin, string $tipo, array $opciones = []): array
    {
        if (!isset(self::DIAS[$tipo])) throw new RuntimeException("Periodicidad no soportada: {$tipo}");
        $nombre = trim(implode(' ', array_filter([$e->nombre, $e->apellido_paterno, $e->apellido_materno])));
        $avisos = [];

        $fechaPago = Carbon::parse($opciones['fecha_pago'] ?? $fin->toDateString());
        $p = self::parametros($fin);
        $uma = $p['uma_vigente'];

        // --- Salario diario
        $sd = (float) $e->sueldo_diario > 0 ? (float) $e->sueldo_diario
            : ((float) $e->sueldo > 0 ? round((float) $e->sueldo / 30, 2)
            : ((float) $e->sueldo_hora > 0 ? round((float) $e->sueldo_hora * 8, 2) : 0));
        if ($sd <= 0) throw new RuntimeException("{$nombre} no tiene sueldo capturado");
        $frontera = false;   // sin dato de zona: se compara con el salario mínimo general
        $minimo = $frontera ? $p['salario_minimo_frontera'] : $p['salario_minimo'];
        if ($sd < $minimo - 0.009) $avisos[] = 'El salario diario ($' . number_format($sd, 2) . ') es menor al salario mínimo ($' . number_format($minimo, 2) . ')';

        // --- Días del periodo (recortados por ingreso / baja)
        $diasNominales = self::DIAS[$tipo];
        $desde = $inicio->copy();
        $hasta = $fin->copy();
        $ingreso = $e->fecha_ingreso ? Carbon::parse($e->fecha_ingreso) : null;
        $baja = $e->fecha_baja ? Carbon::parse($e->fecha_baja) : null;
        if ($ingreso && $ingreso->gt($hasta)) throw new RuntimeException("{$nombre} ingresó después del periodo");
        if ($baja && $baja->lt($desde)) throw new RuntimeException("{$nombre} ya estaba dado de baja en el periodo");
        $diasReales = $inicio->diffInDays($fin) + 1;
        if ($ingreso && $ingreso->gt($desde)) $desde = $ingreso->copy();
        if ($baja && $baja->lt($hasta)) $hasta = $baja->copy();
        $diasActivo = $desde->diffInDays($hasta) + 1;
        // Periodo completo = días nominales (15 en quincena aunque el mes tenga 31); parcial = días calendario activos
        $diasPeriodo = $diasActivo >= $diasReales ? $diasNominales : min($diasNominales, $diasActivo);

        // --- Vacaciones y faltas dentro del periodo
        $fechasVacaciones = self::fechasVacaciones($e->plantilla_id, $desde, $hasta);
        $faltas = ($opciones['descontar_faltas'] ?? true) ? array_values(array_diff(self::fechasFaltas($e->plantilla_id, $desde, $hasta), $fechasVacaciones)) : [];
        $retardos = self::retardos($e->plantilla_id, $desde, $hasta);
        $diasFalta = min(count($faltas), $diasPeriodo);
        $diasVac = min(count($fechasVacaciones), $diasPeriodo - $diasFalta);
        $diasPagados = $diasPeriodo - $diasFalta;
        if ($diasPagados <= 0) throw new RuntimeException("{$nombre} no tiene días pagados en el periodo (faltas: {$diasFalta})");

        // --- SDI / SBC
        $antiguedadAnios = $ingreso ? (int) floor($ingreso->diffInDays($fin) / 365) : 0;
        $diasVacLey = (int) $e->dias_vacaciones > 0 ? (int) $e->dias_vacaciones : self::diasVacaciones($antiguedadAnios + 1);
        $aguinaldoDias = (int) $e->aguinaldo > 0 ? (int) $e->aguinaldo : (int) config('nomina.aguinaldo_dias');
        $primaPct = (float) $e->prima_vacacional > 0 ? (float) $e->prima_vacacional : (float) config('nomina.prima_vacacional');
        $factor = round(1 + ($aguinaldoDias + $diasVacLey * $primaPct / 100) / 365, 4);
        $sdi = (float) $e->sueldo_integrado > 0 ? (float) $e->sueldo_integrado : round($sd * $factor, 2);
        $sbc = min($sdi, round($uma * config('nomina.tope_sbc_umas'), 2));

        // --- Percepciones
        $percepciones = [];
        $agregarP = function (string $tipoSat, string $clave, string $concepto, float $gravado, float $exento) use (&$percepciones) {
            $gravado = round($gravado, 2);
            $exento = round($exento, 2);
            if ($gravado + $exento <= 0) return;
            $percepciones[] = ['tipo' => $tipoSat, 'clave' => $clave, 'concepto' => $concepto, 'gravado' => $gravado, 'exento' => $exento];
        };
        $sueldo = round($sd * ($diasPagados - $diasVac), 2);
        $agregarP('001', 'SUELDO', 'Sueldo (' . ($diasPagados - $diasVac) . ' días)', $sueldo, 0);
        if ($diasVac > 0) {
            $agregarP('001', 'VACACIONES', "Vacaciones ({$diasVac} días)", round($sd * $diasVac, 2), 0);
            $prima = round($sd * $diasVac * $primaPct / 100, 2);
            $exPrima = min($prima, round($uma * config('nomina.exento_prima_vacacional_umas'), 2));
            $agregarP('021', 'PRIMAVAC', 'Prima vacacional ' . rtrim(rtrim(number_format($primaPct, 2), '0'), '.') . '%', $prima - $exPrima, $exPrima);
        }
        $premio = 0;
        if ($e->bono_asistencia && $diasFalta === 0 && $retardos === 0) {
            $premio = round($sd * $diasPagados * config('nomina.premio_asistencia') / 100, 2);
            $agregarP('049', 'PREMIOASIS', 'Premio de asistencia', $premio, 0);
        }
        foreach (self::capturados('nomina_percepciones', $e->plantilla_id, $inicio, $fin) as $c) {
            $tipoSat = str_pad((string) $c->clave_sat, 3, '0', STR_PAD_LEFT);
            $total = round((float) $c->importe_gravado + (float) $c->importe_exento, 2);
            [$grav, $ex] = $c->importe_exento !== null && (float) $c->importe_exento > 0 ? [(float) $c->importe_gravado, (float) $c->importe_exento]
                : self::exencion($tipoSat, $total, $uma);
            $agregarP($tipoSat, 'P' . $c->nomina_percepcion_id, $c->concepto ?: (self::PERCEPCIONES[$tipoSat] ?? 'Percepción'), $grav, $ex);
        }
        $totalPercepciones = round(array_sum(array_map(fn ($x) => $x['gravado'] + $x['exento'], $percepciones)), 2);
        $totalGravado = round(array_sum(array_column($percepciones, 'gravado')), 2);
        $totalExento = round(array_sum(array_column($percepciones, 'exento')), 2);

        // --- ISR y subsidio para el empleo
        $regimen = $e->satcat_nomina_regimenes_clave ?: '02';
        $factorIsr = $tipo === 'mensual' ? 1 : $diasPeriodo / 30.4;
        $isr = self::isr($totalGravado, $p['tarifa_isr'], $factorIsr);
        $subsidio = 0.0;
        if ($regimen === '02') {
            $mensualizado = $factorIsr > 0 ? $totalGravado / $factorIsr : $totalGravado;
            if ($mensualizado <= $p['subsidio']['tope_mensual']) $subsidio = round($p['subsidio_mensual'] * $factorIsr, 2);
        }
        $subsidioAplicado = min($subsidio, $isr['isr']);   // desde 2024 el subsidio no se entrega en efectivo
        $isrRetenido = round($isr['isr'] - $subsidioAplicado, 2);

        // --- IMSS cuota obrera
        $imss = ['sbc' => $sbc, 'dias' => $diasPagados, 'conceptos' => [], 'total' => 0.0, 'absorbe_patron' => false];
        if ($regimen === '02' && $e->numero_seguro_social) {
            if ($sd <= $minimo + 0.009) {
                $imss['absorbe_patron'] = true;
            } else {
                $t = config('nomina.imss_obrero');
                $base = $sbc * $diasPagados;
                $excedente = max(0, $sbc - 3 * $uma) * $diasPagados;
                $imss['conceptos'] = [
                    'Enfermedad y maternidad (excedente 3 UMA)' => round($excedente * $t['enfermedad_excedente'] / 100, 2),
                    'Prestaciones en dinero' => round($base * $t['prestaciones_dinero'] / 100, 2),
                    'Gastos médicos pensionados' => round($base * $t['gastos_medicos_pens'] / 100, 2),
                    'Invalidez y vida' => round($base * $t['invalidez_vida'] / 100, 2),
                    'Cesantía en edad avanzada y vejez' => round($base * $t['cesantia_vejez'] / 100, 2),
                ];
                $imss['total'] = round(array_sum($imss['conceptos']), 2);
            }
        } elseif ($regimen === '02') {
            $avisos[] = 'Sin NSS: no se calculan cuotas del IMSS';
        }

        // --- Deducciones
        $deducciones = [];
        $agregarD = function (string $tipoSat, string $clave, string $concepto, float $importe, array $extra = []) use (&$deducciones) {
            $importe = round($importe, 2);
            if ($importe <= 0) return;
            $deducciones[] = ['tipo' => $tipoSat, 'clave' => $clave, 'concepto' => $concepto, 'importe' => $importe] + $extra;
        };
        $agregarD('002', 'ISR', 'ISR', $isrRetenido);
        $agregarD('001', 'IMSS', 'Cuota obrera IMSS', $imss['total']);
        $infonavit = (float) $e->monto_diario_infonavit > 0 ? round((float) $e->monto_diario_infonavit * $diasPagados, 2) : 0;
        $agregarD('010', 'INFONAVIT', 'Crédito INFONAVIT', $infonavit);
        foreach (self::capturados('nomina_deducciones', $e->plantilla_id, $inicio, $fin) as $c) {
            $tipoSat = str_pad((string) $c->clave_sat, 3, '0', STR_PAD_LEFT);
            $agregarD($tipoSat, 'D' . $c->nomina_deduccion_id, $c->concepto ?: (self::DEDUCCIONES[$tipoSat] ?? 'Deducción'), (float) $c->importe);
        }

        // Préstamos de la empresa: se descuenta el abono sin dejar el neto en negativo
        $otrosPagos = [];
        foreach (self::capturados('nomina_otros_pagos', $e->plantilla_id, $inicio, $fin) as $c) {
            $tipoSat = str_pad((string) $c->clave_sat, 3, '0', STR_PAD_LEFT);
            if ((float) $c->importe > 0) $otrosPagos[] = ['tipo' => $tipoSat, 'clave' => 'O' . $c->nomina_otros_pago_id,
                'concepto' => $c->concepto ?: (self::OTROS_PAGOS[$tipoSat] ?? 'Otro pago'), 'importe' => round((float) $c->importe, 2)];
        }
        if ($regimen === '02') {
            // Régimen de sueldos: el SAT exige el OtroPago 002 aunque no haya subsidio (NOM105).
            // Se informa el subsidio causado; el importe entregado es 0 porque solo disminuye el ISR
            $otrosPagos[] = ['tipo' => '002', 'clave' => 'SUBSIDIO', 'concepto' => 'Subsidio para el empleo', 'importe' => 0.0, 'subsidio_causado' => $subsidio];
        }
        $totalOtros = round(array_sum(array_column($otrosPagos, 'importe')), 2);

        $disponible = $totalPercepciones + $totalOtros - array_sum(array_column($deducciones, 'importe'));
        foreach (self::prestamos($e->plantilla_id, $tipo) as $pr) {
            $abono = min((float) $pr->monto_descuento, (float) $pr->monto_restante, max(0, $disponible));
            if ($abono <= 0) continue;
            $agregarD('004', 'PRESTAMO' . $pr->id, 'Préstamo ' . ($pr->folio ?: '#' . $pr->id), $abono, ['prestamo_id' => $pr->id]);
            $disponible -= $abono;
        }
        $totalDeducciones = round(array_sum(array_column($deducciones, 'importe')), 2);
        $neto = round($totalPercepciones + $totalOtros - $totalDeducciones, 2);
        if ($neto < 0) throw new RuntimeException("Las deducciones de {$nombre} superan sus percepciones");

        $porTipo = fn (array $lista, string $campo, string $tipoSat) => round(array_sum(array_map(fn ($x) => $x['tipo'] === $tipoSat ? $x[$campo] : 0, $lista)), 2);
        return [
            'empleado' => $nombre,
            'parametros' => ['anio' => $p['anio'], 'uma' => $uma, 'salario_minimo' => $minimo, 'subsidio_mensual' => $p['subsidio_mensual'],
                'tope_subsidio' => $p['subsidio']['tope_mensual'], 'factor_isr' => round($factorIsr, 6)],
            'periodo' => ['tipo' => $tipo, 'inicio' => $inicio->toDateString(), 'fin' => $fin->toDateString(), 'fecha_pago' => $fechaPago->toDateString(),
                'dias_periodo' => $diasPeriodo, 'dias_pagados' => $diasPagados, 'faltas' => $diasFalta, 'fechas_faltas' => $faltas,
                'vacaciones' => $diasVac, 'retardos' => $retardos],
            'salario' => ['diario' => $sd, 'factor_integracion' => $factor, 'sdi' => $sdi, 'sbc' => $sbc, 'antiguedad_anios' => $antiguedadAnios,
                'dias_vacaciones_ley' => $diasVacLey, 'aguinaldo_dias' => $aguinaldoDias, 'prima_vacacional' => $primaPct],
            'percepciones' => $percepciones,
            'deducciones' => $deducciones,
            'otros_pagos' => $otrosPagos,
            'isr' => $isr + ['base' => $totalGravado, 'subsidio_causado' => $subsidio, 'subsidio_aplicado' => $subsidioAplicado, 'retenido' => $isrRetenido],
            'imss' => $imss,
            'totales' => [
                'percepciones' => $totalPercepciones, 'gravado' => $totalGravado, 'exento' => $totalExento,
                'sueldos' => $totalPercepciones, 'deducciones' => $totalDeducciones, 'otros_pagos' => $totalOtros,
                'impuestos_retenidos' => $porTipo($deducciones, 'importe', '002'),
                'otras_deducciones' => round($totalDeducciones - $porTipo($deducciones, 'importe', '002'), 2),
                'neto' => $neto,
            ],
            'avisos' => $avisos,
        ];
    }

    /** Columnas de la tabla nomina a partir del cálculo (resumen; el detalle completo va en la columna detalle). */
    public static function columnas(array $r): array
    {
        $suma = fn (array $lista, array $tipos, string $campo = 'importe') => round(array_sum(array_map(fn ($x) => in_array($x['tipo'], $tipos, true)
            ? ($campo === 'total' ? $x['gravado'] + $x['exento'] : $x[$campo]) : 0, $lista)), 2);
        $sueldo = round(array_sum(array_map(fn ($x) => $x['clave'] === 'SUELDO' || $x['clave'] === 'VACACIONES' ? $x['gravado'] : 0, $r['percepciones'])), 2);
        $prima = $suma($r['percepciones'], ['021'], 'total');
        $premio = $suma($r['percepciones'], ['049', '010'], 'total');
        $aguinaldo = $suma($r['percepciones'], ['002'], 'total');
        $horas = $suma($r['percepciones'], ['019'], 'total');
        $prestamos = round(array_sum(array_map(fn ($x) => isset($x['prestamo_id']) ? $x['importe'] : 0, $r['deducciones'])), 2);
        $isr = $suma($r['deducciones'], ['002']);
        $imss = $suma($r['deducciones'], ['001']);
        $infonavit = $suma($r['deducciones'], ['010', '011']);
        $fonacot = round(array_sum(array_map(fn ($x) => $x['tipo'] === '004' && stripos($x['concepto'], 'fonacot') !== false ? $x['importe'] : 0, $r['deducciones'])), 2);
        $pension = $suma($r['deducciones'], ['007']);
        return [
            'dias_trabajados' => $r['periodo']['dias_pagados'],
            'dias_ausentes' => $r['periodo']['faltas'],
            'dias_retardo' => $r['periodo']['retardos'],
            'sueldo_diario' => $r['salario']['diario'],
            'sueldo_periodo' => round($r['salario']['diario'] * $r['periodo']['dias_periodo'], 2),
            'sueldo_base' => $sueldo,
            'bono_asistencia' => $premio,
            'bono_productividad' => 0,
            'horas_extras' => $horas,
            'prima_vacacional' => $prima,
            'aguinaldo_proporcional' => $aguinaldo,
            'otras_percepciones' => round($r['totales']['percepciones'] + $r['totales']['otros_pagos'] - $sueldo - $prima - $premio - $aguinaldo - $horas, 2),
            'total_percepciones' => round($r['totales']['percepciones'] + $r['totales']['otros_pagos'], 2),
            'isr' => $isr, 'imss' => $imss, 'infonavit' => $infonavit, 'fonacot' => $fonacot, 'pension_alimenticia' => $pension,
            'prestamos' => $prestamos, 'faltas' => round($r['salario']['diario'] * $r['periodo']['faltas'], 2), 'retardos_multa' => 0,
            'otras_deducciones' => round($r['totales']['deducciones'] - $isr - $imss - $infonavit - $fonacot - $pension - $prestamos, 2),
            'total_deducciones' => $r['totales']['deducciones'],
            'neto_pagar' => $r['totales']['neto'],
            'sdi' => $r['salario']['sdi'],
            'sbc' => $r['salario']['sbc'],
            'isr_causado' => $r['isr']['isr'],
            'subsidio_causado' => $r['isr']['subsidio_causado'],
            'total_gravado' => $r['totales']['gravado'],
            'total_exento' => $r['totales']['exento'],
            'total_otros_pagos' => $r['totales']['otros_pagos'],
            'fecha_pago' => $r['periodo']['fecha_pago'],
            'detalle' => $r,
        ];
    }

    // ------------------------------------------------------------------ apoyo

    /** Parte exenta según art. 93 LISR para las percepciones que la tienen. */
    private static function exencion(string $tipoSat, float $total, float $uma): array
    {
        $tope = match ($tipoSat) {
            '002' => $uma * config('nomina.exento_aguinaldo_umas'),
            '021' => $uma * config('nomina.exento_prima_vacacional_umas'),
            '003' => $uma * config('nomina.exento_ptu_umas'),
            '004' => INF,   // reembolso de gastos médicos
            default => 0,
        };
        $exento = round(min($total, $tope), 2);
        return [round($total - $exento, 2), $exento];
    }

    private static function capturados(string $tabla, int $plantillaId, Carbon $inicio, Carbon $fin)
    {
        if (!Schema::hasTable($tabla)) return collect();
        return DB::table($tabla)->where('plantilla_id', $plantillaId)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('borrado_logico')->orWhere('borrado_logico', false))
            ->whereBetween('fecha_aplicacion', [$inicio->toDateString(), $fin->toDateString()])->get();
    }

    private static function fechasFaltas(int $plantillaId, Carbon $desde, Carbon $hasta): array
    {
        $listas = DB::table('detalle_listas_asistencia as d')->join('listas_asistencia as l', 'l.id', '=', 'd.lista_asistencia_id')
            ->where('d.empleado_id', $plantillaId)->where('d.estado', 'ausente')
            ->where(fn ($q) => $q->whereNull('d.justificado')->orWhere('d.justificado', false))
            ->whereBetween('l.fecha', [$desde->toDateString(), $hasta->toDateString()])->pluck('l.fecha');
        $registro = DB::table('asistencias')->where('plantilla_id', $plantillaId)->where('estatus', 'Falta')->whereNull('deleted_at')
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->pluck('fecha');
        return $listas->merge($registro)->map(fn ($f) => substr((string) $f, 0, 10))->unique()->sort()->values()->all();
    }

    private static function retardos(int $plantillaId, Carbon $desde, Carbon $hasta): int
    {
        return DB::table('detalle_listas_asistencia as d')->join('listas_asistencia as l', 'l.id', '=', 'd.lista_asistencia_id')
            ->where('d.empleado_id', $plantillaId)->where('d.estado', 'retardo')
            ->whereBetween('l.fecha', [$desde->toDateString(), $hasta->toDateString()])->count();
    }

    private static function fechasVacaciones(int $plantillaId, Carbon $desde, Carbon $hasta): array
    {
        $fechas = [];
        $vac = DB::table('vacaciones')->where('plantilla_id', $plantillaId)->whereNull('deleted_at')
            ->whereNotIn('estatus', ['Cancelado', 'Cancelada', 'Rechazado', 'Rechazada'])
            ->where('fecha_inicio', '<=', $hasta->toDateString())->where('fecha_fin', '>=', $desde->toDateString())->get();
        foreach ($vac as $v) {
            $d = Carbon::parse($v->fecha_inicio)->max($desde);
            $f = Carbon::parse($v->fecha_fin)->min($hasta);
            for ($x = $d->copy(); $x->lte($f); $x->addDay()) $fechas[] = $x->toDateString();
        }
        return array_values(array_unique($fechas));
    }

    private static function prestamos(int $plantillaId, string $tipo)
    {
        return DB::table('prestamos')->where('plantilla_id', $plantillaId)->whereNull('deleted_at')->where('estatus', 'Activo')
            ->where('monto_restante', '>', 0)->where('monto_descuento', '>', 0)
            ->whereRaw('lower(frecuencia) = ?', [$tipo])->orderBy('id')->get(['id', 'folio', 'monto_descuento', 'monto_restante']);
    }
}

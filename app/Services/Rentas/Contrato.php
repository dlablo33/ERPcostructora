<?php

namespace App\Services\Rentas;

use App\Models\Arrendamiento;
use App\Models\Inmueble;
use App\Models\Inquilino;
use App\Models\VentaInmueble;
use App\Services\Notificaciones\Notificador;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contrato de arrendamiento: alta en borrador, condiciones, firma (el inmueble pasa a "rentado"), entrega con
 * inventario y terminación (el inmueble vuelve a "disponible para renta").
 *
 * IVA (LIVA art. 20 fr. II): la renta de casa habitación está exenta; si se renta amueblada, la parte de los
 * muebles causa 16 %. Lo comercial (locales, oficinas, bodegas, terrenos) causa 16 % sobre renta y mantenimiento.
 */
class Contrato
{
    private const LOCK = 740010;
    public const TASA_IVA = 0.16;

    /** Estatus del inmueble desde los que se puede preparar un contrato. */
    public const RENTABLE = ['en_renta', 'disponible'];

    /** Campos de las condiciones: solo se cambian en borrador. */
    public const CONDICIONES = ['inquilino_id', 'fecha_inicio', 'fecha_fin', 'plazo_meses', 'renovacion_automatica', 'uso', 'renta_mensual', 'amueblado',
        'renta_muebles', 'cuota_mantenimiento', 'dia_pago', 'dias_gracia', 'moratorio_pct', 'incremento_tipo', 'incremento_pct', 'deposito_meses',
        'deposito_monto', 'garantia_tipo', 'fiador', 'poliza', 'penalizacion_meses', 'uso_permitido', 'servicios', 'ocupantes', 'mascotas'];

    /** Se pueden cambiar también con el contrato vigente. */
    public const LIBRES = ['responsable_id', 'notas', 'fecha_aviso_pld', 'fecha_firma'];

    // ------------------------------------------------------------------ alta y edición

    public static function crear(array $d): Arrendamiento
    {
        return DB::transaction(function () use ($d) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $inm = Inmueble::lockForUpdate()->findOrFail($d['inmueble_id']);
            self::validarInmueble($inm);

            $inquilinoId = $d['inquilino_id'] ?? null;
            if (!$inquilinoId) {
                if (blank($d['nuevo_inquilino']['nombre'] ?? null)) throw ValidationException::withMessages(['inquilino_id' => 'Elige un inquilino o captura el nombre de uno nuevo.']);
                $inquilinoId = Inquilino::create(self::limpiarInquilino($d['nuevo_inquilino']) + ['created_by' => auth()->id()])->id;
            }

            $renta = (float) ($d['renta_mensual'] ?? $inm->renta_lista ?? 0);
            $inicio = Carbon::parse($d['fecha_inicio'] ?? today()->addDays(7)->startOfMonth()->addMonthNoOverflow());
            $plazo = max(1, (int) ($d['plazo_meses'] ?? 12));
            $uso = $inm->usoRenta();
            $a = Arrendamiento::create([
                'folio' => self::folio(), 'inmueble_id' => $inm->id, 'inquilino_id' => $inquilinoId, 'estatus' => 'borrador',
                'responsable_id' => $d['responsable_id'] ?? auth()->id(),
                'fecha_inicio' => $inicio->toDateString(), 'plazo_meses' => $plazo,
                'fecha_fin' => $inicio->copy()->addMonthsNoOverflow($plazo)->subDay()->toDateString(),
                'uso' => $uso, 'renta_mensual' => $renta, 'iva_tasa' => $uso === 'comercial' ? self::TASA_IVA : 0,
                'dia_pago' => min(28, (int) $inicio->day) ?: 1, 'dias_gracia' => 5, 'moratorio_pct' => 3,
                'incremento_tipo' => 'inpc', 'deposito_meses' => 1, 'deposito_monto' => $renta, 'garantia_tipo' => 'deposito',
                'penalizacion_meses' => 1,
                'uso_permitido' => $uso === 'habitacional' ? 'Casa habitación' : null,
                'servicios' => array_merge(array_fill_keys(array_keys(Arrendamiento::SERVICIOS), 'inquilino'), ['predial' => 'arrendador']),
                'notas' => $d['notas'] ?? null,
                'created_by' => auth()->id(), 'updated_by' => auth()->id(),
            ]);
            $a->registrar('creado', "Borrador para {$inm->clave}.", null, 'borrador');
            return $a;
        });
    }

    public static function actualizar(Arrendamiento $a, array $d): Arrendamiento
    {
        $editable = Arrendamiento::ESTATUS[$a->estatus]['editable'];
        $cambios = collect($d)->only($editable ? array_merge(self::CONDICIONES, self::LIBRES) : self::LIBRES)->all();
        if (!$editable && collect($d)->only(self::CONDICIONES)->filter(fn ($v, $k) => self::distinto($a->$k, $v))->isNotEmpty()) {
            throw ValidationException::withMessages(['estatus' => 'El contrato ya está ' . mb_strtolower(Arrendamiento::ESTATUS[$a->estatus]['nombre'])
                . ': sus condiciones no se cambian. Una renovación o convenio se registra en la fase de operación.']);
        }
        if ($editable) {
            // Si cambia el inicio o el plazo y no se capturó otro fin, el fin se recalcula
            $finCapturado = isset($cambios['fecha_fin']) && self::distinto($a->fecha_fin, $cambios['fecha_fin']);
            if (!$finCapturado && ((isset($cambios['fecha_inicio']) && self::distinto($a->fecha_inicio, $cambios['fecha_inicio']))
                    || (isset($cambios['plazo_meses']) && self::distinto($a->plazo_meses, $cambios['plazo_meses'])))) {
                $inicio = Carbon::parse($cambios['fecha_inicio'] ?? $a->fecha_inicio);
                $plazo = max(1, (int) ($cambios['plazo_meses'] ?? $a->plazo_meses));
                $cambios['fecha_fin'] = $inicio->copy()->addMonthsNoOverflow($plazo)->subDay()->toDateString();
            }
            $uso = $cambios['uso'] ?? $a->uso;
            $amueblado = (bool) ($cambios['amueblado'] ?? $a->amueblado);
            if (!$amueblado) $cambios['renta_muebles'] = 0;
            $renta = (float) ($cambios['renta_mensual'] ?? $a->renta_mensual);
            if ((float) ($cambios['renta_muebles'] ?? $a->renta_muebles) > $renta) {
                throw ValidationException::withMessages(['renta_muebles' => 'La parte de la renta por muebles no puede ser mayor que la renta.']);
            }
            $cambios['iva_tasa'] = $uso === 'comercial' || ($amueblado && (float) ($cambios['renta_muebles'] ?? $a->renta_muebles) > 0) ? self::TASA_IVA : 0;
            if (($cambios['garantia_tipo'] ?? $a->garantia_tipo) === 'deposito') { $cambios['fiador'] = null; $cambios['poliza'] = null; }
            if (isset($cambios['fecha_fin']) && Carbon::parse($cambios['fecha_fin'])->lte(Carbon::parse($cambios['fecha_inicio'] ?? $a->fecha_inicio))) {
                throw ValidationException::withMessages(['fecha_fin' => 'El fin del contrato debe ser posterior al inicio.']);
            }
        }
        $a->fill($cambios + ['updated_by' => auth()->id()]);
        if ($a->isDirty()) {
            $sucios = array_diff(array_keys($a->getDirty()), ['updated_by', 'updated_at']);
            $a->save();
            if ($sucios) $a->registrar('editado', 'Cambios: ' . implode(', ', $sucios) . '.');
        }
        return $a;
    }

    public static function guardarInquilino(?Inquilino $i, array $d): Inquilino
    {
        $datos = self::limpiarInquilino($d);
        if ($i) { $i->update($datos); return $i; }
        return Inquilino::create($datos + ['created_by' => auth()->id()]);
    }

    // ------------------------------------------------------------------ ciclo de vida

    /** Lo que falta para firmar. Vacío = se puede firmar. */
    public static function faltantes(Arrendamiento $a): array
    {
        $f = [];
        $q = $a->inquilino;
        if (!$q) return ['Elige el inquilino.'];
        if (blank($q->rfc)) $f[] = 'RFC del inquilino (lo pide el CFDI de la renta).';
        if (blank($q->regimen_fiscal)) $f[] = 'Régimen fiscal del inquilino.';
        if (blank($q->codigo_postal)) $f[] = 'Código postal fiscal del inquilino.';
        if ($q->tipo_persona === 'moral' && blank($q->representante_legal)) $f[] = 'Representante legal de la persona moral.';
        if (!$a->fecha_inicio || !$a->fecha_fin) $f[] = 'Fechas de inicio y fin del contrato.';
        if (!($a->renta_mensual > 0)) $f[] = 'Renta mensual.';
        if (in_array($a->garantia_tipo, ['fiador', 'fiador_poliza'], true) && blank($a->fiador['nombre'] ?? null)) $f[] = 'Nombre del fiador.';
        if (in_array($a->garantia_tipo, ['poliza', 'fiador_poliza'], true) && (blank($a->poliza['empresa'] ?? null) || blank($a->poliza['numero'] ?? null))) {
            $f[] = 'Empresa y número de la póliza jurídica.';
        }
        foreach (self::documentosFaltantes($a) as $doc) $f[] = "Expediente: $doc.";
        return $f;
    }

    /** Documentos obligatorios que faltan (los de persona moral solo si lo es). */
    public static function documentosFaltantes(Arrendamiento $a): array
    {
        $tiene = $a->documentos->pluck('tipo')->unique()->all();
        $moral = $a->inquilino?->tipo_persona === 'moral';
        return collect(Arrendamiento::DOCUMENTOS)
            ->filter(fn ($d, $k) => ($d['obligatorio'] || ($moral && !empty($d['moral']))) && !in_array($k, $tiene, true))
            ->map(fn ($d) => $d['nombre'])->values()->all();
    }

    public static function firmar(Arrendamiento $a, array $d = []): Arrendamiento
    {
        if ($a->estatus !== 'borrador') throw ValidationException::withMessages(['estatus' => 'Solo se firma un contrato en borrador.']);
        $a->loadMissing(['inquilino', 'documentos']);
        if ($falta = self::faltantes($a)) {
            throw ValidationException::withMessages(['firmar' => 'Antes de firmar falta: ' . implode(' ', $falta)]);
        }
        DB::transaction(function () use ($a, $d) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $inm = Inmueble::lockForUpdate()->findOrFail($a->inmueble_id);
            self::validarInmueble($inm, $a->id);
            $a->update(['estatus' => 'vigente', 'fecha_firma' => $d['fecha_firma'] ?? today()->toDateString(), 'updated_by' => auth()->id()]);
            $a->registrar('firmado', $d['comentario'] ?? null, 'borrador', 'vigente');
            self::alinearInmueble($inm, 'rentado', "Contrato {$a->folio} firmado con {$a->inquilino->nombre}.");
            Cobranza::generar($a);   // el calendario se vuelve cargos, más el depósito
        });
        $c = self::calcular($a->fresh(['inmueble', 'inquilino']));
        Notificador::disparar('renta.contrato_firmado', [
            'vars' => ['folio' => $a->folio, 'inmueble' => $a->inmueble->nombre ?: $a->inmueble->clave, 'inquilino' => $a->inquilino->nombre,
                'renta' => Notificador::dinero($c['total_mensual']), 'inicio' => $a->fecha_inicio->format('d/m/Y'), 'fin' => $a->fecha_fin->format('d/m/Y')],
            'url' => "/inmobiliaria/rentas/{$a->id}", 'involucrados' => [$a->responsable_id, $a->created_by],
        ]);
        return $a->fresh();
    }

    public static function terminar(Arrendamiento $a, array $d): Arrendamiento
    {
        if ($a->estatus !== 'vigente') throw ValidationException::withMessages(['estatus' => 'Solo se termina un contrato vigente.']);
        if (!isset(Arrendamiento::MOTIVOS_TERMINACION[$d['motivo'] ?? ''])) throw ValidationException::withMessages(['motivo' => 'Elige el motivo de la terminación.']);
        $fecha = Carbon::parse($d['fecha'] ?? today());
        if ($a->fecha_firma && $fecha->lt($a->fecha_firma)) throw ValidationException::withMessages(['fecha' => 'La terminación no puede ser antes de la firma.']);
        DB::transaction(function () use ($a, $d, $fecha) {
            $a->update(['estatus' => 'terminado', 'fecha_terminacion' => $fecha->toDateString(), 'motivo_terminacion' => $d['motivo'],
                'comentario_terminacion' => $d['comentario'] ?? null, 'updated_by' => auth()->id()]);
            $a->registrar('terminado', Arrendamiento::MOTIVOS_TERMINACION[$d['motivo']] . (($d['comentario'] ?? null) ? ". {$d['comentario']}" : ''), 'vigente', 'terminado');
            Cobranza::cancelarPosteriores($a, $fecha);
            $inm = Inmueble::lockForUpdate()->findOrFail($a->inmueble_id);
            if ($inm->estatus === 'rentado') self::alinearInmueble($inm, 'en_renta', "Contrato {$a->folio} terminado: queda disponible para renta.");
        });
        Notificador::disparar('renta.contrato_terminado', [
            'vars' => ['folio' => $a->folio, 'inmueble' => $a->inmueble->nombre ?: $a->inmueble->clave, 'inquilino' => $a->inquilino->nombre,
                'motivo' => Arrendamiento::MOTIVOS_TERMINACION[$d['motivo']]],
            'url' => "/inmobiliaria/rentas/{$a->id}", 'involucrados' => [$a->responsable_id, $a->created_by],
        ]);
        return $a->fresh();
    }

    public static function cancelar(Arrendamiento $a, string $motivo): Arrendamiento
    {
        if ($a->estatus !== 'borrador') throw ValidationException::withMessages(['estatus' => 'Solo se cancela un borrador. Un contrato vigente se termina.']);
        $a->update(['estatus' => 'cancelado', 'comentario_terminacion' => $motivo, 'updated_by' => auth()->id()]);
        $a->registrar('cancelado', $motivo, 'borrador', 'cancelado');
        return $a;
    }

    public static function registrarEntrega(Arrendamiento $a, string $fecha): Arrendamiento
    {
        if ($a->estatus !== 'vigente') throw ValidationException::withMessages(['estatus' => 'La entrega se registra con el contrato firmado.']);
        $a->update(['fecha_entrega' => $fecha, 'updated_by' => auth()->id()]);
        $a->registrar('entrega', 'Entrega del inmueble el ' . Carbon::parse($fecha)->format('d/m/Y') . ' con ' . $a->inventario()->count() . ' elemento(s) de inventario.');
        return $a;
    }

    public static function guardarInventario(Arrendamiento $a, array $filas): void
    {
        if (!in_array($a->estatus, ['borrador', 'vigente', 'terminado'], true)) throw ValidationException::withMessages(['estatus' => 'El contrato está cancelado.']);
        DB::transaction(function () use ($a, $filas) {
            $a->inventario()->delete();
            foreach (array_values($filas) as $n => $f) {
                $a->inventario()->create(['orden' => $n, 'area' => $f['area'], 'elemento' => $f['elemento'], 'cantidad' => max(1, (int) ($f['cantidad'] ?? 1)),
                    'estado_entrega' => $f['estado_entrega'] ?? 'bueno', 'estado_devolucion' => $f['estado_devolucion'] ?? null, 'notas' => $f['notas'] ?? null]);
            }
            $a->registrar('inventario', count($filas) . ' elemento(s) en el inventario.');
        });
    }

    // ------------------------------------------------------------------ cálculo

    /**
     * Importes mensuales, depósito, valor del contrato, umbrales antilavado y calendario de rentas.
     * Al firmar, la cobranza convierte el calendario en cargos (Cobranza::generar).
     */
    public static function calcular(Arrendamiento $a): array
    {
        $renta = round((float) $a->renta_mensual, 2);
        $mant = round((float) $a->cuota_mantenimiento, 2);
        $muebles = $a->amueblado ? round(min((float) $a->renta_muebles, $renta), 2) : 0.0;
        $gravado = $a->uso === 'comercial' ? $renta + $mant : $muebles;
        $iva = round($gravado * self::TASA_IVA, 2);
        $total = round($renta + $mant + $iva, 2);

        $uma = VentaInmueble::uma();
        $pld = [
            'uma' => $uma, 'valor_mensual' => $total,
            'umbral_identificacion' => round(Arrendamiento::UMA_IDENTIFICACION * $uma, 2), 'umbral_aviso' => round(Arrendamiento::UMA_AVISO * $uma, 2),
            'limite_efectivo' => round(Arrendamiento::UMA_EFECTIVO * $uma, 2),
        ];
        $pld['requiere_identificacion'] = $total >= $pld['umbral_identificacion'];
        $pld['requiere_aviso'] = $total >= $pld['umbral_aviso'];

        $calendario = [];
        if ($a->fecha_inicio && $a->fecha_fin) {
            $inicio = Carbon::parse($a->fecha_inicio);
            $fin = Carbon::parse($a->fecha_fin);
            $tramos = self::tramos($a, $renta, $muebles, $mant);
            $pct = $a->incremento_tipo === 'fijo' ? (float) $a->incremento_pct / 100 : 0;
            for ($k = 0; $k < 600; $k++) {
                $desde = $inicio->copy()->addMonthsNoOverflow($k);
                if ($desde->gt($fin)) break;
                $hasta = $inicio->copy()->addMonthsNoOverflow($k + 1)->subDay()->min($fin);
                // Tramo vigente (renta original o el último ajuste) y, si el incremento es fijo, los aniversarios cumplidos desde ese tramo
                $t = collect($tramos)->last(fn ($x) => $x['desde']->lte($desde));
                $anios = 0;
                if ($pct > 0) for ($n = 1; $n <= intdiv($k, 12); $n++) if ($inicio->copy()->addMonthsNoOverflow(12 * $n)->gt($t['desde'])) $anios++;
                $factor = (1 + $pct) ** $anios;
                $r = round($t['renta'] * $factor, 2);
                $mu = round($t['muebles'] * $factor, 2);
                $m = $t['mantenimiento'];
                $g = $a->uso === 'comercial' ? $r + $m : $mu;
                $i = round($g * self::TASA_IVA, 2);
                $pago = $desde->copy()->day(min((int) $a->dia_pago ?: 1, $desde->daysInMonth));
                if ($pago->lt($desde)) $pago = $desde->copy()->addMonthNoOverflow()->day(min((int) $a->dia_pago ?: 1, $desde->copy()->addMonthNoOverflow()->daysInMonth));
                if ($k === 0) $pago = $desde->copy();   // la primera renta se paga al iniciar
                $ajuste = null;
                if ($t['ajuste'] && $t['desde']->eq($desde)) $ajuste = $t['ajuste'];
                elseif ($k > 0 && $k % 12 === 0) $ajuste = $a->incremento_tipo === 'inpc' ? 'Se ajusta por INPC' : ($pct > 0 ? '+' . (float) $a->incremento_pct . ' %' : null);
                $calendario[] = [
                    'numero' => $k + 1, 'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'pago' => $pago->toDateString(),
                    'renta' => $r, 'muebles' => $mu, 'mantenimiento' => $m, 'iva' => $i, 'total' => round($r + $m + $i, 2), 'ajuste' => $ajuste,
                ];
            }
        }
        // Lo que se cobra hoy (o la primera renta si aún no empieza / la última si ya terminó)
        $hoy = today()->toDateString();
        $actual = collect($calendario)->last(fn ($f) => $f['desde'] <= $hoy) ?? ($calendario[0] ?? null);

        return [
            'renta' => $renta, 'muebles' => $muebles, 'mantenimiento' => $mant, 'gravado' => round($gravado, 2), 'iva' => $iva,
            'total_mensual' => $total, 'deposito' => round((float) $a->deposito_monto, 2),
            'penalizacion' => round($renta * (float) $a->penalizacion_meses, 2),
            'valor_contrato' => round(array_sum(array_column($calendario, 'total')), 2), 'meses' => count($calendario),
            'exento' => $iva == 0.0, 'pld' => $pld, 'calendario' => $calendario,
            'vigente' => $actual ? ['renta' => $actual['renta'], 'muebles' => $actual['muebles'], 'mantenimiento' => $actual['mantenimiento'],
                'iva' => $actual['iva'], 'total' => $actual['total'], 'desde' => $actual['desde']] : null,
            'dias_para_vencer' => $a->fecha_fin && $a->estatus === 'vigente' ? (int) today()->diffInDays(Carbon::parse($a->fecha_fin), false) : null,
        ];
    }

    // ------------------------------------------------------------------ apoyo

    /** Renta base por tramos: la original desde el inicio y la de cada ajuste desde su fecha. */
    public static function tramos(Arrendamiento $a, float $renta, float $muebles, float $mant): array
    {
        $tramos = [['desde' => Carbon::parse($a->fecha_inicio), 'renta' => $renta, 'muebles' => $muebles, 'mantenimiento' => $mant, 'ajuste' => null]];
        if ($a->exists) {
            foreach (\App\Models\ArrendamientoAjuste::where('arrendamiento_id', $a->id)->orderBy('fecha_aplica')->orderBy('id')->get() as $j) {
                $tramos[] = ['desde' => $j->fecha_aplica->copy(), 'renta' => $j->renta_nueva, 'muebles' => $j->muebles_nueva, 'mantenimiento' => $j->mantenimiento_nuevo,
                    'ajuste' => \App\Models\ArrendamientoAjuste::TIPOS[$j->tipo] . ($j->porcentaje !== null ? ' ' . ($j->porcentaje >= 0 ? '+' : '') . round($j->porcentaje, 2) . ' %' : '')];
            }
        }
        return $tramos;
    }

    private static function validarInmueble(Inmueble $inm, ?int $excepto = null): void
    {
        if (!$inm->seRenta()) {
            throw ValidationException::withMessages(['inmueble_id' => "El inmueble {$inm->clave} está destinado a venta: cambia su destino a renta (o venta o renta) en su ficha."]);
        }
        $otro = Arrendamiento::where('inmueble_id', $inm->id)->whereIn('estatus', Arrendamiento::activos())
            ->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))->first();
        if ($otro) throw ValidationException::withMessages(['inmueble_id' => "El inmueble ya tiene el contrato {$otro->folio} (" . mb_strtolower(Arrendamiento::ESTATUS[$otro->estatus]['nombre']) . ').']);
        if ($venta = VentaInmueble::where('inmueble_id', $inm->id)->whereIn('estatus', \App\Services\Ventas\Operacion::activas())->first()) {
            throw ValidationException::withMessages(['inmueble_id' => "El inmueble tiene la venta {$venta->folio}: no se puede rentar."]);
        }
        if (!in_array($inm->estatus, self::RENTABLE, true)) {
            throw ValidationException::withMessages(['inmueble_id' => "El inmueble {$inm->clave} está " . mb_strtolower(Inmueble::ESTATUS[$inm->estatus]['nombre'] ?? $inm->estatus)
                . ': se renta estando disponible o disponible para renta.']);
        }
    }

    private static function alinearInmueble(Inmueble $inm, string $estatus, string $comentario): void
    {
        if ($inm->estatus === $estatus) return;
        $de = $inm->estatus;
        $inm->update(['estatus' => $estatus, 'updated_by' => auth()->id()]);
        $inm->registrar('estatus', $comentario, $de, $estatus);
        \App\Services\Remates\Embudo::desdeInmueble($inm);
    }

    private static function folio(): string
    {
        $pre = 'ARR-' . now()->year . '-';
        $n = Arrendamiento::withTrashed()->where('folio', 'like', $pre . '%')->pluck('folio')->map(fn ($f) => (int) substr($f, strlen($pre)))->max() ?? 0;
        return $pre . str_pad($n + 1, 4, '0', STR_PAD_LEFT);
    }

    private static function limpiarInquilino(array $d): array
    {
        $d = collect($d)->only((new Inquilino)->getFillable())->except(['created_by', 'contacto_id'])->all();
        foreach (['rfc', 'curp'] as $k) if (!empty($d[$k])) $d[$k] = mb_strtoupper(preg_replace('/\s+/', '', $d[$k]));
        return $d;
    }

    private static function distinto($actual, $nuevo): bool
    {
        if ($actual instanceof Carbon) $actual = $actual->toDateString();
        if (is_array($actual) || is_array($nuevo)) return json_encode($actual) !== json_encode($nuevo);
        if (is_numeric($actual) && is_numeric($nuevo)) return abs((float) $actual - (float) $nuevo) > 0.001;
        if (is_bool($actual)) return $actual !== (bool) $nuevo;
        return (string) $actual !== (string) $nuevo;
    }
}

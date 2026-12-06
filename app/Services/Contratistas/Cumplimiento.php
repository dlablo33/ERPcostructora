<?php

namespace App\Services\Contratistas;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Expediente de cumplimiento del contratista (REPSE, opiniones SAT/IMSS/Infonavit, cuotas, ICSOE/SISUB, SIROC)
 * y bloqueo de pagos cuando no está al corriente. Los requisitos se definen en config/contratistas.php.
 */
class Cumplimiento
{
    /** Estados que impiden pagar cuando el requisito bloquea. */
    public const MALOS = ['faltante', 'vencido', 'rechazado', 'negativa', 'en_revision'];
    public const ETIQUETAS = [
        'vigente' => 'Vigente', 'por_vencer' => 'Por vencer', 'vencido' => 'Vencido', 'faltante' => 'Falta', 'en_revision' => 'En revisión',
        'rechazado' => 'Rechazado', 'negativa' => 'Opinión negativa', 'no_aplica' => 'No aplica',
    ];

    public static function requisitos(): array
    {
        return config('contratistas.requisitos', []);
    }

    public static function tipoPersona(object $con): ?string
    {
        if (in_array($con->tipo_persona ?? null, ['moral', 'fisica'], true)) return $con->tipo_persona;
        $rfc = strtoupper(trim((string) ($con->rfc ?? '')));
        return match (strlen($rfc)) { 12 => 'moral', 13 => 'fisica', default => null };
    }

    /** Último mes cuyo pago de cuotas ya venció (el 17 del mes siguiente). */
    public static function periodoMensual(Carbon $hoy): string
    {
        return $hoy->copy()->startOfMonth()->subMonths($hoy->day > 17 ? 1 : 2)->format('Y-m');
    }

    /** Último cuatrimestre cuya informativa ya debió presentarse (17 de mayo, septiembre y enero). */
    public static function periodoCuatrimestral(Carbon $hoy): string
    {
        $y = $hoy->year;
        $limites = [["{$y}-09-17", "{$y}-C2"], ["{$y}-05-17", "{$y}-C1"], ["{$y}-01-17", ($y - 1) . '-C3']];
        foreach ($limites as [$fecha, $periodo]) {
            if ($hoy->toDateString() >= $fecha) return $periodo;
        }
        return ($y - 1) . '-C2';
    }

    public static function contratista(int $id): object
    {
        $c = DB::table('contratistas as c')->leftJoin('proveedores as p', 'p.id', '=', 'c.proveedor_id')->where('c.id', $id)->whereNull('c.deleted_at')
            ->first(['c.id', 'c.codigo', 'c.nombre_comercial', 'c.especialidad', 'c.activo', 'c.tipo_persona', 'c.requiere_repse', 'c.proveedor_id', 'p.rfc', 'p.razon_social']);
        if (!$c) throw new RuntimeException('Contratista no encontrado');
        return $c;
    }

    /** ¿Tiene trabajo en curso? (contrato vigente o asignación activa) */
    public static function activo(int $contratistaId): bool
    {
        return DB::table('subcontratos')->where('contratista_id', $contratistaId)->where('estatus', 'vigente')->whereNull('deleted_at')->exists()
            || DB::table('asignaciones_contratistas')->where('contratista_id', $contratistaId)->whereIn('status', ['asignado', 'en_progreso', 'pausado'])->whereNull('deleted_at')->exists();
    }

    /** Evalúa todos los requisitos del contratista. */
    public static function evaluar(int $contratistaId, ?Carbon $hoy = null): array
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $con = self::contratista($contratistaId);
        $persona = self::tipoPersona($con);
        $docs = DB::table('documentos_contratista')->where('contratista_id', $contratistaId)->orderByDesc('id')->get()->groupBy('tipo_documento');
        $contratos = DB::table('subcontratos')->where('contratista_id', $contratistaId)->whereIn('estatus', ['vigente', 'terminado'])->whereNull('deleted_at')
            ->orderBy('id')->get(['id', 'folio', 'estatus']);
        $aviso = (int) config('contratistas.dias_aviso', 15);

        $filas = [];
        foreach (self::requisitos() as $clave => $r) {
            $aplica = match ($r['aplica'] ?? 'todos') {
                'moral' => $persona !== 'fisica',
                'repse' => (bool) $con->requiere_repse,
                default => true,
            };
            $periodo = match ($r['periodicidad']) {
                'mensual' => self::periodoMensual($hoy),
                'cuatrimestral' => self::periodoCuatrimestral($hoy),
                default => null,
            };
            $delTipo = $docs->get($clave, collect());
            $ambitos = ($r['ambito'] ?? 'contratista') === 'contrato' ? $contratos->all() : [null];
            foreach ($ambitos as $sc) {
                $cand = $delTipo->filter(fn ($d) => $sc ? (int) $d->subcontrato_id === (int) $sc->id : true)
                    ->filter(fn ($d) => !$periodo || ($d->periodo && $d->periodo >= $periodo));
                $fila = ['clave' => $clave, 'nombre' => $r['nombre'], 'periodicidad' => $r['periodicidad'], 'ambito' => $r['ambito'] ?? 'contratista',
                    'bloquea' => (bool) ($r['bloquea'] ?? false), 'ayuda' => $r['ayuda'] ?? null, 'folio_label' => $r['folio'] ?? null,
                    'pide_resultado' => (bool) ($r['resultado'] ?? false), 'dias' => $r['dias'] ?? null, 'periodo' => $periodo,
                    'subcontrato_id' => $sc->id ?? null, 'contrato' => $sc->folio ?? null] + self::estado($r, $cand, $aplica, $hoy, $aviso);
                $fila['historial'] = $delTipo->filter(fn ($d) => $sc ? (int) $d->subcontrato_id === (int) $sc->id : true)->take(12)->values()->map(fn ($d) => self::doc($d))->all();
                $filas[] = $fila;
            }
        }

        $bloqueos = [];
        $amarillo = false;
        foreach ($filas as $f) {
            if ($f['estado'] === 'no_aplica') continue;
            if ($f['bloquea'] && in_array($f['estado'], self::MALOS, true)) $bloqueos[] = self::textoBloqueo($f);
            elseif ($f['estado'] === 'por_vencer' || in_array($f['estado'], self::MALOS, true)) $amarillo = true;
        }
        return [
            'contratista' => $con, 'tipo_persona' => $persona, 'activo' => self::activo($contratistaId), 'requisitos' => $filas,
            'semaforo' => $bloqueos ? 'rojo' : ($amarillo ? 'amarillo' : 'verde'), 'bloqueos' => $bloqueos,
            'bloquear_pagos' => (bool) config('contratistas.bloquear_pagos', true),
        ];
    }

    private static function estado(array $r, $cand, bool $aplica, Carbon $hoy, int $aviso): array
    {
        if (!$aplica) return ['estado' => 'no_aplica', 'documento' => null, 'vence' => null, 'dias_restantes' => null, 'pendiente' => null];
        $aprobado = $cand->first(fn ($d) => $d->estatus === 'aprobado');
        $pendiente = $cand->first(fn ($d) => $d->estatus === 'pendiente');
        $rechazado = $cand->first(fn ($d) => $d->estatus === 'rechazado');
        $out = ['documento' => null, 'vence' => null, 'dias_restantes' => null, 'pendiente' => $pendiente ? self::doc($pendiente) : null];

        if ($aprobado) {
            $out['documento'] = self::doc($aprobado);
            if (!empty($r['resultado']) && $aprobado->resultado !== 'positiva') return ['estado' => 'negativa'] + $out;
            if ($r['periodicidad'] === 'vigencia') {
                $vence = $aprobado->fecha_vencimiento ? Carbon::parse($aprobado->fecha_vencimiento)
                    : ($aprobado->fecha_emision && !empty($r['dias']) ? Carbon::parse($aprobado->fecha_emision)->addDays((int) $r['dias']) : null);
                if ($vence) {
                    $out['vence'] = $vence->toDateString();
                    $out['dias_restantes'] = (int) $hoy->diffInDays($vence, false);
                    if ($vence->lt($hoy)) return ['estado' => $pendiente ? 'en_revision' : 'vencido'] + $out;
                    if ($out['dias_restantes'] <= $aviso) return ['estado' => 'por_vencer'] + $out;
                }
            }
            return ['estado' => 'vigente'] + $out;
        }
        if ($pendiente) return ['estado' => 'en_revision'] + $out;
        if ($rechazado) return ['estado' => 'rechazado', 'documento' => self::doc($rechazado)] + $out;
        return ['estado' => 'faltante'] + $out;
    }

    private static function doc(object $d): array
    {
        return ['id' => $d->id, 'nombre_original' => $d->nombre_original, 'fecha_emision' => $d->fecha_emision, 'fecha_vencimiento' => $d->fecha_vencimiento,
            'periodo' => $d->periodo, 'folio' => $d->folio, 'resultado' => $d->resultado, 'estatus' => $d->estatus, 'motivo_rechazo' => $d->motivo_rechazo,
            'observaciones' => $d->observaciones, 'subido' => $d->fecha_subida ?? $d->created_at, 'revisado_at' => $d->revisado_at, 'origen' => $d->origen ?? 'erp'];
    }

    private static function textoBloqueo(array $f): string
    {
        $donde = $f['contrato'] ? " del contrato {$f['contrato']}" : '';
        $periodo = $f['periodo'] ? " ({$f['periodo']})" : '';
        return $f['nombre'] . $donde . $periodo . ': ' . mb_strtolower(self::ETIQUETAS[$f['estado']] ?? $f['estado']);
    }

    /** Motivos por los que no se le puede pagar; los de ámbito contrato solo cuentan para ese contrato. */
    public static function bloqueos(int $contratistaId, ?int $subcontratoId = null): array
    {
        $ev = self::evaluar($contratistaId);
        $out = [];
        foreach ($ev['requisitos'] as $f) {
            if (!$f['bloquea'] || !in_array($f['estado'], self::MALOS, true)) continue;
            if ($f['subcontrato_id'] && (int) $f['subcontrato_id'] !== (int) $subcontratoId) continue;
            $out[] = self::textoBloqueo($f);
        }
        return $out;
    }

    /**
     * Antes de pagar: si el contratista no está al corriente, solo un administrador puede autorizar el pago
     * indicando el motivo (queda registrado). Devuelve el id de la excepción o null si no hizo falta.
     */
    public static function exigir(int $contratistaId, ?int $subcontratoId, float $monto, string $origen, array $d, ?int $pagoTesoreriaId = null): ?int
    {
        if (!config('contratistas.bloquear_pagos', true)) return null;
        if ($pagoTesoreriaId && DB::table('cumplimiento_excepciones')->where('pago_tesoreria_id', $pagoTesoreriaId)->exists()) return null;
        $bloqueos = self::bloqueos($contratistaId, $subcontratoId);
        if (!$bloqueos) return null;
        $motivo = trim((string) ($d['excepcion_motivo'] ?? ''));
        if ($motivo === '') throw new CumplimientoPendiente($bloqueos);
        if ((auth()->user()->rol ?? null) !== 'Administrador') throw new RuntimeException('Solo un administrador puede autorizar el pago a un contratista que no está al corriente');
        return DB::table('cumplimiento_excepciones')->insertGetId([
            'contratista_id' => $contratistaId, 'subcontrato_id' => $subcontratoId, 'pago_tesoreria_id' => $pagoTesoreriaId, 'origen' => $origen,
            'monto' => round($monto, 2), 'motivo' => mb_substr($motivo, 0, 2000), 'bloqueos' => json_encode($bloqueos, JSON_UNESCAPED_UNICODE),
            'autorizado_por' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------ expediente

    public static function subir(int $contratistaId, array $d, UploadedFile $archivo): int
    {
        $con = self::contratista($contratistaId);
        $clave = (string) ($d['tipo_documento'] ?? '');
        $r = self::requisitos()[$clave] ?? null;
        if (!$r) throw new RuntimeException('Tipo de documento inválido');
        $emision = ($d['fecha_emision'] ?? null) ?: null;
        $vence = ($d['fecha_vencimiento'] ?? null) ?: null;
        $periodo = trim((string) ($d['periodo'] ?? '')) ?: null;
        $subcontrato = ($d['subcontrato_id'] ?? null) ?: null;
        $resultado = ($d['resultado'] ?? null) ?: null;

        if ($emision && $emision > now()->toDateString()) throw new RuntimeException('La fecha de emisión no puede ser futura');
        if ($r['periodicidad'] === 'vigencia') {
            if (!$emision) throw new RuntimeException('Indica la fecha de emisión del documento');
            if (!$vence && !empty($r['dias'])) $vence = Carbon::parse($emision)->addDays((int) $r['dias'])->toDateString();
            if ($vence && $vence < $emision) throw new RuntimeException('El vencimiento es anterior a la emisión');
        }
        if ($r['periodicidad'] === 'mensual' && (!$periodo || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo))) throw new RuntimeException('Indica el mes que ampara (AAAA-MM)');
        if ($r['periodicidad'] === 'cuatrimestral' && (!$periodo || !preg_match('/^\d{4}-C[1-3]$/', $periodo))) throw new RuntimeException('Indica el cuatrimestre que ampara (AAAA-C1, C2 o C3)');
        if (!in_array($r['periodicidad'], ['mensual', 'cuatrimestral'], true)) $periodo = null;
        if (!empty($r['resultado']) && !in_array($resultado, ['positiva', 'negativa'], true)) throw new RuntimeException('Indica si la opinión es positiva o negativa');
        if (empty($r['resultado'])) $resultado = null;
        if (($r['ambito'] ?? '') === 'contrato') {
            if (!$subcontrato || !DB::table('subcontratos')->where('id', $subcontrato)->where('contratista_id', $contratistaId)->whereNull('deleted_at')->exists()) {
                throw new RuntimeException('Selecciona el contrato al que corresponde');
            }
        } else {
            $subcontrato = null;
        }
        $ext = strtolower($archivo->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'xml', 'zip'], true)) throw new RuntimeException('Formato no permitido (PDF, imagen, XML o ZIP)');

        $aprobar = filter_var($d['aprobar'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $ruta = $archivo->storeAs('contratistas/cumplimiento/' . $con->id, $clave . '_' . now()->format('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext, 'local');
        return DB::table('documentos_contratista')->insertGetId([
            'contratista_id' => $con->id, 'subcontrato_id' => $subcontrato, 'tipo_documento' => $clave,
            'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 250), 'ruta_archivo' => $ruta, 'disco' => 'local',
            'fecha_subida' => now()->toDateString(), 'fecha_emision' => $emision, 'fecha_vencimiento' => $vence, 'periodo' => $periodo,
            'folio' => mb_substr(trim((string) ($d['folio'] ?? '')), 0, 60) ?: null, 'resultado' => $resultado,
            'estatus' => $aprobar ? 'aprobado' : 'pendiente', 'revisado_por' => $aprobar ? auth()->id() : null, 'revisado_at' => $aprobar ? now() : null,
            'subido_por' => auth()->id(), 'observaciones' => $d['observaciones'] ?? null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function revisar(int $docId, string $accion, ?string $motivo = null): void
    {
        $d = DB::table('documentos_contratista')->where('id', $docId)->first();
        if (!$d) throw new RuntimeException('Documento no encontrado');
        if ($accion === 'aprobar') {
            if ($d->estatus === 'aprobado') throw new RuntimeException('El documento ya está aprobado');
            DB::table('documentos_contratista')->where('id', $docId)->update(['estatus' => 'aprobado', 'motivo_rechazo' => null, 'revisado_por' => auth()->id(), 'revisado_at' => now(), 'updated_at' => now()]);
        } elseif ($accion === 'rechazar') {
            if (trim((string) $motivo) === '') throw new RuntimeException('Indica el motivo del rechazo');
            DB::table('documentos_contratista')->where('id', $docId)->update(['estatus' => 'rechazado', 'motivo_rechazo' => trim($motivo), 'revisado_por' => auth()->id(), 'revisado_at' => now(), 'updated_at' => now()]);
        } else {
            throw new RuntimeException('Acción inválida');
        }
    }

    public static function configurar(int $contratistaId, array $d): void
    {
        self::contratista($contratistaId);
        $tipo = $d['tipo_persona'] ?? null;
        if ($tipo !== null && $tipo !== '' && !in_array($tipo, ['moral', 'fisica'], true)) throw new RuntimeException('Tipo de persona inválido');
        DB::table('contratistas')->where('id', $contratistaId)->update([
            'tipo_persona' => $tipo ?: null, 'requiere_repse' => filter_var($d['requiere_repse'] ?? true, FILTER_VALIDATE_BOOLEAN), 'updated_at' => now(),
        ]);
    }

    /** Semáforo de todos los contratistas (para el listado). */
    public static function semaforos(): array
    {
        $out = [];
        foreach (DB::table('contratistas')->whereNull('deleted_at')->pluck('id') as $id) {
            $ev = self::evaluar((int) $id);
            $out[$id] = ['semaforo' => $ev['semaforo'], 'bloqueos' => count($ev['bloqueos'])];
        }
        return $out;
    }

    public static function archivo(int $docId): array
    {
        $d = DB::table('documentos_contratista')->where('id', $docId)->first();
        if (!$d) throw new RuntimeException('Documento no encontrado');
        $disco = Storage::disk($d->disco ?: 'public');
        if (!$d->ruta_archivo || !$disco->exists($d->ruta_archivo)) throw new RuntimeException('El archivo ya no existe');
        return [$disco, $d];
    }
}

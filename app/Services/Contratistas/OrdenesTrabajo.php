<?php

namespace App\Services\Contratistas;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Órdenes de trabajo al contratista dentro de su contrato: instrucciones concretas del residente
 * (qué, dónde, para cuándo) que el contratista acepta o rechaza, ejecuta y reporta terminadas.
 *
 *  emitida → aceptada | rechazada (contratista, con motivo) → en_proceso → terminada (contratista)
 *          → verificada (residente) | regresada a en_proceso por retrabajo.  Cancelada en cualquier punto abierto.
 *  Una rechazada se corrige y se vuelve a emitir.
 */
class OrdenesTrabajo
{
    public const ESTATUS = ['emitida', 'aceptada', 'rechazada', 'en_proceso', 'terminada', 'verificada', 'cancelada'];
    public const ABIERTAS = ['emitida', 'aceptada', 'en_proceso', 'terminada'];
    public const PRIORIDADES = ['baja', 'normal', 'alta', 'urgente'];
    /** Acciones que el contratista puede hacer desde su portal. */
    public const DEL_CONTRATISTA = ['aceptar', 'rechazar', 'avance', 'terminar'];

    public static function crear(int $subcontratoId, array $d): int
    {
        $sc = Subcontratos::sc($subcontratoId);
        if ($sc->estatus !== 'vigente') throw new RuntimeException('Las órdenes de trabajo se emiten sobre contratos vigentes');
        $datos = self::datos($d);
        $id = DB::transaction(function () use ($sc, $datos) {
            $id = DB::table('ordenes_trabajo_contratista')->insertGetId($datos + [
                'asignacion_id' => $sc->asignacion_id, 'subcontrato_id' => $sc->id, 'contratista_id' => $sc->contratista_id,
                'folio' => 'OT-TMP-' . uniqid(), 'fecha_emision' => now()->toDateString(), 'status' => 'emitida',
                'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $n = DB::table('ordenes_trabajo_contratista')->where('subcontrato_id', $sc->id)->count();
            DB::table('ordenes_trabajo_contratista')->where('id', $id)->update(['folio' => self::folioLibre($sc->folio, $n)]);
            return $id;
        });
        PortalAcceso::avisarOrden($id);
        return $id;
    }

    /** Solo se edita mientras el contratista no la ha aceptado; si estaba rechazada se vuelve a emitir. */
    public static function actualizar(int $id, array $d): void
    {
        $ot = self::ot($id);
        if (!in_array($ot->status, ['emitida', 'rechazada'], true)) throw new RuntimeException('La orden ya fue aceptada: no se modifica');
        DB::table('ordenes_trabajo_contratista')->where('id', $id)->update(self::datos($d) + [
            'status' => 'emitida', 'motivo_rechazo' => null, 'fecha_emision' => now()->toDateString(), 'updated_at' => now(),
        ]);
        PortalAcceso::avisarOrden($id, true);
    }

    /**
     * aceptar | rechazar | avance | terminar  (contratista, o el residente en su nombre)
     * verificar | regresar | cancelar        (solo ERP)
     * $contratistaId != null → la acción viene del portal y la orden debe ser suya.
     */
    public static function accion(int $id, string $accion, array $d = [], ?int $contratistaId = null): object
    {
        return DB::transaction(function () use ($id, $accion, $d, $contratistaId) {
            $ot = DB::table('ordenes_trabajo_contratista')->where('id', $id)->lockForUpdate()->first();
            if (!$ot || ($contratistaId !== null && (int) $ot->contratista_id !== $contratistaId)) throw new RuntimeException('Orden de trabajo no encontrada');
            if ($contratistaId !== null && !in_array($accion, self::DEL_CONTRATISTA, true)) throw new RuntimeException('Acción no permitida');
            $texto = fn (string $k) => trim((string) ($d[$k] ?? '')) ?: null;
            $avance = isset($d['avance']) && $d['avance'] !== '' ? (int) $d['avance'] : null;
            if ($avance !== null && ($avance < 0 || $avance > 100)) throw new RuntimeException('El avance va de 0 a 100');

            $upd = match ($accion) {
                'aceptar' => $ot->status === 'emitida'
                    ? ['status' => 'aceptada', 'aceptada_por' => $ot->contratista_id, 'fecha_aceptacion' => now()->toDateString(), 'motivo_rechazo' => null]
                    : throw new RuntimeException('Solo se acepta una orden emitida'),
                'rechazar' => $ot->status === 'emitida'
                    ? ['status' => 'rechazada', 'motivo_rechazo' => $texto('motivo') ?? throw new RuntimeException('Indica por qué rechazas la orden')]
                    : throw new RuntimeException('Solo se rechaza una orden emitida'),
                'avance' => in_array($ot->status, ['aceptada', 'en_proceso'], true)
                    ? ['status' => 'en_proceso', 'avance' => $avance ?? throw new RuntimeException('Indica el avance'),
                        'reporte_contratista' => $texto('reporte') ?? $ot->reporte_contratista]
                    : throw new RuntimeException('La orden debe estar aceptada para reportar avance'),
                'terminar' => in_array($ot->status, ['aceptada', 'en_proceso'], true)
                    ? ['status' => 'terminada', 'avance' => 100, 'fecha_terminacion' => ($d['fecha_terminacion'] ?? null) ?: now()->toDateString(),
                        'reporte_contratista' => $texto('reporte') ?? $ot->reporte_contratista]
                    : throw new RuntimeException('La orden debe estar aceptada o en proceso para terminarla'),
                'verificar' => $ot->status === 'terminada'
                    ? ['status' => 'verificada', 'verificada_por' => auth()->id(), 'verificada_at' => now(), 'observaciones_verificacion' => $texto('observaciones')]
                    : throw new RuntimeException('Solo se verifica una orden que el contratista reportó terminada'),
                'regresar' => $ot->status === 'terminada'
                    ? ['status' => 'en_proceso', 'avance' => min(99, (int) $ot->avance), 'fecha_terminacion' => null, 'regresos' => (int) $ot->regresos + 1,
                        'observaciones_verificacion' => $texto('observaciones') ?? throw new RuntimeException('Indica qué falta o qué se debe corregir')]
                    : throw new RuntimeException('Solo se regresa una orden terminada'),
                'cancelar' => in_array($ot->status, ['emitida', 'aceptada', 'rechazada', 'en_proceso'], true)
                    ? ['status' => 'cancelada', 'observaciones' => trim(($ot->observaciones ? $ot->observaciones . "\n" : '') . 'Cancelada: ' . ($texto('motivo') ?? 'sin motivo'))]
                    : throw new RuntimeException('La orden ya está ' . $ot->status),
                default => throw new RuntimeException('Acción inválida'),
            };
            if (isset($upd['fecha_terminacion']) && $upd['fecha_terminacion'] > now()->toDateString()) throw new RuntimeException('La fecha de terminación no puede ser futura');
            DB::table('ordenes_trabajo_contratista')->where('id', $id)->update($upd + ['updated_at' => now()]);
            return DB::table('ordenes_trabajo_contratista')->find($id);
        });
    }

    /** Órdenes de un contrato (o de todos los del contratista) con su situación de plazo. */
    public static function lista(?int $subcontratoId, ?int $contratistaId = null): array
    {
        $usuarios = DB::table('users')->pluck('name', 'id');
        $hoy = now()->toDateString();
        return DB::table('ordenes_trabajo_contratista as o')->leftJoin('subcontratos as s', 's.id', '=', 'o.subcontrato_id')
            ->when($subcontratoId, fn ($q) => $q->where('o.subcontrato_id', $subcontratoId))
            ->when($contratistaId, fn ($q) => $q->where('o.contratista_id', $contratistaId))
            ->whereNotNull('o.subcontrato_id')->orderByDesc('o.id')
            ->get(['o.*', 's.folio as contrato'])
            ->map(function ($o) use ($usuarios, $hoy) {
                $o->monto_estimado = $o->monto_estimado !== null ? (float) $o->monto_estimado : null;
                $o->atrasada = $o->fecha_fin && in_array($o->status, ['emitida', 'aceptada', 'en_proceso'], true) && $o->fecha_fin < $hoy;
                $o->a_tiempo = in_array($o->status, ['terminada', 'verificada'], true) && $o->fecha_fin
                    ? $o->fecha_terminacion <= $o->fecha_fin : null;
                $o->emitio = $usuarios[$o->created_by] ?? null;
                $o->verifico = $usuarios[$o->verificada_por] ?? null;
                return (array) $o;
            })->all();
    }

    public static function ot(int $id): object
    {
        $ot = DB::table('ordenes_trabajo_contratista')->where('id', $id)->first();
        if (!$ot || !$ot->subcontrato_id) throw new RuntimeException('Orden de trabajo no encontrada');
        return $ot;
    }

    private static function datos(array $d): array
    {
        $titulo = mb_substr(trim((string) ($d['titulo'] ?? '')), 0, 200);
        if ($titulo === '') throw new RuntimeException('Indica qué trabajo se ordena');
        $prioridad = $d['prioridad'] ?? 'normal';
        if (!in_array($prioridad, self::PRIORIDADES, true)) throw new RuntimeException('Prioridad inválida');
        $ini = ($d['fecha_inicio'] ?? null) ?: null;
        $fin = ($d['fecha_fin'] ?? null) ?: null;
        if ($ini && $fin && $fin < $ini) throw new RuntimeException('La fecha compromiso es anterior al inicio');
        $monto = isset($d['monto_estimado']) && $d['monto_estimado'] !== '' ? round((float) $d['monto_estimado'], 2) : null;
        if ($monto !== null && $monto < 0) throw new RuntimeException('El monto no puede ser negativo');
        return [
            'titulo' => $titulo, 'descripcion' => trim((string) ($d['descripcion'] ?? '')) ?: null,
            'ubicacion' => mb_substr(trim((string) ($d['ubicacion'] ?? '')), 0, 200) ?: null,
            'prioridad' => $prioridad, 'fecha_inicio' => $ini, 'fecha_fin' => $fin, 'monto_estimado' => $monto,
            'observaciones' => trim((string) ($d['observaciones'] ?? '')) ?: null,
        ];
    }

    private static function folioLibre(string $folioContrato, int $n): string
    {
        do {
            $folio = 'OT-' . preg_replace('/^SC-/', '', $folioContrato) . '-' . str_pad((string) $n++, 3, '0', STR_PAD_LEFT);
        } while (DB::table('ordenes_trabajo_contratista')->where('folio', $folio)->exists());
        return $folio;
    }

    /** Días que lleva o llevó de atraso respecto a la fecha compromiso. */
    public static function diasAtraso(object|array $o): int
    {
        $o = (object) $o;
        if (!$o->fecha_fin || in_array($o->status, ['cancelada', 'rechazada'], true)) return 0;
        $hasta = $o->fecha_terminacion ? Carbon::parse($o->fecha_terminacion) : now()->startOfDay();
        return max(0, (int) Carbon::parse($o->fecha_fin)->diffInDays($hasta, false));
    }
}

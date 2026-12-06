<?php

namespace App\Services\Contratistas;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Bitácora del contrato: las notas del residente y del contratista se guardan en la bitácora de obra del
 * proyecto (bitacora_entries, marcadas con el contrato y el contratista), con sus fotos en evidencia_fotografica.
 * Es un registro: las notas no se editan ni se borran; las incidencias y acuerdos se cierran.
 */
class BitacoraContrato
{
    public const TIPOS = ['actividad' => 'Actividad', 'incidencia' => 'Incidencia', 'acuerdo' => 'Acuerdo', 'nota' => 'Nota'];
    public const MAX_FOTOS = 6;

    /** @param UploadedFile[] $fotos */
    public static function registrar(int $subcontratoId, array $d, array $fotos, string $origen = 'erp', ?string $autor = null): int
    {
        $sc = Subcontratos::sc($subcontratoId);
        if (!in_array($sc->estatus, ['vigente', 'terminado'], true)) throw new RuntimeException('La bitácora se lleva sobre contratos vigentes o terminados');
        $codigo = DB::table('proyectos')->where('id', $sc->proyecto_id)->value('codigo');
        if (!$codigo) throw new RuntimeException('El proyecto del contrato no tiene código');
        $tipo = $d['tipo'] ?? 'nota';
        if (!isset(self::TIPOS[$tipo])) throw new RuntimeException('Tipo de nota inválido');
        $titulo = mb_substr(trim((string) ($d['titulo'] ?? '')), 0, 200);
        $desc = trim((string) ($d['descripcion'] ?? ''));
        if ($titulo === '' || $desc === '') throw new RuntimeException('Escribe el título y la descripción');
        $fecha = ($d['fecha'] ?? null) ?: now()->toDateString();
        if ($fecha > now()->toDateString()) throw new RuntimeException('La fecha no puede ser futura');
        $fotos = array_values(array_filter($fotos));
        if (count($fotos) > self::MAX_FOTOS) throw new RuntimeException('Máximo ' . self::MAX_FOTOS . ' fotos por nota');
        foreach ($fotos as $f) {
            if (!$f->isValid() || !str_starts_with((string) $f->getMimeType(), 'image/')) throw new RuntimeException('Solo se adjuntan imágenes');
            if ($f->getSize() > 8 * 1024 * 1024) throw new RuntimeException('Cada foto debe pesar menos de 8 MB');
        }
        $autor = $autor ?: (auth()->user()->name ?? 'Sistema');
        $texto = fn ($k) => mb_substr(trim((string) ($d[$k] ?? '')), 0, 250) ?: null;

        $guardadas = [];
        try {
            return DB::transaction(function () use ($sc, $codigo, $tipo, $titulo, $desc, $fecha, $d, $fotos, $origen, $autor, $texto, &$guardadas) {
                $id = DB::table('bitacora_entries')->insertGetId([
                    'proyecto_id' => $codigo, 'subcontrato_id' => $sc->id, 'contratista_id' => $sc->contratista_id, 'origen' => $origen,
                    'tipo' => $tipo, 'titulo' => $titulo, 'descripcion' => $desc, 'fecha' => $fecha,
                    'hora' => preg_match('/^\d{2}:\d{2}/', (string) ($d['hora'] ?? '')) ? substr($d['hora'], 0, 5) : now()->format('H:i'),
                    'responsable' => mb_substr($autor, 0, 250), 'responsable_id' => $origen === 'erp' ? auth()->id() : null,
                    'personal' => $texto('personal'), 'maquinaria' => $texto('maquinaria'), 'materiales' => $texto('materiales'),
                    'estado' => in_array($tipo, ['incidencia', 'acuerdo'], true) ? 'pendiente' : 'completado',
                    'created_by' => $origen === 'erp' ? auth()->id() : null, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ($fotos as $f) {
                    $ruta = $f->store('evidencias/' . date('Y/m/d'), 'public');
                    $guardadas[] = $ruta;
                    DB::table('evidencia_fotografica')->insert([
                        'bitacora_entry_id' => $id, 'ruta' => $ruta, 'nombre_original' => mb_substr($f->getClientOriginalName(), 0, 250),
                        'mime_type' => $f->getMimeType(), 'size' => $f->getSize(), 'descripcion' => "Contrato {$sc->folio}",
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                return $id;
            });
        } catch (\Throwable $e) {
            foreach ($guardadas as $r) Storage::disk('public')->delete($r);
            throw $e;
        }
    }

    /** Cierra (o reabre) una incidencia o acuerdo con la nota de cómo se resolvió. */
    public static function cambiarEstado(int $entryId, string $estado, ?string $nota = null): void
    {
        if (!in_array($estado, ['pendiente', 'en_proceso', 'completado', 'cerrado'], true)) throw new RuntimeException('Estado inválido');
        $e = DB::table('bitacora_entries')->where('id', $entryId)->whereNotNull('subcontrato_id')->whereNull('deleted_at')->first();
        if (!$e) throw new RuntimeException('Nota no encontrada');
        $desc = $e->descripcion;
        if (trim((string) $nota) !== '') {
            $desc .= "\n\n[" . now()->format('d/m/Y H:i') . ' · ' . (auth()->user()->name ?? '') . " · {$estado}] " . trim($nota);
        }
        DB::table('bitacora_entries')->where('id', $e->id)->update(['estado' => $estado, 'descripcion' => $desc, 'updated_at' => now()]);
    }

    public static function lista(int $subcontratoId, int $limite = 300): array
    {
        $entradas = DB::table('bitacora_entries')->where('subcontrato_id', $subcontratoId)->whereNull('deleted_at')
            ->orderByDesc('fecha')->orderByDesc('hora')->orderByDesc('id')->limit($limite)
            ->get(['id', 'tipo', 'titulo', 'descripcion', 'fecha', 'hora', 'responsable', 'personal', 'maquinaria', 'materiales', 'estado', 'origen', 'created_at']);
        $fotos = DB::table('evidencia_fotografica')->whereIn('bitacora_entry_id', $entradas->pluck('id')->all() ?: [0])->orderBy('id')
            ->get(['id', 'bitacora_entry_id', 'ruta', 'nombre_original'])->groupBy('bitacora_entry_id');
        return $entradas->map(fn ($e) => array_merge((array) $e, [
            'hora' => substr((string) $e->hora, 0, 5),
            'fotos' => ($fotos[$e->id] ?? collect())->map(fn ($f) => ['id' => $f->id, 'nombre' => $f->nombre_original, 'url' => Storage::disk('public')->url($f->ruta)])->values()->all(),
        ]))->all();
    }
}

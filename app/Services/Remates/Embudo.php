<?php

namespace App\Services\Remates;

use App\Models\Inmueble;
use App\Models\InmuebleArchivo;
use App\Models\Proyecto;
use App\Models\Remate;
use App\Services\Notificaciones\Notificador;
use App\Services\Inmuebles\Costeo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Movimientos del embudo de remates y su efecto en el resto del ERP:
 *  - al adquirirse crea el proyecto de remodelación (modalidad remodelacion_remate, unidad REMATE) y el
 *    inmueble con el precio de adjudicación como costo de adquisición; los archivos pasan al inmueble;
 *  - de ahí en adelante la etapa y el estatus del inmueble se mantienen iguales en ambos sentidos.
 */
class Embudo
{
    private const LOCK_PROYECTO = 740001;   // mismo bloqueo que el alta de proyectos
    private const LOCK_INMUEBLE = 740002;   // mismo bloqueo que el alta de inmuebles

    /** Inmueble → etapa que le corresponde al remate. */
    private const DESDE_INMUEBLE = [
        'en_obra' => 'remodelacion', 'disponible' => 'en_venta', 'apartado' => 'en_venta',
        'vendido' => 'vendida', 'escriturado' => 'vendida', 'entregado' => 'vendida',
        'en_renta' => 'en_renta', 'rentado' => 'en_renta',
    ];

    public static function mover(Remate $r, string $nueva, array $d = []): Remate
    {
        $etapas = Remate::ETAPAS;
        if (!isset($etapas[$nueva])) throw ValidationException::withMessages(['etapa' => 'Etapa no válida.']);
        if ($nueva === $r->etapa) throw ValidationException::withMessages(['etapa' => 'El remate ya está en esa etapa.']);
        $de = $r->etapa;
        $tieneInmueble = (bool) $r->inmueble_id;

        if ($tieneInmueble && $nueva !== 'en_renta' && $r->inmueble?->estatus === 'rentado') {
            throw ValidationException::withMessages(['etapa' => 'La casa está rentada: termina el arrendamiento antes de moverla a ' . $etapas[$nueva]['nombre'] . '.']);
        }
        if ($tieneInmueble && in_array($nueva, ['en_venta', 'vendida', 'en_renta'], true)
            && ($venta = \App\Models\VentaInmueble::where('inmueble_id', $r->inmueble_id)->whereIn('estatus', \App\Services\Ventas\Operacion::activas())->first())) {
            throw ValidationException::withMessages(['etapa' => "La casa tiene la venta {$venta->folio}: el avance de la venta se lleva desde Ventas."]);
        }
        if ($nueva === 'descartada') {
            if ($tieneInmueble) throw ValidationException::withMessages(['etapa' => 'Ya se adquirió: no se puede descartar. Si se vende, muévela a Vendida.']);
            if (blank($d['motivo_descarte'] ?? null)) throw ValidationException::withMessages(['motivo_descarte' => 'Escribe por qué se descarta.']);
        }
        if ($tieneInmueble && !$etapas[$nueva]['adquirida'] && $nueva !== 'descartada') {
            throw ValidationException::withMessages(['etapa' => 'Ya se adquirió y tiene inmueble: no puede regresar a ' . $etapas[$nueva]['nombre'] . '.']);
        }
        if ($etapas[$nueva]['adquirida'] && !$tieneInmueble) {
            if (!(($d['monto_adjudicacion'] ?? $r->monto_adjudicacion) > 0)) {
                throw ValidationException::withMessages(['monto_adjudicacion' => 'Captura el monto en que se adquirió.']);
            }
            if (blank($d['fecha_adjudicacion'] ?? $r->fecha_adjudicacion)) {
                throw ValidationException::withMessages(['fecha_adjudicacion' => 'Captura la fecha de adjudicación o compra.']);
            }
        }
        if ($nueva === 'vendida' && !(($d['precio_venta'] ?? $r->inmueble?->precio_venta) > 0)) {
            throw ValidationException::withMessages(['precio_venta' => 'Captura el precio de venta.']);
        }

        DB::transaction(function () use ($r, $nueva, $de, $d, $tieneInmueble) {
            $cambios = ['etapa' => $nueva, 'etapa_desde' => now(), 'updated_by' => auth()->id()];
            if ($nueva === 'descartada') $cambios['motivo_descarte'] = $d['motivo_descarte'];
            if ($de === 'descartada') $cambios['motivo_descarte'] = null;
            foreach (['monto_adjudicacion', 'fecha_adjudicacion', 'oferta_presentada'] as $k) {
                if (!blank($d[$k] ?? null)) $cambios[$k] = $d[$k];
            }
            $r->update($cambios);

            if (Remate::ETAPAS[$nueva]['adquirida'] && !$tieneInmueble) self::adquirir($r);
            if ($r->inmueble_id) self::alinearInmueble($r->fresh('inmueble'), $nueva, $d['precio_venta'] ?? null);

            $r->registrar('etapa', $d['comentario'] ?? ($nueva === 'descartada' ? $d['motivo_descarte'] : null), $de, $nueva);
        });
        $r->refresh();

        if (Remate::ETAPAS[$nueva]['adquirida'] && !$tieneInmueble) {
            Notificador::disparar('remate.adquirido', [
                'vars' => ['folio' => $r->folio, 'titulo' => $r->titulo, 'monto' => Notificador::dinero($r->monto_adjudicacion),
                    'proyecto' => $r->proyecto?->codigo ?? '—'],
                'url' => "/remates/{$r->id}", 'involucrados' => [$r->responsable_id, $r->created_by],
            ]);
        }
        if ($nueva === 'vendida' && $r->inmueble) {
            $c = Costeo::uno($r->inmueble);
            Notificador::disparar('remate.vendido', [
                'vars' => ['folio' => $r->folio, 'titulo' => $r->titulo, 'precio' => Notificador::dinero($c['precio']),
                    'utilidad' => Notificador::dinero($c['utilidad']), 'margen' => ($c['margen'] ?? 0) . '%'],
                'url' => "/remates/{$r->id}", 'involucrados' => [$r->responsable_id, $r->created_by],
            ]);
        }
        return $r;
    }

    /** Crea el proyecto de remodelación y el inmueble del remate recién adquirido. */
    private static function adquirir(Remate $r): void
    {
        DB::select('select pg_advisory_xact_lock(?)', [self::LOCK_PROYECTO]);
        $prefijo = 'PRO-' . now()->year . '-';
        $max = Proyecto::withTrashed()->where('codigo', 'like', $prefijo . '%')->pluck('codigo')
            ->map(fn ($c) => preg_match('/^\d+$/', substr($c, strlen($prefijo))) ? (int) substr($c, strlen($prefijo)) : 0)->max() ?? 0;
        $empresa = DB::table('company_info')->first(['razon_social', 'rfc']);
        $fecha = $r->fecha_adjudicacion ?? now();

        $proyecto = Proyecto::create([
            'codigo' => $prefijo . str_pad($max + 1, 3, '0', STR_PAD_LEFT),
            'nombre' => 'Remodelación ' . $r->titulo,
            'modalidad' => 'remodelacion_remate', 'tipo_proyecto' => 'remodelacion', 'prioridad' => 'media',
            'unidad_negocio_id' => DB::table('cat_unidades_negocio')->where('clave', 'REMATE')->value('cat_unidad_negocio_id'),
            'ubicacion' => $r->direccion() ?: $r->municipio,
            'fecha_inicio' => $fecha, 'fecha_fin' => \Carbon\Carbon::parse($fecha)->addMonths(max(1, (int) $r->meses_estimados)),
            'estado' => 'en_curso', 'status' => 'activo', 'moneda' => 'MXN', 'tipo_cambio' => 1,
            'cliente_nombre' => $empresa->razon_social ?? 'Empresa', 'cliente_rfc' => $empresa->rfc ?? null,
            'presupuesto_total' => $r->costo_remodelacion_estimado ?: 0,
            'responsable_id' => $r->responsable_id,
            'created_by' => auth()->id() ?? $r->created_by,
            'descripcion' => "Remodelación del remate {$r->folio}." . (str_contains((string) $r->notas, '[DEMO-INMOBILIARIO]') ? ' [DEMO-INMOBILIARIO]' : ''),
        ]);

        DB::select('select pg_advisory_xact_lock(?)', [self::LOCK_INMUEBLE]);
        $pre = 'REM-' . now()->year . '-';
        $n = Inmueble::withTrashed()->where('clave', 'like', $pre . '%')->pluck('clave')->map(fn ($c) => (int) substr($c, strlen($pre)))->max() ?? 0;
        $inm = Inmueble::create([
            'proyecto_id' => $proyecto->id, 'clave' => $pre . str_pad($n + 1, 3, '0', STR_PAD_LEFT),
            'nombre' => $r->titulo, 'tipo' => array_key_exists($r->tipo_inmueble, Inmueble::TIPOS) ? $r->tipo_inmueble : 'casa',
            'origen' => 'remate', 'estatus' => 'adquisicion',
            'calle' => $r->calle, 'num_exterior' => $r->num_exterior, 'num_interior' => $r->num_interior, 'colonia' => $r->colonia,
            'municipio' => $r->municipio, 'estado' => $r->estado, 'codigo_postal' => $r->codigo_postal,
            'm2_terreno' => $r->m2_terreno, 'm2_construccion' => $r->m2_construccion, 'recamaras' => $r->recamaras, 'banos' => $r->banos,
            'costo_adquisicion' => $r->monto_adjudicacion, 'fecha_adquisicion' => $fecha,
            'valor_avaluo' => $r->valor_avaluo, 'precio_lista' => $r->valor_mercado,
            'descripcion' => (Remate::ORIGENES[$r->origen_remate] ?? 'Remate') . " · {$r->folio}",
            'responsable_id' => $r->responsable_id, 'created_by' => auth()->id(),
        ]);
        $inm->registrar('creado', "Adquirido en el remate {$r->folio}.", null, 'adquisicion');

        // Archivos del análisis (fotos, avalúo, expediente) pasan al inmueble como copia
        $tipos = ['foto' => 'foto', 'avaluo' => 'avaluo', 'expediente' => 'legal', 'gravamen' => 'legal', 'legal' => 'legal'];
        foreach ($r->archivos as $a) {
            if (!Storage::disk('public')->exists($a->ruta)) continue;
            $destino = "inmuebles/{$inm->id}/" . basename($a->ruta);
            Storage::disk('public')->copy($a->ruta, $destino);
            InmuebleArchivo::create(['inmueble_id' => $inm->id, 'tipo' => $tipos[$a->tipo] ?? 'otro', 'nombre_original' => $a->nombre_original,
                'ruta' => $destino, 'mime_type' => $a->mime_type, 'tamano' => $a->tamano, 'created_by' => auth()->id()]);
        }

        $r->update(['inmueble_id' => $inm->id, 'proyecto_id' => $proyecto->id]);
        $r->registrar('adquirida', "Se creó el proyecto {$proyecto->codigo} y el inmueble {$inm->clave}.");
    }

    /** Pone el inmueble en el estatus de la etapa (sin pisar un apartado o una escrituración). */
    private static function alinearInmueble(Remate $r, string $etapa, $precioVenta): void
    {
        $inm = $r->inmueble;
        $objetivo = Remate::ETAPAS[$etapa]['inmueble'];
        if (!$inm || !$objetivo) return;
        if ($etapa === 'en_venta' && $inm->estatus === 'apartado') return;
        if ($etapa === 'en_renta') {
            if (($inm->destino ?: 'venta') === 'venta') $inm->update(['destino' => 'renta']);   // se conserva para rentar
            if ($inm->estatus === 'rentado') return;
        } elseif (($inm->destino ?? 'venta') === 'renta') {
            $inm->update(['destino' => 'ambos']);   // regresa al ciclo de venta sin perder los datos de renta
        }
        if ($etapa === 'vendida' && (Inmueble::ESTATUS[$inm->estatus]['vende'] ?? false)) {
            if ($precioVenta > 0 && (float) $precioVenta !== (float) $inm->precio_venta) $inm->update(['precio_venta' => $precioVenta]);
            return;
        }
        if ($inm->estatus === $objetivo) return;

        $de = $inm->estatus;
        $cambios = ['estatus' => $objetivo, 'updated_by' => auth()->id()];
        if ($etapa === 'vendida') $cambios['precio_venta'] = $precioVenta ?: $inm->precio_venta;
        $inm->update($cambios);
        $inm->registrar('estatus', "Desde el remate {$r->folio}: " . Remate::ETAPAS[$etapa]['nombre'] . '.', $de, $objetivo);
    }

    /** Cuando el estatus se cambia desde la ficha del inmueble, el remate sigue al inmueble. */
    public static function desdeInmueble(Inmueble $inm): void
    {
        $r = Remate::where('inmueble_id', $inm->id)->first();
        if (!$r) return;
        $etapa = self::DESDE_INMUEBLE[$inm->estatus] ?? ($inm->estatus === 'adquisicion' && !in_array($r->etapa, ['adquirida', 'posesion'], true) ? 'posesion' : null);
        if (!$etapa || $etapa === $r->etapa) return;
        $de = $r->etapa;
        $r->update(['etapa' => $etapa, 'etapa_desde' => now(), 'updated_by' => auth()->id()]);
        $r->registrar('etapa', "Desde el inmueble {$inm->clave}: " . (Inmueble::ESTATUS[$inm->estatus]['nombre'] ?? $inm->estatus) . '.', $de, $etapa);
    }
}

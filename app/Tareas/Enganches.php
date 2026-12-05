<?php

namespace App\Tareas;

use App\Models\ProgramacionPago;
use App\Models\Proyecto;
use App\Models\ProyectoDocumento;
use App\Models\ProyectoPartida;
use App\Models\RequisicionActivo;
use App\Models\RemateChecklist;
use App\Models\Remate;
use App\Models\RequisicionMaterial;
use App\Models\DesarrolloTramite;
use App\Models\ObraAvance;
use App\Models\VentaCobro;
use App\Models\VentaDocumento;
use App\Models\VentaInmueble;
use App\Models\VentaPlanPago;
use App\Services\Tareas\Tareas;

/**
 * Cuándo revisar las tareas automáticas:
 *  - al guardar/borrar los modelos que las originan (Requisicion lo hace en su propio booted());
 *  - al terminar cualquier petición que modifica datos en Compras, Almacén o Tesorería, porque
 *    algunas pantallas actualizan con DB::table() y no disparan eventos de modelo;
 *  - cada hora por el programador (tareas:sincronizar), para lo que depende de la fecha.
 */
class Enganches
{
    private const PREFIJOS = ['compras', 'almacen', 'admin', 'tesoreria', 'cuentas', 'proyectos'];

    public static function registrar(): void
    {
        $material = fn () => Tareas::sincronizarLuego(['almacen.autorizar_material', 'almacen.surtir_material']);
        RequisicionMaterial::saved($material);
        RequisicionMaterial::deleted($material);

        $equipo = fn () => Tareas::sincronizarLuego(['almacen.autorizar_equipo', 'almacen.entregar_equipo', 'almacen.recuperar_equipo']);
        RequisicionActivo::saved($equipo);
        RequisicionActivo::deleted($equipo);

        $pagos = fn () => Tareas::sincronizarLuego('tesoreria.aplicar_pago');
        ProgramacionPago::saved($pagos);
        ProgramacionPago::deleted($pagos);

        // Proyectos: el presupuesto se captura por /api/proyectos/… (fuera de los prefijos de abajo)
        $proyectos = fn () => Tareas::sincronizarLuego('proyectos.*');
        Proyecto::saved($proyectos);
        Proyecto::deleted($proyectos);
        ProyectoPartida::saved($proyectos);
        ProyectoPartida::deleted($proyectos);
        ProyectoDocumento::saved($proyectos);
        ProyectoDocumento::deleted($proyectos);

        $remates = fn () => Tareas::sincronizarLuego('remates.*');
        Remate::saved($remates);
        Remate::deleted($remates);
        RemateChecklist::saved($remates);
        RemateChecklist::deleted($remates);

        $ventas = fn () => Tareas::sincronizarLuego('ventas_inm.*');
        foreach ([VentaInmueble::class, VentaCobro::class, VentaPlanPago::class, VentaDocumento::class] as $m) {
            $m::saved($ventas);
            $m::deleted($ventas);
        }

        $desarrollos = fn () => Tareas::sincronizarLuego('desarrollos.*');
        foreach ([DesarrolloTramite::class, ObraAvance::class] as $m) {
            $m::saved($desarrollos);
            $m::deleted($desarrollos);
        }

        if (app()->runningInConsole()) return;
        app()->booted(function () {
            $req = request();
            if (in_array($req->method(), ['GET', 'HEAD', 'OPTIONS'], true)) return;
            if (in_array(explode('/', trim($req->path(), '/'))[0] ?? '', self::PREFIJOS, true)) {
                Tareas::sincronizarLuego();
            }
        });
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Facturacion\Factura;
use App\Services\Cfdi\Motor;
use Illuminate\Console\Command;

/**
 * Alinea las facturas con el SAT: resuelve las cancelaciones en proceso (aceptadas, rechazadas o por plazo vencido)
 * y detecta facturas recientes que se hayan cancelado fuera del ERP.
 */
class SincronizarEstatusFacturas extends Command
{
    protected $signature = 'facturas:sincronizar-estatus {--dias=30}';
    protected $description = 'Consulta el estatus SAT de facturas recientes y de cancelaciones en proceso, y actualiza la BD';

    public function handle()
    {
        $dias = (int) $this->option('dias');
        $facturas = Factura::where('estatus', Motor::TIMBRADA)
            ->whereNull('deleted_at')
            ->where(function ($q) use ($dias) {
                $q->whereHas('cfdi', fn ($c) => $c->where('cancelacion_estatus', 'En proceso'))
                  ->orWhere('updated_at', '>=', now()->subDays($dias));
            })
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();

        $this->info("Revisando {$facturas->count()} facturas...");
        $cambios = 0;
        $errores = 0;
        foreach ($facturas as $factura) {
            $r = Motor::consultar($factura);
            if (!$r['success']) {
                $errores++;
                $this->error("  #{$factura->factura_id}: {$r['error']}");
            } elseif ($r['accion']) {
                $cambios++;
                $this->line("  #{$factura->factura_id} → {$r['accion']}");
            }
        }

        $this->info("Listo. Cambios: {$cambios}. Errores: {$errores}.");
        return 0;
    }
}

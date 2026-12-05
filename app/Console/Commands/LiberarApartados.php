<?php

namespace App\Console\Commands;

use App\Services\Ventas\Operacion;
use Illuminate\Console\Command;

/** Cancela los apartados de inmuebles vencidos sin contrato y libera el inmueble (diario). */
class LiberarApartados extends Command
{
    protected $signature = 'inmuebles:apartados';
    protected $description = 'Libera los inmuebles con apartado vencido sin contrato firmado';

    public function handle(): int
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('inm_ventas')) return self::SUCCESS;
        $n = Operacion::liberarVencidos();
        $this->info("Apartados vencidos liberados: $n");
        return self::SUCCESS;
    }
}

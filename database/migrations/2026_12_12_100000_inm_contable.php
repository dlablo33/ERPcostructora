<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5 inmobiliaria: detalle de lo contabilizado en cada cierre inmobiliario (por proyecto, clave y cuenta),
 * para que el siguiente cierre registre solo la diferencia. La póliza en sí va en polizas_contables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inm_contable', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('poliza_contable_id')->index();
            $t->unsignedBigInteger('proyecto_id')->index();
            $t->string('periodo', 7);
            $t->string('clave', 60);
            $t->string('cuenta', 30);
            $t->string('concepto', 200)->nullable();
            $t->decimal('monto', 15, 2);
            $t->timestamp('created_at')->nullable();
            $t->index(['proyecto_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inm_contable');
    }
};

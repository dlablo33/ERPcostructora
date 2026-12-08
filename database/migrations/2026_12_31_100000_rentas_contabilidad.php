<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rentas, fase 4: contabilidad del arrendamiento. Detalle de lo contabilizado en cada cierre mensual de rentas
 * (por clave), para que el siguiente registre solo la diferencia; y el porcentaje del costo del inmueble que es
 * terreno (no se deprecia).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renta_contable', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('poliza_contable_id')->index();
            $t->unsignedBigInteger('inmueble_id')->nullable()->index();
            $t->unsignedBigInteger('arrendamiento_id')->nullable()->index();
            $t->string('periodo', 7);
            $t->string('clave', 80)->index();
            $t->string('cuenta', 30);
            $t->string('concepto', 200)->nullable();
            $t->decimal('monto', 15, 2);
            $t->timestamp('created_at')->nullable();
        });
        Schema::table('inmuebles', function (Blueprint $t) {
            if (!Schema::hasColumn('inmuebles', 'terreno_pct')) $t->decimal('terreno_pct', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renta_contable');
        Schema::table('inmuebles', function (Blueprint $t) {
            if (Schema::hasColumn('inmuebles', 'terreno_pct')) $t->dropColumn('terreno_pct');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rentas, fase 0: el inmueble declara su destino (venta, renta o ambos), su uso para el arrendamiento
 * (habitacional exento de IVA / comercial gravado) y la renta de lista. Aditivo: todo lo actual queda en 'venta'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inmuebles', function (Blueprint $t) {
            if (!Schema::hasColumn('inmuebles', 'destino')) $t->string('destino', 10)->default('venta')->index();
            if (!Schema::hasColumn('inmuebles', 'uso_renta')) $t->string('uso_renta', 15)->nullable();
            if (!Schema::hasColumn('inmuebles', 'renta_lista')) $t->decimal('renta_lista', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inmuebles', function (Blueprint $t) {
            $t->dropColumn(['destino', 'uso_renta', 'renta_lista']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('costos_directos', function (Blueprint $table) {
            if (!Schema::hasColumn('costos_directos', 'forma_pago')) {
                $table->string('forma_pago', 50)
                      ->nullable()
                      ->after('estatus_pago')
                      ->comment('efectivo, transferencia, cheque, tarjeta, credito');
            }

            if (!Schema::hasColumn('costos_directos', 'referencia_pago')) {
                $table->string('referencia_pago', 100)
                      ->nullable()
                      ->after('forma_pago')
                      ->comment('Folio / número de operación');
            }
        });
    }

    public function down(): void
    {
        Schema::table('costos_directos', function (Blueprint $table) {
            if (Schema::hasColumn('costos_directos', 'forma_pago')) {
                $table->dropColumn('forma_pago');
            }
            if (Schema::hasColumn('costos_directos', 'referencia_pago')) {
                $table->dropColumn('referencia_pago');
            }
        });
    }
};
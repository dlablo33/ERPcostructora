<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisiciones', function (Blueprint $table) {
            $table->foreignId('partida_id')->nullable()->constrained('proyecto_partidas')->restrictOnDelete();
            $table->decimal('importe_comprometido', 14, 2)->nullable();
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->foreignId('requisicion_id')->nullable()->constrained('requisiciones')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('facturas', fn (Blueprint $table) => $table->dropConstrainedForeignId('requisicion_id'));
        Schema::table('requisiciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partida_id');
            $table->dropColumn('importe_comprometido');
        });
    }
};

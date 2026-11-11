<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cat_tipos_incidencias', function (Blueprint $table) {
            if (!Schema::hasColumn('cat_tipos_incidencias', 'requiere_comprobante')) {
                $table->boolean('requiere_comprobante')->default(false)->after('descripcion');
            }
            if (!Schema::hasColumn('cat_tipos_incidencias', 'dias_maximos')) {
                $table->integer('dias_maximos')->nullable()->after('requiere_comprobante');
            }
            if (!Schema::hasColumn('cat_tipos_incidencias', 'activo')) {
                $table->boolean('activo')->default(true)->after('dias_maximos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cat_tipos_incidencias', function (Blueprint $table) {
            $table->dropColumn(['requiere_comprobante', 'dias_maximos']);
        });
    }
};
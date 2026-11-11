<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mantenimientos_activos', function (Blueprint $table) {
            if (!Schema::hasColumn('mantenimientos_activos', 'proyecto_id')) {
                $table->unsignedBigInteger('proyecto_id')->nullable();
                $table->foreign('proyecto_id')->references('id')->on('proyectos')->nullOnDelete();
            }
            if (!Schema::hasColumn('mantenimientos_activos', 'fecha_fin_estimada')) {
                $table->date('fecha_fin_estimada')->nullable();
            }
            if (!Schema::hasColumn('mantenimientos_activos', 'prioridad')) {
                $table->string('prioridad', 20)->default('media');
            }
            if (!Schema::hasColumn('mantenimientos_activos', 'responsable_asignado')) {
                $table->string('responsable_asignado', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('mantenimientos_activos', function (Blueprint $table) {
            if (Schema::hasColumn('mantenimientos_activos', 'proyecto_id')) {
                $table->dropForeign(['proyecto_id']);
                $table->dropColumn('proyecto_id');
            }
            foreach (['fecha_fin_estimada', 'prioridad', 'responsable_asignado'] as $col) {
                if (Schema::hasColumn('mantenimientos_activos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
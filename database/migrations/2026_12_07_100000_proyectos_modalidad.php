<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 0 inmobiliaria: modalidad del proyecto (obra para cliente, desarrollo propio, remodelación de
 * remate) y unidades de negocio para separar los resultados. Solo agrega: lo existente queda como
 * "obra_terceros", igual que hoy.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('proyectos', 'modalidad')) {
            Schema::table('proyectos', function (Blueprint $t) {
                $t->string('modalidad', 30)->default('obra_terceros')->index();
            });
        }

        foreach ([['DESINM', 'Desarrollos inmobiliarios'], ['REMATE', 'Remates']] as [$clave, $nombre]) {
            if (!DB::table('cat_unidades_negocio')->where('clave', $clave)->exists()) {
                DB::table('cat_unidades_negocio')->insert([
                    'clave' => $clave, 'descripcion' => $nombre, 'activo' => true, 'borrado_logico' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proyectos', 'modalidad')) {
            Schema::table('proyectos', fn (Blueprint $t) => $t->dropColumn('modalidad'));
        }
    }
};

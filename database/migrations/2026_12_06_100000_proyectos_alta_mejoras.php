<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Alta de proyectos: el equipo se liga a usuarios del sistema y los borradores pueden guardarse incompletos. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('proyecto_equipo', 'user_id')) {
            Schema::table('proyecto_equipo', function (Blueprint $t) {
                $t->unsignedBigInteger('user_id')->nullable()->after('proyecto_id')->index();
            });
        }
        DB::statement("ALTER TABLE proyecto_equipo ALTER COLUMN departamento DROP NOT NULL");

        // Un borrador se guarda con lo que se haya capturado: estos datos se exigen al activar el proyecto
        foreach (['tipo_proyecto', 'ubicacion', 'fecha_inicio', 'fecha_fin', 'cliente_nombre', 'cliente_rfc', 'numero_contrato'] as $c) {
            DB::statement("ALTER TABLE proyectos ALTER COLUMN $c DROP NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proyecto_equipo', 'user_id')) {
            Schema::table('proyecto_equipo', fn (Blueprint $t) => $t->dropColumn('user_id'));
        }
    }
};

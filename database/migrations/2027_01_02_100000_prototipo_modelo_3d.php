<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vista 3D: modelo GLB opcional por prototipo de vivienda (lo muestran la ficha del inmueble y la vista 3D del
 * desarrollo en lugar del plano tipo generado) y su giro para que el frente quede hacia la calle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inm_prototipos', function (Blueprint $t) {
            if (!Schema::hasColumn('inm_prototipos', 'modelo_ruta')) $t->string('modelo_ruta', 255)->nullable();
            if (!Schema::hasColumn('inm_prototipos', 'modelo_nombre')) $t->string('modelo_nombre', 255)->nullable();
            if (!Schema::hasColumn('inm_prototipos', 'modelo_giro')) $t->smallInteger('modelo_giro')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('inm_prototipos', function (Blueprint $t) {
            $t->dropColumn(['modelo_ruta', 'modelo_nombre', 'modelo_giro']);
        });
    }
};

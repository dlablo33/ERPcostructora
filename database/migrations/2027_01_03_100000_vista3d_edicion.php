<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vista 3D editable: distribución de la casa (paredes y cuartos, en proporciones) por inmueble o para todo su
 * prototipo, y acomodo de las manzanas (posición y giro) por desarrollo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inmuebles', function (Blueprint $t) {
            if (!Schema::hasColumn('inmuebles', 'plano_3d')) $t->json('plano_3d')->nullable();
        });
        Schema::table('inm_prototipos', function (Blueprint $t) {
            if (!Schema::hasColumn('inm_prototipos', 'plano_3d')) $t->json('plano_3d')->nullable();
        });
        Schema::table('desarrollos', function (Blueprint $t) {
            if (!Schema::hasColumn('desarrollos', 'acomodo_3d')) $t->json('acomodo_3d')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inmuebles', fn (Blueprint $t) => $t->dropColumn('plano_3d'));
        Schema::table('inm_prototipos', fn (Blueprint $t) => $t->dropColumn('plano_3d'));
        Schema::table('desarrollos', fn (Blueprint $t) => $t->dropColumn('acomodo_3d'));
    }
};

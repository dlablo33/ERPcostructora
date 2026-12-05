<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_presupuesto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->unsignedBigInteger('grupo_padre_id')->default(0);
            $table->string('tipo', 12);
            $table->string('nombre', 100);
            $table->unique(['proyecto_id', 'grupo_padre_id', 'tipo', 'nombre'], 'grupos_presupuesto_ruta_unique');
        });

        Schema::table('proyecto_partidas', function (Blueprint $table) {
            $table->foreignId('grupo_presupuesto_id')->nullable()->constrained('grupos_presupuesto')->nullOnDelete();
        });

        DB::table('proyecto_partidas')->select('proyecto_id', 'seccion')
            ->whereNotNull('seccion')->where('seccion', '<>', '')
            ->distinct()->orderBy('proyecto_id')->orderBy('seccion')
            ->chunk(500, function ($secciones) {
                foreach ($secciones as $seccion) {
                    $grupo = DB::table('grupos_presupuesto')->insertGetId([
                        'proyecto_id' => $seccion->proyecto_id,
                        'grupo_padre_id' => 0,
                        'tipo' => 'partida',
                        'nombre' => $seccion->seccion,
                    ]);
                    DB::table('proyecto_partidas')->where('proyecto_id', $seccion->proyecto_id)
                        ->where('seccion', $seccion->seccion)->update(['grupo_presupuesto_id' => $grupo]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('proyecto_partidas', fn (Blueprint $table) => $table->dropConstrainedForeignId('grupo_presupuesto_id'));
        Schema::dropIfExists('grupos_presupuesto');
    }
};

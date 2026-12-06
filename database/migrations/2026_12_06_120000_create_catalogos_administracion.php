<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bitacora_incidencias DROP CONSTRAINT IF EXISTS bitacora_incidencias_tipo_incidencia_check');
        }
        Schema::table('bitacora_incidencias', function (Blueprint $table) {
            $table->string('tipo_incidencia', 50)->change();
        });

        Schema::create('catalogos_administracion', function (Blueprint $table) {
            $table->id();
            $table->string('grupo', 30);
            $table->string('clave', 50);
            $table->string('nombre', 100);
            $table->unsignedSmallInteger('intervalo')->nullable();
            $table->string('unidad', 5)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['grupo', 'clave']);
        });

        $grupos = [
            'periodicidad' => [
                'Semanal' => [7, 'dias'], 'Quincenal' => [15, 'dias'],
                'Mensual' => [1, 'meses'], 'Bimestral' => [2, 'meses'],
                'Trimestral' => [3, 'meses'], 'Semestral' => [6, 'meses'], 'Anual' => [12, 'meses'],
            ],
            'flujo' => ['CFD-001' => 'Operación', 'CFD-002' => 'Inversión', 'CFD-003' => 'Financiamiento'],
            'incidencia' => [
                'mecanica' => 'Mecánica', 'personal' => 'Personal', 'material' => 'Material',
                'seguridad' => 'Seguridad', 'clima' => 'Clima', 'otros' => 'Otros',
            ],
        ];

        foreach ($grupos as $grupo => $opciones) {
            foreach ($opciones as $clave => $valor) {
                DB::table('catalogos_administracion')->insert([
                    'grupo' => $grupo, 'clave' => $clave,
                    'nombre' => is_array($valor) ? $clave : $valor,
                    'intervalo' => is_array($valor) ? $valor[0] : null,
                    'unidad' => is_array($valor) ? $valor[1] : null,
                    'activo' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (DB::table('bitacora_incidencias')->whereNotIn('tipo_incidencia', [
            'mecanica', 'personal', 'material', 'seguridad', 'clima', 'otros',
        ])->exists()) {
            throw new \RuntimeException('Hay incidencias con tipos nuevos. Conserva la migración para preservar sus datos.');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE bitacora_incidencias ADD CONSTRAINT bitacora_incidencias_tipo_incidencia_check CHECK (tipo_incidencia IN ('mecanica', 'personal', 'material', 'seguridad', 'clima', 'otros'))");
        } else {
            Schema::table('bitacora_incidencias', function (Blueprint $table) {
                $table->enum('tipo_incidencia', ['mecanica', 'personal', 'material', 'seguridad', 'clima', 'otros'])->change();
            });
        }
        Schema::dropIfExists('catalogos_administracion');
    }
};

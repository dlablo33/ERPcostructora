<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedientes', function (Blueprint $table) {
            $table->id('expediente_id');

            // Relación con empleado
            $table->unsignedBigInteger('plantilla_id');

            // FK al catálogo
            $table->unsignedBigInteger('cat_tipo_expediente_id');

            $table->date('fecha_expediente');
            $table->text('descripcion');

            // Estatus del expediente
            $table->enum('estatus', ['Pendiente', 'Aprobada', 'Rechazada', 'Resuelta'])
                  ->default('Pendiente');

            // Autorización
            $table->unsignedBigInteger('autorizador_id')->nullable();
            $table->date('fecha_autorizacion')->nullable();

            // Resolución
            $table->text('comentarios_resolucion')->nullable();
            $table->date('fecha_resolucion')->nullable();

            $table->timestamps();

            $table->foreign('cat_tipo_expediente_id')
                  ->references('cat_tipo_expediente_id')
                  ->on('cat_tipos_expedientes')
                  ->restrictOnDelete();

            $table->index('estatus');
            $table->index('fecha_expediente');
            $table->index('plantilla_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedientes');
    }
};
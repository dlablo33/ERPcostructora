<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_tipos_expedientes', function (Blueprint $table) {
            $table->id('cat_tipo_expediente_id');
            $table->string('nombre', 150)->unique();
            $table->text('descripcion')->nullable();
            $table->boolean('requiere_comprobante')->default(false);
            $table->unsignedSmallInteger('dias_maximos')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_tipos_expedientes');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 inmobiliaria: núcleo de Inmuebles (casa de remate, lote, vivienda…). Cada inmueble se liga a un
 * proyecto (el desarrollo o la remodelación) para heredar sus costos de obra; sus costos propios
 * (adquisición, legales, impuestos, mantenimiento) van en inmueble_costos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inmuebles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('proyecto_id')->nullable()->index();
            $t->string('clave', 60)->unique();
            $t->string('nombre', 150)->nullable();
            $t->string('tipo', 20)->default('casa');
            $t->string('origen', 20)->default('desarrollo');
            $t->string('estatus', 20)->default('disponible')->index();
            $t->string('manzana', 20)->nullable();
            $t->string('lote', 20)->nullable();
            $t->string('prototipo', 80)->nullable();
            $t->string('calle', 200)->nullable();
            $t->string('num_exterior', 30)->nullable();
            $t->string('num_interior', 30)->nullable();
            $t->string('colonia', 150)->nullable();
            $t->string('municipio', 120)->nullable();
            $t->string('estado', 80)->nullable();
            $t->string('codigo_postal', 10)->nullable();
            $t->decimal('m2_terreno', 12, 2)->nullable();
            $t->decimal('m2_construccion', 12, 2)->nullable();
            $t->unsignedSmallInteger('recamaras')->nullable();
            $t->decimal('banos', 4, 1)->nullable();
            $t->unsignedSmallInteger('estacionamientos')->nullable();
            $t->unsignedSmallInteger('niveles')->nullable();
            $t->decimal('precio_lista', 15, 2)->nullable();
            $t->decimal('precio_venta', 15, 2)->nullable();
            $t->decimal('costo_adquisicion', 15, 2)->default(0);
            $t->date('fecha_adquisicion')->nullable();
            $t->decimal('valor_avaluo', 15, 2)->nullable();
            $t->date('fecha_avaluo')->nullable();
            $t->text('descripcion')->nullable();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('responsable_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['proyecto_id', 'manzana', 'lote']);
        });

        Schema::create('inmueble_costos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inmueble_id')->index();
            $t->string('categoria', 30);
            $t->string('concepto', 200);
            $t->decimal('monto', 15, 2);
            $t->date('fecha')->nullable();
            $t->string('referencia', 100)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('inmueble_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inmueble_id')->index();
            $t->string('tipo', 20)->default('foto');
            $t->string('nombre_original', 255);
            $t->string('ruta', 255);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('tamano')->default(0);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('inmueble_historial', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inmueble_id')->index();
            $t->string('accion', 30);
            $t->string('estatus_anterior', 20)->nullable();
            $t->string('estatus_nuevo', 20)->nullable();
            $t->text('comentario')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inmueble_historial');
        Schema::dropIfExists('inmueble_archivos');
        Schema::dropIfExists('inmueble_costos');
        Schema::dropIfExists('inmuebles');
    }
};

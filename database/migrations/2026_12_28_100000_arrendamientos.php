<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rentas, fase 1: contrato de arrendamiento. Inquilino con sus datos fiscales, contrato (borrador → vigente →
 * terminado / cancelado) con renta, IVA según el uso, depósito, garantía (fiador o póliza jurídica), moratorios,
 * incremento anual, servicios a cargo; expediente, inventario de entrega e historial. Mientras el contrato está
 * vigente el inmueble queda "rentado". La cobranza mensual llega en la fase 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquilinos', function (Blueprint $t) {
            $t->id();
            $t->string('tipo_persona', 10)->default('fisica');
            $t->string('nombre', 250);
            $t->string('rfc', 13)->nullable()->index();
            $t->string('curp', 18)->nullable();
            $t->string('regimen_fiscal', 3)->nullable();
            $t->string('codigo_postal', 5)->nullable();
            $t->string('uso_cfdi', 4)->default('G03');
            $t->string('email', 150)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->text('domicilio')->nullable();
            $t->string('identificacion_tipo', 30)->nullable();
            $t->string('identificacion_numero', 60)->nullable();
            $t->string('ocupacion', 150)->nullable();
            $t->decimal('ingreso_mensual', 14, 2)->nullable();
            $t->string('representante_legal', 200)->nullable();
            $t->unsignedBigInteger('contacto_id')->nullable();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('arrendamientos', function (Blueprint $t) {
            $t->id();
            $t->string('folio', 30)->unique();
            $t->foreignId('inmueble_id')->constrained('inmuebles');
            $t->foreignId('inquilino_id')->constrained('inquilinos');
            $t->string('estatus', 20)->default('borrador')->index();
            $t->unsignedBigInteger('responsable_id')->nullable()->index();
            // Plazo
            $t->date('fecha_firma')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->unsignedSmallInteger('plazo_meses')->default(12);
            $t->boolean('renovacion_automatica')->default(false);
            // Renta e impuestos
            $t->string('uso', 15)->default('habitacional');
            $t->decimal('renta_mensual', 14, 2)->default(0);
            $t->boolean('amueblado')->default(false);
            $t->decimal('renta_muebles', 14, 2)->default(0);       // parte de la renta por muebles (causa IVA aunque sea casa habitación)
            $t->decimal('cuota_mantenimiento', 14, 2)->default(0);
            $t->decimal('iva_tasa', 6, 4)->default(0);
            $t->unsignedTinyInteger('dia_pago')->default(1);
            $t->unsignedTinyInteger('dias_gracia')->default(5);
            $t->decimal('moratorio_pct', 6, 2)->default(0);         // % mensual sobre la renta vencida
            $t->string('incremento_tipo', 10)->default('inpc');      // inpc | fijo | ninguno
            $t->decimal('incremento_pct', 6, 2)->default(0);
            // Garantías
            $t->decimal('deposito_meses', 5, 2)->default(1);
            $t->decimal('deposito_monto', 14, 2)->default(0);
            $t->string('garantia_tipo', 15)->default('deposito');    // deposito | fiador | poliza | fiador_poliza
            $t->json('fiador')->nullable();
            $t->json('poliza')->nullable();
            $t->decimal('penalizacion_meses', 5, 2)->default(0);     // terminación anticipada
            // Uso y servicios
            $t->text('uso_permitido')->nullable();
            $t->json('servicios')->nullable();
            $t->unsignedSmallInteger('ocupantes')->nullable();
            $t->boolean('mascotas')->default(false);
            // Entrega y terminación
            $t->date('fecha_entrega')->nullable();
            $t->date('fecha_terminacion')->nullable();
            $t->string('motivo_terminacion', 20)->nullable();
            $t->text('comentario_terminacion')->nullable();
            $t->date('fecha_aviso_pld')->nullable();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['inmueble_id', 'estatus']);
        });

        Schema::create('arrendamiento_documentos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->string('tipo', 30);
            $t->string('nombre_original', 255);
            $t->string('ruta', 500);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('tamano')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('arrendamiento_inventario', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->smallInteger('orden')->default(0);
            $t->string('area', 80);
            $t->string('elemento', 200);
            $t->unsignedSmallInteger('cantidad')->default(1);
            $t->string('estado_entrega', 15)->default('bueno');
            $t->string('estado_devolucion', 15)->nullable();
            $t->text('notas')->nullable();
            $t->timestamps();
        });

        Schema::create('arrendamiento_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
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
        Schema::dropIfExists('arrendamiento_historial');
        Schema::dropIfExists('arrendamiento_inventario');
        Schema::dropIfExists('arrendamiento_documentos');
        Schema::dropIfExists('arrendamientos');
        Schema::dropIfExists('inquilinos');
    }
};

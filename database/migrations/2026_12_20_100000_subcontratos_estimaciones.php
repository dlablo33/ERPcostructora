<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subcontratos de obra: el contrato de cada asignación de contratista con su catálogo de conceptos a precio unitario,
 * convenios modificatorios (aditivas, deductivas y de plazo) y estimaciones con anticipo, fondo de garantía,
 * retenciones y penas por atraso. El avance físico de la asignación sale de lo estimado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subcontratos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('asignacion_id')->unique();
            $t->unsignedBigInteger('contratista_id')->index();
            $t->unsignedBigInteger('proyecto_id')->index();
            $t->string('folio', 30)->unique();
            $t->string('objeto', 500)->nullable();
            $t->date('fecha_firma')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->decimal('iva_tasa', 6, 4)->default(16);
            $t->decimal('anticipo_porcentaje', 6, 3)->default(0);
            $t->decimal('fondo_garantia_porcentaje', 6, 3)->default(5);
            $t->decimal('retencion_isr_porcentaje', 7, 4)->default(0);
            $t->decimal('retencion_iva_porcentaje', 7, 4)->default(0);
            $t->decimal('pena_diaria_porcentaje', 7, 4)->default(0);   // % del importe estimado por día de atraso
            $t->decimal('pena_tope_porcentaje', 6, 3)->default(10);    // tope de penas sobre el monto contratado
            $t->string('fianza_anticipo', 120)->nullable();
            $t->string('fianza_cumplimiento', 120)->nullable();
            $t->string('fianza_vicios_ocultos', 120)->nullable();
            $t->string('estatus', 20)->default('borrador');            // borrador, vigente, terminado, cancelado
            $t->text('observaciones')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('subcontrato_conceptos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('subcontrato_id')->index();
            $t->unsignedBigInteger('partida_id')->nullable();
            $t->string('clave', 40);
            $t->string('descripcion', 1000);
            $t->string('unidad', 20);
            $t->decimal('cantidad_original', 16, 4)->default(0);
            $t->decimal('cantidad', 16, 4)->default(0);                 // vigente: original ± convenios
            $t->decimal('precio_unitario', 16, 4);
            $t->string('origen', 12)->default('contrato');             // contrato | aditiva
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::create('subcontrato_convenios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('subcontrato_id')->index();
            $t->unsignedInteger('numero');
            $t->string('tipo', 12);                                     // monto | plazo | mixto
            $t->date('fecha');
            $t->integer('dias_plazo')->default(0);
            $t->decimal('importe', 16, 2)->default(0);                  // efecto neto en el monto contratado
            $t->string('motivo', 1000);
            $t->json('lineas')->nullable();                             // [{concepto_id|nuevo, cantidad, ...}]
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('subcontrato_estimaciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('subcontrato_id')->index();
            $t->unsignedInteger('numero');
            $t->date('periodo_inicio');
            $t->date('periodo_fin');
            $t->decimal('importe', 16, 2)->default(0);                  // trabajos ejecutados, sin IVA
            $t->decimal('amortizacion_anticipo', 16, 2)->default(0);
            $t->decimal('fondo_garantia', 16, 2)->default(0);
            $t->decimal('pena', 16, 2)->default(0);
            $t->integer('dias_atraso')->default(0);
            $t->boolean('pena_manual')->default(false);
            $t->decimal('iva', 16, 2)->default(0);
            $t->decimal('iva_amortizacion', 16, 2)->default(0);
            $t->decimal('retencion_isr', 16, 2)->default(0);
            $t->decimal('retencion_iva', 16, 2)->default(0);
            $t->decimal('neto', 16, 2)->default(0);                     // a pagar al contratista
            $t->string('estatus', 15)->default('borrador');            // borrador, revisada, autorizada, pagada, cancelada
            $t->string('factura', 60)->nullable();
            $t->text('observaciones')->nullable();
            $t->text('motivo_rechazo')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('revisada_por')->nullable();
            $t->timestamp('revisada_at')->nullable();
            $t->unsignedBigInteger('autorizada_por')->nullable();
            $t->timestamp('autorizada_at')->nullable();
            $t->timestamp('pagada_at')->nullable();
            $t->timestamps();
            $t->unique(['subcontrato_id', 'numero']);
        });

        Schema::create('subcontrato_estimacion_conceptos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('estimacion_id')->index();
            $t->unsignedBigInteger('concepto_id')->index();
            $t->decimal('cantidad', 16, 4);
            $t->decimal('precio_unitario', 16, 4);
            $t->decimal('importe', 16, 2);
            $t->string('observaciones', 500)->nullable();
            $t->timestamps();
        });

        Schema::table('pagos_contratista', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->unsignedBigInteger('estimacion_id')->nullable()->index();
            $t->string('tipo', 20)->default('gasto');                  // gasto | anticipo | estimacion | devolucion_fondo
        });
    }

    public function down(): void
    {
        Schema::table('pagos_contratista', fn (Blueprint $t) => $t->dropColumn(['subcontrato_id', 'estimacion_id', 'tipo']));
        Schema::dropIfExists('subcontrato_estimacion_conceptos');
        Schema::dropIfExists('subcontrato_estimaciones');
        Schema::dropIfExists('subcontrato_convenios');
        Schema::dropIfExists('subcontrato_conceptos');
        Schema::dropIfExists('subcontratos');
    }
};

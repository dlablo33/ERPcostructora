<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 de licitaciones: contrato de obra con la dependencia (cliente).
 * Catálogo de venta a precios unitarios, anticipo y su amortización, estimaciones por cantidades con
 * retenciones y penas, convenios (25 %), ajuste de costos, facturación CFDI (anticipo, estimación y
 * aplicación de anticipo) y finiquito. No toca la tabla `contratos` ni `estimaciones_partidas`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obra_contratos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('proyecto_id')->index();
            $t->unsignedBigInteger('licitacion_id')->nullable()->index();
            $t->unsignedBigInteger('contacto_id')->nullable()->index();          // dependencia / cliente (receptor del CFDI)
            $t->string('folio', 30)->unique();
            $t->string('numero_contrato', 120)->nullable();                     // número que asigna la dependencia
            $t->string('objeto', 1000)->nullable();
            $t->string('modalidad', 20)->default('precio_unitario');           // precio_unitario | precio_alzado | mixto
            $t->date('fecha_firma')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->decimal('iva_tasa', 6, 4)->default(16);
            $t->decimal('anticipo_porcentaje', 6, 3)->default(0);
            $t->decimal('anticipo_recibido', 16, 2)->default(0);                // base sin IVA efectivamente entregada
            $t->date('anticipo_fecha')->nullable();
            $t->json('retenciones')->nullable();                               // [{clave, nombre, porcentaje}] sobre el importe sin IVA
            $t->decimal('pena_diaria_porcentaje', 7, 4)->default(0);
            $t->decimal('pena_tope_porcentaje', 6, 3)->default(10);
            $t->decimal('pct_cumplimiento', 6, 3)->default(10);
            $t->decimal('pct_vicios_ocultos', 6, 3)->default(10);
            $t->string('fianza_anticipo', 120)->nullable();
            $t->string('fianza_cumplimiento', 120)->nullable();
            $t->string('fianza_vicios_ocultos', 120)->nullable();
            $t->unsignedInteger('garantia_meses')->default(12);
            $t->unsignedInteger('plazo_pago_dias_habiles')->default(20);
            $t->unsignedBigInteger('cat_serie_id')->nullable();
            $t->string('clave_prod_serv', 10)->default('72121400');
            $t->string('uso_cfdi', 5)->default('G03');
            $t->string('estatus', 20)->default('borrador');                    // borrador, vigente, terminado, finiquitado, cancelado
            $t->date('fecha_recepcion')->nullable();
            $t->date('fecha_finiquito')->nullable();
            $t->json('finiquito')->nullable();
            $t->text('observaciones')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('obra_conceptos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contrato_id')->index();
            $t->unsignedBigInteger('partida_id')->nullable();
            $t->string('clave', 40);
            $t->string('descripcion', 2000);
            $t->string('unidad', 20);
            $t->decimal('cantidad_original', 16, 4)->default(0);
            $t->decimal('cantidad', 16, 4)->default(0);                         // vigente: original ± convenios
            $t->decimal('precio_unitario', 16, 4);
            $t->string('origen', 20)->default('contrato');                     // contrato | extraordinario
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::create('obra_convenios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contrato_id')->index();
            $t->unsignedInteger('numero');
            $t->string('tipo', 12);                                             // monto | plazo | mixto
            $t->date('fecha');
            $t->integer('dias_plazo')->default(0);
            $t->decimal('importe', 16, 2)->default(0);
            $t->string('motivo', 1000);
            $t->string('dictamen', 1000)->nullable();                           // obligatorio si se rebasa el 25 %
            $t->boolean('excede_25')->default(false);
            $t->json('lineas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('obra_ajustes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contrato_id')->index();
            $t->unsignedInteger('numero');
            $t->date('fecha_solicitud');
            $t->date('vigente_desde');                                          // mes en que ocurre el incremento / decremento
            $t->decimal('factor', 10, 6);                                       // 0.034500 = +3.45 %
            $t->string('metodo', 300)->nullable();                              // índices / procedimiento
            $t->string('oficio', 120)->nullable();                              // oficio de autorización de la dependencia
            $t->string('estatus', 12)->default('solicitado');                  // solicitado | autorizado | rechazado
            $t->text('observaciones')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('obra_estimaciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contrato_id')->index();
            $t->unsignedInteger('numero');
            $t->string('tipo', 10)->default('obra');                           // obra | ajuste
            $t->date('periodo_inicio');
            $t->date('periodo_fin');
            $t->decimal('importe', 16, 2)->default(0);                          // trabajos ejecutados, sin IVA
            $t->decimal('factor_ajuste', 10, 6)->default(0);
            $t->decimal('ajuste_costos', 16, 2)->default(0);
            $t->decimal('amortizacion_anticipo', 16, 2)->default(0);
            $t->decimal('retenciones', 16, 2)->default(0);
            $t->json('retenciones_detalle')->nullable();
            $t->decimal('pena', 16, 2)->default(0);
            $t->integer('dias_atraso')->default(0);
            $t->boolean('pena_manual')->default(false);
            $t->decimal('iva', 16, 2)->default(0);
            $t->decimal('iva_amortizacion', 16, 2)->default(0);
            $t->decimal('neto', 16, 2)->default(0);                             // a cobrar a la dependencia
            $t->json('detalle_ajuste')->nullable();                             // estimación de ajuste: diferencias por estimación
            $t->string('estatus', 15)->default('borrador');                    // borrador, presentada, autorizada, cobrada, cancelada
            $t->date('fecha_presentacion')->nullable();
            $t->date('fecha_autorizacion')->nullable();
            $t->date('fecha_limite_pago')->nullable();
            $t->date('fecha_cobro')->nullable();
            $t->unsignedBigInteger('factura_id')->nullable();
            $t->unsignedBigInteger('nota_anticipo_id')->nullable();
            $t->text('observaciones')->nullable();
            $t->text('motivo_rechazo')->nullable();
            $t->unsignedInteger('rechazos')->default(0);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['contrato_id', 'numero']);
        });

        Schema::create('obra_estimacion_conceptos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('estimacion_id')->index();
            $t->unsignedBigInteger('concepto_id')->index();
            $t->decimal('cantidad', 16, 4);
            $t->decimal('precio_unitario', 16, 4);
            $t->decimal('importe', 16, 2);
            $t->string('observaciones', 500)->nullable();
            $t->timestamps();
        });

        Schema::table('facturas', function (Blueprint $t) {
            $t->unsignedBigInteger('obra_contrato_id')->nullable()->index();
            $t->unsignedBigInteger('obra_estimacion_id')->nullable()->index();
            $t->string('obra_tipo', 24)->nullable();                           // anticipo | estimacion | aplicacion_anticipo
        });
    }

    public function down(): void
    {
        Schema::table('facturas', fn (Blueprint $t) => $t->dropColumn(['obra_contrato_id', 'obra_estimacion_id', 'obra_tipo']));
        foreach (['obra_estimacion_conceptos', 'obra_estimaciones', 'obra_ajustes', 'obra_convenios', 'obra_conceptos', 'obra_contratos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};

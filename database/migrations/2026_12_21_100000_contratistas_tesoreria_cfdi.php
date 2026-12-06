<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contratistas fase 2: los pagos de contrato salen de Tesorería (pago + movimiento bancario), las estimaciones
 * llevan el CFDI del contratista validado y el fondo de garantía se libera al vencer la garantía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subcontratos', function (Blueprint $t) {
            $t->unsignedInteger('garantia_meses')->default(12);           // vicios ocultos: el fondo se libera al vencer
            $t->unsignedBigInteger('cuenta_bancaria_id')->nullable();     // cuenta sugerida para pagar
            $t->unsignedBigInteger('codigo_sat_id')->nullable();          // cuenta SAT del egreso
            $t->date('fecha_terminacion')->nullable();                    // acta de entrega-recepción
        });

        Schema::create('subcontrato_facturas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('subcontrato_id')->index();
            $t->unsignedBigInteger('estimacion_id')->nullable()->index();
            $t->string('tipo', 12);                                       // anticipo | estimacion
            $t->string('uuid', 36);
            $t->string('serie', 25)->nullable();
            $t->string('folio', 40)->nullable();
            $t->dateTime('fecha');
            $t->string('rfc_emisor', 13);
            $t->string('nombre_emisor', 300)->nullable();
            $t->string('rfc_receptor', 13);
            $t->decimal('subtotal', 16, 2);
            $t->decimal('descuento', 16, 2)->default(0);
            $t->decimal('iva', 16, 2)->default(0);
            $t->decimal('retencion_isr', 16, 2)->default(0);
            $t->decimal('retencion_iva', 16, 2)->default(0);
            $t->decimal('total', 16, 2);
            $t->string('metodo_pago', 3)->nullable();
            $t->string('forma_pago', 2)->nullable();
            $t->string('uso_cfdi', 4)->nullable();
            $t->string('xml_path', 300);
            $t->string('estado_sat', 30)->nullable();                     // Vigente | Cancelado | No Encontrado | sin verificar
            $t->timestamp('estado_sat_at')->nullable();
            $t->json('avisos')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('pagos_contratista', function (Blueprint $t) {
            $t->unsignedBigInteger('pago_tesoreria_id')->nullable()->index();
            $t->unsignedBigInteger('cuenta_bancaria_id')->nullable();
            $t->unsignedBigInteger('movimiento_bancario_id')->nullable();
        });

        // Solicitudes de pago en Tesorería ligadas al contrato (al aplicarse generan el pago del contratista)
        Schema::table('pagos', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->unsignedBigInteger('estimacion_subcontrato_id')->nullable();
            $t->string('tipo_pago_contratista', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', fn (Blueprint $t) => $t->dropColumn(['subcontrato_id', 'estimacion_subcontrato_id', 'tipo_pago_contratista']));
        Schema::table('pagos_contratista', fn (Blueprint $t) => $t->dropColumn(['pago_tesoreria_id', 'cuenta_bancaria_id', 'movimiento_bancario_id']));
        Schema::dropIfExists('subcontrato_facturas');
        Schema::table('subcontratos', fn (Blueprint $t) => $t->dropColumn(['garantia_meses', 'cuenta_bancaria_id', 'codigo_sat_id', 'fecha_terminacion']));
    }
};

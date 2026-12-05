<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Complemento de pago 2.0 real: cada complemento guarda las facturas que liquida (documentos relacionados)
 * y su propio timbre; ya no se simula el UUID.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complemento_pago_documentos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('complemento_pago_id')->index();
            $t->unsignedBigInteger('factura_id')->index();
            $t->string('uuid', 40)->nullable();
            $t->unsignedInteger('num_parcialidad')->nullable();
            $t->decimal('imp_saldo_ant', 15, 2)->nullable();
            $t->decimal('imp_pagado', 15, 2);
            $t->decimal('imp_saldo_insoluto', 15, 2)->nullable();
            $t->timestamps();
        });

        Schema::table('complementos_pago', function (Blueprint $t) {
            $t->string('forma_pago_sat', 2)->nullable();
            $t->string('num_operacion', 100)->nullable();
            $t->string('moneda', 3)->default('MXN');
            $t->unsignedBigInteger('datos_generales_id')->nullable();
            $t->timestamp('fecha_timbrado')->nullable();
            $t->longText('xml')->nullable();
            $t->text('sello')->nullable();
            $t->string('pac_ambiente', 12)->nullable();
            $t->string('cancelacion_estatus', 30)->nullable();
            $t->string('cancelacion_motivo', 2)->nullable();
            $t->string('cancelacion_folio_sustitucion', 40)->nullable();
            $t->timestamp('cancelada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('complementos_pago', function (Blueprint $t) {
            $t->dropColumn(['forma_pago_sat', 'num_operacion', 'moneda', 'datos_generales_id', 'fecha_timbrado', 'xml', 'sello',
                'pac_ambiente', 'cancelacion_estatus', 'cancelacion_motivo', 'cancelacion_folio_sustitucion', 'cancelada_at']);
        });
        Schema::dropIfExists('complemento_pago_documentos');
    }
};

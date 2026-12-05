<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nómina real: el cálculo guarda su desglose (SDI, ISR, subsidio, IMSS, conceptos SAT) y la nómina se timbra
 * como CFDI 4.0 tipo N con el complemento de nómina 1.2. El emisor necesita su registro patronal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('datos_generales', function (Blueprint $t) {
            if (!Schema::hasColumn('datos_generales', 'registro_patronal')) $t->string('registro_patronal', 20)->nullable();
            if (!Schema::hasColumn('datos_generales', 'riesgo_puesto')) $t->string('riesgo_puesto', 1)->nullable();
            if (!Schema::hasColumn('datos_generales', 'entidad_federativa')) $t->string('entidad_federativa', 3)->nullable();
        });

        Schema::table('nomina', function (Blueprint $t) {
            $t->unsignedBigInteger('datos_generales_id')->nullable();
            $t->decimal('sdi', 12, 2)->nullable();
            $t->decimal('sbc', 12, 2)->nullable();
            $t->decimal('isr_causado', 12, 2)->nullable();
            $t->decimal('subsidio_causado', 12, 2)->nullable();
            $t->decimal('total_gravado', 12, 2)->nullable();
            $t->decimal('total_exento', 12, 2)->nullable();
            $t->decimal('total_otros_pagos', 12, 2)->nullable();
            $t->json('detalle')->nullable();
            // Timbre
            $t->string('uuid', 40)->nullable()->index();
            $t->string('estatus_cfdi', 30)->nullable();
            $t->longText('xml')->nullable();
            $t->text('sello')->nullable();
            $t->timestamp('fecha_timbrado')->nullable();
            $t->string('pac_ambiente', 12)->nullable();
            $t->string('cancelacion_motivo', 2)->nullable();
            $t->string('cancelacion_folio_sustitucion', 40)->nullable();
            $t->timestamp('cancelada_at')->nullable();
            $t->boolean('prestamos_aplicados')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('nomina', function (Blueprint $t) {
            $t->dropColumn(['datos_generales_id', 'sdi', 'sbc', 'isr_causado', 'subsidio_causado', 'total_gravado', 'total_exento',
                'total_otros_pagos', 'detalle', 'uuid', 'estatus_cfdi', 'xml', 'sello', 'fecha_timbrado', 'pac_ambiente',
                'cancelacion_motivo', 'cancelacion_folio_sustitucion', 'cancelada_at', 'prestamos_aplicados']);
        });
        Schema::table('datos_generales', function (Blueprint $t) {
            $t->dropColumn(['registro_patronal', 'riesgo_puesto', 'entidad_federativa']);
        });
    }
};

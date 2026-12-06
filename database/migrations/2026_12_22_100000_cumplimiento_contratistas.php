<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cumplimiento de contratistas: expediente REPSE / SAT / IMSS / Infonavit / SIROC con revisión, vigencias y periodos,
 * y registro de las excepciones con que un administrador autoriza pagar a un contratista que no está al corriente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratistas', function (Blueprint $t) {
            $t->string('tipo_persona', 6)->nullable();                 // moral | fisica (si es null se deduce del RFC)
            $t->boolean('requiere_repse')->default(true);              // presta servicios u obras especializadas
        });

        Schema::table('documentos_contratista', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->string('periodo', 10)->nullable();                      // 2026-11 | 2026-C3
            $t->date('fecha_emision')->nullable();
            $t->string('folio', 60)->nullable();
            $t->string('resultado', 10)->nullable();                    // positiva | negativa
            $t->string('estatus', 12)->default('aprobado');            // pendiente | aprobado | rechazado
            $t->string('disco', 10)->default('public');
            $t->unsignedBigInteger('revisado_por')->nullable();
            $t->timestamp('revisado_at')->nullable();
            $t->text('motivo_rechazo')->nullable();
        });

        Schema::create('cumplimiento_excepciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contratista_id')->index();
            $t->unsignedBigInteger('subcontrato_id')->nullable();
            $t->unsignedBigInteger('pago_tesoreria_id')->nullable()->index();
            $t->unsignedBigInteger('pago_contratista_id')->nullable();
            $t->string('origen', 20);                                   // contrato | gasto
            $t->decimal('monto', 16, 2);
            $t->text('motivo');
            $t->json('bloqueos');
            $t->unsignedBigInteger('autorizado_por')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cumplimiento_excepciones');
        Schema::table('documentos_contratista', function (Blueprint $t) {
            $t->dropColumn(['subcontrato_id', 'periodo', 'fecha_emision', 'folio', 'resultado', 'estatus', 'disco', 'revisado_por', 'revisado_at', 'motivo_rechazo']);
        });
        Schema::table('contratistas', fn (Blueprint $t) => $t->dropColumn(['tipo_persona', 'requiere_repse']));
    }
};

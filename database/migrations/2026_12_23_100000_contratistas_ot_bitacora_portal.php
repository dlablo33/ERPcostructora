<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contratistas fase 4: órdenes de trabajo con flujo, evaluaciones de desempeño, bitácora del contrato
 * (sobre la bitácora de obra) y portal del contratista con acceso por enlace.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordenes_trabajo_contratista', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->unsignedBigInteger('contratista_id')->nullable()->index();
            $t->string('prioridad', 10)->default('normal');            // baja | normal | alta | urgente
            $t->string('ubicacion', 200)->nullable();                  // frente, nivel, eje
            $t->unsignedTinyInteger('avance')->default(0);
            $t->date('fecha_terminacion')->nullable();                 // cuando el contratista la reporta terminada
            $t->text('reporte_contratista')->nullable();
            $t->text('motivo_rechazo')->nullable();
            $t->unsignedBigInteger('verificada_por')->nullable();
            $t->timestamp('verificada_at')->nullable();
            $t->text('observaciones_verificacion')->nullable();
            $t->unsignedSmallInteger('regresos')->default(0);           // veces que el residente la regresó por retrabajo
        });

        // Las calificaciones van de 0 a 10: numeric(3,2) no admite 10.00
        foreach (['calidad', 'cumplimiento', 'seguridad', 'comunicacion', 'promedio'] as $c) {
            DB::statement("ALTER TABLE evaluaciones_contratista ALTER COLUMN {$c} TYPE numeric(4,2)");
        }
        DB::statement('ALTER TABLE contratistas ALTER COLUMN calificacion TYPE numeric(4,2)');
        Schema::table('evaluaciones_contratista', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->json('indicadores')->nullable();                        // datos objetivos al momento de evaluar
            $t->boolean('recomendable')->default(true);
        });

        // Bitácora del contrato sobre la bitácora de obra del proyecto; el contratista también escribe desde el portal
        Schema::table('bitacora_entries', function (Blueprint $t) {
            $t->unsignedBigInteger('subcontrato_id')->nullable()->index();
            $t->unsignedBigInteger('contratista_id')->nullable()->index();
            $t->string('origen', 10)->default('erp');                  // erp | portal
        });
        DB::statement('ALTER TABLE bitacora_entries ALTER COLUMN created_by DROP NOT NULL');

        foreach (['subcontrato_estimaciones', 'documentos_contratista', 'subcontrato_facturas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->string('origen', 10)->default('erp'));
        }
        Schema::table('subcontrato_estimaciones', fn (Blueprint $t) => $t->unsignedSmallInteger('rechazos')->default(0));   // veces que se regresó

        Schema::create('contratista_portal_accesos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('contratista_id')->index();
            $t->string('nombre', 150);
            $t->string('email', 150)->nullable();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expira_at');
            $t->timestamp('revocado_at')->nullable();
            $t->timestamp('ultimo_acceso_at')->nullable();
            $t->string('ultimo_ip', 45)->nullable();
            $t->unsignedInteger('accesos')->default(0);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratista_portal_accesos');
        Schema::table('subcontrato_estimaciones', fn (Blueprint $t) => $t->dropColumn('rechazos'));
        foreach (['subcontrato_estimaciones', 'documentos_contratista', 'subcontrato_facturas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn('origen'));
        }
        Schema::table('bitacora_entries', fn (Blueprint $t) => $t->dropColumn(['subcontrato_id', 'contratista_id', 'origen']));
        Schema::table('evaluaciones_contratista', fn (Blueprint $t) => $t->dropColumn(['subcontrato_id', 'indicadores', 'recomendable']));
        Schema::table('ordenes_trabajo_contratista', fn (Blueprint $t) => $t->dropColumn(['subcontrato_id', 'contratista_id', 'prioridad', 'ubicacion', 'avance',
            'fecha_terminacion', 'reporte_contratista', 'motivo_rechazo', 'verificada_por', 'verificada_at', 'observaciones_verificacion', 'regresos']));
    }
};

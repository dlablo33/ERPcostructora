<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rentas fase 3: operación del contrato. INPC capturado (INEGI), ajustes de renta y renovaciones, incidencias de
 * mantenimiento, gastos del inmueble rentado y desocupación con liquidación del depósito.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inpc', function (Blueprint $t) {
            $t->id();
            $t->char('periodo', 7)->unique();            // YYYY-MM
            $t->decimal('valor', 12, 4);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('arrendamiento_ajustes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->string('tipo', 15);                       // inpc, convenio, renovacion
            $t->date('fecha_aplica');
            $t->decimal('renta_anterior', 15, 2);
            $t->decimal('renta_nueva', 15, 2);
            $t->decimal('muebles_anterior', 15, 2)->default(0);
            $t->decimal('muebles_nueva', 15, 2)->default(0);
            $t->decimal('mantenimiento_anterior', 15, 2)->default(0);
            $t->decimal('mantenimiento_nuevo', 15, 2)->default(0);
            $t->decimal('porcentaje', 9, 4)->nullable();
            $t->char('inpc_inicial_periodo', 7)->nullable();
            $t->decimal('inpc_inicial', 12, 4)->nullable();
            $t->char('inpc_final_periodo', 7)->nullable();
            $t->decimal('inpc_final', 12, 4)->nullable();
            $t->date('fecha_fin_anterior')->nullable();
            $t->date('fecha_fin_nueva')->nullable();
            $t->unsignedInteger('cargos_actualizados')->default(0);
            $t->text('motivo')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['arrendamiento_id', 'fecha_aplica']);
        });

        Schema::create('arrendamiento_gastos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inmueble_id')->constrained('inmuebles')->cascadeOnDelete();
            $t->unsignedBigInteger('arrendamiento_id')->nullable()->index();
            $t->date('fecha');
            $t->string('categoria', 20);
            $t->string('concepto', 250);
            $t->decimal('monto', 15, 2);
            $t->unsignedBigInteger('proveedor_id')->nullable();
            $t->unsignedBigInteger('programacion_pago_id')->nullable();
            $t->unsignedBigInteger('incidencia_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('arrendamiento_incidencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->date('fecha_reporte');
            $t->string('categoria', 20);
            $t->text('descripcion');
            $t->string('prioridad', 10)->default('media');
            $t->string('paga', 15)->default('arrendador');   // arrendador | inquilino
            $t->string('estatus', 15)->default('abierta');
            $t->date('fecha_cierre')->nullable();
            $t->text('solucion')->nullable();
            $t->decimal('costo', 15, 2)->nullable();
            $t->unsignedBigInteger('proveedor_id')->nullable();
            $t->unsignedBigInteger('gasto_id')->nullable();
            $t->unsignedBigInteger('cargo_id')->nullable();
            $t->unsignedBigInteger('responsable_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::table('arrendamientos', function (Blueprint $t) {
            $t->date('fecha_desocupacion')->nullable();
            $t->decimal('deposito_aplicado', 15, 2)->default(0);
            $t->decimal('deposito_devuelto', 15, 2)->default(0);
            $t->date('fecha_devolucion_deposito')->nullable();
            $t->unsignedBigInteger('devolucion_programacion_id')->nullable();
            $t->text('desocupacion_notas')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('arrendamientos', fn (Blueprint $t) => $t->dropColumn(['fecha_desocupacion', 'deposito_aplicado', 'deposito_devuelto',
            'fecha_devolucion_deposito', 'devolucion_programacion_id', 'desocupacion_notas']));
        Schema::dropIfExists('arrendamiento_incidencias');
        Schema::dropIfExists('arrendamiento_gastos');
        Schema::dropIfExists('arrendamiento_ajustes');
        Schema::dropIfExists('inpc');
    }
};

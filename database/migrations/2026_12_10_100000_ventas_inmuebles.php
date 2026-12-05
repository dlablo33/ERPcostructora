<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 inmobiliaria: venta y cobranza de inmuebles (sirve igual para casas de remate y lotes de
 * desarrollos). Comprador (prospecto) → apartado → contrato con plan de pagos → escrituración → entrega,
 * con cobros (que pasan a Tesorería como depósitos), expediente del comprador, comisión y postventa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compradores', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 200);
            $t->string('telefono', 30)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('rfc', 13)->nullable();
            $t->string('curp', 18)->nullable();
            $t->string('estado_civil', 20)->nullable();
            $t->string('ocupacion', 120)->nullable();
            $t->text('domicilio')->nullable();
            $t->string('origen', 20)->default('otro');
            $t->string('estatus', 20)->default('prospecto')->index();
            $t->decimal('presupuesto', 14, 2)->nullable();
            $t->string('forma_pago_interes', 20)->nullable();
            $t->foreignId('inmueble_interes_id')->nullable()->constrained('inmuebles')->nullOnDelete();
            $t->text('interes')->nullable();
            $t->date('proximo_contacto')->nullable();
            $t->unsignedBigInteger('asesor_id')->nullable()->index();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('inm_ventas', function (Blueprint $t) {
            $t->id();
            $t->string('folio', 30)->unique();
            $t->foreignId('inmueble_id')->constrained('inmuebles');
            $t->foreignId('comprador_id')->constrained('compradores');
            $t->unsignedBigInteger('asesor_id')->nullable()->index();
            $t->string('estatus', 20)->default('apartado')->index();
            $t->decimal('precio_lista', 14, 2)->nullable();
            $t->decimal('descuento', 14, 2)->default(0);
            $t->decimal('precio_venta', 14, 2);
            $t->decimal('monto_apartado', 14, 2)->default(0);
            $t->date('fecha_apartado');
            $t->date('vence_apartado')->nullable();
            $t->string('forma_pago', 20)->default('contado');
            $t->string('institucion_credito', 120)->nullable();
            $t->decimal('monto_credito', 14, 2)->default(0);
            $t->string('estatus_credito', 20)->nullable();
            $t->date('fecha_contrato')->nullable();
            $t->date('fecha_escritura')->nullable();
            $t->string('notaria', 150)->nullable();
            $t->string('numero_escritura', 50)->nullable();
            $t->date('fecha_entrega')->nullable();
            $t->decimal('comision_pct', 5, 2)->default(0);
            $t->decimal('comision_monto', 14, 2)->default(0);
            $t->string('comisionista', 150)->nullable();
            $t->unsignedBigInteger('comision_proveedor_id')->nullable();
            $t->unsignedBigInteger('comision_programacion_id')->nullable();
            $t->text('motivo_cancelacion')->nullable();
            $t->decimal('penalizacion', 14, 2)->default(0);
            $t->date('fecha_aviso_pld')->nullable();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['inmueble_id', 'estatus']);
        });

        Schema::create('inm_venta_plan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('inm_ventas')->cascadeOnDelete();
            $t->smallInteger('numero');
            $t->string('tipo', 20);
            $t->string('concepto', 150);
            $t->date('fecha_vencimiento');
            $t->decimal('monto', 14, 2);
            $t->timestamps();
        });

        Schema::create('inm_venta_cobros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('inm_ventas')->cascadeOnDelete();
            $t->date('fecha');
            $t->decimal('monto', 14, 2);
            $t->string('forma', 20)->default('transferencia');
            $t->string('referencia', 120)->nullable();
            $t->unsignedBigInteger('cuenta_bancaria_id')->nullable();
            $t->unsignedBigInteger('deposito_id')->nullable();
            $t->text('notas')->nullable();
            $t->timestamp('anulado_at')->nullable();
            $t->unsignedBigInteger('anulado_por')->nullable();
            $t->text('motivo_anulacion')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('inm_venta_documentos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('inm_ventas')->cascadeOnDelete();
            $t->string('tipo', 30);
            $t->string('nombre_original', 255);
            $t->string('ruta', 500);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('tamano')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('inm_venta_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('inm_ventas')->cascadeOnDelete();
            $t->string('accion', 30);
            $t->string('estatus_anterior', 20)->nullable();
            $t->string('estatus_nuevo', 20)->nullable();
            $t->text('comentario')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('inm_postventa', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('inm_ventas')->cascadeOnDelete();
            $t->string('categoria', 20)->default('otro');
            $t->text('descripcion');
            $t->string('estatus', 20)->default('abierto');
            $t->date('fecha_reporte');
            $t->date('fecha_cierre')->nullable();
            $t->text('solucion')->nullable();
            $t->unsignedBigInteger('responsable_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        // Tipo de ingreso para los depósitos que generan los cobros
        if (Schema::hasTable('tipos_ingreso') && !DB::table('tipos_ingreso')->where('nombre', 'Venta de inmuebles')->exists()) {
            DB::table('tipos_ingreso')->insert(['nombre' => 'Venta de inmuebles', 'descripcion' => 'Cobros de apartados, enganches, mensualidades y créditos de venta de inmuebles',
                'activo' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inm_postventa');
        Schema::dropIfExists('inm_venta_historial');
        Schema::dropIfExists('inm_venta_documentos');
        Schema::dropIfExists('inm_venta_cobros');
        Schema::dropIfExists('inm_venta_plan');
        Schema::dropIfExists('inm_ventas');
        Schema::dropIfExists('compradores');
        DB::table('tipos_ingreso')->where('nombre', 'Venta de inmuebles')
            ->whereNotExists(fn ($q) => $q->from('depositos')->whereColumn('depositos.tipo_ingreso_id', 'tipos_ingreso.id'))->delete();
    }
};

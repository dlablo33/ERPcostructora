<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rentas fase 2: cobranza y CFDI. Cargos (rentas del calendario, depósito, moratorios y extras), cobros con su
 * aplicación a cargos, liga de la factura con el contrato y soporte de IVA exento y cuenta predial en los conceptos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrendamiento_cargos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->unsignedInteger('numero')->nullable();          // número de renta en el calendario
            $t->string('tipo', 15);                              // renta, deposito, moratorio, servicio, penalizacion, otro
            $t->string('concepto', 250);
            $t->date('periodo_desde')->nullable();
            $t->date('periodo_hasta')->nullable();
            $t->date('fecha_vencimiento');
            $t->json('lineas')->nullable();                      // [{concepto, importe, gravado, predial}]
            $t->decimal('exento', 15, 2)->default(0);
            $t->decimal('gravado', 15, 2)->default(0);
            $t->decimal('iva', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->unsignedBigInteger('factura_id')->nullable()->index();
            $t->unsignedBigInteger('origen_cargo_id')->nullable(); // moratorio: renta que lo generó
            $t->timestamp('cancelado_at')->nullable();
            $t->string('motivo_cancelacion', 250)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['arrendamiento_id', 'fecha_vencimiento']);
        });

        Schema::create('arrendamiento_cobros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('arrendamiento_id')->constrained('arrendamientos')->cascadeOnDelete();
            $t->string('folio', 20)->unique();
            $t->date('fecha');
            $t->decimal('monto', 15, 2);
            $t->string('forma', 20);
            $t->string('referencia', 120)->nullable();
            $t->unsignedBigInteger('cuenta_bancaria_id')->nullable();
            $t->unsignedBigInteger('deposito_id')->nullable();
            $t->unsignedBigInteger('complemento_pago_id')->nullable();
            $t->text('notas')->nullable();
            $t->timestamp('anulado_at')->nullable();
            $t->unsignedBigInteger('anulado_por')->nullable();
            $t->string('motivo_anulacion', 250)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('arrendamiento_aplicaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cobro_id')->constrained('arrendamiento_cobros')->cascadeOnDelete();
            $t->foreignId('cargo_id')->constrained('arrendamiento_cargos')->cascadeOnDelete();
            $t->decimal('monto', 15, 2);
            $t->timestamps();
            $t->index('cargo_id');
        });

        Schema::table('arrendamientos', function (Blueprint $t) {
            $t->unsignedBigInteger('cat_serie_id')->nullable();
        });
        Schema::table('inmuebles', function (Blueprint $t) {
            $t->string('cuenta_predial', 150)->nullable();
        });
        Schema::table('facturas', function (Blueprint $t) {
            $t->unsignedBigInteger('arrendamiento_id')->nullable()->index();
        });
        Schema::table('facturas_conceptos', function (Blueprint $t) {
            $t->boolean('iva_exento')->default(false);
            $t->string('cuenta_predial', 150)->nullable();
        });

        if (Schema::hasTable('tipos_ingreso') && !DB::table('tipos_ingreso')->where('nombre', 'Arrendamiento')->exists()) {
            DB::table('tipos_ingreso')->insert(['nombre' => 'Arrendamiento', 'descripcion' => 'Cobros de rentas, depósitos en garantía, moratorios y cargos de contratos de arrendamiento',
                'activo' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('facturas_conceptos', fn (Blueprint $t) => $t->dropColumn(['iva_exento', 'cuenta_predial']));
        Schema::table('facturas', fn (Blueprint $t) => $t->dropColumn('arrendamiento_id'));
        Schema::table('inmuebles', fn (Blueprint $t) => $t->dropColumn('cuenta_predial'));
        Schema::table('arrendamientos', fn (Blueprint $t) => $t->dropColumn('cat_serie_id'));
        Schema::dropIfExists('arrendamiento_aplicaciones');
        Schema::dropIfExists('arrendamiento_cobros');
        Schema::dropIfExists('arrendamiento_cargos');
        if (Schema::hasTable('tipos_ingreso')) DB::table('tipos_ingreso')->where('nombre', 'Arrendamiento')->delete();
    }
};

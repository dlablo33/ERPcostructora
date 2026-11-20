<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gasto_reasignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gasto_proyecto_id')->constrained('gastos_proyecto')->cascadeOnDelete();
            $table->foreignId('proyecto_origen_id')->constrained('proyectos');
            $table->foreignId('proyecto_destino_id')->constrained('proyectos');
            $table->foreignId('proveedor_origen_id')->nullable()->constrained('proveedores');
            $table->foreignId('proveedor_destino_id')->nullable()->constrained('proveedores');
            $table->decimal('monto', 15, 2);
            $table->text('motivo')->nullable();
            $table->foreignId('reasignado_por')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gasto_reasignaciones');
    }
};
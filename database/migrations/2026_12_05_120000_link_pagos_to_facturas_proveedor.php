<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('factura_proveedor_id')->nullable()->constrained('facturas', 'factura_id')->restrictOnDelete();
            $table->index('factura_proveedor_id');
            $table->foreignId('movimiento_cxp_id')->nullable()->constrained('movimientos_bancarios')->restrictOnDelete();
            $table->unique('movimiento_cxp_id');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('movimiento_cxp_id');
            $table->dropConstrainedForeignId('factura_proveedor_id');
        });
    }
};

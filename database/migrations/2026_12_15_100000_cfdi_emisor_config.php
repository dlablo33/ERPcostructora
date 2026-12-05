<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Motor de timbrado CFDI 4.0: cada emisor guarda su CSD y sus credenciales del PAC (cifradas),
 * y el CFDI lleva el seguimiento de la cancelación (que puede quedar en proceso si el receptor debe aceptarla).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Las contraseñas se guardan cifradas: no caben en varchar(255)
        DB::statement('ALTER TABLE datos_generales ALTER COLUMN certificado_password TYPE text');

        Schema::table('datos_generales', function (Blueprint $t) {
            $t->string('certificado_rfc', 13)->nullable();
            $t->timestamp('certificado_vigencia_desde')->nullable();
            $t->timestamp('certificado_vigencia_hasta')->nullable();
            $t->timestamp('certificado_subido_at')->nullable();
            $t->string('pac_proveedor', 20)->default('sw');
            $t->string('pac_ambiente', 12)->default('pruebas');
            $t->string('pac_usuario', 150)->nullable();
            $t->text('pac_password')->nullable();
        });

        Schema::table('cfdi', function (Blueprint $t) {
            $t->string('cancelacion_estatus', 30)->nullable();
            $t->string('cancelacion_motivo', 2)->nullable();
            $t->string('cancelacion_folio_sustitucion', 40)->nullable();
            $t->timestamp('cancelacion_solicitada_at')->nullable();
            $t->timestamp('cancelada_at')->nullable();
            $t->string('pac_ambiente', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cfdi', function (Blueprint $t) {
            $t->dropColumn(['cancelacion_estatus', 'cancelacion_motivo', 'cancelacion_folio_sustitucion',
                'cancelacion_solicitada_at', 'cancelada_at', 'pac_ambiente']);
        });
        Schema::table('datos_generales', function (Blueprint $t) {
            $t->dropColumn(['certificado_rfc', 'certificado_vigencia_desde', 'certificado_vigencia_hasta', 'certificado_subido_at',
                'pac_proveedor', 'pac_ambiente', 'pac_usuario', 'pac_password']);
        });
    }
};

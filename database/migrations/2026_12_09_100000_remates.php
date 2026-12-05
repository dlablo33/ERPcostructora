<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 inmobiliaria: remates. Una oportunidad de remate recorre el embudo (detectada → análisis →
 * oferta → adquirida → posesión → remodelación → en venta → vendida, o descartada). Al adquirirse
 * crea su proyecto de remodelación y su inmueble, y de ahí en adelante el costo real sale del inmueble.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remates', function (Blueprint $t) {
            $t->id();
            $t->string('folio', 30)->unique();
            $t->string('etapa', 20)->default('detectada')->index();
            $t->timestamp('etapa_desde')->nullable();
            $t->string('titulo', 200);
            $t->string('tipo_inmueble', 20)->default('casa');
            $t->string('origen_remate', 30)->default('bancario');
            $t->string('fuente', 150)->nullable();
            $t->string('expediente', 100)->nullable();
            $t->string('juzgado', 150)->nullable();

            $t->string('calle', 150)->nullable();
            $t->string('num_exterior', 20)->nullable();
            $t->string('num_interior', 20)->nullable();
            $t->string('colonia', 120)->nullable();
            $t->string('municipio', 120)->nullable();
            $t->string('estado', 80)->nullable();
            $t->string('codigo_postal', 10)->nullable();
            $t->decimal('m2_terreno', 10, 2)->nullable();
            $t->decimal('m2_construccion', 10, 2)->nullable();
            $t->smallInteger('recamaras')->nullable();
            $t->decimal('banos', 3, 1)->nullable();

            $t->string('ocupacion', 20)->default('desconocido');
            $t->string('estado_legal', 30)->nullable();
            $t->string('riesgo_legal', 10)->default('medio');
            $t->text('notas_legales')->nullable();

            // Análisis y calculadora
            $t->decimal('precio_base', 14, 2)->nullable();
            $t->decimal('valor_avaluo', 14, 2)->nullable();
            $t->decimal('valor_mercado', 14, 2)->nullable();
            $t->decimal('adeudos_estimados', 14, 2)->default(0);
            $t->decimal('costo_legal_estimado', 14, 2)->default(0);
            $t->decimal('costo_remodelacion_estimado', 14, 2)->default(0);
            $t->decimal('costo_desalojo_estimado', 14, 2)->default(0);
            $t->decimal('costo_mensual_estimado', 14, 2)->default(0);
            $t->smallInteger('meses_estimados')->default(8);
            $t->decimal('impuestos_pct', 5, 2)->default(3);
            $t->decimal('comision_pct', 5, 2)->default(3);
            $t->decimal('roi_objetivo_pct', 6, 2)->default(25);
            $t->decimal('oferta_maxima', 14, 2)->nullable();
            $t->decimal('oferta_presentada', 14, 2)->nullable();
            $t->decimal('monto_adjudicacion', 14, 2)->nullable();

            $t->date('fecha_deteccion')->nullable();
            $t->timestamp('fecha_subasta')->nullable();
            $t->date('fecha_adjudicacion')->nullable();
            $t->date('fecha_posesion')->nullable();
            $t->text('motivo_descarte')->nullable();
            $t->text('notas')->nullable();

            $t->foreignId('inmueble_id')->nullable()->constrained('inmuebles')->nullOnDelete();
            $t->foreignId('proyecto_id')->nullable()->constrained('proyectos')->nullOnDelete();
            $t->unsignedBigInteger('responsable_id')->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('remate_comparables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remate_id')->constrained('remates')->cascadeOnDelete();
            $t->string('descripcion', 200);
            $t->decimal('m2_construccion', 10, 2)->nullable();
            $t->decimal('precio', 14, 2);
            $t->string('fuente', 150)->nullable();
            $t->string('url', 500)->nullable();
            $t->date('fecha')->nullable();
            $t->timestamps();
        });

        Schema::create('remate_checklist', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remate_id')->constrained('remates')->cascadeOnDelete();
            $t->string('clave', 40)->nullable();
            $t->string('nombre', 200);
            $t->string('grupo', 20);
            $t->smallInteger('orden')->default(0);
            $t->date('fecha_limite')->nullable();
            $t->timestamp('completado_at')->nullable();
            $t->unsignedBigInteger('completado_por')->nullable();
            $t->text('notas')->nullable();
            $t->timestamps();
            $t->index(['remate_id', 'grupo']);
        });

        Schema::create('remate_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remate_id')->constrained('remates')->cascadeOnDelete();
            $t->string('accion', 30);
            $t->string('etapa_anterior', 20)->nullable();
            $t->string('etapa_nueva', 20)->nullable();
            $t->text('comentario')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('remate_archivos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remate_id')->constrained('remates')->cascadeOnDelete();
            $t->string('tipo', 20)->default('otro');
            $t->string('nombre_original', 255);
            $t->string('ruta', 500);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('tamano')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('inversionistas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 200);
            $t->string('rfc', 13)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('banco', 100)->nullable();
            $t->string('clabe', 18)->nullable();
            $t->text('notas')->nullable();
            $t->boolean('activo')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('remate_inversiones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remate_id')->constrained('remates')->cascadeOnDelete();
            $t->foreignId('inversionista_id')->constrained('inversionistas');
            $t->decimal('capital', 14, 2);
            $t->decimal('participacion_pct', 6, 2)->default(0);
            $t->date('fecha')->nullable();
            $t->text('notas')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remate_inversiones');
        Schema::dropIfExists('inversionistas');
        Schema::dropIfExists('remate_archivos');
        Schema::dropIfExists('remate_historial');
        Schema::dropIfExists('remate_checklist');
        Schema::dropIfExists('remate_comparables');
        Schema::dropIfExists('remates');
    }
};

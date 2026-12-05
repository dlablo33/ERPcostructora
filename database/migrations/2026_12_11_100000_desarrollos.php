<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 inmobiliaria: desarrollos con lotes. El desarrollo es el proyecto madre (modalidad desarrollo_propio)
 * con los datos del terreno y su due diligence (trámites); los lotes son inmuebles con prototipo de vivienda
 * y avance de obra por etapas. Los costos del proyecto se pueden clasificar (terreno, urbanización, vivienda)
 * y asignar a un inmueble para repartirlos bien. Todo es aditivo: columnas nuevas nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desarrollos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('proyecto_id')->unique();
            $t->string('nombre_comercial', 150)->nullable();
            $t->decimal('superficie_total', 14, 2)->nullable();
            $t->decimal('superficie_vendible', 14, 2)->nullable();
            $t->decimal('area_vialidades', 14, 2)->nullable();
            $t->decimal('area_donacion', 14, 2)->nullable();
            $t->decimal('area_verde', 14, 2)->nullable();
            $t->decimal('precio_terreno', 15, 2)->nullable();
            $t->date('fecha_compra_terreno')->nullable();
            $t->string('uso_suelo', 120)->nullable();
            $t->decimal('densidad', 8, 2)->nullable();
            $t->unsignedInteger('viviendas_autorizadas')->nullable();
            $t->string('clave_catastral', 80)->nullable();
            $t->string('ubicacion', 255)->nullable();
            $t->date('inicio_ventas')->nullable();
            $t->text('notas')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('desarrollo_tramites', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('desarrollo_id')->index();
            $t->string('clave', 40)->nullable();
            $t->string('nombre', 200);
            $t->string('grupo', 20)->default('licencias');
            $t->unsignedSmallInteger('orden')->default(0);
            $t->string('estatus', 20)->default('pendiente');
            $t->string('dependencia', 150)->nullable();
            $t->string('folio_oficio', 80)->nullable();
            $t->date('fecha_solicitud')->nullable();
            $t->date('fecha_limite')->nullable();
            $t->date('fecha_resolucion')->nullable();
            $t->date('vigencia_hasta')->nullable();
            $t->decimal('costo', 15, 2)->nullable();
            $t->unsignedBigInteger('responsable_id')->nullable();
            $t->text('notas')->nullable();
            $t->string('archivo_ruta', 255)->nullable();
            $t->string('archivo_nombre', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('inm_prototipos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('proyecto_id')->index();
            $t->string('nombre', 80);
            $t->decimal('m2_construccion', 10, 2);
            $t->decimal('m2_terreno_min', 10, 2)->nullable();
            $t->unsignedSmallInteger('recamaras')->nullable();
            $t->decimal('banos', 4, 1)->nullable();
            $t->unsignedSmallInteger('niveles')->nullable();
            $t->unsignedSmallInteger('estacionamientos')->nullable();
            $t->decimal('costo_m2', 12, 2)->nullable();
            $t->unsignedSmallInteger('dias_obra')->nullable();
            $t->decimal('precio_base', 15, 2)->nullable();
            $t->string('color', 9)->default('#2563eb');
            $t->text('descripcion')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('inm_obra_avance', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inmueble_id')->index();
            $t->string('etapa', 30);
            $t->decimal('porcentaje', 5, 2)->default(0);
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
            $t->unique(['inmueble_id', 'etapa']);
        });

        Schema::table('inmuebles', function (Blueprint $t) {
            $t->unsignedBigInteger('prototipo_id')->nullable()->index();
            $t->date('obra_inicio')->nullable();
            $t->date('obra_terminada')->nullable();
        });

        // Asignación de costos de obra a un inmueble y destino (terreno, urbanización, vivienda) para el reparto
        foreach (['costos_directos', 'costos_indirectos', 'gastos_contratista'] as $tabla) {
            if (!Schema::hasTable($tabla) || Schema::hasColumn($tabla, 'inmueble_id')) continue;
            Schema::table($tabla, function (Blueprint $t) {
                $t->unsignedBigInteger('inmueble_id')->nullable()->index();
                $t->string('destino_inm', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['costos_directos', 'costos_indirectos', 'gastos_contratista'] as $tabla) {
            if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'inmueble_id')) {
                Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn(['inmueble_id', 'destino_inm']));
            }
        }
        Schema::table('inmuebles', fn (Blueprint $t) => $t->dropColumn(['prototipo_id', 'obra_inicio', 'obra_terminada']));
        Schema::dropIfExists('inm_obra_avance');
        Schema::dropIfExists('inm_prototipos');
        Schema::dropIfExists('desarrollo_tramites');
        Schema::dropIfExists('desarrollos');
    }
};

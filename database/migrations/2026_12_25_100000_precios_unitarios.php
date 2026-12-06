<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Propuesta económica con precios unitarios (un "pequeño Neodata"): presupuesto de obra con sus insumos
 * (materiales, mano de obra con factor de salario real, equipo con costo horario), conceptos con su matriz
 * (análisis de precio unitario, básicos incluidos), factores de sobrecosto y programa de obra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pu_presupuestos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->nullable()->constrained('licitaciones')->nullOnDelete();
            $t->string('nombre', 255);
            $t->string('moneda', 3)->default('MXN');
            $t->date('fecha_base')->nullable();                       // fecha de los precios
            $t->unsignedInteger('plazo_dias')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->string('periodo_programa', 10)->default('mes');      // mes | semana | quincena
            $t->string('estatus', 20)->default('borrador');          // borrador | revision | cerrado
            // Sobrecosto: PU = CD + I + F + U + CA (cada cargo sobre la suma anterior)
            $t->decimal('pct_indirectos_oficina', 7, 4)->default(0);
            $t->decimal('pct_indirectos_campo', 7, 4)->default(0);
            $t->decimal('pct_financiamiento', 7, 4)->default(0);
            $t->decimal('pct_utilidad', 7, 4)->default(0);
            $t->decimal('pct_cargos_adicionales', 7, 4)->default(0);
            $t->decimal('pct_herramienta', 7, 4)->default(3);        // herramienta menor por omisión, % de la mano de obra
            $t->json('fsr')->nullable();                             // parámetros del factor de salario real
            $t->json('indirectos')->nullable();                      // desglose opcional de indirectos
            $t->text('notas')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('pu_insumos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('presupuesto_id')->constrained('pu_presupuestos')->cascadeOnDelete();
            $t->string('tipo', 20);                                  // material | mano_obra | equipo | subcontrato
            $t->string('clave', 30);
            $t->string('descripcion', 500);
            $t->string('unidad', 20);
            $t->decimal('costo', 16, 4)->default(0);                 // material: precio; MO: salario base diario; equipo: valor de adquisición
            $t->decimal('costo_real', 16, 4)->default(0);            // calculado: material = costo; MO = salario × FSR; equipo = costo horario
            $t->decimal('fsr', 8, 4)->nullable();                    // FSR propio de la categoría (si no, el del presupuesto)
            $t->json('datos')->nullable();                           // parámetros del costo horario
            $t->unsignedBigInteger('articulo_id')->nullable();       // vínculo informativo con el catálogo de artículos
            $t->timestamps();
            $t->unique(['presupuesto_id', 'clave']);
            $t->index(['presupuesto_id', 'tipo']);
        });

        Schema::create('pu_conceptos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('presupuesto_id')->constrained('pu_presupuestos')->cascadeOnDelete();
            $t->boolean('es_basico')->default(false);                // básico / auxiliar: se usa dentro de otras matrices
            $t->string('frente', 100)->nullable();
            $t->string('partida', 100)->nullable();
            $t->string('subpartida', 100)->nullable();
            $t->string('clave', 50);
            $t->text('descripcion');
            $t->string('unidad', 20);
            $t->decimal('cantidad', 16, 4)->default(0);
            $t->decimal('pct_herramienta', 7, 4)->nullable();        // si no, el del presupuesto
            $t->decimal('costo_directo', 16, 4)->default(0);         // calculado
            $t->decimal('precio_unitario', 16, 2)->default(0);       // calculado
            $t->json('desglose')->nullable();                        // calculado: CD por tipo de insumo
            $t->json('programa')->nullable();                        // % por periodo
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
            $t->unique(['presupuesto_id', 'clave']);
            $t->index(['presupuesto_id', 'es_basico', 'orden']);
        });

        Schema::create('pu_matriz', function (Blueprint $t) {
            $t->id();
            $t->foreignId('concepto_id')->constrained('pu_conceptos')->cascadeOnDelete();
            $t->foreignId('insumo_id')->nullable()->constrained('pu_insumos')->cascadeOnDelete();
            $t->foreignId('basico_id')->nullable()->constrained('pu_conceptos')->cascadeOnDelete();
            $t->decimal('cantidad', 16, 6);                          // por unidad del concepto (MO y equipo: jornadas u horas)
            $t->decimal('desperdicio', 7, 4)->default(0);            // % que se suma a la cantidad
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
            $t->index('concepto_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pu_matriz');
        Schema::dropIfExists('pu_conceptos');
        Schema::dropIfExists('pu_insumos');
        Schema::dropIfExists('pu_presupuestos');
    }
};

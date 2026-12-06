<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Licitaciones conforme a la ley (Nuevo León por omisión): datos del procedimiento, calendario de eventos,
 * junta de aclaraciones, requisitos de las bases, garantías, apertura con competidores y fallo.
 * También separa el precio de venta del costo en las partidas del proyecto (el presupuesto de compras es a costo;
 * lo que se cobra al cliente es a precio ofertado).
 */
return new class extends Migration
{
    private const ESTADOS = ['En Proceso', 'Por Vencer', 'Vencida', 'Adjudicada', 'No Adjudicada', 'Desierta', 'Cancelada'];

    public function up(): void
    {
        $this->estados(self::ESTADOS);

        Schema::table('licitaciones', function (Blueprint $t) {
            $t->string('tipo_procedimiento', 30)->default('licitacion_publica');   // licitacion_publica | invitacion | adjudicacion_directa
            $t->string('ley_aplicable', 20)->default('NL');                         // NL | federal | otra
            $t->string('ambito', 20)->default('estatal');                            // estatal | municipal | federal | privada
            $t->string('municipio', 100)->nullable();
            $t->string('area_convocante', 200)->nullable();
            $t->string('modalidad_contrato', 20)->default('precio_unitario');        // precio_unitario | precio_alzado | mixto
            $t->string('criterio_evaluacion', 30)->default('binario_precio_bajo');   // binario_precio_bajo | puntos_porcentajes
            $t->string('medio', 20)->default('presencial');                          // presencial | electronico | mixto
            $t->string('numero_plataforma', 100)->nullable();
            $t->string('url_convocatoria', 500)->nullable();
            $t->string('origen_recursos', 150)->nullable();
            $t->decimal('capital_contable_minimo', 16, 2)->nullable();
            $t->decimal('costo_bases', 14, 2)->nullable();
            $t->unsignedInteger('plazo_ejecucion_dias')->nullable();
            $t->decimal('pct_seriedad', 5, 2)->default(5);
            $t->decimal('pct_anticipo_inicio', 5, 2)->default(0);
            $t->decimal('pct_anticipo_materiales', 5, 2)->default(0);
            $t->decimal('pct_cumplimiento', 5, 2)->default(10);
            $t->decimal('pct_vicios_ocultos', 5, 2)->default(10);
            $t->date('fallo_fecha')->nullable();
            $t->string('fallo_resultado', 20)->nullable();                           // ganada | perdida | desierta | cancelada
            $t->string('fallo_referencia', 255)->nullable();
            $t->decimal('fallo_monto', 16, 2)->nullable();
            $t->string('fallo_ganador', 255)->nullable();
            $t->text('fallo_observaciones')->nullable();
            $t->foreignId('fallo_por')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('licitacion_eventos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->constrained('licitaciones')->cascadeOnDelete();
            $t->string('tipo', 30);
            $t->dateTime('fecha_hora');
            $t->string('lugar', 255)->nullable();
            $t->boolean('asistio')->nullable();
            $t->string('asistente', 150)->nullable();
            $t->text('notas')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['licitacion_id', 'fecha_hora']);
        });

        Schema::create('licitacion_aclaraciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->constrained('licitaciones')->cascadeOnDelete();
            $t->unsignedInteger('numero');
            $t->string('origen', 20)->default('nuestra');                            // nuestra | otro_licitante | convocante
            $t->text('pregunta');
            $t->text('respuesta')->nullable();
            $t->boolean('afecta_propuesta')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['licitacion_id', 'numero']);
        });

        Schema::create('licitacion_requisitos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->constrained('licitaciones')->cascadeOnDelete();
            $t->string('sobre', 20);                                                 // legal | tecnico | economico
            $t->string('clave', 20)->nullable();
            $t->string('descripcion', 500);
            $t->string('fundamento', 100)->nullable();
            $t->boolean('obligatorio')->default(true);
            $t->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('fecha_compromiso')->nullable();
            $t->string('estatus', 20)->default('pendiente');                         // pendiente | en_proceso | listo | no_aplica
            $t->string('documento_id', 36)->nullable();                              // id del archivo en el expediente
            $t->text('notas')->nullable();
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
            $t->index(['licitacion_id', 'sobre']);
        });

        Schema::create('licitacion_garantias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->constrained('licitaciones')->cascadeOnDelete();
            $t->string('tipo', 20);                                                  // seriedad | anticipo | cumplimiento | vicios_ocultos | otra
            $t->string('forma', 20)->default('fianza');                              // fianza | cheque | carta_credito | otra
            $t->string('emisor', 150)->nullable();
            $t->string('numero', 100)->nullable();
            $t->decimal('monto', 16, 2);
            $t->decimal('porcentaje', 5, 2)->nullable();
            $t->date('fecha_emision')->nullable();
            $t->date('vigencia_hasta')->nullable();
            $t->string('estatus', 20)->default('en_tramite');                        // en_tramite | vigente | devuelta | liberada | cancelada | ejecutada
            $t->string('documento_id', 36)->nullable();
            $t->text('notas')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['estatus', 'vigencia_hasta']);
        });

        Schema::create('licitacion_participantes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('licitacion_id')->constrained('licitaciones')->cascadeOnDelete();
            $t->string('empresa', 255);
            $t->string('rfc', 13)->nullable();
            $t->boolean('es_nuestra')->default(false);
            $t->decimal('monto_propuesta', 16, 2)->nullable();
            $t->boolean('solvente_tecnica')->nullable();
            $t->boolean('solvente_economica')->nullable();
            $t->text('motivo_descalificacion')->nullable();
            $t->boolean('ganador')->default(false);
            $t->timestamps();
        });

        Schema::table('proyecto_partidas', function (Blueprint $t) {
            $t->decimal('precio_venta', 14, 2)->nullable()->after('precio_unitario');
        });
    }

    public function down(): void
    {
        Schema::table('proyecto_partidas', fn (Blueprint $t) => $t->dropColumn('precio_venta'));
        foreach (['licitacion_participantes', 'licitacion_garantias', 'licitacion_requisitos', 'licitacion_aclaraciones', 'licitacion_eventos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('licitaciones', function (Blueprint $t) {
            $t->dropConstrainedForeignId('fallo_por');
            $t->dropColumn(['tipo_procedimiento', 'ley_aplicable', 'ambito', 'municipio', 'area_convocante', 'modalidad_contrato', 'criterio_evaluacion',
                'medio', 'numero_plataforma', 'url_convocatoria', 'origen_recursos', 'capital_contable_minimo', 'costo_bases', 'plazo_ejecucion_dias',
                'pct_seriedad', 'pct_anticipo_inicio', 'pct_anticipo_materiales', 'pct_cumplimiento', 'pct_vicios_ocultos',
                'fallo_fecha', 'fallo_resultado', 'fallo_referencia', 'fallo_monto', 'fallo_ganador', 'fallo_observaciones']);
        });
        DB::table('licitaciones')->whereIn('estado', ['Desierta', 'Cancelada'])->update(['estado' => 'No Adjudicada']);
        $this->estados(array_slice(self::ESTADOS, 0, 5));
    }

    private function estados(array $estados): void
    {
        if (DB::getDriverName() !== 'pgsql') return;
        DB::statement('ALTER TABLE licitaciones DROP CONSTRAINT IF EXISTS licitaciones_estado_check');
        $lista = implode(', ', array_map(fn ($e) => "'" . $e . "'::character varying", $estados));
        DB::statement("ALTER TABLE licitaciones ADD CONSTRAINT licitaciones_estado_check CHECK (((estado)::text = ANY ((ARRAY[$lista])::text[])))");
    }
};

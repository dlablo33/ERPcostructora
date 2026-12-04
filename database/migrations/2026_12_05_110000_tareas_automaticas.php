<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tareas: las automáticas se identifican por `clave` (tipo:registro) para abrirse y cerrarse solas
 * según el estado del registro; pueden asignarse a una persona o a un rol (cualquiera del rol la toma).
 * `tarea_reglas` guarda, por tipo automático, el responsable, los días para vencer y si está activo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflow_tasks', function (Blueprint $t) {
            if (!Schema::hasColumn('workflow_tasks', 'clave')) $t->string('clave', 150)->nullable()->index();
            if (!Schema::hasColumn('workflow_tasks', 'origen')) $t->string('origen', 10)->default('manual');
            if (!Schema::hasColumn('workflow_tasks', 'assigned_role')) $t->string('assigned_role', 60)->nullable();
            if (!Schema::hasColumn('workflow_tasks', 'url')) $t->string('url', 500)->nullable();
            if (!Schema::hasColumn('workflow_tasks', 'completed_by')) $t->unsignedBigInteger('completed_by')->nullable();
            if (!Schema::hasColumn('workflow_tasks', 'tags')) $t->json('tags')->nullable();
            $t->index(['assigned_to', 'status'], 'workflow_tasks_asignado_estado_idx');
        });

        // Tareas de un rol (sin persona), generadas por el sistema (sin creador) o manuales sin registro
        foreach (['assigned_to', 'created_by', 'record_id'] as $c) {
            DB::statement("ALTER TABLE workflow_tasks ALTER COLUMN $c DROP NOT NULL");
        }
        DB::statement('ALTER TABLE workflow_logs ALTER COLUMN user_id DROP NOT NULL');

        Schema::create('tarea_reglas', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 80)->unique();
            $t->string('rol', 60)->nullable();          // rol responsable (la tarea queda disponible para todo el rol)
            $t->unsignedBigInteger('usuario_id')->nullable(); // o una persona fija
            $t->unsignedSmallInteger('dias')->default(2);   // días para vencer desde que se abre
            $t->string('prioridad', 10)->default('medium');
            $t->boolean('activo')->default(true);
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarea_reglas');
        Schema::table('workflow_tasks', function (Blueprint $t) {
            $t->dropIndex('workflow_tasks_asignado_estado_idx');
            $t->dropColumn(['clave', 'origen', 'assigned_role', 'url', 'completed_by', 'tags']);
        });
    }
};

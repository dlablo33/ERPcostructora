<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Motor de notificaciones: la tabla `notifications` (la que lee la campana) gana columnas para
 * evento, módulo, enlace, deduplicación y canales enviados; se agregan las reglas por evento
 * (quién recibe y por qué canal) y las preferencias por usuario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $t) {
            if (!Schema::hasColumn('notifications', 'evento')) $t->string('evento', 80)->nullable()->index();
            if (!Schema::hasColumn('notifications', 'modulo')) $t->string('modulo', 40)->nullable();
            if (!Schema::hasColumn('notifications', 'url')) $t->string('url', 500)->nullable();
            if (!Schema::hasColumn('notifications', 'clave')) $t->string('clave', 191)->nullable();
            if (!Schema::hasColumn('notifications', 'prioridad')) $t->string('prioridad', 10)->default('normal');
            if (!Schema::hasColumn('notifications', 'push_enviado_at')) $t->timestamp('push_enviado_at')->nullable();
            if (!Schema::hasColumn('notifications', 'email_enviado_at')) $t->timestamp('email_enviado_at')->nullable();
            if (!Schema::hasColumn('notifications', 'para_resumen')) $t->boolean('para_resumen')->default(false);
            $t->index(['user_id', 'clave'], 'notifications_user_clave_idx');
            $t->index(['user_id', 'read_at'], 'notifications_user_read_idx');
        });

        Schema::create('notificacion_reglas', function (Blueprint $t) {
            $t->id();
            $t->string('evento', 80)->unique();
            $t->json('roles')->nullable();              // valores de users.rol que reciben el evento
            $t->json('usuarios')->nullable();           // ids de usuarios adicionales
            $t->boolean('incluir_involucrados')->default(true); // responsable / asignado / creador del registro
            $t->boolean('canal_sistema')->default(true);
            $t->boolean('canal_push')->default(false);
            $t->boolean('canal_email')->default(false);
            $t->string('prioridad', 10)->default('normal');
            $t->boolean('activo')->default(true);
            $t->foreignId('updated_by')->nullable();
            $t->timestamps();
        });

        Schema::create('notificacion_preferencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->index();
            $t->string('evento', 80);                   // '*' = preferencias generales
            $t->boolean('silenciar')->default(false);
            $t->boolean('push')->nullable();            // null = lo que diga la regla
            $t->boolean('email')->nullable();
            $t->boolean('resumen_diario')->default(false); // solo en '*': juntar los correos en uno diario
            $t->timestamps();
            $t->unique(['user_id', 'evento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacion_preferencias');
        Schema::dropIfExists('notificacion_reglas');
        Schema::table('notifications', function (Blueprint $t) {
            $t->dropIndex('notifications_user_clave_idx');
            $t->dropIndex('notifications_user_read_idx');
            $t->dropColumn(['evento', 'modulo', 'url', 'clave', 'prioridad', 'push_enviado_at', 'email_enviado_at', 'para_resumen']);
        });
    }
};

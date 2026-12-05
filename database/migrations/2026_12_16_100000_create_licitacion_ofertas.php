<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licitacion_ofertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('licitacion_id')->constrained('licitaciones')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('moneda', 3);
            $table->json('conceptos');
            $table->decimal('costo', 16, 2);
            $table->decimal('importe', 16, 2);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('presentada_at')->nullable();
            $table->foreignId('presentada_por')->nullable()->constrained('users');
            $table->string('acuse')->nullable();
            $table->timestamp('adjudicada_at')->nullable();
            $table->foreignId('adjudicada_por')->nullable()->constrained('users');
            $table->string('referencia_fallo')->nullable();
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['licitacion_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licitacion_ofertas');
    }
};

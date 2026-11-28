<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes de la comunidad: un usuario verificado puede marcar un sector, zona, vía,
 * boulder o comentario para que un admin lo revise (bandeja en el panel admin).
 * No borra nada por sí solo: es solo el canal de aviso hacia la moderación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            // Quien reporta (se conserva el reporte si el usuario se elimina)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Alias del morph map: spot | zone | route | boulder | comment
            $table->string('reportable_type', 20);
            $table->unsignedBigInteger('reportable_id');
            // Información incorrecta | Vandalismo | Contenido inapropiado | Otro
            $table->string('reason', 40);
            $table->text('details')->nullable();
            // pendiente | resuelto | descartado
            $table->string('status', 20)->default('pendiente')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['reportable_type', 'reportable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};

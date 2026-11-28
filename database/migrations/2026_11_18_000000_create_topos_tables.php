<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Topo interactivo (ADR-006): fotos limpias por zona (topos) y, encima, las líneas de cada vía/boulder
 * guardadas como datos (topo_lines). Coordenadas normalizadas 0–1 respecto de la foto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->string('image');
            // Tamaño real de la foto guardada (px): viewBox del SVG
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('caption', 120)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['zone_id', 'position']);
        });

        Schema::create('topo_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topo_id')->constrained('topos')->cascadeOnDelete();
            // Alias del morph map: route | boulder
            $table->string('climbable_type', 20);
            $table->unsignedBigInteger('climbable_id');
            // [[x, y], [x, y, 1], ...] normalizados 0–1; el 1 marca oculto el tramo que empieza en ese punto
            $table->json('points');
            // {start: foot|sit|null, end: anchor|top|null}
            $table->json('markers')->nullable();
            // [x, y] del número; null = automático en el primer punto
            $table->json('label')->nullable();
            // Variante: nace de otra línea del mismo topo
            $table->foreignId('branch_of_id')->nullable()->constrained('topo_lines')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Una línea por vía en cada foto
            $table->unique(['topo_id', 'climbable_type', 'climbable_id']);
            $table->index(['climbable_type', 'climbable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topo_lines');
        Schema::dropIfExists('topos');
    }
};

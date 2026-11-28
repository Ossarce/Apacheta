<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Miniatura (lado mayor 400 px) de cada foto de topo: portada de la zona en el sector (8.8rem) y tarjetas de
 * «Fotos del topo». Antes se descargaba la versión de 1200 px (~200 KB) para mostrarla a 88 px.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topos', function (Blueprint $table) {
            $table->string('image_thumb')->nullable()->after('image_sm');
        });
    }

    public function down(): void
    {
        Schema::table('topos', function (Blueprint $table) {
            $table->dropColumn('image_thumb');
        });
    }
};

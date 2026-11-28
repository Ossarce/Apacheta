<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versión liviana (lado mayor 1200 px) de cada foto de topo: en el teléfono, a veces con poca señal,
 * la zona carga esta en vez de la original (srcset). null = la foto ya era chica o es anterior a esta columna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topos', function (Blueprint $table) {
            $table->string('image_sm')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('topos', function (Blueprint $table) {
            $table->dropColumn('image_sm');
        });
    }
};

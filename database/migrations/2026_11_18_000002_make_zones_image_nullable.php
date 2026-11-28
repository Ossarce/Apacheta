<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La portada de una zona sale de su topo (primera foto). zones.image queda solo como respaldo de las zonas
 * antiguas que aún no tienen topo; las zonas nuevas no la usan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
        });
    }
};

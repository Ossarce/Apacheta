<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La bio se valida y se cuenta hasta 300 caracteres, pero la columna era string (255): en MySQL estricto una bio
 * de 256–300 caracteres fallaba al guardar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('bio', 300)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('bio')->nullable()->change();
        });
    }
};

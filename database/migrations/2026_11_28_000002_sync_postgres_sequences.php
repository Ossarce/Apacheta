<?php

use App\Support\DatabaseSequences;
use Illuminate\Database\Migrations\Migration;

/**
 * Postgres: migraciones anteriores insertan con id explícito (roles 1–3 en add_moderation). Sin esto, el primer
 * rol creado desde el panel chocaría con el id 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        DatabaseSequences::sync();
    }

    public function down(): void
    {
        //
    }
};

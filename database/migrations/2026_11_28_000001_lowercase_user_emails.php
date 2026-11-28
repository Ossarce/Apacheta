<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Correos en minúscula: en Postgres "A@x.cl" y "a@x.cl" serían distintos (en MySQL eran iguales por la collation).
 * Si dos cuentas quedarían con el mismo correo, se detiene: hay que resolverlo a mano.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('users')
            ->selectRaw('lower(email) as normalized, count(*) as total')
            ->groupByRaw('lower(email)')
            ->havingRaw('count(*) > 1')
            ->pluck('normalized');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Correos repetidos sin distinguir mayúsculas: '.$duplicates->implode(', '));
        }

        DB::table('users')->whereRaw('email <> lower(email)')->update(['email' => DB::raw('lower(email)')]);
    }

    public function down(): void
    {
        // No se puede saber cómo estaba escrito cada correo
    }
};

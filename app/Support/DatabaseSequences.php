<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Postgres no adelanta el contador de ids cuando se inserta con id explícito (MySQL sí): después de un insert así,
 * el próximo create() chocaría con un id existente. sync() deja cada secuencia en el id máximo de su tabla.
 * En otros motores no hace nada.
 */
class DatabaseSequences
{
    /** @param  array<int, string>|null  $tables  null: todas las tablas con columna id serial */
    public static function sync(?array $tables = null): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables ??= collect(DB::select(
            "SELECT table_name FROM information_schema.columns
             WHERE table_schema = current_schema() AND column_name = 'id' AND column_default LIKE 'nextval%'"
        ))->pluck('table_name')->all();

        foreach ($tables as $table) {
            $sequence = DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS name', [$table, 'id'])?->name;
            if ($sequence) {
                $wrapped = DB::getQueryGrammar()->wrapTable($table);
                DB::statement("SELECT setval(?, COALESCE((SELECT MAX(id) FROM {$wrapped}), 1), (SELECT MAX(id) IS NOT NULL FROM {$wrapped}))", [$sequence]);
            }
        }
    }
}

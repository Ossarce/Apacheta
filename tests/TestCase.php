<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Freno antes de que RefreshDatabase vacíe la base: solo SQLite en memoria o una base llamada "testing".
     * Así los tests nunca borran la base de desarrollo, aunque cambie phpunit.xml o el .env.
     * Va en setUpTraits (de la clase base) y no en beforeRefreshingDatabase: ese lo define el trait, y el método
     * del trait reemplazaría a este sin avisar.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if (! ($connection === 'sqlite' && $database === ':memory:') && $database !== 'testing') {
            fwrite(STDERR, "\nTests detenidos: apuntan a la base «{$database}» ({$connection}). Solo se permite SQLite en memoria o «testing».\n");
            exit(1);
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Roles fijos de la app (1 superusuario, 2 moderador, 3 usuario): los usuarios los necesitan por FK.
        // La migración de moderación ya los inserta; esto cubre una base sin ella.
        if (Schema::hasTable('roles') && DB::table('roles')->count() === 0) {
            DB::table('roles')->insert([
                ['id' => 1, 'role' => 'superusuario'],
                ['id' => 2, 'role' => 'moderador'],
                ['id' => 3, 'role' => 'usuario'],
            ]);
        }
    }
}

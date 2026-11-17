<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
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

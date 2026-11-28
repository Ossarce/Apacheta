<?php

namespace Database\Seeders;

use App\Support\DatabaseSequences;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ids fijos: User::ROLE_SUPERUSER (1), ROLE_MODERATOR (2), ROLE_USER (3, default de users.role_id).
        // La migración add_moderation ya los crea: upsert para no duplicarlos.
        DB::table('roles')->upsert([
            ['id' => 1, 'role' => 'superusuario', 'created_at' => Carbon::now()],
            ['id' => 2, 'role' => 'moderador', 'created_at' => Carbon::now()],
            ['id' => 3, 'role' => 'usuario', 'created_at' => Carbon::now()],
        ], ['id'], ['role']);

        // Postgres: con ids explícitos el contador no avanza solo
        DatabaseSequences::sync(['roles']);
    }
}

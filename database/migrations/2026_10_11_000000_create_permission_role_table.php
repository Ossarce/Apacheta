<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permisos por rol: el catálogo de permisos vive en config/permissions.php (lo que el código
 * sabe verificar); esta tabla guarda qué permisos tiene cada rol. Semilla: el superusuario (1)
 * recibe todos (además tiene bypass en User::hasPermission) y el moderador (2), la moderación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('permission', 60);
            $table->unique(['role_id', 'permission']);
        });

        $permissions = array_keys(array_merge(...array_values(config('permissions.groups'))));

        foreach ($permissions as $permission) {
            DB::table('permission_role')->insert(['role_id' => 1, 'permission' => $permission]);
        }
        DB::table('permission_role')->insert(['role_id' => 2, 'permission' => 'moderacion.gestionar']);
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
    }
};

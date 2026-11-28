<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El blog sale del panel /admin: blog.gestionar se divide en blog.escribir (propios) y
 * blog.editar-todos (de cualquier autor). Los roles que lo tenían reciben ambos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roles = DB::table('permission_role')->where('permission', 'blog.gestionar')->pluck('role_id');

        foreach ($roles as $role) {
            foreach (['blog.escribir', 'blog.editar-todos'] as $permission) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission' => $permission]);
            }
        }

        DB::table('permission_role')->where('permission', 'blog.gestionar')->delete();
    }

    public function down(): void
    {
        $roles = DB::table('permission_role')->where('permission', 'blog.escribir')->pluck('role_id');

        foreach ($roles as $role) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission' => 'blog.gestionar']);
        }

        DB::table('permission_role')->whereIn('permission', ['blog.escribir', 'blog.editar-todos'])->delete();
    }
};

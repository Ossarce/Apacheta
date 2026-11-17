<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moderación comunitaria:
 * - Roles fijos: 1 superusuario (ex admin), 2 moderador, 3 usuario (default de users.role_id).
 * - reports.resolution_note: qué hizo el moderador al cerrar el reporte.
 * - Comentarios con papelera (soft delete) y quién los eliminó, para auditar y restaurar.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Instalaciones hechas con el RoleSeeder antiguo tenían "2 = user": esos usuarios son
        // usuarios comunes, no moderadores, así que pasan al 3 antes de renombrar el rol.
        $legacyUserRole = DB::table('roles')->where('id', 2)->where('role', 'user')->exists();

        foreach ([1 => 'superusuario', 2 => 'moderador', 3 => 'usuario'] as $id => $role) {
            DB::table('roles')->updateOrInsert(['id' => $id], ['role' => $role, 'updated_at' => now()]);
        }

        if ($legacyUserRole) {
            DB::table('users')->where('role_id', 2)->update(['role_id' => 3]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->default(3)->change();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->text('resolution_note')->nullable()->after('status');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('resolution_note');
        });

        DB::table('roles')->where('id', 1)->update(['role' => 'admin']);
    }
};

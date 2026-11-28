<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Edición comunitaria de sectores: papelera (soft deletes) en sectores, zonas, vías y boulders,
 * y registro de actividad (quién cambió qué y cuándo) para auditar y revertir.
 */
return new class extends Migration
{
    private array $tables = ['spots', 'zones', 'climbing_routes', 'boulders'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Alias del morph map: spot | zone | route | boulder
            $table->string('subject_type', 20);
            $table->unsignedBigInteger('subject_id');
            // Sector al que pertenece el registro (historial por sector sin recorrer el árbol)
            $table->unsignedBigInteger('spot_id')->nullable()->index();
            // created | updated | deleted | restored | reverted
            $table->string('event', 20);
            // {campo: [antes, después]}
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');

        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

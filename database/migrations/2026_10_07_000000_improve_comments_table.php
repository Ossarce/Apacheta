<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comentarios: alias cortos en commentable_type (morph map en AppServiceProvider),
 * índice para listar los comentarios de un sector/entrada y limpieza de huérfanos.
 */
return new class extends Migration
{
    private array $types = [
        'App\\Models\\Spot' => 'spot',
        'App\\Models\\Entry' => 'entry',
    ];

    public function up(): void
    {
        foreach ($this->types as $class => $alias) {
            DB::table('comments')->where('commentable_type', $class)->update(['commentable_type' => $alias]);
        }

        // Comentarios de sectores/entradas que ya no existen (el polimórfico no tiene FK).
        // Las respuestas caen por la FK parent_id (cascade).
        DB::table('comments')->where('commentable_type', 'spot')
            ->whereNotIn('commentable_id', DB::table('spots')->select('id'))->delete();
        DB::table('comments')->where('commentable_type', 'entry')
            ->whereNotIn('commentable_id', DB::table('entries')->select('id'))->delete();

        Schema::table('comments', function (Blueprint $table) {
            $table->index(['commentable_type', 'commentable_id'], 'comments_commentable_index');
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex('comments_commentable_index');
        });

        foreach ($this->types as $class => $alias) {
            DB::table('comments')->where('commentable_type', $alias)->update(['commentable_type' => $class]);
        }
    }
};

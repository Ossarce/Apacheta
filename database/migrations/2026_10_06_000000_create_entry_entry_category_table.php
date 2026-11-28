<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un artículo puede tener varias etiquetas: las categorías (entry_categories) pasan a ser
 * etiquetas en una tabla pivote. Se copia la categoría actual de cada artículo y se elimina
 * entries.category_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entry_entry_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('entry_category_id')->constrained('entry_categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['entry_id', 'entry_category_id']);
        });

        // Portable (MySQL y SQLite de los tests)
        DB::table('entry_entry_category')->insertUsing(
            ['entry_id', 'entry_category_id', 'created_at', 'updated_at'],
            DB::table('entries')->whereNotNull('category_id')
                ->select('id', 'category_id', DB::raw('CURRENT_TIMESTAMP'), DB::raw('CURRENT_TIMESTAMP'))
        );

        Schema::table('entries', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('user_id')
                ->constrained('entry_categories')->nullOnDelete();
        });

        // Vuelve a una sola categoría: la primera etiqueta de cada artículo (portable, sin UPDATE … JOIN)
        DB::table('entry_entry_category')
            ->select('entry_id', DB::raw('MIN(entry_category_id) AS category_id'))
            ->groupBy('entry_id')
            ->get()
            ->each(fn ($row) => DB::table('entries')->where('id', $row->entry_id)->update(['category_id' => $row->category_id]));

        Schema::dropIfExists('entry_entry_category');
    }
};

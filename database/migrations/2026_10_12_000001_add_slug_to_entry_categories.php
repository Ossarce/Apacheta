<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Etiquetas del blog sin duplicados: slug único (sin mayúsculas, tildes, espacios ni guiones) y
 * nombre en minúsculas. Las que ya chocan se fusionan en la más antigua antes del índice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_categories', function (Blueprint $table) {
            $table->string('slug', 60)->nullable()->after('category_name');
        });

        $keep = []; // slug => id que se conserva

        foreach (DB::table('entry_categories')->orderBy('id')->get() as $tag) {
            $name = Str::of($tag->category_name)->squish()->lower()->value();
            $slug = Str::slug($name) ?: "etiqueta-{$tag->id}";

            if (! isset($keep[$slug])) {
                $keep[$slug] = $tag->id;
                DB::table('entry_categories')->where('id', $tag->id)->update(['category_name' => $name, 'slug' => $slug]);
                continue;
            }

            // Duplicada: sus artículos pasan a la conservada (sin repetir el par del unique) y se borra
            $target = $keep[$slug];
            $already = DB::table('entry_entry_category')->where('entry_category_id', $target)->pluck('entry_id');
            DB::table('entry_entry_category')->where('entry_category_id', $tag->id)
                ->whereNotIn('entry_id', $already)->update(['entry_category_id' => $target]);
            DB::table('entry_categories')->where('id', $tag->id)->delete();
        }

        Schema::table('entry_categories', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('entry_categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

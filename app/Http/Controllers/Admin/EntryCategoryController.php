<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pool de etiquetas del blog (/admin/etiquetas-blog). Se crean solas al escribir artículos
 * (Blog\EntryController); aquí se curan: renombrar, fusionar duplicadas y eliminar las que sobran.
 */
class EntryCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $unused = $request->query('estado') === 'sin-uso';
        $slug = EntryCategory::keyFor($search);

        $tags = EntryCategory::query()
            ->withCount('entries')
            ->when($slug !== '', fn ($q) => $q->where('slug', 'like', "%{$slug}%"))
            ->when($unused, fn ($q) => $q->doesntHave('entries'))
            ->orderBy('category_name')
            ->paginate(30)
            ->withQueryString();

        // Posibles duplicadas (plural o error de tipeo) de cada etiqueta de la página, para fusionarlas
        $similar = $tags->getCollection()
            ->mapWithKeys(fn ($tag) => [$tag->id => EntryCategory::similarTo($tag->category_name, 2, $tag->id)]);

        $counts = [
            'todas' => EntryCategory::count(),
            'sin-uso' => EntryCategory::doesntHave('entries')->count(),
        ];
        $allTags = EntryCategory::orderBy('category_name')->get(['id', 'category_name']);

        return view('admin.tags.index', compact('tags', 'search', 'unused', 'counts', 'similar', 'allTags'));
    }

    public function update(Request $request, EntryCategory $tag)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:' . EntryCategory::MAX_LENGTH, function ($attribute, $value, $fail) use ($tag) {
                if (EntryCategory::keyFor($value) === '') {
                    $fail('La etiqueta debe tener al menos una letra o número.');
                } elseif (($other = EntryCategory::findByName($value)) && ! $other->is($tag)) {
                    $fail("Ya existe la etiqueta «{$other->category_name}»: fusiónalas en vez de renombrar.");
                }
            }],
        ]);

        $tag->update(['category_name' => $data['name']]);
        toast("Etiqueta renombrada a «{$tag->category_name}».");

        return back();
    }

    // Los artículos de $tag pasan a la etiqueta destino y $tag se elimina
    public function merge(Request $request, EntryCategory $tag)
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', Rule::exists('entry_categories', 'id'), Rule::notIn([$tag->id])],
        ], [
            'target_id.not_in' => 'Elige una etiqueta distinta.',
        ]);

        $target = EntryCategory::findOrFail($data['target_id']);

        DB::transaction(function () use ($tag, $target) {
            $target->entries()->syncWithoutDetaching($tag->entries()->pluck('entries.id'));
            $tag->delete();
        });

        toast("«{$tag->category_name}» fusionada en «{$target->category_name}».");

        return back();
    }

    public function destroy(EntryCategory $tag)
    {
        $tag->delete(); // el pivote cae en cascada: los artículos solo pierden esta etiqueta
        toast("Etiqueta «{$tag->category_name}» eliminada.");

        return back();
    }
}

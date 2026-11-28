<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Rules\MaxPixels;
use App\Models\Entry;
use App\Models\EntryCategory;
use App\Support\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Escribir en el blog (fuera de /admin): permisos blog.escribir y blog.editar-todos (EntryPolicy).
 * Las etiquetas llegan como nombres: se reutilizan las del pool o se crean (EntryCategory::resolveNames).
 */
class EntryController extends Controller
{
    public const MAX_TAGS = 8;

    // Mis artículos (con blog.editar-todos, chip "Todos")
    public function mine(Request $request)
    {
        Gate::authorize('create', Entry::class);

        $user = $request->user();
        $canEditAll = $user->hasPermission('blog.editar-todos');
        $all = $canEditAll && $request->query('autor') === 'todos';
        $search = trim((string) $request->query('q', ''));

        $entries = Entry::query()
            ->unless($all, fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', fn ($q) => $q->whereSearch('title', $search))
            ->with(['tags', 'user'])
            ->withCount('comments')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = $canEditAll ? [
            'mios' => Entry::where('user_id', $user->id)->count(),
            'todos' => Entry::count(),
        ] : null;

        return view('blog.mine', compact('entries', 'search', 'all', 'canEditAll', 'counts'));
    }

    public function create()
    {
        Gate::authorize('create', Entry::class);

        return view('blog.form', ['entry' => new Entry]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Entry::class);
        $data = $this->validated($request);

        $entry = new Entry;
        $entry->user_id = Auth::id();
        $entry->title = $data['title'];
        $entry->description = $data['description'];
        $entry->image = ImageUploader::storeCover($request->file('entry.image'), ImageUploader::BLOG);

        DB::transaction(function () use ($entry, $data) {
            $entry->save();
            $entry->tags()->sync(EntryCategory::resolveNames($data['tags']));
        });

        toast('¡Artículo publicado!');

        return redirect()->route('public.entry', $entry->id);
    }

    public function edit(Entry $entry)
    {
        Gate::authorize('update', $entry);
        $entry->load('tags');

        return view('blog.form', compact('entry'));
    }

    public function update(Request $request, Entry $entry)
    {
        Gate::authorize('update', $entry);
        $data = $this->validated($request, $entry);

        $entry->title = $data['title'];
        $entry->description = $data['description'];

        // El blog no tiene historial: la imagen anterior se borra al reemplazarla
        $previousImage = null;
        if ($request->hasFile('entry.image')) {
            $previousImage = $entry->image;
            $entry->image = ImageUploader::storeCover($request->file('entry.image'), ImageUploader::BLOG);
        }

        DB::transaction(function () use ($entry, $data) {
            $entry->save();
            $entry->tags()->sync(EntryCategory::resolveNames($data['tags']));
        });

        if ($previousImage) {
            ImageUploader::deleteCover(ImageUploader::BLOG, $previousImage);
        }

        toast('Artículo actualizado.');

        return redirect()->route('public.entry', $entry->id);
    }

    public function destroy(Entry $entry)
    {
        Gate::authorize('delete', $entry);

        $entry->delete(); // Entry::booted borra la imagen y cierra sus reportes

        toast("Artículo «{$entry->title}» eliminado.");

        return redirect()->route('blog.mine');
    }

    /**
     * Autocompletado del campo de etiquetas: coincidencias del pool (las más usadas primero),
     * la etiqueta que ya existe con ese nombre (exact) y, si no existe, las parecidas (similar).
     */
    public function suggestTags(Request $request)
    {
        Gate::authorize('create', Entry::class);

        $term = Str::limit(trim((string) $request->query('q', '')), EntryCategory::MAX_LENGTH, '');
        $slug = EntryCategory::keyFor($term);

        $matches = EntryCategory::query()
            ->when($slug !== '', fn ($q) => $q->whereSearch('slug', $slug))
            ->withCount('entries')
            ->orderByDesc('entries_count')
            ->orderBy('category_name')
            ->take(8)
            ->get();

        $exact = $slug === '' ? null : EntryCategory::findByName($term);
        $similar = $exact || $slug === '' ? collect() : EntryCategory::similarTo($term);

        $format = fn (EntryCategory $tag) => [
            'id' => $tag->id,
            'name' => $tag->category_name,
            'slug' => $tag->slug,
            'count' => $tag->entries_count ?? null,
        ];

        return response()->json([
            'matches' => $matches->map($format)->values(),
            'exact' => $exact ? $format($exact) : null,
            'similar' => $similar->map($format)->values(),
        ]);
    }

    /**
     * Las etiquetas llegan como array de nombres (campo con JS) o como texto separado por comas
     * (sin JS); se normalizan a array antes de validar.
     */
    private function validated(Request $request, ?Entry $entry = null): array
    {
        $tags = $request->input('entry.tags');
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }
        $tags = collect((array) $tags)
            ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
            ->unique(fn ($tag) => EntryCategory::keyFor($tag))
            ->values()
            ->all();
        $request->merge(['entry' => array_merge($request->input('entry', []), ['tags' => $tags])]);

        $data = $request->validate([
            'entry.title' => ['required', 'string', 'max:150'],
            'entry.tags' => ['required', 'array', 'min:1', 'max:'.self::MAX_TAGS],
            'entry.tags.*' => ['string', 'max:'.EntryCategory::MAX_LENGTH, function ($attribute, $value, $fail) {
                if (EntryCategory::keyFor($value) === '') {
                    $fail('Cada etiqueta debe tener al menos una letra o número.');
                }
            }],
            'entry.image' => [$entry ? 'nullable' : 'required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', new MaxPixels],
            'entry.description' => ['required', 'string', 'min:50'],
        ], [
            'entry.tags.required' => 'Agrega al menos una etiqueta.',
            'entry.tags.min' => 'Agrega al menos una etiqueta.',
            'entry.tags.max' => 'Usa como máximo '.self::MAX_TAGS.' etiquetas.',
            'entry.tags.*.max' => 'Cada etiqueta puede tener hasta '.EntryCategory::MAX_LENGTH.' caracteres.',
            'entry.description.min' => 'El contenido debe tener al menos 50 caracteres.',
        ]);

        return $data['entry'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// Etiqueta del blog (en la interfaz "etiqueta"). Pool compartido: al escribir un artículo se reutiliza
// la existente si coincide sin importar mayúsculas, tildes, espacios ni guiones (slug único); si no, se crea.
class EntryCategory extends Model
{
    use HasFactory;

    public const MAX_LENGTH = 40;

    protected $fillable = ['category_name', 'slug'];

    protected static function booted(): void
    {
        static::saving(function (EntryCategory $tag) {
            $tag->category_name = static::normalizeName($tag->category_name);
            $tag->slug = static::keyFor($tag->category_name);
        });
    }

    // *** Helper Methods ***

    // Nombre guardado: minúsculas y espacios colapsados ("  Escalada   EN hielo" → "escalada en hielo")
    public static function normalizeName(string $name): string
    {
        return Str::of($name)->squish()->lower()->value();
    }

    // Clave de comparación: "Escalada Deportíva", "escalada-deportiva" → "escalada-deportiva"
    public static function keyFor(string $name): string
    {
        return Str::slug($name);
    }

    public static function findByName(string $name): ?self
    {
        $slug = static::keyFor($name);

        return $slug === '' ? null : static::where('slug', $slug)->first();
    }

    /**
     * Ids de las etiquetas para estos nombres: reutiliza las existentes y crea las nuevas.
     * Ignora vacías y repetidas en el mismo envío. createOrFirst se apoya en el unique del slug,
     * así dos artículos que crean la misma etiqueta a la vez no la duplican.
     */
    public static function resolveNames(array $names): Collection
    {
        return collect($names)
            ->filter(fn ($name) => is_string($name))
            ->map(fn ($name) => static::normalizeName($name))
            ->filter(fn ($name) => static::keyFor($name) !== '')
            ->unique(fn ($name) => static::keyFor($name))
            ->map(fn ($name) => static::createOrFirst(['slug' => static::keyFor($name)], ['category_name' => $name])->id)
            ->values();
    }

    /**
     * Etiquetas parecidas (plural o error de tipeo) que no son la misma: para sugerir
     * "¿Quisiste decir…?" sin imponerla. El pool es chico, se compara en memoria.
     */
    public static function similarTo(string $name, int $limit = 3, ?int $exceptId = null): Collection
    {
        $slug = static::keyFor($name);
        if ($slug === '') {
            return collect();
        }

        $tolerance = strlen($slug) < 8 ? 1 : 2;

        return static::query()
            ->where('slug', '!=', $slug)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->get(['id', 'category_name', 'slug'])
            ->map(fn ($tag) => [$tag, static::samePlural($tag->slug, $slug) ? 0 : levenshtein($tag->slug, $slug)])
            ->filter(fn ($pair) => $pair[1] <= $tolerance)
            ->sortBy(fn ($pair) => $pair[1])
            ->take($limit)
            ->map(fn ($pair) => $pair[0])
            ->values();
    }

    // Misma etiqueta salvo plurales, palabra por palabra: "vias-largas"/"via-larga", "paredes"/"pared"
    private static function samePlural(string $a, string $b): bool
    {
        $wordsA = explode('-', $a);
        $wordsB = explode('-', $b);
        if (count($wordsA) !== count($wordsB)) {
            return false;
        }

        foreach ($wordsA as $i => $word) {
            if (! array_intersect(static::singularForms($word), static::singularForms($wordsB[$i]))) {
                return false;
            }
        }

        return true;
    }

    // La palabra y sus posibles singulares: "clases" → [clases, clase, clas]
    private static function singularForms(string $word): array
    {
        $forms = [$word];
        if (strlen($word) > 3 && str_ends_with($word, 's')) {
            $forms[] = substr($word, 0, -1);
            if (str_ends_with($word, 'es')) {
                $forms[] = substr($word, 0, -2);
            }
        }

        return $forms;
    }

    // *** Relationships ***
    // Artículos con esta etiqueta
    public function entries()
    {
        return $this->belongsToMany(Entry::class, 'entry_entry_category')->withTimestamps();
    }
}

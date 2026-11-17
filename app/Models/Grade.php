<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Grado de un sistema de graduación. "difficulty" es la escala común de la disciplina
 * (ver GradeSeeder): ordena, filtra por rango y convierte entre sistemas.
 * Retirado (papelera) deja de ser asignable, pero las vías/boulders que lo tienen lo siguen mostrando.
 */
class Grade extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = ['grade_system_id', 'name', 'difficulty'];

    protected $casts = [
        'difficulty' => 'integer',
    ];

    public function auditVisibility(): string
    {
        return 'admin';
    }

    // *** Relationships ***
    public function system()
    {
        return $this->belongsTo(GradeSystem::class, 'grade_system_id')->withTrashed();
    }

    public function boulders()
    {
        return $this->hasMany(Boulder::class);
    }

    public function climbingRoutes()
    {
        return $this->hasMany(ClimbingRoute::class);
    }

    // *** Scopes ***

    /** Grados que se pueden asignar: no retirados y de un sistema activo de la disciplina. */
    public function scopeAssignable(Builder $query, string $discipline): void
    {
        $query->whereHas('system', fn ($system) => $system->whereNull('deleted_at')->where('discipline', $discipline));
    }

    // *** Helpers ***

    public function discipline(): string
    {
        return $this->system->discipline;
    }

    /** Banda de dificultad (easy | medium | hard | elite) según config/grades.php. */
    public function band(): string
    {
        $band = 'easy';
        foreach (config('grades.bands.'.$this->discipline(), []) as $name => $from) {
            if ($this->difficulty >= $from) {
                $band = $name;
            }
        }

        return $band;
    }

    public function bandLabel(): string
    {
        return config('grades.band_labels.'.$this->band());
    }

    /** Vías/boulders (incluida la papelera) que lo usan. */
    public function usageCount(): int
    {
        return ($this->boulders_count ?? $this->boulders()->withTrashed()->count())
            + ($this->climbing_routes_count ?? $this->climbingRoutes()->withTrashed()->count());
    }

    /** Grado activo de $system con la dificultad más cercana (en empate, el más fácil). */
    public function equivalentIn(GradeSystem $system): ?self
    {
        if ($system->id === $this->grade_system_id) {
            return $this;
        }

        return self::activeCatalog()
            ->where('grade_system_id', $system->id)
            ->sortBy([
                fn ($a, $b) => abs($a->difficulty - $this->difficulty) <=> abs($b->difficulty - $this->difficulty),
                fn ($a, $b) => $a->difficulty <=> $b->difficulty,
            ])
            ->first();
    }

    /**
     * Cómo mostrar el grado a $user: el original, o su equivalente si eligió otro sistema para la disciplina.
     *
     * @return array{label: string, converted: bool}
     */
    public function displayFor(?User $user): array
    {
        $preferred = $user?->preferredGradeSystem($this->discipline());
        $equivalent = $preferred ? $this->equivalentIn($preferred) : null;

        return $equivalent && $equivalent->id !== $this->id
            ? ['label' => $equivalent->name, 'converted' => true]
            : ['label' => $this->name, 'converted' => false];
    }

    /** Nombre con su sistema: "5.10a (YDS)". */
    public function fullName(): string
    {
        return "{$this->name} ({$this->system->name})";
    }

    /** Grados y sistemas activos (una consulta por request). */
    public static function activeCatalog(): Collection
    {
        return once(fn () => self::query()
            ->whereHas('system', fn ($system) => $system->whereNull('deleted_at'))
            ->with('system')
            ->orderBy('difficulty')
            ->get());
    }

    /**
     * Opciones para el select de grado: los asignables de la disciplina agrupados por sistema y ordenados por
     * dificultad. Si la vía/boulder ya tiene un grado retirado, se incluye para no perderlo al guardar.
     *
     * @return \Illuminate\Support\Collection<string, Collection<int, Grade>>
     */
    public static function optionsFor(string $discipline, ?int $currentId = null): \Illuminate\Support\Collection
    {
        $grades = self::assignable($discipline)->with('system')->orderBy('difficulty')->orderBy('id')->get();

        if ($currentId && ! $grades->contains('id', $currentId) && ($current = self::withTrashed()->with('system')->find($currentId))) {
            $grades->push($current);
        }

        return $grades->groupBy(fn ($grade) => $grade->system->name)->sortKeys();
    }

    /** Reglas de validación de grade_id para una disciplina. Se acepta el grado actual aunque esté retirado. */
    public static function rules(string $discipline, ?int $currentId = null): array
    {
        return ['nullable', 'integer', function ($attribute, $value, $fail) use ($discipline, $currentId) {
            if ($currentId && (int) $value === $currentId) {
                return;
            }
            if (! self::assignable($discipline)->whereKey($value)->exists()) {
                $fail('Elige un grado válido de la lista.');
            }
        }];
    }

    /** "1 boulder", "3 vías". */
    public static function climbCountText(int $count, string $discipline): string
    {
        $words = $discipline === 'boulder' ? ['boulder', 'boulders'] : ['vía', 'vías'];

        return $count.' '.($count === 1 ? $words[0] : $words[1]);
    }
}

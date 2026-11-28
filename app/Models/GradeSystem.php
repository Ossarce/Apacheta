<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sistema de graduación (V-scale, Fontainebleau, YDS, Francés…) de una disciplina.
 * Retirarlo (papelera) oculta sus grados de los formularios; lo ya graduado con ellos se sigue mostrando.
 */
class GradeSystem extends Model
{
    use SoftDeletes, Auditable;

    public const DISCIPLINES = [
        'boulder' => 'Boulder',
        'route' => 'Vía',
    ];

    protected $fillable = ['name', 'discipline'];

    public function auditVisibility(): string
    {
        return 'admin';
    }

    // *** Relationships ***
    public function grades()
    {
        return $this->hasMany(Grade::class)->orderBy('difficulty');
    }

    // *** Scopes ***
    public function scopeForDiscipline(Builder $query, string $discipline): void
    {
        $query->where('discipline', $discipline);
    }

    public function disciplineLabel(): string
    {
        return self::DISCIPLINES[$this->discipline] ?? $this->discipline;
    }

    /** Disciplina de una vía/boulder (o de su clase): "boulder" | "route". */
    public static function disciplineOf(Model|string $climb): string
    {
        $class = is_string($climb) ? $climb : $climb::class;

        return $class === Boulder::class ? 'boulder' : 'route';
    }

    /** Cuántas vías/boulders (incluida la papelera) usan algún grado del sistema. */
    public function usageCount(): int
    {
        $gradeIds = Grade::withTrashed()->where('grade_system_id', $this->id)->pluck('id');
        if ($gradeIds->isEmpty()) {
            return 0;
        }

        $climbs = $this->discipline === 'boulder' ? Boulder::withTrashed() : ClimbingRoute::withTrashed();

        return $climbs->whereIn('grade_id', $gradeIds)->count();
    }

    /** Motivo por el que no se puede cambiar la disciplina, o null si se puede. */
    public function disciplineBlocker(): ?string
    {
        $count = $this->usageCount();

        return $count > 0
            ? 'Sus grados están en uso ('.Grade::climbCountText($count, $this->discipline).'): no se puede cambiar la disciplina.'
            : null;
    }
}

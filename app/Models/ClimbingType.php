<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tipo de escalada de un sector. Retirarlo (papelera) lo quita de los formularios,
 * pero los sectores que ya lo tienen lo siguen mostrando (Spot::climbingType usa withTrashed).
 */
class ClimbingType extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    // La lógica de Spot y de las zonas depende de estos nombres literales: no se renombran ni se borran
    const PROTECTED_NAMES = ['Deportiva', 'Boulder'];

    protected $fillable = ['name'];

    public function auditVisibility(): string
    {
        return 'admin';
    }

    // *** Relationships ***
    public function spots() {
        return $this->hasMany(Spot::class);
    }

    public function isProtected(): bool
    {
        return in_array($this->name, self::PROTECTED_NAMES, true);
    }

    /** Motivo por el que no se puede renombrar o retirar este tipo, o null si se puede. */
    public function changeBlocker(): ?string
    {
        return $this->isProtected() ? 'Tipo base del sitio: no se puede modificar.' : null;
    }

    /** Tipos asignables a un sector; si el sector ya tiene uno retirado, se incluye para no perderlo al guardar. */
    public static function optionsFor(?int $currentId = null)
    {
        $types = self::orderBy('name')->get();

        if ($currentId && ! $types->contains('id', $currentId) && ($current = self::withTrashed()->find($currentId))) {
            $types->push($current);
        }

        return $types;
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Línea de una vía o boulder sobre un topo. points: [[x, y], [x, y, 1], ...] normalizados 0–1 respecto de la
 * foto (el tercer valor = el tramo que empieza en ese punto va oculto). Se dibuja con App\Support\TopoPath.
 */
class TopoLine extends Model
{
    use Auditable, SoftDeletes;

    public const START_MARKERS = ['foot', 'sit'];

    public const END_MARKERS = ['anchor', 'top'];

    protected $fillable = ['topo_id', 'climbable_type', 'climbable_id', 'points', 'markers', 'label', 'branch_of_id'];

    protected $casts = [
        'points' => 'array',
        'markers' => 'array',
        'label' => 'array',
    ];

    public function auditSpotId(): ?int
    {
        $zoneId = Topo::withTrashed()->whereKey($this->topo_id)->value('zone_id');

        return $zoneId ? Zone::withTrashed()->whereKey($zoneId)->value('spot_id') : null;
    }

    // Nombre para el historial ("la línea de Foothook")
    public function getNameAttribute(): string
    {
        return $this->climbable?->name ?? '#'.$this->climbable_id;
    }

    public function startMarker(): ?string
    {
        return $this->markers['start'] ?? null;
    }

    public function endMarker(): ?string
    {
        return $this->markers['end'] ?? null;
    }

    // *** Relationships ***

    public function topo()
    {
        return $this->belongsTo(Topo::class);
    }

    // Vía o boulder (con withTrashed: el historial y la papelera la siguen mostrando)
    public function climbable()
    {
        return $this->morphTo()->withTrashed();
    }

    public function branchOf()
    {
        return $this->belongsTo(TopoLine::class, 'branch_of_id');
    }
}

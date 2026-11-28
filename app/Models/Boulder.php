<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Boulder extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    // Sector de la vía/boulder (vía su zona, aunque esté en la papelera)
    public function auditSpotId(): ?int
    {
        return Zone::withTrashed()->whereKey($this->zone_id)->value('spot_id');
    }

    protected $fillable = ['zone_id', 'name', 'image', 'grade_id', 'setter_id', 'details', 'line'];

    // *** Helper Methods ***

    public function getSetterName() {
        return $this->setter ? $this->setter->username : 'Desconocido';
    }

    public function deleteImage() {
        if($this->image && Storage::disk('s3')->exists('/images/spots/zones/boulders/' . $this->image)) {
            Storage::disk('s3')->delete('/images/spots/zones/boulders/' . $this->image);
        }
    }

    // La imagen se borra solo al eliminar definitivamente (en la papelera se conserva para restaurar)
    protected static function booted(): void
    {
        static::forceDeleted(fn($boulder) => $boulder->deleteImage());
    }

    // *** Relationships ***

    public function zone() {
        return $this->belongsTo(Zone::class);
    }

    public function grade() {
        // Con withTrashed: un grado retirado se sigue mostrando donde ya estaba asignado
        return $this->belongsTo(Grade::class)->withTrashed();
    }

    public function setter() {
        return $this->belongsTo(User::class, 'setter_id');
    }

    // Líneas de esta vía/boulder en los topos de su zona
    public function topoLines() {
        return $this->morphMany(TopoLine::class, 'climbable');
    }
}

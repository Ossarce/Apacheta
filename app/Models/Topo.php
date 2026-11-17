<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\ImageUploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Foto limpia de una pared de la zona sobre la que se dibujan las líneas (TopoLine). Una zona puede tener
 * varias (position = orden); zones.image sigue siendo la portada y el respaldo cuando no hay topos.
 */
class Topo extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['zone_id', 'image', 'image_sm', 'image_thumb', 'width', 'height', 'caption', 'position'];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'position' => 'integer',
    ];

    public function auditSpotId(): ?int
    {
        return Zone::withTrashed()->whereKey($this->zone_id)->value('spot_id');
    }

    // Nombre para el historial y la moderación ("la foto del topo Pared izquierda")
    public function getNameAttribute(): string
    {
        return $this->caption ?: 'n.º '.($this->position + 1);
    }

    /**
     * Huella del estado de sus líneas (incluidas las de la papelera). El editor la recibe al abrir y la devuelve al
     * guardar: si no coincide, alguien guardó entremedio y no se pisan sus cambios (409).
     */
    public function linesVersion(): string
    {
        $rows = $this->lines()->withTrashed()->orderBy('id')->toBase()
            ->get(['id', 'climbable_id', 'points', 'markers', 'label', 'branch_of_id', 'deleted_at']);

        return sha1($rows->toJson());
    }

    public function imageUrl(): string
    {
        return self::urlFor($this->image);
    }

    // Versión liviana (null si no hay: foto chica o subida antes de que existiera)
    public function smallImageUrl(): ?string
    {
        return $this->image_sm ? self::urlFor($this->image_sm) : null;
    }

    // Miniatura (400 px) para portadas y tarjetas; sin ella (fotos anteriores), la liviana o la original
    public function thumbUrl(): string
    {
        return $this->image_thumb ? self::urlFor($this->image_thumb) : ($this->smallImageUrl() ?? $this->imageUrl());
    }

    // srcset de la foto: la liviana (1200 px) y la original con su ancho real
    public function srcset(): string
    {
        $small = $this->smallImageUrl();
        $smallWidth = $this->width >= $this->height
            ? ImageUploader::TOPO_SMALL_SIDE
            : (int) round($this->width * ImageUploader::TOPO_SMALL_SIDE / $this->height);

        return collect([
            $small ? "{$small} {$smallWidth}w" : null,
            "{$this->imageUrl()} {$this->width}w",
        ])->filter()->implode(', ');
    }

    private static function urlFor(string $name): string
    {
        return Storage::disk('s3')->url('summithorns/summithorns/'.ImageUploader::TOPOS.$name);
    }

    // *** Relationships ***

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function lines()
    {
        return $this->hasMany(TopoLine::class);
    }
}

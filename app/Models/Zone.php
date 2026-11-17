<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\HtmlSanitizer;
use App\Support\ImageUploader;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Zone extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['spot_id', 'name', 'image', 'details'];

    public function auditSpotId(): ?int
    {
        return $this->spot_id;
    }

    // Los detalles los escribe la comunidad y se muestran con {!! !!}: se sanean al guardar
    protected function details(): Attribute
    {
        return Attribute::set(fn ($value) => HtmlSanitizer::clean($value));
    }

    /**
     * Portada de la zona: la primera foto del topo. $thumb = miniatura de 400 px (tarjeta del sector); si no, la
     * versión liviana (formulario de vía). Sin topo, la foto antigua (zones.image, recortada y con las líneas
     * dibujadas dentro); si tampoco hay, null.
     */
    public function coverUrl(bool $thumb = false): ?string
    {
        $topo = $this->relationLoaded('coverTopo') ? $this->coverTopo : $this->coverTopo()->first();
        if ($topo) {
            return $thumb ? $topo->thumbUrl() : ($topo->smallImageUrl() ?? $topo->imageUrl());
        }

        return $this->image ? $this->legacyImageUrl() : null;
    }

    // Foto antigua (anterior al topo): solo como respaldo de las zonas que aún no tienen topo
    public function legacyImageUrl(): ?string
    {
        return $this->image
            ? Storage::disk('s3')->url('summithorns/summithorns/'.ImageUploader::ZONES.$this->image)
            : null;
    }

    // Tiene la foto antigua pero todavía no tiene topo: se muestra el aviso para crearlo
    public function hasLegacyPhotoOnly(): bool
    {
        return (bool) $this->image && ! $this->topos()->exists();
    }

    // *** Relationships ***

    public function spot()
    {
        return $this->belongsTo(Spot::class);
    }

    public function boulders()
    {
        return $this->hasMany(Boulder::class);
    }

    public function climbingRoutes()
    {
        return $this->hasMany(ClimbingRoute::class);
    }

    // Fotos del topo, en su orden
    public function topos()
    {
        return $this->hasMany(Topo::class)->orderBy('position')->orderBy('id');
    }

    // Primera foto del topo (portada)
    public function coverTopo()
    {
        return $this->hasOne(Topo::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}

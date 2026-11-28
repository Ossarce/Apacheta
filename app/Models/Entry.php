<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use App\Support\ImageUploader;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Entry extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'image', 'description'];

    // Los comentarios son polimórficos (sin FK): se borran junto con el modelo.
    // Las respuestas caen por la FK parent_id.
    // Sin papelera: al borrarse (desde el blog o desde Moderación) se cierran sus reportes y se borra su imagen
    protected static function booted(): void
    {
        static::deleting(fn ($model) => $model->comments()->withTrashed()->forceDelete());
        static::deleted(function ($model) {
            Report::closeFor($model, 'Artículo eliminado');
            ImageUploader::deleteCover(ImageUploader::BLOG, $model->image); // y su versión liviana
        });
    }

    // El contenido lo escriben usuarios con blog.escribir y se muestra con {!! !!}: se sanea al guardar
    protected function description(): Attribute
    {
        return Attribute::set(fn ($value) => HtmlSanitizer::clean($value));
    }

    // *** Relationships ***
    // Etiquetas del artículo (tabla entry_categories; en la interfaz se llaman "etiquetas")
    public function tags()
    {
        return $this->belongsToMany(EntryCategory::class, 'entry_entry_category')->withTimestamps();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}

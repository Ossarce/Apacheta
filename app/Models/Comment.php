<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * Comentario de un sector o entrada. Borrar lo manda a la papelera (deleted_by = quién lo hizo):
 * los que borra un moderador se pueden restaurar desde /moderacion/papelera.
 */
class Comment extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'comment', 'commentable_id', 'commentable_type', 'parent_id'];

    protected static function booted(): void
    {
        static::softDeleted(function (Comment $comment) {
            $comment->forceFill(['deleted_by' => Auth::id()])->saveQuietly();
            Report::closeFor($comment, 'Comentario eliminado');
        });

        static::restored(fn (Comment $comment) => $comment->forceFill(['deleted_by' => null])->saveQuietly());
    }

    public function commentable() {
        return $this->morphTo();
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function deletedBy() {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function parent() {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function reports() {
        return $this->morphMany(Report::class, 'reportable');
    }

    // Un solo nivel de respuestas, en orden cronológico
    public function replies() {
        return $this->hasMany(Comment::class, 'parent_id')->oldest();
    }

    public function isOwnedBy($userId) {
        return $this->user_id === $userId;
    }

    // Enlace al comentario en su página pública (null si la página ya no se ve)
    public function publicUrl(): ?string
    {
        $target = $this->commentable;

        $page = match ($this->commentable_type) {
            'spot' => $target && ! $target->trashed() ? route('public.spot', $target->id) : null,
            'entry' => $target ? route('public.entry', $target->id) : null,
            default => null,
        };

        return $page ? "{$page}#comment-{$this->id}" : null;
    }

    // Restaurado no se vería si su padre (comentario o sector) sigue en la papelera: primero el padre
    public function restoreBlocker(): ?string
    {
        if ($this->parent_id && static::onlyTrashed()->whereKey($this->parent_id)->exists()) {
            return 'Restaura primero el comentario al que responde.';
        }
        if ($this->commentable_type === 'spot' && Spot::onlyTrashed()->whereKey($this->commentable_id)->exists()) {
            return 'El sector de este comentario está en la papelera: restáuralo primero.';
        }

        return null;
    }

    // En la papelera de moderación solo van los que borró otra persona (no el propio autor)
    public function scopeRemovedByModeration($query)
    {
        return $query->onlyTrashed()
            ->whereNotNull('deleted_by')
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereColumn('deleted_by', '!=', 'user_id'));
    }
}

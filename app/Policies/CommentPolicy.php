<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

/**
 * Comentarios: el autor borra los suyos; moderadores y superusuarios borran cualquiera
 * (a la papelera) y pueden restaurarlos.
 */
class CommentPolicy
{
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->isOwnedBy($user->id) || $user->canModerate();
    }

    public function restore(User $user): bool
    {
        return $user->canModerate();
    }
}

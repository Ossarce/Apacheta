<?php

namespace App\Policies;

use App\Models\Entry;
use App\Models\User;

/**
 * Artículos del blog: permisos del grupo "Blog" (config/permissions.php), independientes del panel
 * y de la moderación. blog.escribir crea y edita/elimina los propios; blog.editar-todos, los de cualquiera.
 */
class EntryPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermission('blog.escribir');
    }

    public function update(User $user, Entry $entry): bool
    {
        return $user->hasPermission('blog.editar-todos')
            || ($user->hasPermission('blog.escribir') && (int) $entry->user_id === (int) $user->id);
    }

    // Moderación también puede eliminar (bajar un artículo reportado), aunque no pueda editarlo
    public function delete(User $user, Entry $entry): bool
    {
        return $this->update($user, $entry) || $user->hasPermission('moderacion.gestionar');
    }
}

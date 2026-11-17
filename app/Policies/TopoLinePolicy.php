<?php

namespace App\Policies;

use App\Models\User;

// Líneas del topo: quitar una línea es una edición más de la comunidad (queda en el historial y se puede revertir)
class TopoLinePolicy extends CommunityContentPolicy
{
    public function delete(User $user): bool
    {
        return $user->canEditCommunity();
    }
}

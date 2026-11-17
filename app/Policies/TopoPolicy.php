<?php

namespace App\Policies;

use App\Models\User;

// Fotos del topo: subir, editar y enviar a la papelera → comunidad verificada (una foto duplicada o mala se quita
// sin esperar a moderación; queda en el historial y se puede restaurar). Restaurar → moderación.
class TopoPolicy extends CommunityContentPolicy
{
    public function delete(User $user): bool
    {
        return $user->canEditCommunity();
    }
}

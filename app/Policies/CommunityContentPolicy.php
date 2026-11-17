<?php

namespace App\Policies;

use App\Models\User;

/**
 * Permisos del contenido que mantiene la comunidad (sectores, zonas, vías y boulders):
 * crear y editar → cualquier usuario con correo verificado (o moderación);
 * eliminar (papelera) y restaurar → moderadores y superusuarios;
 * eliminar definitivamente → solo el superusuario (hoy no hay ruta que lo haga).
 */
abstract class CommunityContentPolicy
{
    public function create(User $user): bool
    {
        return $user->canEditCommunity();
    }

    public function update(User $user): bool
    {
        return $user->canEditCommunity();
    }

    public function delete(User $user): bool
    {
        return $user->canModerate();
    }

    public function restore(User $user): bool
    {
        return $user->canModerate();
    }

    public function forceDelete(User $user): bool
    {
        return $user->isSuperuser();
    }
}

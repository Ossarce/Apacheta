<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rol de usuario (tabla roles): nombre libre + permisos combinables desde el panel.
// Base: superusuario (1, no se edita ni se elimina; tiene todo por bypass), moderador (2)
// y usuario (3, default de users.role_id en el registro: no se elimina).
class Role extends Model
{
    protected $fillable = ['role'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class, 'role_id');
    }

    public function permissionKeys(): array
    {
        return $this->permissions->pluck('permission')->all();
    }

    public function isSuperuser(): bool
    {
        return (int) $this->id === User::ROLE_SUPERUSER;
    }

    // Por qué $actor no puede asignar este rol (null = puede). Sin esto, quien tiene usuarios.gestionar
    // podía nombrar superusuario a otra cuenta (p. ej. una propia) y escalar a todos los permisos.
    public function grantBlockerFor(User $actor): ?string
    {
        if ($actor->isSuperuser()) {
            return null;
        }
        if ($this->isSuperuser()) {
            return 'Solo un superusuario puede asignar el rol de superusuario.';
        }

        return static::permissionsBlockerFor($actor, $this->permissionKeys());
    }

    // Nadie da permisos que no tiene (al asignar un rol o al armar uno en /admin/roles)
    public static function permissionsBlockerFor(User $actor, array $permissions): ?string
    {
        if ($actor->isSuperuser()) {
            return null;
        }
        $missing = array_filter($permissions, fn ($permission) => ! $actor->hasPermission($permission));

        return $missing ? 'Ese rol incluye permisos que tú no tienes: solo puedes dar los que tienes.' : null;
    }

    public function isDefault(): bool
    {
        return (int) $this->id === User::ROLE_USER;
    }

    public function label(): string
    {
        return ucfirst($this->role);
    }

    // Por qué no se puede eliminar (null = se puede)
    public function deleteBlocker(): ?string
    {
        if ($this->isSuperuser() || $this->isDefault()) {
            return 'Es un rol base del sitio.';
        }

        $users = $this->users_count ?? $this->users()->count();
        if ($users > 0) {
            return "Tiene {$users} " . ($users === 1 ? 'usuario asignado' : 'usuarios asignados') . '.';
        }

        return null;
    }
}

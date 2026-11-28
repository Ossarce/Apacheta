<?php

namespace App\Support;

// Acceso plano al catálogo de config/permissions.php (grupos => clave de permiso => descripción)
class Permissions
{
    public static function grouped(): array
    {
        return config('permissions.groups', []);
    }

    /** clave => descripción, sin agrupar */
    public static function all(): array
    {
        return array_merge(...array_values(static::grouped()));
    }

    public static function keys(): array
    {
        return array_keys(static::all());
    }

    public const PANEL_GROUP = 'Panel de administración';

    /** Permisos que dan acceso al panel /admin: solo los de su grupo (moderación y blog viven fuera) */
    public static function panelKeys(): array
    {
        return array_keys(static::grouped()[static::PANEL_GROUP] ?? []);
    }

    public static function label(string $key): string
    {
        return static::all()[$key] ?? $key;
    }
}

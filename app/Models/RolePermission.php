<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pivote permission_role: un permiso (clave de config/permissions.php) otorgado a un rol
class RolePermission extends Model
{
    public $timestamps = false;

    // La tabla no tiene columna id (clave única role_id + permission): sin esto, Postgres falla al pedir RETURNING id
    public $incrementing = false;

    protected $table = 'permission_role';

    protected $fillable = ['role_id', 'permission'];
}

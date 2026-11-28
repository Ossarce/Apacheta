<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'is_verified',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    // Siempre en minúscula (las comparaciones en Postgres distinguen mayúsculas); los controladores de auth
    // también normalizan la entrada antes de validar y buscar
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : Str::lower(trim($value)));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // *** Grados ***
    // Sistema en el que el usuario prefiere ver los grados de cada disciplina (null: como se cargaron)
    public function routeGradeSystem()
    {
        return $this->belongsTo(GradeSystem::class, 'route_grade_system_id');
    }

    public function boulderGradeSystem()
    {
        return $this->belongsTo(GradeSystem::class, 'boulder_grade_system_id');
    }

    /** Sistema preferido (activo) para "boulder" | "route", o null. */
    public function preferredGradeSystem(string $discipline): ?GradeSystem
    {
        return $discipline === 'boulder' ? $this->boulderGradeSystem : $this->routeGradeSystem;
    }

    // *** Relationships ***
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // *** Permisos ***
    // Roles con permisos combinables (config/permissions.php + tabla permission_role, panel /admin/roles).
    // Ids fijos: 1 superusuario (bypass total), 2 moderador, 3 usuario (default de users.role_id).
    public const ROLE_SUPERUSER = 1;
    public const ROLE_MODERATOR = 2;
    public const ROLE_USER = 3;

    public function isSuperuser(): bool
    {
        return (int) $this->role_id === self::ROLE_SUPERUSER;
    }

    public function isModerator(): bool
    {
        return (int) $this->role_id === self::ROLE_MODERATOR;
    }

    public function hasPermission(string $key): bool
    {
        if ($this->isSuperuser()) {
            return true;
        }

        return in_array($key, $this->role?->permissionKeys() ?? [], true);
    }

    // Acceso al panel /admin: cualquier permiso de panel (la moderación vive aparte, en /moderacion)
    public function hasPanelAccess(): bool
    {
        if ($this->isSuperuser()) {
            return true;
        }

        return count(array_intersect(Permissions::panelKeys(), $this->role?->permissionKeys() ?? [])) > 0;
    }

    // Moderación (reportes, papelera, revertir): permiso moderacion.gestionar
    public function canModerate(): bool
    {
        return $this->hasPermission('moderacion.gestionar');
    }

    // Edición comunitaria de sectores, zonas y vías: correo verificado o equipo de moderación
    public function canEditCommunity(): bool
    {
        return $this->canModerate() || $this->email_verified_at !== null;
    }

    // Reportar contenido: miembros verificados; quien modera actúa directo en vez de reportar
    public function canReport(): bool
    {
        return ! $this->canModerate() && $this->email_verified_at !== null;
    }

    public function roleLabel(): string
    {
        return $this->role?->label() ?? 'Usuario';
    }

    // Por qué no se puede pasar a $role (null = se puede). Lo usan el panel /admin y el comando user:role:
    // nadie cambia su propio rol y siempre queda al menos un superusuario.
    public function roleChangeBlocker(int $role, ?User $actor = null): ?string
    {
        if ($actor && $actor->is($this)) {
            return 'No puedes cambiar tu propio rol.';
        }

        // Un administrador delegado no toca superusuarios ni da permisos que no tiene (Role::grantBlockerFor)
        if ($actor && ! $actor->isSuperuser()) {
            if ($this->isSuperuser()) {
                return 'Solo un superusuario puede cambiar el rol de otro superusuario.';
            }
            if ($blocker = Role::find($role)?->grantBlockerFor($actor)) {
                return $blocker;
            }
        }

        if ($this->isSuperuser() && $role !== self::ROLE_SUPERUSER
            && static::where('role_id', self::ROLE_SUPERUSER)->count() <= 1) {
            return 'Es el único superusuario: asigna otro antes de cambiarle el rol.';
        }

        return null;
    }

    // Con withDefault: un usuario sin fila en profiles (solo el registro la crea) recibe un perfil vacío en vez
    // de null, así su página no falla; al guardar la edición, ese perfil se inserta con su id
    public function profile() {
        return $this->hasOne(Profile::class, 'id')->withDefault();
    }

    public function spots()
    {
        return $this->hasMany(Spot::class);
    }

    public function entries()
    {
        return $this->hasMany(Entry::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
   //climbinglogs
}

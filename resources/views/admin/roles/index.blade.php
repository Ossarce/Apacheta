{{-- Roles (Admin\RoleController): nombre libre + permisos combinables del catálogo
     (config/permissions.php). El superusuario no se edita (lo tiene todo) y los roles base
     no se eliminan (Role::deleteBlocker). Crear y editar usan un diálogo con checkboxes. --}}
@extends('layouts.panel', ['title' => 'Roles'])

@section('panel')
<header class="panel-header">
    <h1 class="panel-title">Roles</h1>
    <p class="panel-lead">Cada rol combina permisos del catálogo. Un rol nuevo (por ejemplo «blogger», con solo el blog) no requiere tocar código: asígnalo desde Usuarios y listo.</p>
</header>

<div class="panel-search">
    <button type="button" class="button-primary" data-catalog-new>
        <span class="material-symbols-rounded" aria-hidden="true">add</span>
        Añadir rol
    </button>
</div>

<div class="panel-table-wrap">
    <table class="panel-table">
        <caption class="sr-only">Roles del sitio</caption>
        <thead>
            <tr>
                <th scope="col">Rol</th>
                <th scope="col">Permisos</th>
                <th scope="col">Usuarios</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($roles as $role)
                @php $deleteBlocker = $role->deleteBlocker(); @endphp
                <tr>
                    <td data-label="Rol">
                        <span @class(['panel-role', 'is-superuser' => $role->isSuperuser(), 'is-moderator' => (int) $role->id === App\Models\User::ROLE_MODERATOR])>{{ $role->label() }}</span>
                        @if ($role->isSuperuser())
                            <span class="panel-table-sub">Lo tiene todo: no se edita.</span>
                        @endif
                    </td>
                    <td data-label="Permisos">
                        @if ($role->isSuperuser())
                            Todos
                        @elseif ($role->permissions->isEmpty())
                            <span class="panel-table-sub">Ninguno: es un usuario común</span>
                        @else
                            <ul>
                                @foreach ($role->permissions as $permission)
                                    <li>{{ App\Support\Permissions::label($permission->permission) }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td data-label="Usuarios">{{ $role->users_count }}</td>
                    <td data-label="Acciones" @class(['is-empty' => $role->isSuperuser() && $deleteBlocker])>
                        <div class="panel-row-actions">
                            @php $ownRole = (int) auth()->user()->role_id === (int) $role->id; @endphp
                            @if ($ownRole && ! $role->isSuperuser())
                                <span class="panel-table-sub">Es tu rol: no puedes editarlo.</span>
                            @endif
                            @unless ($role->isSuperuser() || $ownRole)
                                <button type="button" class="button-outline button-small" data-catalog-edit
                                    data-catalog-url="{{ route('admin.roles.update', $role) }}"
                                    data-catalog-values="{{ json_encode(['role' => $role->role, 'permissions' => $role->permissionKeys()]) }}"
                                    aria-label="Editar el rol {{ $role->label() }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    Editar
                                </button>
                            @endunless
                            @if (! $deleteBlocker)
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                    data-confirm data-confirm-title="¿Eliminar el rol «{{ $role->label() }}»?"
                                    data-confirm-text="Nadie lo tiene asignado, así que desaparece sin más."
                                    data-confirm-action="Eliminar" data-confirm-icon="delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Eliminar el rol {{ $role->label() }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        Eliminar
                                    </button>
                                </form>
                            @elseif (! $role->isSuperuser())
                                <span class="panel-table-sub">{{ $deleteBlocker }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<x-catalog-dialog :store-url="route('admin.roles.store')" icon="admin_panel_settings"
    title-new="Añadir rol" title-edit="Editar rol" submit-new="Crear rol" submit-edit="Guardar cambios"
    :fields="['role', 'permissions']">
    <x-field name="role" label="Nombre" maxlength="40" required autocomplete="off" />
    {{-- Un bloque por grupo del catálogo (Panel, Blog, Moderación), cada uno con su título y una nota --}}
    <div class="permission-groups">
        <p class="permission-groups-title">Permisos</p>
        @foreach ($permissionGroups as $group => $permissions)
            @php $hintId = 'permission-group-' . Str::slug($group); @endphp
            <fieldset class="check-group permission-group" aria-describedby="{{ $hintId }}">
                <legend>{{ $group }}</legend>
                @if ($hint = config("permissions.group_hints.{$group}"))
                    <p class="permission-group-hint" id="{{ $hintId }}">{{ $hint }}</p>
                @endif
                @foreach ($permissions as $key => $description)
                    <label class="check">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}"
                            @checked(in_array($key, (array) old('permissions', [])))>
                        <span>{{ $description }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endforeach
    </div>
</x-catalog-dialog>
@endsection

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Roles del sitio: nombre libre + combinación de permisos del catálogo (config/permissions.php).
 * El superusuario no se edita (lo tiene todo por bypass) y los roles base no se eliminan
 * (Role::deleteBlocker). Crear un rol nuevo, p.ej. "blogger" con blog.escribir, no toca código.
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('id')->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionGroups' => Permissions::grouped(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($blocker = Role::permissionsBlockerFor($request->user(), $data['permissions'] ?? [])) {
            toast($blocker, 'error');

            return back()->withInput();
        }

        $role = Role::create(['role' => $data['role']]);
        $role->permissions()->createMany(array_map(fn ($p) => ['permission' => $p], $data['permissions'] ?? []));

        toast("Rol «{$role->label()}» creado.");

        return redirect()->route('admin.roles.index');
    }

    public function update(Request $request, Role $role)
    {
        if ($role->isSuperuser()) {
            toast('El superusuario lo tiene todo: no se edita.', 'error');

            return back();
        }

        // Editar el rol que uno tiene sería darse permisos a sí mismo
        if ((int) $request->user()->role_id === (int) $role->id) {
            toast('No puedes editar tu propio rol: pídeselo a un superusuario.', 'error');

            return back();
        }

        $data = $this->validated($request, $role);

        if ($blocker = Role::permissionsBlockerFor($request->user(), $data['permissions'] ?? [])) {
            toast($blocker, 'error');

            return back()->withInput();
        }

        $role->update(['role' => $data['role']]);
        $role->permissions()->delete();
        $role->permissions()->createMany(array_map(fn ($p) => ['permission' => $p], $data['permissions'] ?? []));

        toast("Rol «{$role->label()}» actualizado.");

        return redirect()->route('admin.roles.index');
    }

    public function destroy(Role $role)
    {
        if ($blocker = $role->deleteBlocker()) {
            toast($blocker, 'error');

            return back();
        }

        $role->delete();
        toast("Rol «{$role->label()}» eliminado.");

        return redirect()->route('admin.roles.index');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        // Los nombres se guardan en minúscula (como los base); la etiqueta los muestra capitalizados
        $request->merge(['role' => mb_strtolower(trim((string) $request->input('role')))]);

        return $request->validate([
            'role' => ['required', 'string', 'min:2', 'max:40', Rule::unique('roles', 'role')->ignore($role?->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::keys())],
        ]);
    }
}

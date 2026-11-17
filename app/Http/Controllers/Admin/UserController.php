<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Usuarios del panel /admin: listado con búsqueda y filtro por rol, detalle y cambio de rol.
// Los roles salen de la tabla roles (se crean y editan en /admin/roles).
class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $role = (int) $request->query('rol');
        $roles = Role::with('permissions')->orderBy('id')->get(); // permisos: para saber qué roles puede dar cada quien
        abort_if($role && ! $roles->contains('id', $role), 404);

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($role, fn ($query) => $query->where('role_id', $role))
            ->withCount(['spots', 'entries', 'comments'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = User::selectRaw('role_id, COUNT(*) as total')->groupBy('role_id')->pluck('total', 'role_id');

        return view('admin.users.index', compact('users', 'search', 'role', 'roles', 'counts'));
    }

    public function show(User $user)
    {
        $user->load('profile')->loadCount(['spots', 'entries', 'comments']);

        $roles = Role::with('permissions')->orderBy('id')->get(); // permisos: para saber qué roles puede dar cada quien

        return view('admin.users.show', compact('user', 'roles'));
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', 'integer', Rule::exists('roles', 'id')],
        ]);
        $role = (int) $validated['role'];

        if ($role === (int) $user->role_id) {
            return back();
        }

        if ($blocker = $user->roleChangeBlocker($role, $request->user())) {
            toast($blocker, 'error');

            return back();
        }

        $user->forceFill(['role_id' => $role])->save();
        toast("{$user->username} ahora es {$user->roleLabel()}.");

        return back();
    }
}

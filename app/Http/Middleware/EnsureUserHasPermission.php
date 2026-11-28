<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sección del panel limitada a un permiso del catálogo (config/permissions.php):
 * Route::get(...)->middleware('permission:catalogos.gestionar')
 */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->hasPermission($permission)) {
            toast('No tienes acceso a esta sección.', 'error');

            return redirect()->route('public.home');
        }

        return $next($request);
    }
}

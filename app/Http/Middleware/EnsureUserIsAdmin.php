<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Panel /admin: cualquier rol con permisos de panel (el superusuario los tiene todos)
        if(Auth::check() && Auth::user()->hasPanelAccess()) {
            return $next($request);
        }
        toast('No tienes acceso a esta sección.', 'error');
        return redirect()->route('public.home');
    }
}

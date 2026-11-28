<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Edición comunitaria: exige correo verificado (email_verified_at). Moderadores y superusuarios pasan siempre.
 * (El middleware "verified" de Laravel no sirve aquí: User no implementa MustVerifyEmail,
 * porque la verificación es propia, y dejaría pasar a todos.)
 */
class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->canEditCommunity()) {
            return $next($request);
        }

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        toast('Verifica tu correo para editar sectores, zonas y vías.', 'info');

        return redirect()->route('verification.notice');
    }
}

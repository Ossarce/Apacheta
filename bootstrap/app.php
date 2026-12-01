<?php

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureUserCanModerate;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StorePreviousUrl;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            // Panel /admin: algún permiso de panel. Sección concreta: permission:<clave>
            'admin' => EnsureUserIsAdmin::class,
            'permission' => EnsureUserHasPermission::class,
            'moderator' => EnsureUserCanModerate::class,
            'previousUrl' => StorePreviousUrl::class,
            // Edición comunitaria de sectores: correo verificado (o moderación)
            'verified.member' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Token CSRF vencido (sesión expirada, pestaña vieja o doble clic tras un envío que ya cambió la sesión):
        // en vez de la página 419, se resuelve. Cerrar sesión termina de cerrarla (era lo que se pedía); el resto
        // de formularios vuelve atrás con lo escrito (sin contraseñas) y un aviso para reintentar.
        // Laravel lo convierte en un HttpException 419 antes de llegar aquí: se reconoce por la excepción original
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof TokenMismatchException || $request->expectsJson()) {
                return null; // otros errores HTTP y fetch: respuesta normal (cada fetch muestra su propio error)
            }

            if ($request->routeIs('logout')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('public.home');
            }

            toast('Tu sesión expiró mientras estabas en la página. Vuelve a intentarlo.', 'warning');

            return back()->withInput($request->except('_token', 'password', 'password_confirmation', 'current_password'));
        });
    })->create();

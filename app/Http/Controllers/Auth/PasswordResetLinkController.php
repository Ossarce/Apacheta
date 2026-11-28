<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendMail;
use App\Mail\PasswordResetMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Illuminate\Support\Str;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Correo en minúscula: en Postgres la comparación distingue mayúsculas (A@x.cl ≠ a@x.cl)
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = Password::getUser(['email' => $request->email]);

        // createToken() se salta el límite del broker (passwords.users.throttle): sin este chequeo
        // se podrían pedir correos de restablecimiento sin pausa para la misma cuenta
        if ($user && ! Password::getRepository()->recentlyCreatedToken($user)) {
            $token = Password::createToken($user);

            if (!$token) {
                // Log::error('Error: El token de restablecimiento de contraseña no se generó.');
                return back()->withErrors(['auth' => 'No pudimos generar el enlace. Inténtalo de nuevo en unos minutos.']);
            }

            // Crear el Mailable y enviar el Job
            $mailable = new PasswordResetMail($token, $request->email);
            SendMail::dispatch($mailable, $request->email);
        }

        return redirect()->route('login')->with('status', 'Si la cuenta existe, te enviamos un correo con instrucciones para restablecer tu contraseña.');
    }
}

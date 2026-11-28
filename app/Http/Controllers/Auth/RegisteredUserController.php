<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendMail;
use App\Mail\VerifyEmail;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Support\Str;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse {
        // Correo en minúscula: en Postgres la comparación distingue mayúsculas (A@x.cl ≠ a@x.cl)
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $request->validate([
            // Se muestra como @usuario en perfiles, comentarios y cards: sin espacios ni símbolos, 3–30 caracteres,
            // y único sin distinguir mayúsculas ("Ossvrc" y "ossvrc" serían la misma persona a la vista)
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash:ascii', function ($attribute, $value, $fail) {
                if (User::whereRaw('lower(username) = ?', [mb_strtolower($value)])->exists()) {
                    $fail(__('validation.custom.username.unique'));
                }
            }],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            Profile::create([
                'id' => $user->id,
                'first_name' => $user->username,
            ]);

            SendMail::dispatch(new VerifyEmail($user), $user->email);
            event(new Registered($user));
            Auth::login($user);
        });

        return redirect()->route('verification.notice');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            toast('Tu cuenta ya está verificada.', 'info');
            return redirect()->intended(route('public.home').'?verified=1');
        }

        if ($user->markEmailAsVerified()) {
            $user->update([
                'is_verified' => 1
            ]);
            event(new Verified($user));
            toast('¡Cuenta verificada con éxito!');
        }

        return redirect()->intended(route('public.home').'?verified=1');
    }
}

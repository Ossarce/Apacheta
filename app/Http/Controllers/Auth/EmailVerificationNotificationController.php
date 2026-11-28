<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendMail;
use App\Mail\VerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            toast('Tu cuenta ya está verificada.', 'info');
            return redirect()->intended(route('public.home'));
        }

        $user = $request->user();
        $mailable = new VerifyEmail($user);

        SendMail::dispatch($mailable, $user->email);

        return back()->with('status', 'verification-link-sent');
    }
}

<?php

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

// El enlace se envía con PasswordResetMail (job SendMail), no con la notificación ResetPassword de Breeze

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect(route('login'));

    Mail::assertSent(PasswordResetMail::class, fn ($mail) => $mail->hasTo($user->email));
});

test('a second reset link is not sent right after the first one', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);
    $this->post('/forgot-password', ['email' => $user->email]);

    Mail::assertSent(PasswordResetMail::class, 1);
});

test('unknown emails get the same answer and no mail', function () {
    Mail::fake();

    $this->post('/forgot-password', ['email' => 'nadie@example.com'])
        ->assertRedirect(route('login'));

    Mail::assertNothingSent();
});

test('reset password screen can be rendered', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Mail::assertSent(PasswordResetMail::class, function ($mail) {
        $this->get('/reset-password/'.$mail->token)->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Mail::assertSent(PasswordResetMail::class, function ($mail) use ($user) {
        $this->post('/reset-password', [
            'token' => $mail->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('la página de restablecer muestra el correo de la cuenta, solo lectura', function () {
    $this->get('/reset-password/token-de-prueba?email=ana@example.com')
        ->assertOk()
        ->assertSee('value="ana@example.com"', false)
        ->assertSee('readonly', false)
        ->assertDontSee('type="hidden" name="email"', false);
});

test('el login ofrece recordar la sesión y la verificación dice a qué correo se envió', function () {
    $this->get('/login')->assertSee('name="remember"', false);

    $user = App\Models\User::factory()->unverified()->create(['email' => 'pendiente@example.com']);
    $this->actingAs($user)->get('/verify-email')
        ->assertSee('<strong>pendiente@example.com</strong>', false)
        ->assertSee('Cierra sesión');
});

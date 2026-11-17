<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('cerrar sesión es un formulario POST real en el menú de usuario', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')
        ->assertSee('<form method="POST" action="' . route('logout') . '" class="user-menu-logout">', false)
        ->assertDontSee('sign-out', false)
        ->assertSee('alt="Summit Horns, inicio"', false);
});

// El middleware CSRF no corre en tests: rutas de prueba que lanzan el mismo error que un token vencido
test('un token vencido al cerrar sesión termina de cerrarla en vez de mostrar 419', function () {
    Illuminate\Support\Facades\Route::post('/_prueba-logout', fn () => throw new Illuminate\Session\TokenMismatchException)
        ->middleware('web')->name('logout');
    $this->actingAs(User::factory()->create());

    $this->post('/_prueba-logout')->assertRedirect(route('public.home'));
    $this->assertGuest();
});

test('un token vencido en otro formulario vuelve atrás con lo escrito y un aviso', function () {
    Illuminate\Support\Facades\Route::post('/_prueba-form', fn () => throw new Illuminate\Session\TokenMismatchException)->middleware('web');

    $this->from('/login')
        ->post('/_prueba-form', ['email' => 'ana@example.com', 'password' => 'secreto'])
        ->assertRedirect('/login')
        ->assertSessionHasInput('email', 'ana@example.com')
        ->assertSessionMissing('_old_input.password');
});

test('los campos de contraseña traen el botón para mostrarla', function () {
    $this->get('/login')
        ->assertSee('class="field-password-toggle" data-password-toggle aria-controls="password"', false)
        ->assertSee('aria-label="Mostrar contraseña"', false);

    $html = $this->get('/register')->getContent();
    expect(substr_count($html, 'data-password-toggle'))->toBe(2);
});

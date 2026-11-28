<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));
    expect(App\Models\User::where('email', 'test@example.com')->first()->profile)->not->toBeNull();
});

test('el nombre de usuario no admite espacios ni largos excesivos', function (string $username) {
    $this->post('/register', [
        'username' => $username,
        'email' => 'nuevo@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('username');

    $this->assertGuest();
})->with(['con espacio' => 'Gran Apacheta', 'corto' => 'ab', 'largo' => str_repeat('a', 31), 'emoji' => 'roca🧗']);

test('el nombre de usuario es único sin distinguir mayúsculas', function () {
    App\Models\User::factory()->create(['username' => 'Ossvrc']);

    $this->post('/register', [
        'username' => 'ossvrc',
        'email' => 'otro@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['username' => 'Este nombre de usuario ya está en uso.']);
});

test('hay un límite de cuentas nuevas por hora desde la misma IP', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/register', ['username' => "escalador{$i}", 'email' => "e{$i}@example.com", 'password' => 'password', 'password_confirmation' => 'password']);
        auth()->logout();
    }

    $this->from('/register')
        ->post('/register', ['username' => 'escalador6', 'email' => 'e6@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertRedirect('/register')
        ->assertSessionHasErrors('auth');

    expect(App\Models\User::where('username', 'escalador6')->exists())->toBeFalse();
});

test('el formulario de registro explica las reglas del nombre y la contraseña', function () {
    $this->get('/register')
        ->assertSee('3 a 30 letras, números, - o _, sin espacios.')
        ->assertSee('Mínimo 8 caracteres.')
        ->assertSee('aria-describedby="username-hint"', false);
});

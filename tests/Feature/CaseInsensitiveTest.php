<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Comparaciones sin distinguir mayúsculas (y tildes en la búsqueda), como con la collation de MySQL.
// En Postgres "A" ≠ "a": la app lo normaliza (whereSearch, UniqueIgnoringCase, correos en minúscula).

beforeEach(function () {
    seedClimbingCatalog();
});

test('la búsqueda de sectores no distingue mayúsculas', function () {
    makeSpot(['name' => 'Piedra Rajada']);
    makeSpot(['name' => 'El Arenal']);

    $this->get('/spots?q=PIEDRA')->assertSee('Piedra Rajada')->assertDontSee('El Arenal');
});

test('la búsqueda de sectores no distingue tildes', function () {
    makeSpot(['name' => 'Cajón del Maipo']);

    $this->get('/spots?q=cajon')->assertSee('Cajón del Maipo');
})->skip(fn () => DB::getDriverName() !== 'pgsql', 'unaccent solo existe en Postgres');

test('el correo se guarda en minúscula al registrarse', function () {
    $this->post('/register', [
        'username' => 'nueva',
        'email' => 'Nueva@Example.COM',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('username', 'nueva')->value('email'))->toBe('nueva@example.com');
});

test('no se puede registrar el mismo correo con otras mayúsculas', function () {
    User::factory()->create(['email' => 'roca@example.com']);

    $this->post('/register', [
        'username' => 'otra',
        'email' => 'ROCA@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    expect(User::count())->toBe(1);
});

test('se inicia sesión aunque el correo venga con mayúsculas', function () {
    $user = User::factory()->create(['email' => 'roca@example.com']);

    $this->post('/login', ['email' => 'Roca@Example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('el nombre de un sector es único sin distinguir mayúsculas', function () {
    Storage::fake('s3');
    makeSpot(['name' => 'Piedra Rajada']);

    $this->actingAs(User::factory()->create())->post('/spots/nuevo', ['spot' => [
        'name' => 'piedra RAJADA',
        'climbing_type_id' => 1,
        'image' => UploadedFile::fake()->image('sector.jpg', 1200, 900),
        'description' => '<p>Descripción suficientemente larga para pasar la validación.</p>',
        'region' => 'Metropolitana',
        'latitude' => -33.45,
        'longitude' => -70.66,
    ]])->assertSessionHasErrors('spot.name');
});

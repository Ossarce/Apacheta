<?php

use App\Models\Profile;
use App\Models\User;

// El perfil se edita en la misma página (/profile/{id}): PUT con los campos agrupados en profile[...]

function userWithProfile(): User
{
    $user = User::factory()->create();
    Profile::create(['id' => $user->id, 'first_name' => $user->username]);

    return $user;
}

test('profile page is displayed', function () {
    $user = userWithProfile();

    $this->get("/profile/{$user->id}")
        ->assertOk()
        ->assertSee($user->username);
});

test('profile information can be updated', function () {
    $user = userWithProfile();

    $this->actingAs($user)
        ->put("/profile/{$user->id}", ['profile' => [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'location' => 'Santiago',
            'bio' => 'Escalo boulder los fines de semana.',
        ]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.index', $user->id));

    $profile = $user->fresh()->profile;
    expect($profile->first_name)->toBe('Ana')
        ->and($profile->last_name)->toBe('Pérez')
        ->and($profile->location)->toBe('Santiago');
});

test('first name is required', function () {
    $user = userWithProfile();

    $this->actingAs($user)
        ->put("/profile/{$user->id}", ['profile' => ['first_name' => '']])
        ->assertSessionHasErrors('profile.first_name');
});

test('users cannot update someone else profile', function () {
    $owner = userWithProfile();
    $other = userWithProfile();

    $this->actingAs($other)
        ->put("/profile/{$owner->id}", ['profile' => ['first_name' => 'Hackeado']])
        ->assertForbidden();

    expect($owner->fresh()->profile->first_name)->toBe($owner->username);
});

test('edit route opens the own profile in edit mode', function () {
    $user = userWithProfile();

    $this->actingAs($user)
        ->get("/profile/{$user->id}/edit")
        ->assertRedirect(route('profile.index', ['id' => $user->id, 'editar' => 1]));
});

test('un usuario sin fila en profiles ve su perfil y al guardarlo se crea', function () {
    $user = User::factory()->create(['username' => 'sinperfil']);

    $this->get("/profile/{$user->id}")->assertOk()->assertSee('sinperfil');

    $this->actingAs($user)
        ->put("/profile/{$user->id}", ['profile' => ['first_name' => 'Nueva']])
        ->assertRedirect(route('profile.index', $user->id));

    expect(Profile::find($user->id)?->first_name)->toBe('Nueva');
});

test('una bio de 300 caracteres se guarda completa', function () {
    $user = userWithProfile();
    $bio = str_repeat('roca ', 60); // 300 caracteres (TrimStrings deja 299)

    $this->actingAs($user)->put("/profile/{$user->id}", ['profile' => ['first_name' => 'Ana', 'bio' => $bio]])->assertSessionHasNoErrors();

    expect($user->profile->fresh()->bio)->toBe(trim($bio));
});

test('el conteo de aportes del encabezado es el mismo público que el de la sección', function () {
    $user = userWithProfile();
    foreach (['public', 'public', 'admin'] as $visibility) {
        App\Models\Activity::create(['user_id' => $user->id, 'subject_type' => 'spot', 'subject_id' => 1, 'event' => 'updated', 'changes' => [], 'visibility' => $visibility]);
    }

    $this->get("/profile/{$user->id}")
        ->assertSee('2 aportes a sectores</span>', false)
        ->assertSee('2 aportes a sectores, zonas y vías')
        ->assertDontSee('3 aportes');
});

test('el avatar se guarda cuadrado y en WebP', function () {
    Illuminate\Support\Facades\Storage::fake('s3');
    $user = userWithProfile();

    $this->actingAs($user)->put("/profile/{$user->id}", ['profile' => [
        'first_name' => 'Ana',
        'avatar' => Illuminate\Http\UploadedFile::fake()->image('yo.png', 1200, 900),
    ]]);

    $name = $user->profile->fresh()->avatar;
    $path = App\Support\ImageUploader::AVATARS . $name;
    expect($name)->toEndWith('.webp');
    Illuminate\Support\Facades\Storage::disk('s3')->assertExists($path);
    [$width, $height, $type] = getimagesizefromstring(Illuminate\Support\Facades\Storage::disk('s3')->get($path));
    expect([$width, $height, $type])->toBe([400, 400, IMAGETYPE_WEBP]);
});

test('un sistema de grados inválido reabre la edición con el error', function () {
    $user = userWithProfile();

    $this->actingAs($user)
        ->from("/profile/{$user->id}")
        ->put("/profile/{$user->id}", ['profile' => ['first_name' => 'Ana'], 'grades' => ['route_system_id' => 99999]])
        ->assertSessionHasErrors('grades.route_system_id');

    $this->actingAs($user)->get("/profile/{$user->id}")
        ->assertSee('data-profile-view  hidden', false)
        ->assertSee('id="profile-edit-form"', false);
});

test('el avatar recortado en el navegador (cuadrado WebP) se guarda a 400×400', function () {
    Illuminate\Support\Facades\Storage::fake('s3');
    $user = userWithProfile();

    $this->actingAs($user)->put("/profile/{$user->id}", ['profile' => [
        'first_name' => 'Ana',
        'avatar' => Illuminate\Http\UploadedFile::fake()->image('avatar.webp', 800, 800),
    ]])->assertRedirect();

    $path = App\Support\ImageUploader::AVATARS.$user->profile->fresh()->avatar;
    [$width, $height, $type] = getimagesizefromstring(Illuminate\Support\Facades\Storage::disk('s3')->get($path));
    expect([$width, $height, $type])->toBe([400, 400, IMAGETYPE_WEBP]);
});

test('el diálogo de encuadre va fuera del formulario del perfil (no se anidan formularios)', function () {
    $user = userWithProfile();

    $html = $this->actingAs($user)->get("/profile/{$user->id}?editar=1")->assertOk()->getContent();

    expect($html)->toContain('data-crop-dialog');
    $formEnd = strpos($html, '</form>', strpos($html, 'id="profile-edit-form"'));
    expect(strpos($html, 'data-crop-dialog'))->toBeGreaterThan($formEnd);
});

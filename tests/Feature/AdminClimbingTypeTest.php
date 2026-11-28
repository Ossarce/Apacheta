<?php

use App\Models\ClimbingType;
use App\Models\User;

// Catálogo /admin/tipos-de-escalada (superusuario): listado, búsqueda, crear, editar y eliminar

beforeEach(function () {
    seedClimbingCatalog();
    $this->admin = User::factory()->superuser()->create();
});

test('solo el superusuario entra al catálogo', function () {
    $this->get('/admin/tipos-de-escalada')->assertRedirect(route('public.home'));
    $this->actingAs(User::factory()->moderator()->create())->get('/admin/tipos-de-escalada')->assertRedirect(route('public.home'));
    $this->actingAs($this->admin)->get('/admin/tipos-de-escalada')->assertOk()->assertSee('Deportiva');
});

test('busca tipos por nombre', function () {
    ClimbingType::create(['name' => 'Hielo']);

    $this->actingAs($this->admin)->get('/admin/tipos-de-escalada?q=hiel')
        ->assertSee('Hielo')->assertDontSee('Deportiva');
});

test('crea un tipo y rechaza nombres repetidos', function () {
    $this->actingAs($this->admin)->post('/admin/tipos-de-escalada', ['name' => 'Hielo'])
        ->assertRedirect(route('admin.climbing-types.index'));
    expect(ClimbingType::where('name', 'Hielo')->exists())->toBeTrue();

    $this->actingAs($this->admin)->post('/admin/tipos-de-escalada', ['name' => 'Hielo'])
        ->assertSessionHasErrors('name');
});

test('edita un tipo propio pero no renombra los tipos base', function () {
    $ice = ClimbingType::create(['name' => 'Hielo']);

    $this->actingAs($this->admin)->put("/admin/tipos-de-escalada/{$ice->id}", ['name' => 'Escalada en hielo'])
        ->assertRedirect(route('admin.climbing-types.index'));
    expect($ice->fresh()->name)->toBe('Escalada en hielo');

    $this->actingAs($this->admin)->put('/admin/tipos-de-escalada/1', ['name' => 'Otra'])->assertRedirect();
    expect(ClimbingType::find(1)->name)->toBe('Deportiva');
});

test('retira tipos (aunque tengan sectores) pero no los base, y se pueden restaurar', function () {
    $used = ClimbingType::create(['name' => 'Mixta']);
    $spot = makeSpot(['climbing_type_id' => $used->id]);

    $this->actingAs($this->admin)->delete("/admin/tipos-de-escalada/{$used->id}")
        ->assertRedirect(route('admin.climbing-types.index'));
    $this->actingAs($this->admin)->delete('/admin/tipos-de-escalada/2');

    expect(ClimbingType::find($used->id))->toBeNull()
        ->and(ClimbingType::withTrashed()->find($used->id)->trashed())->toBeTrue()
        ->and(ClimbingType::find(2))->not->toBeNull()
        // El sector conserva y muestra su tipo retirado
        ->and($spot->fresh()->climbingType->name)->toBe('Mixta');

    $this->actingAs($this->admin)->get('/admin/tipos-de-escalada?estado=retirados')->assertSee('Mixta')->assertSee('Restaurar');

    $this->actingAs($this->admin)->post("/admin/tipos-de-escalada/{$used->id}/restaurar")
        ->assertRedirect(route('admin.climbing-types.index'));
    expect(ClimbingType::find($used->id))->not->toBeNull();
});

test('un tipo retirado no se asigna a sectores nuevos ni se puede recrear con el mismo nombre', function () {
    $ice = ClimbingType::create(['name' => 'Hielo']);
    $ice->delete();

    $this->actingAs($this->admin)->post('/admin/tipos-de-escalada', ['name' => 'Hielo'])
        ->assertSessionHasErrors('name');

    $this->actingAs(User::factory()->create())->get('/spots/nuevo')->assertDontSee('Hielo');
});

test('los cambios de tipos quedan en la actividad de administración, no en la pública', function () {
    $this->actingAs($this->admin)->post('/admin/tipos-de-escalada', ['name' => 'Hielo']);

    $log = App\Models\Activity::where('subject_type', 'climbing_type')->first();
    expect($log->visibility)->toBe('admin')->and($log->user_id)->toBe($this->admin->id);

    $this->get('/actividad')->assertDontSee('el tipo de escalada');
    $this->actingAs($this->admin)->get('/admin/actividad?visibilidad=admin')->assertOk()->assertSee('Hielo');
});

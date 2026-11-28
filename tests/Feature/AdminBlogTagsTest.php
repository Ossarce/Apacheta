<?php

use App\Models\Entry;
use App\Models\EntryCategory;
use App\Models\User;

// Pool de etiquetas del blog en /admin/etiquetas-blog: renombrar, fusionar y eliminar

beforeEach(function () {
    $this->admin = User::factory()->superuser()->create();
});

function entryTagged(array $tagIds): Entry
{
    $entry = Entry::create([
        'user_id' => null,
        'title' => 'Artículo ' . uniqid(),
        'image' => 'foto.jpg',
        'description' => '<p>Contenido del artículo de prueba con suficiente texto.</p>',
    ]);
    $entry->tags()->sync($tagIds);

    return $entry;
}

test('solo con permiso de etiquetas se entra; lista con conteo y posibles duplicadas', function () {
    $boulder = EntryCategory::create(['category_name' => 'boulder']);
    EntryCategory::create(['category_name' => 'boulders']);
    entryTagged([$boulder->id]);

    $this->actingAs(User::factory()->moderator()->create())->get('/admin/etiquetas-blog')->assertRedirect(route('public.home'));
    $this->actingAs($this->admin)->get('/admin/etiquetas-blog')
        ->assertOk()
        ->assertSee('boulders')
        ->assertSee('¿Igual a «boulder»?', false);
    $this->actingAs($this->admin)->get('/admin/etiquetas-blog?estado=sin-uso')
        ->assertSee('boulders')->assertDontSee('Fusionar en «boulders»', false);
});

test('renombra a minúsculas y rechaza un nombre que ya existe', function () {
    $tag = EntryCategory::create(['category_name' => 'boulder']);
    EntryCategory::create(['category_name' => 'hielo']);

    $this->actingAs($this->admin)->put("/admin/etiquetas-blog/{$tag->id}", ['name' => 'Bloque'])->assertSessionHasNoErrors();
    expect($tag->fresh()->category_name)->toBe('bloque')->and($tag->fresh()->slug)->toBe('bloque');

    $this->actingAs($this->admin)->put("/admin/etiquetas-blog/{$tag->id}", ['name' => 'HIELO'])->assertSessionHasErrors('name');
    expect($tag->fresh()->category_name)->toBe('bloque');
});

test('fusionar mueve los artículos sin duplicar y elimina la origen', function () {
    $source = EntryCategory::create(['category_name' => 'boulders']);
    $target = EntryCategory::create(['category_name' => 'boulder']);
    $both = entryTagged([$source->id, $target->id]);
    $onlySource = entryTagged([$source->id]);

    $this->actingAs($this->admin)->post("/admin/etiquetas-blog/{$source->id}/fusionar", ['target_id' => $target->id])
        ->assertSessionHasNoErrors();

    expect(EntryCategory::find($source->id))->toBeNull()
        ->and($both->tags()->pluck('entry_categories.id')->all())->toBe([$target->id])
        ->and($onlySource->tags()->pluck('entry_categories.id')->all())->toBe([$target->id]);

    $this->actingAs($this->admin)->post("/admin/etiquetas-blog/{$target->id}/fusionar", ['target_id' => $target->id])
        ->assertSessionHasErrors('target_id');
});

test('eliminar una etiqueta la quita de los artículos sin borrarlos', function () {
    $tag = EntryCategory::create(['category_name' => 'boulder']);
    $entry = entryTagged([$tag->id]);

    $this->actingAs($this->admin)->delete("/admin/etiquetas-blog/{$tag->id}")->assertRedirect();

    expect(EntryCategory::count())->toBe(0)
        ->and($entry->fresh())->not->toBeNull()
        ->and($entry->tags()->count())->toBe(0);
});

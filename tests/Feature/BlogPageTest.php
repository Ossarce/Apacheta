<?php

use App\Models\Entry;
use App\Models\User;

// Lectura del blog: estado vacío, encabezados, autor eliminado y minutos de lectura

test('el blog vacío no habla de etiquetas', function () {
    $this->get(route('public.blog'))
        ->assertOk()
        ->assertSee('Todavía no hay artículos publicados.')
        ->assertDontSee('con esta etiqueta')
        ->assertSee('<h2 class="sr-only">Artículos</h2>', false);
});

test('un artículo de un autor eliminado dice Usuario eliminado', function () {
    $author = User::factory()->create();
    $entry = Entry::create(['user_id' => $author->id, 'title' => 'Huérfano', 'image' => 'x.jpg', 'description' => '<p>Texto.</p>']);
    $author->delete();

    $this->get(route('public.entry', $entry->id))->assertOk()->assertSee('Usuario eliminado')->assertDontSee('Autor desconocido');
});

test('los minutos de lectura cuentan palabras separadas por espacios duros', function () {
    $author = User::factory()->create();
    // Se guarda directo en la base: el mutator ya cambiaría los espacios duros (filas anteriores al saneo)
    $entry = Entry::create(['user_id' => $author->id, 'title' => 'Largo', 'image' => 'x.jpg', 'description' => '<p>x</p>']);
    DB::table('entries')->where('id', $entry->id)->update(['description' => '<p>' . implode("\u{00A0}", array_fill(0, 1000, 'palabra')) . '</p>']);

    $this->get(route('public.entry', $entry->id))->assertSee('5 min de lectura');
});

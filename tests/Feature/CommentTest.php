<?php

use App\Models\Comment;
use App\Models\User;
use App\Support\HtmlSanitizer;

// Comentarios de sectores: errores visibles con el texto de vuelta, límite por hora, vuelta al comentario nuevo
// y borrado con un formulario real (funciona sin JS)

beforeEach(function () {
    seedClimbingCatalog();
    $this->spot = makeSpot(['name' => 'Con comentarios']);
    $this->page = route('public.spot', $this->spot);
});

test('al publicar, vuelve directo al comentario nuevo', function () {
    $this->actingAs(User::factory()->create())
        ->from($this->page)
        ->post(route('comment.store.spot', $this->spot), ['comment' => ['content' => 'Buena roca']])
        ->assertRedirect($this->page . '#comment-' . Comment::first()->id);
});

test('un comentario solo de espacios vuelve al formulario con el aviso', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from($this->page)
        ->post(route('comment.store.spot', $this->spot), ['comment' => ['content' => '   ']])
        ->assertRedirect($this->page . '#comment-new-form');

    expect(Comment::count())->toBe(0);
    $this->actingAs($user)->get($this->page)
        ->assertSee('Escribe algo antes de publicar.')
        ->assertSee('aria-invalid="true"', false);
});

test('una respuesta rechazada reabre su formulario con el texto escrito', function () {
    $user = User::factory()->create();
    $comment = $this->spot->comments()->create(['user_id' => $user->id, 'comment' => 'Raíz']);
    $tooLong = str_repeat('a', 151);

    $this->actingAs($user)
        ->from($this->page)
        ->post(route('comment.store.reply', $comment->id), ['reply_to' => $comment->id, 'comment' => ['content' => $tooLong]])
        ->assertRedirect($this->page . '#reply-form-' . $comment->id);

    $this->actingAs($user)->get($this->page)
        ->assertSee('class="reply-form show"', false)
        ->assertSee('Máximo 150 caracteres.')
        ->assertSee($tooLong)
        ->assertSee('151/150');
});

test('hay un límite de comentarios por hora y avisa sin perder el texto', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 20) as $i) {
        $this->post(route('comment.store.spot', $this->spot), ['comment' => ['content' => "Comentario {$i}"]]);
    }
    $this->from($this->page)
        ->post(route('comment.store.spot', $this->spot), ['comment' => ['content' => 'Uno más']])
        ->assertRedirect($this->page);

    expect(Comment::count())->toBe(20);
    $this->get($this->page)->assertSee('Llegaste al límite de comentarios por hora')->assertSee('Uno más');
});

test('borrar es un formulario DELETE real, también sin JS', function () {
    $user = User::factory()->create();
    $comment = $this->spot->comments()->create(['user_id' => $user->id, 'comment' => 'Para borrar']);

    $this->actingAs($user)->get($this->page)
        ->assertSee('<form class="comment-delete-form" method="POST" action="' . route('comment.delete', $comment->id) . '">', false)
        ->assertSee('name="_method" value="DELETE"', false);

    $this->from($this->page)->delete(route('comment.delete', $comment->id))->assertRedirect($this->page);
    expect(Comment::count())->toBe(0);
});

test('el saneador cambia los espacios duros de Quill por espacios normales', function () {
    expect(HtmlSanitizer::clean("<p>Estilo\u{00A0}de&nbsp;roca</p>"))->toBe('<p>Estilo de roca</p>');
});

<?php

use App\Mail\ContactMailable;
use Illuminate\Support\Facades\Mail;

// Formulario de contacto de Nosotros: llega a un buzón real, se responde al remitente y no es un relay abierto

function contactForm(array $overrides = []): array
{
    return ['contact' => array_merge([
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'purpose' => 'Consulta General',
        'message' => 'Hola, una consulta sobre Petorca.',
    ], $overrides)];
}

beforeEach(fn () => Mail::fake());

test('el mensaje llega al buzón de contacto y se responde a quien escribió', function () {
    $this->post(route('public.submit'), contactForm())
        ->assertRedirect(route('public.us') . '#contacto');

    Mail::assertSent(ContactMailable::class, function (ContactMailable $mail) {
        return $mail->hasTo(config('mail.contact_to'))
            && $mail->hasReplyTo('ana@example.com', 'Ana')
            && $mail->envelope()->subject === 'Summit Horns · Contacto: Consulta General';
    });
    expect(config('mail.contact_to'))->not->toContain('noresponder');
});

test('solo se aceptan los motivos del formulario y mensajes de largo razonable', function () {
    $this->post(route('public.submit'), contactForm(['purpose' => '<b>spam</b>']))->assertSessionHasErrors('contact.purpose');
    $this->post(route('public.submit'), contactForm(['message' => str_repeat('a', 3001)]))->assertSessionHasErrors('contact.message');
    Mail::assertNothingSent();
});

test('un bot que llena el campo trampa no envía nada, pero ve el mismo agradecimiento', function () {
    $this->post(route('public.submit'), contactForm(['website' => 'http://spam.example']))
        ->assertSessionHas('status');
    Mail::assertNothingSent();
});

test('hay un límite de mensajes por hora y avisa sin perder lo escrito', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('public.submit'), contactForm());
    }

    $this->post(route('public.submit'), contactForm(['message' => 'El sexto']))
        ->assertRedirect(route('public.us') . '#contacto')
        ->assertSessionHasErrors('auth')
        ->assertSessionHasInput('contact.message', 'El sexto');
    Mail::assertSent(ContactMailable::class, 5);
});

test('la página tiene un solo h1 y el formulario cuelga de un h2', function () {
    $html = $this->get(route('public.us'))->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<h2 class="form-card-title" id="form-card-title">Hablemos</h2>')
        ->and($html)->toContain('Encontré un error en un sector')
        ->and($html)->toContain(route('register'));
});

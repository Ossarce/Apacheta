<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

// Navegación sin recarga (Turbo). Ver docs/intent/navegacion-fluida-pwa.md.

test('el layout trae lo que necesita la navegación sin recarga', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="view-transition" content="same-origin">')
        ->toContain('<meta name="turbo-cache-control" content="no-preview">')
        ->toContain('<meta name="logged-in" content="false">')
        // La sesión ya no va en un script en línea del body (se redeclaraba en cada página)
        ->not->toContain('const isLoggedIn');
});

test('el meta logged-in refleja la sesión', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertSee('<meta name="logged-in" content="true">', false);
});

test('las páginas con editor no se guardan en la caché de Turbo', function () {
    Storage::fake('s3');
    seedClimbingCatalog();

    $html = $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
        ->get('/spots/nuevo')
        ->assertOk()
        ->getContent();

    // Turbo lee el primer meta turbo-cache-control: el de la página tiene que ir antes que el no-preview general
    $noCache = strpos($html, '<meta name="turbo-cache-control" content="no-cache">');
    expect($noCache)->not->toBeFalse()
        ->and($noCache)->toBeLessThan(strpos($html, '<meta name="turbo-cache-control" content="no-preview">'));
});

test('los mapas y editores ya no dependen de CDNs', function () {
    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('unpkg.com/leaflet')->not->toContain('cdn.jsdelivr.net/npm/quill');
});

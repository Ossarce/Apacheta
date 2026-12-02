<?php

use Illuminate\Support\Facades\Artisan;

// Se sirve antes de cargar vendor/: no puede depender de assets compilados, sesión ni base.

test('la página de mantenimiento es autocontenida', function () {
    $html = view('errors.503')->render();

    expect($html)->toContain('Estamos reequipando la vía')
        ->not->toContain('/build/')
        ->not->toContain('csrf-token');
});

test('se recarga sola, también cuando Turbo la pinta dentro de la app', function () {
    $html = view('errors.503')->render();

    // El navegador la refresca solo; si la pintó Turbo (fetch) se vuelve página completa. Nunca /up: Laravel la deja
    // fuera del mantenimiento y siempre responde 200
    expect($html)->toContain('<meta http-equiv="refresh" content="15">')
        ->toContain('if (window.Turbo) location.reload();')
        ->not->toContain('/up');
});

test('el modo mantenimiento sirve la página prerenderizada con 503', function () {
    Artisan::call('down', ['--render' => 'errors::503', '--retry' => 15, '--refresh' => 15]);

    try {
        $down = json_decode(file_get_contents(storage_path('framework/down')), true);
        expect($down['template'])->toContain('Estamos reequipando la vía')
            ->and($down['refresh'])->toBe(15);

        $this->get('/')->assertStatus(503)->assertSee('Estamos reequipando la vía');
    } finally {
        Artisan::call('up');
    }
});

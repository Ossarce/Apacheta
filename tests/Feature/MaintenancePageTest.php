<?php

use Illuminate\Support\Facades\Artisan;

// La página de mantenimiento se prerenderiza al bajar el sitio y se sirve antes de cargar vendor/: no puede
// depender de assets compilados (el deploy los está recompilando) ni de la sesión o la base.

test('la página de mantenimiento es autocontenida', function () {
    $html = view('errors.503')->render();

    expect($html)->toContain('Estamos reequipando la vía')
        ->not->toContain('/build/')
        ->not->toContain('csrf-token');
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

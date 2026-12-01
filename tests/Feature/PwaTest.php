<?php

// App instalable (PWA): manifest, service worker y página sin conexión (public/), y los metas del layout para Android
// e iOS/iPadOS. Ver docs/GUIA_ESTILOS.md (tema) y public/sw.js.

test('el manifest es válido e instalable', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray(['name' => 'Apacheta', 'start_url' => '/', 'scope' => '/', 'display' => 'standalone']);

    $sizes = collect($manifest['icons'])->groupBy('purpose')->map->pluck('sizes');
    expect($sizes['any']->all())->toContain('192x192', '512x512')
        ->and($sizes['maskable']->all())->toContain('512x512');

    foreach ($manifest['icons'] as $icon) {
        $path = public_path(ltrim($icon['src'], '/'));
        expect($path)->toBeFile();
        [$width, $height] = getimagesize($path);
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

test('el layout trae los metas de app instalable para Android e iOS', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="manifest" href="/manifest.json">')
        ->toContain('viewport-fit=cover')
        ->toContain('<meta name="apple-mobile-web-app-capable" content="yes">')
        ->toContain('<meta name="apple-mobile-web-app-title" content="Apacheta">')
        ->toContain('<meta name="theme-color" content="#faf8f3" media="(prefers-color-scheme: light)">')
        ->toContain('<meta name="theme-color" content="#24271f" media="(prefers-color-scheme: dark)">')
        ->toContain('apple-touch-icon')
        ->toContain('data-install-app')
        ->toContain('data-install-dialog');
});

test('la página sin conexión es autocontenida', function () {
    $html = file_get_contents(public_path('offline.html'));

    expect($html)->toStartWith('<!DOCTYPE html>')
        ->toContain('Estás sin señal')
        ->not->toContain('/build/')     // los assets compilados cambian en cada deploy
        ->not->toContain('csrf-token'); // nada de sesión
});

test('el service worker no guarda páginas y precarga lo que usa la página sin conexión', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain("request.mode === 'navigate'")
        ->toContain("request.method !== 'GET'");

    // Todo lo que precarga existe en public/ (si falta uno, la instalación del service worker falla entera)
    preg_match('/const SHELL = \[(.*?)\];/s', $sw, $match);
    preg_match_all("/'(\/[^']+)'/", $match[1], $urls);
    expect($urls[1])->not->toBeEmpty();
    foreach (array_merge($urls[1], ['/offline.html']) as $url) {
        expect(public_path(ltrim($url, '/')))->toBeFile();
    }
});

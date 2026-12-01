<?php

test('las páginas llevan las cabeceras de seguridad', function () {
    $this->get('/')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('X-Powered-By');
});

test('HSTS solo por HTTPS y sin includeSubDomains (domcloud.dev es compartido)', function () {
    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('también en las respuestas de error', function () {
    $this->get('/ruta-que-no-existe')
        ->assertNotFound()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

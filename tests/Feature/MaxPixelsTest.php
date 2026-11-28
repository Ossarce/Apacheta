<?php

use App\Rules\MaxPixels;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

// Tope de píxeles: protege la memoria del servidor al decodificar fotos (GD ~4 bytes por píxel)

test('rechaza una foto con más píxeles que el tope', function () {
    $validator = Validator::make(
        ['foto' => UploadedFile::fake()->image('grande.jpg', 60, 50)],
        ['foto' => [new MaxPixels(2_000)]],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('foto'))->toContain('demasiado grande');
});

test('acepta una foto dentro del tope', function () {
    $validator = Validator::make(
        ['foto' => UploadedFile::fake()->image('normal.jpg', 40, 40)],
        ['foto' => [new MaxPixels(2_000)]],
    );

    expect($validator->passes())->toBeTrue();
});

test('el formulario de sector usa el tope por defecto sin rechazar fotos normales', function () {
    $validator = Validator::make(
        ['foto' => UploadedFile::fake()->image('sector.jpg', 1200, 900)],
        ['foto' => [new MaxPixels]],
    );

    expect($validator->passes())->toBeTrue();
});

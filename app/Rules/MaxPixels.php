<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Tope de píxeles de una foto subida. GD necesita ~4 bytes por píxel al decodificarla: una foto de 48 MP pide ~200 MB,
 * más que un proceso PHP en el servidor de 1 GB. Lee solo el encabezado (getimagesize), sin decodificar la imagen.
 * Con JS, el navegador ya la achica a 2400 px (resources/js/images/downscale.js): esto frena lo que llegue por fuera.
 */
class MaxPixels implements ValidationRule
{
    public function __construct(private int $maxPixels = 40_000_000) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $size = @getimagesize($value->getRealPath());
        if (! $size) {
            return; // no es una imagen legible: lo rechaza la regla "image"
        }

        if ($this->maxPixels < $size[0] * $size[1]) {
            $fail('La foto es demasiado grande (:mp MP). Súbela de máximo :max MP o achícala antes de subirla.')
                ->translate(['mp' => round($size[0] * $size[1] / 1_000_000), 'max' => round($this->maxPixels / 1_000_000)]);
        }
    }
}

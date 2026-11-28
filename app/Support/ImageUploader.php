<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Todas las fotos que suben los usuarios pasan por aquí y se guardan en R2 (disco s3) en WebP: reducidas,
 * recomprimidas y sin metadatos (el driver GD no copia el EXIF, así que el GPS de la foto no se publica). WebP pesa
 * ~15–30 % menos que JPEG a la misma calidad y lo leen todos los navegadores actuales.
 *
 * - Portadas (sector, artículo del blog): recorte 4:3 a 1600×1200 + versión liviana 800×600 ("-sm").
 * - Avatares: recorte cuadrado (store).
 * - Topo: sin recorte, 2400 px + 1200 px + miniatura de 400 px (storeTopo).
 *
 * Las fotos anteriores siguen en JPEG con su nombre (.jpg): las URLs y srcset las tratan igual, solo que sin
 * versión liviana. No borra la imagen anterior al reemplazarla: el historial guarda el nombre y revertir la recupera
 * (los avatares y el blog no tienen historial: sus controladores borran la anterior).
 */
class ImageUploader
{
    public const SPOTS = 'images/spots/';

    public const ZONES = 'images/spots/zones/';

    public const BLOG = 'images/blog/';

    public const AVATARS = 'images/profiles/avatars/';

    public const TOPOS = 'images/spots/zones/topos/';


    public const QUALITY = 80;

    // Portada 4:3: la grande para el detalle (pantallas de alta densidad) y la liviana para tarjetas y teléfonos
    public const COVER_WIDTH = 1600;

    public const COVER_HEIGHT = 1200;

    public const COVER_SMALL_WIDTH = 800;

    public const COVER_SMALL_HEIGHT = 600;

    // Lado mayor máximo de una foto de topo: suficiente para trazar con detalle sin pesar demasiado
    public const TOPO_MAX_SIDE = 2400;

    // Versión liviana para el teléfono en la roca (a veces con poca señal)
    public const TOPO_SMALL_SIDE = 1200;

    // Miniatura: portada de la zona en el sector y tarjetas de «Fotos del topo»
    public const TOPO_THUMB_SIDE = 400;

    /**
     * Recorte exacto a $width×$height (avatares: cuadrado). Una sola versión.
     */
    public static function store(UploadedFile $file, string $directory, int $width = 800, int $height = 600): string
    {
        $name = Str::random(40).'.webp';
        $image = Image::read($file)->cover($width, $height);

        Storage::disk('s3')->put($directory.$name, (string) $image->toWebp(self::QUALITY));

        return $name;
    }

    /**
     * Portada de sector o artículo: recorte 4:3 a 1600×1200 (sin agrandar una foto más chica) y la versión
     * liviana de 800×600 con el mismo nombre + "-sm". Devuelve el nombre de la grande.
     */
    public static function storeCover(UploadedFile $file, string $directory): string
    {
        $base = Str::random(40);
        $image = Image::read($file)->coverDown(self::COVER_WIDTH, self::COVER_HEIGHT);
        Storage::disk('s3')->put("{$directory}{$base}.webp", (string) $image->toWebp(self::QUALITY));

        $image->coverDown(self::COVER_SMALL_WIDTH, self::COVER_SMALL_HEIGHT);
        Storage::disk('s3')->put("{$directory}{$base}-sm.webp", (string) $image->toWebp(self::QUALITY));

        return "{$base}.webp";
    }

    // Nombre de la versión liviana de una portada (solo las subidas en WebP la tienen; las JPEG antiguas no)
    public static function smallName(?string $name): ?string
    {
        return $name && str_ends_with($name, '.webp') && ! str_ends_with($name, '-sm.webp')
            ? Str::beforeLast($name, '.').'-sm.webp'
            : null;
    }

    public static function url(string $directory, string $name): string
    {
        // El disco antepone su root (AWS_ROOT, la carpeta dentro del bucket) también a la URL pública
        return Storage::disk('s3')->url($directory.$name);
    }

    // Foto de perfil (o la imagen por defecto)
    public static function avatarUrl(?string $name): string
    {
        return $name ? self::url(self::AVATARS, $name) : asset('images/base/avatar-default.png');
    }

    /**
     * src (la liviana si existe) y srcset (liviana 800w + grande 1600w) de una portada. Las JPEG antiguas
     * (800×600, sin versión liviana) quedan con una sola entrada.
     *
     * @return array{src: string, srcset: string}
     */
    public static function cover(string $directory, string $name): array
    {
        $large = self::url($directory, $name);
        $small = ($smallName = self::smallName($name)) ? self::url($directory, $smallName) : null;

        return [
            'src' => $small ?? $large,
            'srcset' => $small
                ? "{$small} ".self::COVER_SMALL_WIDTH."w, {$large} ".self::COVER_WIDTH.'w'
                : "{$large} ".self::COVER_SMALL_WIDTH.'w',
        ];
    }

    // Borra una portada y su versión liviana (blog: no tiene historial)
    public static function deleteCover(string $directory, ?string $name): void
    {
        if (! $name) {
            return;
        }
        Storage::disk('s3')->delete(array_filter([$directory.$name, ($small = self::smallName($name)) ? $directory.$small : null]));
    }

    /**
     * Foto de topo: sin recorte (las líneas se dibujan sobre la pared completa), reducida a TOPO_MAX_SIDE en su
     * lado mayor, más una versión liviana (TOPO_SMALL_SIDE) para el teléfono. Devuelve los nombres y el tamaño de
     * la original, que es el viewBox del SVG. image_sm es null si la foto ya era chica; image_thumb (400 px) siempre.
     *
     * @return array{image: string, image_sm: ?string, image_thumb: string, width: int, height: int}
     */
    public static function storeTopo(UploadedFile $file): array
    {
        $name = Str::random(40).'.webp';
        $image = Image::read($file)->scaleDown(self::TOPO_MAX_SIDE, self::TOPO_MAX_SIDE);
        [$width, $height] = [$image->width(), $image->height()];

        // La grande se usa para trazar con detalle: un poco más de calidad
        Storage::disk('s3')->put(self::TOPOS.$name, (string) $image->toWebp(85));

        $small = self::storeTopoSmall($image, $name, $width, $height);
        $thumb = self::storeTopoThumb($image, $name);

        return ['image' => $name, 'image_sm' => $small, 'image_thumb' => $thumb, 'width' => $width, 'height' => $height];
    }

    /**
     * Versión liviana de una foto de topo (ya leída: se reduce sobre la misma imagen). null si ya era chica.
     * También la usa el comando topos:small-images para las fotos subidas antes.
     */
    public static function storeTopoSmall(ImageInterface $image, string $name, int $width, int $height): ?string
    {
        if (max($width, $height) <= self::TOPO_SMALL_SIDE) {
            return null;
        }

        $small = Str::beforeLast($name, '.').'-sm.webp';
        $image->scaleDown(self::TOPO_SMALL_SIDE, self::TOPO_SMALL_SIDE);
        Storage::disk('s3')->put(self::TOPOS.$small, (string) $image->toWebp(self::QUALITY));

        return $small;
    }

    /**
     * Miniatura de una foto de topo (ya leída: se reduce sobre la misma imagen). También la usa el comando
     * topos:small-images para las fotos subidas antes.
     */
    public static function storeTopoThumb(ImageInterface $image, string $name): string
    {
        $thumb = Str::beforeLast($name, '.').'-thumb.webp';
        $image->scaleDown(self::TOPO_THUMB_SIDE, self::TOPO_THUMB_SIDE);
        Storage::disk('s3')->put(self::TOPOS.$thumb, (string) $image->toWebp(self::QUALITY));

        return $thumb;
    }
}

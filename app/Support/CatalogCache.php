<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Caché de datos del catálogo que cambian poco y se piden en cada visita: los sectores del mapa de la portada y los
 * filtros de /spots. Se vacía al guardar, borrar o restaurar un sector, zona, vía, boulder o tipo de escalada
 * (AppServiceProvider); la hora de vida es solo un respaldo.
 */
class CatalogCache
{
    public const HOME_MAP = 'catalog.home-map';

    public const SPOTS_FILTERS = 'catalog.spots-filters';

    private const TTL = 3600;

    public static function remember(string $key, Closure $callback): mixed
    {
        return Cache::remember($key, self::TTL, $callback);
    }

    public static function forget(): void
    {
        Cache::forget(self::HOME_MAP);
        Cache::forget(self::SPOTS_FILTERS);
    }
}

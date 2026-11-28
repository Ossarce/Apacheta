# ADR-005: Mapa de spots con Leaflet + markercluster sobre OpenStreetMap

**Status:** Accepted  
**Date:** 2025-01-18  
**Deciders:** Esteban (Ossarce)  
**Technical Story:** Commits `589b332` (Leaflet + OSM + MapTiler/Nominatim), `896d6e4` (cluster map), `63f14c6` (botón a Google Maps)  
**Tags:** frontend, mapas, geolocalización

> ADR retroactivo, escrito el 2026-10-05 a partir del código y de los commits.

> **Actualización 2026-11-16:** la decisión sigue vigente. Donde este ADR dice "formulario admin", hoy es el formulario comunitario de sectores (`resources/views/community/spot-form.blade.php`), que usa cualquier miembro con correo verificado. La key de MapTiler se lee con `config('services.maptiler.key')`. El listado `/spots` ya tiene filtros por texto, tipo de escalada, acceso y región; los filtros *sobre el mapa* siguen pendientes.

---

## Context

### Problem Statement
Los usuarios necesitan ver dónde están los spots y llegar a ellos. Los administradores necesitan registrar la ubicación exacta de cada spot (latitud, longitud y región) sin escribir coordenadas a mano.

### Technical Context
- Se agregaron `region`, `latitude` y `longitude` a `spots` (migración `2025_01_16_010434`).
- La home necesita mostrar todos los spots a la vez, y pueden estar muy juntos.
- Presupuesto: cero para servicios de mapas.

---

## Decision Drivers

### Must Have
- Mapa interactivo gratuito, sin tarjeta de crédito.
- Agrupación de marcadores cercanos.
- Selección de ubicación en el formulario admin, con la región obtenida automáticamente.

### Should Have
- Instrucciones de llegada.

---

## Considered Options

### Option 1: Leaflet + Leaflet.markercluster + tiles OSM; MapTiler/Nominatim para geocodificar; Google Maps solo como enlace ✅
**Pros:**
- ✅ Leaflet y OSM son libres y gratuitos.
- ✅ markercluster resuelve la agrupación en la home.
- ✅ La geocodificación inversa de MapTiler devuelve la región. Nominatim permite buscar por nombre.
- ✅ Las direcciones se delegan a Google Maps con un simple enlace, sin API key de Google.

**Cons:**
- ❌ Tres servicios externos distintos (OSM, MapTiler, Nominatim) más los CDN de Leaflet.
- ❌ Nominatim y los tiles de OSM tienen políticas de uso justo (sin uso intensivo, con atribución).
- ❌ La key de MapTiler queda expuesta en el navegador. Hay que restringirla por dominio.

### Option 2: Google Maps JavaScript API
**Pros:**
- ✅ Mapa, geocodificación, clustering y rutas en un solo proveedor.

**Cons:**
- ❌ Requiere facturación activa. El costo crece con el tráfico.

### Option 3: Mapbox GL JS
**Cons:**
- ❌ Requiere cuenta y token; el plan gratuito tiene límites de carga de mapas. <!-- TODO: confirmar si se evaluó -->

---

## Decision Outcome

### Chosen Option
**"Option 1: Leaflet + markercluster + OSM, con MapTiler/Nominatim y enlace a Google Maps"**

### Rationale
Cubre todos los requisitos sin costo y sin atarse a un proveedor. Google Maps solo se usa donde aporta un valor que no se consigue gratis (rutas paso a paso), y únicamente como enlace externo.

### Accepted Tradeoffs
- Depende de servicios públicos con límites de uso.
- Las librerías se cargan desde `unpkg.com`.

---

## Consequences

### Positive Consequences
- La home muestra un mapa de clústeres. Cada marcador incluye el nombre, el tipo de escalada y la cantidad de vías o boulders (`PublicPageController@home`, `Spot::countRoutes()` / `countBoulders()`).
- Los formularios admin de spots capturan coordenadas y región automáticamente.

### Negative Consequences
- `MAPTILE_API_KEY` se lee con `env()` en las vistas. Deja de funcionar si se cachea la configuración, así que conviene moverla a `config/services.php`.
- Los estilos de mapas están en reglas globales. El commit `1b67ed5` deja pendiente moverlos a su propio archivo.

---

## Related Decisions
- [ADR-001](ADR-001-monolito-laravel-blade.md): la vista Blade entrega los spots serializados al JS del mapa.

### Future Decisions Needed
- Filtros de sectores sobre el mapa (región, tipo de escalada). Se pausaron en `af47c9c`. El listado `/spots` ya los tiene; falta llevarlos al mapa.
- Empaquetar Leaflet con Vite en vez de usar CDN.

---

## References
- [Leaflet](https://leafletjs.com/)
- [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster)
- [OSM Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/)
- [Nominatim Usage Policy](https://operations.osmfoundation.org/policies/nominatim/)
- [MapTiler Geocoding API](https://docs.maptiler.com/cloud/api/geocoding/)

---

## Decision History

| Date | Status | Author | Changes |
|------|--------|--------|---------|
| 2025-01-18 | Accepted | Esteban | Implementación del mapa y del cluster map |
| 2025-01-19 | Accepted | Esteban | Tipo de escalada y cantidad de líneas en los marcadores |
| 2026-10-05 | Accepted | Esteban | ADR documentado retroactivamente |

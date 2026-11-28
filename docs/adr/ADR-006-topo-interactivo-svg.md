# ADR-006: Topo interactivo en SVG sobre fotos limpias

**Status:** Accepted  
**Date:** 2026-11-18  
**Deciders:** Esteban (Ossarce)  
**Tags:** topo, zonas, frontend, datos

> ADR retroactivo, reconstruido el 2026-11-28 a partir del plan original de la funcionalidad y del código. El
> plan de ese día pedía escribirlo, pero nunca se escribió.

---

## Context

Cada zona tenía una sola foto (`zones.image`, recortada a 800×600) con las líneas de las vías **dibujadas dentro de
la imagen**. Cualquier cambio (una vía nueva, una corrección, una vía eliminada) obligaba a rehacer la foto, y no
había forma de editar, auditar ni reportar una línea por separado.

## Decision

Fotos **limpias** por zona (topos) y, encima, las líneas guardadas como **datos vectoriales** ligados a cada vía o
boulder, dibujadas en **SVG**. Todo sigue en el monolito Blade + JS vanilla (ADR-001).

- **Coordenadas normalizadas (0–1):** cada línea guarda sus puntos como `[x, y, oculto?]` relativos al tamaño de la
  foto (`topo_lines.points`, JSON). No dependen de la resolución ni de la versión de la foto que se sirva (grande,
  `-sm` o miniatura).
- **Una tabla por foto:** `topos` (zona, imagen, ancho y alto reales, descripción, orden) y `topo_lines` (una línea
  por vía en cada foto: `unique(topo_id, climbable_type, climbable_id)`). Una vía puede aparecer en varias fotos.
  Las marcas (pie, inicio sentado, reunión, top), la posición del número y las variantes (`branch_of_id`) son
  columnas de la línea.
- **SVG renderizado en el servidor** (`partials/topo.blade.php`): funciona sin JS y es indexable.
  `App\Support\TopoPath` pasa los puntos a una curva suave (Catmull-Rom → Bézier). El editor usa el mismo algoritmo
  en `resources/js/topo/geometry.js`, y `tests/Unit/TopoPathTest.php` fija los mismos casos para los dos.
- **Editor comunitario sin librerías** (`resources/js/topo/editor.js`): pointer events (ratón y táctil en una sola
  API) y coordenadas con `getScreenCTM().inverse()`. Guarda el topo completo de una vez (`TopoLineController::sync`)
  con un número de versión: si alguien guardó antes, responde 409 en vez de pisar su trabajo.
- **Auditoría por línea:** `Topo` y `TopoLine` usan `Auditable` y `SoftDeletes`. Cada línea queda en el historial y
  se puede revertir o restaurar como un sector o una vía. El trazado se muestra como un campo opaco ("cambió el
  trazado").

## Why not

- **Canvas:** dibuja píxeles. Habría que reimplementar la detección de clics, el foco, la accesibilidad y el
  escalado, que SVG trae de serie (elementos con `tabindex` y `aria-label`, y `vector-effect: non-scaling-stroke`
  para que el grosor sea constante en cualquier tamaño). Además, no se ve sin JS.
- **Librerías de dibujo (Fabric, Konva, Paper):** suman peso y una dependencia para algo acotado: polilíneas
  suavizadas con unas pocas marcas. El sitio es vanilla JS (ADR-001).
- **Líneas dentro de la imagen:** es el problema que se resuelve aquí.

## Consequences

- Corregir una línea no toca la foto, y la foto se puede cambiar sin rehacer las líneas, si el encuadre es similar.
- La geometría vive en dos lenguajes (PHP y JS). Si cambia una, cambia la otra, y el test compartido lo vigila.
- Los campos JSON del historial se registran como el string crudo, para que revertir no los codifique dos veces
  (`Activity::revert`).

## Later changes

- **2026-11-18, zonas unificadas con el topo:** crear una zona es subir su primera foto del topo, y la portada de
  la zona sale de esa foto. `zones.image` (nullable) solo queda en zonas antiguas. «Editar zona» lista y ordena las
  fotos, y el editor del topo solo trabaja con vías y líneas.
- **2026-11-18, imágenes (ADR-004):** fotos de topo en WebP, sin recorte: 2400 px en el lado mayor, una versión
  liviana `-sm` de 1200 px y una miniatura `-thumb` de 400 px.

## Not implemented (left in the original plan)

- Un panel lateral con la ficha de la vía al tocar su línea.
- Comentarios por vía o boulder.
- Topos y líneas en la papelera de moderación. Hoy se restauran desde el historial.

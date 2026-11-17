# Guía de estilos — Summit Horns

**Estado:** Vigente (v1, derivada del rediseño del navbar)
**Fecha:** 2026-10-06
**Rama de trabajo:** `feat/actualizacion-estilos`
**Referencia viva:** `resources/scss/base/_theme.scss`, `resources/scss/layout/_header.scss`, `resources/scss/layout/_nav.scss`

> El navbar es el primer componente con el estilo nuevo. Esta guía resume sus decisiones para replicarlas en el resto del sitio (footer, cards, formularios, botones, admin) sin rehacerlas en cada parte.

---

## 1. Principios

1. **Opaco y con contraste.** El texto siempre va sobre un fondo sólido o sobre un velo con el color del tema. Nada de fondos translúcidos ("glass") sobre contenido: se probó y el texto se perdía.
2. **La transparencia solo va sobre fotos.** Se permite dejar ver la imagen de la montaña (hero, menú móvil sobre el hero), porque ahí el fondo es controlado y oscuro.
3. **Todo color pasa por tokens de tema.** Nada de hex sueltos en componentes nuevos. Así el modo claro/oscuro funciona sin duplicar reglas.
4. **Identidad de roca, no de plantilla.** Paleta de piedra cálida, musgo y ocre (el combo azul pizarra + ámbar es el de las plantillas generadas con IA). Nada de íconos en círculos ni flechas circulares en tarjetas: mejor fotos reales o tipografía.
5. **Hablar como escalador.** "Sectores" (no "spots"), "beta", etc. Ver la sección 3.1.
6. **Moderno pero sobrio.** Píldoras, esquinas redondeadas, sombras suaves y transiciones cortas. Nada de MAYÚSCULAS en botones ni bordes blancos duros. El hover cambia color/fondo, **sin mover nada**: nada de lift (`translateY`), zoom de fotos, press que encoge ni entradas en cascada — esa combinación es la firma de las plantillas generadas. La animación se reserva para abrir/cerrar (menú móvil, mapa).
7. **Primero móvil, siempre responsive.** Cada componente se revisa a 375, 768, 820, 1280 y 1440px.
8. **Se conserva el comportamiento.** Modernizar no es cambiar cómo funciona algo: se mantienen animaciones, flujos y clases que usa el JS.

---

## 2. Tema claro / oscuro

### Cómo funciona
- Los tokens viven en `resources/scss/base/_theme.scss` (se carga justo después de `variables` en `app.scss`).
- `:root` define el **modo claro** (por defecto).
- El **modo oscuro** se activa de dos formas:
  - `@media (prefers-color-scheme: dark)` → `:root:not([data-theme="light"])`, que sigue al sistema salvo que el usuario elija claro.
  - `:root[data-theme="dark"]`, que lo fuerza el usuario.
- **Botón de tema** (`[data-theme-toggle]`): dos estados, **claro ↔ oscuro**. No hay opción "automático" visible, porque mucha gente no la entiende.
  - Mientras el usuario no elija, el sitio sigue al sistema (en vivo) y el botón se ajusta solo.
  - Al hacer clic se cambia al modo opuesto, se guarda `theme` (la elección) y `theme-system` (el modo que tenía el sistema en ese momento) en `localStorage`, y se pone `data-theme` en `<html>`.
  - **La elección vale mientras el sistema no cambie.** Si el usuario cambia el modo de su sistema (con la página abierta o entre visitas), la elección se descarta y se vuelve a seguir al sistema: el cambio del sistema es la señal más reciente. Antes, un clic viejo dejaba el sitio "pegado" en un modo aunque el sistema cambiara.
  - **El ícono muestra el modo al que se cambia:** luna (`dark_mode`) en modo claro, sol (`light_mode`) en modo oscuro. `aria-label`: "Activar modo oscuro/claro".
  - Ubicación: al final del navbar en escritorio (`.theme-toggle--desktop`) y en la esquina superior derecha, a la altura del logo, en móvil (`.theme-toggle--mobile`).
  - Un script en el `<head>` (antes del CSS) aplica la preferencia guardada para evitar el parpadeo al cargar.
  - Lógica en `resources/js/app.js` (`initThemeToggle`). Si `localStorage` está bloqueado, el botón funciona igual pero no recuerda la elección.

### Herramientas Sass (`@use '../base/theme' as t;`)
| Mixin | Uso |
|---|---|
| `t.tema-oscuro` | Reglas que no son colores y cambian con el tema. Ej.: mostrar `.logo-claro` y ocultar `.logo-oscuro`. Emite los dos selectores (sistema + `data-theme`). |
| `t.tokens-oscuros` | Aplica los tokens oscuros en un contexto local. Ej.: el hero (`.header.inicio:not(.sticky)`) los usa para tener "texto claro sobre foto" en cualquier tema. |

### Sobrescribir tokens localmente
Un contenedor puede redefinir tokens y todos sus hijos se adaptan solos. Así funciona el navbar sobre la foto:

```scss
.header.inicio:not(.sticky) {
    @include t.tokens-oscuros;
    --color-text: #fffcfa;
    --color-border: rgba(255, 252, 250, .45);
}
```

Usa este patrón (no selectores duplicados) cuando un componente tenga que verse distinto en un contexto.

---

## 3. Paleta (tokens)

Los tokens son globales (`--color-*`, `--shadow-*`) y viven en `resources/scss/base/_theme.scss`. Los usan el navbar y la portada.

Paleta **"granito, musgo y ocre"**: piedra cálida, texto carbón, musgo para activo/hover y ocre tosco para el CTA. En oscuro: basalto con matiz verdoso.

| Token | Claro | Oscuro | Uso |
|---|---|---|---|
| `--color-page` | `#e9e5dc` piedra | `#1a1c18` basalto | Fondo de las bandas de sección (en claro = `$body`) |
| `--color-surface` | `#faf8f3` hueso | `#24271f` | Fondo de barras, paneles y tarjetas |
| `--color-surface-2` | `#f0ece2` | `#3d4133` | Fondo secundario: píldora de perfil, botones icono |
| `--color-text` | `#262721` carbón | `#ece8dc` | Texto principal |
| `--color-text-muted` | `#66675b` | `#a8a898` | Texto secundario |
| `--color-border` | `#dcd6c8` | `#3b4035` | Bordes, separadores, botones outline |
| `--color-active-bg` | `#e4e9d6` musgo claro | `#465431` | Fondo de estado activo **y hover** (en oscuro, separado 1.9:1 de la barra para que el hover se note) |
| `--color-active-text` | `#4a6332` musgo | `#b3c98c` | Texto de activo/hover; enlaces de tarjeta |
| `--color-accent` | `#c98a2b` ocre | `#c98a2b` | CTA primario, focus, borde hover de tarjetas |
| `--color-accent-hover` | `#d69a3e` | `#d69a3e` | Hover del CTA |
| `--color-accent-ink` | `#262721` | `#262721` | Texto **sobre** ocre |
| `--color-danger` | `#b3412e` óxido | `#c4513c` | Acciones destructivas (hover relleno, texto blanco) |
| `--color-danger-text` | `#b3412e` | `#e07a64` | Texto/borde de error en formularios (el danger oscuro da 3.3:1, no sirve como texto) |
| `--color-danger-bg` | `#f6e4df` | `#3a2622` | Fondo de la alerta de error (`.form-alert--error`) |
| `--toast-bg` / `--toast-text` | `#262721` / `#faf8f3` | `#ece8dc` / `#262721` | Toast **invertido** respecto del tema |
| `--toast-success/error/warning/info` | `#b3c98c` / `#e07a64` / `#c98a2b` / `#a8a898` | `#4a6332` / `#b3412e` / `#8a5a14` / `#66675b` | Ícono y barra del toast (≥ 4.5:1 sobre `--toast-bg`) |
| `--shadow-bar` | borde 1px + `0 .8rem 2.4rem rgba(38,39,33,.08)` | borde 1px + `… rgba(0,0,0,.35)` | Sombra de barras y paneles |
| `--shadow-card` | `0 .2rem .6rem rgba(38,39,33,.06)` | `… rgba(0,0,0,.3)` | Sombra de tarjetas en reposo |
| `--shadow-card-hover` | `0 1.2rem 2.4rem rgba(38,39,33,.12)` | `… rgba(0,0,0,.45)` | Sombra de tarjetas en hover y de píldoras flotantes |

### Contraste verificado (WCAG AA ≥ 4.5:1 para texto)
| Par | Claro | Oscuro |
|---|---|---|
| Texto / superficie | 14.2 | 12.4 |
| Texto / página | 12.0 | 14.0 |
| Muted / superficie | 5.4 | 6.3 |
| Muted / página | 4.6 | — |
| Activo (musgo) / fondo activo | 5.4 | 4.5 |
| Fondo activo / barra (visibilidad del hover) | — | 1.9 |
| Enlace musgo / superficie | 6.3 | 8.4 |
| Tinta `#262721` / ocre `#c98a2b` | 5.1 | 5.1 |
| Blanco / peligro | 5.7 | 4.6 |
| Error texto / superficie | 5.3 | 5.2 |
| Error texto / fondo de alerta | 4.6 | 4.8 |
| Texto toast / fondo toast | 14.2 | 12.3 |
| Colores de estado / fondo toast | 5.1–8.4 | 4.6–5.5 |
| ⚠️ Blanco / ocre | **2.9, no usar** | |

**Regla:** sobre el ocre el texto va oscuro (`--color-accent-ink`), nunca blanco.

### Variables Sass heredadas
`_variables.scss` mantiene la paleta antigua (`$negro`, `$amarillo`, `$blue`, `$tblue`, `$error`…). **No usarla en componentes nuevos.** Se irá reemplazando por tokens a medida que se migre cada vista.

---

## 3.1 Vocabulario

El copy es parte del estilo: hablamos como escaladores, no como una app.

| En la interfaz | En vez de | Notas |
|---|---|---|
| **Sectores** | Spots | Solo texto visible. Rutas (`/spots`, `public.spots`), modelos y tablas **no cambian**. |
| **Beta y consejos** | Consejos varios | "Beta": la info para encadenar una vía. Enlace al blog: "Leer la beta". |
| **¿Conoces un sector que no está en el mapa?** | Prepárate para la aventura | Banner de la portada. Texto: "Summit Horns lo armamos entre escaladores. Comparte tu beta, tus fotos o un sector nuevo." Botón: "Colabora con el proyecto" (→ Contacto). |
| Leer artículo | (título como único link) | CTA de las cards del blog. |
| Más allá de las cumbres | Más Allá de las Cumbres | Sin mayúsculas de título. |
| Sectores favoritos | Spots favoritos | Perfil. |
| Etiquetas | Categorías | Blog y admin. Tabla y modelo (`entry_categories`, `EntryCategory`) no cambian. |

Ya aplicado en navbar, footer, portada, `/spots`, Nosotros ("Por qué existe Summit Horns"), Contacto ("Hablemos"), botón de `spot.blade.php` y perfil. Pendiente revisar el resto de vistas públicas y el admin a medida que se migren.

## 4. Tipografía

- Fuente: **Lato** (`v.$fuente_principal`). Pesos: 300 (títulos h1–h4 heredados), 400 texto, 700 navegación y botones.
- Escala base: `html { font-size: 62.5% }`, así que **1rem = 10px**.
- Navegación: 1.5rem en tablet, 1.6rem en desktop, 1.7rem en filas móviles. Peso 700, `letter-spacing: .02em`.
- Botones: 1.4rem (1.3rem en tablet), peso 700, **sin `text-transform`**.
- Textos de una línea en barras y botones: `white-space: nowrap` para que no se partan en tablet.

---

## 4.1 Íconos: Material Symbols Rounded

- Set oficial: **Material Symbols Rounded** de Google (combina con las píldoras). Boxicons queda solo mientras dure la migración.
- Se cargan desde Google Fonts **solo con los íconos usados** (parámetro `icon_names`, en el `<link>` de `layouts/app.blade.php`):
  - Al usar un ícono nuevo, agregar su nombre a `icon_names` **en orden alfabético** (si no está en la lista, se ve el texto del nombre).
  - Nombres: buscarlos en <https://fonts.google.com/icons> (estilo *Rounded*).
- Markup: `<span class="material-symbols-rounded" aria-hidden="true">menu</span>`. Es una ligadura: el texto **es** el ícono, así que para cambiarlo desde JS se cambia `textContent` (no clases).
- Relleno: clase `icon-fill` (`FILL 1`); por defecto van con contorno. Ej.: usuario logueado `person` relleno, invitado `person` contorno.
- Tamaño con `font-size`. En botones circulares, ~55% del diámetro (mixin `icon-button` en `_nav.scss`).
- Estilos base en `resources/scss/layout/_icons.scss`.

### Migración desde Boxicons (de a poco, por vista)
| Boxicons | Material Symbols | Dónde |
|---|---|---|
| `bx-menu` / `bx-x` | `menu` / `close` | ✅ navbar público · ⏳ sidebar admin |
| `bx-user` / `bxs-user` | `person` (contorno / `icon-fill`) | ✅ navbar público |
| Ilustraciones `iconcompass.svg` / `icontent.svg` | **ninguno**: reemplazadas por fotos | ✅ portada |
| — (nuevo) | `touch_app` | ✅ portada (mapa) |
| — (nuevo) | `link` / `location_on` / `photo_camera` | ✅ perfil público y su edición |
| Íconos de Notyf (`<i>`) | `check_circle` / `error` / `warning` / `info` / `close` | ✅ toasts (app y admin; el admin carga solo estos) |
| SVG `iconbus.svg` / `iconcar.svg` / `iconobicicleta.svg` | `directions_bus` / `directions_car` / `directions_bike` (+ `sr-only` con el significado) | ✅ cards de sectores (`spotslisting`) · ⏳ detalle `spot.blade.php` |
| `bx-arrow-back` | breadcrumb (sin ícono) | ✅ detalle de sector, zona y entrada · ⏳ admin |
| `bx-trash` | `delete` | ✅ comentarios · ⏳ admin |
| `bxs-pencil` | `edit` | ⏳ |
| `bxs-map` | `map` | ⏳ |
| `bxs-grid` | `grid_view` | ⏳ |
| `bx-world` | `public` | ⏳ |
| `bx-log-out` | `logout` | ⏳ |
| `bx-chevron-down` | `expand_more` | ✅ select de formularios (`.field-select`), "Ver respuestas" · ⏳ admin |
| Ilustraciones `iconbus/iconcar/iconobicicleta.svg` en el detalle | `directions_*` | ✅ detalle del sector |
| — (nuevo) | `directions`, `favorite`, `reply`, `schedule` | ✅ detalle del sector, comentarios, artículo |
| `&laquo;` / `&raquo;` (texto) | `chevron_left` / `chevron_right` | ✅ paginación |
| `bx-menu-alt-left` | `menu_open` | ⏳ |
| `bx-border` | revisar uso | ⏳ |
| `bxl-instagram`, `bxl-facebook-square` | **sin equivalente** en Material: SVG en línea (`.profile-link-logo`, `currentColor`) | ✅ perfil · ⏳ admin |

Cuando no quede ningún `bx` en una plantilla, se puede quitar el `<link>` de Boxicons de ese layout. ✅ `layouts/app` ya no carga Boxicons (tampoco jQuery, DataTables, Quill ni SweetAlert: el sitio público no los usa; siguen en `layouts/admin`).

---

## 5. Forma, espaciado y profundidad

| Elemento | Valor |
|---|---|
| Píldora (links, botones, perfil) | `border-radius: v.$radio-pill` (99.9rem) |
| Paneles (menú móvil desplegado) | `border-radius: 0 0 1.6rem 1.6rem` |
| Botón icono circular | 4.8rem × 4.8rem, `border-radius: 50%` |
| Padding botón | `.7rem 1.8rem` (tablet `.6rem 1.3rem`) |
| Padding link de navegación | `.7rem 1.5rem` desktop, `.7rem .9rem` tablet |
| Borde de botón outline | `1.5px solid var(--color-border)` |
| Sombra de barra | `var(--shadow-bar)` |
| Área táctil mínima | 4.4rem (botones) / 4.8rem (filas de menú) |

---

## 6. Componentes

### Links de navegación
- Píldora con fondo transparente y texto `--color-text`.
- **Hover = activo:** `--color-active-bg` + `--color-active-text`. El hover neutro con gris tenía muy poco contraste.
- Activo: clase `is-active` + `aria-current="page"`, calculado en Blade con `request()->routeIs(...)`. Incluye las rutas hijas (p. ej. Spots → `public.spots`, `public.spot`, `public.zone`).

### Botones
| Variante | Estilo | Ejemplo actual |
|---|---|---|
| **Primario** | Relleno `--color-accent`, texto `--color-accent-ink`; hover `--color-accent-hover` | Regístrate · **clase reutilizable `.button-primary`** (`_buttons.scss`): "Colabora con el proyecto" · `.spot-cta` ("Explorar sector", a lo ancho de la card) |
| **Secundario / outline** | Transparente, borde `--color-border`, texto `--color-text`; hover `--color-surface-2` | Inicia Sesión · **clase reutilizable `.button-outline`** (`_buttons.scss`): "Ver todos los sectores" |
| **Peligro** | Outline; en hover pasa a relleno `--color-danger` con texto blanco | Cerrar Sesión |
| **Peligro relleno** (`.button-danger`) | Relleno `--color-danger`, texto blanco (5.7:1 / 4.6:1); hover `brightness(1.08)` | Confirmar un borrado en el diálogo |
| **Píldora de perfil** | Fondo `--color-surface-2`, avatar circular de 2.8rem | Usuario |
| **Icono circular** (solo controles: menú, tema) | Mixin `icon-button($size)`: fondo `--color-surface-2`, borde `--color-border`; hover = activo | Hamburguesa (4.8rem), tema (4rem) |

Todos llevan `:focus-visible` con `outline: 2px solid var(--color-accent)`. Ningún botón se mueve en hover ni en `:active` (ver el principio 6).

> El mixin heredado `m.button` (mayúsculas, radio .3rem) queda **obsoleto** para vistas nuevas. Al migrar una vista, sus botones pasan a estas variantes.

### Bandas de sección
- Cada bloque modernizado es una `<section class="home-band">` de ancho completo con `background: var(--color-page)` y padding vertical de 4rem (5.6rem en tablet+). Dos bandas seguidas no duplican el espacio (`.home-band + .home-band { padding-top: 0 }`).
- En claro se ve igual que el fondo actual; en oscuro la banda entera se oscurece aunque el resto de la página siga claro.
- Título `.band-title` (Lato 700, 3rem → 3.6rem, `--color-text`, centrado) y bajada opcional `.band-lead` (1.6rem, `--color-text-muted`).
- Estilos en `resources/scss/layout/_home.scss`.

### Tarjeta destacada (`.feature-card`)
- **Con foto real, sin íconos ni flechas.** Enlace completo (`<a>`): `.feature-photo` (`<img alt="">`, decorativa) + `.feature-body`.
- Foto arriba en móvil/tablet (16 → 18rem de alto) y a la izquierda en desktop (42% del ancho, mín. 22rem), `object-fit: cover`, `object-position: center 35%`.
- Fondo `--color-surface`, borde `--color-border`, radio 1.6rem, `--shadow-card`.
- `h3` 2 → 2.4rem 700 sin mayúsculas, `p` 1.5 → 1.6rem `--color-text-muted`.
- CTA de texto `.feature-cta` subrayado (2px, offset .5rem, color musgo). En hover el subrayado pasa a ocre y 3px.
- Hover/focus de la tarjeta: borde `--color-accent` + `--shadow-card-hover`. Sin lift ni zoom de foto.
- Grilla `.feature-grid`: 1 columna en móvil, 2 en tablet+, mismo ancho máximo que el mapa (120rem).
- Fotos actuales: `encuentra.webp` (Sectores) y `spot-admin-card.webp` (Beta y consejos).
- Descartado: ícono en círculo + flecha circular (genérico, "look de plantilla").

### Card de sector (`.contenedor-spots .spot`)
Partial `resources/views/public/spotslisting.blade.php`, compartido por la portada ("Últimos sectores agregados") y `/spots`.
- **Todo con scope `.contenedor-spots`**, porque `spot.blade.php` reutiliza `.favorite-name-container`, `.guide-icons` y `.spot-data` con su propio estilo, y `bloglisting.blade.php` usa `.mini-pic`.
- Grilla: `display: grid; gap: 2rem`, 3 columnas en tablet+. (El mixin `m.grid($cols, $gap)` recibe el gap sin unidad, `m.grid(3,2)` da `gap: 2`, que es inválido: pasar siempre con unidad.)
- Card: `--color-surface`, borde `--color-border`, radio 1.6rem, `--shadow-card`, `overflow: hidden`. Hover/`:focus-within`: borde `--color-accent` + `--shadow-card-hover`, sin movimiento.
- Foto (`.mini-pic img`): 20rem de alto, `object-fit: cover`.
- Nombre (`h3` 2rem 700) y corazón (SVG `liked`/`unliked`, sin cambios; los usa `toggleSpotLikeButton`) en una fila `space-between`.
- Datos (`.spot-data`): "Zonas / Vías / Boulders" en 1.4rem `--color-text-muted`.
- Descripción: **texto plano** `Str::limit(strip_tags($spot->description ?? ''), 150)`. La descripción es HTML de Quill y cortarla con `Str::limit` podía dejar etiquetas abiertas; además sus `<p>` heredaban el estilo global.
- `.short-description` con `flex: 1`: empuja íconos y botón al fondo, así las cards de una fila quedan alineadas.
- Transporte: íconos Material 2.4rem `--color-text-muted`, alineados a la izquierda, con `title` (tooltip) y `<span class="sr-only">` con el significado.
- Botón `.spot-cta` (primario, a lo ancho).

### Card de entrada (`.entries-grid .blog-entry`)
Partial `resources/views/public/bloglisting.blade.php`, compartido por la portada y `/blog` (con `<x-pagination>` debajo).
- Mismo lenguaje que la card de sector: grilla `gap: 2rem` (2 columnas en tablet+), card `--color-surface` con borde, radio 1.6rem y `--shadow-card`; hover/`:focus-within` solo cambia borde y sombra.
- **Toda la card es clickeable** con el patrón de *link estirado*: el link del título (`.entry-link`) tiene un `::after` con `position: absolute; inset: 0` sobre la card (`position: relative`). El autor (`.entry-author`) va con `position: relative; z-index: 2` por encima y lleva a su perfil. Un solo link por artículo (más el del autor) para teclado y lectores de pantalla; "Leer artículo" es un `<span aria-hidden>` decorativo.
- Hover de la card = hover del artículo (borde ocre, título musgo, subrayado del CTA ocre), salvo si el mouse está sobre el autor (`:not(:has(.entry-author:hover))`). Foco de teclado en el título: contorno en toda la card (`:has(.entry-link:focus-visible)`).
- Patrón reutilizable para cualquier card que deba ser clickeable entera y tenga un link secundario adentro.
- Foto arriba (22rem, `object-fit: cover`), sin link propio.
- Etiquetas como píldoras musgo (`<span>`, la card ya es un link): hasta 3 y "+N".
- Título `h3` 2rem 700 con link (hover musgo). Byline: autor (link al perfil) · fecha `<time>` en español con `->locale('es')->translatedFormat('j M Y')` (la app está en `en`).
- Extracto en **texto plano** (`Str::limit(strip_tags(...), 150)`), `flex: 1` para alinear el CTA "Leer artículo" (subrayado musgo, hover ocre, alineado a la derecha).
- Scope `.entries-grid`: el detalle de la entrada (`entry.blade.php`) sigue usando `.meta-info`, `.entry-title` y `.entry` globales.

### Banda con foto y llamado a la acción (`.cta-band`)
- Foto real de fondo (`nosotros.webp`) con un velo de basalto uniforme (`.6`) y un refuerzo radial al centro (`.55 → 0`), donde va el texto.
- **Contenido centrado**, como el resto de los títulos de banda (`max-width: 60rem`, la bajada a 48rem): `h2` 3 → 4rem 700 y `p` 1.7rem con **colores fijos claros** (`#fffcfa`/`#ece8dc`), porque el texto siempre va sobre la foto oscura (principio 2), y un `.button-primary`.
- Padding 6.4rem → 8rem en desktop. No es una `.home-band`: corta el ritmo de las bandas a propósito.

### Footer (`.site-footer`)
- **Una sola fila delgada** en tablet+: logo (13rem) · links · `© {año} Summit Horns · OSSVRC`, padding 2rem. En móvil, tres líneas compactas centradas. Sin bajada ni segunda fila: la versión de dos filas con frase quedaba demasiado pesada.
- Clase propia en `layouts/app.blade.php`. La `.footer` + `.nav-bar` vieja queda solo para el admin; la `.nav-bar` colapsaba los links en móvil, que antes no se veían.
- Fondo `--color-surface` con borde superior. Logo con el intercambio claro/oscuro (`t.tema-oscuro`).
- `.footer-nav`: links 1.4rem en píldora con `flex-wrap`; hover = activo (musgo). `.footer-legal` 1.3rem `--color-text-muted`.
- `margin: 0`: las bandas ya dan el aire, y así no se asoma el body claro en modo oscuro.

### Tarjeta de formulario (`<x-form-card>`) y campos (`<x-field>`)
Componente `resources/views/components/form-card.blade.php` (props `title`, `lead`, `status`, `photo`, `photoPosition`; slot y slot `links`). Lo usan las vistas de `views/auth/*` (login, registro, olvidé/restablecer contraseña, verificar correo, confirmar contraseña) y **Contacto** (`photo="images/base/contact.webp"`, `photo-position="70% center"`). Estilos en `resources/scss/layout/_form-card.scss` (antes `_auth.scss`; las clases `.auth-*` pasaron a `.form-card-*` y `.field`).
- `.form-band`: banda `--color-page` (como `.home-band`) con `min-height: 70vh` para que el footer no suba en páginas cortas.
- `.form-card`: `--color-surface`, borde, radio 1.6rem, `--shadow-card`. Angosta (44rem) en móvil/tablet; en desktop se parte en grilla 45% / 1fr (96rem) con la foto `login_image.webp` a la izquierda (`object-position: 35% center`, para no cortar a la escaladora). La foto es decorativa (`alt=""`) y se oculta bajo 1024px.
- Título `.form-card-title` 2.8 → 3.2rem 700; bajada `.form-card-lead` 1.5rem muted.
- **Patrón de campo** (`.field`): label 1.4rem 700; input/textarea/select alto 4.6rem, fondo `--color-page`, borde `1.5px --color-border`, radio 1rem; hover borde muted; `:focus-visible` borde + contorno ocre; `[aria-invalid="true"]` borde `--color-danger-text`. Textarea mín. 12rem con `resize: vertical`. Select sin flecha nativa (`appearance: none`) y con `expand_more` en `.field-select`; sus `<option>` llevan colores del tema (si no, en oscuro quedaba texto claro sobre la lista blanca nativa).
- `<x-field name label type as …>` (`components/field.blade.php`): label + control + error bajo el campo. `as="input|textarea|select"` (en select, el slot trae los `<option>`). `name` admite notación de puntos: `contact.name` → `name="contact[name]"`, `id="contact-name"`, `old()` y errores con la misma clave. Los atributos extra (`required`, `autocomplete`, `rows`…) pasan al control. Formularios con `novalidate`: los mensajes los da el servidor, en español y en el mismo lugar.
- Contacto: el envío exitoso vuelve con `session('status')` → alerta de éxito en la tarjeta (antes era toast). Los `value` del select de motivo no cambian porque llegan tal cual al correo (`emails/contact.blade.php`).
- Errores en el formulario (ver "Notificaciones"): los de campo bajo cada input; el general bajo la clave **`auth`** (credenciales incorrectas, demasiados intentos, enlace de restablecimiento inválido) como `<x-form-alert type="error">` arriba del formulario, sin marcar el correo. Avisos de `session('status')` (correo enviado, contraseña cambiada) como alerta de éxito.
- Textos de Laravel en español: `lang/es/{auth,passwords,pagination,validation}.php` con `APP_LOCALE=es`; nombres de campo en `validation.attributes` ("el correo", "la contraseña"…).
- Botón `.button-primary.form-card-submit` (`<button type="submit">`, a lo ancho). Links `.form-card-links` musgo subrayados, hover del subrayado a ocre (como `.feature-cta`).
- `confirm-password` dejó `layouts/guest` (Tailwind, sin cargar) y usa `layouts.app` como el resto.

### Paginación (`.pagination`)
Vista `resources/views/vendor/pagination/custom.blade.php` (por defecto vía `Paginator::defaultView` en `AppServiceProvider`), estilos en `_pagination.scss`. Se usa con `<x-pagination :items="…">` en `/spots`, `/blog` y el perfil.
- Con el lenguaje de los botones: **Anterior/Siguiente** como `.button-outline` (píldora, borde `1.5px --color-border`, 700, chevron, hover `--color-surface-2`); **números** en círculos de 4.4rem con el mismo borde; **página actual** rellena `--color-active-text` con texto `--color-surface` y `aria-current="page"` (mismo gesto que el checkbox marcado y la etiqueta activa). Cada número lleva "Página" en `sr-only`. Deshabilitados en muted al 50%; "…" sin borde.
- Móvil (<768px): Anterior · "Página X de Y" · Siguiente a los extremos; los números se ocultan.
- ⚠️ `_blog.scss` tenía un `.pagination` viejo global (fondo gris, radio .5rem) que pisaba estos estilos en todo el sitio: se eliminó.

### Páginas de detalle (`_detail.scss`)
Sector (`public/spot`), zona (`public/zone`) y entrada (`public/entry`) comparten:
- **Breadcrumb** `nav.breadcrumb[aria-label="Ruta"] > ol`: links musgo subrayados, separador `›` en CSS, el actual con `aria-current="page"` y elipsis. Reemplaza los "Volver" con `bx-arrow-back`.
- Cabecera: `h1.detail-title` (3.2 → 4.4rem 700) y `ul.detail-chips` (píldoras musgo: tipo de escalada, región, "Zona de …", conteo).
- Foto `.detail-photo` 16:9 (21:9 en desktop para el sector, `.detail-hero-photo`), radio 1.6rem.
- **Sector:** grilla `.detail-layout` (`1fr 32rem` en desktop) con `.detail-main` (descripción, zonas, comentarios) y `.detail-aside` sticky bajo el header (datos `dl.detail-stats`, acceso con `directions_*`, `.button-primary` "Cómo llegar" a Google Maps). En móvil/tablet el aside va antes de la descripción (`order: -1`). Favorito: `button.like-icon.spot-favorite` (píldora outline; marcado = corazón relleno óxido y texto "En favoritos"), `aria-pressed` sincronizado por `syncLikePressed` en `app.js`.
- **`.prose`**: texto de Quill (1.7rem / 1.7, ancho máx. 72ch; títulos 700, listas, `blockquote` con borde ocre, links musgo, imágenes con radio, clases `ql-align-*`/`ql-indent-*`). Lo usan la descripción del sector, los detalles de zona y el cuerpo del artículo.
- **Artículo:** columna de 80rem; etiquetas como píldoras-link al blog filtrado, byline con avatar, fecha larga en español y "N min de lectura" (~200 palabras/min), cuerpo `.prose` a 68ch, y banda "Sigue leyendo" con hasta 2 entradas que compartan etiqueta (si faltan, las más recientes).

### Zonas y lista de vías/boulders (`_zone.scss`)
- Jerarquía: **Sector → Zona → Vías/Boulders** (`zones.spot_id`; no hay zonas anidadas). La ruta `spots/{spot}/zone/{zone}` usa `scopeBindings()`: una zona de otro sector da 404.
- Zonas del sector como `.zone-card` (foto 8.8rem, nombre, "N vías"; card entera clickeable con link estirado; hover = borde ocre). Otras zonas de la zona actual como píldoras `.zone-pills`.
- **Lista `.climb-list`** (reemplaza las DataTables públicas, que se borraron; el admin sigue con `Admin*DataTable`): `<table>` real con N° (círculo), nombre (`th scope="row"`), grado (píldora musgo) y abridor. **En móvil (<768px) cada fila es una tarjeta** (N° a la izquierda; nombre arriba; grado y "Abridor: …" abajo) sin scroll horizontal.
- `initClimbList` (`app.js`): buscador por nombre y orden Línea / Grado ↑ / Grado ↓ / Nombre en el cliente; conteo `role="status"`. **El grado se ordena por `grade_id`** (`data-grade`): los ids siguen la dificultad; ordenar el texto daría `"5.10a" < "5.9"`. Sin JS la barra se oculta y la tabla queda ordenada por línea (sin línea al final).

### Comentarios (`partials/comments.blade.php`, `_comments.scss`)
- Partial con `$comments` y `$storeRoute`; hoy en el sector (las rutas de comentarios de entradas siguen comentadas).
- Comentario: avatar redondo, autor (o "Usuario eliminado" si `user_id` quedó en null), fecha relativa en español con la fecha completa en `title`, texto `pre-line`. Acciones como botones de texto con ícono (Responder `reply`, Ver N respuestas `expand_more` que gira, Eliminar `delete` con hover óxido). Formularios con textarea estilo `.field`, contador `n/150` y `.button-primary`.
- Hooks que no se renombran: `.reply-btn`, `.show-replies`, `.reply-form`, `.reply-container`, `.show`, `data-comment-id`, `data-reply-form-id`, `data-replies-container-id` (app.js) y `.delete-comment-btn`, `.delete-reply-btn`, `data-reply-id`, `.comment`, `.reply`, `data-comments`, `data-comments-count` (`initCommentDelete` en app.js).
- **Cabecera y acciones:** en comentarios y respuestas por igual, autor + hora y, pegados a ellos, los íconos de eliminar y reportar (`.comment-head` > `.comment-tools`), siempre en el mismo lugar. "Responder" y "Ver N respuestas" quedan en la fila de abajo (`.comment-actions`, solo en comentarios raíz).
- **Borrar** usa un diálogo propio (`partials/confirm-dialog.blade.php`, `<dialog>` nativo con `showModal()`: foco atrapado, Escape y clic en el backdrop cancelan). Texto según el caso ("Se borrará junto con sus 2 respuestas"), `.button-outline` "Cancelar" (con `autofocus`) y `.button-danger` "Eliminar comentario". Tras confirmar: `DELETE` por fetch, se quita el elemento, se actualizan el total y "Ver N respuestas", el foco vuelve al título "Comentarios" y sale un toast. Errores (p. ej. 403) → toast de error con el mensaje del servidor. Estilos en `_dialog.scss`.
- **Arquitectura** (migración `2026_10_07_000000_improve_comments_table`): `commentable_type` con alias `spot`/`entry` (`Relation::morphMap` en `AppServiceProvider`), índice en `(commentable_type, commentable_id)`, `Spot`/`Entry` borran sus comentarios al eliminarse (el polimórfico no tiene FK; las respuestas caen por `parent_id`), **un solo nivel de respuestas** (responder a una respuesta la cuelga del comentario raíz), comentarios más nuevos primero y respuestas en orden cronológico. Borrar uno ajeno por AJAX responde 403 JSON sin dejar toast en sesión.

### Popups del mapa (portada)
- El script de `home.blade.php` arma el popup con nodos (`textContent`), no con un string HTML: un nombre de sector con caracteres especiales no puede inyectar marcado.
- `.marker-card`: nombre 1.7rem 700, "Deportiva · 12 vías" en muted y link "Ver sector" musgo subrayado. La caja de Leaflet toma `--color-surface`, borde y radio 1.2rem dentro de `.map-card` (funciona en oscuro).

### Edición comunitaria de sectores, zonas y vías (`_community.scss`)
**Quién (roles fijos, `User::ROLE_*`):** **usuario** (3) con correo verificado crea, edita y reporta; **moderador** (2) además envía a la papelera, restaura, revierte y atiende reportes en `/moderacion`; **superusuario** (1, ex "admin") todo lo anterior + panel `/admin`. Helpers `isSuperuser()`, `isModerator()`, `canModerate()`, `canEditCommunity()`, `canReport()` (verificado y sin rol de moderación). Middlewares `admin` (superusuario) y `moderator`. Middleware propio `verified.member` (mira `email_verified_at`; el `verified` de Laravel no sirve porque `User` no implementa `MustVerifyEmail`) + policies (`app/Policies/*Policy.php`, base `CommunityContentPolicy`) + `throttle:community` (30 escrituras/hora). Los artículos del blog quedan fuera (otros roles).

**Auditoría** (`activity_log`, trait `App\Models\Concerns\Auditable` en Spot/Zone/ClimbingRoute/Boulder): cada alta, edición (solo campos que cambiaron, `{campo: [antes, después]}`), envío a la papelera y restauración queda con usuario y fecha, también si se hace desde el admin. `spot_id` en cada registro permite el historial por sector. Modelo `Activity` con `revert()` (vuelve a los valores "antes" o restaura de la papelera; se registra como `reverted`). Ojo: dentro del modelo hay que leer los cambios con `changeSet()`, porque `$this->changes` es una propiedad interna de Eloquent.

**Seguridad:** las descripciones (HTML de Quill, mostradas con `{!! !!}`) se sanean al guardar con `App\Support\HtmlSanitizer` (lista blanca de etiquetas de Quill, solo clases `ql-*`, solo enlaces http/https/mailto). Las fotos se suben con `App\Support\ImageUploader` (800×600 JPG a R2) y **la anterior no se borra** al reemplazarla, para poder revertir.

**Interfaz:**
- **Topo y fotos de zona (desde 2026-11):** las fotos de una zona son las de su topo, y cada cosa se edita en un solo lugar:
  - **Portada** de la zona (miniatura en el sector y foto del formulario de vía): `Zone::coverUrl()`, es decir, la primera foto del topo en su versión liviana. `zones.image` (foto antigua, recortada y con las líneas dentro) queda solo como respaldo de las zonas que aún no tienen topo.
  - **Crear zona:** su foto (sin recorte, ≥ 1000 px de ancho) es la primera del topo, y se pasa directo al editor.
  - **Editar zona:** sección «Datos de la zona» (nombre y detalles) y sección «Fotos del topo» (`community/partials/topo-photos`), que es el único lugar para agregar, ordenar, cambiar o eliminar fotos.
  - **Editor del topo:** solo vías y líneas. «Agregar vía» y el lápiz de la tabla abren el editor (`?nueva=1` / `?via=`), donde se editan nombre, N° y grado junto con la línea, y todo se guarda con «Guardar cambios». Sin topo, siguen los formularios de vía; con topo, esos formularios redirigen al editor.
- Formularios `community/{spot,zone,climb}-form.blade.php` con `<x-form-card>` y slot `breadcrumb`. Foto a la izquierda: **sector y zona** (agregar y editar) → sin foto (`:photo="false"`, tarjeta ancha de una columna), porque su foto ya se ve en el campo de foto del formulario; **vía/boulder** → la foto de la zona o, si no tiene, `photo="placeholder"` (recuadro con el ícono `landscape`). `photo` acepta ruta local, URL absoluta (R2), `"placeholder"` o `false`; **no usar `null`** (un prop null toma el valor por defecto, la foto del login). Título y bajada siempre a la izquierda. `<x-field>`, `.check`, foto con vista previa (`community/partials/image-field`), texto enriquecido (`community/partials/rich-text-field`: Quill 2 cargado solo ahí vía `@push`, con el textarea como respaldo sin JS) y ubicación con mapa Leaflet + búsqueda (Nominatim, con espera) + región por MapTiler (`config('services.maptiler.key')`), editable.
- En las páginas: "Agregar sector" en `/spots` (o la nota de verificar correo / iniciar sesión), "Editar sector/zona", "Reportar" y "Eliminar" (moderación, con el diálogo propio vía `form[data-confirm]`) en la cabecera, "Agregar zona/vía" junto al título de la sección, editar/eliminar por fila en la lista de vías, y pie `.last-edit` "Última edición por X · hace … · Ver historial".
- Historial `/spots/{id}/historial` y `/actividad`: línea de tiempo con avatar, "X editó la zona Y", fecha relativa y `<details>` con los campos (antes tachado en óxido → después en musgo; HTML, fotos y coordenadas como "modificada"). Eliminaciones en óxido, restauraciones en musgo. Moderación: "Revertir este cambio" / "Restaurar"; el resto (con sesión): "Reportar" en las ediciones (las altas se reportan desde su página).
- Botones `.button-small` (outline 4rem con ícono) y `.button-outline--danger`.
- **Aportes por usuario:** en el perfil, una banda `.profile-activity` con dos paneles **apilados** (uno debajo del otro, también en desktop): **Aportes a sectores** (`#aportes`) y debajo **Entradas** (`#entradas`, grilla normal del blog, con su paginación). Mismo ancho que la tarjeta del perfil (96rem). Cada uno es un **panel** (`.profile-column`: superficie, borde, radio 1.6rem, sombra) para que el contenido no quede flotando. Cabecera `.profile-column-head` con título 2rem alineado a la izquierda (los `h2` globales vienen centrados) y conteo siempre presente (aunque sea 0); "Ver todos los aportes" queda al pie del panel. Las cards del blog dentro del panel van sin sombra. Ojo: `main { flex: 1 }` estiraba la tarjeta del perfil y dejaba un hueco; ahora `main.profile-page` no crece y la banda de actividad es la que ocupa el resto. Aportes: los 5 más recientes y "Ver todos los aportes" → `/profile/{id}/aportes` (misma vista `community/history` en modo usuario). En la meta del perfil, "N aportes a sectores" enlaza a la banda. Cada registro es el partial `community/partials/activity-item` (`showUser`, `showSpot`): en los aportes de un usuario, en vez del avatar (siempre el mismo) va un ícono del tipo de cambio (`.history-event-icon`: add/edit/delete/…) y "en {sector}".
- **Ícono + texto en una fila** (`.community-cta-link`, `.last-edit`, `.profile-contributions-link`): flex centrado con `line-height` bajo, **subrayado solo en el `<span>` del texto** (en el link completo se dibujaba también bajo el ícono) y el mixin `icon-optical-align` en el ícono (`translateY(.1em)`): el glifo de Material queda centrado en su caja pero el centro visual de Lato está más abajo, y el ícono se veía ~2px más alto. Medido con capturas de Firefox headless.
- Los `h1`–`h4` globales vienen centrados: en bloques alineados a la izquierda (nombre del perfil, "Sectores favoritos", cabeceras de columnas) usar `text-align: inherit` o `left`.

### Reportes y moderación (`_moderation.scss`, `.report-dialog` en `_dialog.scss`)
**Reportar** (`ReportController@store`, `POST reportes/{tipo}/{id}`, `throttle:reports` = 10/hora, aparte de la edición): sector, zona, vía, boulder, comentario, entrada del blog (`entry`) y cambio del historial (`activity`). Motivos en `Report::REASONS`; con "Otro" los detalles son obligatorios (máx. 500). Un reporte pendiente por usuario y contenido. No se reporta lo que está en la papelera.
- **Botón único** `community/partials/report-button` (`type`, `id`, `subject`, `variant` = `button` | `icon` | `text`, `guests`): invitado → login con `?redirect`; sin verificar → verificar correo; ya reportado → deshabilitado "Reportado" (bandera rellena); moderación no lo ve (actúa directo). Lugares: cabecera de sector/zona, cada fila de vías (también para quien no edita), comentarios y respuestas (solo con sesión), pie de la entrada del blog e historial.
- **Diálogo** `partials/report-dialog` (`<dialog>`, `@once`): motivos como **opciones-tarjeta** (`.report-reason`, radio con `accent-color`, la marcada en musgo claro, 2 columnas desde tablet), detalles con contador `n/500` y "(opcional)/(obligatorio)" según el motivo, nota "no se muestra públicamente" y `.button-primary` "Enviar reporte" (reportar no es destructivo). Errores: bag `report` + sesión `report_dialog` (url y nombre) → la página vuelve y `initReportDialog` **reabre el diálogo** con lo escrito y el foco en el primer error. Al cerrar se limpia a mano (no `form.reset()`, que volvería a los valores del envío fallido).

**Moderación** (`/moderacion`, `ModerationController`, layout público `community/moderation/layout` con pestañas subrayadas Reportes · Papelera):
- **Reportes:** filtros en píldora (`.blog-tags`) Pendientes / Resueltos / Descartados. Pendientes **agrupados por contenido** (`.moderation-card`): tipo, nombre con enlace, "N reportes · último hace…", motivos con conteo (`.moderation-reasons`, "×2"), `<details>` con cada reporte (quién, motivo, detalles), cita del comentario o el diff del cambio. Acciones: **Editar** (form comunitario, otra pestaña), **Revertir cambio** (reportes de historial), **Enviar a la papelera / Eliminar comentario** (confirmación) y **Cerrar reportes** (`<details>` con nota opcional + Descartar / Marcar como resuelto). Cerrados: quién y cuándo, nota, "Reabrir".
- **Cierre automático:** enviar algo a la papelera por cualquier vía (bandeja, página, `/admin`) o revertir un cambio cierra sus reportes pendientes con una nota (`Report::closeFor`, desde `Auditable`, `Comment` y `Activity::revert`).
- **Papelera:** por tipo (sectores, zonas, vías, boulders, comentarios) con conteo, quién lo eliminó (último `deleted` del historial; en comentarios `deleted_by`), contexto (zona/sector, "(en la papelera)") y "Restaurar". No restaura algo cuyo padre sigue en la papelera ("Restaura primero el sector X"). Los comentarios borrados por su propio autor no aparecen.
- **Comentarios con papelera** (`SoftDeletes` + `deleted_by`): el autor borra los suyos; moderación borra cualquiera (`CommentPolicy`; el diálogo avisa que va a la papelera) y queda el ancla `#comment-{id}` para enlazarlos.
- **Navbar:** a moderación le aparece un botón con escudo (`shield_person`) y un **badge** óxido con los contenidos reportados (solo ícono desde tablet).

### Panel de administración (`layouts/panel.blade.php`, `_panel.scss`)
Panel `/admin` del superusuario con el diseño nuevo. Extiende `layouts.app` (header, tema, toasts y `app.js` del sitio) y agrega una **sidebar** de secciones: en móvil y tablet es un botón "Menú de administración" con hamburguesa (`menu`/`close`) y debajo "Estás en: …" (`.panel-nav-toggle`, `aria-expanded`), separado del contenido por una línea, que despliega la lista completa en vertical, sin scroll horizontal oculto; desde desktop (1024px) es una columna fija (`sticky`) en una tarjeta, siempre abierta. Sin JS el menú móvil queda abierto (`initPanelNav` agrega `is-ready`). Las vistas hijas llenan `@section('panel')`. Todas las clases llevan el prefijo `.panel-*` para no chocar con el admin legacy (`.sidebar`, `.admin-content`).
- **Secciones:** Panel (`admin.panel`), Usuarios (`admin.users.*`) y Comentarios (`admin.comments.*`). La bandeja de reportes no está en el sidebar: se llega desde la tarjeta de reportes del panel y desde el botón de moderación del navbar (con su contador). Sectores, Blog y Catálogos todavía abren con `layouts/admin` (migración progresiva) y conservan sus nombres de ruta sin prefijo.
- **Enlace activo:** `.panel-nav-link.is-active` + `aria-current="page"`, con hover = activo (sección 6).
- **Resumen** (`.panel-stats` / `.panel-stat`): tarjeta con ícono en un cuadro musgo, el número grande y un enlace. `.is-alert` (borde e ícono óxido) cuando hay reportes pendientes. Sin lift en hover.
- **Usuarios:** búsqueda (`.panel-search`), filtro por rol con `.blog-tags` y una tabla `.panel-table` que **en móvil se apila en tarjetas** (cada `td` lleva `data-label`). Badge de rol `.panel-role` (`.is-moderator` musgo, `.is-superuser` ocre). Cada fila tiene **"Editar rol"**, que abre un diálogo sencillo (`admin/users/partials/role-dialog`, `.role-dialog` sobre la caja de `.report-dialog`) con un select y Cancelar / Guardar rol; sin JS, el botón lleva al detalle, que tiene el mismo formulario (con confirmación en tono primario). En la fila propia y en la del único superusuario no aparece el botón, sino el motivo. Reglas en `User::roleChangeBlocker`: nadie cambia su propio rol y siempre queda un superusuario (también en `php artisan user:role`).
- **Comentarios:** reutiliza `.moderation-card` y `.moderation-quote`. Muestra el texto completo, el autor (enlace a su ficha en el panel), dónde se publicó, a qué responde, los reportes pendientes y el estado. Filtros: Visibles / Con reportes / En la papelera, más el lugar (sectores o blog). Acciones: ver en contexto (`Comment::publicUrl`), enviar a la papelera (cierra los reportes) y restaurar (`Comment::restoreBlocker`, compartido con `/moderacion`). Los que borró su propio autor no se restauran.
- **Navbar:** el superusuario ve un botón con `admin_panel_settings` junto al de moderación (`.admin-link`, solo ícono desde tablet).

### Página 404 (`errors/404.blade.php`, `_errors.scss`)
- Foto a pantalla (`encuentra.webp`) con el mismo velo de basalto que `.cta-band`; texto con colores fijos claros (va sobre foto en ambos temas). Alto mínimo 70vh.
- Rótulo "Error 404" en píldora translúcida, `h1` "Te saliste de la ruta", bajada sin emojis.
- Buscador de sectores: `GET` a `/spots` con `q` (el mismo parámetro del filtro), input opaco claro y `.button-primary` "Buscar" (único primario de la página).
- Salidas como píldoras outline claras (`.error-link`: borde blanco al 60%, hover blanco al 15%): inicio, sectores, blog. Foco con contorno `#fffcfa` (el ocre no contrasta sobre el velo).
- Patrón reutilizable para futuras páginas de error (403, 500). La ilustración `404-logos_transparent.webp` ya no se usa.

### Blog: etiquetas y filtro
- **Datos:** un artículo tiene varias etiquetas. Tabla pivote `entry_entry_category` (migración `2026_10_06_000000_…`, que copió la categoría de cada artículo y eliminó `entries.category_id`). Relaciones `Entry::tags()` y `EntryCategory::entries()` (`belongsToMany`). El modelo/tabla siguen llamándose `EntryCategory`/`entry_categories`; en la interfaz se dicen **etiquetas**.
- **Admin:** crear/editar entrada con checkboxes `.check` (`entry[tags][]`, al menos una) y `sync`; la tabla muestra "Etiquetas" (buscable).
- **`/blog`:** 6 artículos por página. Bajo el título, `.blog-tags`: píldoras-link "Todas" + cada etiqueta con artículos y su conteo (`.blog-tag-count`); una a la vez (`?etiqueta={id}`, valores inválidos = todas). Píldora como los favoritos (`--color-surface-2`, hover = activo); la activa rellena de musgo con `aria-current`. En móvil la fila hace scroll horizontal; desde tablet se envuelve centrada.
- `initBlogTags` (`app.js`): con JS las píldoras y la paginación cargan por `fetch` (`{html, total, status}`) sin recargar, con `pushState`/`popstate`; Ctrl/Cmd+clic abre en otra pestaña. El conteo ("2 artículos con la etiqueta Escalada") es un `role="status"` fijo fuera del bloque que se reemplaza (partial `public/blogresults`). Error → toast.
- Detalle (`entry.blade.php`): las etiquetas enlazan al blog filtrado.

### Páginas Sectores y Nosotros
- **`/spots`**: banda `.home-band.spots-page` como `/blog`: `h1.band-title` + `band-lead` con el total **general** (`$totalSpots`, no cambia con los filtros de la URL) ("N sectores documentados por escaladores"), cards, paginación y, al final, la misma `.cta-band` de la portada. Estado vacío con botón "Sugiere un sector".
  - **Filtros (server-side)**: formulario GET `.spots-filters` con buscador en tiempo real (`input[name="q"]`, debounce 300 ms) y checkboxes (`types[]`, `access[]`, `regions[]`; OR dentro de cada grupo, AND entre grupos). El controlador (`PublicPageController::spots`) aplica los filtros a la query con `withCount` en zonas (sin cargar vías/boulders completos) y pagina de a 6 con `withQueryString`.
  - Con JS (`initSpotsFilters` en `app.js`): fetch con `X-Requested-With` → JSON `{html, total}`: el `html` reemplaza `[data-spots-results]` (partial `public/spotsresults`: `spotslisting` + paginación, o estado vacío) y `total` actualiza el conteo "N sectores encontrados", un `role="status"` **fijo** fuera del bloque reemplazado para que el lector de pantalla anuncie cada cambio. Si falla la red o el servidor, toast de error; `history.pushState` para URLs compartibles y paginación por delegación. Los likes usan delegación en `document` para sobrevivir al re-render.
  - Sin JS: el formulario se envía normal (botón "Aplicar filtros", oculto con JS) y los checkboxes quedan marcados según `request()`. "Limpiar filtros" es un enlace a la ruta limpia.
  - **Layout**: el panel va **fijo a la izquierda** (`position: sticky` bajo `--header-offset`) en la grilla `.spots-layout` (26→30rem + 1fr); queda fuera de `[data-spots-results-container]`, así que no se mueve ni se re-renderiza al filtrar o paginar. El botón "Filtros" solo existe en móvil.
  - **Móvil**: el panel es un **sidebar** fuera de pantalla (`translateX(-105%)` + `visibility`) que entra con transición suave (.3s) al abrirlo; fondo oscuro `.spots-filter-backdrop`, cierre con × (`.spots-filter-close`), clic en el fondo o Escape, y scroll del body bloqueado (`body.spots-drawer-open`). En móvil los checkboxes **no filtran en vivo**: se aplican con "Aplicar filtros" (visible solo en móvil), y ahí el sidebar se cierra para mostrar los resultados; en escritorio filtran al marcarlos. Foco al botón de cerrar al abrir y de vuelta al toggle al cerrar. Abierto es un diálogo (`role="dialog"` + `aria-modal`) con el foco atrapado (Tab/Shift+Tab ciclan dentro). El botón "Filtros" muestra un badge musgo (`.spots-filters-count`) con el número de filtros marcados.
  - Al paginar se hace scroll al inicio de los resultados; `scroll-margin-top: var(--header-offset) + 1.6rem` evita que quede bajo el header fijo.
  - **Checkbox personalizado** (`.check` en `_forms.scss`, genérico; también en las etiquetas del formulario de entradas del admin, agrupado en `.check-group`): fila `label > input + span` de 4.4rem con hover = activo. Caja 2.2rem, radio .6rem, `appearance: none`, borde `1.5px --color-text-muted` (el `--color-border` no llega al 3:1 que pide un control). Marcado: relleno y borde `--color-active-text` con un check dibujado con `::before` (bordes rotados) en `--color-surface`, y el texto pasa a 700. Foco solo con teclado (`:has(input:focus-visible)`) en toda la fila. En `forced-colors` vuelve al control nativo.
- **`/nosotros`**: `.us-layout` en grilla (foto `nosotros.webp` 1.1fr + texto 1fr en desktop; foto arriba de 26 → 38rem en móvil/tablet). Texto de lectura 1.7rem / 1.6 con ancho máx. 62ch, título alineado a la izquierda, cita `.us-quote` (2 → 2.4rem 700, borde izquierdo ocre de 4px) y acciones `.button-primary` "Colabora con el proyecto" + `.button-outline` "Explorar sectores". Se quitó el bloque comentado de íconos.

### Perfil público (`profile/index.blade.php`)
- Banda `.home-band.profile-page` con una `.profile-card` (`--color-surface`, borde, radio 1.6rem, `--shadow-card`): en móvil todo centrado; en tablet+ grilla avatar + datos, alineado a la izquierda.
- Avatar `.profile-avatar` circular 12 → 16rem con `object-fit: cover`. (`.profile-pic` queda solo para el sidebar del admin.)
- Nombre `h1.profile-name` (nombre + apellido; si no hay, el username), `@username` y ubicación (`location_on`) en muted. Bio 1.6rem / 1.6 con `white-space: pre-line` (el `<p>` va en una sola línea en el Blade, si no la indentación se vería). Sin bio: mensaje distinto para el dueño y para visitantes.
- Links `.profile-link` en píldora outline chica: sitio web (`link`, solo el dominio), Instagram y Facebook (Boxicons `bxl-*`, sin equivalente en Material) con su URL real y `rel="noopener"`.
- Acciones del dueño con `.button-outline` ("Editar perfil", "Moderación" si modera, "Panel de administración" si es superusuario).
- Sectores favoritos como píldoras `--color-surface-2` (hover = activo), bajo un separador que ocupa todo el ancho.
- Debajo, banda `#entradas` "Entradas de {usuario}" con el total, el partial `public.bloglisting` y `<x-pagination>`; el controlador pagina de a 6 con `->fragment('entradas')` para que al cambiar de página baje a la sección.
- "Logros" (lista fija, igual para todos) y seguidores/seguidos quedan comentados hasta tener datos reales. Se quitó la imagen de relleno.
- **Edición en la misma tarjeta** (no hay página aparte; `/profile/{id}/edit` redirige a `?editar=1`):
  - La tarjeta alterna entre `.profile-view` (`profile/partials/card-view.blade.php`) y `.profile-edit` (`profile/partials/edit-form.blade.php`, solo el dueño) con el atributo `hidden` (forzado en CSS porque la grilla lo pisa). El partial `card-view` es la **única fuente** del modo vista: lo usan la página y la respuesta JSON.
  - Formulario: columna del avatar (preview circular + `<label>` "Cambiar foto" sobre un `input[type=file]` `sr-only`, ayuda "PNG o JPG, máx. 2 MB") y campos `<x-field>` (nombre/apellido e Instagram/Facebook en 2 columnas desde tablet, bio con contador `n/300`). Acciones: "Cancelar" outline y "Guardar cambios" primario (en móvil, Guardar arriba).
  - `initProfileEditor` (`app.js`) guarda por `fetch` con `Accept: application/json`: 422 → errores bajo cada campo (mismo markup que `<x-field>`), 200 → reemplaza el modo vista con el `html` devuelto, cierra y muestra un toast. Errores de red/500 → `<x-form-alert>` dentro del formulario. Escape o Cancelar restauran los valores.
  - Sin JS: envío normal, vuelve al perfil con toast; si hay errores, la tarjeta reabre en modo edición con los mensajes.
  - Solo el dueño puede guardar (`abort_unless` en `ProfileController::update`).

### Notificaciones: toast vs. mensaje en el formulario
**Regla:** lo que responde a un formulario (errores de validación, credenciales incorrectas, "te enviamos un correo") va **dentro del formulario**, junto a lo que el usuario está mirando. El toast es para confirmaciones de acciones que llevan a otra página ("¡Sector creado!", "Comentario publicado") y avisos sueltos de JS.

#### Mensajes en el formulario
- `<x-form-alert type="error|success|info|warning">` (`components/form-alert.blade.php`, estilos `.form-alert` en `_forms.scss`): caja opaca con borde izquierdo de 4px, ícono relleno y texto 1.4rem 700. Error = `--color-danger-bg` + `--color-danger-text`; el resto = `--color-active-bg` + `--color-active-text`. `role="alert"` para error, `role="status"` para el resto.
- Error bajo el campo: `.field-error` (1.3rem, `--color-danger-text`, ícono `error`), enlazado con `aria-describedby`; el input lleva `aria-invalid="true"` y borde `--color-danger-text`.
- Una vista que muestra sus errores en el formulario declara `@section('inline-errors', 'true')`; así el partial de toasts no los repite. Las vistas sin esa sección (contacto, perfil, admin) siguen mostrando los errores como toast hasta migrarlas.

#### Toasts (`.toast`)
Partial `resources/views/partials/toasts.blade.php` (en `layouts/app` y `layouts/admin`), estilos en `_toasts.scss`, lógica en `app.js`.
- **Desde PHP:** `toast('¡Sector creado correctamente!')` o `toast('Mensaje', 'error')` (helper en `app/helpers.php`). Se guardan con `flash`, sobreviven al redirect y el partial las borra al mostrarlas.
- **Desde JS:** `showToast(mensaje, tipo)` (también `window.showToast`).
- **Invertidos:** carbón en claro, hueso en oscuro (`--toast-bg`/`--toast-text`), así resaltan sobre cualquier fondo. La primera versión (superficie sobre página) daba 1.1:1 en oscuro y se perdía.
- Tipos: `success` (`check_circle`), `error` (`error`, `role="alert"`), `warning` (`warning`), `info` (`info`); color en la barra izquierda y el ícono (`--toast-*`).
- Posición: **arriba al centro, justo bajo el navbar** (`top: var(--header-offset) + 1.2rem`; `toggleStickyHeader` escribe `--header-offset` con el alto de la barra). Abajo a la derecha chocaba con el footer. Ancho `min(44rem, 100% - 3.2rem)`, `z-index: 1100`.
- Tiempo: 5 s (errores 8 s). Se pausa con hover o foco; se cierra con la × (área táctil 4.4rem, foco con contorno `--toast-text`) o Escape.
- Accesibilidad: región `aria-live="polite"`; mensaje insertado con `textContent` en JS.
- Las confirmaciones de borrado usan el diálogo propio (`partials/confirm-dialog`), no SweetAlert (que queda solo en el admin).

### Mapa bloqueado hasta un clic (`.map-card`)
- El mapa va en una tarjeta (radio 1.6rem, borde, sombra). El `#map` se ajusta solo dentro de `.map-card`: el `#map` global sigue igual para los mapas del admin.
- Arranca **bloqueado**: sin zoom con rueda, arrastre, pinza ni teclado, para que el scroll de la página no se quede pegado. Un overlay (`.map-unlock`, `<button>`) muestra la píldora "Haz clic para explorar el mapa" ("Toca…" en táctil, con `@media (hover: none)`).
- Al hacer clic se activa y enfoca el mapa. Se vuelve a bloquear al tocar fuera, al sacar el mouse de la tarjeta o con Escape.
- Uso: `lockMapUntilClick(map, document.querySelector('[data-map-lock]'))` (definida en `resources/js/app.js`). El script de la vista debe correr en `DOMContentLoaded`, porque `app.js` es un módulo diferido.

### Barra del header
- Barra sólida: `--color-surface` + `--shadow-bar`. Nada de foto desenfocada de fondo: un velo con blur sobre la imagen es gesto de plantilla.
- La excepción es el hero (`.header.inicio:not(.sticky)`): ahí la foto `header.webp` se ve nítida con un degradado oscuro arriba (`rgba(0,0,0,.55)` → 0) y tokens de "texto claro sobre imagen".
- Al fijarse, el JS (`toggleStickyHeader`) mide la altura real de la barra y la usa como `padding-top` del body, para que no sobre una franja ni quede contenido tapado. Se vuelve a medir al cambiar el tamaño de la ventana y al terminar la transición de padding, nunca con el menú móvil abierto.

### Menú desplegable móvil
- Se conserva la animación `max-height` + `opacity` (clase `.show`). Sin entrada escalonada de los elementos: la cascada con delays es gesto de plantilla.
- Panel sólido `--color-surface`. Solo sobre el hero queda translúcido (`rgba(20,32,41,.55)` + `blur(6px)` + sombra de texto).

---

## 7. Movimiento

Principio: **el hover cambia color/fondo, sin mover nada.** La animación con desplazamiento se reserva para abrir/cerrar (menú móvil, overlay del mapa). Nada de lift, zoom, press que encoge, logo que crece ni entradas en cascada.

| Qué | Duración | Curva |
|---|---|---|
| Color / fondo / borde (hover) | .2–.25s | `v.$ease-out` = `ease-out` |
| Header al pasar a sticky (fondo, sombra, padding) | .35s | `v.$ease-out` |
| Apertura menú móvil | .6s max-height / .5s opacity | heredado |
| Overlay del mapa (aparecer/desaparecer) | .25s opacity + visibility | `v.$ease-out` |
| Toast (entrar / salir) | .25s / .2s opacity + `translateY(-.8rem)` (baja desde el navbar) | `v.$ease-out` |

- **Siempre** respetar `@media (prefers-reduced-motion: reduce)`: sin transiciones.
- ⚠️ Si un elemento se "levanta" en hover, su contenedor no puede tener `overflow: hidden` (se corta el borde). En el navbar el recorte solo se aplica en móvil.

---

## 8. Responsive

- Breakpoints (`_variables.scss`): teléfono 480px, **tablet 768px**, **desktop 1024px**, wide 1440px.
- Mixins (`m.telefono`, `m.tablet`, `m.desktop`, `m.wide-desktop`) son *min-width* (mobile-first).
- Para reglas solo de móvil: `@media (max-width: #{v.$tablet - 1px})` (en `_nav.scss` existe `mobile-only`; moverlo a `_mixins.scss` cuando otro componente lo necesite).
- El rango 768–1023px es el más apretado: reducir logo (18rem), paddings y gaps ahí, y probar con sesión iniciada (textos más largos).

---

## 9. Accesibilidad

- Botones reales (`<button type="button">`) para acciones; `<a>` solo para navegación.
- Toggles con `aria-expanded` sincronizado desde JS y `aria-controls` apuntando al panel.
- Íconos decorativos con `aria-hidden="true"`; enlaces que solo tienen icono llevan `aria-label`.
- Íconos **con significado** (p. ej. medios de transporte): ícono `aria-hidden` + texto `<span class="sr-only">` (utilidad en `base/_utils.scss`). `title` solo como tooltip extra, porque no lo leen bien los lectores de pantalla ni existe en táctil.
- `:focus-visible` visible en todo lo interactivo.
- Imágenes duplicadas por tema (logo claro/oscuro): la oculta usa `display: none`, así los lectores de pantalla no la leen.
- Nuevos pares de color: verificar ≥ 4.5:1 (texto) y ≥ 3:1 (bordes/íconos de UI).

---

## 10. Cuidado con las clases compartidas

| Clase | También la usan | Regla |
|---|---|---|
| `.nav-bar` | Footer (`layouts/app.blade.php`, `layouts/admin.blade.php`) | El bloque genérico de `_nav.scss` no se toca; los estilos nuevos van bajo `.header .nav-bar`. |
| `.show` | Comentarios (`.reply-form`, `.reply-container`) | Global: no cambiar su significado. |
| `.auth-container` | Comentarios en `public/spot.blade.php` | El contenedor genérico queda igual; los botones van bajo `.header .auth-container`. |
| `.sign-out`, `.hamburguer-menu`, `.hamburger`, `[data-theme-toggle]` | `resources/js/app.js` | No renombrar sin actualizar el JS. |
| `.favorite-name-container`, `.guide-icons`, `.spot-data` | `public/spot.blade.php` (detalle) y las cards | Las cards los estilan bajo `.contenedor-spots`; los globales quedan para el detalle. |
| `.mini-pic` | `public/bloglisting.blade.php` (en el `<img>`) y las cards (en el `<picture>`) | Siempre con scope. |
| `.footer`, `.nav-bar` dentro del footer | `layouts/admin.blade.php` | El footer público usa `.site-footer`/`.footer-nav`; la `.footer` queda para el admin hasta migrarlo. |
| `.meta-info`, `.entry-title`, `.entry` | `public/entry.blade.php` (detalle) | Las cards del blog no los usan (scope `.entries-grid`). |
| `#entries-container`, `data-current-page` | partial del blog | Se conservan (hoy sin JS asociado). |
| `.like-icon`, `.liked`, `data-spot-id` | `toggleSpotLikeButton` en `app.js` | No renombrar. |
| `.profile-pic` | Sidebar de `layouts/admin.blade.php` | El perfil público usa `.profile-avatar`; no tocar `.profile-pic` hasta migrar el admin. |
| `.beauty-form` | Admin (los `profile/partials/update-*`/`delete-*` de Breeze no se usan) | Sin migrar. Auth y Contacto ya no lo usan (`.form-card-form`/`.field`). |
| `.toast-region`, `.toast`, `.toast-close`, `.is-leaving`, `showToast` | `resources/js/app.js` (`initToasts`, `showToast`) | No renombrar sin actualizar el JS. |
| `data-profile-editor`, `data-profile-view`, `data-profile-form`, `data-profile-edit`, `data-profile-cancel`, `data-profile-submit`, `data-avatar-*`, `data-char-*` | `initProfileEditor` (`app.js`) | No renombrar sin actualizar el JS. |
| `data-spots-filters`, `data-spots-results-container`, `data-spots-results`, `data-spots-count`, `data-spots-count-badge`, `data-spots-toggle/panel/close/apply/clear`, `data-spots-backdrop` | `initSpotsFilters` (`app.js`) | No renombrar sin actualizar el JS. |
| `data-blog-tags`, `data-blog-results-container`, `data-blog-results`, `data-blog-count`, `.blog-tag`, `.is-active` | `initBlogTags` (`app.js`) | No renombrar sin actualizar el JS. |
| `data-confirm`, `data-confirm-title/text/action/icon/tone` (forms) | `initConfirmForms` / `openConfirmDialog` (`app.js`) | Confirmación con el diálogo propio antes de enviar. `icon` = Material Symbol (por defecto `delete`); `tone="primary"` usa el botón primario y el ícono en musgo, para acciones que no destruyen (cambiar un rol). |
| `data-role-edit`, `data-role-url/user/current`, `data-role-dialog`, `data-role-form`, `data-role-select`, `data-role-cancel` | `initRoleDialog` (`app.js`) | "Editar rol" en el listado de usuarios del panel. |
| `data-rich-text*`, `data-image-*`, `data-location-*` | `initRichText`, `initImagePreview`, `initLocationPicker` (`app.js`) | Formularios de edición comunitaria. |
| `--header-offset` | `toggleStickyHeader` (`app.js`) → `_toasts.scss` | Lo escribe el JS; en el admin (sin header) vale 0. |
| `data-spots-filters`, `data-spots-toggle`, `data-spots-panel`, `data-spots-backdrop`, `data-spots-close`, `data-spots-apply`, `data-spots-clear`, `data-spots-results-container`, `body.spots-drawer-open` | `initSpotsFilters` (`app.js`) | Filtros de `/spots`; no renombrar sin actualizar el JS. |
| Clave de error `auth`, `@section('inline-errors')` | `LoginRequest`, `NewPasswordController`, `PasswordResetLinkController`, `partials/toasts` | Ver "Notificaciones". |

Regla general: **estilos nuevos siempre con scope del componente** (`.header …`, `.footer …`, `.card …`).

---

## 11. Checklist para modernizar una vista

- [ ] Colores solo con tokens (nada de `$negro`, `$tblue`, hex sueltos).
- [ ] Se ve bien en claro **y** oscuro (`<html data-theme="dark">` para probar).
- [ ] Sin fondos translúcidos sobre contenido.
- [ ] Botones con las variantes de la sección 6, sin mayúsculas.
- [ ] Hover con contraste claro (patrón hover = activo cuando aplique).
- [ ] `:focus-visible`, `aria-*` y áreas táctiles ≥ 4.4rem.
- [ ] Revisado a 375 / 768 / 820 / 1280 / 1440px, con y sin sesión.
- [ ] `prefers-reduced-motion` respetado.
- [ ] Clases compartidas y hooks de JS intactos.
- [ ] Íconos nuevos en Material Symbols (y agregados a `icon_names`).
- [ ] `npm run build` sin errores de Sass.

---

## 12. Próximos pasos sugeridos

1. ✅ Tokens globales `--color-*`. ✅ Tema del `body` en el sitio público: `<body class="site">` (fondo `--color-page`, texto `--color-text`; `p`/`li` heredan color y tamaño, `h1`–`h4` usan `--color-text`, todo con `:where()` para no ganarle a ningún componente). Los globales viejos (`$negro`, `p` de 2rem) quedan solo para el admin.
2. ✅ Footer público (`.site-footer`). Pendiente: footer y layout del admin.
3. Botones globales (`_buttons.scss`) con las variantes de la sección 6. **Iniciado:** `.button-outline` y `.spot-cta`; queda migrar `.blue-button` ("Ir al Blog", "Abrir Maps", formularios, admin) y `.yellow-button`.
4. ✅ Cards de sectores y del blog, banner de comunidad, paginación, `/spots`, Nosotros. ✅ Detalle del sector, zona y entrada, con listas responsive y comentarios. Formularios: ✅ auth y Contacto (`<x-form-card>`); pendiente admin (`.beauty-form`). ✅ Perfil público con sus entradas y edición en la misma tarjeta.
5. Migrar íconos Boxicons → Material Symbols vista por vista (tabla de la sección 4.1).

6. Admin: ✅ layout nuevo `layouts/panel` con sidebar, panel, usuarios y roles, y comentarios (tema claro/oscuro incluido). Pendiente, en este orden: Sectores (con zonas, vías y boulders), Blog y Catálogos siguen en `layouts/admin` (Boxicons, jQuery, DataTables, Quill, SweetAlert). Al migrar cada uno: pasarlo a `layouts.panel`, cambiar DataTables por una tabla paginada (`.panel-table` + `<x-pagination>`) y confirmar con `@include('partials.confirm-dialog')` + `data-confirm`. Al final, borrar `layouts/admin`, `scss/layout/admin/`, `app/DataTables/` y yajra de `composer.json`.

> ✅ El botón de cambio de tema ya existe (navbar) y todo el sitio público y el panel nuevo tienen tema claro/oscuro. Faltan las secciones del admin que siguen en `layouts/admin`.

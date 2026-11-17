---
name: Summit Horns
description: Guía de sectores de escalada hecha por escaladores; piedra cálida, musgo y ocre.
colors:
  rope-ochre: "#c98a2b"
  rope-ochre-hover: "#d69a3e"
  lichen-moss: "#4a6332"
  moss-wash: "#e4e9d6"
  iron-rust: "#b3412e"
  rust-wash: "#f6e4df"
  sunlit-granite: "#e9e5dc"
  bone: "#faf8f3"
  weathered-stone: "#f0ece2"
  charcoal: "#262721"
  trail-dust: "#66675b"
  dust-line: "#dcd6c8"
  night-basalt: "#1a1c18"
  basalt-surface: "#24271f"
  basalt-raised: "#3d4133"
  ash: "#ece8dc"
  photo-ink: "#fffcfa"
  on-danger: "#ffffff"
  ash-muted: "#a8a898"
  basalt-line: "#3b4035"
  moss-night: "#465431"
  moss-glow: "#b3c98c"
  rust-ember: "#c4513c"
  rust-ember-text: "#e07a64"
  grade-easy: "#e4e9d6"
  grade-easy-ink: "#3f5529"
  grade-medium: "#c5d3a2"
  grade-medium-ink: "#2c3d1c"
  grade-hard: "#86a05c"
  grade-hard-ink: "#141c0b"
  grade-elite: "#4a6332"
  grade-elite-ink: "#faf8f3"
typography:
  hero:
    fontFamily: "Lato, sans-serif"
    fontSize: "clamp(3.4rem, 2.2rem + 3.2vw, 5.6rem)"
    fontWeight: 700
    lineHeight: 1.08
    letterSpacing: "-0.01em"
  display:
    fontFamily: "Lato, sans-serif"
    fontSize: "4.4rem"
    fontWeight: 700
    lineHeight: 1.15
  headline:
    fontFamily: "Lato, sans-serif"
    fontSize: "3.6rem"
    fontWeight: 700
    lineHeight: 1.2
  title:
    fontFamily: "Lato, sans-serif"
    fontSize: "2rem"
    fontWeight: 700
    lineHeight: 1.25
  body:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.6rem"
    fontWeight: 400
    lineHeight: 1.8
  prose:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.7rem"
    fontWeight: 400
    lineHeight: 1.7
  button:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.3
  label:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.4rem"
    fontWeight: 700
    lineHeight: 1.3
  caption:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.3rem"
    fontWeight: 400
    lineHeight: 1.5
  badge:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.2rem"
    fontWeight: 700
    lineHeight: 1
  nav:
    fontFamily: "Lato, sans-serif"
    fontSize: "1.6rem"
    fontWeight: 700
    letterSpacing: "0.02em"
  icon:
    fontFamily: "Material Symbols Rounded"
    fontSize: "2.2rem"
    fontWeight: 400
rounded:
  inline: "0.4rem"
  field: "1rem"
  popup: "1.2rem"
  card: "1.6rem"
  pill: "99.9rem"
  circle: "50%"
spacing:
  xs: "0.8rem"
  sm: "1.2rem"
  md: "2rem"
  lg: "4rem"
  xl: "5.6rem"
  touch: "4.4rem"
  touch-row: "4.8rem"
components:
  button-primary:
    backgroundColor: "{colors.rope-ochre}"
    textColor: "{colors.charcoal}"
    typography: "{typography.button}"
    rounded: "{rounded.pill}"
    padding: "1rem 2.4rem"
  button-primary-hover:
    backgroundColor: "{colors.rope-ochre-hover}"
    textColor: "{colors.charcoal}"
  button-outline:
    backgroundColor: "transparent"
    textColor: "{colors.charcoal}"
    typography: "{typography.button}"
    rounded: "{rounded.pill}"
    padding: "0.9rem 2.2rem"
  button-outline-hover:
    backgroundColor: "{colors.weathered-stone}"
  button-danger:
    backgroundColor: "{colors.iron-rust}"
    textColor: "{colors.on-danger}"
    typography: "{typography.button}"
    rounded: "{rounded.pill}"
    padding: "1rem 2.4rem"
  nav-link:
    backgroundColor: "transparent"
    textColor: "{colors.charcoal}"
    typography: "{typography.nav}"
    rounded: "{rounded.pill}"
    padding: "0.7rem 1.5rem"
  nav-link-active:
    backgroundColor: "{colors.moss-wash}"
    textColor: "{colors.lichen-moss}"
  card:
    backgroundColor: "{colors.bone}"
    textColor: "{colors.charcoal}"
    rounded: "{rounded.card}"
  field:
    backgroundColor: "{colors.sunlit-granite}"
    textColor: "{colors.charcoal}"
    rounded: "{rounded.field}"
    height: "4.6rem"
  chip:
    backgroundColor: "{colors.moss-wash}"
    textColor: "{colors.lichen-moss}"
    rounded: "{rounded.pill}"
  pagination-current:
    backgroundColor: "{colors.lichen-moss}"
    textColor: "{colors.bone}"
    rounded: "{rounded.circle}"
    size: "4.4rem"
  hero:
    backgroundColor: "{colors.night-basalt}"
    textColor: "{colors.bone}"
    typography: "{typography.hero}"
---

# Design System: Summit Horns

## Overview

**Creative North Star: "The Field Guide"**

Summit Horns se ve como una guía de campo bien usada que arman los escaladores de una zona: piedra cálida, datos claros, nada que sobre. La interfaz sirve antes que decorar. Lo que importa es el número de línea, el grado, el acceso y la foto real de la roca, y todo lo demás se pone al servicio de eso. La identidad está en los materiales (granito, musgo, ocre), no en los adornos.

El sistema es **sereno y firme**. Las superficies son opacas y con contraste: el texto nunca flota sobre vidrio ni sobre fondos translúcidos, salvo sobre fotos, con un velo de basalto. Los botones son píldoras sólidas, y las tarjetas solo cambian borde y sombra cuando se pasa el mouse. Nada se mueve en hover. La animación queda para abrir y cerrar cosas (menú móvil, mapa). La densidad es media, porque se lee en un teléfono al aire libre, y las áreas táctiles nunca bajan de 4.4rem.

El tema claro es piedra al sol y el oscuro, basalto con un matiz verdoso. Ambos usan los mismos tokens y se cambian solo redefiniendo las variables. Se rechazan de forma explícita el "look de plantilla generada" (pizarra azul + ámbar, íconos dentro de círculos, flechas circulares en tarjetas, lift y zoom en hover, entradas en cascada) y el glassmorphism sobre contenido.

**Key Characteristics:**
- Paleta mineral: granito cálido, musgo de liquen y ocre de cuerda; óxido solo para lo destructivo.
- Lato en tres pesos: 400 para el texto, 700 para títulos, navegación y botones.
- Píldoras (99.9rem) para todo lo accionable y tarjetas con esquinas de 1.6rem.
- Hover = cambio de color o borde, nunca de posición.
- Fotos reales en vez de íconos ilustrativos.
- Copy en español de escalador: sectores, beta, abridor, línea.

## Colors

Una paleta de piedra: neutros cálidos casi en todo, un musgo que indica "estás aquí" y un ocre reservado para la acción principal.

### Primary
- **Rope Ochre** (rope-ochre): CTA primario ("Agregar sector", "Cómo llegar", enviar formularios), anillo de foco de todo el sitio, borde de las tarjetas en hover y subrayado de los links CTA en hover. Su versión hover es **Rope Ochre Hover** (rope-ochre-hover).

### Secondary
- **Lichen Moss** (lichen-moss): estado activo y hover de la navegación, links dentro de tarjetas y texto, etiquetas, página actual de la paginación y checkbox marcado. En tema oscuro pasa a **Moss Glow** (moss-glow).
- **Moss Wash** (moss-wash): fondo del estado activo y hover y de las píldoras-chip (tipo de escalada, región, etiquetas). En oscuro, **Moss Night** (moss-night).

### Tertiary
- **Iron Rust** (iron-rust): solo acciones destructivas (eliminar, cerrar sesión en hover, botón de peligro) y el corazón de favorito marcado. Su fondo de alerta es **Rust Wash** (rust-wash) y el texto sobre su relleno es **On Danger** (on-danger, blanco, 5.7:1). En oscuro, **Rust Ember** (rust-ember) para rellenos y **Rust Ember Text** (rust-ember-text) para texto de error.

### Neutral
- **Sunlit Granite** (sunlit-granite): fondo de página y de las bandas de sección; también el fondo de los campos de formulario.
- **Bone** (bone): superficies (navbar, tarjetas, paneles, footer, diálogos).
- **Weathered Stone** (weathered-stone): superficie secundaria (píldora de perfil, botones icono, hover del botón outline).
- **Charcoal** (charcoal): texto principal y tinta sobre ocre.
- **Trail Dust** (trail-dust): texto secundario, metadatos, íconos de acceso.
- **Dust Line** (dust-line): bordes, separadores y contorno del botón outline.
- **Night Basalt / Basalt Surface / Basalt Raised / Ash / Ash Muted / Basalt Line**: los mismos roles en tema oscuro (página, superficie, superficie secundaria, texto, texto secundario, borde).

### Photo Ink
- **Photo Ink** (photo-ink): texto fijo claro sobre fotos con velo (hero, invitación a aportar), igual en ambos temas; la bajada usa **Ash** (ash). Solo sobre foto: sobre superficies se usan los tokens de tema.

### Grade Ramp
Rampa secuencial de musgo para las píldoras de grado, de **fácil → medio → difícil → élite** (grade-easy … grade-elite, cada una con su tinta `-ink` a ≥ 4.5:1). En oscuro la rampa se invierte en luminosidad (los tokens `--grade-*` se redefinen en `_theme.scss`).

### Named Rules
**The Dark Ink Rule.** Sobre Rope Ochre el texto va siempre en Charcoal. Blanco sobre ocre da 2.9:1 y está prohibido.

**The Token-Only Rule.** Todo color de un componente sale de un token `--color-*`. Nada de hex sueltos: así el tema oscuro funciona sin duplicar reglas. Las variables Sass heredadas (`$negro`, `$amarillo`, `$blue`…) no se usan en componentes nuevos.

**The Ochre Is Action Rule.** El ocre marca la acción principal de la vista y el foco: idealmente una acción ocre por pantalla. Las tarjetas de una grilla no llevan botón ocre: la tarjeta entera es el link y su señal es texto subrayado en musgo ("Ver sector", "Leer artículo"). Así el ocre del hero y de la invitación no compite con cinco botones iguales.

## Typography

**Display Font:** Lato (con sans-serif de respaldo)
**Body Font:** Lato (con sans-serif de respaldo)

**Character:** una sola familia humanista, cálida y legible al sol. La jerarquía se arma con peso y tamaño, no mezclando familias. 700 para lo que se escanea (títulos, navegación, botones, etiquetas) y 400 para leer.

La base es `html { font-size: 62.5% }`, así que **1rem = 10px**. Todos los valores de este documento están en rem, igual que en el código.

**Icon Font:** Material Symbols Rounded (Google Fonts, solo los íconos usados vía `icon_names`, en orden alfabético). No es una familia de texto: el texto del span es la ligadura del ícono. Tamaño con `font-size` (1.8–2.4rem junto a texto; ~55% del diámetro en botones circulares). Contorno por defecto; `icon-fill` para relleno.

### Hierarchy
- **Hero** (700, `clamp(3.4rem, 2.2rem + 3.2vw, 5.6rem)`, 1.08, -0.01em, `text-wrap: balance`, máx. 18ch): solo el h1 del hero de la portada, sobre foto.
- **Display** (700, 3.2rem → 4.4rem, 1.15): título de las páginas de detalle (sector, zona, artículo).
- **Headline** (700, 3rem → 3.6rem, 1.2, `text-wrap: balance`): títulos de banda de sección (centrados). El CTA sobre foto sube a 4rem; los títulos de formulario usan 2.8 → 3.2rem.
- **Title** (700, 2rem, 1.25): nombres de tarjetas (sector, artículo, zona) y cabeceras de panel.
- **Body** (400, 1.6rem, 1.8): texto de interfaz y bajadas (las bajadas de banda en Trail Dust). Sobre foto, la bajada del hero sube a 1.7 → 1.9rem.
- **Prose** (400, 1.7rem, 1.7, máx. 72ch; 68ch en artículos): texto de Quill (descripción de sector, detalles de zona, cuerpo del blog).
- **Button** (700, 1.5rem): texto de botones y links-CTA ("Explorar sectores", "Lee beta y consejos en el blog").
- **Label** (700, 1.4rem): labels de campo, región en las tarjetas, links de comunidad.
- **Caption** (400, 1.3rem): metadatos, footer legal y el aviso de seguridad.
- **Badge** (700, 1.2rem, en píldora de 2.2rem de alto): contadores (reportes pendientes, filtros activos), etiquetas de artículo y el nombre bajo el ícono de usuario en móvil. Es el tamaño mínimo de texto del sitio.
- **Nav** (700, 1.5rem tablet / 1.6rem desktop / 1.7rem filas móviles, letter-spacing 0.02em): links de navegación.

### Named Rules
**The No Shouting Rule.** Nunca usar `text-transform: uppercase` en botones ni en navegación. El mixin heredado `m.button` (mayúsculas, radio .3rem) está obsoleto.

**The Single-Line Control Rule.** Los textos de botones y barras llevan `white-space: nowrap`: en tablet no se parten en dos líneas.

Los `h1`–`h4` globales heredados son 300 y centrados. En bloques alineados a la izquierda hay que usar `text-align: inherit`, y los componentes nuevos fijan su propio peso 700.

## Layout

Primero móvil. Cada componente se revisa a 375, 768, 820, 1280 y 1440px de viewport. Los cortes son tablet 768px, desktop 1024px y wide 1440px (los breakpoints sí van en px).

- **Bandas de sección:** la página es una pila de bandas de ancho completo (`.home-band`) con fondo Sunlit Granite y padding vertical de 4rem (5.6rem desde tablet). Dos bandas seguidas no duplican el espacio. Una banda con foto (`.cta-band`) corta el ritmo a propósito.
- **Contenedor:** `.contenedor` ocupa el 95% del ancho hasta 120rem (mapa, grillas de tarjetas). Los formularios y el perfil llegan a 96rem; los artículos van en una columna de 80rem.
- **Grillas de tarjetas:** gap de 2rem. Sectores en 1 → 3 columnas y artículos en 1 → 2.
- **Detalle de sector:** grilla `1fr 32rem` en desktop con un aside sticky (datos, acceso, "Cómo llegar"). En móvil el aside va antes de la descripción.
- **Listas de líneas:** tabla real en tablet+. En móvil, cada fila se convierte en tarjeta, sin scroll horizontal.
- **Áreas táctiles:** mínimo 4.4rem en botones y 4.8rem en filas de menú.
- **Portada:** hero (76svh en móvil, `clamp(56rem, 76vh, 78rem)` desde tablet) → últimos sectores → mapa → blog → invitación a aportar. Los sectores van antes que el mapa: en un teléfono la primera tarjeta asoma en la primera pantalla. El mapa arranca bajo en móvil (34svh) y crece a 72svh al explorarlo.

## Elevation & Depth

Es un sistema híbrido y discreto: las superficies se separan sobre todo por tono (Bone sobre Sunlit Granite, con borde Dust Line) y la sombra solo suma un poco de profundidad. Las tarjetas en reposo casi no tienen sombra. En hover la sombra crece y el borde pasa a ocre, pero la tarjeta no se desplaza.

### Shadow Vocabulary
- **Bar** (`box-shadow: 0 1px 0 var(--color-border), 0 .8rem 2.4rem rgba(38,39,33,.08)`): navbar sticky, paneles y menú móvil.
- **Card** (`box-shadow: 0 .2rem .6rem rgba(38,39,33,.06)`): tarjetas en reposo.
- **Card Hover** (`box-shadow: 0 1.2rem 2.4rem rgba(38,39,33,.12)`): tarjetas en hover o con foco, y píldoras flotantes.

En oscuro las tres usan negro con más opacidad (.35 / .3 / .45).

### Named Rules
**The Still Surface Rule.** En hover cambian el color, el borde y la sombra, nunca la posición. Prohibido el lift (`translateY`), el zoom de fotos, el "press" que encoge y las entradas en cascada.

**The Opaque Rule.** Nada de fondos translúcidos ("glass") sobre contenido: se probó y el texto se perdía. La transparencia solo se permite sobre fotos oscuras controladas (hero, CTA, menú móvil sobre el hero), con un velo de basalto.

## Shapes

Hay dos formas: **píldora** para todo lo que se acciona (botones, links de navegación, chips, etiquetas, paginación Anterior/Siguiente, píldora de perfil) y **rectángulo de esquinas suaves** para los contenedores (tarjetas, fotos de detalle y paneles con radio card; campos con radio field; popups del mapa con radio popup). Los controles icono (menú, tema) y los números de página son círculos. El menú móvil desplegado redondea solo las esquinas inferiores (1.6rem). Los bordes son de 1px en contenedores y de 1.5px en controles outline y campos. El contorno de foco de los links de texto redondea sus esquinas con radio inline (.4rem).

## Components

### Buttons
Píldoras sólidas que no se mueven: la confianza viene de la calma.
- **Shape:** píldora completa (pill).
- **Primary:** relleno Rope Ochre con tinta Charcoal, Button 700, padding 1rem 2.4rem. Hover en Rope Ochre Hover, transición de color de 0.2s ease-out.
- **Outline / Secondary:** transparente, borde 1.5px Dust Line, texto Charcoal; hover con fondo Weathered Stone. Variante `--danger` con texto y borde óxido.
- **Danger:** relleno Iron Rust con texto blanco (5.7:1); hover `brightness(1.08)`. Solo para confirmar borrados en diálogos.
- **Small:** variante outline de 4rem de alto con ícono, para acciones de fila y de cabecera.
- **Icon button:** círculo de 4.8rem (menú) o 4rem (tema), fondo Weathered Stone y borde Dust Line; hover = estado activo musgo. El ícono ocupa ~55% del diámetro.
- **Focus:** todos usan `outline: 2px solid` Rope Ochre con offset de .3rem.

### Chips
- **Style:** píldoras Moss Wash con texto Lichen Moss (tipo de escalada, región, etiquetas de artículo, "Zona de …").
- **State:** la etiqueta activa en un filtro y el checkbox marcado van rellenos en Lichen Moss con texto Bone.

### Cards / Containers
- **Corner Style:** card (1.6rem).
- **Background:** Bone, con borde 1px Dust Line.
- **Shadow Strategy:** Card en reposo; Card Hover junto con borde Rope Ochre en hover o `:focus-within` (ver Elevation).
- **Photos:** fotos reales con `object-fit: cover` arriba (20–22rem de alto, `width`/`height` 800×600 declarados) o a la izquierda en desktop. Sin íconos ilustrativos.
- **Internal Padding:** 2–2.4rem.
- **Clickable cards:** la tarjeta entera es el link (link estirado desde el título); los controles propios (corazón, autor) van encima con `z-index`. Señal "Ver sector" / "Leer artículo" en texto subrayado musgo (`aria-hidden`: el link es el título); en hover de la tarjeta el subrayado pasa a ocre y el título a musgo.
- **Sector card meta:** región (Label, con `location_on` en musgo) y debajo "Tipo · rango de grados · N vías en N zonas" (`Spot::gradeRangesFor()` en el sistema preferido del usuario, `Spot::linesSummary()` para vías y boulders de cualquier tipo). Accesos como ícono + etiqueta visible ("Bus", "Auto", "Bici").

### Inputs / Fields
- **Style:** 4.6rem de alto, fondo Sunlit Granite, borde 1.5px Dust Line, radio field (1rem). Label arriba en Label 700.
- **Hover:** el borde pasa a Trail Dust.
- **Focus:** borde más contorno Rope Ochre (`:focus-visible`).
- **Error:** `aria-invalid="true"` con borde Iron Rust (texto de error en `--color-danger-text`), con el mensaje bajo el campo. Las alertas generales del formulario usan Rust Wash.
- **Select:** sin flecha nativa, con `expand_more` de Material, y opciones con colores del tema.
- **Textarea:** mínimo 12rem, `resize: vertical`, con contador `n/150` en comentarios.

### Navigation
- **Style:** links en píldora con fondo transparente y texto Charcoal, en Nav 700.
- **Hover = Active:** Moss Wash con Lichen Moss (`is-active` + `aria-current="page"`, incluidas las rutas hijas).
- **Header:** opaco en Bone con sombra Bar al hacerse sticky. Sobre el hero de la portada redefine sus tokens a "claro sobre foto".
- **Mobile:** hamburguesa circular que abre un panel opaco con filas de 4.8rem. El tema se cambia con un botón circular (luna/sol).
- **Footer:** una sola fila delgada (logo · links en píldora · legal en Trail Dust).

### Grade Pill (signature)
Píldora compacta con el grado de una línea, coloreada con la rampa de musgo según su dificultad (`--grade-easy|medium|hard|elite`). Es la forma visual del dato más importante en la roca. Va junto al número de línea (en un círculo) y se ordena por dificultad, no alfabéticamente.

### Hero (signature, solo portada)
Foto real a todo el ancho (dirección de arte con `<picture>`: 4:5 en móvil, 16:9 desde tablet, WebP) con la barra de navegación flotando encima (`header.inicio` sin `.sticky`, fuera del flujo) hasta que se hace fija al bajar. El mensaje va sobre un velo de basalto: de abajo hacia arriba en móvil (texto abajo), de izquierda a derecha desde tablet (texto a la izquierda). h1 en Hero, bajada en Ash, una acción Primary y una secundaria **link sobre foto**. Colores fijos claros en ambos temas.

### Link sobre foto
Texto Button 700 en Bone, subrayado de 2px al 60% de opacidad con offset .5rem; hover: subrayado Rope Ochre. Área táctil de 4.4rem. Es la acción secundaria del hero y de la banda de invitación (`.link-on-photo`).

### Invitación a aportar (`.cta-band`, `#colabora`)
Banda con foto y velo que cierra la portada. El texto y la acción dependen de quién mira: verificado → "Agregar un sector"; sin verificar → "Verificar mi correo"; invitado → "Crear cuenta" + link sobre foto "Ya tengo cuenta". Centrada, con `text-wrap: balance`; nunca justificada.

### Aviso de seguridad (footer)
Segunda línea del footer en todas las páginas, Caption en Trail Dust, bajo un separador Dust Line: la información es comunitaria y referencial, y escalar es riesgoso. Es un compromiso de producto: no se quita.

### Toast
Aviso invertido respecto del tema (Charcoal sobre página clara, Ash sobre página oscura) con un ícono y una barra de estado en verde, óxido, ocre o gris, cada uno a ≥ 4.5:1 sobre su fondo.

## Do's and Don'ts

### Do:
- **Do** sacar cada color de un token `--color-*` o `--grade-*` y probarlo en claro y oscuro.
- **Do** usar Rope Ochre con texto Charcoal para la acción principal, y solo una acción ocre por grupo.
- **Do** usar velos de basalto (`rgba(26, 28, 24, α)`) para oscurecer fotos y fondos de diálogos, nunca negro puro.
- **Do** mostrar el hover con color, borde o sombra (borde ocre + Card Hover en tarjetas).
- **Do** usar fotos reales de roca y escaladores en tarjetas y bandas destacadas.
- **Do** poner `:focus-visible` con contorno ocre de 2px en todo lo interactivo, y áreas táctiles de ≥ 4.4rem.
- **Do** usar Material Symbols Rounded, agregando el nombre del ícono a `icon_names` en orden alfabético.
- **Do** revisar cada componente a 375, 768, 820, 1280 y 1440px.

### Don't:
- **Don't** usar fondos translúcidos o glass sobre contenido. La transparencia solo va sobre fotos oscuras.
- **Don't** mover elementos en hover o `:active`: nada de lift, zoom de fotos, encogimiento ni entradas en cascada.
- **Don't** poner texto blanco sobre Rope Ochre (2.9:1).
- **Don't** usar MAYÚSCULAS en botones ni bordes blancos duros.
- **Don't** usar íconos dentro de círculos ni flechas circulares en tarjetas, ni la combinación pizarra azul + ámbar. Es el look de plantilla generada.
- **Don't** usar las variables Sass heredadas (`$negro`, `$amarillo`, `$blue`, `$tblue`…) ni el mixin `m.button` en vistas nuevas.
- **Don't** escribir "spots" en la interfaz: son **sectores**.
- **Don't** justificar texto (`text-align: justify` abre ríos entre palabras); centrado o a la izquierda, con `text-wrap: balance` en títulos.

# ADR-001: Migrar a un monolito Laravel con vistas Blade

**Status:** Accepted  
**Date:** 2024-10-09  
**Deciders:** Esteban (Ossarce)  
**Technical Story:** Commit `1d29e03`: "Inicia la migración desde PHP MVC a Laravel"  
**Tags:** arquitectura, backend, frontend, laravel

> ADR retroactivo, escrito el 2026-10-05 a partir del código y del historial de git. Las secciones marcadas con TODO necesitan la confirmación del autor.

> **Actualización 2026-11-16:** la decisión sigue vigente. Desde que se escribió cambió lo siguiente:
> - El proyecto está en **Laravel 12**. Breeze ya no es dependencia: sus controladores de autenticación quedaron en el código, adaptados.
> - El panel admin ya no usa resource controllers ni DataTables ([ADR-003](ADR-003-datatables-server-side-yajra.md) quedó reemplazado). Los sectores, zonas y vías los edita la comunidad (`app/Http/Controllers/Community/*`). El panel administra usuarios, roles y permisos, catálogos, etiquetas del blog, comentarios y actividad.
> - La subida de imágenes se centralizó en `App\Support\ImageUploader`, lo que resuelve la lógica repetida descrita en *Negative Consequences*.

---

## Context

### Problem Statement
Apacheta (antes Summithorns) empezó como una aplicación PHP con un MVC propio. Mantener a mano el ruteo, la autenticación, las migraciones de BD, el envío de correos y la validación consumía tiempo que no iba a features. Había que elegir una base que resolviera esas piezas sin cambiar el lenguaje.

### Business Context
Proyecto personal / de portafolio, con un único desarrollador. Lo prioritario es avanzar rápido en funcionalidades visibles: catálogo de spots, mapa, comunidad.

### Technical Context
- Equipo con experiencia previa en PHP.
- Hosting PHP compartido (DOM Cloud), sin orquestación de contenedores.
- Necesidades: auth con verificación de email, CRUD extenso en el panel admin, subida de imágenes, correo.

---

## Decision Drivers

### Must Have (Requirements)
- Seguir en PHP para reutilizar conocimiento y hosting.
- Autenticación, migraciones, colas y correo resueltos por el framework.
- Desplegable en hosting compartido.

### Should Have (Preferences)
- SEO razonable para las páginas públicas de spots y blog.
- Un solo repositorio y un solo despliegue.

### Constraints
- **Skills/Time:** una sola persona.
- **Technology:** hosting PHP tradicional.

---

## Considered Options

### Option 1: Laravel monolítico con Blade (SSR) ✅
**Pros:**
- ✅ Breeze aporta registro, login, verificación y reset listos para adaptar.
- ✅ Eloquent, migraciones, colas y mail integrados.
- ✅ HTML renderizado en servidor: SEO y primera carga simples.
- ✅ Un solo despliegue (`git pull`).

**Cons:**
- ❌ La interactividad (likes, borrados, tablas) depende de JS vanilla, jQuery y librerías por CDN.
- ❌ Sin API reutilizable para una futura app móvil.

### Option 2: Laravel como API + SPA (Vue/React/Inertia)
**Pros:**
- ✅ UI más rica y una API reutilizable.

**Cons:**
- ❌ Dos capas que mantener: build, auth por tokens o Sanctum, ruteo duplicado.
- ❌ Más esfuerzo para una sola persona, sin necesidad real de API hoy.

### Option 3: Mantener el MVC PHP propio
**Pros:**
- ✅ Sin migración.

**Cons:**
- ❌ Seguir reimplementando auth, validación, ORM y correo a mano.

---

## Decision Outcome

### Chosen Option
**"Option 1: Laravel monolítico con Blade"**

### Rationale
Es la opción que más tiempo libera para features con el menor costo operativo, y encaja con el hosting existente. La interactividad necesaria hasta ahora (likes, comentarios, tablas, mapa) se cubre bien con JS ligero sobre las vistas Blade.

### Accepted Tradeoffs
- No hay API pública. Si aparece una app móvil, habrá que agregar rutas `api/` (por ejemplo, con Sanctum).
- Dependencia de librerías por CDN para la UI.

---

## Consequences

### Positive Consequences
- Auth completa en semanas (commits `35ca495` a `76cdc8b`).
- Panel admin construido con resource controllers y DataTables (ver [ADR-003](ADR-003-datatables-server-side-yajra.md)).

### Negative Consequences
- Lógica repetida en los controladores (subida de imágenes, `$user` para el layout admin) por no tener una capa de servicios.

---

## Related Decisions

### Impacts
- [ADR-002](ADR-002-comentarios-polimorficos.md), [ADR-003](ADR-003-datatables-server-side-yajra.md), [ADR-004](ADR-004-almacenamiento-imagenes-r2.md), [ADR-005](ADR-005-mapa-leaflet-markercluster.md): todas se apoyan en este monolito.

### Future Decisions Needed
- Exponer una API JSON si se desarrolla una app móvil.

---

## References
- [Laravel 11](https://laravel.com/docs/11.x)
- [Laravel Breeze](https://laravel.com/docs/11.x/starter-kits#laravel-breeze)
- [Documento de Arquitectura](../templates/PLANTILLA_ARCHITECTURE.md)

---

## Decision History

| Date | Status | Author | Changes |
|------|--------|--------|---------|
| 2024-10-09 | Accepted | Esteban | Inicio de la migración a Laravel |
| 2026-10-05 | Accepted | Esteban | ADR documentado retroactivamente |

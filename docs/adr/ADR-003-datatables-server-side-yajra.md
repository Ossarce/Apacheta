# ADR-003: Tablas con Yajra Laravel DataTables (server-side)

**Status:** Superseded (2026-11-16)  
**Date:** 2024-11-08  
**Deciders:** Esteban (Ossarce)  
**Technical Story:** Commits `ab470d4` / `1fd46ad` (primera integración, `ZoneDataTable`)  
**Tags:** frontend, admin, tablas, rendimiento

> ADR retroactivo, escrito el 2026-10-05 a partir del código y de los commits.

> **Reemplazado el 2026-11-16.** Ya no se usa Yajra DataTables: se quitaron el paquete, `config/datatables.php`, `app/DataTables/` y las vistas del panel viejo.
> - **Sitio público:** el listado de sectores (`/spots`) pagina en el servidor y filtra por `fetch`. La página de zona renderiza sus líneas en Blade, ordenadas por dificultad y con la distribución por grado (`PublicPageController::gradeBands`).
> - **Panel:** cada sección pagina con Eloquent (`paginate()`) y el componente `<x-pagination>`. Las búsquedas y filtros van por query string.
>
> El motivo es que el rediseño sacó jQuery del sitio, y las tablas de DataTables no calzaban con la guía de estilos ni se veían bien en móvil. El contenido que manejaban pasó a la edición comunitaria.

---

## Context

### Problem Statement
Tanto el sitio público como el panel admin necesitan tablas con búsqueda, ordenamiento y paginación:
- **Sitio público:** zonas de un spot, boulders y vías de una zona.
- **Panel admin:** spots, zonas, boulders, vías y entradas.

Implementar esto a mano en cada vista sería repetitivo, y cargar todas las filas en el cliente escala mal.

### Technical Context
- Monolito Laravel + Blade ([ADR-001](ADR-001-monolito-laravel-blade.md)).
- Algunas columnas son relaciones o valores calculados: nombre del grado, nombre del abridor, categoría y autor de una entrada.

---

## Decision Drivers

### Must Have
- Búsqueda, ordenamiento y paginación sin escribir JS por tabla.
- Columnas derivadas de relaciones, con búsqueda sobre ellas.

### Should Have
- Acciones por fila (editar/eliminar) con borrado AJAX.
- Una clase por tabla, reutilizable.

---

## Considered Options

### Option 1: Yajra Laravel DataTables (server-side) + DataTables.js ✅
**Pros:**
- ✅ Una clase PHP por tabla (`app/DataTables/*`) define la consulta, las columnas y las acciones.
- ✅ Filtrado y paginación en SQL: escala con el volumen de datos.
- ✅ `$dataTable->render('vista', $data)` resuelve en la misma ruta tanto el HTML como el JSON.

**Cons:**
- ❌ Depende de jQuery y DataTables.js, cargados por CDN.
- ❌ La búsqueda y el orden sobre columnas calculadas requieren `filterColumn`/`orderColumn` o query builder. Ver los commits `e9c01e7` y `909b192`.

### Option 2: Tablas Blade con paginación de Laravel y filtros por query string
**Pros:**
- ✅ Sin dependencias JS.

**Cons:**
- ❌ Hay que reimplementar búsqueda y orden en cada controlador y vista.

### Option 3: Livewire / componentes reactivos
**Cons:**
- ❌ Agrega un paradigma nuevo al proyecto. <!-- TODO: confirmar si se evaluó -->

---

## Decision Outcome

### Chosen Option
**"Option 1: Yajra DataTables server-side"**

### Rationale
Da tablas completas con poco código por tabla y mantiene el procesamiento en el servidor. Encaja con un panel admin centrado en CRUD.

### Accepted Tradeoffs
- jQuery convive con JS vanilla en el front.
- La UI de tablas depende de `cdn.datatables.net` y `code.jquery.com`.

---

## Consequences

### Positive Consequences
- 8 DataTables: 3 públicas (`ZoneDataTable`, `BouldersDataTable`, `ClimbingRoutesDataTable`) y 5 de admin (`Admin*DataTable`).
- Borrado AJAX uniforme: `destroy` devuelve JSON si `request()->ajax()` y el front confirma con SweetAlert2.

### Negative Consequences
- Estilos específicos en `resources/scss/layout/_datatables.scss` para adaptar DataTables al diseño y hacerlo responsive.

---

## Related Decisions
- [ADR-001](ADR-001-monolito-laravel-blade.md): SSR con Blade.

### Future Decisions Needed
- Empaquetar jQuery y DataTables con Vite en vez de usar CDN.

---

## References
- [Yajra Laravel DataTables](https://yajrabox.com/docs/laravel-datatables)
- [DataTables server-side processing](https://datatables.net/manual/server-side)

---

## Decision History

| Date | Status | Author | Changes |
|------|--------|--------|---------|
| 2024-11-08 | Accepted | Esteban | Integración inicial con `ZoneDataTable` |
| 2024-11-22 | Accepted | Esteban | Extensión al panel admin (`Admin*DataTable`) |
| 2026-10-05 | Accepted | Esteban | ADR documentado retroactivamente |
| 2026-11-16 | Superseded | Esteban | Se quitan DataTables: paginación con Eloquent + Blade y edición comunitaria |

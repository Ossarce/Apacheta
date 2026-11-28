# ADR-002: Comentarios polimórficos con respuestas anidadas

**Status:** Accepted  
**Date:** 2024-12-10  
**Deciders:** Esteban (Ossarce)  
**Technical Story:** Commits `cbc982d` (polimorfismo) y `f055ba2` (`parent_id`)  
**Tags:** base-de-datos, comentarios, eloquent

> ADR retroactivo, escrito el 2026-10-05 a partir de las migraciones y los commits.

> **Actualización 2026-11-16:** la decisión sigue vigente. La migración `2026_10_07_000000_improve_comments_table`:
> - borró los comentarios huérfanos que había;
> - cambió `commentable_type` a alias cortos (`spot`, `entry`; *morph map* en `AppServiceProvider`);
> - agregó un índice sobre `(commentable_type, commentable_id)`.
>
> Los comentarios ahora usan soft deletes, con `deleted_by` (papelera en `/admin/comentarios`). Al borrar definitivamente un sector (`forceDeleting`) o un artículo (`deleting`), sus comentarios se eliminan con él, así que el TODO de *Negative Consequences* está resuelto. Los comentarios en zonas y artículos siguen sin rutas activas.

---

## Context

### Problem Statement
La tabla `comments` original tenía una columna FK por cada tipo comentable (`entry_id`, `spot_id`). Se querían comentarios también en **zonas** y, a futuro, en otros recursos. Además hacía falta poder **responder** comentarios.

### Technical Context
- Laravel/Eloquent soporta relaciones `morphTo` / `morphMany` de forma nativa.
- Recursos comentables actuales: `Spot`, `Zone` y `Entry`. Solo los comentarios en spots están activos en las rutas.

---

## Decision Drivers

### Must Have
- Un solo sistema de comentarios para varios tipos de recurso.
- Respuestas a comentarios.
- Borrado del comentario junto con sus respuestas.

### Should Have
- Agregar un nuevo tipo comentable sin migraciones.

---

## Considered Options

### Option 1: Relación polimórfica (`commentable_id` + `commentable_type`) + `parent_id` autorreferencial ✅
**Pros:**
- ✅ Agregar un tipo comentable = agregar `morphMany(Comment::class, 'commentable')` al modelo.
- ✅ Una sola tabla, un solo controlador y una sola vista parcial.
- ✅ `parent_id` con `onDelete('cascade')` elimina las respuestas automáticamente.

**Cons:**
- ❌ `commentable_id` no tiene FK real: la integridad referencial depende de la aplicación.
- ❌ Si se borra un spot, sus comentarios quedan huérfanos, salvo que se eliminen explícitamente.

### Option 2: Una FK nullable por tipo (`spot_id`, `zone_id`, `entry_id`…)
**Pros:**
- ✅ FKs reales con cascada.

**Cons:**
- ❌ Una migración por cada nuevo tipo y lógica condicional para saber a qué pertenece cada comentario.

### Option 3: Una tabla por tipo (`spot_comments`, `zone_comments`…)
**Cons:**
- ❌ Duplica modelos, controladores y vistas.

---

## Decision Outcome

### Chosen Option
**"Option 1: polimorfismo + `parent_id`"**

### Rationale
Prioriza la extensibilidad y la simplicidad del código sobre la integridad referencial estricta, algo aceptable para comentarios. Las respuestas heredan `commentable_id` y `commentable_type` del padre (`CommentController@storeReplyComment`), así que una consulta por `commentable` + `whereNull('parent_id')` devuelve los hilos completos con eager loading.

### Accepted Tradeoffs
- Puede haber comentarios huérfanos al borrar recursos comentables.
- Un solo nivel de anidación en la UI (las respuestas no se responden).

---

## Consequences

### Positive Consequences
- Activar comentarios en zonas y entradas solo requiere descomentar las rutas `comment.store.zone` / `comment.store.entry` y agregar la UI.

### Negative Consequences
- Hay que limpiar los comentarios al borrar un Spot, Zone o Entry. <!-- TODO: decidir si agregar un observer/evento `deleting` -->

---

## Validation & Monitoring
- Verificar que borrar un comentario padre elimina sus respuestas (FK `parent_id` en cascada).
- Agregar tests de feature para `storeSpotComment`, `storeReplyComment` y `deleteComment` (solo el autor puede borrar).

---

## Related Decisions
- [ADR-001](ADR-001-monolito-laravel-blade.md): Eloquent como ORM.

### Future Decisions Needed
- Edición de comentarios (ruta `comment.update`, hoy comentada).
- Respuestas por AJAX sin recargar la página.

---

## References
- [Eloquent Polymorphic Relationships](https://laravel.com/docs/11.x/eloquent-relationships#polymorphic-relationships)
- Migraciones: `2024_12_10_030623_modify_comments_for_polymorphism.php`, `2024_12_12_223553_add_parent_id_to_comments_table.php`

---

## Decision History

| Date | Status | Author | Changes |
|------|--------|--------|---------|
| 2024-12-10 | Accepted | Esteban | Migración a comentarios polimórficos |
| 2024-12-12 | Accepted | Esteban | Se agrega `parent_id` para respuestas |
| 2026-10-05 | Accepted | Esteban | ADR documentado retroactivamente |

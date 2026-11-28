# ADR-007: PostgreSQL en lugar de MySQL

**Status:** Accepted  
**Date:** 2026-11-28  
**Deciders:** Esteban (Ossarce)  
**Tags:** base de datos, infraestructura

---

## Context

La 2.0 va a una marcha blanca en un servidor gratuito. Después vendrá un modo sin conexión que sincroniza contra
Laravel (`docs/intent/apacheta-v1-offline.md`). La base es chica (unas 270 filas), así que migrarla ahora es casi
gratis; más adelante costaría cada vez más.

## Decision

Usar **PostgreSQL 17** en desarrollo (Sail) y en producción (repositorio oficial PGDG en Ubuntu, amd64 y arm64).
La base se crea con orden alfabético en español (ICU `es-CL`).

## Drivers

- La oferta de bases gratuitas o baratas es más amplia en Postgres.
- Postgres es estricto con los tipos y con `GROUP BY`, lo que destapa errores que MySQL dejaba pasar.
- Su soporte de JSON y su concurrencia (bloqueos por fila) sirven para la sincronización offline.

## Consequences

Postgres compara de forma exacta, y MySQL, con `utf8mb4_unicode_ci`, no distinguía mayúsculas ni tildes. Para
conservar ese comportamiento:

- **Búsquedas:** se hacen con la macro `whereSearch` (AppServiceProvider). En Postgres usa `unaccent(col) ILIKE
  unaccent(?)`, con la extensión `unaccent` (migración `enable_unaccent`).
- **Nombres únicos** (sectores, grados, sistemas, tipos): se validan con `App\Rules\UniqueIgnoringCase`.
- **Correos:** se guardan y se buscan en minúscula (mutator en `User` y normalización en los controladores de auth).
- **Ids explícitos:** después de un insert con id explícito, `App\Support\DatabaseSequences::sync()` adelanta la
  secuencia, porque Postgres no lo hace solo.
- **Tablas sin `id`** (`permission_role`): su modelo lleva `$incrementing = false`.
- **Tests:** corren en SQLite (`phpunit.xml`) y también contra Postgres (`phpunit.pgsql.xml`, base `testing`).
  `tests/TestCase.php` detiene la suite si la base no es SQLite en memoria ni `testing`.
- **Datos:** los de desarrollo se copiaron una sola vez desde MySQL. Producción parte vacía, porque no hay datos
  que traer de DomCloud.

## Alternatives

- **Seguir en MySQL:** era válido, pero migrar después saldría más caro.
- **Supabase:** se descartó; el backend sigue siendo Laravel.

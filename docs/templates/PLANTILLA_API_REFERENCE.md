# Referencia de Rutas HTTP - Summithorns

**Basado en:** OpenAPI 3.0 Specification (adaptado a una aplicación web con rutas Blade)  
**Versión:** 1.1.0  
**Fecha:** 16/11/2026  
**Audiencia:** Desarrolladores del proyecto

> Summithorns **no expone una API REST pública**. Esta referencia documenta las rutas HTTP de la aplicación web: páginas Blade, formularios, endpoints AJAX/JSON, el área de moderación y el panel de administración. Las rutas se definen en `routes/web.php` y `routes/auth.php`. Para obtener el listado vivo, ejecuta `php artisan route:list --except-vendor`.

---

## Tabla de Contenidos

1. [Introducción](#1-introducción)
2. [Autenticación y Autorización](#2-autenticación-y-autorización)
3. [Endpoints](#3-endpoints)
4. [Modelos de Datos](#4-modelos-de-datos)
5. [Códigos de Estado](#5-códigos-de-estado)
6. [Ejemplos](#6-ejemplos)
7. [Herramientas](#7-herramientas)

---

## 1. Introducción

### 1.1 Información General

| Atributo | Valor |
|----------|-------|
| **Base URL** | Producción: <!-- TODO: completar --> · Local: `http://localhost:8000` |
| **Protocolo** | HTTPS en producción |
| **Formato** | HTML (Blade) en la mayoría de las rutas. JSON en `POST /spots/{id}/like`, en `DELETE /comments/{id}` por AJAX, en `GET /spots` y `GET /blog` por AJAX (filtros) y en `GET /blog/etiquetas/sugerir`. |
| **Cuerpo de formularios** | `application/x-www-form-urlencoded` o `multipart/form-data`, con campos anidados por entidad (`spot[name]`, `climb[grade_id]`…) |
| **Charset** | UTF-8 |
| **URLs** | En español (`/spots/nuevo`, `/moderacion/papelera`); los nombres de ruta, en inglés |

**Rate limiting:**

| Limitador | Límite | Dónde |
|-----------|--------|-------|
| Login | 5 intentos por email+IP | `LoginRequest` |
| `throttle:6,1` | 6 por minuto | Verificación de email y reenvío |
| `community` | 30 por hora por usuario (o IP) | Crear, editar, borrar y revertir contenido comunitario |
| `reports` | 10 por hora por usuario (o IP) | Crear reportes |
| Broker de contraseñas | 1 correo por minuto por cuenta | `POST /forgot-password` |

### 1.2 Versiones Soportadas

| Versión | Estado | Fin de Soporte |
|---------|--------|----------------|
| Sin versionar | **Actual** (rutas web, sin prefijo de versión) | No aplica |

### 1.3 Changelog

| Fecha | Cambios |
|-------|---------|
| 2024-10-23 | Rutas públicas iniciales (`PublicPageController`). |
| 2024-11-07 | `POST /spots/{id}/like`. |
| 2024-11-26 | Middleware `admin` para `/admin`. |
| 2024-12-21 | Rutas de comentarios (`/comments/...`). |
| 2026-10 | Edición comunitaria (`spots.community.*`, `zones.community.*`, `climbs.community.*`), historial y reversión (`activity.*`), reportes (`reports.store`), moderación (`moderation.*`), blog fuera del panel (`blog.*`), panel por permisos (`admin.*`). Se quitan los `Route::resource` del panel viejo. |
| 2026-11-16 | Se quitan `PUT /password` y `DELETE /profile/{id}` (sin interfaz). `/admin/reportes` redirige a `/moderacion/reportes`. |

---

## 2. Autenticación y Autorización

### 2.1 Sesión con cookie
La autenticación se basa en la cookie de sesión `laravel_session`. La sesión se guarda en la tabla `sessions`. No hay API keys, OAuth ni JWT.

### 2.2 Protección CSRF
Todas las peticiones `POST`, `PUT`, `PATCH` y `DELETE` requieren un token CSRF:
- **Formularios Blade:** `@csrf` (campo `_token`). Para `PUT`/`PATCH`/`DELETE` se agrega `@method(...)`.
- **Peticiones `fetch`:** header `X-CSRF-TOKEN`, leído de `<meta name="csrf-token">` en el layout.

### 2.3 Middleware de acceso

| Alias | Clase | Comportamiento si no se cumple |
|-------|-------|--------------------------------|
| `auth` | Laravel | `302` → `/login` |
| `guest` | Laravel | `302` fuera del login/registro |
| `verified.member` | `EnsureEmailIsVerified` | Exige correo verificado (o poder moderar). Si no: aviso y `302` → `/verify-email` |
| `admin` | `EnsureUserIsAdmin` | Exige algún permiso del panel (`User::hasPanelAccess()`). Si no: aviso "No tienes acceso a esta sección." y `302` → `/` |
| `permission:<clave>` | `EnsureUserHasPermission` | Exige ese permiso. Si no: aviso y `302` → `/` |
| `moderator` | `EnsureUserCanModerate` | Exige `moderacion.gestionar`. Si no: **`403`** |
| `previousUrl` | `StorePreviousUrl` | Sin sesión, guarda la URL para volver tras el login |
| `signed` | Laravel | Valida la firma de la URL de verificación |

Además, cada acción sobre un modelo pasa por su **policy** (`app/Policies`): por ejemplo, solo el autor (o `blog.editar-todos`) edita un artículo, y solo moderación envía contenido comunitario a la papelera.

### 2.4 Roles y permisos
- Los roles base son `superusuario` (1), `moderador` (2) y `usuario` (3). El superusuario tiene todos los permisos.
- El catálogo de permisos está en `config/permissions.php`; los permisos de cada rol, en la tabla `permission_role`. Se asignan en `/admin/roles`.
- El seeder crea `summithorns@example.com` / `password` (superusuario, verificado) para desarrollo.

### 2.5 Manejo de Errores de Autenticación

| Situación | Respuesta | Acción |
|-----------|-----------|--------|
| Ruta `auth` sin sesión | `302` → `/login` | Iniciar sesión |
| Ruta `verified.member` sin verificar | `302` → `/verify-email` + aviso | Verificar el correo |
| Ruta `admin` / `permission:*` sin permiso | `302` → `/` + aviso | Pedir el permiso |
| Ruta `moderator` sin permiso | `403` | Pedir el permiso |
| Token CSRF ausente/expirado | `419 Page Expired` | Recargar la página |
| Login fallido | `302` de vuelta con error en `email` | Revisar credenciales |
| Demasiados intentos | `429` o error `auth.throttle` | Esperar |
| Like sin sesión | `403` JSON `{"error":"User not logged in"}` | Iniciar sesión |

---

## 3. Endpoints

**Convención de columnas:** **MW** = middleware (además de `web`). Los nombres de ruta sirven para `route('...')`.

### 3.1 Páginas públicas - `PublicPageController`

| Método | URI | Nombre | MW | Acción | Respuesta |
|--------|-----|--------|----|--------|-----------|
| GET | `/` | `public.home` | — | `home` | Home con mapa de clústeres |
| GET | `/nosotros` | `public.us` | — | `us` | "Nosotros" + formulario de contacto (`#contacto`) |
| GET | `/contact` | `public.contact` | — | `contact` | Redirección a `/nosotros#contacto` (URL vieja) |
| POST | `/contact` | `public.submit` | — | `submit` | Encola el correo; `302` → `/nosotros#contacto` |
| GET | `/blog` | `public.blog` | — | `blog` | Artículos, 6 por página. `?etiqueta={id}` filtra. Por AJAX: JSON |
| GET | `/entry/{id}` | `public.entry` | — | `entry` | Artículo con relacionados |
| GET | `/spots` | `public.spots` | — | `spots` | Sectores, 6 por página, con filtros. Por AJAX: JSON |
| GET | `/spots/{id}` | `public.spot` | `previousUrl` | `spot` | Sector con zonas y comentarios |
| GET | `/spots/{spot}/zone/{zone}` | `public.zone` | — | `zone` | Zona con sus líneas ordenadas por dificultad y la distribución por grado |

#### GET /spots (filtros)
| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `q` | string | Búsqueda por nombre |
| `types[]` | integer[] | IDs de tipo de escalada |
| `access[]` | string[] | `bus`, `car`, `bike` |
| `regions[]` | string[] | Regiones |
| `page` | integer | Página |

Con `X-Requested-With: XMLHttpRequest` responde JSON en vez de la página:
```json
{ "html": "<tarjetas renderizadas>", "total": 14 }
```

`GET /blog` por AJAX responde `{ "html": "...", "total": N, "status": "..." }`.

#### POST /contact
| Parámetro | Tipo | Requerido | Validación | Ejemplo |
|-----------|------|-----------|------------|---------|
| `contact[name]` | string | Sí | `required\|string` | `Ana` |
| `contact[email]` | string | Sí | `required\|email` | `ana@mail.com` |
| `contact[purpose]` | string | Sí | `required\|string` | `Ser Colaborador` · `Consulta General` · `Otra` |
| `contact[message]` | string | Sí | `required\|string` | `Conozco un sector…` |

**Respuesta:** `302` → `/nosotros#contacto` con el mensaje "¡Gracias por escribirnos! Te responderemos a la brevedad.".

---

### 3.2 Autenticación - `routes/auth.php`

| Método | URI | Nombre | MW | Controlador | Notas |
|--------|-----|--------|----|-------------|-------|
| GET | `/register` | `register` | `guest` | `RegisteredUserController@create` | |
| POST | `/register` | — | `guest` | `RegisteredUserController@store` | Crea `User` + `Profile`, encola `VerifyEmail`, inicia sesión; `302` → `/verify-email` |
| GET | `/login` | `login` | `guest` | `AuthenticatedSessionController@create` | |
| POST | `/login` | — | `guest` | `AuthenticatedSessionController@store` | Campos `email`, `password`, `remember`; `302` a la URL guardada o `/` |
| GET | `/forgot-password` | `password.request` | `guest` | `PasswordResetLinkController@create` | |
| POST | `/forgot-password` | `password.email` | `guest` | `PasswordResetLinkController@store` | Encola `PasswordResetMail` (máx. 1/min por cuenta). Misma respuesta si la cuenta no existe |
| GET | `/reset-password/{token}` | `password.reset` | `guest` | `NewPasswordController@create` | |
| POST | `/reset-password` | `password.store` | `guest` | `NewPasswordController@store` | `302` → `/login` |
| GET | `/verify-email` | `verification.notice` | `auth` | `EmailVerificationPromptController` | |
| GET | `/verify-email/{id}/{hash}` | `verification.verify` | `auth`, `signed`, `throttle:6,1` | `VerifyEmailController` | Marca `email_verified_at` e `is_verified`, dispara `Verified`; `302` → `/?verified=1` |
| POST | `/email/verification-notification` | `verification.send` | `auth`, `throttle:6,1` | `EmailVerificationNotificationController@store` | Reenvía la verificación |
| GET | `/confirm-password` | `password.confirm` | `auth` | `ConfirmablePasswordController@show` | |
| POST | `/confirm-password` | — | `auth` | `ConfirmablePasswordController@store` | `302` a la URL pretendida o `/` |
| POST | `/logout` | `logout` | `auth` | `AuthenticatedSessionController@destroy` | |

#### POST /register
| Parámetro | Tipo | Requerido | Validación |
|-----------|------|-----------|------------|
| `username` | string | Sí | `required\|string\|max:255\|unique:users` |
| `email` | string | Sí | `required\|string\|email\|max:255\|unique:users` (se guarda en minúsculas) |
| `password` | string | Sí | `required\|confirmed\|Password::defaults()` |
| `password_confirmation` | string | Sí | Debe coincidir |

---

### 3.3 Interacción social

| Método | URI | Nombre | MW | Acción | Respuesta |
|--------|-----|--------|----|--------|-----------|
| POST | `/spots/{id}/like` | `spots.like` | — (valida la sesión internamente) | `LikeController@toggleLikeSpot` | JSON |
| POST | `/comments/spots/{spotId}` | `comment.store.spot` | `auth` | `CommentController@storeSpotComment` | `302` → `public.spot` |
| POST | `/comments/replies/{commentId}` | `comment.store.reply` | `auth` | `CommentController@storeReplyComment` | `302` back |
| DELETE | `/comments/{commentId}` | `comment.delete` | `auth` | `CommentController@deleteComment` | JSON si es AJAX; si no, `302` back |

> Las rutas para comentar artículos y zonas (`comment.store.entry`, `comment.store.zone`) y para editar comentarios (`comment.update`) están comentadas en `routes/web.php`.

#### POST /spots/{id}/like
Alterna el favorito del usuario autenticado sobre un sector.

**Body (JSON):** `{ "action": "like" }` · `action`: `like` \| `unlike`

| Código | Body | Cuándo |
|--------|------|--------|
| `200` | `{"status":"liked"}` | `like` y el favorito no existía |
| `200` | `{"status":"unliked"}` | `unlike` y el favorito existía |
| `400` | `{"error":"Invalid action"}` | Acción inválida o que no corresponde al estado actual |
| `403` | `{"error":"User not logged in"}` | Sin sesión |
| `419` | Página HTML | Token CSRF inválido |

#### POST /comments/spots/{spotId} y /comments/replies/{commentId}
| Parámetro | Tipo | Requerido | Validación |
|-----------|------|-----------|------------|
| `comment[content]` | string | Sí | `required\|string\|max:150` |

Las respuestas heredan `commentable_id`/`commentable_type` del comentario padre y guardan `parent_id`.

#### DELETE /comments/{commentId}
Autorizado por `CommentPolicy` (el autor). Es un **soft delete**: el comentario va a la papelera y se puede restaurar desde `/admin/comentarios`.

```json
{ "status": "success", "message": "Comentario eliminado correctamente" }
```
Si no está autorizado: `403` con `{"status":"error","message":"No puedes eliminar comentarios de otros usuarios."}`.

---

### 3.4 Perfil - `ProfileController`

| Método | URI | Nombre | MW | Acción | Notas |
|--------|-----|--------|----|--------|-------|
| GET | `/profile/{id}` | `profile.index` | — | `index` | Perfil público: favoritos, aportes y artículos |
| GET | `/profile/{id}/edit` | `profile.edit` | `auth` | `edit` | `302` → `/profile/{id}?editar=1`; si no es el dueño, `302` → `/` |
| PUT | `/profile/{id}` | `profile.update` | `auth` | `update` | Solo el dueño (`403` si no). `multipart/form-data` |

#### PUT /profile/{id}
| Parámetro | Tipo | Requerido | Validación |
|-----------|------|-----------|------------|
| `profile[first_name]` | string | Sí | `required\|string\|max:200` |
| `profile[last_name]` | string | No | `max:200` |
| `profile[avatar]` | file | No | png/jpg/jpeg, máx. 2 MB → `images/profiles/avatars/` en R2 |
| `profile[location]` | string | No | `max:255` |
| `profile[bio]` | string | No | `max:300` |
| `profile[website]` | url | No | `url\|max:200` |
| `profile[instagram]` / `profile[facebook]` | url | No | `url\|max:300` |
| `grades[route_system_id]` | integer | No | Sistema de graduación activo de vías |
| `grades[boulder_system_id]` | integer | No | Sistema de graduación activo de boulder |

**Respuesta:** con `Accept: application/json`, `200` con `{ "message": "Perfil actualizado.", "html": "<tarjeta>" }` (edición en la misma página). Si no, `302` → `/profile/{id}`.

---

### 3.5 Edición comunitaria - `Community\*`

Todas exigen `auth` y `verified.member`. Las que escriben, además `throttle:community`. Borrar (`DELETE`) envía a la papelera y lo autoriza la policy solo a moderación.

| Método | URI | Nombre | Acción |
|--------|-----|--------|--------|
| GET | `/spots/nuevo` | `spots.community.create` | Formulario de sector |
| POST | `/spots/nuevo` | `spots.community.store` | Crea el sector |
| GET | `/spots/{spot}/editar` | `spots.community.edit` | Formulario |
| PUT | `/spots/{spot}/editar` | `spots.community.update` | Actualiza |
| DELETE | `/spots/{spot}` | `spots.community.destroy` | Papelera |
| GET | `/spots/{spot}/zonas/nueva` | `zones.community.create` | Formulario de zona |
| POST | `/spots/{spot}/zonas/nueva` | `zones.community.store` | Crea la zona |
| GET | `/spots/{spot}/zone/{zone}/editar` | `zones.community.edit` | Formulario |
| PUT | `/spots/{spot}/zone/{zone}/editar` | `zones.community.update` | Actualiza |
| DELETE | `/spots/{spot}/zone/{zone}` | `zones.community.destroy` | Papelera |
| GET | `/spots/{spot}/zone/{zone}/vias/nueva` | `climbs.community.create` | Formulario de línea (boulder o vía según el sector) |
| POST | `/spots/{spot}/zone/{zone}/vias/nueva` | `climbs.community.store` | Crea la línea |
| GET | `/spots/{spot}/zone/{zone}/vias/{climb}/editar` | `climbs.community.edit` | Formulario |
| PUT | `/spots/{spot}/zone/{zone}/vias/{climb}` | `climbs.community.update` | Actualiza |
| DELETE | `/spots/{spot}/zone/{zone}/vias/{climb}` | `climbs.community.destroy` | Papelera |

**Campos:**

| Entidad | Campo | Validación |
|---------|-------|------------|
| Sector | `spot[name]` | `required\|max:120`, único entre los no borrados |
| | `spot[climbing_type_id]` | `required`, tipo de escalada activo |
| | `spot[image]` | Obligatoria al crear; png/jpg/jpeg/webp, máx. 5 MB → recorte 800×600 |
| | `spot[description]` | `required\|min:30`, HTML saneado con `HtmlSanitizer` |
| | `spot[region]` | `required\|max:120` |
| | `spot[latitude]` / `spot[longitude]` | `required\|numeric`, rangos válidos |
| | `spot[bus]` / `spot[car]` / `spot[bike]` | Checkboxes de acceso |
| Zona | `zone[name]` | `required\|max:120` |
| | `zone[image]` | Obligatoria al crear; png/jpg/jpeg/webp, máx. 5 MB |
| | `zone[details]` | Opcional, HTML saneado |
| Línea | `climb[line]` | Opcional, entero 1–999 |
| | `climb[name]` | `required\|max:120` |
| | `climb[grade_id]` | Opcional (sin grado = proyecto). Grado activo de la disciplina; un grado retirado solo se acepta si ya era el de la línea |

Cada cambio queda en `activity_log`.

---

### 3.6 Historial y reportes

| Método | URI | Nombre | MW | Acción |
|--------|-----|--------|----|--------|
| GET | `/actividad` | `activity.index` | — | Actividad reciente de todo el sitio |
| GET | `/spots/{spot}/historial` | `spots.history` | — | Historial de un sector |
| GET | `/profile/{id}/aportes` | `profile.contributions` | — | Aportes de un usuario |
| POST | `/actividad/{activity}/revertir` | `activity.revert` | `auth`, `verified.member`, `throttle:community` | Revierte un cambio (solo moderación, vía policy) |
| POST | `/profile/{id}/aportes/revertir` | `profile.contributions.revert` | `auth`, `verified.member`, `throttle:community` | Revierte en bloque los aportes de un usuario (moderación) |
| POST | `/reportes/{type}/{id}` | `reports.store` | `auth`, `verified.member`, `throttle:reports` | Crea un reporte |

#### POST /reportes/{type}/{id}
`type`: `spot`, `zone`, `route`, `boulder`, `comment`, `entry` o `activity`.

| Parámetro | Validación |
|-----------|------------|
| `reason` | Uno de `Report::REASONS`: Información incorrecta, Ubicación incorrecta, Duplicado, Ya no existe o está cerrado, Vandalismo, Contenido inapropiado, Otro |
| `details` | Obligatorio si `reason` es "Otro"; máx. 500 |

**Respuesta:** `302` back con aviso.

---

### 3.7 Blog - `Blog\EntryController`

Todas exigen `auth`. La policy `EntryPolicy` exige `blog.escribir`; editar o borrar artículos ajenos exige `blog.editar-todos`.

| Método | URI | Nombre | Acción |
|--------|-----|--------|--------|
| GET | `/blog/mis-articulos` | `blog.mine` | Artículos propios (o todos, con `blog.editar-todos`) |
| GET | `/blog/nuevo` | `blog.create` | Formulario |
| POST | `/blog` | `blog.store` | Crea |
| GET | `/blog/{entry}/editar` | `blog.edit` | Formulario |
| PUT | `/blog/{entry}` | `blog.update` | Actualiza (borra la foto anterior si se reemplaza) |
| DELETE | `/blog/{entry}` | `blog.destroy` | Elimina (con su foto y sus comentarios) |
| GET | `/blog/etiquetas/sugerir` | `blog.tags.suggest` | JSON con etiquetas para autocompletar |

| Campo | Validación |
|-------|------------|
| `entry[title]` | `required\|max:150` |
| `entry[tags][]` | Al menos 1 etiqueta, con un máximo; se crean si no existen |
| `entry[image]` | Obligatoria al crear; png/jpg/jpeg/webp, máx. 5 MB |
| `entry[description]` | `required\|min:50`, HTML saneado |

---

### 3.8 Moderación - `Community\ModerationController`

Todas exigen `auth` y `moderator`.

| Método | URI | Nombre | Acción |
|--------|-----|--------|--------|
| ANY | `/moderacion` | `moderation.index` | Redirige a `/moderacion/reportes` |
| GET | `/moderacion/reportes` | `moderation.reports` | Bandeja de reportes, agrupados por contenido |
| PATCH | `/moderacion/reportes/{type}/{id}` | `moderation.reports.close` | Cierra los reportes pendientes de ese contenido. `status`: `resuelto` \| `descartado`; `note` opcional (máx. 500) |
| POST | `/moderacion/reportes/{type}/{id}/papelera` | `moderation.reports.trash` | Envía el contenido reportado a la papelera |
| DELETE | `/moderacion/reportes/articulo/{entry}` | `moderation.reports.entry.delete` | Elimina un artículo del blog reportado (definitivo: no tiene papelera); cierra sus reportes |
| POST | `/moderacion/reportes/cambio/{activity}/revertir` | `moderation.reports.revert` | Revierte el cambio reportado |
| POST | `/moderacion/reportes/{report}/reabrir` | `moderation.reports.reopen` | Reabre un reporte cerrado |
| GET | `/moderacion/papelera` | `moderation.trash` | Papelera; `?tipo=spot\|zone\|route\|boulder\|comment…` |
| POST | `/moderacion/papelera/{type}/{id}/restaurar` | `moderation.trash.restore` | Restaura |

---

### 3.9 Administración - `Admin\*`

Todas exigen `admin`. Cada sección exige además su permiso (`permission:<clave>`).

| Método | URI | Nombre | Permiso | Acción |
|--------|-----|--------|---------|--------|
| GET | `/admin` | `admin.panel` | — | Portada del panel |
| ANY | `/admin/reportes` | — | — | Redirige a `/moderacion/reportes` |
| GET | `/admin/usuarios` | `admin.users.index` | `usuarios.gestionar` | Listado con búsqueda |
| GET | `/admin/usuarios/{user}` | `admin.users.show` | `usuarios.gestionar` | Detalle |
| PATCH | `/admin/usuarios/{user}/rol` | `admin.users.role` | `usuarios.gestionar` | Cambia el rol |
| GET / POST | `/admin/roles` | `admin.roles.index` / `.store` | `roles.gestionar` | Listado / crear |
| PUT / DELETE | `/admin/roles/{role}` | `admin.roles.update` / `.destroy` | `roles.gestionar` | Editar permisos / eliminar |
| GET | `/admin/comentarios` | `admin.comments.index` | `comentarios.gestionar` | Listado |
| POST | `/admin/comentarios/{comment}/papelera` | `admin.comments.trash` | `comentarios.gestionar` | Papelera |
| POST | `/admin/comentarios/{id}/restaurar` | `admin.comments.restore` | `comentarios.gestionar` | Restaurar |
| GET | `/admin/etiquetas-blog` | `admin.tags.index` | `etiquetas-blog.gestionar` | Listado |
| PUT / DELETE | `/admin/etiquetas-blog/{tag}` | `admin.tags.update` / `.destroy` | `etiquetas-blog.gestionar` | Renombrar / eliminar |
| POST | `/admin/etiquetas-blog/{tag}/fusionar` | `admin.tags.merge` | `etiquetas-blog.gestionar` | Fusionar en otra |
| GET / POST | `/admin/tipos-de-escalada` | `admin.climbing-types.index` / `.store` | `catalogos.gestionar` | Listado / crear |
| PUT / DELETE | `/admin/tipos-de-escalada/{climbingType}` | `.update` / `.destroy` | `catalogos.gestionar` | Editar / retirar |
| POST | `/admin/tipos-de-escalada/{id}/restaurar` | `.restore` | `catalogos.gestionar` | Restaurar |
| GET / POST | `/admin/sistemas-de-graduacion` | `admin.grade-systems.index` / `.store` | `catalogos.gestionar` | Listado / crear |
| PUT / DELETE | `/admin/sistemas-de-graduacion/{gradeSystem}` | `.update` / `.destroy` | `catalogos.gestionar` | Editar / retirar |
| POST | `/admin/sistemas-de-graduacion/{id}/restaurar` | `.restore` | `catalogos.gestionar` | Restaurar |
| GET / POST | `/admin/grados` | `admin.grades.index` / `.store` | `catalogos.gestionar` | Listado / crear |
| PUT / DELETE | `/admin/grados/{grade}` | `.update` / `.destroy` | `catalogos.gestionar` | Editar / retirar |
| POST | `/admin/grados/{id}/restaurar` | `.restore` | `catalogos.gestionar` | Restaurar |
| GET | `/admin/actividad` | `admin.activity.index` | `actividad.ver` | Actividad global |

Los listados paginan con Eloquent; búsqueda y filtros van por query string.

---

## 4. Modelos de Datos

Se listan los campos expuestos en vistas y respuestas. El esquema completo está en `database/migrations`.

### 4.1 Spot (sector)
| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| `user_id` | integer | No | Quien lo creó |
| `name` | string | Sí | Único entre los no borrados |
| `climbing_type_id` | integer | Sí | FK a `climbing_types` |
| `image` | string | Sí | Nombre de archivo en R2 (`images/spots/`) |
| `bus` / `car` / `bike` | boolean | No | Accesos disponibles |
| `description` | text | Sí | HTML saneado |
| `region` | string | Sí | Obtenida por geocodificación inversa |
| `latitude` / `longitude` | decimal(10,8) / decimal(11,8) | Sí | Coordenadas |
| `deleted_at` | datetime | No | Soft delete (papelera) |

En el mapa de la home, cada sector se serializa además con `url`, `climbingTypeName`, `routesCount` y `bouldersCount`.

### 4.2 Boulder / ClimbingRoute (líneas)
| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| `zone_id` | integer | Sí | Zona contenedora |
| `line` | integer | No | Orden dentro de la zona |
| `name` | string | Sí | |
| `grade_id` | integer\|null | No | FK a `grades`. `null` = proyecto |
| `setter_id` | integer | No | Abridor |
| `deleted_at` | datetime | No | Soft delete |

### 4.3 Grade / GradeSystem
| Modelo | Campos principales |
|--------|--------------------|
| `GradeSystem` | `name` (único), `discipline` (`boulder` \| `route`), `deleted_at` |
| `Grade` | `grade_system_id`, `name` (único por sistema), `difficulty` (escala común para ordenar y convertir), `deleted_at` |

### 4.4 Comment
| Campo | Tipo | Descripción |
|-------|------|-------------|
| `user_id` | integer | Autor |
| `comment` | text | Contenido (máx. 150 por validación) |
| `commentable_type` | string | Alias: `spot`, `zone` o `entry` (*morph map*) |
| `commentable_id` | integer | ID del recurso comentado |
| `parent_id` | integer\|null | Comentario padre (respuestas) |
| `deleted_at` / `deleted_by` | | Soft delete y quién lo hizo |

### 4.5 Report
| Campo | Descripción |
|-------|-------------|
| `user_id` | Quien reporta |
| `reportable_type` / `reportable_id` | Alias del contenido (`spot`, `zone`, `route`, `boulder`, `comment`, `entry`, `activity`) |
| `reason` / `details` | Motivo y detalle |
| `status` | `pendiente`, `resuelto` o `descartado` |
| `resolution_note`, `resolved_by`, `resolved_at` | Cierre |

### 4.6 Activity (`activity_log`)
| Campo | Descripción |
|-------|-------------|
| `user_id` | Autor del cambio |
| `subject_type` / `subject_id` | Alias y ID del registro cambiado |
| `spot_id` | Sector al que pertenece (para el historial por sector) |
| `event` | `created`, `updated`, `deleted`, `trashed`, `restored`, `reverted` |
| `changes` | JSON con `campo => [antes, después]` |
| `visibility` | `public` o `admin` |

### 4.7 Error Model
La aplicación no tiene un formato de error unificado. En los endpoints JSON:

```json
{ "error": "User not logged in" }
```
```json
{ "status": "error", "message": "No puedes eliminar comentarios de otros usuarios." }
```

Los errores de validación en peticiones `Accept: application/json` usan el formato estándar de Laravel (`422`, con `message` y `errors`).

---

## 5. Códigos de Estado

| Código | Uso |
|--------|-----|
| `200` | Vistas HTML y respuestas JSON |
| `302` | Tras enviar un formulario; al denegar `auth`, `verified.member`, `admin` y `permission:*` |
| `400` | Like con acción inválida |
| `403` | Like sin sesión; acción no autorizada por una policy; ruta `moderator` sin permiso |
| `404` | Registro inexistente (vista `errors/404`) |
| `405` | Método equivocado (por ejemplo `PUT` a una URL `/editar` de línea) |
| `419` | CSRF inválido o sesión expirada |
| `422` | Validación fallida en peticiones JSON (en formularios: `302` back con errores) |
| `429` | Límite de `throttle` superado |
| `500` | Errores no controlados (por ejemplo, credenciales de R2 inválidas) |

---

## 6. Ejemplos

### 6.1 Dar like a un sector desde JavaScript

Mismo patrón que `resources/js/app.js`:

```javascript
const token = document.querySelector('meta[name="csrf-token"]').content;

const res = await fetch(`/spots/${spotId}/like`, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-CSRF-TOKEN': token,
  },
  body: JSON.stringify({ action: isLiked ? 'unlike' : 'like' }),
});
const data = await res.json(); // { status: 'liked' | 'unliked' } o { error: ... }
```

### 6.2 Filtrar sectores sin recargar

```javascript
const res = await fetch('/spots?q=chilcas&types[]=2&access[]=bus', {
  headers: { 'X-Requested-With': 'XMLHttpRequest' },
});
const { html, total } = await res.json();
```

### 6.3 Probar con curl (sesión manual)

```bash
# 1. Obtener cookies y el token CSRF de la página de login
curl -c cookies.txt -s http://localhost:8000/login | grep -o 'name="_token" value="[^"]*"'

# 2. Iniciar sesión
curl -b cookies.txt -c cookies.txt -X POST http://localhost:8000/login \
  -d "_token=<TOKEN>&email=summithorns@example.com&password=password"

# 3. Dar like
curl -b cookies.txt -X POST http://localhost:8000/spots/1/like \
  -H "X-CSRF-TOKEN: <TOKEN>" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"action":"like"}'
```

---

## 7. Herramientas

### 7.1 Inventario de rutas
```bash
php artisan route:list --except-vendor           # todas las de la app
php artisan route:list --path=admin              # solo admin
php artisan route:list --name=community          # edición comunitaria
```

### 7.2 Herramientas de Testing
- **Pest + `pest-plugin-laravel`:** `$this->actingAs($user)->postJson('/spots/1/like', ['action' => 'like'])`. Ver los helpers y ejemplos en la [Guía de Desarrollador](PLANTILLA_DEVELOPER_GUIDE.md#53-escribir-tests).
- **DevTools del navegador:** pestaña Network para inspeccionar likes y filtros.

---

## Soporte y Recursos

- [Documento de Arquitectura](PLANTILLA_ARCHITECTURE.md)
- [Guía de Desarrollador](PLANTILLA_DEVELOPER_GUIDE.md)
- Laravel Routing: https://laravel.com/docs/12.x/routing

---

## Control de Versiones

| Versión | Fecha | Autor | Cambios |
|---------|-------|-------|---------|
| 1.0.0 | 05/10/2026 | Esteban | Versión inicial, adaptada de API REST a referencia de rutas web |
| 1.1.0 | 16/11/2026 | Esteban | Rutas regeneradas: edición comunitaria, historial, reportes, moderación, blog, panel por permisos; se quitan DataTables y el panel viejo |

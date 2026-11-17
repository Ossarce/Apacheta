# Documento de Arquitectura - Summithorns

**Basado en:** ISO/IEC/IEEE 42010:2011 - Architecture description  
**Versión:** 1.1.0  
**Fecha:** 16/11/2026  
**Arquitecto:** Esteban (Ossarce)  
**Revisado por:** <!-- TODO: completar -->

---

## Tabla de Contenidos

1. [Introducción](#1-introducción)
2. [Representación Arquitectónica](#2-representación-arquitectónica)
3. [Metas y Restricciones](#3-metas-y-restricciones)
4. [Vista de Casos de Uso](#4-vista-de-casos-de-uso)
5. [Vista Lógica](#5-vista-lógica)
6. [Vista de Procesos](#6-vista-de-procesos)
7. [Vista de Despliegue](#7-vista-de-despliegue)
8. [Vista de Implementación](#8-vista-de-implementación)
9. [Vista de Datos](#9-vista-de-datos)
10. [Calidad](#10-calidad)

---

## 1. Introducción

### 1.1 Propósito
Este documento describe la arquitectura de **Summithorns**, una plataforma web para descubrir y documentar sectores de escalada, sus zonas, boulders y vías deportivas. El catálogo lo mantiene la comunidad, con historial de cambios y moderación. Se complementa con un blog y funciones sociales (favoritos, comentarios, reportes). Sirve como referencia para entender cómo está organizado el sistema, por qué, y dónde extenderlo.

### 1.2 Alcance
Cubre la aplicación web completa de este repositorio:
- sitio público;
- autenticación, perfiles, roles y permisos;
- edición comunitaria, historial y moderación;
- blog;
- panel de administración;
- almacenamiento de imágenes, envío de correos y despliegue.

No cubre servicios externos más allá de su punto de integración (Cloudflare R2, OpenStreetMap/MapTiler, SMTP, DOM Cloud).

### 1.3 Definiciones, Acrónimos y Abreviaciones
| Término | Definición |
|---------|------------|
| **Sector (Spot)** | Lugar de escalada con ubicación, tipo de escalada y descripción. En el código el modelo se llama `Spot`; en la interfaz, "sector". |
| **Zona** | Subdivisión de un sector que agrupa boulders o vías. |
| **Boulder** | Problema de escalada en bloque, sin cuerda. |
| **Vía (ClimbingRoute)** | Ruta de escalada deportiva con cuerda. |
| **Línea** | Un boulder o una vía; `line` es su número de orden dentro de la zona. |
| **Grado / Sistema de graduación** | Dificultad de una línea (`grades`) dentro de un sistema (`grade_systems`: V-scale, Fontainebleau, YDS, Francés…). `difficulty` es una escala común para ordenar y convertir entre sistemas. |
| **Actividad** | Registro de un cambio en `activity_log` (trait `Auditable`); se puede revertir. |
| **Papelera** | Registros con soft delete, restaurables desde moderación o el panel. |
| **Entry** | Artículo del blog; sus etiquetas son `EntryCategory`. |
| **R2** | Cloudflare R2, almacenamiento de objetos compatible con S3. |
| **ADR** | Architecture Decision Record. |

### 1.4 Referencias
- [Laravel 12 Documentation](https://laravel.com/docs/12.x)
- [Leaflet](https://leafletjs.com/) y [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster)
- [Intervention Image 3](https://image.intervention.io/v3)
- [Quill](https://quilljs.com/docs)
- ADRs del proyecto en [`docs/adr/`](../adr/)

### 1.5 Resumen
Summithorns es un **monolito Laravel 12** (PHP ^8.2) con renderizado del lado del servidor mediante **Blade**.
- **Front:** se compila con **Vite** (SCSS + JS vanilla). Leaflet, markercluster y Quill se cargan por CDN solo en las vistas que los usan.
- **Datos:** viven en **MySQL**. Sesiones, caché y cola usan el driver `database`.
- **Acceso:** se controla con **roles y permisos** (`config/permissions.php` + tabla `permission_role`) y con **policies** por modelo.
- **Catálogo comunitario:** cualquier miembro con correo verificado edita sectores, zonas y líneas. Cada cambio se audita en `activity_log` y la moderación puede revertirlo.
- **Imágenes:** se procesan con **Intervention Image** (`ImageUploader`) y se guardan en **Cloudflare R2**.
- **Correos:** se envían en cola con el job `SendMail`.
- **Despliegue:** a **DOM Cloud**, por webhook desde GitHub Actions al hacer push a `main`.

---

## 2. Representación Arquitectónica

### 2.1 Definiciones Arquitectónicas
Aplicación web monolítica en capas, siguiendo el patrón MVC de Laravel. Toda la lógica (público, comunidad, moderación y administración) vive en un solo proceso PHP y comparte base de datos.

**Patrón Principal:** Monolito MVC (Laravel + Blade).

**Justificación:** Proyecto desarrollado y operado por una sola persona, migrado desde una aplicación PHP MVC propia. Un monolito con SSR minimiza piezas móviles, aprovecha el ecosistema de Laravel (Eloquent, policies, colas, mail) y se despliega en hosting PHP tradicional sin orquestación. Ver [ADR-001](../adr/ADR-001-monolito-laravel-blade.md).

### 2.2 Vistas Arquitectónicas

| Vista | Stakeholders | Preocupaciones |
|-------|--------------|----------------|
| **Casos de Uso** | Escaladores, moderadores, administradores | Funcionalidad, comportamiento |
| **Lógica** | Desarrollador | Estructura funcional, dominio |
| **Procesos** | Desarrollador | Flujos síncronos/asíncronos, AJAX, colas, auditoría |
| **Despliegue** | Desarrollador/operador | Topología, servicios externos |
| **Implementación** | Desarrollador | Organización del código |
| **Datos** | Desarrollador | Esquema y relaciones |

---

## 3. Metas y Restricciones

### 3.1 Metas Arquitectónicas

**Funcionales:**
- Publicar un catálogo navegable de sectores, zonas y líneas con mapa interactivo y filtros.
- Que la comunidad mantenga el catálogo, con historial, reversión, reportes y papelera.
- Permitir favoritos, comentarios y respuestas.
- Ofrecer un blog con etiquetas y autores con permiso propio.
- Proveer un panel de administración por permisos (usuarios, roles, catálogos, etiquetas, comentarios, actividad).

**No Funcionales:**
- **Rendimiento:** páginas renderizadas en servidor; listados paginados con Eloquent; filtros por `fetch` que devuelven HTML parcial; imágenes normalizadas a 800×600 JPG antes de subirse.
- **Escalabilidad:** baja prioridad; tráfico de proyecto personal. Las imágenes en R2 evitan llenar el disco del hosting.
- **Disponibilidad:** la que ofrece el hosting compartido (DOM Cloud). Sin requisitos de SLA.
- **Seguridad:**
  - sesión con CSRF en todos los formularios y peticiones `fetch`;
  - verificación de email para editar contenido y reportar;
  - permisos por sección y policies por modelo;
  - HTML enriquecido saneado (`HtmlSanitizer`);
  - rate limiting en edición comunitaria, reportes y recuperación de contraseña.
- **Trazabilidad:** todo cambio al catálogo queda en `activity_log` y es reversible.

### 3.2 Restricciones

**Tecnológicas:**
- Hosting PHP compartido (DOM Cloud): sin contenedores ni procesos de larga duración garantizados.
- PHP ^8.2 y MySQL.

**Organizacionales:**
- Un único desarrollador; el tiempo de operación compite con el desarrollo de features.
- Interfaz y contenido en español.

**Económicas:**
- Infraestructura de bajo costo: hosting compartido + almacenamiento R2 + servicios de mapas gratuitos (OSM, plan gratuito de MapTiler).

---

## 4. Vista de Casos de Uso

### 4.1 Descripción
Los casos de uso más significativos son los que tocan varias capas:
- explorar sectores con mapa y filtros;
- editar el catálogo en comunidad, con auditoría;
- moderar: reportes, reversión y papelera;
- interacción social: favoritos y comentarios.

### 4.2 Actores Principales

| Actor | Descripción |
|-------|-------------|
| **Visitante** | Usuario anónimo. Navega home, sectores, zonas, historial, blog y "nosotros" (con contacto). |
| **Usuario registrado** | Guarda favoritos, comenta y edita su perfil. |
| **Miembro verificado** | Usuario con correo verificado. Además crea y edita sectores, zonas y líneas, y reporta contenido. |
| **Autor del blog** | Rol con `blog.escribir` (y opcionalmente `blog.editar-todos`). |
| **Moderador** | Rol con `moderacion.gestionar`. Atiende reportes, revierte cambios, envía a la papelera y restaura. |
| **Administrador** | Rol con algún permiso del panel. Gestiona usuarios, roles, catálogos, etiquetas, comentarios y actividad. El superusuario tiene todos los permisos. |
| **Servicios externos** | R2 (imágenes), SMTP (correo), OSM/MapTiler (mapas y geocodificación). |

### 4.3 Casos de Uso Clave

#### Caso de Uso: Explorar sectores
**Actor:** Visitante  
**Flujo Principal:**
1. En la home (`/`), un mapa de clústeres muestra todos los sectores, con su tipo de escalada y la cantidad de vías o boulders.
2. En `/spots` filtra por texto, tipo, acceso y región. Los resultados llegan por `fetch` sin recargar.
3. En `/spots/{id}` ve la descripción, cómo llegar (accesos + Google Maps), las zonas y los comentarios.
4. En `/spots/{spot}/zone/{zone}` ve las líneas ordenadas por dificultad, en su sistema de grados preferido si lo eligió.

#### Caso de Uso: Editar el catálogo en comunidad
**Actor:** Miembro verificado  
**Flujo Principal:**
1. Crea o edita un sector (`/spots/nuevo`, `/spots/{spot}/editar`): nombre, tipo, foto, accesos, descripción (Quill) y ubicación en un mapa Leaflet. La región sale de la geocodificación inversa de MapTiler.
2. Agrega zonas y, dentro de cada una, líneas con número, nombre y grado.
3. Cada guardado genera un registro en `activity_log` con los campos cambiados (`[antes, después]`).

#### Caso de Uso: Moderar un reporte
**Actor:** Moderador  
**Flujo Principal:**
1. Un miembro reporta un contenido o un cambio del historial (`POST /reportes/{type}/{id}`).
2. En `/moderacion/reportes`, el moderador ve los reportes agrupados por contenido.
3. Puede revertir el cambio, enviar el contenido a la papelera o cerrar el reporte como resuelto o descartado. Un reporte cerrado se puede reabrir.
4. Lo enviado a la papelera se restaura desde `/moderacion/papelera`.

### 4.4 Diagramas de Casos de Uso
```mermaid
flowchart LR
    V([Visitante])
    U([Usuario registrado])
    M([Miembro verificado])
    B([Autor del blog])
    Mo([Moderador])
    A([Administrador])

    subgraph Summithorns
        UC1[Explorar sectores, mapa y filtros]
        UC2[Ver zonas, líneas e historial]
        UC3[Leer blog]
        UC4[Contacto]
        UC5[Registrarse / iniciar sesión]
        UC6[Favoritos]
        UC7[Comentar y responder]
        UC8[Editar perfil y grados preferidos]
        UC9[Crear y editar sectores, zonas y líneas]
        UC10[Reportar]
        UC11[Escribir artículos]
        UC12[Atender reportes, revertir, papelera]
        UC13[Usuarios, roles, catálogos, etiquetas, comentarios]
    end

    V --> UC1 & UC2 & UC3 & UC4 & UC5
    U --> UC6 & UC7 & UC8
    U -.hereda.-> V
    M --> UC9 & UC10
    M -.hereda.-> U
    B --> UC11
    Mo --> UC12
    A --> UC13
```

---

## 5. Vista Lógica

### 5.1 Descripción General
El dominio se organiza en cinco grupos:
- **Catálogo de escalada:** Spot → Zone → Boulder/ClimbingRoute, más ClimbingType, GradeSystem y Grade.
- **Comunidad:** Activity, Report.
- **Contenido editorial:** Entry y EntryCategory (etiquetas).
- **Usuarios y social:** User, Profile, Role, Favorite, Comment.
- **Soporte transversal:** `app/Support`.

Los controladores orquestan modelos Eloquent, policies y mailables. La lógica compartida vive en `app/Support` (`ImageUploader`, `HtmlSanitizer`, `Permissions`) y en el trait `Auditable`.

### 5.2 Paquetes/Módulos Arquitectónicamente Significativos

#### Módulo: Sitio público (`PublicPageController`)
**Responsabilidades:**
- Home (3 últimos sectores, 2 últimos artículos, mapa de clústeres).
- Listado de sectores con filtros; detalle de sector y zona.
- Blog con filtro por etiqueta y artículo con relacionados.
- "Nosotros" con formulario de contacto.

**Interfaces:** rutas `public.*`. `/spots` y `/blog` responden JSON (`html` parcial) a peticiones AJAX.

#### Módulo: Comunidad (`Community\*`)
**Responsabilidades:**
- `SpotEditController`, `ZoneEditController`, `ClimbEditController`: crear, editar y enviar a la papelera.
- `ActivityController`: historial por sector, global y por usuario; reversión.
- `ReportController`: alta de reportes.
- `ModerationController`: bandeja de reportes, papelera y restauración.

**Interfaces:** rutas `spots.community.*`, `zones.community.*`, `climbs.community.*`, `activity.*`, `spots.history`, `profile.contributions*`, `reports.store`, `moderation.*`. Middleware `verified.member`, `moderator` y `throttle:community|reports`.

#### Módulo: Blog (`Blog\EntryController`)
**Responsabilidades:** escritura de artículos fuera del panel, etiquetas (se crean al vuelo y se sugieren por AJAX), "mis artículos".  
**Interfaces:** rutas `blog.*`. Autorización por `EntryPolicy` (`blog.escribir`, `blog.editar-todos`).

#### Módulo: Social (`LikeController`, `CommentController`)
**Responsabilidades:** alternar favoritos (JSON), crear comentarios y respuestas, borrar los propios (soft delete).  
**Interfaces:** `POST /spots/{id}/like`; rutas `comment.*` (middleware `auth`).

#### Módulo: Administración (`Admin\*`)
**Responsabilidades:**
- usuarios y su rol;
- roles y sus permisos;
- comentarios (papelera y restauración);
- etiquetas del blog (renombrar, fusionar);
- catálogos (tipos de escalada, sistemas de graduación, grados), con retiro y restauración;
- actividad global.

**Interfaces:** rutas `admin.*` bajo `/admin`, middleware `admin` + `permission:<clave>`. Layout `layouts/panel`.

#### Módulo: Autenticación y perfiles (controladores de Breeze adaptados + `ProfileController`)
**Responsabilidades:**
- Registro: crea `User` y `Profile` en una transacción.
- Login, verificación de email y reset de contraseña.
- Perfil público, editable en la misma página por su dueño.

**Interfaces:** `routes/auth.php`, rutas `profile.*`. Mailables `VerifyEmail` y `PasswordResetMail`, despachados con el job `SendMail`.

### 5.3 Diagramas de Clases
```mermaid
classDiagram
    class User {
        role_id
        username
        email
        is_verified
        route_grade_system_id
        boulder_grade_system_id
        hasPermission()
        hasPanelAccess()
        canModerate()
        canEditCommunity()
    }
    class Role {
        role
        permissionKeys()
    }
    class Profile {
        id = users.id
        first_name
        avatar
        bio
    }
    class Spot {
        name
        image
        bus/car/bike
        description
        region
        latitude/longitude
    }
    class Zone {
        name
        image
        details
    }
    class Boulder {
        line
        name
        grade_id
    }
    class ClimbingRoute {
        line
        name
        grade_id
    }
    class ClimbingType {
        name
    }
    class GradeSystem {
        name
        discipline
    }
    class Grade {
        name
        difficulty
        equivalentIn()
    }
    class Activity {
        event
        changes
        visibility
        revert()
    }
    class Report {
        reason
        status
    }
    class Entry {
        title
        image
        description
    }
    class EntryCategory {
        category_name
        slug
    }
    class Comment {
        comment
        parent_id
        commentable
    }
    class Favorite

    Role "1" -- "*" User
    User "1" -- "1" Profile
    User "1" -- "*" Entry : escribe
    User "1" -- "*" Favorite
    Spot "1" -- "*" Favorite
    ClimbingType "1" -- "*" Spot
    Spot "1" -- "*" Zone
    Zone "1" -- "*" Boulder
    Zone "1" -- "*" ClimbingRoute
    GradeSystem "1" -- "*" Grade
    Grade "1" -- "*" Boulder
    Grade "1" -- "*" ClimbingRoute
    Entry "*" -- "*" EntryCategory : etiquetas
    Comment "*" --> "1" Spot : commentable
    Comment "*" --> "1" Entry : commentable
    Comment "1" -- "*" Comment : replies
    Activity "*" --> "1" Spot : subject / spot_id
    Report "*" --> "1" Spot : reportable
```

`Activity` y `Report` son polimórficos: apuntan a sectores, zonas, líneas (y, en `Report`, también a comentarios, artículos y registros de actividad).

### 5.4 Patrones de Diseño Utilizados
| Patrón | Ubicación | Propósito |
|--------|-----------|-----------|
| MVC | Toda la app | Separar modelos Eloquent, controladores y vistas Blade. |
| Active Record | `app/Models/*` (Eloquent) | Persistencia y relaciones. |
| Rutas anidadas | `/spots/{spot}/zone/{zone}/vias/{climb}` | Reflejar la jerarquía Sector → Zona → Línea con route model binding. |
| Policies | `app/Policies/*` | Autorización por modelo (`CommunityContentPolicy` base para el catálogo). |
| RBAC por configuración | `config/permissions.php` + `permission_role` | Permisos agrupados; el superusuario los tiene todos. |
| Audit log | Trait `Auditable` → `activity_log` | Historial público y reversión de cambios. |
| Soft deletes | Catálogo, comentarios, grados, tipos | Papelera restaurable. |
| Relación polimórfica | `Comment::commentable`, `Activity::subject`, `Report::reportable` | Un solo mecanismo para varios tipos. Alias cortos con *morph map*. Ver [ADR-002](../adr/ADR-002-comentarios-polimorficos.md). |
| Adjacency list | `comments.parent_id` | Respuestas a comentarios. |
| Mutators de saneo | `Spot::description`, `Zone::details`, `Entry::description` | Todo HTML enriquecido pasa por `HtmlSanitizer` al asignarse. |
| Middleware | `admin`, `permission`, `moderator`, `verified.member`, `previousUrl` | Control de acceso por sección. |
| Job en cola | `App\Jobs\SendMail` | Envío de correo asíncrono. |

---

## 6. Vista de Procesos

### 6.1 Descripción General
El procesamiento es mayormente síncrono (request/response de PHP). Hay dos mecanismos asíncronos:
- **peticiones `fetch`** desde el navegador: favoritos, filtros, borrado de comentarios, sugerencia de etiquetas, edición de perfil;
- la **cola `database`** para el envío de correos, que requiere un worker (`php artisan queue:work`).

### 6.2 Procesos Principales

#### Proceso: Ciclo request/response web
**Descripción:** cada petición pasa por el middleware de Laravel (sesión, CSRF, `auth`, permisos), un controlador, la policy correspondiente y una vista Blade o respuesta JSON.  
**Hilos:** un proceso PHP-FPM por petición (gestionado por el hosting).  
**Comunicación:** HTTP; sesión almacenada en la tabla `sessions`.

#### Proceso: Auditoría de cambios
**Descripción:** al crear, actualizar, enviar a la papelera o restaurar un modelo `Auditable`, se escribe un registro en `activity_log`. Guarda el autor, el sector, el evento y los campos cambiados como `[antes, después]`. `Activity::revert()` aplica los valores anteriores y registra un evento `reverted`.  
**Hilos:** síncrono, dentro del request.

#### Proceso: Worker de cola
**Descripción:** consume la tabla `jobs` y ejecuta `SendMail` (contacto, verificación de email, reset de contraseña).  
**Hilos:** un proceso `queue:work`. El deploy ejecuta `queue:restart` para que tome el código nuevo.  
**Comunicación:** tabla `jobs` en MySQL; SMTP hacia el servidor de correo.  
<!-- TODO: completar cómo se ejecuta el worker en DOM Cloud (cron, supervisor, queue:work --stop-when-empty, etc.) -->

#### Proceso: Subida de imágenes
**Descripción:** en el mismo request, `ImageUploader::store()` lee la imagen con Intervention Image, la recorta a 800×600 (`cover`), la codifica a JPG de calidad 82 con nombre `Str::random(40)` y la sube al disco `s3` (R2).  
**Hilos:** síncrono, dentro del request.  
**Comunicación:** API S3 hacia Cloudflare R2.

### 6.3 Diagramas de Secuencia

**Favorito (AJAX):**
```mermaid
sequenceDiagram
    actor U as Usuario
    participant JS as app.js
    participant L as LikeController
    participant DB as MySQL (favorites)
    U->>JS: click en .like-icon
    JS->>L: POST /spots/{id}/like {action: like|unlike} + X-CSRF-TOKEN
    alt no autenticado
        L-->>JS: 403 {error: "User not logged in"}
    else like
        L->>DB: insert favorites(user_id, spot_id)
        L-->>JS: 200 {status: "liked"}
    else unlike
        L->>DB: delete favorite
        L-->>JS: 200 {status: "unliked"}
    end
    JS->>U: alterna el estado del ícono
```

**Registro de usuario:**
```mermaid
sequenceDiagram
    actor U as Visitante
    participant R as RegisteredUserController
    participant DB as MySQL
    participant Q as Cola (jobs)
    participant W as queue:work
    participant M as SMTP
    U->>R: POST /register
    R->>DB: BEGIN; insert users; insert profiles (id = user.id)
    R->>Q: dispatch SendMail(VerifyEmail)
    R->>DB: COMMIT
    R-->>U: 302 → /verify-email
    W->>Q: toma job
    W->>M: envía correo de verificación
    U->>R: GET /verify-email/{id}/{hash} (firmado)
    R->>DB: email_verified_at, is_verified = 1 (+ evento Verified)
```

**Edición comunitaria de una zona:**
```mermaid
sequenceDiagram
    actor M as Miembro verificado
    participant MW as verified.member + throttle:community
    participant Z as ZoneEditController@update
    participant P as ZonePolicy
    participant I as ImageUploader
    participant S3 as Cloudflare R2
    participant DB as MySQL
    M->>MW: PUT /spots/{spot}/zone/{zone}/editar
    MW->>Z: correo verificado, dentro del límite
    Z->>P: authorize('update')
    Z->>Z: validate(name, image ≤5MB, details)
    opt nueva foto
        Z->>I: store(foto, ZONES)
        I->>S3: put images/spots/zones/{random}.jpg
    end
    Z->>DB: update zones (details pasa por HtmlSanitizer)
    Note over Z,DB: Auditable escribe activity_log con [antes, después]
    Z-->>M: 302 → public.zone + toast
```

---

## 7. Vista de Despliegue

### 7.1 Descripción General
> **Nota (2026-11-17):** se quitó `.github/workflows/deploy.yml`. Con la versión 2.0 el proyecto deja DOM Cloud y un push a `main` ya no despliega nada. Lo que sigue describe el esquema anterior hasta que se documente el host nuevo, cuyo deploy debe incluir `npm ci && npm run build`.

La aplicación corre en un hosting PHP compartido en **DOM Cloud**. Un push a `main`/`master` dispara el workflow `.github/workflows/deploy.yml`, que llama al webhook de DOM Cloud. Este ejecuta en el servidor `git pull`, `composer install --no-dev`, `migrate --force`, `optimize` y `queue:restart`. Las imágenes se sirven desde Cloudflare R2; los mapas consumen servicios públicos desde el navegador.

### 7.2 Nodos de Despliegue

#### Nodo: Servidor web (DOM Cloud)
**Tipo:** Hosting PHP compartido  
**Configuración:** PHP ^8.2, servidor web del hosting, MySQL. <!-- TODO: completar versión exacta de PHP/MySQL y servidor web -->  
**Componentes:** aplicación Laravel, assets compilados por Vite (`public/build`), worker de cola.

#### Nodo: Cloudflare R2
**Tipo:** Almacenamiento de objetos S3-compatible  
**Configuración:** variables `AWS_*` (`AWS_ENDPOINT`, `AWS_BUCKET`, `AWS_URL`, `AWS_DEFAULT_REGION=auto`).  
**Componentes:** prefijos `images/spots/`, `images/spots/zones/`, `images/blog/`, `images/profiles/avatars/` e `images/base/favicon/`.

#### Nodo: Navegador del usuario
**Tipo:** Cliente  
**Componentes:**
- HTML Blade y `app.js`/`app.css` (Vite).
- Por CDN: Leaflet 1.9.4 y markercluster 1.5.3 (mapas), Quill 2.0.3 (formularios con texto enriquecido) y Material Symbols (Google Fonts).
- Tiles de OpenStreetMap y geocodificación inversa de MapTiler (solo en el formulario de sectores).

#### Nodo: GitHub
**Tipo:** Repositorio + CI  
**Componentes:** workflow "Sync on DOM Cloud" (`distributhor/workflow-webhook@v2`) con los secrets `WEBHOOK_SECRET` y `WEBHOOK_AUTH`.

### 7.3 Ambientes

| Ambiente | Propósito | Configuración |
|----------|-----------|---------------|
| **Desarrollo** | Desarrollo local | `php artisan serve` + `npm run dev` + `queue:work`, MySQL local, `MAIL_MAILER=log`. Subir imágenes requiere credenciales de R2: `ImageUploader` siempre usa el disco `s3`. |
| **Testing** | Tests automatizados | Pest con SQLite en memoria (forzado en `phpunit.xml`) y `Storage::fake('s3')`. |
| **Producción** | Sitio público | DOM Cloud, MySQL del hosting, SMTP, R2. <!-- TODO: completar URL de producción --> |

### 7.4 Diagrama de Despliegue
```mermaid
flowchart LR
    Dev[Desarrollador] -- git push main --> GH[GitHub]
    GH -- "deploy.yml (webhook)" --> DC

    subgraph DC[DOM Cloud]
        App[Laravel 12 / PHP 8.2+]
        Q[queue:work]
        DB[(MySQL)]
        App <--> DB
        Q <--> DB
    end

    Browser[Navegador] -- HTTPS --> App
    App -- S3 API --> R2[(Cloudflare R2)]
    Browser -- imágenes --> R2
    Q -- SMTP --> Mail[Servidor de correo]
    Browser -- tiles --> OSM[OpenStreetMap]
    Browser -- geocoding --> GEO[MapTiler]
    Browser -- libs --> CDN[CDNs: unpkg, jsDelivr, Google Fonts]
```

---

## 8. Vista de Implementación

### 8.1 Descripción General
Estructura estándar de Laravel 12. Los estilos se escriben en SCSS (`resources/scss`, organizados en `base/` y `layout/`) con tokens de tema claro/oscuro en `base/_theme.scss` (ver la [Guía de estilos](../GUIA_ESTILOS.md)). Se compilan con Vite junto a `resources/js/app.js`.

### 8.2 Capas

| Capa | Propósito | Tecnologías |
|------|-----------|-------------|
| **Presentación** | Vistas, estilos e interacción en el navegador | Blade (`layouts/app`, `layouts/panel`, componentes anónimos en `components/`), SCSS, JS vanilla, Leaflet, Quill |
| **Negocio** | Ruteo, validación, autorización y orquestación | Controladores, middleware, policies, `app/Support`, jobs, mailables |
| **Datos** | Persistencia y archivos | Eloquent (con `Auditable` y soft deletes), MySQL, migraciones/seeders, Flysystem S3 (R2) |

### 8.3 Componentes

#### Componente: Controladores públicos y sociales
**Capa:** Negocio  
**Responsabilidades:** páginas públicas, favoritos, comentarios, perfiles.  
**Interfaces:** rutas `public.*`, `spots.like`, `comment.*`, `profile.*`.

#### Componente: Controladores de comunidad y moderación (`Community\*`)
**Capa:** Negocio  
**Responsabilidades:** edición del catálogo, historial, reversión, reportes, papelera.  
**Dependencias:** modelos `Auditable`, `ImageUploader`, policies.

#### Componente: Controladores de blog y administración (`Blog\*`, `Admin\*`)
**Capa:** Negocio  
**Responsabilidades:** artículos y etiquetas; usuarios, roles, catálogos, comentarios y actividad.  
**Dependencias:** `Permissions`, policies, `ImageUploader`.

#### Componente: Soporte (`app/Support`, `app/Models/Concerns`)
**Capa:** Negocio  
**Responsabilidades:**
- `ImageUploader`: recorte y subida a R2.
- `HtmlSanitizer`: lista blanca del HTML de Quill.
- `Permissions`: catálogo de permisos y claves del panel.
- `Auditable`: registro de actividad.

#### Componente: Correo (`app/Mail`, `app/Jobs/SendMail`)
**Capa:** Negocio  
**Responsabilidades:** correos de contacto, verificación y reset de contraseña.  
**Dependencias:** cola `database`, configuración `MAIL_*`. `MAIL_ALWAYS_TO` (opcional, nunca en producción) redirige todos los correos a una dirección de pruebas.  
**Interfaces:** `SendMail::dispatch($mailable, $recipient)`.

#### Componente: Front (`resources/js/app.js`, `resources/scss`)
**Capa:** Presentación  
**Responsabilidades:**
- favoritos y filtros por `fetch`;
- tema claro/oscuro;
- avisos (`toast()` → `partials/toasts`);
- diálogos de confirmación y de reporte;
- editor Quill (`initRichText`) y selector de ubicación en el mapa.

**Dependencias:** meta `csrf-token` del layout; Leaflet y Quill por CDN.

### 8.4 Diagrama de Componentes
```mermaid
flowchart TB
    subgraph Presentación
        Blade[Vistas Blade + componentes]
        JS[app.js + Leaflet/Quill CDN]
        SCSS[SCSS → Vite]
    end
    subgraph Negocio
        MW[Middleware: auth, verified.member, admin, permission, moderator]
        Pol[Policies]
        PC[PublicPageController]
        SC[Like / Comment / Profile]
        CC[Community: edición, historial, reportes, moderación]
        BC[Blog]
        AC[Admin]
        Sup[Support: ImageUploader, HtmlSanitizer, Permissions]
        Job[SendMail + Mailables]
    end
    subgraph Datos
        EL[Modelos Eloquent + Auditable]
        DB[(MySQL)]
        FS[Disco s3 → R2]
    end
    JS -- fetch --> PC & SC
    Blade --> PC & CC & BC & AC
    MW --> SC & CC & BC & AC
    CC & BC & AC --> Pol
    PC & SC & CC & BC & AC --> EL
    CC & BC --> Sup
    Sup --> FS
    PC --> Job
    EL --> DB
    Job --> DB
```

---

## 9. Vista de Datos

### 9.1 Descripción General
Base de datos relacional MySQL gestionada con migraciones de Laravel (`database/migrations`). Además de las tablas de dominio existen las de infraestructura de Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` y `password_reset_tokens`. Las imágenes no se guardan en la BD: solo su nombre de archivo, y el contenido va a R2.

### 9.2 Modelo de Datos Principal

#### Entidad: Spot (`spots`)
**Propósito:** sector de escalada.  
**Atributos Clave:** `name`, `image`, `bus`, `car`, `bike`, `description`, `region`, `latitude (10,8)`, `longitude (11,8)`, `climbing_type_id`, `user_id`, `deleted_at`.  
**Relaciones:** pertenece a `ClimbingType` y `User`; tiene muchas `Zone`, `Favorite`, `Comment` (morph) y `Activity`.

#### Entidad: Zone (`zones`)
**Propósito:** zona dentro de un sector.  
**Atributos Clave:** `spot_id`, `name`, `image`, `details`, `deleted_at`.

#### Entidad: Boulder / ClimbingRoute (`boulders`, `climbing_routes`)
**Propósito:** líneas de escalada en bloque / deportiva.  
**Atributos Clave:** `zone_id`, `line`, `name`, `grade_id` (nullable: proyecto), `setter_id`, `deleted_at`.  
**Relaciones:** pertenecen a `Zone` y a `Grade`.

#### Entidad: GradeSystem / Grade (`grade_systems`, `grades`)
**Propósito:** catálogo único de grados (reemplazó a `boulder_grades` y `route_grades` en la migración `unify_grades`).  
**Atributos Clave:** `grade_systems.name` (único), `discipline` (`boulder` \| `route`); `grades.name` (único por sistema), `difficulty` (escala común para ordenar, filtrar por rango y convertir con `Grade::equivalentIn()`), `deleted_at` (grado retirado).  
**Siembra:** `GradeSeeder` (V-scale, Fontainebleau, YDS, Francés), idempotente.

#### Entidad: User / Profile / Role (`users`, `profiles`, `roles`, `permission_role`)
**Propósito:** cuentas, roles, permisos y datos públicos del escalador.  
**Atributos Clave:**
- `users`: `role_id` (por defecto 3, usuario), `username` y `email` (únicos), `is_verified`, `route_grade_system_id` y `boulder_grade_system_id` (sistema preferido).
- `profiles`: `id` = `users.id` (1:1 por PK compartida), `first_name`, `avatar`, `bio`, redes sociales.
- `permission_role`: `(role_id, permission)`, con la clave del catálogo de `config/permissions.php`.

#### Entidad: Activity (`activity_log`)
**Propósito:** historial de cambios del catálogo y del panel.  
**Atributos Clave:** `user_id`, `subject_type`/`subject_id` (alias), `spot_id`, `event`, `changes` (JSON `campo => [antes, después]`), `visibility` (`public` \| `admin`).

#### Entidad: Report (`reports`)
**Propósito:** reportes de la comunidad.  
**Atributos Clave:** `user_id`, `reportable_type`/`reportable_id`, `reason`, `details`, `status` (`pendiente`, `resuelto`, `descartado`), `resolution_note`, `resolved_by`, `resolved_at`.

#### Entidad: Comment (`comments`)
**Propósito:** comentarios y respuestas.  
**Atributos Clave:** `user_id`, `comment`, `commentable_type` (alias `spot`/`entry`), `commentable_id`, `parent_id` (cascade), `deleted_at`, `deleted_by`.

#### Entidad: Entry / EntryCategory (`entries`, `entry_categories`, `entry_entry_category`)
**Propósito:** blog.  
**Atributos Clave:** `title`, `image`, `description` (HTML saneado), `user_id`. Las etiquetas son `entry_categories` (`category_name` en minúsculas, `slug` único), relacionadas muchos a muchos con los artículos.

#### Tablas creadas sin uso actual
`climbing_styles`, `climbing_logs` (bitácora de ascensos), `followers` y `following` existen en el esquema, pero no tienen modelo ni funcionalidad activa. La UI de seguidores está comentada desde el commit `ba1127a`.

### 9.3 Diagrama Entidad-Relación
```mermaid
erDiagram
    roles ||--o{ users : role_id
    roles ||--o{ permission_role : role_id
    users ||--|| profiles : "id = id"
    users ||--o{ spots : user_id
    users ||--o{ entries : user_id
    users ||--o{ favorites : user_id
    users ||--o{ comments : user_id
    users ||--o{ activity_log : user_id
    users ||--o{ reports : user_id
    grade_systems ||--o{ users : "preferido"
    climbing_types ||--o{ spots : climbing_type_id
    spots ||--o{ zones : spot_id
    spots ||--o{ favorites : spot_id
    spots ||--o{ activity_log : spot_id
    zones ||--o{ boulders : zone_id
    zones ||--o{ climbing_routes : zone_id
    grade_systems ||--o{ grades : grade_system_id
    grades ||--o{ boulders : grade_id
    grades ||--o{ climbing_routes : grade_id
    entries ||--o{ entry_entry_category : entry_id
    entry_categories ||--o{ entry_entry_category : entry_category_id
    comments ||--o{ comments : parent_id

    grades {
        bigint id PK
        bigint grade_system_id FK
        string name
        int difficulty
        datetime deleted_at
    }
    activity_log {
        bigint id PK
        bigint user_id FK
        string subject_type
        bigint subject_id
        bigint spot_id FK
        string event
        json changes
        string visibility
    }
    comments {
        bigint id PK
        bigint parent_id FK
        bigint user_id FK
        string commentable_type
        bigint commentable_id
        text comment
        datetime deleted_at
    }
```

### 9.4 Estrategia de Datos
- **Almacenamiento:** MySQL para datos estructurados; Cloudflare R2 para imágenes (`Str::random(40).jpg`, 800×600). Las imágenes estáticas del sitio están en `public/images/base`.
- **Borrado:** soft delete en el catálogo, los comentarios, los grados y los tipos de escalada. Nada se borra definitivamente desde la interfaz de moderación.
- **Imágenes reemplazadas:**
  - En sectores y zonas no se borran, para que revertir un cambio recupere la foto anterior. <!-- TODO: decidir si limpiarlas al vaciar la papelera -->
  - En artículos y avatares sí se borra la anterior.
- **Saneo:** la migración `2026_11_16_000000_sanitize_existing_rich_text` pasó por `HtmlSanitizer` el HTML guardado antes de los mutators.
- **Backup:** <!-- TODO: completar (¿backups automáticos de DOM Cloud? ¿dump periódico?) --> Respaldar antes de desplegar migraciones de datos (por ejemplo, `unify_grades`).

---

## 10. Calidad

### 10.1 Atributos de Calidad

#### Rendimiento
**Requisitos:** tiempos de respuesta aceptables para un sitio de contenido con tráfico bajo.  
**Estrategias:**
- eager loading en las vistas públicas;
- paginación (6 sectores y 6 artículos por página; listados del panel);
- filtros que devuelven solo el HTML de los resultados;
- imágenes pre-redimensionadas y servidas desde R2;
- correos en cola;
- `php artisan optimize` en cada deploy.

**Métricas:** <!-- TODO: completar (no hay monitoreo configurado) -->

#### Seguridad
**Requisitos:** proteger el panel, la moderación y la integridad del catálogo comunitario.  
**Estrategias:**
- **Sesión y CSRF:** CSRF incluido en `fetch` vía la meta `csrf-token`.
- **Verificación de email:** URL firmada con `throttle:6,1`. Es requisito para editar y reportar.
- **Permisos y autorización:** permisos por sección y policies por modelo.
- **Contenido:** `HtmlSanitizer` sobre todo HTML mostrado con `{!! !!}`; validación de imágenes (tipo y tamaño).
- **Abuso y recuperación:** límites `community` (30/h) y `reports` (10/h); el reset de contraseña respeta el límite del broker. Toda edición es reversible.
- **Correo:** la redirección (`MAIL_ALWAYS_TO`) solo actúa si se configura y nunca en producción.

**Riesgos conocidos:**
- La API key de MapTiler se expone en el navegador (se usa desde JS), así que debe restringirse por dominio en MapTiler.
- `POST /spots/{id}/like` no usa el middleware `auth`; valida la sesión dentro del controlador (devuelve 403 JSON).

**Métricas:** <!-- TODO: completar -->

#### Escalabilidad
**Requisitos:** no críticos.  
**Estrategias:** mantener los archivos fuera del servidor (R2) y el estado en MySQL facilita mover la app a otro hosting.  
**Métricas:** no aplica.

### 10.2 Análisis de Arquitectura
El monolito con SSR cubre bien las necesidades actuales: pocas piezas, un solo despliegue y hosting barato. Los puntos a vigilar son:
- **Dependencias por CDN** sin versión empaquetada (Leaflet, Quill): si un CDN falla, fallan el mapa y los editores.
- **Cola `database`:** depende de que haya un worker activo en producción.
- **Assets en el deploy:** `public/build` está en `.gitignore` y el deploy no corre `npm run build`. Hay que compilarlos en el servidor o subirlos.
- **Fotos huérfanas en R2:** las de sectores y zonas reemplazadas no se limpian.
- **Cobertura de tests:** suite Pest de Feature tests sobre admin, blog, comunidad, grados, moderación, reportes, auth y perfil. No hay tests E2E.

---

## Apéndices

### A. Glosario
| Término | Definición |
|---------|------------|
| Boulder | Escalada en bloques de baja altura, sin cuerda, con colchonetas (crash pads). |
| Vía deportiva | Escalada con cuerda y protecciones fijas (chapas). |
| Grado | Dificultad de una línea, dentro de un sistema de graduación (`grades`, `grade_systems`). |
| Proyecto | Línea sin grado (`grade_id = null`). |
| Abridor (setter) | Persona que abrió la línea; campo `setter_id`. |
| Sector / Zona | Lugar de escalada / parte del lugar que agrupa líneas. |

### B. Referencias
- [`docs/templates/PLANTILLA_DEVELOPER_GUIDE.md`](PLANTILLA_DEVELOPER_GUIDE.md): guía de desarrollo.
- [`docs/templates/PLANTILLA_API_REFERENCE.md`](PLANTILLA_API_REFERENCE.md): referencia de rutas HTTP.
- [`docs/templates/PLANTILLA_USER_GUIDE.md`](PLANTILLA_USER_GUIDE.md): manual de usuario.
- [`docs/GUIA_ESTILOS.md`](../GUIA_ESTILOS.md): guía de estilos.

### C. Decisiones de Arquitectura
- [ADR-001: Monolito Laravel con Blade](../adr/ADR-001-monolito-laravel-blade.md)
- [ADR-002: Comentarios polimórficos con respuestas](../adr/ADR-002-comentarios-polimorficos.md)
- [ADR-003: DataTables server-side con Yajra](../adr/ADR-003-datatables-server-side-yajra.md) (**reemplazado**)
- [ADR-004: Imágenes procesadas con Intervention y almacenadas en R2](../adr/ADR-004-almacenamiento-imagenes-r2.md)
- [ADR-005: Mapa con Leaflet + markercluster](../adr/ADR-005-mapa-leaflet-markercluster.md)

---

## Control de Versiones

| Versión | Fecha | Autor | Cambios |
|---------|-------|-------|---------|
| 1.0.0 | 05/10/2026 | Esteban | Versión inicial basada en el estado del código en `af47c9c` |
| 1.1.0 | 16/11/2026 | Esteban | Laravel 12, roles y permisos, edición comunitaria con auditoría, reportes y moderación, blog con etiquetas fuera del panel, grados unificados, `ImageUploader`/`HtmlSanitizer`, sin DataTables ni panel CRUD viejo |

# Guía de Desarrollador - Summithorns

**Basado en:** ISO/IEC/IEEE 26515:2018 - Systems and software engineering  
**Versión:** 1.1.0  
**Fecha:** 16/11/2026  
**Audiencia:** Desarrolladores del proyecto

---

## Tabla de Contenidos

1. [Introducción](#1-introducción)
2. [Configuración del Entorno](#2-configuración-del-entorno)
3. [Estructura del Proyecto](#3-estructura-del-proyecto)
4. [Desarrollo](#4-desarrollo)
5. [Testing](#5-testing)
6. [Deployment](#6-deployment)
7. [Workflows y Procesos](#7-workflows-y-procesos)
8. [Troubleshooting](#8-troubleshooting)
9. [Recursos](#9-recursos)

---

## 1. Introducción

### 1.1 Propósito
Esta guía reúne lo necesario para configurar, desarrollar, probar y desplegar **Summithorns**, un monolito Laravel 12 con vistas Blade para catalogar sectores de escalada. Para el panorama de arquitectura, ver [PLANTILLA_ARCHITECTURE.md](PLANTILLA_ARCHITECTURE.md). Para el estilo visual, ver la [Guía de estilos](../GUIA_ESTILOS.md).

### 1.2 Audiencia
- Desarrolladores full-stack PHP/Laravel que trabajen en el proyecto.
- Quien opere el despliegue en DOM Cloud.

### 1.3 Prerrequisitos
**Conocimientos:**
- PHP 8.2 y Laravel 12 (Eloquent, Blade, rutas, middleware, policies, colas): nivel intermedio.
- SCSS y JavaScript vanilla: nivel básico.
- MySQL: nivel básico.

**Herramientas:**
- Sistema operativo: Linux, macOS o Windows (WSL recomendado).
- IDE recomendado: VS Code o PhpStorm. <!-- TODO: completar si hay preferencia -->
- Control de versiones: Git.

---

## 2. Configuración del Entorno

> Resumen rápido para levantar el proyecto: ver el [README](../../README.md). Esta sección da el detalle.

### 2.1 Herramientas Requeridas

| Herramienta | Versión | Propósito | Link de Descarga |
|-------------|---------|-----------|------------------|
| PHP | ^8.2 (extensiones `gd`, `pdo_mysql`, `mbstring`, `xml`, `fileinfo`, `curl`, `zip`) | Runtime de Laravel e Intervention Image | https://www.php.net/downloads |
| Composer | 2.x | Dependencias PHP | https://getcomposer.org/download/ |
| Node.js + npm | LTS (≥ 18, requerido por Vite 5) | Compilar SCSS/JS con Vite | https://nodejs.org/ |
| MySQL | 8.x (o MariaDB compatible) | Base de datos | https://dev.mysql.com/downloads/ |
| Git | 2.x | Control de versiones | https://git-scm.com/ |

### 2.2 Instalación Paso a Paso

#### Paso 1: PHP y Composer
```bash
# Ejemplo en Fedora
sudo dnf install php php-cli php-gd php-mysqlnd php-mbstring php-xml php-zip composer

# Verificación
php -v          # debe ser 8.2 o superior
php -m | grep -E 'gd|pdo_mysql|mbstring'
composer -V
```

#### Paso 2: MySQL
```bash
sudo dnf install mysql-server
sudo systemctl enable --now mysqld

# Crear la base de datos local
mysql -u root -p -e "CREATE DATABASE summithorns CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

#### Paso 3: Node.js
```bash
sudo dnf install nodejs npm
node -v && npm -v
```

### 2.3 Configuración del Proyecto

#### Clonar el Repositorio
```bash
git clone https://github.com/Ossarce/Summithorns_Laravel.git
cd Summithorns_Laravel
```

#### Instalar Dependencias
```bash
# Backend
composer install

# Frontend
npm install
```

#### Variables de Entorno
```bash
cp .env.example .env
php artisan key:generate
```

Variables relevantes de `.env`:

```env
APP_NAME=Summithorns
APP_URL=http://localhost:8000
APP_LOCALE=es

# Base de datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=summithorns
DB_USERNAME=root
DB_PASSWORD=

# Sesión, caché y cola usan la base de datos
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Correo: "log" lo escribe en storage/logs/laravel.log; para enviar de verdad usar SMTP (ej. Brevo)
MAIL_MAILER=log
# Opcional: redirige TODOS los correos a esta dirección (para probar con SMTP real). Vacía: no redirige. En producción se ignora
MAIL_ALWAYS_TO=

# Cloudflare R2 (S3-compatible). Las imágenes siempre usan el disco 's3'
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=auto
AWS_BUCKET=
AWS_ENDPOINT=https://<account_id>.r2.cloudflarestorage.com
AWS_URL=https://pub-<hash>.r2.dev     # URL pública; la usa Storage::disk('s3')->url()
AWS_USE_PATH_STYLE_ENDPOINT=false

# MapTiler: geocodificación inversa (región) en los formularios de sectores
MAPTILE_API_KEY=
```

> Sin `AWS_URL` las imágenes se suben pero sus URLs salen rotas: `Storage::disk('s3')->url()` la usa para armarlas.

#### Migrar y poblar la base de datos
```bash
php artisan migrate --seed
```
`DatabaseSeeder` llama a:
- **`RoleSeeder`:** roles con ids fijos `superusuario` (1), `moderador` (2) y `usuario` (3, valor por defecto de `users.role_id`). Son las constantes `User::ROLE_SUPERUSER`, `ROLE_MODERATOR` y `ROLE_USER`.
- **`UserSeeder`:** un superusuario de prueba, **`summithorns@example.com` / `password`**, con la cuenta ya verificada.
- **`GradeSeeder`:** sistemas de graduación base con sus grados (V-scale y Fontainebleau para boulder; YDS y Francés para vías). Es idempotente: solo agrega lo que falte.

Los permisos de cada rol no se siembran: se asignan desde **Administración → Roles** (`/admin/roles`). El superusuario tiene todos los permisos sin necesidad de asignarlos.

### 2.4 Verificación de Instalación

```bash
# Backend
php artisan about                     # resumen de entorno, drivers y versiones
php artisan route:list --except-vendor   # deben listarse public.*, spots.community.*, blog.*, moderation.*, admin.*

# Frontend
npm run build                         # debe generar public/build sin errores

# Base de datos
php artisan migrate:status            # todas las migraciones en "Ran"
```

---

## 3. Estructura del Proyecto

### 3.1 Organización de Carpetas

```
Summithorns_Laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # PublicPage (páginas públicas), Comment, Like, Profile
│   │   │   ├── Admin/        # Panel: usuarios, roles, comentarios, catálogos (tipos, grados, sistemas), actividad
│   │   │   ├── Blog/         # Escritura de artículos (fuera del panel, permiso blog.*)
│   │   │   ├── Community/    # Edición comunitaria de sectores/zonas/vías, reportes, moderación, historial
│   │   │   └── Auth/         # Controladores de Breeze adaptados (envío de mails vía SendMail)
│   │   ├── Middleware/       # admin, permission:<clave>, moderator, verified.member, previousUrl
│   │   └── Requests/         # LoginRequest (rate limiting), ProfileUpdateRequest
│   ├── Jobs/SendMail.php     # Envío de correo en cola
│   ├── Mail/                 # ContactMailable, PasswordResetMail, VerifyEmail
│   ├── Models/               # Spot, Zone, Boulder, ClimbingRoute, Grade, GradeSystem, Entry, Comment,
│   │   │                     # Report, Activity, Role, RolePermission, User, Profile…
│   │   └── Concerns/         # Auditable (registra cambios en activity_log)
│   ├── Policies/             # Spot, Zone, Boulder, ClimbingRoute, Comment, Entry, CommunityContent
│   ├── Support/              # ImageUploader, HtmlSanitizer, Permissions
│   └── helpers.php           # toast()
├── bootstrap/app.php         # Registro de alias de middleware
├── config/
│   ├── permissions.php       # Catálogo de permisos por grupo (Panel, Blog, Moderación)
│   ├── grades.php            # Configuración de grados
│   └── filesystems.php       # Disco s3 → R2
├── database/
│   ├── migrations/
│   └── seeders/              # RoleSeeder, UserSeeder, GradeSeeder
├── docs/                     # Documentación, ADRs, diagramas y guía de estilos
├── resources/
│   ├── js/app.js             # Likes AJAX, Quill, diálogos de confirmación
│   ├── scss/                 # app.scss + base/ (theme, variables, mixins) + layout/ (una hoja por sección)
│   └── views/
│       ├── public/           # home, spots, spot, zone, blog, entry, us
│       ├── community/        # Formularios de sector/zona/vía, historial y moderación
│       ├── blog/             # Formulario y "mis artículos"
│       ├── admin/            # Panel: users, roles, comments, tags, climbing_types, grades, grade_systems, activity
│       ├── components/       # Blade components anónimos: field, form-card, grade, pagination…
│       ├── partials/         # comments, toasts, confirm-dialog, report-dialog, user-menu
│       ├── auth/, profile/, emails/, errors/404
│       └── layouts/          # app (todo el sitio) y panel (/admin, sobre app)
├── routes/
│   ├── web.php               # Rutas públicas, comunidad, blog, moderación, perfil, admin
│   └── auth.php              # Rutas de autenticación (Breeze)
├── tests/                    # Pest: Feature (admin, blog, comunidad, grados, moderación, reportes, auth, perfil)
└── .github/workflows/deploy.yml   # Despliegue a DOM Cloud
```

### 3.2 Roles y permisos

- Los **roles** viven en la tabla `roles` y los **permisos** de cada rol en `permission_role`. El catálogo de permisos está en `config/permissions.php`, agrupado así:
  - **Panel de administración:** `usuarios.gestionar`, `roles.gestionar`, `comentarios.gestionar`, `etiquetas-blog.gestionar`, `catalogos.gestionar`, `actividad.ver`. Cualquiera de ellos da acceso a `/admin` (`User::hasPanelAccess()`).
  - **Blog:** `blog.escribir`, `blog.editar-todos`. Están fuera del panel, así puede existir un rol "blogger" sin acceso a `/admin`.
  - **Moderación:** `moderacion.gestionar`, que da acceso a `/moderacion`.
- `User::hasPermission($clave)` siempre devuelve `true` para el superusuario.
- Los **sectores, zonas y vías** no se gestionan en `/admin`. Los edita la comunidad: cualquier usuario con correo verificado (`verified.member`). Cada cambio queda auditado en `activity_log` y el equipo de moderación puede revertirlo.

**Middleware (alias en `bootstrap/app.php`):**

| Alias | Uso |
|-------|-----|
| `admin` | Tener algún permiso de panel |
| `permission:<clave>` | Tener un permiso concreto (ej. `permission:roles.gestionar`) |
| `moderator` | Tener `moderacion.gestionar` |
| `verified.member` | Correo verificado (o ser del equipo de moderación). Necesario para editar contenido comunitario |
| `previousUrl` | Guarda la URL para volver después del login |

### 3.3 Convenciones de Nomenclatura

**Archivos y clases:**
- Controladores: `PascalCase` + `Controller` (`ClimbingRouteController`). Se agrupan por área en `Admin/`, `Blog/` y `Community/`.
- Vistas: `snake_case` o `kebab-case` en carpetas (`community/spot-form.blade.php`, `admin/grade_systems/index.blade.php`).
- SCSS: parciales con prefijo `_` en `base/` o `layout/`, uno por sección (`_spots.scss`, `_moderation.scss`).

**Rutas:**
- URLs en español: `/spots/nuevo`, `/spots/{spot}/editar`, `/moderacion/papelera`, `/admin/tipos-de-escalada`.
- Nombres en inglés con prefijo de área:
  - Públicas: `public.<página>` (`public.spot`, `public.zone`).
  - Comunidad: `<recurso>.community.<acción>` (`spots.community.edit`, `climbs.community.store`).
  - Blog: `blog.<acción>` (`blog.create`, `blog.mine`).
  - Moderación: `moderation.<acción>` (`moderation.reports`, `moderation.trash.restore`).
  - Panel: `admin.<recurso>.<acción>` (`admin.grades.index`, `admin.users.role`).

**Formularios:**
- Campos agrupados por entidad (`spot[name]`, `boulder[grade]`, `comment[content]`), validados como `spot.name`, `boulder.grade`, etc.

**Variables:**
- PHP: `camelCase` para variables y métodos; `snake_case` para columnas de BD.
- JavaScript: `camelCase`.
- CSS: clases `kebab-case`.

**Idioma:**
- Código en inglés.
- Textos de UI, notificaciones, comentarios de código y mensajes de commit en español.
- En la UI se habla como escalador: "sectores" (no "spots"). Ver la [Guía de estilos](../GUIA_ESTILOS.md).

**Git Branches:**
- Features: `feat/descripcion-corta` (por ejemplo, `feat/actualizacion-estilos`).
- Bugs: `fix/descripcion-del-bug`.
- Hotfixes: `hotfix/descripcion-urgente`.

---

## 4. Desarrollo

### 4.1 Comandos Principales

#### Desarrollo Local
Cada comando va en una terminal distinta:
```bash
php artisan serve            # http://localhost:8000
npm run dev                  # Vite con HMR para SCSS/JS
php artisan queue:work       # procesa los correos en cola (contacto, verificación, reset)
```

Asegúrate de que MySQL esté corriendo (`sudo systemctl start mysqld`).

#### Construcción
```bash
npm run build                # compila resources/scss/app.scss y resources/js/app.js a public/build
composer install --no-dev --optimize-autoloader   # dependencias de producción
```

#### Comandos útiles de Artisan
```bash
php artisan migrate:fresh --seed     # recrear la BD local desde cero (¡borra datos!)
php artisan make:migration add_x_to_y_table
php artisan make:controller XController --resource
php artisan make:policy XPolicy --model=X
php artisan tinker
```

### 4.2 Flujo de Desarrollo

Desde el commit `af47c9c` el proyecto trabaja con branches. Ya no se commitea directo en `main`.

#### Crear Nueva Feature
```bash
# 1. Crear branch desde main
git checkout main
git pull origin main
git checkout -b feat/nueva-funcionalidad

# 2. Desarrollar y hacer commits
git add <archivos>
git commit -m "feat(Spots): Se agregan filtros por región"

# 3. Push y crear PR hacia main
git push -u origin feat/nueva-funcionalidad
gh pr create --base main
```

> **Ojo:** cada push a `main` despliega a producción automáticamente (ver [§6](#6-deployment)). Mergea solo cuando el cambio esté listo.

#### Patrones de Commit
Se usa [Conventional Commits](https://www.conventionalcommits.org/) con un *scope* en PascalCase o minúsculas y la descripción en español:

```
feat(ClusterMap): Se añade el tipo de escalada a cada marker.
fix(view): Se corrige la ruta de la imagen de la zona.
refactor(styles): Se mueven estilos de formularios a forms.scss.
style(comment): Se estilizan los comentarios y respuestas.
docs: Se documenta la arquitectura.
test: Se agregan tests para LikeController.
chore(deps): Se actualiza Laravel 11 → 12.
```

### 4.3 Estándares de Código

#### Linting y Formato
```bash
# Backend (Laravel Pint, preset Laravel)
./vendor/bin/pint            # formatea
./vendor/bin/pint --test     # solo verifica

# Frontend
# No hay linter configurado para JS/SCSS. Respetar .editorconfig (indentación de 4 espacios).
```

#### Patrones a seguir en el código
- **Subida de imágenes:** usar `App\Support\ImageUploader::store($archivo, ImageUploader::SPOTS)` (o `ZONES`, `BLOG`). Recorta a 800×600, codifica a JPG y sube al disco `s3` con un nombre aleatorio. **No** borra la imagen anterior al reemplazarla: el historial guarda el nombre y revertir un cambio la recupera.
- **HTML enriquecido:** los campos de descripción usan Quill, que guarda el HTML en un `<input hidden>` (ver `initializeQuill` en `app.js`). Antes de guardar, sanitizarlo con `App\Support\HtmlSanitizer`.
- **Notificaciones:** `toast('Mensaje')` o `toast('Mensaje', 'error')` antes del redirect. Tipos: `success`, `error`, `info`, `warning`. Se muestran con `partials/toasts.blade.php`.
- **Autorización:** las reglas por modelo van en `app/Policies` (`$this->authorize(...)` o `@can`). Las rutas usan el middleware de §3.2.
- **Auditoría:** los modelos editables por la comunidad usan el trait `Auditable`, que registra cada cambio en `activity_log`. Un modelo nuevo editable por la comunidad debe usarlo.
- **Borrado:** los modelos de contenido usan soft deletes. Lo borrado va a la papelera de moderación y se puede restaurar.
- **Permisos nuevos:** agregarlos a `config/permissions.php` en su grupo. Solo los del grupo "Panel de administración" dan acceso a `/admin`.
- **Estilos:** todo color pasa por los tokens de `resources/scss/base/_theme.scss` (tema claro/oscuro). Ver la [Guía de estilos](../GUIA_ESTILOS.md).

#### Code Review Checklist
- [ ] Código formateado con Pint.
- [ ] Rutas nuevas con nombre y el middleware correcto (`auth`, `verified.member`, `permission:<clave>`, `moderator`).
- [ ] Autorización en una policy cuando depende del modelo (autor, rol).
- [ ] Validación de entrada en el controlador (`$request->validate`) y HTML sanitizado.
- [ ] Sin consultas N+1 en vistas públicas (usar `with()`).
- [ ] Contenido comunitario auditado (`Auditable`) y con soft deletes.
- [ ] Estilos con tokens de tema, revisados en claro/oscuro y en móvil.
- [ ] Tests añadidos para la nueva funcionalidad.
- [ ] Documentación/ADR actualizada si cambia una decisión de arquitectura.

---

## 5. Testing

### 5.1 Tipos de Tests

| Tipo | Framework | Cobertura actual | Comando |
|------|-----------|------------------|---------|
| **Unit Tests** | Pest 3 | Solo el ejemplo (`tests/Unit/ExampleTest.php`) | `php artisan test --testsuite=Unit` |
| **Feature Tests** | Pest 3 + `pest-plugin-laravel` | Panel admin, blog y etiquetas, edición comunitaria, grados, moderación, reportes, auth y perfil | `php artisan test --testsuite=Feature` |
| **E2E Tests** | No configurado | — | — |

> **Estado al 16/11/2026:** los 124 tests pasan. Los de `Auth/*` y `ProfileTest` ya están adaptados al flujo propio (username, `Profile`, correos con `SendMail` + `PasswordResetMail`).

### 5.2 Ejecutar Tests

`phpunit.xml` fuerza `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` (con `force="true"`). Los tests nunca tocan la base MySQL de tu `.env`.

> ⚠️ **No quites esa configuración.** `tests/Pest.php` aplica `RefreshDatabase` a todos los Feature tests. Contra MySQL, borrarían y recrearían la base de desarrollo.

```bash
# Todos los tests
php artisan test

# Solo unit tests
php artisan test --testsuite=Unit

# Un archivo o filtro
php artisan test tests/Feature/CommunityEditingTest.php
php artisan test --filter=moderación

# Tests con coverage (requiere Xdebug o PCOV)
php artisan test --coverage

# En paralelo
php artisan test --parallel
```

### 5.3 Escribir Tests

`tests/Pest.php` trae helpers para armar datos sin factories de contenido:

| Helper | Qué hace |
|--------|----------|
| `seedClimbingCatalog()` | Inserta los tipos de escalada (1 Deportiva, 2 Boulder). Los grados ya los siembra la migración `unify_grades` |
| `gradeId($sistema, $nombre)` | Id de un grado (ej. `gradeId('V-scale', 'V3')`) |
| `makeSpot([...])` | Crea un sector |
| `makeZone($spot, [...])` | Crea una zona en un sector |
| `makeRoute($zone, [...])` | Crea una vía en una zona |

`UserFactory` crea usuarios con rol `usuario` y correo verificado. Tiene estados para otros casos: `superuser()`, `moderator()` y `unverified()`.

#### Ejemplo Feature Test: edición comunitaria
```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3'); // nunca subir a R2 en los tests
    seedClimbingCatalog();
});

it('un usuario sin correo verificado no puede editar un sector', function () {
    $user = User::factory()->unverified()->create();
    $spot = makeSpot();

    $this->actingAs($user)
        ->get(route('spots.community.edit', $spot))
        ->assertRedirect();
});
```

#### Ejemplo Feature Test: acceso al panel admin
```php
it('redirige a la home a un usuario sin permisos de panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')
        ->assertRedirect(route('public.home'));
});
```

> Revisa `tests/Feature/CommunityEditingTest.php` y `AdminPanelTest.php` como referencia del estilo actual.

---

## 6. Deployment

### 6.1 Ambientes

> **Nota (2026-11-17):** se quitó `.github/workflows/deploy.yml`. Con la versión 2.0 el proyecto deja DOM Cloud y un push a `main` ya no despliega nada. Lo que sigue describe el esquema anterior hasta que se documente el host nuevo, cuyo deploy debe incluir `npm ci && npm run build`.

| Ambiente | URL | Branch | Deploy |
|----------|-----|--------|--------|
| **Desarrollo** | http://localhost:8000 | `feat/*`, `fix/*` | Local |
| **Producción** | <!-- TODO: completar URL --> | `main` | Automático en cada push (DOM Cloud) |

No hay ambiente de staging.

### 6.2 CI/CD Pipeline

El workflow `.github/workflows/deploy.yml` ("Sync on DOM Cloud") se ejecuta en cada push a `main` o `master`. Llama al webhook de DOM Cloud, que ejecuta estos comandos en el servidor:

```yaml
name: Sync on DOM Cloud
on:
  push:
    branches: [main, master]
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - name: Invoke deployment hook
        uses: distributhor/workflow-webhook@v2
        env:
          webhook_url: https://my.domcloud.co/api/githubdeploy
          webhook_secret: ${{ secrets.WEBHOOK_SECRET }}
          webhook_auth: ${{ secrets.WEBHOOK_AUTH }}
          data: '{"commands":["git pull","composer install --no-dev --optimize-autoloader --no-interaction","php artisan migrate --force","php artisan optimize","php artisan queue:restart"]}'
```

**Lo que el pipeline NO hace:**
- No corre tests ni Pint antes de desplegar.
- No compila los assets (`npm run build`): `public/build` está en `.gitignore` y no está confirmado que el servidor tenga Node. Ver el TODO en `deploy.yml`.

> **Antes de mergear `feat/actualizacion-estilos`:** esta rama sube a Laravel 12 y agrega varias migraciones (moderación, permisos, unificación de grados, soft deletes, saneo del HTML existente). El deploy las corre solo con `migrate --force`. **Respalda la base antes del merge:** `unify_grades` re-mapea los grados existentes y no se puede deshacer del todo.

### 6.3 Deploy Manual

#### Desarrollo
```bash
git pull
composer install
npm install && npm run dev
php artisan migrate
```

#### Producción
Por SSH en DOM Cloud, dentro del directorio de la app:
```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # o subir public/build si el servidor no tiene Node
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart        # para que el worker tome el código nuevo
```
<!-- TODO: completar cómo se mantiene vivo el worker de cola en DOM Cloud y si public/build se compila en el servidor o se sube -->

> No uses `env()` fuera de `config/`: con la configuración cacheada devuelve `null`. Lee los valores con `config(...)` (por ejemplo `config('services.maptiler.key')`).

---

## 7. Workflows y Procesos

### 7.1 Git Flow

Flujo simplificado (trunk-based con branches cortas):
```
main  ← producción (deploy automático)
├── feat/actualizacion-estilos
├── feat/filtros-spots
└── fix/posicion-boton-borrar-comentario
```

### 7.2 Code Review Process

1. **Crear PR** hacia `main`.
2. **Auto-review** del diff, o una revisión asistida con `/code-review`.
3. **Verificar localmente:** `php artisan test`, `./vendor/bin/pint --test` y `npm run build`.
4. **Merge** a `main`. Esto despliega.
5. **Pasos post-deploy** si hacen falta: migraciones, build de assets.

### 7.3 Release Process

No hay versionado formal. Cada merge a `main` es una release. Si se quiere marcar hitos:
1. `git tag -a vX.Y.Z -m "descripción"` sobre `main`.
2. `git push origin vX.Y.Z`.

---

## 8. Troubleshooting

### 8.1 Problemas Comunes

#### Error: las imágenes no se suben o no se ven
**Síntomas:** excepción al guardar un sector, zona o artículo, o imágenes rotas.  
**Causa:** faltan credenciales de R2 o `AWS_URL`. `ImageUploader` siempre usa el disco `s3`, aunque `FILESYSTEM_DISK=local`.  
**Solución:**
```bash
# Completar AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET, AWS_ENDPOINT y AWS_URL en .env
php artisan config:clear
```

#### Error: no llegan los correos (verificación, reset, contacto)
**Síntomas:** el usuario no recibe el correo.  
**Causa:** los correos van a la cola `database` y no hay worker corriendo; en local `MAIL_MAILER=log`; o `MAIL_ALWAYS_TO` tiene una dirección y los redirige ahí.  
**Solución:**
```bash
php artisan queue:work            # procesar la cola
php artisan queue:failed          # ver jobs fallidos
tail -f storage/logs/laravel.log  # en local, el correo aparece aquí
```

#### Error: no puedo crear ni editar sectores
**Síntomas:** al entrar a `/spots/nuevo` o a "Editar" te redirige.  
**Causa:** la edición comunitaria exige correo verificado (`verified.member`).  
**Solución:** verifica el correo. En local, el enlace aparece en `storage/logs/laravel.log`. También puedes usar el superusuario de prueba, que ya viene verificado.

#### Error: un usuario no ve el panel, la moderación o el blog
**Causa:** su rol no tiene el permiso necesario (ver §3.2).  
**Solución:** asignárselo en `/admin/roles`, o cambiar su rol en `/admin/usuarios`.

#### Error: 419 Page Expired
**Síntomas:** al enviar un formulario o un like.  
**Causa:** token CSRF faltante o expirado.  
**Solución:** los formularios deben incluir `@csrf`. Las peticiones `fetch` deben enviar el header `X-CSRF-TOKEN`, que se lee de `<meta name="csrf-token">` en el layout.

#### Error: los estilos no cargan / `Vite manifest not found`
**Causa:** Vite no está corriendo y no hay build.  
**Solución:** `npm run dev` (desarrollo) o `npm run build`.

#### Error: el mapa del formulario de sectores no completa la región
**Causa:** `MAPTILE_API_KEY` vacía, o configuración cacheada.  
**Solución:**
```bash
# Definir MAPTILE_API_KEY en .env
php artisan config:clear && php artisan view:clear
```

### 8.2 Debugging

#### Frontend
```bash
# DevTools del navegador → Network (fetch de /spots/{id}/like, filtros de /spots) y Console
npm run dev   # HMR y source maps
```

#### Backend
```bash
# Logs de aplicación
tail -f storage/logs/laravel.log

# Debug mode (solo local)
APP_DEBUG=true

# Inspeccionar datos
php artisan tinker
>>> App\Models\Spot::with('zones')->first()
>>> App\Models\User::find(1)->hasPermission('roles.gestionar')
```

### 8.3 Performance Profiling

```bash
# Frontend bundle analysis
npm run build    # Vite muestra el tamaño de cada asset generado

# Database queries
# Activar el log de consultas temporalmente, por ejemplo en AppServiceProvider::boot():
#   DB::listen(fn ($q) => logger($q->sql, $q->bindings));
# O instalar barryvdh/laravel-debugbar solo en desarrollo.
```

---

## 9. Recursos

### 9.1 Documentación Externa
- Laravel 12: https://laravel.com/docs/12.x
- Pest: https://pestphp.com/docs
- Intervention Image 3: https://image.intervention.io/v3
- Leaflet / markercluster: https://leafletjs.com/ y https://github.com/Leaflet/Leaflet.markercluster
- Quill: https://quilljs.com/docs
- Material Symbols: https://fonts.google.com/icons
- Cloudflare R2: https://developers.cloudflare.com/r2/
- DOM Cloud: https://domcloud.co/docs

### 9.2 Herramientas Útiles
- **Laravel Pint:** formateo de código PHP.
- **Laravel Tinker:** consola interactiva.
- **`php artisan route:list --except-vendor`:** inventario de rutas (ver también [PLANTILLA_API_REFERENCE.md](PLANTILLA_API_REFERENCE.md)).
- **Mailpit o el log de Laravel:** inspeccionar correos en local.

### 9.3 Contactos
- **Desarrollador / mantenedor:** Esteban (Ossarce). <!-- TODO: completar email de contacto si se desea -->

---

## Apéndices

### A. Scripts de Utilidad
```bash
# Script 1: Levantar todo el entorno local en una terminal (requiere npx)
npx concurrently "php artisan serve" "npm run dev" "php artisan queue:work"

# Script 2: Reset completo de la BD local con datos base
php artisan migrate:fresh --seed && php artisan optimize:clear
```

### B. Configuraciones IDE
VS Code, extensiones recomendadas:
- *PHP Intelephense*.
- *Laravel Blade Snippets*.
- *Laravel Pint*.
- *SCSS IntelliSense*.
- *EditorConfig for VS Code*.

### C. Checklist de Onboarding
- [ ] PHP 8.2+, Composer, Node y MySQL instalados.
- [ ] `.env` configurado (incluidas credenciales de R2, `AWS_URL` y `MAPTILE_API_KEY`).
- [ ] `php artisan migrate --seed` ejecutado; login con `summithorns@example.com` funciona.
- [ ] `php artisan serve`, `npm run dev` y `queue:work` corriendo.
- [ ] `php artisan test` ejecutado (usa SQLite en memoria).
- [ ] Leída la [Guía de estilos](../GUIA_ESTILOS.md).
- [ ] Primer branch y PR creados.

---

## Control de Versiones

| Versión | Fecha | Autor | Cambios |
|---------|-------|-------|---------|
| 1.0.0 | 05/10/2026 | Esteban | Versión inicial |
| 1.1.0 | 16/11/2026 | Esteban | Laravel 12, roles y permisos, edición comunitaria, moderación, blog fuera del panel, `ImageUploader`/`toast()`, tests con SQLite en memoria, `GradeSeeder`, deploy con migraciones, sin DataTables ni panel admin viejo |

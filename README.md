# Apacheta

Plataforma web para descubrir lugares de escalada: sectores, zonas, boulders y vías deportivas con su grado, más un blog sobre escalada. Monolito **Laravel 12** con vistas Blade, SCSS compilado con Vite y PostgreSQL.

Esta guía explica cómo levantar el proyecto en local. Para estructura, convenciones, testing y deploy, ver la [Guía de Desarrollador](docs/templates/PLANTILLA_DEVELOPER_GUIDE.md).

---

## Con Docker (recomendado)

El proyecto trae un entorno de [Laravel Sail](https://laravel.com/docs/sail) (`compose.yaml`) con **PHP 8.4 y PostgreSQL 17**, las mismas versiones que producción. Así el proyecto no depende de las versiones que tenga tu sistema. Solo necesitas Docker con Compose.

```bash
cp .env.example .env               # ya trae DB_HOST=pgsql y los puertos de Sail
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html:z" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs   # solo la primera vez, si no tienes PHP
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'

sail up -d                         # levanta la app (http://localhost:8080) y PostgreSQL (puerto 5433 en el host)
sail artisan key:generate
sail artisan migrate --seed
sail npm install
```

Para trabajar, cada comando en una terminal:

```bash
sail npm run dev                   # Vite con recarga en caliente (puerto 5174)
sail artisan queue:work            # cola de correos
```

Todo comando de PHP, Composer o npm va con `sail` delante: `sail artisan ...`, `sail composer ...`, `sail npm ...`, `sail test`. Para apagar: `sail down` (los datos de la base se guardan en el volumen `sail-pgsql`).

Para conectarte a la base desde el host (DBeaver, por ejemplo): `127.0.0.1:5433`, base `apacheta`, usuario `sail`, contraseña `password`.

Las secciones siguientes explican cómo instalarlo **sin Docker**.

---

## 1. Requisitos

| Herramienta | Versión | Notas |
|-------------|---------|-------|
| PHP | 8.4 o superior | Extensiones `gd`, `pdo_pgsql`, `mbstring`, `xml`, `curl`, `fileinfo`, `zip` |
| Composer | 2.x | |
| Node.js + npm | 18 o superior | Lo exige Vite 5 |
| PostgreSQL | 17 (16 o superior) | Con la extensión `unaccent` (viene en `postgresql-contrib`): las búsquedas ignoran tildes |
| Git | 2.x | |

Ejemplo en Fedora:

```bash
sudo dnf install php php-cli php-gd php-pgsql php-mbstring php-xml php-zip composer nodejs npm postgresql-server postgresql-contrib
sudo postgresql-setup --initdb
sudo systemctl enable --now postgresql
```

---

## 2. Instalación

### 2.1 Clonar e instalar dependencias

```bash
git clone https://github.com/Ossarce/Summithorns_Laravel.git
cd Summithorns_Laravel

composer install
npm install
```

### 2.2 Variables de entorno

```bash
cp .env.example .env
php artisan key:generate
```

Revisa en `.env`:

```env
APP_NAME=Apacheta
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=apacheta
DB_USERNAME=apacheta
DB_PASSWORD=una-contraseña

# En local los correos se escriben en storage/logs/laravel.log
MAIL_MAILER=log
# Opcional: redirige TODOS los correos a esta dirección (para probar con SMTP real). Vacía: no redirige
MAIL_ALWAYS_TO=

# Cloudflare R2 (S3-compatible): las imágenes siempre se guardan en el disco 's3'
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=auto
AWS_BUCKET=
AWS_ENDPOINT=https://<account_id>.r2.cloudflarestorage.com   # solo el host, sin ruta
AWS_ROOT=summithorns/summithorns   # carpeta dentro del bucket donde viven las fotos
AWS_URL=https://pub-<hash>.r2.dev   # URL pública del bucket: sin ella las imágenes salen rotas
AWS_USE_PATH_STYLE_ENDPOINT=true

# MapTiler: completa la región del sector a partir del punto elegido en el mapa (admin)
MAPTILE_API_KEY=
```

Sin las credenciales de R2 el sitio funciona, pero falla la subida de imágenes desde el panel. Sin `MAPTILE_API_KEY` no se completa la región al crear o editar un sector.

### 2.3 Base de datos

```bash
# Crear la base de datos
# Usuario dueño de la base (puede activar unaccent) y orden alfabético en español
sudo -u postgres psql -c "CREATE ROLE apacheta LOGIN PASSWORD 'una-contraseña';"
sudo -u postgres createdb --owner=apacheta --template=template0 --locale-provider=icu --icu-locale=es-CL --locale=C.UTF-8 apacheta

# Migrar y poblar
php artisan migrate --seed
```

Los seeders crean:

- Los roles `superusuario` (id 1), `moderador` (id 2) y `usuario` (id 3).
- Los sistemas de graduación base y sus grados: V-scale y Fontainebleau para boulder, YDS y Francés para vías.
- Un superusuario de prueba, con la cuenta ya verificada:
  - **Correo:** `apacheta@example.com`
  - **Contraseña:** `password`

---

## 3. Ejecutar el proyecto

Cada comando va en una terminal distinta:

```bash
php artisan serve        # http://localhost:8000
npm run dev              # Vite: compila SCSS/JS con recarga en caliente
php artisan queue:work   # procesa la cola de correos (verificación, recuperación, contacto)
```

O todo en una sola terminal:

```bash
npx concurrently "php artisan serve" "npm run dev" "php artisan queue:work"
```

Abre <http://localhost:8000> e inicia sesión con el usuario de prueba para entrar al panel en `/admin`.

> Asegúrate de que PostgreSQL esté corriendo (`sudo systemctl start postgresql`).

### Verificar la instalación

```bash
php artisan about            # entorno, drivers y versiones
php artisan migrate:status   # todas las migraciones en "Ran"
npm run build                # debe generar public/build sin errores
```

---

## 4. Tests y formato

```bash
php artisan test             # Pest
./vendor/bin/pint            # formatea el código PHP
./vendor/bin/pint --test     # solo verifica
```

`phpunit.xml` fuerza SQLite en memoria, así que los tests **no tocan** tu base de desarrollo: los Feature tests usan `RefreshDatabase`, que vacía la base. Para correrlos contra Postgres (como en producción) usa la base `testing` que crea Sail:

```bash
sail test -c phpunit.pgsql.xml
```

Como protección extra, `tests/TestCase.php` detiene los tests si la base no es SQLite en memoria ni `testing`.

---

## 5. Problemas comunes

| Síntoma | Causa | Solución |
|---------|-------|----------|
| Las imágenes no se suben o se ven rotas | Faltan credenciales de R2 o `AWS_URL` | Completar las variables `AWS_*` y ejecutar `php artisan config:clear` |
| No llegan los correos | No hay worker de cola, o `MAIL_MAILER=log` | Ejecutar `php artisan queue:work`. En local, revisar `storage/logs/laravel.log` |
| Los estilos no cargan / `Vite manifest not found` | Vite no está corriendo y no hay build | Ejecutar `npm run dev` o `npm run build` |
| 419 Page Expired | Token CSRF expirado | Recargar la página. Los formularios deben incluir `@csrf` |
| Quiero empezar con la base limpia | — | `php artisan migrate:fresh --seed` (**borra todos los datos**) |

---

## 6. Documentación

- [Guía de Desarrollador](docs/templates/PLANTILLA_DEVELOPER_GUIDE.md): estructura, convenciones y flujo de trabajo.
- [Puesta en marcha en DOM Cloud](docs/DEPLOY-DOMCLOUD.md): el hosting actual, con deploy en cada push a `main`.
- [Alternativa con VPS propio](docs/DEPLOY.md): instalación del servidor, deploy con GitHub Actions y respaldos.
- [Manual de Usuario](docs/templates/PLANTILLA_USER_GUIDE.md): cómo se usa el sitio.
- [Arquitectura](docs/templates/PLANTILLA_ARCHITECTURE.md) y [decisiones (ADR)](docs/adr/).
- [Guía de estilos](docs/GUIA_ESTILOS.md): tokens, tema claro/oscuro y reglas del rediseño.

# Puesta en marcha en DOM Cloud

Apacheta corre en **DOM Cloud**, en el servidor **SAO** (São Paulo, el más cercano a Chile) y en el plan **Lite**
(US$1,50/mes por equipo). Cada push a `main` corre los tests y, si pasan, actualiza el sitio por webhook. Las fotos
siguen en Cloudflare R2.

| Pieza | Dónde |
|---|---|
| Primer deploy (una vez) | `deploy/domcloud.yml`, pegado al crear el sitio |
| `.env` de producción | lo crea `deploy/domcloud-env.php` desde `deploy/env.production.example` |
| Deploys siguientes | `.github/workflows/domcloud.yml`: tests → webhook |

**Qué permite el plan Lite** ([planes](https://github.com/domcloud/domcloud/blob/HEAD/docs/intro/compare-plans.mdx)):
- **No hay procesos permanentes** (eso es del plan Kit). Por eso no hay worker de la cola: `QUEUE_CONNECTION=sync`.
  Los correos (verificación, contraseña, contacto) se envían al momento, en la misma petición, que tarda uno o dos
  segundos más. Tampoco hay cron para un worker (abajo).
- **No hay cron.** Bajo el plan Kit, DOM Cloud prohíbe instalarlo (y los pings para mantener algo despierto): es
  causal de cierre de la cuenta ([seguridad](https://github.com/domcloud/domcloud/blob/HEAD/docs/intro/security.mdx)).
  Nada de Apacheta depende de tareas programadas.
- **Respaldos:** DOM Cloud respalda la base cada día por su cuenta; además hay respaldos manuales (menú **Respaldo**)
  y `php artisan db:backup` a R2, a mano (paso 5).
- **Firewall de salida:** activado, bloquea R2 y Brevo. Se apaga a mano (paso 2).

> La alternativa con VPS propio sigue documentada en [DEPLOY.md](DEPLOY.md) (`deploy/server-setup.sh`).

---

## 1. Crear el sitio

Antes, el código del deploy tiene que estar en `main`: el script clona el repositorio y usa
`deploy/domcloud-env.php`.

En DOM Cloud: **Sitio web → Añadir → Plantilla personalizada**.

- **Nombre de host:** `sao.domcloud.co`. No otro: Washington (`wdc`) está a ~670 ms de Chile.
- **Dominio:** `apacheta` + `.domcloud.dev` (gratis y sin banner con el plan Lite). Con dominio propio se cambia
  después.
- **Nombre de usuario:** `apacheta`.
- **Script:** pega el contenido de [`deploy/domcloud.yml`](../deploy/domcloud.yml).

Clic en **Añadir un sitio web**. El primer deploy tarda unos minutos: clona el repositorio, crea el `.env` y la base
PostgreSQL, instala, compila (Vite), migra y cachea. Al final el log debe terminar sin errores.

## 2. Apagar el firewall

En el sitio: **Consulte → Check Firewall** y apágalo. Con el firewall activado el servidor solo puede conectarse a
una lista blanca de DOM Cloud: fallarían la subida de fotos a R2 y los correos por Brevo. El puerto 25 sigue
bloqueado siempre; Brevo usa el 587, así que no afecta.

Revisa también que, abriendo el sitio desde otra pestaña, **no** aparezca la página de advertencia de DOM Cloud.

## 3. Completar el `.env`

El script dejó listos la URL, la base y la cola. Faltan las claves que no van en el repositorio. Por **WebSSH**:

```bash
cd ~/public_html
nano .env
```

Completa:

- **R2 (fotos):** `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT` (solo el host),
  `AWS_URL`, los mismos valores de tu `.env` local.
- **Correo:** `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_CONTACT_TO`.
- `MAPTILE_API_KEY`.
- **Respaldo a R2 (opcional):** `BACKUP_AWS_BUCKET`, `BACKUP_AWS_ACCESS_KEY_ID`, `BACKUP_AWS_SECRET_ACCESS_KEY`
  (paso 5). Puede quedar vacío: `db:backup` avisa y no hace nada.

Guarda (Ctrl+O, Enter, Ctrl+X) y aplica:

```bash
php artisan optimize
```

## 4. Primer usuario administrador

Regístrate en el sitio con tu correo (así pruebas también que llega el de verificación) y después, por WebSSH:

```bash
cd ~/public_html && php artisan user:role tu@correo.cl superusuario
```

**No corras `db:seed`:** `UserSeeder` crea un administrador de prueba con la contraseña `password`. Las migraciones
ya cargan roles, grados y permisos.

## 5. Respaldos

**No instales cron** (`crontab -e`, Webmin ni nada parecido): en el plan Lite DOM Cloud lo prohíbe.

1. **Automático, sin hacer nada:** DOM Cloud saca cada día (cerca de la medianoche UTC) una copia de las bases
   PostgreSQL de todos los sitios. Para obtenerla hay que pedirla a soporte
   ([respaldos](https://github.com/domcloud/domcloud/blob/HEAD/docs/features/backup.mdx)).
2. **Manual en DOM Cloud:** menú **Respaldo** → crear y descargar (`.tar.gz`, sitio completo). Hazlo antes de cambios
   grandes, como una migración delicada.
3. **Manual a R2 (opcional):** una copia de la base en tu propio bucket con `php artisan db:backup`.

**Para el 3, el bucket privado.** En Cloudflare → R2:

1. **Create bucket** `apacheta-respaldos`, **sin** acceso público. No uses el bucket de las fotos: ese es público y la
   base tiene los correos de los usuarios.
2. **Manage R2 API Tokens → Create API token**, con permiso *Object Read & Write* y **solo** para
   `apacheta-respaldos`.
3. Copia el *Access Key ID* y el *Secret Access Key* en `BACKUP_AWS_ACCESS_KEY_ID` y `BACKUP_AWS_SECRET_ACCESS_KEY`, y
   el nombre del bucket en `BACKUP_AWS_BUCKET`. El endpoint es el mismo de las fotos. Después, `php artisan optimize`.

Por WebSSH:

```bash
cd ~/public_html
pg_dump --version          # debe ser 17 o más (la base es PostgreSQL 17)
php artisan db:backup      # "Respaldo subido: apacheta-….dump"
```

El archivo queda en `apacheta-respaldos/db/`; cada vez que lo corres se borran los de más de 30 días.

**Restaurar un respaldo de `db:backup`:** descárgalo de R2, súbelo por WebSSH o Filestash, y:

```bash
cd ~/public_html && php artisan down --render=errors::503 --refresh=15
PGPASSWORD='<contraseña de la base>' pg_restore --clean --if-exists --no-owner -h localhost -U apacheta -d <base> apacheta-….dump
php artisan up
```

Los datos de la base están en **Gestione** (usuario, contraseña PostgreSQL) y en `.env` (`DB_DATABASE`).

## 6. Conectar GitHub (deploy en cada push)

1. En DOM Cloud, pestaña **Despliegue** → **Setup Webhook**. Genera un archivo YAML de GitHub Actions: **no lo
   copies entero** (el repo ya tiene `.github/workflows/domcloud.yml`); solo saca de ahí los valores de
   `WEBHOOK_SECRET` y `WEBHOOK_AUTH`.
2. En GitHub: **Settings → Secrets and variables → Actions → New repository secret**, crea los dos secretos con
   esos nombres y valores.
3. Prueba: **Actions → Deploy (DOM Cloud) → Run workflow** (rama `main`). Primero corren los tests; si pasan, se
   llama al webhook y el resultado aparece en DOM Cloud (**Despliegue**, historial).

Desde ahí, cada push a `main` actualiza el sitio solo. Mientras no existan los secretos, el workflow corre los tests y
omite el deploy con un aviso. DOM Cloud permite 50 webhooks por día.

## 7. Repositorio privado (deploy key)

`deploy/domcloud.yml` clona por https, así que el primer deploy necesita el repo **público**. Después se puede pasar a
privado: el `git pull` de cada deploy usa una deploy key, una llave SSH de solo lectura que da acceso a este
repositorio y a ningún otro.

Por WebSSH, en el sitio:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/id_github_com -N '' -C apacheta-domcloud
printf 'Host github.com\n  IdentityFile ~/.ssh/id_github_com\n' >> ~/.ssh/config
cat ~/.ssh/id_github_com.pub
```

1. En GitHub: **Settings → Deploy keys → Add deploy key**. Título `DOM Cloud apacheta`, pega la línea `ssh-ed25519 …`
   y deja **sin marcar** *Allow write access*.
2. En el servidor:
   ```bash
   cd ~/public_html
   git remote set-url origin git@github.com:Ossarce/Apacheta.git
   git pull     # la primera vez pregunta si confías en github.com: yes
   ```
   Debe responder `Already up to date.`
3. GitHub: **Settings → General → Change visibility → Private**.

Actions en un repo privado tiene 2.000 minutos gratis al mes; cada deploy usa alrededor de uno.

**Recrear el sitio con el repo privado:** vuelve a hacerlo público mientras corre el primer deploy, o clona a mano por
WebSSH con la deploy key antes de correr los `commands` del script.

## Si algo falla

- **El sitio quedó en mantenimiento:** un deploy falló a la mitad y quedó en `php artisan down` a propósito. Revisa
  el log en DOM Cloud, corrige y, por WebSSH: `cd ~/public_html && php artisan up`.
- **No suben las fotos o no llegan los correos:** revisa que el firewall esté apagado (paso 2) y
  `storage/logs/laravel.log`.
- **Cambié el `.env`:** `php artisan optimize` para que se lea la configuración nueva.
- **Logs de Laravel:** `~/public_html/storage/logs/laravel.log`.
- **Actualizar a mano** (sin esperar un push): **Actions → Deploy (DOM Cloud) → Run workflow**, o por WebSSH los
  mismos comandos del webhook (`git pull`, `composer install --no-dev …`, `npm ci && npm run build`,
  `php artisan migrate --force`, `php artisan optimize`).
- **No vuelvas a correr `deploy/domcloud.yml` en un sitio que ya funciona:** su `source:` clona el repositorio de
  nuevo y podría reemplazar la carpeta con el `.env`. Es solo para el primer deploy.

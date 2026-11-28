# Puesta en marcha en Vultr

Guía para dejar Apacheta en un VPS chico (Vultr, 1 GB, Santiago) sin panel y con deploy desde GitHub Actions.
Las fotos siguen en Cloudflare R2: el servidor no guarda imágenes.

| Pieza | Dónde |
|---|---|
| Instalación del servidor (una vez) | `deploy/server-setup.sh` |
| Deploy (cada vez) | `.github/workflows/deploy.yml` → `deploy/remote-deploy.sh` en el servidor |
| `.env` de producción | plantilla en `deploy/env.production.example` |
| Respaldo diario de MySQL a R2 | `deploy/backup-db.sh` (cron 04:30 UTC) |

**Cómo queda el servidor:** Nginx → PHP-FPM 8.4 (pool `apacheta`, corre como el usuario `deploy`, modo
`ondemand`, máx. 4 procesos) → MySQL afinado (~150–200 MB). El worker de la cola corre en supervisor. Hay 2 GB de
swap, firewall (solo SSH, HTTP y HTTPS), SSL de Let's Encrypt y actualizaciones de seguridad automáticas.
En reposo usa unos 500–600 MB de los 1 GB.

**Por qué el servidor no compila:** `composer install` y `npm run build` corren en GitHub Actions y se sube el
resultado por `rsync`. Con 1 GB, compilar en el servidor se acerca al límite de memoria.

---

## 0. Antes de empezar

- **Prueba las migraciones de la 2.0 sobre una copia de la base de DomCloud.** Algunas transforman datos
  (`unify_grades`, `sanitize_existing_rich_text`). En tu PC:
  1. Exporta la base de DomCloud (phpMyAdmin → Exportar → SQL, o `mysqldump` por SSH).
  2. Crea una base aparte, por ejemplo `apacheta_prueba`, e importa el respaldo ahí. **No uses tu base de desarrollo.**
  3. Apunta temporalmente `DB_DATABASE=apacheta_prueba` en tu `.env`, corre `php artisan migrate` y revisa el sitio.
  4. Vuelve a dejar tu `DB_DATABASE` como estaba.
- **Ten a mano:** las credenciales de R2 de tu `.env` actual, un SMTP para los correos y la llave de MapTiler.

## 1. Crear el servidor

En Vultr: **Deploy → Cloud Compute → Regular Performance**.

- Ubicación: **Santiago**
- Sistema: **Ubuntu 24.04 LTS x64**
- Plan: **1 GB (US$5/mes)**. Se puede subir a 2 GB después sin reinstalar (bajar no se puede).
- **SSH Keys:** agrega tu llave pública (`cat ~/.ssh/id_ed25519.pub`; si no tienes, `ssh-keygen -t ed25519`).
- Hostname: `apacheta`.

Anota la IP. En esta guía es `203.0.113.10`: reemplázala por la tuya.

## 2. Instalar el servidor

Desde la carpeta del proyecto, en tu PC:

```bash
scp -r deploy root@203.0.113.10:/root/
ssh root@203.0.113.10 "EMAIL=tu@correo.cl bash /root/deploy/server-setup.sh"
```

Tarda unos 5 minutos. Al final muestra:

- **la URL del sitio.** Sin dominio propio es `https://203-0-113-10.sslip.io`: sslip.io responde con la IP que va en
  el nombre, así que sirve como dominio gratis y admite certificado SSL;
- dónde quedó la contraseña de la base (`/root/apacheta-db-password`).

Desde ahora, entra al servidor con `ssh deploy@203.0.113.10` para la app, o con `ssh root@...` para administrarlo.

## 3. Crear el `.env` de producción

```bash
scp deploy/env.production.example deploy@203.0.113.10:/var/www/apacheta/.env
ssh deploy@203.0.113.10
nano /var/www/apacheta/.env
```

Completa:

- `APP_KEY`: genera una en tu PC con `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`. Es una
  clave nueva: al cambiar de servidor, los usuarios solo tendrán que volver a iniciar sesión. Las contraseñas no
  dependen de ella.
- `APP_URL`: la URL que mostró el paso 2.
- `DB_PASSWORD`: la sacas con `ssh root@203.0.113.10 cat /root/apacheta-db-password`.
- **R2:** los mismos valores de tu `.env` actual, copiados tal cual.
- **Correo** (SMTP) y `MAPTILE_API_KEY`.

Después: `chmod 600 /var/www/apacheta/.env`.

## 4. Conectar GitHub Actions

Crea una llave **solo para GitHub**. Así, si alguna vez se filtra, la revocas sin tocar la tuya. En tu PC:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/apacheta_deploy -N "" -C "github-actions-apacheta"
ssh root@203.0.113.10 "cat >> /home/deploy/.ssh/authorized_keys" < ~/.ssh/apacheta_deploy.pub
```

En GitHub, en **Settings → Secrets and variables → Actions → New repository secret**, crea tres secretos.
Con `gh` es más rápido:

```bash
gh secret set DEPLOY_HOST --body "203.0.113.10"
gh secret set DEPLOY_SSH_KEY < ~/.ssh/apacheta_deploy
ssh-keyscan -t ed25519 203.0.113.10 | gh secret set DEPLOY_KNOWN_HOSTS
```

## 5. Traer la base de DomCloud

Antes del primer deploy, para que las migraciones de la 2.0 se apliquen sobre tus datos reales:

```bash
scp respaldo-domcloud.sql deploy@203.0.113.10:~
ssh root@203.0.113.10 "mysql apacheta < /home/deploy/respaldo-domcloud.sql && rm /home/deploy/respaldo-domcloud.sql"
```

Si prefieres empezar con la base vacía, sáltate este paso: el deploy crea las tablas. Después carga solo los roles y
los grados: `php8.4 artisan db:seed --class=RoleSeeder --force` y `--class=GradeSeeder`, desde `/var/www/apacheta`.
**No corras `db:seed` completo:** `UserSeeder` crea un administrador de prueba con la contraseña `password`.

## 6. Primer deploy

En GitHub: **Actions → Deploy (Vultr) → Run workflow**. Elige la rama: puede ser `feat/actualizacion-estilos`
para la marcha blanca, antes del merge.

Cuando termine, genera las versiones livianas de las fotos de topo ya subidas (una sola vez):

```bash
ssh deploy@203.0.113.10 "cd /var/www/apacheta && php8.4 artisan topos:small-images"
```

### Revisa

- [ ] El sitio abre con candado (https) y se ve el logo de Apacheta.
- [ ] Los sectores muestran sus fotos (R2 bien configurado).
- [ ] Registrarte envía el correo de verificación (cola y SMTP funcionando).
- [ ] Subir una foto de topo o un avatar funciona.
- [ ] `ssh root@203.0.113.10 supervisorctl status` muestra `apacheta-worker RUNNING`.

## 7. Respaldos

1. En Cloudflare → R2: crea un bucket **nuevo y privado**, `apacheta-backups`. **No uses el de las fotos:** ese es
   público, y cualquiera podría bajar la base con los correos de los usuarios.
2. **R2 → Manage API tokens → Create**: permiso *Object Read & Write*, limitado a ese bucket.
3. En el servidor, `sudo nano /etc/apacheta-backup.env` y pega la clave, el secreto y el endpoint.
4. Pruébalo: `sudo apacheta-backup-db`. Desde ahí corre solo cada día a las 04:30 UTC y guarda 30 días.

**Restaurar un respaldo:** descárgalo desde el panel de R2 (bucket `apacheta-backups`, carpeta `db/`), súbelo al
servidor con `scp` y:

```bash
gunzip -c apacheta-2026-11-20_0430.sql.gz | sudo mysql apacheta
```

## 8. Deploys siguientes

- **A mano:** Actions → Deploy (Vultr) → Run workflow.
- **Automático con cada push a `main`:** descomenta el bloque `push` en `.github/workflows/deploy.yml`.

Cada deploy pone el sitio en mantenimiento unos segundos. Si algo falla, queda en mantenimiento a propósito, para no
mostrar un sitio a medias. Revisa el log del workflow, corrige y vuelve a desplegar, o súbelo a mano con
`php8.4 artisan up`.

## 9. Cuando compres el dominio

1. En el DNS del dominio, crea un registro **A** `@` (y `www` si lo quieres) apuntando a la IP del servidor.
2. Cuando resuelva (`dig +short apacheta.cl`), en el servidor:
   ```bash
   sudo sed -i 's/server_name .*/server_name apacheta.cl www.apacheta.cl;/' /etc/nginx/sites-available/apacheta
   sudo certbot --nginx -d apacheta.cl -d www.apacheta.cl --redirect
   ```
3. Cambia `APP_URL` en el `.env` y corre `php8.4 artisan optimize` desde `/var/www/apacheta`.

## 10. Otro proyecto en el mismo servidor

Cada proyecto lleva su carpeta en `/var/www/<nombre>`, su archivo en `/etc/nginx/sites-available/` (copia el de
Apacheta y cambia `server_name`, `root` y el socket de PHP) y su certificado (`certbot --nginx -d ...`). Si es PHP,
agrega también un pool en `/etc/php/8.4/fpm/pool.d/`, y si necesita base de datos, una base con su propio usuario.

Para Docker conviene pasar a 2 GB primero. Publica los puertos solo en `127.0.0.1` y deja que Nginx haga de proxy:
Docker se salta las reglas de UFW.

## Comandos útiles

| Para | Comando |
|---|---|
| Ver memoria | `free -h` |
| Log de Laravel | `tail -f /var/www/apacheta/storage/logs/laravel-$(date +%F).log` |
| Log del worker | `sudo tail -f /var/log/apacheta-worker.log` |
| Reiniciar el worker | `sudo supervisorctl restart apacheta-worker` |
| Log de Nginx | `sudo tail -f /var/log/nginx/error.log` |
| Mantenimiento | `php8.4 artisan down` / `php8.4 artisan up` |
| Respaldos | `sudo tail /var/log/apacheta-backup.log` |

#!/usr/bin/env bash
# Instalación del servidor de Apacheta en un VPS chico (Vultr 1 GB, Ubuntu 24.04 LTS). Se corre una sola vez,
# como root, desde la carpeta deploy/ copiada al servidor (ver docs/DEPLOY.md):
#
#   EMAIL=tu@correo.cl bash /root/deploy/server-setup.sh
#
# Deja: Nginx + PHP-FPM (pool propio, ondemand) + PostgreSQL 17 afinado para poca RAM, 2 GB de swap, firewall, SSL de
# Let's Encrypt, el worker de la cola en supervisor, actualizaciones de seguridad automáticas y el respaldo diario
# de la base a R2. Sin panel: en 1 GB no cabe y para un par de sitios no hace falta.
#
# Sin dominio propio se usa <ip-con-guiones>.sslip.io, que apunta a la IP del servidor y admite certificado.
# Con dominio: DOMAIN=apacheta.cl EMAIL=... bash server-setup.sh (el registro A del dominio debe apuntar aquí antes).
#
# Se puede volver a correr: lo que ya existe se respeta (la base, la contraseña, el swap, el certificado).

set -euo pipefail

PHP_VERSION="${PHP_VERSION:-8.4}"          # Symfony 8 (dependencia de Laravel 12) pide PHP >= 8.4.1
APP="apacheta"
APP_DIR="/var/www/${APP}"
DEPLOY_USER="deploy"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SERVER_IP="$(hostname -I | awk '{print $1}')"
DOMAIN="${DOMAIN:-${SERVER_IP//./-}.sslip.io}"
EMAIL="${EMAIL:-}"

log() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
warn() { printf '\n\033[1;33m[!] %s\033[0m\n' "$*"; }

[ "$(id -u)" -eq 0 ] || { echo "Córrelo como root (sudo)."; exit 1; }
export DEBIAN_FRONTEND=noninteractive
# El PPA de PHP a veces responde 503 un rato: apt reintenta en vez de abortar la instalación
echo 'Acquire::Retries "5";' > /etc/apt/apt.conf.d/80-retries

# --- Paquetes -------------------------------------------------------------------------------------------------
log "Actualizando el sistema e instalando paquetes"
apt-get update -q
apt-get upgrade -yq
apt-get install -yq software-properties-common ca-certificates curl unzip git rsync ufw \
    nginx supervisor certbot python3-certbot-nginx unattended-upgrades rclone postgresql-common

# PostgreSQL 17 desde el repositorio oficial (PGDG): Ubuntu 24.04 trae la 16. Tiene paquetes amd64 y arm64
if ! apt-cache show postgresql-17 >/dev/null 2>&1; then
    log "Agregando el repositorio oficial de PostgreSQL"
    /usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y
fi
apt-get install -yq postgresql-17

# Ubuntu 24.04 trae PHP 8.3: el PPA de Ondřej Surý (el estándar en Ubuntu) tiene 8.4
if ! apt-cache show "php${PHP_VERSION}-fpm" >/dev/null 2>&1; then
    log "Agregando el PPA de PHP (ppa:ondrej/php)"
    add-apt-repository -y ppa:ondrej/php
    apt-get update -q
fi
apt-get install -yq "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-pgsql" "php${PHP_VERSION}-gd" \
    "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" \
    "php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-intl" "php${PHP_VERSION}-opcache"

# --- Swap: con 1 GB de RAM, un pico (una foto grande, un migrate) no tumba el servidor ------------------------
if ! swapon --show | grep -q .; then
    log "Creando 2 GB de swap"
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
    echo 'vm.swappiness=10' > /etc/sysctl.d/99-swap.conf
    sysctl -p /etc/sysctl.d/99-swap.conf
fi

# --- Firewall y SSH -------------------------------------------------------------------------------------------
log "Firewall: solo SSH, HTTP y HTTPS"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

# Sin contraseñas por SSH, solo llaves (solo si root ya tiene una llave, para no dejarte afuera)
if [ -s /root/.ssh/authorized_keys ] && [ -d /etc/ssh/sshd_config.d ]; then
    printf 'PasswordAuthentication no\nKbdInteractiveAuthentication no\n' > /etc/ssh/sshd_config.d/99-apacheta.conf
    systemctl reload ssh || systemctl reload sshd || true
else
    warn "root no tiene llave SSH: dejo el acceso por contraseña activo. Agrega tu llave y vuelve a correr el script."
fi

log "Actualizaciones de seguridad automáticas"
dpkg-reconfigure -f noninteractive unattended-upgrades

# --- Usuario de deploy: dueño de la app; PHP corre como él (sin líos de permisos con storage/) ------------------
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
    log "Creando el usuario ${DEPLOY_USER}"
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/${DEPLOY_USER}/.ssh"
touch "/home/${DEPLOY_USER}/.ssh/authorized_keys"
if [ -s /root/.ssh/authorized_keys ]; then
    # Tu llave también entra como deploy (la de GitHub Actions se agrega aparte, ver docs/DEPLOY.md)
    while read -r key; do
        [ -n "$key" ] && ! grep -qxF "$key" "/home/${DEPLOY_USER}/.ssh/authorized_keys" \
            && echo "$key" >> "/home/${DEPLOY_USER}/.ssh/authorized_keys"
    done < /root/.ssh/authorized_keys
fi
chown "$DEPLOY_USER:$DEPLOY_USER" "/home/${DEPLOY_USER}/.ssh/authorized_keys"
chmod 600 "/home/${DEPLOY_USER}/.ssh/authorized_keys"

install -d -m 755 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$APP_DIR"

# El deploy recarga PHP y arranca el worker sin pedir contraseña (solo esos comandos)
cat > /etc/sudoers.d/apacheta-deploy <<EOF
${DEPLOY_USER} ALL=(root) NOPASSWD: /usr/bin/systemctl reload php${PHP_VERSION}-fpm, /usr/bin/supervisorctl start apacheta-worker, /usr/bin/supervisorctl restart apacheta-worker
EOF
chmod 440 /etc/sudoers.d/apacheta-deploy
visudo -cf /etc/sudoers.d/apacheta-deploy >/dev/null

# --- PostgreSQL afinado para 1 GB -----------------------------------------------------------------------------
log "PostgreSQL: configuración para poca memoria"
cat > /etc/postgresql/17/main/conf.d/zz-apacheta.conf <<'EOF'
# Apacheta en un VPS de 1 GB. Subir shared_buffers (~25 % de la RAM) si el plan crece.
shared_buffers = 128MB
effective_cache_size = 512MB
work_mem = 4MB
maintenance_work_mem = 64MB
max_connections = 30
EOF
systemctl restart postgresql

DB_PASSWORD_FILE="/root/${APP}-db-password"
if [ ! -f "$DB_PASSWORD_FILE" ]; then
    log "Creando la base ${APP} y su usuario"
    openssl rand -base64 24 | tr -d '/+=' > "$DB_PASSWORD_FILE"
    chmod 600 "$DB_PASSWORD_FILE"
fi
DB_PASSWORD="$(cat "$DB_PASSWORD_FILE")"
# La contraseña va como variable de psql (:'pw'): no pasa por la línea de comandos ni por el historial
sudo -u postgres psql -q -v ON_ERROR_STOP=1 -v app="$APP" -v pw="$DB_PASSWORD" <<'EOF'
SELECT format('CREATE ROLE %I LOGIN', :'app') WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = :'app')\gexec
ALTER ROLE :"app" WITH LOGIN PASSWORD :'pw';
EOF
# Dueño de la base: puede activar extensiones "trusted" como unaccent (búsqueda sin tildes) sin ser superusuario.
# Orden alfabético en español (ñ, tildes) con ICU, igual que en Sail
if ! sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname = '${APP}'" | grep -q 1; then
    sudo -u postgres createdb --owner="$APP" --template=template0 --encoding=UTF8 \
        --locale-provider=icu --icu-locale=es-CL --locale=C.UTF-8 "$APP"
fi

# --- PHP-FPM: un pool propio que corre como deploy y solo levanta procesos cuando hay visitas ------------------
log "PHP ${PHP_VERSION}: pool de Apacheta"
FPM_DIR="/etc/php/${PHP_VERSION}/fpm"
[ -f "${FPM_DIR}/pool.d/www.conf" ] && mv "${FPM_DIR}/pool.d/www.conf" "${FPM_DIR}/pool.d/www.conf.disabled"
cat > "${FPM_DIR}/pool.d/${APP}.conf" <<EOF
[${APP}]
user = ${DEPLOY_USER}
group = ${DEPLOY_USER}
listen = /run/php/${APP}.sock
listen.owner = www-data
listen.group = www-data

; ondemand: sin visitas no hay procesos esperando; con 1 GB, como mucho 4 a la vez
pm = ondemand
pm.max_children = 4
pm.process_idle_timeout = 30s
pm.max_requests = 500

; Fotos: el topo acepta hasta 10 MB y GD necesita memoria para decodificar una foto grande
php_admin_value[upload_max_filesize] = 12M
php_admin_value[post_max_size] = 16M
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 60
php_admin_flag[expose_php] = off
EOF
cat > "${FPM_DIR}/conf.d/99-${APP}.ini" <<'EOF'
opcache.memory_consumption = 64
opcache.interned_strings_buffer = 8
opcache.max_accelerated_files = 10000
EOF
systemctl restart "php${PHP_VERSION}-fpm"

# --- Nginx ----------------------------------------------------------------------------------------------------
log "Nginx: sitio ${DOMAIN}"
rm -f /etc/nginx/sites-enabled/default
cat > "/etc/nginx/sites-available/${APP}" <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;
    charset utf-8;

    client_max_body_size 16M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    # HSTS: el navegador recuerda usar solo HTTPS por un año (sobre http:// lo ignora). Sin includeSubDomains
    # ni preload, para no amarrar otros subdominios del dominio
    add_header Strict-Transport-Security "max-age=31536000" always;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    # Assets de Vite: el nombre cambia con cada build, así que se pueden cachear para siempre
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Fotos del sitio (logo, hero, fondos): cambian poco; se cachean un mes en el navegador
    location /images/ {
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/${APP}.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 60s;
    }

    # Nada de archivos ocultos (.env, .git), salvo la verificación de Let's Encrypt
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
ln -sf "/etc/nginx/sites-available/${APP}" "/etc/nginx/sites-enabled/${APP}"
nginx -t
systemctl reload nginx

# --- SSL (Let's Encrypt; se renueva solo con el timer de certbot) ---------------------------------------------
if [ ! -d "/etc/letsencrypt/live/${DOMAIN}" ]; then
    log "Certificado SSL para ${DOMAIN}"
    if [ -n "$EMAIL" ]; then
        CERT_ACCOUNT=(-m "$EMAIL")
    else
        CERT_ACCOUNT=(--register-unsafely-without-email)
    fi
    certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos "${CERT_ACCOUNT[@]}" --redirect \
        || warn "No se pudo emitir el certificado. El sitio queda en http:// por ahora; reintenta con: certbot --nginx -d ${DOMAIN}"
else
    certbot install --nginx --cert-name "$DOMAIN" --redirect --non-interactive >/dev/null 2>&1 || true
fi

# --- Worker de la cola (correos de verificación, contraseña y contacto) ----------------------------------------
log "Supervisor: worker de la cola"
cat > /etc/supervisor/conf.d/apacheta-worker.conf <<EOF
[program:apacheta-worker]
command=/usr/bin/php${PHP_VERSION} ${APP_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --memory=128
directory=${APP_DIR}
user=${DEPLOY_USER}
autostart=true
autorestart=true
startretries=3
stopwaitsecs=60
redirect_stderr=true
stdout_logfile=/var/log/apacheta-worker.log
stdout_logfile_maxbytes=5MB
stdout_logfile_backups=3
EOF
touch /var/log/apacheta-worker.log
supervisorctl reread
supervisorctl update
# Antes del primer deploy la app no existe y el worker queda detenido: remote-deploy.sh lo arranca

# --- Respaldo diario de la base a R2 ---------------------------------------------------------------------------
log "Respaldo diario de PostgreSQL"
install -m 750 "${SCRIPT_DIR}/backup-db.sh" /usr/local/bin/apacheta-backup-db
if [ ! -f /etc/apacheta-backup.env ]; then
    cat > /etc/apacheta-backup.env <<'EOF'
# Credenciales del bucket PRIVADO de respaldos en R2 (no el de las fotos: ese es público). Ver docs/DEPLOY.md.
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_ENDPOINT=https://ID_DE_TU_CUENTA.r2.cloudflarestorage.com
R2_BACKUP_BUCKET=apacheta-backups
KEEP_DAYS=30
EOF
    chmod 600 /etc/apacheta-backup.env
fi
echo "30 4 * * * root /usr/local/bin/apacheta-backup-db >> /var/log/apacheta-backup.log 2>&1" > /etc/cron.d/apacheta-backup

# --- Resumen ---------------------------------------------------------------------------------------------------
log "Listo"
cat <<EOF

  Sitio:            https://${DOMAIN}
  Carpeta:          ${APP_DIR}  (dueño: ${DEPLOY_USER})
  PHP:              ${PHP_VERSION} (pool ${APP}, ondemand)
  Base de datos:    ${APP}  usuario ${APP}
  Contraseña BD:    guardada en ${DB_PASSWORD_FILE}  (cat ${DB_PASSWORD_FILE})

  Siguiente: crear ${APP_DIR}/.env desde deploy/env.production.example y correr el primer deploy
  (docs/DEPLOY.md, pasos 3 a 6). Para los respaldos, completa /etc/apacheta-backup.env.

EOF
free -h

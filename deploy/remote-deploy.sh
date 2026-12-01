#!/usr/bin/env bash
# Segunda mitad del deploy, en el servidor y como el usuario deploy. La llama .github/workflows/deploy-vps.yml después
# de subir el código ya compilado (vendor/ y public/build/ vienen hechos desde GitHub Actions: el servidor no corre
# composer ni npm, que con 1 GB de RAM se quedarían cortos).
#
# El sitio entra en mantenimiento antes de subir el código (lo hace el workflow) y sale al final de este script.
# Si algo falla, queda en mantenimiento a propósito: revisa el error y luego corre `php8.4 artisan up`.

set -euo pipefail

PHP="/usr/bin/php${PHP_VERSION:-8.4}"
APP_DIR="/var/www/apacheta"
cd "$APP_DIR"

if [ ! -f .env ]; then
    echo "Falta ${APP_DIR}/.env: créalo desde deploy/env.production.example (docs/DEPLOY.md, paso 3)." >&2
    exit 1
fi

# storage/ no viaja en el deploy (logs, sesiones, mantenimiento): se crea la primera vez
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache

echo "==> Migraciones"
"$PHP" artisan migrate --force

echo "==> Cachés de configuración, rutas, eventos y vistas"
"$PHP" artisan optimize

echo "==> Sitio arriba"
"$PHP" artisan up

echo "==> PHP-FPM (vacía el opcache) y worker de la cola"
sudo -n /usr/bin/systemctl reload "php${PHP_VERSION:-8.4}-fpm"
"$PHP" artisan queue:restart
# La primera vez el worker está detenido (no había app); las siguientes ya corre y esto no hace nada
sudo -n /usr/bin/supervisorctl start apacheta-worker >/dev/null 2>&1 || true

echo "==> Deploy listo"

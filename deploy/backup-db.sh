#!/usr/bin/env bash
# Respaldo diario de la base de Apacheta a un bucket PRIVADO de R2. server-setup.sh lo instala como
# /usr/local/bin/apacheta-backup-db y lo programa con cron a las 04:30 (hora del servidor, UTC).
#
# Las credenciales van en /etc/apacheta-backup.env (solo root). Usa un bucket distinto al de las fotos: ese tiene
# acceso público y cualquiera que adivine el nombre podría bajar la base con los correos de los usuarios.
#
# Correrlo a mano:   sudo apacheta-backup-db
# Restaurar:         ver docs/DEPLOY.md, «Respaldos».

set -euo pipefail

ENV_FILE=/etc/apacheta-backup.env
if [ ! -f "$ENV_FILE" ]; then
    echo "$(date -Is) sin ${ENV_FILE}: respaldo omitido"
    exit 0
fi
# shellcheck disable=SC1090
source "$ENV_FILE"
if [ -z "${R2_ACCESS_KEY_ID:-}" ] || [ -z "${R2_SECRET_ACCESS_KEY:-}" ]; then
    echo "$(date -Is) faltan las credenciales en ${ENV_FILE}: respaldo omitido"
    exit 0
fi

DB="${DB_NAME:-apacheta}"
FILE="${DB}-$(date -u +%Y-%m-%d_%H%M).sql.gz"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

# Como el usuario postgres (entra por socket, sin contraseña). pg_dump ya es una copia consistente sin bloquear el sitio
runuser -u postgres -- pg_dump --no-owner --no-privileges "$DB" | gzip -9 > "${TMP}/${FILE}"

export RCLONE_CONFIG_R2_TYPE=s3
export RCLONE_CONFIG_R2_PROVIDER=Cloudflare
export RCLONE_CONFIG_R2_ACCESS_KEY_ID="$R2_ACCESS_KEY_ID"
export RCLONE_CONFIG_R2_SECRET_ACCESS_KEY="$R2_SECRET_ACCESS_KEY"
export RCLONE_CONFIG_R2_ENDPOINT="$R2_ENDPOINT"
export RCLONE_CONFIG_R2_NO_CHECK_BUCKET=true

rclone copy "${TMP}/${FILE}" "r2:${R2_BACKUP_BUCKET}/db/"
# Se guardan los últimos KEEP_DAYS días (un respaldo pesa unos pocos MB; R2 regala 10 GB)
rclone delete --min-age "${KEEP_DAYS:-30}d" "r2:${R2_BACKUP_BUCKET}/db/"

echo "$(date -Is) respaldo subido: ${R2_BACKUP_BUCKET}/db/${FILE} ($(du -h "${TMP}/${FILE}" | cut -f1))"

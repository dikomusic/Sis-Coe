#!/usr/bin/env bash
# ==============================================================================
# Respaldo diario automático de PostgreSQL para SISCOE (con retención de 30 días)
# Programar en cron: 0 2 * * * /var/www/siscoe/deploy/scripts/backup_postgres.sh
# ==============================================================================
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/siscoe}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/siscoe}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

if [[ ! -f "${APP_DIR}/.env" ]]; then
    echo "[ERROR] No se encontró ${APP_DIR}/.env" >&2
    exit 1
fi

# Leer credenciales DB desde .env sin exponerlas en la línea de comandos
get_env() {
    grep -E "^${1}=" "${APP_DIR}/.env" | tail -n 1 | cut -d'=' -f2- | tr -d '"' | tr -d "'"
}

DB_HOST="$(get_env DB_HOST)"
DB_PORT="$(get_env DB_PORT)"
DB_DATABASE="$(get_env DB_DATABASE)"
DB_USERNAME="$(get_env DB_USERNAME)"
DB_PASSWORD="$(get_env DB_PASSWORD)"

mkdir -p "${BACKUP_DIR}"
OUT_FILE="${BACKUP_DIR}/${DB_DATABASE}_${TIMESTAMP}.sql.gz"

export PGPASSWORD="${DB_PASSWORD}"
pg_dump -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "${DB_USERNAME}" -d "${DB_DATABASE}" --no-owner --no-privileges | gzip -9 > "${OUT_FILE}"
unset PGPASSWORD

chmod 600 "${OUT_FILE}"

# Eliminar respaldos mayores a RETENTION_DAYS días
find "${BACKUP_DIR}" -type f -name "${DB_DATABASE}_*.sql.gz" -mtime +"${RETENTION_DAYS}" -delete

echo "[OK] $(date '+%Y-%m-%d %H:%M:%S') Respaldo generado: ${OUT_FILE} ($(du -h "${OUT_FILE}" | cut -f1))"

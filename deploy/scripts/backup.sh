#!/usr/bin/env bash
# DinozLink backup: MySQL dump + shared storage tarball, with checksums
# and retention pruning. Safe to run from cron (flock, no prompts).
#
#   /var/www/dinozlink/deploy/scripts/backup.sh
#
# Cron example (user dinozlink, daily 02:15 Asia/Jakarta server time):
#   15 2 * * * /var/www/dinozlink/deploy/scripts/backup.sh >> /var/log/dinozlink/backup.log 2>&1
#
# A backup that only lives on the same VPS is not a backup. Set
# OFFSITE_CMD to a command that copies $BACKUP_DIR elsewhere, e.g.:
#   OFFSITE_CMD='rclone copy /var/backups/dinozlink remote:dinozlink-backups'
# The .env file is intentionally NOT backed up here: it contains secrets.
# Store an encrypted copy separately (see operations runbook).
set -Eeuo pipefail

APP_ROOT="${APP_ROOT:-/var/www/dinozlink}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/dinozlink}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENV_FILE="${ENV_FILE:-$APP_ROOT/shared/backend/.env}"

log() { printf '[backup] %s\n' "$*"; }
die() { printf '[backup] ERROR: %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || die "Env file not found: $ENV_FILE"
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

exec 9>"$BACKUP_DIR/.backup.lock"
flock -n 9 || die "Another backup is already running"

# Read DB settings from the production .env without sourcing it as code.
env_get() {
    local value
    value="$(grep -E "^$1=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- || true)"
    value="${value%\"}"; value="${value#\"}"
    value="${value%\'}"; value="${value#\'}"
    printf '%s' "$value"
}
DB_HOST="$(env_get DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_get DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="$(env_get DB_DATABASE)"
DB_USERNAME="$(env_get DB_USERNAME)"
DB_PASSWORD="$(env_get DB_PASSWORD)"
[ -n "$DB_DATABASE" ] && [ -n "$DB_USERNAME" ] || die "DB_DATABASE/DB_USERNAME missing in $ENV_FILE"

STAMP="$(date +%Y%m%d-%H%M%S)"
DUMP_FILE="$BACKUP_DIR/dinozlink-db-$STAMP.sql.gz"
STORAGE_FILE="$BACKUP_DIR/dinozlink-storage-$STAMP.tar.gz"

log "Dumping database $DB_DATABASE -> $DUMP_FILE"
MYSQL_PWD="$DB_PASSWORD" mysqldump \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" \
    --single-transaction --quick --routines --triggers --events \
    --set-gtid-purged=OFF \
    "$DB_DATABASE" | gzip -9 > "$DUMP_FILE.tmp"
mv "$DUMP_FILE.tmp" "$DUMP_FILE"

if [ -d "$APP_ROOT/shared/backend/storage/app" ]; then
    log "Archiving shared storage -> $STORAGE_FILE"
    tar -czf "$STORAGE_FILE.tmp" \
        -C "$APP_ROOT/shared/backend/storage" app
    mv "$STORAGE_FILE.tmp" "$STORAGE_FILE"
fi

SUM_FILES=("$(basename "$DUMP_FILE")")
[ -f "$STORAGE_FILE" ] && SUM_FILES+=("$(basename "$STORAGE_FILE")")
(cd "$BACKUP_DIR" && sha256sum "${SUM_FILES[@]}" > "dinozlink-$STAMP.sha256")

log "Pruning backups older than $RETENTION_DAYS days"
find "$BACKUP_DIR" -maxdepth 1 -type f \
    \( -name 'dinozlink-db-*.sql.gz' -o -name 'dinozlink-storage-*.tar.gz' \
       -o -name 'dinozlink-*.sha256' \) \
    -mtime "+$RETENTION_DAYS" -delete

if [ -n "${OFFSITE_CMD:-}" ]; then
    log "Running offsite copy: $OFFSITE_CMD"
    bash -c "$OFFSITE_CMD"
else
    log "WARNING: OFFSITE_CMD not set; backup exists only on this VPS"
fi

log "Backup complete: $DUMP_FILE ($(du -h "$DUMP_FILE" | cut -f1))"

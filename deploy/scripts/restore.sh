#!/usr/bin/env bash
# DinozLink database restore from a backup.sh dump. DESTRUCTIVE.
#
# Restore into production (takes a fresh backup first, maintenance mode):
#   CONFIRM=RESTORE_DINOZLINK /var/www/dinozlink/deploy/scripts/restore.sh \
#     /var/backups/dinozlink/dinozlink-db-YYYYMMDD-HHMMSS.sql.gz
#
# Restore drill into a scratch database (does NOT touch production):
#   TARGET_DB=dinozlink_restore_test CONFIRM=RESTORE_DINOZLINK \
#     ./restore.sh /var/backups/dinozlink/dinozlink-db-....sql.gz
# Run the drill after every backup-policy change and at least monthly;
# an untested backup is a hope, not a backup.
set -Eeuo pipefail

APP_ROOT="${APP_ROOT:-/var/www/dinozlink}"
ENV_FILE="${ENV_FILE:-$APP_ROOT/shared/backend/.env}"
DUMP_FILE="${1:?Usage: restore.sh <dump.sql.gz>}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log() { printf '[restore] %s\n' "$*"; }
die() { printf '[restore] ERROR: %s\n' "$*" >&2; exit 1; }

[ "${CONFIRM:-}" = "RESTORE_DINOZLINK" ] \
    || die "Refusing: set CONFIRM=RESTORE_DINOZLINK to acknowledge this overwrites a database"
[ -f "$DUMP_FILE" ] || die "Dump file not found: $DUMP_FILE"
[ -f "$ENV_FILE" ] || die "Env file not found: $ENV_FILE"

env_get() {
    local value
    value="$(grep -E "^$1=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- || true)"
    value="${value%\"}"; value="${value#\"}"
    value="${value%\'}"; value="${value#\'}"
    printf '%s' "$value"
}
DB_HOST="$(env_get DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_get DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_USERNAME="$(env_get DB_USERNAME)"
DB_PASSWORD="$(env_get DB_PASSWORD)"
PROD_DB="$(env_get DB_DATABASE)"
TARGET_DB="${TARGET_DB:-$PROD_DB}"
[ -n "$TARGET_DB" ] && [ -n "$DB_USERNAME" ] || die "DB settings missing in $ENV_FILE"

# Verify checksum when the matching .sha256 sits next to the dump.
STAMP="$(basename "$DUMP_FILE" | sed -n 's/^dinozlink-db-\(.*\)\.sql\.gz$/\1/p')"
SUM_FILE="$(dirname "$DUMP_FILE")/dinozlink-$STAMP.sha256"
if [ -n "$STAMP" ] && [ -f "$SUM_FILE" ]; then
    log "Verifying checksum"
    (cd "$(dirname "$DUMP_FILE")" && sha256sum -c "$SUM_FILE" >/dev/null) \
        || die "Checksum mismatch; dump is corrupt, aborting"
fi
gzip -t "$DUMP_FILE" || die "Dump is not a valid gzip file"

mysql_cmd() {
    MYSQL_PWD="$DB_PASSWORD" mysql \
        --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" "$@"
}

if [ "$TARGET_DB" = "$PROD_DB" ]; then
    log "PRODUCTION restore into $PROD_DB"
    log "Taking a fresh backup of the current state first"
    APP_ROOT="$APP_ROOT" "$SCRIPT_DIR/backup.sh"
    if [ -L "$APP_ROOT/current" ]; then
        (cd "$APP_ROOT/current/backend" && php artisan down --retry=60) || true
    fi
else
    log "Drill restore into scratch database $TARGET_DB (production untouched)"
    # The app user may not CREATE DATABASE; use sudo mysql for the drill DB
    # and grant the app user access so the restored data can be inspected.
    sudo mysql -e "CREATE DATABASE IF NOT EXISTS \`$TARGET_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                   GRANT ALL PRIVILEGES ON \`$TARGET_DB\`.* TO '$DB_USERNAME'@'127.0.0.1';
                   FLUSH PRIVILEGES;"
fi

log "Restoring $DUMP_FILE -> $TARGET_DB"
gunzip -c "$DUMP_FILE" | mysql_cmd "$TARGET_DB"

if [ "$TARGET_DB" = "$PROD_DB" ]; then
    (cd "$APP_ROOT/current/backend" \
        && php artisan migrate --force \
        && php artisan config:cache \
        && php artisan up)
    sudo -n systemctl reload php8.3-fpm 2>/dev/null \
        || log "WARNING: reload php8.3-fpm manually"
    sudo -n systemctl restart dinozlink-queue.service 2>/dev/null || true
    log "Production restore complete. Run healthcheck.sh now."
else
    TABLES="$(mysql_cmd -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$TARGET_DB';")"
    log "Drill restore complete: $TABLES tables in $TARGET_DB"
    log "Inspect it, then drop it: sudo mysql -e 'DROP DATABASE \`$TARGET_DB\`'"
fi

#!/usr/bin/env bash
# DinozLink production deploy (release-directory model, idempotent).
#
# Run ON THE VPS as the deploy user "dinozlink":
#   REPO_URL=git@github.com:aldinotrby/dinozlink-web.git REF=main \
#     /var/www/dinozlink/deploy/scripts/deploy.sh
#
# Layout:
#   /var/www/dinozlink/
#     releases/<timestamp>/   one full checkout per deploy (backend+frontend)
#     current -> releases/<timestamp>
#     shared/backend/.env     production secrets (never in git)
#     shared/backend/storage/ uploads, logs, framework cache/sessions
#     shared/previous-release path of the release before the last deploy
#
# Safety properties:
#   - A failed build/migration never switches the `current` symlink.
#   - A database backup is taken before migrations (BACKUP_BEFORE_DEPLOY=1).
#   - Old releases are kept (KEEP_RELEASES) for instant symlink rollback.
#   - Migrations must stay backward-compatible with the previous release,
#     because rollback switches code only, never the database schema.
set -Eeuo pipefail

APP_ROOT="${APP_ROOT:-/var/www/dinozlink}"
REPO_URL="${REPO_URL:?Set REPO_URL, e.g. git@github.com:aldinotrby/dinozlink-web.git}"
REF="${REF:-main}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
BUILD_FRONTEND="${BUILD_FRONTEND:-1}"
BACKUP_BEFORE_DEPLOY="${BACKUP_BEFORE_DEPLOY:-1}"
MAINTENANCE="${MAINTENANCE:-1}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log() { printf '[deploy] %s\n' "$*"; }
die() { printf '[deploy] ERROR: %s\n' "$*" >&2; exit 1; }

mkdir -p "$APP_ROOT/releases" "$APP_ROOT/shared/backend/storage"
[ -f "$APP_ROOT/shared/backend/.env" ] \
    || die "Missing $APP_ROOT/shared/backend/.env (see deploy/env/backend.env.production.example)"

# One deploy at a time.
exec 9>"$APP_ROOT/.deploy.lock"
flock -n 9 || die "Another deploy is already running"

RELEASE_ID="$(date +%Y%m%d%H%M%S)"
RELEASE_DIR="$APP_ROOT/releases/$RELEASE_ID"
[ -e "$RELEASE_DIR" ] && RELEASE_DIR="${RELEASE_DIR}-$$"
PREVIOUS_RELEASE=""
[ -L "$APP_ROOT/current" ] && PREVIOUS_RELEASE="$(readlink -f "$APP_ROOT/current")"
SWITCHED=0
SUCCESS=0

cleanup() {
    [ "$SUCCESS" -eq 1 ] && return
    if [ "$SWITCHED" -eq 0 ]; then
        # Never leave production in maintenance mode after a failed deploy.
        if [ "$MAINTENANCE" = "1" ] && [ -n "$PREVIOUS_RELEASE" ] && [ -d "$PREVIOUS_RELEASE/backend" ]; then
            (cd "$PREVIOUS_RELEASE/backend" && "$PHP_BIN" artisan up) || true
        fi
        if [ -d "$RELEASE_DIR" ]; then
            log "Deploy failed before switch; removing incomplete release $RELEASE_DIR"
            rm -rf "$RELEASE_DIR"
        fi
    fi
}
trap cleanup EXIT

log "Cloning $REPO_URL @ $REF into $RELEASE_DIR"
git clone --quiet "$REPO_URL" "$RELEASE_DIR"
git -C "$RELEASE_DIR" checkout --quiet "$REF"
log "Commit: $(git -C "$RELEASE_DIR" rev-parse --short HEAD)"

# Shared state: secrets + storage survive across releases.
ln -sfn "$APP_ROOT/shared/backend/.env" "$RELEASE_DIR/backend/.env"
rm -rf "$RELEASE_DIR/backend/storage"
ln -sfn "$APP_ROOT/shared/backend/storage" "$RELEASE_DIR/backend/storage"
mkdir -p "$APP_ROOT/shared/backend/storage/app/public" \
         "$APP_ROOT/shared/backend/storage/framework/cache/data" \
         "$APP_ROOT/shared/backend/storage/framework/sessions" \
         "$APP_ROOT/shared/backend/storage/framework/views" \
         "$APP_ROOT/shared/backend/storage/logs" \
         "$RELEASE_DIR/backend/bootstrap/cache"

log "Installing backend dependencies (no-dev)"
(cd "$RELEASE_DIR/backend" && "$COMPOSER_BIN" install \
    --no-dev --no-interaction --prefer-dist --optimize-autoloader)

if [ "$BUILD_FRONTEND" = "1" ]; then
    command -v npm >/dev/null || die "npm not found; install Node 22 LTS or set BUILD_FRONTEND=0 with a prebuilt frontend/dist"
    log "Building frontend"
    if [ -f "$APP_ROOT/shared/frontend.env.production" ]; then
        cp "$APP_ROOT/shared/frontend.env.production" \
           "$RELEASE_DIR/frontend/.env.production"
    elif [ -f "$RELEASE_DIR/deploy/env/frontend.env.production.example" ]; then
        cp "$RELEASE_DIR/deploy/env/frontend.env.production.example" \
           "$RELEASE_DIR/frontend/.env.production"
    fi
    (cd "$RELEASE_DIR/frontend" && npm ci --no-audit --no-fund && npm run build)
fi
[ -f "$RELEASE_DIR/frontend/dist/index.html" ] \
    || die "frontend/dist/index.html missing; build the frontend or check BUILD_FRONTEND"

# Caches are per-release and rebuilt every deploy (idempotent).
(cd "$RELEASE_DIR/backend" && "$PHP_BIN" artisan config:cache \
    && "$PHP_BIN" artisan route:cache \
    && "$PHP_BIN" artisan view:cache \
    && "$PHP_BIN" artisan event:cache)

if [ "$BACKUP_BEFORE_DEPLOY" = "1" ] && [ -n "$PREVIOUS_RELEASE" ]; then
    log "Backing up database before migrations"
    APP_ROOT="$APP_ROOT" "$SCRIPT_DIR/backup.sh"
fi

if [ "$MAINTENANCE" = "1" ] && [ -n "$PREVIOUS_RELEASE" ]; then
    log "Enabling maintenance mode on current release"
    (cd "$PREVIOUS_RELEASE/backend" && "$PHP_BIN" artisan down --retry=30) || true
fi

log "Running migrations"
(cd "$RELEASE_DIR/backend" && "$PHP_BIN" artisan migrate --force)
(cd "$RELEASE_DIR/backend" && "$PHP_BIN" artisan storage:link --force >/dev/null 2>&1 || true)

# Atomic switch of the current symlink.
ln -sfn "$RELEASE_DIR" "$APP_ROOT/current.next"
mv -Tf "$APP_ROOT/current.next" "$APP_ROOT/current"
SWITCHED=1
[ -n "$PREVIOUS_RELEASE" ] && printf '%s\n' "$PREVIOUS_RELEASE" > "$APP_ROOT/shared/previous-release"
log "current -> $RELEASE_DIR"

if [ "$MAINTENANCE" = "1" ]; then
    (cd "$RELEASE_DIR/backend" && "$PHP_BIN" artisan up) || true
fi

# OPcache has validate_timestamps=0, so FPM must reload to see new code.
# Requires a narrow sudoers rule for user dinozlink (see runbook); failure
# here is a warning, not a failed deploy, but MUST be fixed before traffic.
if ! sudo -n systemctl reload php8.3-fpm 2>/dev/null; then
    log "WARNING: could not reload php8.3-fpm (sudo rule missing?). Run: sudo systemctl reload php8.3-fpm"
fi
if systemctl list-unit-files dinozlink-queue.service >/dev/null 2>&1; then
    sudo -n systemctl restart dinozlink-queue.service 2>/dev/null \
        || log "WARNING: could not restart dinozlink-queue; run: sudo systemctl restart dinozlink-queue"
fi

# Health gate: /up on the dashboard domain (override with HEALTHCHECK_URLS).
if [ -n "${HEALTHCHECK_URLS:-}" ]; then
    "$SCRIPT_DIR/healthcheck.sh" || die "Health check failed after deploy; consider rollback.sh"
fi

# Prune old releases, always keeping current + previous.
log "Pruning releases (keep $KEEP_RELEASES)"
cd "$APP_ROOT/releases"
ls -1dt -- */ 2>/dev/null | tail -n "+$((KEEP_RELEASES + 1))" | while read -r old; do
    old_path="$APP_ROOT/releases/${old%/}"
    if [ "$old_path" != "$RELEASE_DIR" ] && [ "$old_path" != "$PREVIOUS_RELEASE" ]; then
        rm -rf "$old_path"
    fi
done

SUCCESS=1
log "Deploy complete: $RELEASE_ID ($(git -C "$RELEASE_DIR" rev-parse --short HEAD))"

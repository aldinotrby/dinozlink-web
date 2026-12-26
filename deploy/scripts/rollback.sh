#!/usr/bin/env bash
# DinozLink rollback: switch `current` back to the previous release.
#
#   /var/www/dinozlink/deploy/scripts/rollback.sh [release-dir]
#
# Without arguments it uses shared/previous-release (written by deploy.sh).
# This rolls back CODE ONLY. Database migrations are not reversed; that is
# why deploy.sh requires backward-compatible migrations. If a migration
# itself broke production, restore the pre-deploy backup instead
# (restore.sh) and accept the data written since that backup is lost.
set -Eeuo pipefail

APP_ROOT="${APP_ROOT:-/var/www/dinozlink}"
log() { printf '[rollback] %s\n' "$*"; }
die() { printf '[rollback] ERROR: %s\n' "$*" >&2; exit 1; }

[ -L "$APP_ROOT/current" ] || die "No current release symlink at $APP_ROOT/current"
CURRENT_RELEASE="$(readlink -f "$APP_ROOT/current")"

TARGET="${1:-}"
if [ -z "$TARGET" ]; then
    [ -f "$APP_ROOT/shared/previous-release" ] \
        || die "No shared/previous-release recorded; pass a release dir explicitly"
    TARGET="$(cat "$APP_ROOT/shared/previous-release")"
fi
[ -d "$TARGET/backend" ] || die "Target release not found: $TARGET"
[ "$TARGET" != "$CURRENT_RELEASE" ] || die "Target is already the current release"

log "Rolling back: $CURRENT_RELEASE -> $TARGET"
ln -sfn "$TARGET" "$APP_ROOT/current.next"
mv -Tf "$APP_ROOT/current.next" "$APP_ROOT/current"
# Record where we came from so a second rollback rolls forward again.
printf '%s\n' "$CURRENT_RELEASE" > "$APP_ROOT/shared/previous-release"

(cd "$TARGET/backend" && php artisan up) || true
sudo -n systemctl reload php8.3-fpm 2>/dev/null \
    || log "WARNING: could not reload php8.3-fpm; run: sudo systemctl reload php8.3-fpm"
sudo -n systemctl restart dinozlink-queue.service 2>/dev/null \
    || log "WARNING: could not restart dinozlink-queue"

if [ -n "${HEALTHCHECK_URLS:-}" ]; then
    "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/healthcheck.sh" \
        || die "Health check failed after rollback; investigate before serving traffic"
fi
log "Rollback complete. Remember: database schema was NOT rolled back."

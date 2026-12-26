#!/usr/bin/env bash
# DinozLink health check: HTTP endpoints + local services + disk.
# Exits non-zero if anything fails; suitable for cron + alert hook.
#
#   HEALTHCHECK_URLS="https://app.dinozlink.com/up=200 https://dinozlink.com/=200 https://dinozlink.link/=302" \
#     /var/www/dinozlink/deploy/scripts/healthcheck.sh
#
# Each entry is URL=EXPECTED_HTTP_STATUS. Defaults below use the placeholder
# domains; override HEALTHCHECK_URLS with the final domains in cron/deploy.
#
# Cron example (every 5 minutes, alert via your own command):
#   */5 * * * * HEALTHCHECK_URLS="..." ALERT_CMD='curl -fsS https://hc-ping.com/<uuid>/fail' \
#     /var/www/dinozlink/deploy/scripts/healthcheck.sh >> /var/log/dinozlink/healthcheck.log 2>&1
set -uo pipefail

HEALTHCHECK_URLS="${HEALTHCHECK_URLS:-https://app.dinozlink.com/up=200 https://dinozlink.com/=200 https://dinozlink.link/=302}"
DISK_WARN_PERCENT="${DISK_WARN_PERCENT:-85}"
FAILURES=0

log() { printf '[health] %s\n' "$*"; }

for entry in $HEALTHCHECK_URLS; do
    url="${entry%=*}"
    expected="${entry##*=}"
    code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 15 "$url" 2>/dev/null || echo 000)"
    if [ "$code" = "$expected" ]; then
        log "OK   $url -> $code"
    else
        log "FAIL $url -> $code (expected $expected)"
        FAILURES=$((FAILURES + 1))
    fi
done

# Local services (only when systemctl exists, i.e. on the VPS).
if command -v systemctl >/dev/null 2>&1; then
    for unit in nginx php8.3-fpm mysql dinozlink-queue; do
        if systemctl is-active --quiet "$unit" 2>/dev/null; then
            log "OK   service $unit active"
        else
            log "FAIL service $unit not active"
            FAILURES=$((FAILURES + 1))
        fi
    done
fi

# Disk headroom on the app filesystem.
DISK_USED="$(df -P /var/www/dinozlink 2>/dev/null | awk 'NR==2 {gsub("%","",$5); print $5}')"
if [ -n "${DISK_USED:-}" ]; then
    if [ "$DISK_USED" -lt "$DISK_WARN_PERCENT" ]; then
        log "OK   disk ${DISK_USED}% used"
    else
        log "FAIL disk ${DISK_USED}% used (warn at ${DISK_WARN_PERCENT}%)"
        FAILURES=$((FAILURES + 1))
    fi
fi

if [ "$FAILURES" -gt 0 ]; then
    log "$FAILURES check(s) failed"
    [ -n "${ALERT_CMD:-}" ] && bash -c "$ALERT_CMD" || true
    exit 1
fi
log "All checks passed"

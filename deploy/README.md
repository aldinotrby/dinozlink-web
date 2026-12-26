# deploy/ — Template & Skrip Produksi DinozLink

Template konfigurasi dan skrip untuk deployment VPS dual-domain.
Runbook lengkap: [`docs/deployment/README.md`](../docs/deployment/README.md);
operasi harian: [`docs/deployment/operations.md`](../docs/deployment/operations.md);
hasil cek domain: [`docs/deployment/domain-check-2026-12-26.md`](../docs/deployment/domain-check-2026-12-26.md).

Domain di semua template adalah **placeholder** (`dinozlink.com` untuk
aplikasi/dashboard, `dinozlink.link` untuk shortlink) dan belum dibeli saat
template ini ditulis. Ganti dengan domain final sebelum install.

## Peta file → tujuan install di VPS (Ubuntu 24.04)

| File | Tujuan | Catatan |
|---|---|---|
| `nginx/dinozlink.conf.example` | `/etc/nginx/sites-available/dinozlink.conf` (+ symlink `sites-enabled/`) | Render `__APP_DOMAIN__`/`__SHORT_DOMAIN__` dengan `sed` (contoh di header file) |
| `nginx/dinozlink-rate-limit.conf.example` | `/etc/nginx/conf.d/dinozlink-rate-limit.conf` | Konteks `http{}`: zona `limit_req`/`limit_conn`, `server_tokens off` |
| `nginx/dinozlink-laravel-snippet.conf.example` | `/etc/nginx/snippets/dinozlink-laravel.conf` | FastCGI ke backend; memaku `SCRIPT_NAME=/index.php` agar routing API benar |
| `php-fpm/dinozlink-pool.conf.example` | `/etc/php/8.3/fpm/pool.d/dinozlink.conf` | Pool user `dinozlink`, socket `php8.3-fpm-dinozlink.sock`, OPcache produksi |
| `systemd/dinozlink-queue.service` | `/etc/systemd/system/` | Worker queue database; restart otomatis tiap deploy |
| `systemd/dinozlink-scheduler.service` + `.timer` | `/etc/systemd/system/` | `schedule:run` tiap menit |
| `supervisor/dinozlink-queue.conf.example` | `/etc/supervisor/conf.d/dinozlink-queue.conf` | **Alternatif** systemd queue — pilih satu saja |
| `env/backend.env.production.example` | `/var/www/dinozlink/shared/backend/.env` (chmod 600) | Secret digenerate di server, tidak pernah di-commit |
| `env/frontend.env.production.example` | `frontend/.env.production` saat build | `VITE_API_BASE_URL` kosong = same-origin |
| `mysql/create-database.sql.example` | dijalankan sekali via `sudo mysql < ...` | Ganti placeholder password dulu |
| `logrotate/dinozlink.example` | `/etc/logrotate.d/dinozlink` | Log queue/scheduler/backup + PHP-FPM pool |
| `fail2ban/jail.local.example` | `/etc/fail2ban/jail.local` | sshd + nginx-limit-req + nginx-botsearch |

## Skrip (`scripts/`, dijalankan di VPS sebagai user `dinozlink`)

| Skrip | Fungsi |
|---|---|
| `deploy.sh` | Deploy idempotent model release: clone → composer → build frontend → backup → maintenance → migrate → switch symlink atomik → reload FPM/queue → health check → prune. Kegagalan sebelum switch tidak mengganggu release aktif. |
| `rollback.sh` | Kembali ke release sebelumnya (kode saja; skema DB tidak mundur). |
| `backup.sh` | Dump MySQL + arsip storage + checksum + retensi + hook offsite `OFFSITE_CMD`. Aman untuk cron. |
| `restore.sh` | Restore dump (wajib `CONFIRM=RESTORE_DINOZLINK`); mode drill via `TARGET_DB=...` tanpa menyentuh produksi. |
| `healthcheck.sh` | Cek HTTP endpoint + service systemd + disk; exit non-zero bila gagal; hook `ALERT_CMD`. |

Semua skrip lolos `bash -n`. Variabel lingkungan dan contoh pemakaian ada di
header masing-masing skrip.

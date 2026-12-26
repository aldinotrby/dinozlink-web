# Operasi Produksi DinozLink

Pasangan dari [runbook deployment](README.md). Semua perintah diasumsikan
di VPS sebagai user `dinozlink` (kecuali yang memakai `sudo`), layout
`/var/www/dinozlink/{releases,current,shared}`, skrip di
`/var/www/dinozlink/deploy/scripts/`.

## Backup

`backup.sh` membuat dump MySQL (`--single-transaction`, gzip) + arsip
`shared/backend/storage/app` + file checksum `.sha256` di
`/var/backups/dinozlink` (mode 700), memangkas yang lebih tua dari
`RETENTION_DAYS` (default 14 hari).

```bash
# Manual
/var/www/dinozlink/deploy/scripts/backup.sh

# Cron harian 02:15 (crontab user dinozlink) + salinan offsite
15 2 * * * OFFSITE_CMD='rclone copy /var/backups/dinozlink remote:dinozlink-backups' /var/www/dinozlink/deploy/scripts/backup.sh >> /var/log/dinozlink/backup.log 2>&1
```

Aturan main:

- **Offsite wajib.** Backup yang hanya ada di VPS yang sama hilang bersama
  VPS-nya. `OFFSITE_CMD` diisi setelah user memilih target (object storage,
  rclone remote, dsb.) — itu blocker user, lihat runbook.
- `.env` **tidak** ikut backup otomatis karena berisi secret. Simpan salinan
  terenkripsi terpisah (mis. `age`/`gpg` ke penyimpanan pribadi user) setiap
  kali secret berubah. Tanpa `APP_KEY` yang sama, restore database saja
  tidak cukup untuk sesi/data terenkripsi.
- `deploy.sh` otomatis menjalankan backup sebelum migrasi
  (`BACKUP_BEFORE_DEPLOY=1`), jadi selalu ada titik pulih pra-deploy.
- Pantau ukuran dump dari waktu ke waktu; dump yang tiba-tiba menyusut
  drastis adalah tanda masalah, bukan kabar baik.

## Restore & restore drill

```bash
# Drill (bulanan + setiap perubahan kebijakan backup): pulihkan ke DB
# sementara, produksi tidak disentuh. Script mencetak jumlah tabel hasil.
TARGET_DB=dinozlink_restore_test CONFIRM=RESTORE_DINOZLINK \
  /var/www/dinozlink/deploy/scripts/restore.sh \
  /var/backups/dinozlink/dinozlink-db-YYYYMMDD-HHMMSS.sql.gz
# Periksa isinya, lalu hapus: sudo mysql -e 'DROP DATABASE dinozlink_restore_test'

# Restore produksi (destruktif): script mem-backup keadaan saat ini dulu,
# menyalakan maintenance mode, restore, migrate, lalu online lagi.
CONFIRM=RESTORE_DINOZLINK \
  /var/www/dinozlink/deploy/scripts/restore.sh \
  /var/backups/dinozlink/dinozlink-db-YYYYMMDD-HHMMSS.sql.gz
```

Checksum diverifikasi otomatis bila file `.sha256` pasangannya ada.
Storage dipulihkan manual bila perlu:
`tar -xzf dinozlink-storage-<stamp>.tar.gz -C /var/www/dinozlink/shared/backend/storage`.

## Rollback

```bash
/var/www/dinozlink/deploy/scripts/rollback.sh            # ke release sebelumnya
/var/www/dinozlink/deploy/scripts/rollback.sh /var/www/dinozlink/releases/<id>
```

Rollback menukar symlink `current`, reload PHP-FPM, restart queue, dan
(menjalankan health check bila `HEALTHCHECK_URLS` diset). **Skema database
tidak ikut mundur** — karena itu migrasi wajib backward-compatible. Bila
yang rusak adalah migrasinya sendiri, jalurnya adalah restore backup
pra-deploy, dengan konsekuensi data sejak backup itu hilang; putuskan
secara sadar, jangan refleks.

## Health check & monitoring

```bash
HEALTHCHECK_URLS="https://app.dinozlink.com/up=200 https://dinozlink.com/=200 https://dinozlink.link/=302" \
  /var/www/dinozlink/deploy/scripts/healthcheck.sh
```

Memeriksa status HTTP endpoint, service systemd (`nginx`, `php8.3-fpm`,
`mysql`, `dinozlink-queue`), dan sisa disk (peringatan ≥ 85%). Exit
non-zero bila ada yang gagal.

```bash
# Cron tiap 5 menit + hook alert (ganti URL/UUID dengan milik user)
*/5 * * * * HEALTHCHECK_URLS="..." ALERT_CMD='curl -fsS https://hc-ping.com/<uuid>/fail' /var/www/dinozlink/deploy/scripts/healthcheck.sh >> /var/log/dinozlink/healthcheck.log 2>&1
```

Cron lokal tidak bisa melaporkan VPS yang mati total — pasang juga monitor
**eksternal** (uptime checker) ke `https://app.<domain>/up` dan landing.
Akun/layanan monitoring adalah keputusan user.

Yang juga perlu dipantau berkala: `php artisan queue:failed` (job gagal),
`df -h`, `free -h`, masa berlaku sertifikat (`certbot certificates`),
dan log error Laravel/Nginx (lihat bawah).

## Log & rotasi

| Log | Lokasi | Rotasi |
|---|---|---|
| Nginx access/error per vhost | `/var/log/nginx/dinozlink-*.log` | logrotate bawaan Ubuntu |
| Laravel | `shared/backend/storage/logs/laravel-YYYY-MM-DD.log` | `LOG_STACK=daily`, dipangkas Laravel |
| Queue / scheduler / backup / healthcheck | `/var/log/dinozlink/*.log` | `deploy/logrotate/dinozlink.example` (14 hari) |
| PHP-FPM pool slow/error | `/var/log/php8.3-fpm-dinozlink.*.log` | idem |
| systemd journal | `journalctl -u dinozlink-queue -u php8.3-fpm -u nginx` | journald |

Jangan menaikkan `LOG_LEVEL` ke `debug` di produksi kecuali sesaat untuk
diagnosis; log debug membengkak dan bisa memuat data sensitif.

## Queue & scheduler

```bash
systemctl status dinozlink-queue
journalctl -u dinozlink-queue -f
cd /var/www/dinozlink/current/backend && php artisan queue:failed
php artisan queue:retry all        # setelah penyebab gagal diperbaiki
systemctl list-timers dinozlink-scheduler.timer
```

Saat ini belum ada job/scheduled task di kode; worker idle itu normal.
`deploy.sh` me-restart worker setiap deploy agar tidak menjalankan kode lama.

## Keamanan rutin

- `unattended-upgrades` untuk patch keamanan; reboot terjadwal bila kernel
  diperbarui (umumnya `needrestart`/file `/var/run/reboot-required`).
- UFW hanya membuka SSH + 80/443; MySQL tidak terekspos.
- Fail2ban: `sudo fail2ban-client status sshd` / `nginx-limit-req`.
  IP yang ter-ban keliru: `sudo fail2ban-client set sshd unbanip <ip>`.
- Rotasi secret bila dicurigai bocor: password DB (ubah di MySQL + `.env` +
  `config:cache` + reload FPM), `VISITOR_HASH_KEY` (meng-reset dedup
  visitor — terima konsekuensinya), `APP_KEY` (menginvalidasi sesi semua
  user — langkah terakhir).
- Tinjau berkala: user dengan akses sudo/SSH, deploy key GitHub, akun
  registrar & provider VPS (2FA aktif, auto-renew domain aktif).

## Playbook insiden singkat

**Domain shortlink kena flag Safe Browsing / filter spam.**
Dashboard & landing tetap hidup (itulah gunanya dual-domain). Cari link
penyebab di log/admin, nonaktifkan link + akunnya, ajukan review ke Google
Safe Browsing, dan siapkan domain redirect pengganti: beli domain baru →
DNS → sertifikat → render ulang vhost shortlink → ubah
`SHORTLINK_BASE_URL` di `.env` + `config:cache`. Link lama di domain lama
tetap diarahkan selama domain lama masih dipegang.

**Situs 502 Bad Gateway.** PHP-FPM mati/pool penuh:
`systemctl status php8.3-fpm`, `journalctl -u php8.3-fpm -n 100`,
cek slow log pool; restart FPM bila perlu. Bila berulang, naikkan
`pm.max_children` setelah memastikan RAM cukup.

**Disk penuh.** `df -h`, `du -sh /var/www/dinozlink/releases/* /var/backups/dinozlink /var/log/*`.
Pangkas release lama/backup kedaluwarsa/log; periksa log Laravel yang
membengkak (biasanya error berulang yang harus diperbaiki akarnya).

**Database tidak bisa diakses.** `systemctl status mysql`,
`journalctl -u mysql -n 100`; periksa disk (MySQL berhenti menulis saat
disk penuh) sebelum mengutak-atik konfigurasi.

**Sertifikat kedaluwarsa.** `certbot renew --dry-run` untuk diagnosis;
penyebab umum: DNS berubah, port 80 tertutup firewall, webroot salah.
Setelah pulih, pastikan `certbot.timer` aktif.

**Traffic abuse membanjiri interstitial.** Rate limit Nginx + throttle
Laravel adalah garis pertama; naikkan ketegasan `limit_req` vhost shortlink
dan periksa pola IP/ASN di access log sebelum memblokir rentang besar
(jangan memblokir IP bersama NAT operator seluler secara membabi buta).

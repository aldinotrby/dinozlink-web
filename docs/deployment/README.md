# Runbook Deployment Produksi DinozLink (VPS Dual-Domain)

> Status: **persiapan, belum deploy.** Domain belum dibeli, VPS belum dipilih.
> Semua nama domain di dokumen dan template `deploy/` adalah **placeholder**:
> `dinozlink.com` (aplikasi) dan `dinozlink.link` (shortlink), berdasarkan
> cek publik 26 Des 2026 — lihat [domain-check-2026-12-26.md](domain-check-2026-12-26.md).
> Ganti placeholder dengan domain final sebelum go-live.
>
> Operasi harian (backup/restore, rollback, health check, insiden):
> [operations.md](operations.md). Peta file template → lokasi install:
> [`deploy/README.md`](../../deploy/README.md).

## Asumsi

- **Ubuntu 24.04 LTS** di satu VPS (mulai 2 vCPU / 4 GB RAM / 40 GB SSD;
  interstitial + countdown itu ringan, yang berat adalah abuse traffic).
- Stack mengikuti repo: **Laravel 13 / PHP 8.3** (`backend/`), **React 19 +
  Vite** (`frontend/`, build statis), **MySQL 8**, Nginx + PHP-FPM.
- Session/cache/queue memakai **database** (sesuai `.env.example`); Redis
  belum diperlukan di MVP.
- Deploy dari git (repo `aldinotrby/dinozlink-web`), model release directory
  + symlink `current`, skrip di `deploy/scripts/`.
- Belum ada job antrean khusus maupun scheduled task di kode saat ini; worker dan
  scheduler tetap disiapkan agar fitur berikutnya tidak butuh infra baru.

## Arsitektur dual-domain

Satu backend Laravel, tiga wajah publik. Pemisahan ini disengaja: domain
shortlink adalah yang paling berisiko kena flag Safe Browsing/filter spam
karena dipakai membagikan link pihak ketiga — kalau domain itu bermasalah,
dashboard dan landing tidak ikut tumbang dan domain redirect bisa diganti
tanpa menyentuh akun publisher.

| Host | Isi | Catatan |
|---|---|---|
| `https://dinozlink.com` | Landing, `/legal/*`, `/report-abuse` (Laravel Blade) | `/api` dan `/sanctum` **404** di sini |
| `https://app.dinozlink.com` | Dashboard React (statis) + `/api/*` + `/sanctum/*` + `/up` | Same-origin → cookie Sanctum first-party, tanpa CORS |
| `https://dinozlink.link` | **Hanya** `GET /{code}` (interstitial) dan `POST /{code}/continue` | Root `/` redirect ke landing; API/legal/dashboard/health tidak diekspos |
| `www.*` (kedua domain) | Redirect 301 ke apex | |

Konsekuensi konfigurasi (sudah tercermin di
`deploy/env/backend.env.production.example`):

- `APP_URL=https://app.dinozlink.com` (agar tautan verifikasi email bertanda tangan masuk ke origin yang mengekspos `/api`), `FRONTEND_URL=https://app.dinozlink.com`,
  `SHORTLINK_BASE_URL=https://dinozlink.link`.
- `SANCTUM_STATEFUL_DOMAINS=app.dinozlink.com` dan
  `CORS_ALLOWED_ORIGINS=https://app.dinozlink.com` — **hanya** dashboard.
- `SESSION_DOMAIN=null` (cookie host-only di `app.*`),
  `SESSION_SECURE_COOKIE=true`. Cookie sesi tidak pernah terkirim ke domain
  shortlink.
- Frontend dibangun dengan `VITE_API_BASE_URL` kosong (relatif, same-origin).

## Blocker / keputusan user sebelum deploy

1. **Domain final dibeli** (rekomendasi: `dinozlink.com` + `dinozlink.link`,
   alternatif short: `dinoz.link`) + registrar lock, auto-renew, 2FA registrar.
2. **VPS dipilih & dibeli** (provider, region terdekat Indonesia/Singapura,
   ukuran). Dokumen ini tidak memilihkan provider.
3. **Jalur HTTPS**: Certbot langsung (rekomendasi awal) atau Cloudflare
   proxy — jalur Cloudflare terblokir perubahan kode, lihat bagian HTTPS.
4. **SMTP/email** untuk `hello@<domain>`, verifikasi email, dan reset password:
   provider + kredensial dari user. Aplikasi berjalan dengan `MAIL_MAILER=log`
   sebelum SMTP siap, tetapi enforcement verifikasi email jangan diaktifkan.
   Lihat `docs/ACCOUNT_SECURITY.md`.
5. **Penyimpanan backup offsite** (object storage/rclone target) + akun
   monitoring eksternal (uptime) — kredensial dari user.
6. Kredensial admin pertama (`ADMIN_EMAIL`/`ADMIN_PASSWORD` seeder) dan
   keputusan jaringan iklan/sponsor — di luar cakupan runbook ini.

## 1. Provisioning VPS (Ubuntu 24.04)

Jalankan sebagai root/sudo pada VPS baru. Ganti `<port-ssh>` bila memakai
port SSH non-standar (opsional; yang wajib adalah key-only + fail2ban).

```bash
# User deploy khusus (tanpa password login, sudo terbatas di langkah 3)
adduser --disabled-password --gecos "" dinozlink
mkdir -p /home/dinozlink/.ssh
cp ~/.ssh/authorized_keys /home/dinozlink/.ssh/   # sesuaikan sumber key
chown -R dinozlink:dinozlink /home/dinozlink/.ssh
chmod 700 /home/dinozlink/.ssh && chmod 600 /home/dinozlink/.ssh/authorized_keys

# SSH hardening: key-only, no root login
sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
systemctl restart ssh

timedatectl set-timezone Asia/Jakarta
apt-get update && apt-get -y upgrade
apt-get install -y nginx mysql-server php8.3-fpm php8.3-cli php8.3-mysql \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath \
  php8.3-intl php8.3-opcache unzip git curl ufw fail2ban certbot \
  python3-certbot-nginx unattended-upgrades
dpkg-reconfigure -plow unattended-upgrades   # security update otomatis

# Composer 2 (verifikasi installer dari getcomposer.org)
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Node 22 LTS hanya untuk build frontend saat deploy
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt-get install -y nodejs
```

Catatan: PHP harus 8.3+ (syarat `composer.json` `^8.3`; Ubuntu 24.04
menyediakan 8.3). Ekstensi `mbstring` wajib. Bila RAM ≤ 2 GB, tambahkan
swap 2 GB agar `npm run build`/`composer install` tidak OOM.

### Firewall + fail2ban

```bash
ufw default deny incoming
ufw default allow outgoing
ufw allow OpenSSH
ufw allow 'Nginx Full'        # 80 + 443
ufw enable
```

MySQL **tidak** dibuka ke internet (bind `127.0.0.1`, default Ubuntu).
Pasang jail fail2ban dari `deploy/fail2ban/jail.local.example` ke
`/etc/fail2ban/jail.local` (isi `ignoreip` dengan IP admin bila statis),
lalu `systemctl enable --now fail2ban`.

## 2. MySQL

```bash
# Ganti __GANTI_PASSWORD_DB__ di file SQL dengan password hasil generate:
openssl rand -base64 32
sudo mysql < deploy/mysql/create-database.sql.example
```

User aplikasi `dinozlink@127.0.0.1` hanya berhak atas database `dinozlink`.
Jangan memakai root MySQL di `.env`. Backup memakai user yang sama
(`mysqldump --single-transaction`, tanpa lock tabel InnoDB).

## 3. Layout direktori & izin

```bash
mkdir -p /var/www/dinozlink/{releases,shared/backend/storage} \
         /var/log/dinozlink /var/backups/dinozlink /var/www/certbot
chown -R dinozlink:dinozlink /var/www/dinozlink /var/log/dinozlink /var/backups/dinozlink
chmod 700 /var/backups/dinozlink
# Nginx (www-data) perlu membaca file statis + menembus direktori:
usermod -aG dinozlink www-data   # lalu restart nginx & php8.3-fpm
```

Sudoers sempit agar `deploy.sh` bisa reload FPM dan restart queue tanpa
password (dan tidak bisa apa-apa lagi):

```bash
cat > /etc/sudoers.d/dinozlink-deploy <<'EOF'
dinozlink ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm, \
  /usr/bin/systemctl restart dinozlink-queue.service
EOF
chmod 440 /etc/sudoers.d/dinozlink-deploy
visudo -c
```

Deploy key git: buat keypair khusus di server
(`sudo -u dinozlink ssh-keygen -t ed25519`), daftarkan public key-nya sebagai
**read-only deploy key** di repo GitHub. Jangan memakai key pribadi user.

## 4. DNS

Setelah domain terbeli, arahkan ke IP VPS (TTL 300 saat masa transisi):

| Record | Nama | Nilai |
|---|---|---|
| A (+AAAA bila VPS punya IPv6) | `@` (dinozlink.com) | IP VPS |
| A | `www` | IP VPS |
| A | `app` | IP VPS |
| A | `@` (dinozlink.link) | IP VPS |
| A | `www` (dinozlink.link) | IP VPS |
| CAA | `@` kedua domain | `0 issue "letsencrypt.org"` (jalur Certbot) |

MX/SPF/DKIM/DMARC menyusul saat provider email dipilih; jangan menerbitkan
record email asal-asalan karena memengaruhi deliverability nanti.

## 5. Env produksi

```bash
cp deploy/env/backend.env.production.example /var/www/dinozlink/shared/backend/.env
chmod 600 /var/www/dinozlink/shared/backend/.env
chown dinozlink:dinozlink /var/www/dinozlink/shared/backend/.env
```

Isi yang wajib diganti: domain placeholder, `DB_PASSWORD`,
`VISITOR_HASH_KEY` (`openssl rand -hex 32`, stabil selamanya), dan
`APP_KEY` — generate **sebelum** deploy pertama agar ikut ter-cache dengan
benar, lalu **tidak pernah diganti** (menggantinya menginvalidasi sesi/data
terenkripsi):

```bash
echo "base64:$(openssl rand -base64 32)"   # tempel sebagai APP_KEY=...
```

`APP_DEBUG=false`, `LOG_LEVEL=warning` — jangan pernah `APP_DEBUG=true` di
produksi.

## 6. Install template konfigurasi

Peta lengkap ada di `deploy/README.md`. Ringkasnya:

```bash
# Nginx (render placeholder domain dulu)
sed -e 's/__APP_DOMAIN__/dinozlink.com/g' \
    -e 's/__SHORT_DOMAIN__/dinozlink.link/g' \
    deploy/nginx/dinozlink.conf.example \
  | sudo tee /etc/nginx/sites-available/dinozlink.conf >/dev/null
sudo ln -sfn /etc/nginx/sites-available/dinozlink.conf /etc/nginx/sites-enabled/
sudo cp deploy/nginx/dinozlink-rate-limit.conf.example /etc/nginx/conf.d/dinozlink-rate-limit.conf
sudo cp deploy/nginx/dinozlink-laravel-snippet.conf.example /etc/nginx/snippets/dinozlink-laravel.conf
sudo rm -f /etc/nginx/sites-enabled/default

# PHP-FPM pool, systemd queue/scheduler, logrotate
sudo cp deploy/php-fpm/dinozlink-pool.conf.example /etc/php/8.3/fpm/pool.d/dinozlink.conf
sudo cp deploy/systemd/dinozlink-queue.service deploy/systemd/dinozlink-scheduler.* /etc/systemd/system/
sudo cp deploy/logrotate/dinozlink.example /etc/logrotate.d/dinozlink
sudo systemctl daemon-reload
sudo systemctl enable --now php8.3-fpm nginx mysql dinozlink-queue.service dinozlink-scheduler.timer
```

Alternatif supervisor untuk queue tersedia di
`deploy/supervisor/dinozlink-queue.conf.example` — pilih **satu**
(systemd direkomendasikan), jangan keduanya.

## 7. HTTPS

### Jalur A — Certbot langsung (rekomendasi awal)

DNS menunjuk langsung ke VPS (tanpa proxy). IP asli pengunjung terlihat
Nginx/Laravel, sehingga throttle per-IP dan hash visitor anti-fraud bekerja
benar tanpa perubahan kode.

```bash
sudo certbot certonly --webroot -w /var/www/certbot \
  -d dinozlink.com -d www.dinozlink.com -d app.dinozlink.com
sudo certbot certonly --webroot -w /var/www/certbot \
  -d dinozlink.link -d www.dinozlink.link
sudo nginx -t && sudo systemctl reload nginx
sudo certbot renew --dry-run        # pastikan auto-renew jalan
systemctl status certbot.timer
```

Sertifikat terpisah per domain agar rotasi/penggantian domain shortlink
tidak menyentuh sertifikat aplikasi. Setelah HTTPS terverifikasi di semua
host, aktifkan baris HSTS yang masih dikomentari di template Nginx.

### Jalur B — Cloudflare proxy (tunda sampai kode siap)

Cloudflare memberi CDN + mitigasi DDoS/bot, tetapi **saat ini terblokir**:
`backend/bootstrap/app.php` belum mengonfigurasi `trustProxies`, sehingga di
belakang proxy Cloudflare Laravel melihat IP edge Cloudflare sebagai IP
pengunjung — throttle per-IP, deteksi self-click, dan hash visitor jadi
salah. Mengaktifkan proxy sebelum itu diperbaiki akan merusak anti-fraud.

Bila nanti jalur ini dipilih, syaratnya:

1. Tambahkan `trustProxies` terbatas (hanya range Cloudflare) di backend +
   uji di staging. *(Perubahan kode di luar cakupan jalur deployment ini.)*
2. SSL/TLS mode **Full (Strict)** dengan Origin CA certificate — **jangan
   pernah Flexible** (origin HTTP = cookie sesi bisa bocor di jalur CF→origin).
3. Konfigurasi `real_ip` Nginx dengan range Cloudflare yang diperbarui
   berkala, dan pertimbangkan membatasi firewall 80/443 hanya ke range
   Cloudflare (dengan prosedur update range yang terdokumentasi).
4. Aturan cache: **bypass** untuk `app.*`, `/api/*`, dan seluruh domain
   shortlink (interstitial berisi token per-visitor, tidak boleh di-cache).

## 8. Deploy

Deploy pertama (sebagai user `dinozlink`; salin folder `deploy/` ke
`/var/www/dinozlink/deploy` atau jalankan dari checkout pertama):

```bash
REPO_URL=git@github.com:aldinotrby/dinozlink-web.git REF=main \
HEALTHCHECK_URLS="https://app.dinozlink.com/up=200 https://dinozlink.com/=200 https://dinozlink.link/=302" \
  /var/www/dinozlink/deploy/scripts/deploy.sh
```

Yang dilakukan `deploy.sh` (idempotent, aman diulang): clone release baru →
symlink `.env` + `storage` bersama → `composer install --no-dev` →
`npm ci && npm run build` frontend → cache config/route/view/event →
backup DB → maintenance mode → `migrate --force` → switch symlink `current`
secara atomik → reload PHP-FPM (OPcache `validate_timestamps=0`) → restart
queue → health check → prune release lama (simpan 5). Kegagalan sebelum
switch tidak mengubah release yang sedang melayani trafik, dan maintenance
mode dimatikan lagi otomatis.

Setelah deploy pertama saja, buat akun admin. Seeder membaca
`ADMIN_EMAIL`/`ADMIN_PASSWORD` lewat `env()`, yang bernilai null saat config
ter-cache — jadi cache harus dibersihkan sesaat:

```bash
# Isi ADMIN_EMAIL/ADMIN_PASSWORD di shared .env, lalu:
cd /var/www/dinozlink/current/backend
php artisan config:clear
php artisan db:seed --force
# Kosongkan lagi ADMIN_PASSWORD di shared .env, lalu kunci kembali:
php artisan config:cache
sudo systemctl reload php8.3-fpm
# Login sebagai admin dan ganti password-nya.
```

Salinan skrip di `/var/www/dinozlink/deploy` adalah salinan operasional;
segarkan dari release terbaru setelah deploy yang mengubah `deploy/`:
`rsync -a --delete /var/www/dinozlink/current/deploy/ /var/www/dinozlink/deploy/`.

Deploy berikutnya cukup menjalankan `deploy.sh` yang sama dengan `REF`
branch/tag/commit yang diinginkan. **Aturan migrasi:** setiap migrasi harus
backward-compatible dengan release sebelumnya (expand → migrate → contract),
karena rollback hanya menukar kode, bukan skema database.

## 9. Checklist verifikasi go-live

- [ ] `curl -I https://dinozlink.com/` → 200; `http://` → 301 ke HTTPS;
      `www` → 301 ke apex (kedua domain).
- [ ] `curl https://app.dinozlink.com/up` → 200.
- [ ] `curl -I https://dinozlink.link/` → 302 ke landing;
      `https://dinozlink.link/api/...` → 404;
      `https://dinozlink.com/api/...` → 404.
- [ ] Login dashboard berhasil; cookie sesi `Secure; HttpOnly; SameSite=Lax`
      dan hanya untuk host `app.*`.
- [ ] Buat shortlink uji → buka di domain shortlink → countdown →
      continue → sampai tujuan; event tercatat di dashboard.
- [ ] Kode tidak dikenal di domain shortlink → 404 (bukan 500).
- [ ] `systemctl status nginx php8.3-fpm mysql dinozlink-queue` aktif;
      `systemctl list-timers dinozlink-scheduler.timer` terjadwal.
- [ ] `deploy/scripts/healthcheck.sh` hijau; cron backup + healthcheck
      terpasang (lihat operations.md); restore drill pertama berhasil.
- [ ] `certbot renew --dry-run` sukses; HSTS diaktifkan setelahnya.
- [ ] `APP_DEBUG=false` terkonfirmasi (halaman error tidak membocorkan stack).

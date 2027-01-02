# DinozLink

![Versi](https://img.shields.io/badge/versi-1.7.0-0e8fa8)

DinozLink adalah platform shortlink termonetisasi untuk publisher Indonesia, terinspirasi model SafelinkU/ArahLink tetapi dibangun dengan statistik transparan, ledger saldo append-only, dan payout manual.

> **Status:** v1.7.0 — dapat dijalankan dan diuji secara lokal. Domain produksi dan hosting **belum aktif**. Tarif member bawaan adalah **CPM Rp35.000 per 1.000 klik valid hasil rekonsiliasi (Rp35 per klik), berlaku sama untuk trafik dari negara mana pun**; earning hanya lahir setelah pendapatan penyedia iklan direkonsiliasi; rata-rata pool di atas Rp35/klik kandidat menyetujui semua klik; rata-rata Rp35 atau lebih rendah memakai kuota sebagian proporsional `floor(total pool / Rp70)` (minimal 1 klik bila pool positif). Minimum withdrawal bawaan **Rp50.000**. Riwayat perubahan ada di [CHANGELOG.md](CHANGELOG.md).

## Arsitektur

```text
dinozlink-web/
├── backend/    Laravel 13, Sanctum SPA cookie, Blade landing + interstitial
├── frontend/   React 19, TypeScript, Vite, Tailwind CSS 4
├── docs/       Dokumentasi teknis dan strategi branch
├── SPEC.md     Keputusan produk dan batas MVP
├── CONTRIBUTING.md
└── README.md
```

- **Landing, legal, report abuse, dan halaman perantara** dirender server-side oleh Laravel Blade agar ringan dan tidak bergantung bundle React.
- **Dashboard publisher dan admin** adalah React SPA.
- **Autentikasi** memakai session cookie Laravel Sanctum. Token autentikasi tidak disimpan di `localStorage`.
- **Database target** MySQL untuk Laragon/produksi. Test otomatis memakai SQLite in-memory.
- **Slot iklan** memakai adapter `null` atau `manual`. Tidak ada integrasi jaringan iklan yang dikarang dan tidak ada AdSense di halaman interstitial.

## Fitur MVP

### Publisher

- Register (kata sandi minimal 8 karakter + huruf kapital + angka + simbol, wajib asal domisili/kota), login email atau Google, logout, profil, ganti kata sandi, verifikasi email memakai kode OTP 6 digit, dan reset kata sandi via email.
- 2FA TOTP khusus admin dengan recovery code sekali pakai.
- Cloudflare Turnstile opsional untuk register/login/forgot-password bila site key dan secret key dikonfigurasi.
- Buat/edit/hapus shortlink, alias khusus, judul, catatan, status, dan masa berlaku.
- Validasi URL http/https, reserved slug, anti-loop domain sendiri, serta blokir host privat/loopback/metadata dasar.
- Salin shortlink dan tampilkan QR code.
- Dashboard raw visit, klik valid, klik tidak valid, billable event, earning, dan saldo.
- Wallet IDR dengan saldo tersedia, pending, dan tereservasi.
- Withdrawal manual bank/e-wallet dengan minimum bawaan **Rp50.000**, reservasi saldo, dan pembatalan saat pending. **Email terverifikasi adalah syarat keras withdrawal**: member yang belum verifikasi OTP/Google/manual admin ditolak backend dan form WD terkunci.

### Redirect dan monetisasi

- Route shortlink `GET /{code}` dan `POST /{code}/continue`.
- Countdown divalidasi server memakai token hash dan nonce sekali pakai.
- Event dipisah menjadi `raw_visit`, `valid_click`, `invalid_click`, dan `billable_event`.
- Visitor disimpan sebagai hash HMAC; IP mentah tidak disimpan permanen di tabel event.
- Self-click, bot user-agent dasar, token dipakai ulang, dan visitor duplikat dalam jendela pengaturan tidak menjadi billable.
- Klik selesai menjadi kandidat menunggu rekonsiliasi. Klik dalam kuota persetujuan masuk earning `estimated`/saldo pending; admin mengonfirmasinya agar berpindah ke saldo tersedia.

### Admin

- Overview platform.
- Daftar pengguna, suspend, dan aktifkan kembali.
- Daftar shortlink, disable, flag, dan aktifkan.
- Konfirmasi earning estimasi.
- Antrean withdrawal: approve, processing, paid, rejected, failed; reject/failed mengembalikan dana melalui ledger.
- Report abuse publik dan moderasi laporan.
- Pengaturan CPM member (bawaan Rp35.000 = Rp35/klik valid), ambang persetujuan penuh (bawaan >Rp35/klik kandidat) dan pembagi kuota sebagian (bawaan Rp70), minimum withdrawal (bawaan Rp50.000)/biaya withdrawal, countdown, jendela duplikat, dan mode slot iklan.
- Preview dan rekonsiliasi kuota proporsional tiga penyedia (Monetag manual/CSV, HilltopAds dan Adsterra API belum terhubung), pencatatan payout penyedia yang benar-benar diterima, serta dashboard total keuangan dan kesesuaian trafik: raw/kandidat/terverifikasi, pendapatan dilaporkan vs kas cair, kewajiban member, margin pemilik, rasio cakupan kas, peringatan modal talangan, total per penyedia, dan ringkasan harian.
- Audit log append-only untuk aksi admin penting.

## Menjalankan secara lokal (VS Code, dua terminal)

Cara ini menjalankan backend dan frontend langsung dari VS Code tanpa virtual
host. Prasyarat: PHP 8.3 atau lebih baru, Composer, Node.js, dan MySQL aktif
(misalnya dari Laragon, cukup **Start MySQL** saja) dengan database bernama
`dinozlink`.

### Persiapan pertama kali

Terminal 1 — backend:

```powershell
cd dinozlink-web\backend
copy .env.example .env
composer install
php artisan key:generate
```

Edit `backend/.env` menjadi mode lokal dua terminal:

```dotenv
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://127.0.0.1:5173
SHORTLINK_BASE_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_DATABASE=dinozlink
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Admin DinozLink"
ADMIN_EMAIL=admin@dinozlink.test
ADMIN_PASSWORD=ganti-password-admin-yang-kuat
```

`SANCTUM_STATEFUL_DOMAINS` dan `CORS_ALLOWED_ORIGINS` bawaan `.env.example`
sudah mencakup `127.0.0.1:5173`, tidak perlu diubah. Lalu buat tabel dan
akun admin:

```powershell
php artisan migrate --seed
php artisan storage:link
```

Terminal 2 — frontend:

```powershell
cd dinozlink-web\frontend
copy .env.example .env
npm install
```

Edit `frontend/.env` agar proxy Vite mengarah ke backend artisan, bukan ke
virtual host Laragon:

```dotenv
VITE_API_BASE_URL=
VITE_BACKEND_URL=http://127.0.0.1:8000
```

### Menjalankan sehari-hari

Dua terminal harus berjalan bersamaan, jangan ditutup:

```powershell
# Terminal 1 — backend (Laravel)
cd dinozlink-web\backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2 — frontend (Vite)
cd dinozlink-web\frontend
npm run dev
```

Lalu buka di browser:

| Halaman | Alamat |
|---|---|
| Landing | `http://127.0.0.1:8000` |
| Dashboard | `http://127.0.0.1:5173` |
| Login | `http://127.0.0.1:5173/login` |
| Contoh shortlink | `http://127.0.0.1:8000/kodeanda` |

Penting:

- **Login selalu dari port 5173.** Membuka `http://127.0.0.1:8000/login`
  akan menampilkan "Tautan tidak ditemukan" karena di backend semua alamat
  `/{slug}` dibaca sebagai shortlink — itu perilaku yang benar, bukan error.
- **Jangan memakai port 8000 bergantian dengan aplikasi lain** (misalnya
  kasir Aldime Studio). Browser menyimpan cache dan service worker PWA per
  alamat `127.0.0.1:8000`, jadi aplikasi lama bisa tiba-tiba tampil lagi
  walaupun server yang berjalan sudah DinozLink. Bila itu terjadi: buka
  `http://127.0.0.1:8000`, tekan **F12** → tab **Application** →
  **Service Workers** → **Unregister**, lalu **Storage** →
  **Clear site data**, kemudian refresh.
- Berhenti menjalankan: tekan **Ctrl+C** di kedua terminal.
- Setelah `git pull` yang mengubah backend, jalankan `php artisan migrate`
  (bukan `migrate:fresh`) di folder `backend`. Jalankan juga
  `php artisan storage:link` sekali agar gambar sampul artikel hasil
  upload bisa diakses. Setelah pull yang mengubah
  frontend, jalankan `npm install` bila `package.json` berubah.

## Menjalankan di Laragon (virtual host)

### 1. Siapkan domain lokal

Di Laragon, buat virtual host:

| Domain | Document root / tujuan |
|---|---|
| `dinozlink.test` | `dinozlink-web/backend/public` |
| `go.dinozlink.test` | `dinozlink-web/backend/public` |

Domain kedua mensimulasikan domain redirect terpisah. Frontend development berjalan di `http://localhost:5173` dan Vite mem-proxy `/api` serta `/sanctum` ke `http://dinozlink.test`.

Pastikan Laragon memakai PHP 8.3 atau lebih baru dan MySQL aktif. Buat database bernama `dinozlink`.

### 2. Backend

```powershell
cd dinozlink-web\backend
copy .env.example .env
composer install
php artisan key:generate
```

Edit `backend/.env`, terutama:

```dotenv
APP_URL=http://dinozlink.test
FRONTEND_URL=http://localhost:5173
SHORTLINK_BASE_URL=http://go.dinozlink.test
DB_CONNECTION=mysql
DB_DATABASE=dinozlink
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Admin DinozLink"
ADMIN_EMAIL=admin@dinozlink.test
ADMIN_PASSWORD=ganti-password-admin-yang-kuat
```

Lalu jalankan:

```powershell
php artisan migrate --seed
```

Seeder tidak membuat admin bila `ADMIN_EMAIL` atau `ADMIN_PASSWORD` kosong. Jangan memakai password contoh di produksi.

### 3. Frontend

Terminal baru:

```powershell
cd dinozlink-web\frontend
copy .env.example .env
npm install
npm run dev
```

Buka:

- Landing: `http://dinozlink.test`
- Dashboard: `http://localhost:5173`
- Login admin: `http://localhost:5173/login`
- Contoh shortlink: `http://go.dinozlink.test/kodeanda`

## Alur mencoba MVP

1. Login sebagai admin dari `.env`.
2. Buka **Admin → Pengaturan**. Untuk pengujian cepat, countdown dapat diatur `0` detik. CPM member bawaan Rp35.000 setara Rp35 per klik valid hasil rekonsiliasi.
3. Logout, lalu daftar sebagai publisher.
4. Buat shortlink menuju URL publik, misalnya `https://example.com`.
5. Buka shortlink dari browser/incognito lain agar tidak terdeteksi self-click.
6. Selesaikan countdown dan lanjut ke tujuan.
7. Publisher melihat earning estimasi di saldo pending.
8. Admin membuka **Overview** dan mengonfirmasi earning.
9. Publisher memverifikasi email (kode OTP di Pengaturan → Keamanan akun), lalu mengajukan withdrawal setelah saldo tersedia mencapai minimum.
10. Admin memproses withdrawal menjadi approved/processing/paid, atau rejected/failed untuk melihat refund ledger.

## Verifikasi email OTP dan syarat withdrawal

Sejak v1.2.0 verifikasi email memakai **kode OTP 6 digit** yang dikirim ke
email akun: register mengirim kode otomatis, dan member dapat meminta kode
baru dari **Pengaturan → Keamanan akun → Kirim kode**. Kode berlaku
10 menit, sekali pakai, maksimal 5 percobaan salah, dan kirim ulang
dibatasi cooldown 60 detik. Login Google dengan email terverifikasi Google
juga menandai email terverifikasi, dan admin tetap dapat memverifikasi
manual dari panel admin.

**Withdrawal hanya dapat diajukan member yang emailnya terverifikasi.**
Backend menolak pengajuan member belum terverifikasi dengan
`403 email_verification_required` sebelum saldo direservasi, dan halaman
WD menampilkan banner syarat dengan form terkunci. Withdrawal lama yang
sudah pending tidak dibatalkan retroaktif. Mengganti email di Pengaturan
(wajib kata sandi saat ini) mereset status verifikasi dan mengirim OTP
baru ke alamat baru.

### Mengatur pengiriman email

Variabel di `backend/.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.contoh-penyedia.email
MAIL_PORT=587
MAIL_USERNAME=akun-smtp-anda
MAIL_PASSWORD=kata-sandi-smtp-anda
MAIL_FROM_ADDRESS="no-reply@domain-anda.example"
MAIL_FROM_NAME="${APP_NAME}"
```

Produksi wajib memakai SMTP asli dari penyedia email pilihan operator
(beserta SPF/DKIM/DMARC domain pengirim). Jangan pernah commit kredensial
SMTP ke repo.

**Uji lokal tanpa SMTP:** set `MAIL_MAILER=log` di `backend/.env`, restart
backend, lalu klik **Kirim kode**. Email tidak benar-benar terkirim; isi
email termasuk kode OTP ditulis ke `backend/storage/logs/laravel.log`.
Cari baris `Kode OTP verifikasi email DinozLink` di file itu untuk membaca
kodenya, lalu masukkan di Keamanan akun.

> Akun uji beralamat `.test` (mis. `aldino@dinozlink.test`) **tidak dapat
> menerima email nyata** karena domain `.test` tidak ada di internet.
> Untuk uji lokal pakai `MAIL_MAILER=log` dan baca OTP dari log, atau
> ganti email akun ke alamat nyata setelah SMTP dikonfigurasi. Admin juga
> dapat menandai email member terverifikasi secara manual dari panel admin.

Detail lengkap ada di [docs/ACCOUNT_SECURITY.md](docs/ACCOUNT_SECURITY.md).

## Troubleshooting lokal

### Login gagal: "Server sedang tidak dapat terhubung ke database"

Pesan ini berarti backend Laravel tidak bisa menjangkau MySQL, biasanya
karena **MySQL Laragon belum berjalan**. Di log server akan terlihat
`SQLSTATE[HY000] [2002] No connection could be made ... (Connection: mysql,
Host: 127.0.0.1, Port: 3306, Database: dinozlink, ...)` — pesan mentah itu
sengaja tidak ditampilkan ke pengguna, cukup di log.

Langkah memperbaikinya:

1. Buka Laragon, klik **Start All** (atau minimal **Start MySQL**).
2. Pastikan indikator MySQL hijau dan port **3306** tidak dipakai aplikasi
   lain (mis. XAMPP/Herd yang juga menjalankan MySQL).
3. Pastikan database `dinozlink` ada dan `backend/.env` memakai
   `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=dinozlink`.
4. Restart backend (`php artisan serve --host=127.0.0.1 --port=8000`) dan
   frontend (`npm run dev`), lalu coba login lagi.

## Test dan build

Backend:

```powershell
cd backend
php artisan test
```

Frontend:

```powershell
cd frontend
npm run typecheck
npm run build
```

Test backend mencakup auth session, verifikasi email, reset kata sandi, 2FA admin, Turnstile opsional, ownership/IDOR shortlink, validasi URL/reserved alias, countdown/token/billable, duplikat/self-click, earning pending/konfirmasi, reservasi/refund withdrawal, idempotency ledger, otorisasi admin, dan report abuse.

## Konfigurasi penting

| Variabel | Fungsi |
|---|---|
| `APP_URL` | Domain aplikasi/landing backend |
| `FRONTEND_URL` | URL React dashboard |
| `SHORTLINK_BASE_URL` | Domain publik shortlink/redirect |
| `SANCTUM_STATEFUL_DOMAINS` | Domain frontend yang boleh memakai session cookie |
| `CORS_ALLOWED_ORIGINS` | Origin frontend yang diizinkan |
| `VISITOR_HASH_KEY` | Kunci HMAC visitor; kosong berarti memakai `APP_KEY` |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Akun admin yang dibuat seeder |
| `DINOZLINK_AD_ADAPTER` | `null` atau `manual` |
| `DINOZLINK_MANUAL_AD_SLOT_HTML` | HTML sponsor langsung tepercaya dari operator server |
| `DINOZLINK_BLOCKED_DOMAINS` | Daftar domain tujuan terlarang, dipisah koma |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Pengiriman email OTP/reset; lokal dapat `MAIL_MAILER=log`, produksi wajib SMTP asli |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Alamat dan nama pengirim email |
| `DINOZLINK_REQUIRE_EMAIL_VERIFICATION` | Wajibkan email terverifikasi untuk semua fitur bisnis; aktifkan setelah SMTP teruji. Syarat withdrawal selalu aktif terlepas dari variabel ini |
| `DINOZLINK_REQUIRE_ADMIN_2FA` | Wajibkan 2FA untuk panel admin; aktifkan setelah admin enroll |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Kunci Cloudflare Turnstile backend; secret kosong berarti tidak diwajibkan |
| `VITE_TURNSTILE_SITE_KEY` | Site key publik untuk widget frontend |
| `GOOGLE_CLIENT_ID`, `VITE_GOOGLE_CLIENT_ID` | OAuth Client ID (Web) login Google; kosong = tombol Google disembunyikan |

## Batasan MVP

- Belum ada jaringan iklan aktif; CPM adalah contoh dan earning harus dikonfirmasi manual.
- Belum ada referral, API publik, custom domain, multi-currency, atau payout otomatis. Verifikasi email/reset/2FA/Turnstile sudah tersedia, tetapi SMTP, enforcement produksi, dan Turnstile keys tetap harus dikonfigurasi operator.
- Anti-fraud masih dasar dan belum memakai GeoIP, ASN reputation, Safe Browsing, atau risk scoring lanjutan.
- Belum ada upload bukti transfer, KYC, rekonsiliasi CSV jaringan iklan, atau halaman CMS legal.
- Produksi masih memerlukan domain redirect terpisah, HTTPS, backup/restore teruji, monitoring, kebijakan legal final, dan peninjauan kepatuhan Indonesia.

## Strategi branch

Repo memakai monorepo dengan branch permanen `main`, `develop`, `backend`,
dan `frontend`. Fitur backend dibuat sebagai `feature/backend-*`, fitur
frontend sebagai `feature/frontend-*`, dan perubahan API + UI sebagai
`feature/fullstack-*`. Alur merge lengkap ada di
[`docs/BRANCHING.md`](docs/BRANCHING.md), sedangkan aturan kontribusi ada di
[`CONTRIBUTING.md`](CONTRIBUTING.md).

## Dokumentasi lanjutan

- [Validasi monetisasi dan ekonomi CPM](docs/MONETIZATION_VALIDATION.md) — shortlist jaringan/sponsor, risiko, model break-even, dan urutan uji.
- [Preset iklan, admin, dan alur artikel](docs/ADMIN_ADS_FLOW.md) — preset rekomendasi Monetag + Adsterra 4 halaman + 1 Popunder ringan di landing, slot iklan panel admin, dan alur 3 artikel + final.
- [Panduan daftar Adsterra](docs/ADSTERRA_SIGNUP.md) — langkah pendaftaran publisher, verifikasi domain, unit iklan sesuai preset, kategori yang dimatikan, dan pengungkapan model ke jaringan.
- [Checklist go-live](docs/LAUNCH_CHECKLIST.md) — urutan domain/VPS, email domain, keamanan, preset iklan, uji trafik kecil, rekonsiliasi, dan payout, dengan penanda yang butuh uang/akun pemilik.
- [Anti-fraud klik](docs/ANTI_FRAUD.md) — deduplikasi 1 klik terhitung per link per pengunjung per 24 jam berlapis IP/perangkat/fingerprint.
- [Login Google](docs/GOOGLE_LOGIN.md) — langkah membuat OAuth Client ID dan mengaktifkan tombol Masuk dengan Google.
- [Keamanan akun](docs/ACCOUNT_SECURITY.md) — verifikasi email OTP, syarat withdrawal, reset kata sandi, 2FA admin, Turnstile, SMTP, dan urutan aktivasi enforcement.
- [CI dan branch protection](docs/CI_BRANCH_PROTECTION.md) — workflow GitHub Actions dan rekomendasi setting solo developer.
- [Runbook deployment VPS dual-domain](docs/deployment/README.md) — Nginx/PHP-FPM/MySQL/HTTPS/backup/rollback; belum ada domain/VPS yang dibeli atau server yang di-deploy.
- [Cek domain 26 Desember 2026](docs/deployment/domain-check-2026-12-26.md) — sinyal DNS/RDAP publik, bukan jaminan ketersediaan/harga.

## Roadmap berikutnya

1. Putuskan kategori iklan, jaringan pertama, metode payout, dan daftar sponsor langsung; lalu uji monetisasi dengan persetujuan tertulis jaringan.
2. Rekonsiliasi pendapatan, reversal earning, dan cadangan invalid traffic.
3. GeoIP, Safe Browsing/URLhaus, risk scoring, dan banding fraud.
4. Referral, API publik, custom domain, dan analytics lanjutan.
5. Beli domain/VPS, konfigurasi SMTP/Turnstile, lalu deployment produksi mengikuti runbook.

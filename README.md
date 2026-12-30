# DinozLink

![Versi](https://img.shields.io/badge/versi-1.1.0-0e8fa8)

DinozLink adalah platform shortlink termonetisasi untuk publisher Indonesia, terinspirasi model SafelinkU/ArahLink tetapi dibangun dengan statistik transparan, ledger saldo append-only, dan payout manual.

> **Status:** v1.1.0 — dapat dijalankan dan diuji secara lokal. Domain produksi, hosting, jaringan iklan, dan tarif CPM final **belum aktif**. Nilai CPM bawaan adalah contoh pengujian, bukan janji penghasilan. Riwayat perubahan ada di [CHANGELOG.md](CHANGELOG.md).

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

- Register (kata sandi minimal 8 karakter + huruf kapital + angka + simbol, wajib asal domisili/kota), login email atau Google, logout, profil, ganti kata sandi, verifikasi email, dan reset kata sandi via email.
- 2FA TOTP khusus admin dengan recovery code sekali pakai.
- Cloudflare Turnstile opsional untuk register/login/forgot-password bila site key dan secret key dikonfigurasi.
- Buat/edit/hapus shortlink, alias khusus, judul, catatan, status, dan masa berlaku.
- Validasi URL http/https, reserved slug, anti-loop domain sendiri, serta blokir host privat/loopback/metadata dasar.
- Salin shortlink dan tampilkan QR code.
- Dashboard raw visit, klik valid, klik tidak valid, billable event, earning, dan saldo.
- Wallet IDR dengan saldo tersedia, pending, dan tereservasi.
- Withdrawal manual bank/e-wallet dengan reservasi saldo dan pembatalan saat pending.

### Redirect dan monetisasi

- Route shortlink `GET /{code}` dan `POST /{code}/continue`.
- Countdown divalidasi server memakai token hash dan nonce sekali pakai.
- Event dipisah menjadi `raw_visit`, `valid_click`, `invalid_click`, dan `billable_event`.
- Visitor disimpan sebagai hash HMAC; IP mentah tidak disimpan permanen di tabel event.
- Self-click, bot user-agent dasar, token dipakai ulang, dan visitor duplikat dalam jendela pengaturan tidak menjadi billable.
- Earning awal berstatus `estimated` dan masuk saldo pending. Admin mengonfirmasinya setelah rekonsiliasi agar berpindah ke saldo tersedia.

### Admin

- Overview platform.
- Daftar pengguna, suspend, dan aktifkan kembali.
- Daftar shortlink, disable, flag, dan aktifkan.
- Konfirmasi earning estimasi.
- Antrean withdrawal: approve, processing, paid, rejected, failed; reject/failed mengembalikan dana melalui ledger.
- Report abuse publik dan moderasi laporan.
- Pengaturan CPM contoh, minimum/biaya withdrawal, countdown, jendela duplikat, dan mode slot iklan.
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
  (bukan `migrate:fresh`) di folder `backend`. Setelah pull yang mengubah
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
2. Buka **Admin → Pengaturan**. Untuk pengujian cepat, countdown dapat diatur `0` detik dan CPM contoh dapat dinaikkan sementara.
3. Logout, lalu daftar sebagai publisher.
4. Buat shortlink menuju URL publik, misalnya `https://example.com`.
5. Buka shortlink dari browser/incognito lain agar tidak terdeteksi self-click.
6. Selesaikan countdown dan lanjut ke tujuan.
7. Publisher melihat earning estimasi di saldo pending.
8. Admin membuka **Overview** dan mengonfirmasi earning.
9. Publisher mengajukan withdrawal setelah saldo tersedia mencapai minimum.
10. Admin memproses withdrawal menjadi approved/processing/paid, atau rejected/failed untuk melihat refund ledger.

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
| `DINOZLINK_REQUIRE_EMAIL_VERIFICATION` | Wajibkan email terverifikasi untuk fitur bisnis; aktifkan setelah SMTP teruji |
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

- [Validasi monetisasi dan ekonomi CPM](docs/MONETIZATION_VALIDATION.md) — shortlist jaringan/sponsor, risiko, model break-even, dan urutan uji. Belum ada akun jaringan yang didaftarkan.
- [Anti-fraud klik](docs/ANTI_FRAUD.md) — deduplikasi 1 klik terhitung per link per pengunjung per 24 jam berlapis IP/perangkat/fingerprint.
- [Login Google](docs/GOOGLE_LOGIN.md) — langkah membuat OAuth Client ID dan mengaktifkan tombol Masuk dengan Google.
- [Keamanan akun v1.1](docs/ACCOUNT_SECURITY.md) — verifikasi email, reset kata sandi, 2FA admin, Turnstile, SMTP, dan urutan aktivasi enforcement.
- [CI dan branch protection](docs/CI_BRANCH_PROTECTION.md) — workflow GitHub Actions dan rekomendasi setting solo developer.
- [Runbook deployment VPS dual-domain](docs/deployment/README.md) — Nginx/PHP-FPM/MySQL/HTTPS/backup/rollback; belum ada domain/VPS yang dibeli atau server yang di-deploy.
- [Cek domain 26 Desember 2026](docs/deployment/domain-check-2026-12-26.md) — sinyal DNS/RDAP publik, bukan jaminan ketersediaan/harga.

## Roadmap berikutnya

1. Putuskan kategori iklan, jaringan pertama, metode payout, dan daftar sponsor langsung; lalu uji monetisasi dengan persetujuan tertulis jaringan.
2. Rekonsiliasi pendapatan, reversal earning, dan cadangan invalid traffic.
3. GeoIP, Safe Browsing/URLhaus, risk scoring, dan banding fraud.
4. Referral, API publik, custom domain, dan analytics lanjutan.
5. Beli domain/VPS, konfigurasi SMTP/Turnstile, lalu deployment produksi mengikuti runbook.

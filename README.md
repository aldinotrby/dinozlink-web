# DinozLink

DinozLink adalah MVP platform shortlink termonetisasi untuk publisher Indonesia, terinspirasi model SafelinkU/ArahLink tetapi dibangun dengan statistik transparan, ledger saldo append-only, dan payout manual.

> **Status:** MVP lokal yang dapat dijalankan dan diuji. Domain produksi, hosting, jaringan iklan, dan tarif CPM final **belum aktif**. Nilai CPM bawaan adalah contoh pengujian, bukan janji penghasilan.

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

- Register, login, logout, profil, dan ganti kata sandi.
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

## Menjalankan di Laragon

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

Test backend mencakup auth session, ownership/IDOR shortlink, validasi URL/reserved alias, countdown/token/billable, duplikat/self-click, earning pending/konfirmasi, reservasi/refund withdrawal, idempotency ledger, otorisasi admin, dan report abuse.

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

## Batasan MVP

- Belum ada jaringan iklan aktif; CPM adalah contoh dan earning harus dikonfirmasi manual.
- Belum ada email verification, reset password via email, 2FA, referral, API publik, custom domain, multi-currency, atau payout otomatis.
- Anti-fraud masih dasar dan belum memakai GeoIP, ASN reputation, Safe Browsing, Turnstile, atau risk scoring lanjutan.
- Belum ada upload bukti transfer, KYC, rekonsiliasi CSV jaringan iklan, atau halaman CMS legal.
- Produksi masih memerlukan domain redirect terpisah, HTTPS, backup/restore teruji, monitoring, kebijakan legal final, dan peninjauan kepatuhan Indonesia.

## Strategi branch

Repo memakai monorepo dengan branch permanen `main`, `develop`, `backend`,
dan `frontend`. Fitur backend dibuat sebagai `feature/backend-*`, fitur
frontend sebagai `feature/frontend-*`, dan perubahan API + UI sebagai
`feature/fullstack-*`. Alur merge lengkap ada di
[`docs/BRANCHING.md`](docs/BRANCHING.md), sedangkan aturan kontribusi ada di
[`CONTRIBUTING.md`](CONTRIBUTING.md).

## Roadmap berikutnya

1. Validasi jaringan iklan/sponsor langsung dan ekonomi CPM Indonesia.
2. Rekonsiliasi pendapatan, reversal earning, dan cadangan invalid traffic.
3. Email verification, reset password, 2FA admin, dan Turnstile.
4. GeoIP, Safe Browsing/URLhaus, risk scoring, dan banding fraud.
5. Referral, API publik, custom domain, analytics lanjutan, dan deployment VPS dual-domain.

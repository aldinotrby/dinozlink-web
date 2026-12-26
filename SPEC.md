# SPEC DinozLink MVP

Dokumen ini adalah ringkasan keputusan implementasi dari spesifikasi DinozLink yang diserahkan pengguna. Dokumen sumber memuat visi v2.0 yang jauh lebih besar; file ini mengunci ruang lingkup MVP pertama agar dapat dijalankan, diuji, dan dievaluasi sebelum fitur skala ditambahkan.

## 1. Tujuan produk

DinozLink memungkinkan publisher membuat shortlink termonetisasi, membagikannya ke audiens, melihat statistik kunjungan secara transparan, mengakumulasi earning, dan mengajukan withdrawal manual.

Prinsip utama:

1. Keamanan dan akurasi keuangan lebih penting daripada jumlah fitur.
2. Klik mentah tidak sama dengan klik valid atau billable event.
3. Earning estimasi tidak langsung menjadi saldo yang dapat ditarik.
4. Semua mutasi saldo harus melalui ledger append-only.
5. Tidak ada klaim penghasilan, testimoni, jaringan iklan, atau payout otomatis yang belum nyata.

## 2. Arsitektur MVP

- Monorepo `backend/` dan `frontend/`.
- Backend Laravel 13 dan PHP 8.3+.
- Frontend React 19, TypeScript strict, Vite, dan Tailwind CSS 4.
- Landing/legal/report abuse/interstitial memakai Blade SSR.
- Dashboard publisher/admin memakai React SPA.
- Auth SPA memakai Laravel Sanctum session cookie dan CSRF.
- Database target MySQL; test memakai SQLite in-memory.
- Domain aplikasi dan domain shortlink dikonfigurasi terpisah melalui `.env`.
- Slot iklan memakai adapter `null` dan `manual`.

## 3. Peran

### Guest

- Membuka landing dan halaman legal.
- Membuka shortlink dan melewati halaman perantara.
- Mengirim report abuse.

### Publisher

- Mengelola shortlink miliknya sendiri.
- Melihat dashboard, wallet, earning, dan ledger miliknya.
- Mengajukan serta membatalkan withdrawal pending miliknya.
- Mengubah profil dan kata sandi.

### Admin

- Melihat overview platform.
- Menangguhkan/mengaktifkan publisher.
- Menonaktifkan/menandai/mengaktifkan shortlink.
- Mengonfirmasi earning estimasi.
- Memproses withdrawal manual.
- Meninjau report abuse.
- Mengubah konfigurasi platform.
- Semua endpoint admin diverifikasi di backend, bukan hanya disembunyikan di UI.

## 4. Shortlink dan redirect

Shortlink memiliki kode unik, URL tujuan, judul, catatan internal, status, dan masa berlaku opsional.

Validasi tujuan:

- Hanya `http` dan `https`.
- Username/password dalam URL ditolak.
- Alias sistem dicadangkan.
- Domain aplikasi/frontend/shortlink sendiri ditolak untuk mencegah loop.
- Hostname lokal, IP loopback, privat, link-local/metadata, CGNAT, multicast, dan reserved dasar ditolak.
- Resolusi DNS diperiksa saat pembuatan dan saat redirect bila tersedia.

Alur redirect:

1. Pengunjung membuka `GET /{code}`.
2. Sistem memeriksa status, masa berlaku, dan status pemilik.
3. Sistem mencatat `raw_visit` dengan visitor hash HMAC.
4. Sistem membuat sesi monetisasi berisi token hash, nonce, waktu terbit, `min_wait_until`, dan masa kedaluwarsa.
5. Pengunjung menekan lanjut melalui `POST /{code}/continue`.
6. Server menolak token tidak dikenal, kedaluwarsa, dipakai ulang, atau countdown belum selesai.
7. Token dikonsumsi secara atomik satu kali.
8. Self-click, bot user-agent dasar, visitor mismatch, dan duplikat billable dalam jendela pengaturan menghasilkan `invalid_click`, tetapi pengunjung tetap diarahkan ke tujuan.
9. Kunjungan sah menghasilkan `valid_click` dan `billable_event`, lalu diarahkan ke URL tujuan.

## 5. Earning dan wallet

Rumus estimasi:

```text
earning per billable event = publisher CPM / 1000
```

- CPM disimpan sebagai snapshot pada setiap earning record.
- Nilai uang memakai `DECIMAL(18,6)`, bukan float di database.
- Earning baru berstatus `estimated` dan masuk `pending_balance`.
- Admin mengonfirmasi earning setelah rekonsiliasi; status menjadi `confirmed` dan dana berpindah ke `available_balance`.
- Withdrawal memindahkan dana dari `available_balance` ke `reserved_balance`.
- Withdrawal paid mengurangi `reserved_balance`.
- Withdrawal rejected/failed/cancelled mengembalikan dana ke `available_balance`.
- Setiap mutasi memakai transaksi database, `lockForUpdate`, idempotency key, serta saldo sebelum/sesudah untuk available, pending, dan reserved.
- `wallet_transactions` append-only dan tidak dapat diubah/dihapus melalui model aplikasi.

## 6. Withdrawal

- Metode MVP: transfer bank dan e-wallet manual.
- Minimum dan biaya dikonfigurasi admin.
- Nomor tujuan disimpan terenkripsi.
- Publisher hanya melihat nomor ter-masking; admin payout melihat nomor penuh.
- Status: `pending`, `approved`, `processing`, `paid`, `rejected`, `failed`, `cancelled`.
- Transisi status dibatasi di backend.
- Refund dan paid memakai idempotency key agar tidak terjadi dua kali.

## 7. Monetisasi dan slot iklan

MVP belum terhubung ke jaringan iklan mana pun.

- Adapter `null` menampilkan placeholder pengujian.
- Adapter `manual` hanya menampilkan HTML sponsor langsung yang dipasang operator melalui environment server.
- Admin dapat mengubah label dan mode slot, tetapi tidak dapat menyuntikkan HTML dari panel.
- AdSense tidak dipasang pada halaman interstitial/countdown.
- CPM bawaan adalah contoh. Tarif final harus ditentukan dari pendapatan iklan nyata, fill rate, invalid traffic, biaya payout, dan margin platform.

## 8. Privasi dan keamanan MVP

- Password di-hash Laravel.
- Session cookie HttpOnly melalui Sanctum; token auth tidak disimpan di `localStorage`.
- Public ID memakai UUID untuk resource API utama.
- Query shortlink publisher selalu dibatasi kepemilikan.
- IP pengunjung tidak disimpan mentah di tabel event; visitor memakai HMAC dengan rotasi material bulanan.
- Nomor withdrawal terenkripsi.
- Verifikasi email memakai tautan bertanda tangan; enforcement opt-in agar akun lokal lama tidak terkunci sebelum SMTP siap.
- Reset kata sandi memakai token broker Laravel, respons forgot-password generik, dan sesi lama dihapus setelah reset.
- 2FA TOTP khusus admin; secret terenkripsi, recovery code hanya disimpan sebagai hash dan sekali pakai.
- Cloudflare Turnstile opsional untuk register/login/forgot-password dan hanya diwajibkan bila secret server dikonfigurasi.
- Aksi admin dan keamanan akun penting dicatat di audit log append-only.
- Halaman shortlink/interstitial memakai `X-Robots-Tag: noindex, nofollow` dan `Referrer-Policy: no-referrer`.

## 9. Di luar MVP

Fitur berikut sengaja belum dibangun:

- Jaringan iklan otomatis dan rekonsiliasi laporan iklan.
- Referral, API publik, custom domain, multi-currency, dan payout otomatis.
- GeoIP/ASN, Safe Browsing, risk scoring lanjutan, dan banding fraud.
- CMS legal, upload bukti payout, KYC, dan notifikasi email/in-app.
- Deployment produksi, domain final, dan klaim kepatuhan hukum penuh.

## 10. Definition of Done MVP

- Migrasi dan seeder berjalan.
- Admin dapat dibuat dari environment tanpa password hardcode produksi.
- Publisher dapat register, membuat shortlink, dan melihat dashboard.
- Redirect countdown/token menghasilkan event dan earning yang benar.
- Admin dapat mengonfirmasi earning dan memproses withdrawal.
- Refund withdrawal mengembalikan saldo melalui ledger.
- Test backend lulus.
- Frontend typecheck dan production build lulus.
- README menjelaskan setup Laragon dan batasan MVP secara jujur.

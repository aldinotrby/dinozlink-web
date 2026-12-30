# Keamanan Akun DinozLink

Dokumen ini menjelaskan verifikasi email OTP, syarat withdrawal, reset kata sandi, 2FA TOTP admin,
dan Cloudflare Turnstile opsional. Autentikasi dashboard tetap memakai session
cookie Laravel Sanctum; token autentikasi tidak disimpan di `localStorage`.

## Ringkasan perilaku

| Fitur | Perilaku bawaan | Cara mengaktifkan enforcement |
|---|---|---|
| Verifikasi email OTP | Register mengirim kode OTP 6 digit otomatis; member meminta kode baru dari Pengaturan → Keamanan akun. Kode berlaku 10 menit, sekali pakai, maks. 5 percobaan salah, cooldown kirim ulang 60 detik. | Selalu aktif untuk withdrawal; enforcement semua fitur bisnis via `DINOZLINK_REQUIRE_EMAIL_VERIFICATION=true` |
| Syarat withdrawal | Member yang emailnya belum terverifikasi **tidak dapat** mengajukan withdrawal (`403 email_verification_required`, saldo tidak direservasi, form WD terkunci). Withdrawal lama yang sudah pending tidak dibatalkan retroaktif. | Selalu aktif sejak v1.2.0, tidak dapat dimatikan lewat env |
| Reset kata sandi | Endpoint forgot-password selalu memberi respons generik agar tidak membocorkan email terdaftar. | Memerlukan mailer/SMTP yang benar-benar dapat mengirim email. |
| 2FA admin | Admin dapat enroll dari Pengaturan → Keamanan akun. Setelah terkonfirmasi, login admin meminta kode TOTP atau recovery code. | `DINOZLINK_REQUIRE_ADMIN_2FA=true` setelah admin selesai enroll. |
| Turnstile | Tidak aktif bila secret kosong. | Isi site key + secret key dan biarkan `TURNSTILE_ENABLED=true`. |

Migration **tidak mengubah** `email_verified_at` akun lama. Namun sejak
v1.2.0 syarat withdrawal selalu aktif: akun lama yang emailnya belum
terverifikasi harus verifikasi OTP (atau Google/manual admin) sebelum
dapat mengajukan withdrawal baru. Fitur lain tetap dapat dipakai selama
`DINOZLINK_REQUIRE_EMAIL_VERIFICATION=false`.

## Endpoint

| Method | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/api/auth/security-config` | Konfigurasi publik Turnstile/enforcement untuk UI. |
| `POST` | `/api/auth/register` | Register + kirim kode OTP verifikasi email otomatis. |
| `POST` | `/api/auth/login` | Login; admin ber-2FA menerima `202 two_factor_required`. |
| `POST` | `/api/auth/two-factor-challenge` | Selesaikan login admin dengan kode TOTP/recovery code. |
| `POST` | `/api/auth/forgot-password` | Minta tautan reset; respons selalu generik. |
| `POST` | `/api/auth/reset-password` | Reset kata sandi dan hapus sesi lama pengguna. |
| `GET` | `/api/auth/email/verify/{id}/{hash}` | Tautan bertanda tangan lama (alternatif); redirect ke frontend `/verify-email`. UI utama memakai OTP. |
| `POST` | `/api/auth/email/verification-notification` | Kirim kode OTP baru untuk pengguna login (cooldown 60 detik, `429 otp_cooldown`). |
| `POST` | `/api/auth/email/verify-otp` | Verifikasi kode OTP 6 digit; menandai email terverifikasi. |
| `PATCH` | `/api/auth/profile` | Ganti email wajib kata sandi saat ini; mereset verifikasi dan mengirim OTP ke alamat baru. |
| `POST` | `/api/withdrawals` | Ditolak `403 email_verification_required` bila email member belum terverifikasi. |
| `POST` | `/api/auth/two-factor/enroll` | Mulai enroll 2FA admin; memerlukan kata sandi saat ini. |
| `POST` | `/api/auth/two-factor/confirm` | Konfirmasi kode TOTP dan terima recovery code sekali tampil. |
| `POST` | `/api/auth/two-factor/recovery-codes` | Ganti recovery code; memerlukan kata sandi + kode TOTP. |
| `DELETE` | `/api/auth/two-factor` | Nonaktifkan 2FA; memerlukan kata sandi + kode TOTP/recovery code. |

Semua endpoint sensitif mempunyai rate limit. Aksi register, kirim OTP, verifikasi, ganti email,
reset/ganti kata sandi, dan perubahan 2FA dicatat ke audit log append-only
tanpa menyimpan kata sandi, secret TOTP, atau recovery code plaintext.

## Alur verifikasi email OTP

1. Register mengirim kode OTP 6 digit otomatis ke email akun.
2. Member membuka **Pengaturan → Keamanan akun**, klik **Kirim kode**
   bila perlu kode baru, memasukkan kode, lalu klik **Verifikasi**.
3. Kode acak aman (`random_int`), hanya hash HMAC yang disimpan di tabel
   `email_verification_otps`, berlaku **10 menit**, **sekali pakai**,
   maksimal **5 percobaan salah**, dan kirim ulang dibatasi **cooldown
   60 detik** plus rate limit endpoint. Kode baru membatalkan kode lama.
4. Login Google dengan email terverifikasi Google menandai email
   terverifikasi. Admin dapat memverifikasi manual dari panel admin
   (ter-audit) untuk kasus khusus.
5. Mengganti email di Pengaturan wajib kata sandi saat ini, mereset
   status verifikasi, melepas tautan Google lama, dan mengirim OTP baru
   ke alamat baru. Withdrawal terkunci sampai alamat baru terverifikasi.
6. Tautan verifikasi bertanda tangan lama tetap diterima sebagai
   alternatif, tetapi UI utama adalah OTP.

## Konfigurasi email/SMTP

Contoh generik; nilai host/port/username/password harus berasal dari penyedia
email yang dipilih operator:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.contoh-penyedia.email
MAIL_PORT=587
MAIL_USERNAME=akun-smtp-anda
MAIL_PASSWORD=password-smtp-anda
MAIL_FROM_ADDRESS="no-reply@domain-anda.example"
MAIL_FROM_NAME="${APP_NAME}"

APP_URL=https://app.domain-anda.example
FRONTEND_URL=https://app.domain-anda.example
```

Catatan penting:

- `APP_URL` dipakai untuk tautan verifikasi bertanda tangan lama.
- `FRONTEND_URL` dipakai untuk tautan reset dan redirect hasil verifikasi.
- Produksi **wajib SMTP asli**; tanpa itu kode OTP tidak pernah sampai
  dan member tidak dapat withdrawal. Jangan commit kredensial SMTP.
- **Uji lokal:** set `MAIL_MAILER=log` di `backend/.env`, restart backend,
  klik **Kirim kode** di Keamanan akun, lalu baca kode OTP dari
  `backend/storage/logs/laravel.log` (cari
  `Kode OTP verifikasi email DinozLink`). Email tidak terkirim sungguhan
  pada mode log.
- Jangan mengaktifkan `DINOZLINK_REQUIRE_EMAIL_VERIFICATION=true` sebelum
  email verifikasi dan reset terbukti sampai ke inbox nyata.
- Beri akun lama kesempatan memverifikasi email. Akun dengan alamat
  `.test`/tidak nyata (mis. `aldino@dinozlink.test`) **tidak dapat
  menerima email nyata** karena domain `.test` tidak ada di internet:
  untuk uji lokal pakai `MAIL_MAILER=log` dan baca OTP dari log, ganti
  email akun ke alamat nyata setelah SMTP siap, atau verifikasi manual
  oleh admin.
- Atur SPF, DKIM, dan DMARC pada domain pengirim agar email tidak mudah
  masuk spam.

Urutan aktivasi produksi yang aman:

1. Deploy kode dengan enforcement email tetap `false`.
2. Konfigurasi SMTP dan DNS pengirim.
3. Uji register, kirim kode OTP, verifikasi OTP, forgot-password, dan reset memakai
   inbox nyata.
4. Minta pengguna lama memverifikasi email.
5. Ubah `DINOZLINK_REQUIRE_EMAIL_VERIFICATION=true`.
6. Jalankan `php artisan config:clear` atau rebuild config cache deployment.
7. Uji akun belum terverifikasi: dashboard/shortlink/wallet/admin harus
   memberi `403 email_verification_required`, tetapi login, `/auth/me`,
   Pengaturan, kirim ulang verifikasi, dan logout tetap dapat dipakai.

## 2FA TOTP admin

Alur enroll:

1. Login sebagai admin.
2. Buka **Pengaturan → Keamanan akun → 2FA admin**.
3. Masukkan kata sandi saat ini, klik **Mulai aktifkan 2FA**.
4. Pindai QR dengan aplikasi autentikator atau masukkan secret manual.
5. Masukkan kode 6 digit dan klik **Konfirmasi dan aktifkan 2FA**.
6. Simpan delapan recovery code di password manager/tempat aman. Kode hanya
   ditampilkan sekali dan di database hanya disimpan sebagai hash terenkripsi.
7. Logout dan uji login: setelah kata sandi benar, DinozLink meminta kode
   autentikator atau satu recovery code.
8. Setelah uji berhasil, baru set `DINOZLINK_REQUIRE_ADMIN_2FA=true` di
   produksi.

Secret TOTP disimpan terenkripsi memakai `APP_KEY`. Kehilangan atau mengganti
`APP_KEY` tanpa migrasi enkripsi dapat membuat secret 2FA tidak terbaca, jadi
backup `APP_KEY` produksi secara aman dan terpisah dari database.

Recovery code bersifat sekali pakai. Bila admin kehilangan autentikator dan
semua recovery code, pemulihan harus dilakukan operator server melalui akses
database/console yang tepercaya; jangan membuat backdoor HTTP untuk keadaan
ini.

## Cloudflare Turnstile opsional

Buat widget Turnstile di akun Cloudflare operator, daftarkan hostname
dashboard produksi (dan hostname lokal bila ingin menguji), lalu isi:

Backend `backend/.env`:

```dotenv
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=site-key-dari-cloudflare
TURNSTILE_SECRET_KEY=secret-key-dari-cloudflare
```

Frontend `frontend/.env` sebelum build:

```dotenv
VITE_TURNSTILE_SITE_KEY=site-key-dari-cloudflare
```

Perilaku:

- Secret kosong atau `TURNSTILE_ENABLED=false`: widget tidak diwajibkan,
  sehingga Laragon lokal tetap dapat dipakai tanpa akun Cloudflare.
- Secret terisi dan enabled: register, login, dan forgot-password wajib
  mengirim token Turnstile yang lolos `siteverify` Cloudflare.
- Token yang dibuat untuk action berbeda ditolak.
- Kegagalan jaringan ke Cloudflare bersifat fail-closed untuk form tersebut;
  pengguna diminta mencoba lagi.
- Secret key hanya boleh ada di backend/server, tidak boleh masuk bundle
  frontend atau repo.

Endpoint `/api/auth/security-config` memberi site key publik ke UI, sehingga
site key backend dan frontend harus sama agar widget dan validasi konsisten.

## Checklist sebelum produksi

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS aktif.
- [ ] `APP_KEY` dibuat sekali, dibackup aman, dan tidak dibagikan.
- [ ] Session cookie `Secure`, domain Sanctum/CORS hanya domain dashboard.
- [ ] SMTP + SPF/DKIM/DMARC teruji ke inbox nyata.
- [ ] Admin produksi enroll 2FA dan recovery code tersimpan aman.
- [ ] Enforcement email dan admin 2FA diaktifkan setelah uji di atas.
- [ ] Turnstile hostname, site key, dan secret key teruji.
- [ ] Backup database dan restore pernah diuji.

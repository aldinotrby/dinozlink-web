# Changelog

Semua perubahan penting DinozLink dicatat di file ini. Format mengikuti
[Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan penomoran versi
mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [1.7.0] - 2027-01-02

Preset rekomendasi 4 halaman + landing.

### Diubah

- Preset menjadi 11 slot: Artikel 1 Monetag Popunder + Adsterra
  Social Bar + Native Banner; Artikel 2 Monetag Vignette + In-Page
  Push + Adsterra Native Banner; Artikel 3 Monetag In-Page Push +
  Adsterra Social Bar + Native Banner; Final Adsterra Direct
  Link/Smartlink sebagai slot sponsor terpisah dari tombol tujuan;
  Landing tepat 1 Monetag Popunder skala ringan.
- Popunder landing wajib frequency cap paling ringan, disarankan
  maksimal 1 kali per pengunjung per 24 jam, tidak mengganggu
  navigasi/login, dan pendapatannya tetap di luar pool validasi klik.
- HilltopAds tidak dipakai di preset baru, tetapi tetap tersedia
  sebagai pilihan platform manual dan rekonsiliasi/payout.
- Tombol preset menjadi **Buat preset rekomendasi**, tetap idempotent
  dan tidak menimpa script asli admin. Migration membersihkan slot
  preset lama yang masih placeholder/kosong dan menyusun preset baru;
  slot berisi script asli tidak dihapus/dinonaktifkan paksa.
- Catatan slot memuat langkah ambil script, frequency cap, larangan
  popunder kedua dari jaringan lain sebelum uji, pemisahan Direct
  Link dari tombol tujuan, kategori terlarang, dan pengungkapan model
  ke jaringan. Bahasa publik/member tetap netral.

### Catatan upgrade

Jalankan `git pull origin main`, lalu di `backend` jalankan
`php artisan migrate` (bukan `migrate:fresh`), kemudian restart
backend dan frontend. Setelah itu buka Panel Admin → Iklan untuk
memeriksa matriks preset sebelum menempel script asli.

## [1.6.3] - 2027-01-01

Keterangan negara pada tarif member.

### Diubah

- Landing bagian Tarif Member & Pembayaran kini menampilkan baris
  **Negara berlaku: Semua negara**.
- CPM Rp35.000 (Rp35 per klik valid) ditegaskan berlaku sama untuk
  trafik dari negara mana pun, di landing, FAQ, Syarat Layanan,
  kebijakan pembayaran, dan Persyaratan & Aturan member.
- Aturan validasi, CPM, dan minimum withdrawal Rp50.000 tidak berubah.

### Catatan upgrade

Jalankan `git pull origin main`, lalu restart backend dan frontend.
Tidak ada migration baru.

## [1.6.2] - 2027-01-01

Aturan rekonsiliasi final dan penjelasan klik tidak lolos validasi.

### Diubah

- Rata-rata pool **di atas Rp35/klik kandidat**: semua klik kandidat
  disetujui, member menerima Rp35/klik, tidak ada klik ditolak.
- Rata-rata pool **Rp35 atau lebih rendah** dengan pool positif:
  kuota `floor(total pool / Rp70)`, minimal 1 klik, dibagi
  proporsional per member; sisa ditolak periode itu. Contoh pool
  Rp3.000 untuk 100 kandidat menyetujui 42 klik dan menolak 58.
- Pool Rp0 berarti kuota 0.
- Preview Panel Admin, dashboard keuangan, pengaturan, dan docs
  mengikuti aturan final. Minimum withdrawal tetap Rp50.000.
- Dashboard, wallet/earning, Persyaratan & Aturan, FAQ, dan
  kebijakan pembayaran menjelaskan dengan bahasa netral bahwa
  sebagian klik dapat tidak lolos validasi apabila terdeteksi
  aktivitas pengeklik yang curang atau tidak wajar, sehingga klik
  tersebut tidak masuk saldo.

### Catatan upgrade

Jalankan `git pull origin main`, lalu di `backend` jalankan
`php artisan migrate` (bukan `migrate:fresh`), kemudian restart
backend dan frontend.

## [1.6.1] - 2027-01-01

Minimum withdrawal menjadi Rp50.000.

### Diubah

- Minimum withdrawal bawaan untuk instalasi baru adalah **Rp50.000**.
- Migration memperbarui nilai minimum withdrawal pada database
  existing menjadi Rp50.000 tanpa mengubah saldo atau data lain.
  Admin tetap dapat mengubahnya lagi di Panel Admin → Pengaturan.
- Landing, FAQ, kebijakan pembayaran, dashboard member, halaman
  withdrawal, Persyaratan & Aturan, dan panel admin konsisten
  menampilkan minimum Rp50.000 atau nilai pengaturan yang berlaku.
- Model earning tidak berubah: klik kandidat tetap menunggu tahap
  validasi periode (biasanya H+1) sebelum earning masuk saldo pending.

### Catatan upgrade

Jalankan `git pull origin main`, lalu di `backend` jalankan
`php artisan migrate` (bukan `migrate:fresh`), kemudian restart
backend dan frontend.

## [1.6.0] - 2027-01-01

Validasi klik menjadi persetujuan sebagian proporsional.

### Diubah

- Rata-rata pool Rp60 atau lebih per klik kandidat: semua klik
  disetujui, member menerima Rp35 per klik.
- Pool positif di bawah rata-rata itu: kuota klik disetujui dihitung
  dari total pool dibagi Rp60, minimal 1 klik, lalu dibagi
  proporsional per member. Tidak ada lagi penolakan seluruh klik
  satu periode selama pool berisi.
- Panel admin menampilkan preview kuota disetujui/ditolak dan
  rincian per member sebelum proses.

## [1.5.0] - 2027-01-01

Dashboard total keuangan dan kesesuaian trafik.

### Ditambah

- Panel Admin → Rekonsiliasi menampilkan tiga penyedia secara jelas:
  **Monetag (Manual/CSV)**, **HilltopAds (API belum terhubung)**, dan
  **Adsterra (API belum terhubung)** pada form laporan, contoh CSV,
  kartu status, dan total per penyedia.
- Pencatatan **payout penyedia yang benar-benar sudah diterima**
  (penyedia, tanggal terima, mata uang, jumlah, kurs, metode, periode
  pendapatan yang dicakup, catatan), lengkap dengan edit, hapus, dan
  audit log.
- **Dashboard total keuangan & kesesuaian trafik** dengan filter
  7 hari, 30 hari, atau rentang custom: raw visit, klik kandidat,
  klik terverifikasi, ditolak/invalid, impresi dan klik laporan
  penyedia, rasio kandidat/raw dan terverifikasi/kandidat.
- Perbandingan rencana: rata-rata pendapatan pool per klik kandidat
  terhadap ambang lolos Rp60 dan skenario rencana Rp97, pendapatan
  per klik terverifikasi, margin pemilik dari laporan dan per klik
  terverifikasi.
- Total kewajiban member (earning pending, saldo tersedia, saldo
  tereservasi, withdrawal menunggu, sudah dibayar), kas penyedia
  (dilaporkan, payout diterima, belum cair), rasio cakupan kas, dan
  peringatan bila kas yang cair belum menutup kewajiban sehingga
  perlu modal talangan.
- Tabel total per penyedia dan ringkasan harian tanggal, kandidat,
  terverifikasi, pendapatan, rata-rata/klik, earning member, margin,
  dan status ambang.
- Form penyedia/kunci API tidak lagi memicu autofill email/password
  browser.

### Catatan upgrade

Ada migration tabel `provider_payouts`. Jalankan
`git pull origin main`, lalu di `backend` jalankan
`php artisan migrate` (bukan `migrate:fresh`), kemudian restart
backend dan frontend. Catat payout hanya setelah uang penyedia
benar-benar cair; pendapatan yang baru dilaporkan tetap diinput
sebagai laporan rekonsiliasi.

## [1.4.1] - 2027-01-01

Preset landing menjadi satu iklan ringan.

### Diubah

- Preset penempatan kini total **11 slot**: artikel 1–3 masing-masing
  3 slot, final 1 slot ringan, dan landing tepat **1 iklan ringan**
  untuk pengunjung halaman utama.
- Slot preset landing kedua dari versi sebelumnya yang masih berisi
  placeholder dibersihkan lewat migration; slot yang sudah berisi
  script asli admin tidak dihapus dan tidak dinonaktifkan paksa.
- Pendapatan landing tetap tidak masuk pool rekonsiliasi klik secara
  bawaan.

### Catatan upgrade

Jalankan `git pull origin main`, lalu di `backend` jalankan
`php artisan migrate` (bukan `migrate:fresh`), kemudian restart
backend dan frontend.

## [1.4.0] - 2027-01-01

Upload gambar sampul artikel dari Panel Admin.

### Ditambah

- Sampul artikel tahap 1–3 punya tepat **2 opsi**: **Upload gambar**
  (pilih file JPG/PNG/WebP maks. 5 MB dari komputer/HP, pratinjau
  sebelum upload, ganti, dan hapus sampul) atau **URL gambar**
  (alamat file gambar langsung .jpg/.png/.webp).
- URL halaman pencarian gambar (mis. Google imgres) dan URL
  non-gambar ditolak dengan pesan yang jelas, karena menyebabkan
  sampul rusak.
- Sampul yang gagal dimuat menampilkan placeholder rapi
  "Sampul belum tersedia" di panel admin dan halaman artikel,
  bukan kotak kosong besar.
- File upload tersimpan dengan nama acak di storage publik dan
  ter-audit; file lama terhapus saat diganti/dihapus.

### Catatan upgrade

Tanpa migration. Jalankan `git pull origin main`, lalu di `backend`
jalankan `php artisan storage:link` sekali agar gambar upload bisa
diakses, kemudian restart backend dan frontend.

## [1.3.1] - 2027-01-01

Penyelarasan bahasa publik/member: seluruh permukaan yang dilihat
pengunjung dan member memakai istilah validasi klik yang netral
("klik kandidat", "tahap validasi", "klik terverifikasi").

### Diubah

- Landing, halaman legal, artikel/final, label slot, dashboard
  member, wallet/earning, dan Persyaratan & Aturan tidak lagi
  menjelaskan sumber pendapatan; earning dijelaskan masuk saldo
  pending setelah klik lolos tahap validasi periode (biasanya H+1).
- Alasan penolakan earning dan deskripsi ledger versi member memakai
  bahasa validasi netral, termasuk baris lama yang sudah tersimpan.
- Tarif member tetap CPM Rp35.000 per 1.000 klik terverifikasi
  (Rp35 per klik). Panel Admin pemilik tidak berubah.

## [1.3.0] - 2027-01-01

Persiapan sebelum online: preset penempatan iklan 3 penyedia dan
panduan go-live, tanpa membutuhkan domain/VPS/akun baru.

### Ditambah

- **Preset 3 penyedia per artikel** di Panel Admin → Iklan: tombol
  "Buat preset 3 penyedia" membuat 12 slot nonaktif siap tempel script
  (tiap artikel Monetag + HilltopAds + Adsterra dengan jenis iklan
  berbeda, final 1 slot ringan, landing 2 slot ringan), **tanpa
  popunder**. Preset idempotent, tidak menimpa slot/script yang sudah
  ada, melaporkan dibuat/dilewati, dan ter-audit.
- Slot preset berisi placeholder dan tidak bisa diaktifkan sebelum
  script asli penyedia ditempel (validasi backend); placeholder tidak
  pernah tampil ke pengunjung. Jenis iklan baru: In-Page Push dan
  Interstitial.
- `docs/ADSTERRA_SIGNUP.md`: langkah daftar Adsterra dari nol,
  verifikasi domain, unit iklan sesuai preset, kategori iklan yang
  dimatikan (judi/dewasa/crypto/pinjaman/mVAS/APK), pengungkapan model
  countdown 3 artikel + bagi hasil ke jaringan, dan payout.
- `docs/LAUNCH_CHECKLIST.md`: urutan go-live domain/VPS, email domain
  SPF/DKIM/DMARC, Turnstile, 2FA admin, pasang script per preset, uji
  trafik kecil 100–500 klik, rekonsiliasi, payout, dan modal WD,
  dengan penanda mana yang butuh uang/akun pemilik.

### Catatan upgrade

Tanpa migration. Jalankan `git pull origin main`, lalu restart backend
dan frontend. Preset dibuat manual dari Panel Admin → Iklan saat siap;
script asli baru menghasilkan uang setelah domain produksi
terverifikasi di penyedia.

## [1.2.1] - 2026-12-30

CPM member menjadi Rp35.000 per 1.000 klik valid hasil rekonsiliasi.

### Diubah

- **Tarif member Rp35 per klik valid**: CPM publisher bawaan naik dari
  contoh Rp10.000 menjadi **Rp35.000**. Member menerima Rp35 untuk setiap
  klik yang lolos rekonsiliasi; selisih pendapatan provider di atas itu
  adalah bagian platform.
- Ambang rekonsiliasi tidak berubah: rata-rata pendapatan provider
  **≥ Rp60/klik** valid, **< Rp50/klik** tidak valid, dan
  **Rp50–59,99/klik** ditahan untuk keputusan admin. Kredit tetap
  `min(CPM/1000, rata-rata × bagian publisher 70%)`, sehingga pada
  gross Rp50 yang disetujui member menerima tepat Rp35.
- Landing, kalkulator, FAQ, kebijakan pembayaran, dashboard, dan panel
  admin memakai tarif Rp35.000/Rp35 secara konsisten, tetap dengan
  penjelasan earning hanya lahir setelah rekonsiliasi memenuhi ambang.
  Contoh kalkulator: 50.000 klik valid = Rp1.750.000.

### Catatan upgrade

Ada migration pembaruan setting. Jalankan `git pull origin main`, lalu
`cd backend` dan `php artisan migrate` (bukan `migrate:fresh`), lalu
restart backend/frontend. Database yang masih memakai CPM contoh lama
Rp10.000 otomatis menjadi Rp35.000; nilai CPM custom lain tidak ditimpa.

## [1.2.0] - 2026-12-30

Verifikasi email OTP 6 digit dan email terverifikasi menjadi syarat
keras withdrawal.

### Ditambahkan

- **Verifikasi email OTP**: register mengirim kode OTP 6 digit otomatis;
  member meminta kode dari Pengaturan → Keamanan akun (**Kirim kode**),
  memasukkan kode, lalu klik **Verifikasi**. Kode acak aman, hanya hash
  yang disimpan, berlaku 10 menit, sekali pakai, maksimal 5 percobaan
  salah, cooldown kirim ulang 60 detik, dan rate limit endpoint.
- **Syarat withdrawal**: member yang emailnya belum terverifikasi tidak
  dapat mengajukan withdrawal. Backend membalas
  `403 email_verification_required` ("Verifikasi email dulu sebelum
  withdrawal") sebelum saldo direservasi; halaman WD menampilkan banner
  syarat, tombol ke Keamanan akun, dan form terkunci. Withdrawal lama
  yang sudah pending tidak dibatalkan retroaktif.
- Login Google dengan email terverifikasi Google menandai email
  terverifikasi; verifikasi manual admin tetap tersedia dan ter-audit.
- Ganti email di Pengaturan (wajib kata sandi saat ini) mereset status
  verifikasi, melepas tautan Google lama, dan mengirim OTP baru ke
  alamat baru.
- Dokumentasi pengaturan email: variabel `MAIL_*`, uji lokal
  `MAIL_MAILER=log` dengan OTP terbaca di
  `backend/storage/logs/laravel.log`, produksi wajib SMTP asli, dan
  catatan akun `.test` tidak dapat menerima email nyata.

### Catatan upgrade

Ada migration baru `email_verification_otps`. Jalankan
`git pull origin main`, lalu `cd backend` dan `php artisan migrate`
(bukan `migrate:fresh`), atur `MAIL_MAILER=log` untuk uji lokal atau
SMTP asli, restart backend/frontend.

## [1.1.3] - 2026-12-30

Pesan validasi Bahasa Indonesia yang jelas, tidak ada lagi kunci mentah
seperti `validation.min.string`.

### Diperbaiki

- **File bahasa Indonesia lengkap** (`backend/lang/id/`): semua pesan
  validasi, auth, kata sandi, dan pagination kini Bahasa Indonesia,
  termasuk nama field yang ramah (mis. "URL tujuan", "Alias").
  Alias 2 karakter sekarang membalas "Alias minimal 3 karakter."
- **Formulir buat/edit shortlink**: petunjuk di bawah alias
  "3–64 karakter, huruf/angka/-/_ , diawali huruf atau angka",
  validasi frontend sebelum kirim, dan pesan error tampil di dekat
  field-nya (URL tujuan, alias, judul, status, kedaluwarsa, catatan),
  bukan hanya banner umum.
- Frontend menyaring pesan error berbentuk kunci validasi mentah
  menjadi pesan ramah sebagai pengaman.

## [1.1.2] - 2026-12-30

Link tujuan tidak lagi ditampilkan ke pengunjung.

### Diubah

- **Kotak "Anda akan diarahkan ke" dihapus** dari halaman final.
  URL tujuan tidak muncul lagi di halaman artikel maupun final dalam
  bentuk teks, href, title, data attribute, atau komentar sebelum
  tombol tujuan diklik. Redirect tetap server-side lewat POST tujuan.
- Halaman interstitial lama juga tidak lagi menampilkan URL tujuan.

## [1.1.1] - 2026-12-30

Navigasi panel admin di mobile dibuat seperti dashboard member.

### Diubah

- **Bar navigasi bawah admin (mobile)** 5 kolom melayang:
  Ringkasan | Member | tombol logo DinozLink di tengah untuk
  Withdrawal (WD) | Iklan | Lainnya. Tombol tengah menonjol seperti
  tombol logo member, dengan badge jumlah withdrawal menunggu.
- Menu **Lainnya** membuka sheet berisi Link, Artikel, Earning,
  Rekonsiliasi, Laporan (badge laporan terbuka), Bantuan, Audit,
  Pengaturan, Keamanan akun, dan Keluar.
- Deretan tab atas yang panjang disembunyikan di mobile admin agar
  tidak dobel; desktop tetap seperti sebelumnya. Konten diberi
  padding bawah dan bar menghormati safe-area HP.

## [1.1.0] - 2026-12-30

Fitur Bantuan untuk member, dikelola penuh dari panel admin.

### Ditambahkan

- **Fitur Bantuan** di dashboard member: menu **Bantuan** di dalam
  Lainnya (mobile) dan sidebar (desktop), tepat di bawah Persyaratan &
  Aturan. Halaman Bantuan menampilkan kartu kanal aktif dengan tombol
  yang membuka WhatsApp, email, Telegram, atau tautan di tab baru.
- **Tab Bantuan di Panel Admin**: admin menambah kolom/baris kanal
  sebanyak yang dibutuhkan — WhatsApp admin (nomor dinormalisasi
  08... menjadi 62..., dibuka lewat wa.me dengan pesan awal opsional),
  grup WhatsApp, channel WhatsApp, email, Telegram, dan tautan khusus.
  Setiap kanal punya label, deskripsi, teks tombol, urutan tampil, dan
  saklar aktif/nonaktif; urutan bisa dinaik-turunkan.
- Judul, teks pembuka, dan catatan jam layanan halaman Bantuan juga
  diubah dari panel admin. Semua perubahan kanal dan teks ter-audit.
- Validasi aman per jenis kanal: link grup/channel harus host WhatsApp
  resmi via https, email harus valid, username Telegram diperiksa, dan
  tautan khusus hanya http/https publik. Skema berbahaya seperti
  `javascript:` dan `data:` ditolak. Kanal tidak di-seed dengan
  nomor/link contoh; admin mengisi kanal resmi sendiri dan selama
  kosong member melihat pemberitahuan kanal belum tersedia.

### Catatan upgrade

Ada migration baru `help_channels`. Jalankan `git pull origin main`,
lalu `cd backend` dan `php artisan migrate` (bukan `migrate:fresh`),
restart backend/frontend, lalu isi kanal di Panel Admin → Bantuan.

## [1.0.1] - 2026-12-30

Perbaikan kecil dari laporan pemakaian v1.0.0.

### Diperbaiki

- Halaman login dan register (juga lupa/reset kata sandi dan verifikasi
  email) kini punya tombol **Kembali ke beranda** menuju landing page,
  terlihat di desktop dan mobile.
- Error database tidak tersedia tidak lagi membocorkan pesan SQL mentah
  (`SQLSTATE`, query, session id) ke halaman login. Backend membalas
  **503** dengan kode `database_unavailable` dan pesan ramah
  "Server sedang tidak dapat terhubung ke database. Coba lagi beberapa
  saat."; detail error hanya masuk log server. Frontend juga menyaring
  pesan error mentah apa pun sebelum ditampilkan.
- README menambah bagian troubleshooting: pesan error koneksi MySQL
  `127.0.0.1:3306` berarti MySQL Laragon belum jalan — Start All di
  Laragon, pastikan MySQL hijau/port 3306, lalu restart backend.

## [1.0.0] - 2026-12-30

Rilis stabil pertama DinozLink: platform shortlink termonetisasi untuk
publisher Indonesia dengan statistik transparan, ledger saldo append-only,
dan payout manual.

### Publisher

- Register (kata sandi minimal 8 karakter + huruf kapital + angka + simbol,
  wajib asal domisili/kota), login email atau Google, logout, profil, ganti
  kata sandi, verifikasi email, dan reset kata sandi via email.
- Buat/edit/hapus shortlink dengan alias khusus, judul, catatan, status, dan
  masa berlaku; validasi URL http/https, reserved slug, anti-loop domain
  sendiri, serta pemblokiran host privat/loopback/metadata dasar.
- Salin shortlink dan tampilkan QR code.
- Dashboard statistik raw visit, klik valid, klik tidak valid, billable
  event, earning, dan saldo; navigasi mobile dengan bar melayang.
- Wallet IDR (saldo tersedia, pending, tereservasi) dengan ledger mutasi
  append-only dan withdrawal manual bank/e-wallet.
- Tutorial buat link di landing page dan halaman Persyaratan & Aturan.

### Alur pengunjung dan monetisasi

- Landing page lengkap berlogo resmi DinozLink (warna solid dari logo, tanpa
  gradien) dengan background bergerak dan kalkulator estimasi earning.
- Klik shortlink melewati 3 halaman blog artikel (timer 25/15/15 detik,
  syarat scroll) lalu halaman final DinozLink (5 detik, langsung tombol
  link tujuan tanpa langkah Generate).
- Anti-fraud berlapis: token tahap sekali pakai tervalidasi server,
  self-click, bot, dan duplikat tidak dihitung; satu klik terhitung per
  pengunjung per link per 24 jam (IP + cookie + fingerprint).
- Validasi klik berbasis rekonsiliasi pendapatan provider iklan: klik
  selesai menjadi kandidat, lalu pool pendapatan harian dari laporan
  provider menentukan valid (rata-rata ≥ Rp60/klik), tidak valid
  (< Rp50/klik), atau zona tahan keputusan admin (Rp50–59,99/klik). Kredit
  publisher dibatasi maksimal 70% pendapatan per klik.

### Admin

- Akun admin murni kontrol platform: tidak bisa membuat link, wallet, atau
  withdrawal sebagai member.
- Panel admin lengkap: ringkasan, kontrol member, moderasi link, earning,
  withdrawal, laporan abuse, audit log, dan pengaturan monetisasi (CPM,
  minimum/biaya withdrawal, timer tahap, ambang rekonsiliasi).
- Manajemen iklan per placement (landing, artikel 1/2/3, final) langsung
  dari panel admin: tempel script provider, maksimal 3 slot aktif per
  placement, mode script halaman atau iframe terisolasi.
- Artikel blog tahap 1–3 dapat dikelola admin; tab Rekonsiliasi untuk
  entri manual/impor CSV laporan pendapatan provider.
- Keamanan akun: 2FA TOTP khusus admin dengan recovery code, Cloudflare
  Turnstile opsional, sesi cookie Laravel Sanctum.

### Catatan

- CPM dan pendapatan **tidak dijamin**: tarif final mengikuti pendapatan
  nyata jaringan iklan/sponsor dan hasil rekonsiliasi.
- Belum termasuk: domain/VPS produksi, API statistik provider iklan
  (Adsterra/HilltopAds) belum terhubung, payout otomatis, referral, dan
  API publik.

[1.0.0]: https://github.com/aldinotrby/dinozlink-web/releases/tag/v1.0.0

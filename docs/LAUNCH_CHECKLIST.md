# Checklist Go-Live DinozLink

Urutan peluncuran dari kondisi sekarang (lokal, belum online) sampai
menerima member dan membayar withdrawal pertama. Penanda:

- **[UANG]** butuh pembelian/biaya dari pemilik.
- **[AKUN]** butuh akun/kredensial pemilik sendiri.
- **[KODE]** sudah disiapkan di repo, tinggal dijalankan/diisi.

Jangan melompat ke membuka member umum sebelum uji trafik kecil dan
rekonsiliasi terbukti menghasilkan pendapatan nyata.

## 1. Domain dan server

- [ ] **[UANG][AKUN]** Beli domain utama (rencana `dinozlink.com`)
      dan domain redirect terpisah (rencana `dinozlink.link` atau
      `dinoz.link`); verifikasi ketersediaan dan harga perpanjangan
      di registrar sebelum membayar.
- [ ] **[AKUN]** Aktifkan registrar lock, auto-renew, dan 2FA akun
      registrar.
- [ ] **[UANG][AKUN]** Sewa VPS dan pilih region terdekat pengguna.
- [ ] **[KODE]** Deploy memakai paket `deploy/` dan
      `docs/deployment/README.md`: landing di domain utama, dashboard
      di `app.`, alur shortlink hanya di domain redirect.
- [ ] **[KODE]** HTTPS aktif (Certbot langsung, atau Cloudflare
      setelah `trustProxies` aman), `nginx -t` dan `shellcheck`
      lolos, backup database terjadwal + uji restore sekali.
- [ ] **[AKUN]** Buat akun admin produksi pertama dengan kata sandi
      kuat unik; jangan memakai akun uji lokal.

## 2. Email domain

- [ ] **[AKUN]** Buat mailbox/layanan email domain, misalnya
      `no-reply@dinozlink.com`, untuk OTP dan reset kata sandi.
- [ ] **[AKUN]** Pasang DNS **SPF**, **DKIM**, dan **DMARC** sesuai
      petunjuk layanan email; uji kirim OTP ke Gmail dan pastikan
      masuk Kotak Masuk, bukan Spam.
- [ ] **[KODE]** Isi `MAIL_*` produksi di `.env` server (jangan
      commit kredensial), lalu uji daftar akun + OTP + lupa kata sandi
      dari domain produksi.

## 3. Keamanan produksi

- [ ] **[AKUN]** Buat widget Cloudflare Turnstile, isi site/secret key
      di `.env` server, uji register/login/forgot-password.
- [ ] **[AKUN]** Admin enroll 2FA TOTP dan simpan recovery code di
      tempat aman, baru aktifkan enforcement 2FA admin.
- [ ] **[KODE]** Pastikan `APP_DEBUG=false`, cookie sesi aman, dan
      halaman legal (terms, privacy, payment, anti-fraud) sudah
      ditinjau isinya untuk produksi.

## 4. Jaringan iklan dan preset

- [ ] **[AKUN]** Daftar Adsterra mengikuti
      [ADSTERRA_SIGNUP.md](ADSTERRA_SIGNUP.md) (Monetag dan HilltopAds
      sudah dimiliki).
- [ ] **[AKUN]** Verifikasi domain produksi di Monetag dan Adsterra
      untuk preset aktif; HilltopAds hanya bila dipakai manual.
- [ ] **[AKUN]** Ungkapkan model countdown 3 artikel + bagi hasil
      member ke tiap jaringan dan simpan persetujuannya sebelum
      memasang script.
- [ ] **[AKUN]** Matikan kategori judi/dewasa/crypto/pinjaman/mVAS/APK
      di tiap jaringan; atur frequency cap format overlay.
- [ ] **[KODE]** Panel Admin → Iklan → **Buat preset rekomendasi**
      (11 slot nonaktif: Artikel 1 Monetag Popunder + Adsterra Social
      Bar + Native Banner; Artikel 2 Monetag Vignette + In-Page Push +
      Adsterra Native Banner; Artikel 3 Monetag In-Page Push +
      Adsterra Social Bar + Native Banner; Final Adsterra Direct
      Link/Smartlink terpisah dari tombol tujuan; Landing tepat 1
      Monetag Popunder ringan), lalu tempel script asli per slot
      menggantikan placeholder dan aktifkan satu per satu.
- [ ] **[KODE]** Uji alur penuh dari perangkat/jaringan lain: Artikel
      1 → 2 → 3 → Final → tujuan; iklan tidak menutup tombol, label
      publik "Konten tambahan" terlihat, Direct Link final terpisah
      dari tombol tujuan, URL tujuan tidak tampil sebelum tombol final.
- [ ] Atur popunder Artikel 1 dan landing dengan frequency cap
      paling ringan (landing disarankan maksimal 1 kali per pengunjung
      per 24 jam); jangan memasang popunder kedua dari jaringan lain
      sebelum hasil uji terukur, dan ungkapkan pemakaiannya ke jaringan.

## 5. Uji trafik kecil dan rekonsiliasi

- [ ] **[KODE]** Jalankan uji 100–500 klik asli dari pengunjung
      berbeda; klik sendiri tetap tidak valid dan tidak dihitung.
- [ ] **[KODE]** Masukkan laporan pendapatan harian tiap penyedia ke
      Panel Admin → Rekonsiliasi (manual/CSV); periksa rata-rata
      total pool, rata-rata per klik, preview kuota disetujui/ditolak,
      dan rincian per member terhadap aturan rata-rata >Rp35 semua disetujui, selain itu kuota floor(pool/Rp70).
- [ ] Sesuaikan tarif member (bawaan Rp35/klik valid) dan ambang/pembagi rekonsiliasi
      hanya dari data eCPM, rasio invalid, dan hold jaringan yang
      nyata; jangan menaikkan janji sebelum payout pertama cair.
- [ ] **[AKUN]** Hubungkan API statistik penyedia bila token dan
      pemetaan placement sudah tersedia; sampai itu manual/CSV.

## 6. Payout dan modal withdrawal

- [ ] **[AKUN]** Isi metode payout di Monetag, HilltopAds, dan
      Adsterra; lengkapi KYC atas nama pemilik bila diminta.
- [ ] **[UANG]** Siapkan modal awal membayar withdrawal member,
      karena jaringan membayar tertunda sedangkan member bisa meminta
      WD lebih dulu; minimum WD bawaan Rp50.000 dan biaya WD dapat
      diubah di Panel Admin.
- [ ] **[KODE]** Isi kanal Bantuan resmi (WhatsApp admin/grup/channel,
      email, Telegram) di Panel Admin → Bantuan dan aktifkan.
- [ ] Uji satu withdrawal kecil ujung ke ujung: member terverifikasi
      email → pengajuan → approve → processing → paid, dengan bukti
      transfer tersimpan di luar sistem.

## 7. Buka member umum

- [ ] Umumkan hanya setelah payout jaringan pertama benar-benar cair
      dan rekonsiliasi beberapa hari stabil.
- [ ] Pantau harian: klik kandidat, rasio invalid, laporan abuse,
      antrean withdrawal, dan kesehatan server/backup.
- [ ] Fitur lanjutan (referral, API publik, custom domain) baru
      dibangun setelah ada member dan trafik aktif.

# Panduan Daftar Adsterra untuk DinozLink

Panduan ini disiapkan sebelum DinozLink online. Pendaftaran dilakukan
pemilik sendiri atas nama sendiri; jangan pernah membagikan kata sandi
atau kode OTP akun Adsterra ke siapa pun.

> Tarif/CPM Adsterra tidak diterbitkan tetap dan berubah menurut negara,
> perangkat, format, dan kualitas trafik. Dokumen ini sengaja tidak
> menjanjikan angka pendapatan apa pun.

## Hasil akhir yang dituju

- Akun publisher Adsterra aktif atas nama pemilik DinozLink.
- Domain produksi DinozLink terdaftar dan terverifikasi di Adsterra.
- Empat unit iklan sesuai preset DinozLink siap disalin scriptnya:
  Native (Artikel 1), Social Bar (Artikel 2), Interstitial
  (Artikel 3), dan Native (Landing).
- Kategori iklan berbahaya dimatikan dan metode payout terisi.

## Titik mulai

- Email aktif khusus bisnis (misalnya email pengelola DinozLink).
- Domain produksi sudah dibeli dan DinozLink sudah bisa dibuka publik
  (lihat [LAUNCH_CHECKLIST.md](LAUNCH_CHECKLIST.md)). Pendaftaran akun
  bisa dimulai sebelum domain siap, tetapi verifikasi domain dan
  script penghasil uang baru bisa setelah domain online.
- Identitas dan rekening/metode payout atas nama sendiri bila diminta.

## Langkah pendaftaran

1. Buka situs resmi Adsterra dari browser, pilih menu pendaftaran
   publisher (Sign Up / Publisher). **Checkpoint:** pastikan alamatnya
   domain resmi Adsterra, bukan situs peniru.
2. Isi email bisnis, kata sandi kuat yang unik, dan nama lengkap sesuai
   identitas. Pilih peran **Publisher** (pemilik situs), bukan
   Advertiser.
3. Buka email verifikasi dari Adsterra dan klik tautan aktivasinya.
   **Hasil diharapkan:** bisa masuk ke dashboard publisher.
4. Lengkapi profil: negara Indonesia, bahasa, dan data kontak yang
   benar. Data palsu bisa membuat payout ditolak.
5. Tambahkan situs: menu **Websites → Add website**, isi domain
   produksi DinozLink (domain utama/redirect yang menampilkan halaman
   artikel), kategori situs yang paling mendekati (misalnya
   Entertainment/General), dan bahasa konten Bahasa Indonesia.
6. Verifikasi kepemilikan domain mengikuti cara yang diminta dashboard
   (biasanya memasang kode/meta verifikasi atau menunggu peninjauan).
   **Checkpoint screenshot:** status domain berubah menjadi
   terverifikasi/aktif sebelum membuat unit iklan.
7. Ungkapkan model DinozLink ke Adsterra sebelum script dipasang
   (lihat bagian pengungkapan di bawah). Simpan bukti persetujuannya.
8. Buat unit iklan sesuai preset, satu per satu:
   - **Artikel 1:** Add ad unit → **Native Banner**.
   - **Artikel 2:** Add ad unit → **Social Bar**.
   - **Artikel 3:** Add ad unit → **Interstitial**.
   - **Landing:** Add ad unit → **Native Banner** (unit terpisah dari
     Artikel 1 agar statistiknya tidak tercampur). Ini satu-satunya
     iklan ringan di landing; pendapatannya tidak masuk pool
     rekonsiliasi klik secara bawaan.
   Beri nama unit yang jelas, misalnya `DinozLink Artikel 1 Native`.
9. Untuk tiap unit, salin scriptnya lalu tempel di DinozLink:
   Panel Admin → Iklan → **Buat preset 3 penyedia** (bila belum) →
   Edit slot Adsterra yang sesuai → ganti placeholder dengan script
   asli → simpan → aktifkan.
10. Atur frequency cap format overlay (Social Bar/Interstitial)
    secukupnya agar pengunjung tidak dibombardir, dan matikan kategori
    iklan di bagian berikutnya.
11. Isi metode payout di pengaturan pembayaran dan lengkapi verifikasi
    identitas (KYC) bila diminta. **Checkpoint:** metode payout tampil
    tersimpan di dashboard.

## Kategori iklan yang dimatikan

Di pengaturan unit/situs Adsterra, matikan kategori berikut agar aman
untuk pengunjung dan reputasi domain:

- [ ] Judi dan taruhan
- [ ] Dewasa
- [ ] Crypto dan investasi berisiko
- [ ] Pinjaman online / keuangan berisiko
- [ ] mVAS (langganan SMS berbayar) dan APK/unduhan aplikasi
- [ ] Kategori lain yang menipu, misalnya tombol unduh palsu

## Pengungkapan model DinozLink ke jaringan

Sebelum script dipasang, sampaikan tertulis ke Adsterra (dan jaringan
lain) bahwa DinozLink adalah layanan shortlink dengan alur pengunjung
melewati 3 halaman artikel berhitung mundur (25/15/15 detik) lalu
halaman final 5 detik sebelum tombol link tujuan, iklan tampil di
halaman artikel/final/landing dengan label "Iklan" dan jarak aman dari
tombol lanjut, dan member publisher menerima bagi hasil tetap per klik
valid setelah rekonsiliasi pendapatan jaringan. Tanyakan apakah model
ini diizinkan dan format apa saja yang boleh dipakai. Jangan memasang
script sebelum ada jawaban jelas; akun bisa dibekukan bila modelnya
dianggap melanggar.

Aturan yang selalu dijaga DinozLink:

- Iklan tidak menyerupai tombol "Lanjut" atau tombol tujuan.
- Direct Link/Smartlink tidak menyamar sebagai tombol navigasi.
- Popunder belum dipakai pada preset bawaan; keputusan popunder ada di
  pemilik dan harus diungkapkan juga ke jaringan bila nanti dipakai.
- Klik pemilik sendiri tidak dihitung; jangan mengklik iklan sendiri.

## Setelah script terpasang

- Uji satu alur penuh dari perangkat dan jaringan berbeda (bukan akun
  pemilik): Artikel 1 → 2 → 3 → Final → tujuan.
- Pantau statistik Adsterra per unit selama uji trafik kecil
  (100–500 klik) sebelum membuka member umum.
- Masukkan laporan pendapatan harian Adsterra ke Panel Admin →
  Rekonsiliasi agar klik kandidat dinilai valid/tidak dari pendapatan
  nyata, bukan tebakan.

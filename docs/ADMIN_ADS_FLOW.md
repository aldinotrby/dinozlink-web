# Admin, Iklan, dan Alur Artikel DinozLink

Dokumen ini menjelaskan pemisahan role, panel admin, manajemen iklan dari
panel admin, dan alur klik shortlink 3 halaman artikel + halaman final.

## Pemisahan role

- **Admin** hanya untuk kontrol platform: memantau member, link, earning,
  withdrawal, iklan, artikel, laporan abuse, audit log, dan pengaturan
  monetisasi. Akun admin **tidak bisa** membuat/mengedit/menghapus shortlink,
  tidak punya dashboard publisher, wallet, earning, atau withdrawal member.
  Penegakan ada di backend (endpoint member menolak admin dengan 403) dan
  frontend (login admin langsung ke panel admin).
- **Member (publisher)** membuat shortlink, memantau statistik, mengelola
  saldo, dan mengajukan withdrawal. Member tidak bisa mengakses panel/API
  admin.
- Data lama tidak dihapus: bila akun admin lama terlanjur punya link/saldo,
  datanya tetap ada dan terlihat di kontrol member, tetapi aksi member baru
  diblokir.

## Alur klik pengunjung

```text
Klik shortlink
  -> Artikel 1 (scroll ke bawah + waktu minimum) -> Lanjutkan
  -> Artikel 2 (scroll ke bawah + waktu minimum) -> Lanjutkan
  -> Artikel 3 (scroll ke bawah + waktu minimum) -> Lanjutkan
  -> Halaman final DinozLink -> Generate Link Tujuan -> klik tujuan -> redirect
```

- Jumlah tahap artikel bisa diatur admin (1-3, bawaan 3).
- Setiap tahap memakai token sekali pakai yang dirotasi server; tahap tidak
  bisa dilompati dengan menebak URL, token lama tidak bisa dipakai ulang,
  dan waktu minimum tiap tahap divalidasi server.
- Tombol **Lanjutkan** aktif setelah pengunjung scroll mendekati bawah
  artikel (bila syarat scroll diaktifkan admin) dan waktu minimum terpenuhi.
  Bila artikel pendek/layar besar sehingga halaman tidak bisa di-scroll,
  tombol tetap aktif setelah waktu minimum.
- `raw_visit` tercatat saat shortlink dibuka. `valid_click`/`billable_event`
  dan earning pending hanya tercatat setelah seluruh alur selesai dan tombol
  tujuan di halaman final diklik, mengikuti aturan anti-fraud (klik sendiri,
  bot, duplikat dalam jendela deduplikasi, token reuse/kedaluwarsa tidak
  menghasilkan earning).

## Placement iklan

Iklan dipasang **dari panel admin**, bukan dengan mengedit kode. Admin
menempel script/HTML dari penyedia iklan (Adsterra, Monetag, HilltopAds,
Clickadu, sponsor langsung, dll.) ke slot, dan iklan otomatis tampil di
halaman terkait.

| Placement | Halaman |
| --- | --- |
| `landing` | Landing page |
| `article_1` | Halaman artikel tahap 1 |
| `article_2` | Halaman artikel tahap 2 |
| `article_3` | Halaman artikel tahap 3 |
| `final` | Halaman final DinozLink (generate link tujuan) |

Aturan slot:

- Setiap placement maksimal **3 slot aktif** (ditegakkan backend). Slot
  nonaktif tidak dirender; placement tanpa slot aktif tidak menampilkan
  iklan sama sekali. Landing dan halaman final bisa dimatikan iklannya
  dari pengaturan admin.
- Setiap slot: nama, platform, jenis iklan (banner, native, social bar,
  vignette/in-page push, popunder, direct link/smartlink, iframe, script
  custom, HTML sponsor), posisi (atas/tengah/bawah/sticky bawah/sidebar),
  kode script, aktif/nonaktif, urutan tampil, catatan.
- Mode render:
  - **Script halaman** — untuk jaringan iklan (Adsterra, Monetag, dll.) yang
    script-nya memang harus berjalan di halaman.
  - **Iframe terisolasi** — untuk HTML/banner sponsor biasa agar terpisah
    dari halaman utama.
- Setiap slot tampil dengan label publik netral **Konten tambahan** yang jelas dan jarak aman dari
  tombol Lanjutkan/tujuan. Jangan memasang iklan yang menyerupai tombol
  navigasi.
- Hanya tempel script dari penyedia tepercaya: script berjalan di browser
  pengunjung. Semua perubahan slot tercatat di audit log admin.
- Pratinjau: tombol pratinjau di panel admin membuka
  `/preview-iklan/{placement}`.

## Cara admin memasang iklan

1. Login sebagai admin, buka **Panel Admin -> Iklan**.
2. Pilih placement (Landing / Artikel 1 / Artikel 2 / Artikel 3 / Final).
3. Klik tambah slot, isi nama, platform, jenis iklan, posisi, dan mode
   render.
4. Tempel script dari dashboard penyedia iklan ke kolom kode.
5. Aktifkan slot (maksimal 3 aktif per placement), atur urutan, simpan.
6. Klik pratinjau untuk memastikan iklan tampil, lalu uji alur shortlink
   dari awal sampai halaman final.

## Preset rekomendasi 4 halaman + landing

Panel Admin -> Iklan menyediakan tombol **Buat preset rekomendasi**
yang membuat 11 slot nonaktif siap tempel script:

| Placement | Slot preset |
| --- | --- |
| Artikel 1 | Monetag Popunder, Adsterra Social Bar, Adsterra Native Banner |
| Artikel 2 | Monetag Vignette, Monetag In-Page Push, Adsterra Native Banner |
| Artikel 3 | Monetag In-Page Push, Adsterra Social Bar, Adsterra Native Banner |
| Final | Adsterra Direct Link/Smartlink sebagai slot sponsor terpisah di bawah tombol tujuan |
| Landing | Monetag Popunder tepat 1 slot skala ringan |

- HilltopAds tidak dipakai di preset ini, tetapi tetap tersedia
  sebagai pilihan platform manual serta pada rekonsiliasi/payout.
- Popunder Artikel 1 adalah satu-satunya popunder di alur artikel.
  Jangan memasang popunder kedua dari jaringan lain sebelum hasil uji
  popunder yang ada terukur.
- Popunder landing wajib frequency cap paling ringan, disarankan
  maksimal 1 kali per pengunjung per 24 jam, dan tidak boleh
  mengganggu navigasi atau login. Pendapatan landing tetap di luar
  pool validasi klik secara bawaan.
- Direct Link/Smartlink final tidak pernah menyamar sebagai tombol
  Lanjutkan/tujuan: slotnya terpisah, berlabel publik netral
  "Konten tambahan", dan berjarak aman dari tombol tujuan.
- Preset idempotent: klik lagi tidak menggandakan dan tidak menimpa
  slot/script asli yang sudah ada; hasilnya dilaporkan
  dibuat/dilewati dan tercatat di audit log. Slot preset lama yang
  masih placeholder dibersihkan/diganti migration v1.7.0; slot berisi
  script asli tidak dihapus atau dinonaktifkan paksa.
- Slot preset berisi kode placeholder dan **tidak bisa diaktifkan**
  sebelum admin menempel script asli penyedia menggantikan placeholder
  (ditegakkan backend). Placeholder juga tidak pernah dirender ke
  pengunjung.
- Catatan tiap slot berisi langkah mengambil script di dashboard
  penyedia, pengungkapan model ke jaringan, kategori terlarang yang
  dimatikan (judi/dewasa/crypto/pinjaman/mVAS/APK), frequency cap,
  label publik, dan jarak aman dari tombol.
- Panduan daftar Adsterra: [ADSTERRA_SIGNUP.md](ADSTERRA_SIGNUP.md).
  Urutan go-live: [LAUNCH_CHECKLIST.md](LAUNCH_CHECKLIST.md).

## Artikel

Admin mengelola artikel tahap 1-3 di **Panel Admin -> Artikel**: judul,
slug, ringkasan, isi (paragraf dipisah baris kosong, heading diawali `## `),
gambar sampul via URL, penulis, dan status terbit. Isi artikel adalah teks
aman, bukan HTML bebas. Tiga artikel contoh ter-seed otomatis saat migrasi
agar alur langsung bisa diuji.

## Pengaturan monetisasi

Di **Panel Admin -> Pengaturan**: CPM publisher, minimum withdrawal
(bawaan **Rp50.000**, dapat diubah admin)/biaya withdrawal,
jumlah tahap artikel, detik minimum per artikel, countdown halaman final,
syarat scroll, iklan landing/final, dan jendela duplikat.

CPM member bawaan adalah **Rp35.000 per 1.000 klik valid hasil
rekonsiliasi**, setara **Rp35 per klik** untuk member; selisih pendapatan
provider di atasnya adalah bagian platform. Earning tetap hanya lahir
setelah rekonsiliasi pendapatan. Rata-rata pool **di atas
Rp35/klik kandidat** menyetujui semua klik, member menerima
Rp35/klik. Rata-rata **Rp35 atau lebih rendah** menyetujui kuota
`floor(total pool / Rp70)` (minimal 1 klik bila pool positif) yang
dibagi proporsional per member; sisa ditolak periode itu. Pool Rp0
berarti kuota 0. Earning berstatus pending sampai
dikonfirmasi admin. Lihat `docs/MONETIZATION_VALIDATION.md`.

## Gambar sampul artikel

Di Panel Admin → Artikel, tiap tahap punya tepat 2 opsi sampul:
**Upload gambar** (file JPG/PNG/WebP maks. 5 MB dari komputer/HP,
pratinjau sebelum upload, bisa diganti/dihapus) atau **URL gambar**
(alamat file gambar langsung berakhiran .jpg/.png/.webp; URL halaman
pencarian seperti Google imgres ditolak). File upload tersimpan di
`storage/app/public/article-covers` dengan nama acak dan ter-audit;
jalankan `php artisan storage:link` sekali di server agar gambar
bisa diakses pengunjung. Sampul yang gagal dimuat menampilkan
placeholder "Sampul belum tersedia".

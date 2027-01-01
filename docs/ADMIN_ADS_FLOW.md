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
- Setiap slot tampil dengan label **Iklan** yang jelas dan jarak aman dari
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

## Preset 3 penyedia per artikel

Panel Admin -> Iklan menyediakan tombol **Buat preset 3 penyedia** yang
membuat 11 slot nonaktif siap tempel script, tanpa popunder:

| Placement | Slot preset |
| --- | --- |
| Artikel 1 | Monetag Vignette, HilltopAds In-Page Push, Adsterra Native |
| Artikel 2 | Adsterra Social Bar, Monetag In-Page Push, HilltopAds Banner |
| Artikel 3 | HilltopAds In-Page Push, Adsterra Interstitial, Monetag Native |
| Final | Monetag In-Page Push (satu slot ringan, tidak menutup tombol tujuan) |
| Landing | Adsterra Native (satu iklan ringan) |

- Tiap artikel berisi 3 penyedia berbeda dengan jenis iklan berbeda;
  penyedia dirotasi antarartikel agar frequency cap tidak cepat habis.
- Preset idempotent: klik lagi tidak menggandakan dan tidak menimpa
  slot/script yang sudah ada; hasilnya dilaporkan dibuat/dilewati dan
  tercatat di audit log.
- Slot preset berisi kode placeholder dan **tidak bisa diaktifkan**
  sebelum admin menempel script asli penyedia menggantikan placeholder
  (ditegakkan backend). Placeholder juga tidak pernah dirender ke
  pengunjung.
- Landing hanya satu iklan ringan untuk member/orang yang mampir ke
  halaman utama; pendapatannya tambahan pemilik dan tidak masuk pool
  rekonsiliasi klik secara bawaan.
- Catatan tiap slot berisi langkah mengambil script di dashboard
  penyedia serta peringatan frequency cap, label iklan, dan jarak aman
  dari tombol.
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
setelah rekonsiliasi pendapatan. Target bawaan Rp60 per klik
disetujui: rata-rata pool mencapai target berarti semua kandidat
disetujui; pool positif di bawah target menyetujui kuota
`floor(total pool / Rp60)` (minimal 1 klik) yang dibagi proporsional
per member, sehingga tidak pernah menolak semua klik. Kredit klik
dalam kuota dibatasi `min(CPM/1000, max(target, pool/kuota) × 70%)` = Rp35 bawaan. Earning berstatus pending sampai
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

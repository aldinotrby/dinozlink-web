# Rekonsiliasi Pendapatan Iklan DinozLink

Dokumen ini menjelaskan cara earning publisher diputuskan. Intinya jujur
dan sederhana: **jaringan iklan tidak melaporkan pendapatan per klik
publisher**. Provider melaporkan pendapatan **agregat** per tanggal dan
placement, dan laporan itu sering **terlambat** (hari berikutnya atau
lebih). Karena itu DinozLink tidak mengkredit wallet saat klik selesai,
melainkan menunggu laporan provider lalu merekonsiliasi per tanggal.

## Alur klik dan timer

1. Pengunjung membuka shortlink dan melewati artikel tahap 1, 2, 3,
   lalu halaman final. Timer minimum per tahap ditegakkan server
   (`min_wait_until`), bukan hanya hitung mundur di browser:
   - `article_1_seconds` = 25 detik
   - `article_2_seconds` = 15 detik
   - `article_3_seconds` = 15 detik
   - `final_countdown_seconds` = 5 detik
2. Halaman final tidak punya konsep "generate link": setelah hitung
   mundur 5 detik selesai, tombol menuju tautan tujuan aktif.
3. Klik yang menyelesaikan alur dan lolos anti-fraud (token berurutan,
   min-time server, bukan bot/self-click, bukan duplikat dalam jendela
   deduplikasi — duplikat memeriksa event `candidate_click`,
   `valid_click`, dan `billable_event` terakhir) dicatat sebagai event
   `candidate_click` dan earning berstatus `awaiting_reconciliation`
   dengan `reconciliation_date` = hari ini (timezone aplikasi) dan
   estimasi `estimated_amount = CPM/1000`.
4. **Belum ada kredit wallet** pada tahap kandidat. Saldo pending baru
   bertambah bila rekonsiliasi menyetujui tanggal tersebut.

## Pool, rata-rata, dan ambang

Untuk satu tanggal, pool adalah total `revenue_idr` laporan provider
aktif pada placement `article_1`, `article_2`, `article_3`, `final`,
dan `flow_total`. Placement `landing` hanya ikut bila setting
`reconciliation_include_landing` aktif (bawaan mati) atau admin
memintanya saat proses.

> Peringatan dobel hitung: jangan memasukkan laporan per placement
> **dan** `flow_total` untuk pendapatan yang sama. Pilih salah satu
> cara pelaporan per provider/tanggal.

Rata-rata pendapatan provider per klik kandidat:

```
rata-rata = pool / jumlah kandidat awaiting tanggal tersebut
```

Keputusan (setting dapat diubah admin):

| Kondisi | Hasil |
| --- | --- |
| Belum ada laporan aktif | `awaiting_reports`, tanpa kredit |
| Rata-rata >= `reconciliation_valid_threshold_idr` (bawaan Rp60) | Disetujui |
| Rata-rata < `reconciliation_reject_threshold_idr` (bawaan Rp50) | Ditolak (`reconciliation_rejected`) |
| Rp50 <= rata-rata < Rp60 | Ditahan (`held`) sampai admin memutuskan manual `approve`/`reject` |

Keputusan manual hanya berlaku di pita tahan; di luar pita itu ambang
otomatis yang menentukan.

## Kredit per klik dan cap publisher

Kredit per klik yang disetujui dibatasi dua arah:

```
cap publisher = rata-rata * publisher_revenue_share_percent / 100   (bawaan 70%)
kredit/klik   = min(CPM/1000, cap publisher)
```

Contoh cap: CPM Rp10.000 berarti estimasi Rp10/klik. Bila pool tanggal
itu Rp55.000 untuk 1.000 kandidat, rata-rata = Rp55/klik (pita tahan).
Bila admin menyetujui manual, cap = 55 × 70% = Rp38,50, dan kredit =
min(10, 38,50) = Rp10/klik. Sebaliknya bila CPM dinaikkan menjadi
Rp100.000 (estimasi Rp100/klik) pada pool yang sama, kredit dibatasi
cap Rp38,50/klik — total kredit tidak pernah melebihi bagian publisher
(70%) dari pendapatan provider yang benar-benar dilaporkan.

Saat disetujui: earning menjadi `estimated` dengan `amount` = kredit,
wallet publisher dikredit saldo **pending** (ledger idempoten), event
`valid_click` + `billable_event` dicatat, dan counter tautan naik.
Earning `estimated` kemudian dikonfirmasi admin menjadi saldo tersedia
lewat alur konfirmasi yang sudah ada. Saat ditolak: earning menjadi
`reconciliation_rejected` dengan alasan, tanpa kredit wallet.

Memproses ulang tanggal yang sudah final bersifat idempoten (tidak ada
kredit ganda). Rekonsiliasi yang sudah diproses dapat **dibalik**
(reverse): kredit pending ditarik lewat baris ledger debit reversal
(ledger tetap append-only), earning kembali
`awaiting_reconciliation`, status rekonsiliasi menjadi `reversed`, lalu
tanggal itu dapat diproses ulang, misalnya setelah laporan koreksi
masuk. Earning yang sudah `confirmed` ke saldo tersedia memblokir
reversal dengan error validasi.

## Laporan manual dan CSV

Admin memasukkan laporan lewat panel/API admin:

- `POST /api/admin/reconciliation/reports` — satu laporan manual.
- `POST /api/admin/reconciliation/reports/import` — impor CSV dengan
  field teks `csv`.
- `GET /api/admin/reconciliation` — setting, pratinjau periode,
  laporan, status kredensial (termasking), dan template CSV.
- `POST /api/admin/reconciliation/process` — `{date, decision?}`.
- `POST /api/admin/reconciliation/{publicId}/reverse`.
- `PATCH /api/admin/reconciliation/credentials` — `{platform, api_key?}`.

Kolom CSV persis:

```
platform,report_date,placement,impressions,provider_clicks,currency,revenue_amount,exchange_rate_idr,notes
adsterra,2026-12-27,flow_total,10000,120,USD,4.50,16000,Contoh laporan agregat
hilltopads,2026-12-27,article_1,8000,90,IDR,45000,1,
```

`revenue_idr = revenue_amount * exchange_rate_idr`. Untuk mata uang
IDR, `exchange_rate_idr` boleh dikosongkan (bawaan 1); untuk mata uang
lain wajib diisi kurs ke IDR yang dipakai admin. Placement yang sah:
`landing`, `article_1`, `article_2`, `article_3`, `final`,
`flow_total`.

Setiap laporan punya fingerprint dari isinya (platform, tanggal,
placement, impressions, provider_clicks, currency, revenue_amount,
exchange_rate_idr). Laporan yang sama persis ditolak 422 pada input
manual dan dilewati (dihitung sebagai `skipped_duplicates`) pada impor
CSV, agar pool tidak terhitung dua kali. Baris CSV tidak valid juga
dilewati dan dilaporkan per baris; header yang salah menggagalkan
impor dengan 422.

Perintah terjadwal harian menjalankan rekonsiliasi kemarin:

```
php artisan dinozlink:reconcile-revenue            # kemarin
php artisan dinozlink:reconcile-revenue --date=2026-12-27
```

Tanpa laporan hasilnya `awaiting_reports` tanpa kredit, jadi aman
dijalankan sebelum laporan manual/CSV dimasukkan.

## API provider: belum terhubung

**Status saat ini: `api_not_connected`.** Manual/CSV di atas adalah
jalur yang bekerja. Menyimpan API key lewat endpoint kredensial hanya
menyimpannya terenkripsi untuk masa depan; itu bukan bukti koneksi,
dan API tidak pernah mengembalikan kuncinya.

Adapter masa depan yang terdokumentasi publik:

- **Adsterra Publisher API** — token dikirim sebagai header
  `X-API-Key`, base URL `https://api3.adsterratools.com/publisher`,
  statistik impressions/clicks/CTR/CPM/revenue per tanggal, domain,
  dan placement. Sumber:
  <https://help-publishers.adsterra.com/en/articles/5385760-api> dan
  <https://adsterra.com/blog/how-to-use-adsterra-publishers-api/>.
- **HilltopAds Publisher API** — <https://hilltopads.com/publishers/api>.

Adapter tersebut belum dibangun dan tidak boleh diklaim terhubung
tanpa kredensial milik user sendiri, domain yang terdaftar di
provider, dan pemetaan placement provider ke placement DinozLink
(`article_1`/`article_2`/`article_3`/`final`/`flow_total`) yang
terverifikasi. Bila nanti dibangun, hasil tarikan API harus masuk
sebagai laporan `ad_revenue_reports` (source `api`) dengan fingerprint
yang sama, sehingga rekonsiliasi, ambang, cap, dan reversal di atas
tetap berlaku apa adanya.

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

Tarif bawaan member adalah CPM Rp35.000, setara Rp35/klik valid.
Bila rata-rata pendapatan provider Rp60/klik, cap publisher =
60 × 70% = Rp42 dan kredit = min(35, 42) = Rp35/klik; sisa Rp25 adalah
bagian platform. Pada gross Rp89/klik member tetap Rp35 dan platform
memperoleh Rp54. Pada gross Rp50/klik (pita tahan) yang disetujui admin,
cap = 50 × 70% = Rp35 sehingga member menerima tepat Rp35. Gross di
bawah Rp50/klik ditolak dan tidak menghasilkan kredit.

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

## Dashboard total keuangan dan kesesuaian trafik (v1.5.0)

Panel Admin → Rekonsiliasi mempunyai dashboard total dengan filter
7 hari, 30 hari, atau rentang tanggal custom. Tiga penyedia tampil
semua: **Monetag** berstatus **Manual/CSV**, sedangkan **HilltopAds**
dan **Adsterra** berstatus **API belum terhubung**. Form laporan
manual memakai pilihan penyedia yang jelas, dan contoh CSV berisi
baris Monetag, HilltopAds, dan Adsterra.

Dashboard memisahkan tiga lapis angka:

1. **Trafik** — raw visit, klik kandidat, klik terverifikasi
   (`billable_event`; event pendamping `valid_click` tidak dihitung
   dua kali), klik ditolak rekonsiliasi, klik invalid, kandidat yang
   masih menunggu, impresi dan klik dari laporan penyedia, rasio
   kandidat/raw, dan rasio terverifikasi/kandidat.
2. **Pendapatan dilaporkan** — total laporan aktif, pool klik
   (placement artikel/final/flow_total; landing hanya bila setting
   mengizinkan), pendapatan landing, rata-rata per klik kandidat dan
   per klik terverifikasi, status terhadap ambang lolos bawaan Rp60
   dan skenario rencana Rp97/klik, earning member yang dikreditkan,
   serta margin pemilik dari laporan dan per klik terverifikasi.
3. **Kas nyata** — payout penyedia yang benar-benar sudah diterima,
   pendapatan dilaporkan yang belum cair, kewajiban member, margin
   kas, rasio cakupan kas, dan kekurangan kas/modal talangan.

### Payout penyedia yang sudah diterima

Uang penyedia biasanya tidak bisa langsung diambil pada hari yang
sama; ada hold, minimum payout, dan jadwal pembayaran. Karena itu
laporan pendapatan dan payout cair dicatat terpisah:

- **Laporan pendapatan** (`ad_revenue_reports`) adalah angka agregat
  yang dilaporkan penyedia untuk tanggal/placement tertentu. Angka
  ini menentukan pool dan validasi klik, tetapi belum tentu sudah
  menjadi kas pemilik.
- **Payout diterima** (`provider_payouts`) dicatat admin hanya
  setelah uang benar-benar masuk ke PayPal/bank/metode lain. Fieldnya:
  penyedia, tanggal diterima, mata uang asal, jumlah, kurs ke IDR,
  jumlah IDR hasil konversi, metode, periode pendapatan yang dicakup
  (opsional), dan catatan. Catatan dapat diedit/dihapus dan semua
  perubahan masuk audit log.

Endpoint admin:

- `GET /api/admin/reconciliation?finance_start=YYYY-MM-DD&finance_end=YYYY-MM-DD`
  — data rekonsiliasi plus `finance`, `providers`, dan `payouts`.
- `POST /api/admin/reconciliation/payouts` — catat payout diterima.
- `PATCH /api/admin/reconciliation/payouts/{publicId}` — koreksi.
- `DELETE /api/admin/reconciliation/payouts/{publicId}` — hapus.

### Cara membaca total dan peringatan

- **Total kewajiban member saat ini** = saldo pending + saldo
  tersedia/terkonfirmasi + saldo tereservasi. Withdrawal menunggu
  adalah bagian dari saldo tereservasi, jadi tidak ditambahkan lagi
  agar tidak dobel hitung.
- **Belum cair** = pendapatan dilaporkan sepanjang waktu dikurangi
  payout yang sudah diterima sepanjang waktu, total dan per penyedia.
- **Rasio cakupan kas** = payout diterima sepanjang waktu dibagi
  (total kewajiban saat ini + withdrawal member yang sudah dibayar
  sepanjang waktu). Di bawah 100% berarti kas penyedia yang cair
  belum menutup uang yang sudah dibayar ke member plus kewajiban
  yang masih harus dibayar; selisihnya adalah kebutuhan modal
  talangan sampai payout berikutnya cair.
- **Margin laporan** = pendapatan pool dilaporkan dikurangi earning
  member yang dikreditkan pada rentang. Ini margin di atas kertas.
- **Margin kas rentang** = payout diterima pada rentang dikurangi
  withdrawal member yang dibayar pada rentang. Ini arus kas nyata
  pada rentang tersebut.
- Peringatan muncul bila kas belum menutup kewajiban, pendapatan
  pool dilaporkan lebih kecil dari earning member yang dikreditkan,
  ada kandidat tanpa laporan, atau rata-rata per kandidat masih di
  bawah ambang lolos.
- Tabel harian menampilkan tanggal, raw, kandidat, terverifikasi,
  pendapatan pool, rata-rata/klik, earning member, margin, dan status
  ambang. Data kosong tampil 0; dashboard tidak mengarang angka.

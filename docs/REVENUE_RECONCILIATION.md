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

## Pool, target, dan kuota persetujuan sebagian proporsional

Untuk satu tanggal, sistem menjumlahkan laporan aktif placement
artikel 1/2/3/final/flow_total menjadi **total pool**. Laporan landing
hanya ikut pool bila `reconciliation_include_landing` aktif. Rata-rata
adalah total pool dibagi klik kandidat tanggal itu.

Target bawaan adalah **Rp60 pendapatan per klik disetujui**
(`reconciliation_valid_threshold_idr`, label UI: target pendapatan per
klik disetujui). Aturannya:

| Keadaan pool | Hasil |
| --- | --- |
| Belum ada laporan | `awaiting_reports`; kandidat tetap menunggu, belum ada kredit |
| Rata-rata ≥ Rp60/klik kandidat | Semua kandidat disetujui (`approved`) |
| Total pool > 0 tetapi rata-rata < Rp60 | Kuota `floor(total pool / Rp60)`, minimal **1 klik**, disetujui sebagian (`partially_approved`); sisa ditolak periode itu |
| Total pool = 0 | Kuota 0; tidak ada klik yang disetujui (`rejected`) |

**Pool positif tidak pernah menolak semua klik.** Contoh: 100 kandidat
dengan pool Rp4.000 (rata-rata Rp40) menyetujui
`floor(4000 / 60) = 66` klik dan menolak 34. Pool Rp7.000 untuk 100
kandidat menyetujui semuanya. Pool kecil positif, misalnya Rp1,
tetap menyetujui 1 klik terbaik.

Kuota dibagi **proporsional per member** berdasarkan kontribusi klik
kandidat dengan metode largest remainder. Contoh kontribusi
50/30/20 dari 100 kandidat dengan kuota 66 menghasilkan 33/20/13.
Di dalam member, klik kualitas terbaik dipilih lebih dulu (sinyal
perangkat/browser/sistem/referrer/negara dan sesi yang lengkap),
lalu yang paling awal bila kualitas sama.

Preview di Panel Admin → Rekonsiliasi menampilkan sebelum proses:
total pool, jumlah kandidat, rata-rata, kuota disetujui, jumlah
ditolak, total kredit, dan rincian per member. Riwayat proses juga
mencatat kuota disetujui dan jumlah ditolak.

Kredit per klik dalam kuota:

```text
cap publisher = max(target, total pool / kuota) * publisher_revenue_share_percent / 100 (bawaan 70%)
kredit/klik   = min(CPM publisher / 1000, cap publisher)
```

Dengan CPM Rp35.000, target Rp60, dan bagian publisher 70%, cap adalah
Rp42 sehingga kredit tetap **Rp35/klik**. Pool Rp8.900 untuk 100 klik
(rata-rata Rp89) menyetujui semua dan member menerima total Rp3.500.
Pool Rp4.000 untuk 100 klik mengkreditkan 66 × Rp35 = Rp2.310.

Kredit masuk saldo pending; saldo tersedia bertambah setelah earning
pending dikonfirmasi admin. Proses ulang periode final bersifat
idempotent. Reverse periode `approved`, `partially_approved`, atau
`rejected` menarik kredit pending melalui ledger reversal append-only
dan mengembalikan earning ke kandidat menunggu, kecuali earning yang
sudah dikonfirmasi memblokir reverse.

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
   per klik terverifikasi, status kuota terhadap target bawaan Rp60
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
  bawah target sehingga periode masuk kuota sebagian proporsional.
- Tabel harian menampilkan tanggal, raw, kandidat, terverifikasi,
  pendapatan pool, rata-rata/klik, earning member, margin, dan status
  kuota (`partial_proportional` untuk pool positif di bawah target,
  `zero_pool` untuk pool nol). Data kosong tampil 0; dashboard tidak mengarang angka.

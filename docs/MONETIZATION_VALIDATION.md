# Validasi Monetisasi DinozLink — Jaringan Iklan, Sponsor, dan Ekonomi CPM Indonesia

> **Status:** riset meja (*desk research*) awal. **Pembaruan v1.2.1:**
> tarif member yang dipasang adalah CPM Rp35.000 per 1.000 klik valid
> hasil rekonsiliasi (Rp35/klik). **Pembaruan v1.6.2:** rata-rata
> pool di atas Rp35/klik kandidat menyetujui semua klik; rata-rata
> Rp35 atau lebih rendah menyetujui kuota proporsional
> `floor(pool/Rp70)` minimal 1 klik bila pool positif. Pool Rp0
> berarti kuota 0. **Pembaruan v1.7.0:** preset aktif mengikuti
> rekomendasi pemilik 2 Januari 2027 — Artikel 1 Monetag Popunder +
> Adsterra Social Bar + Native Banner; Artikel 2 Monetag Vignette +
> In-Page Push + Adsterra Native Banner; Artikel 3 Monetag In-Page
> Push + Adsterra Social Bar + Native Banner; Final Adsterra Direct
> Link/Smartlink terpisah dari tombol tujuan; Landing tepat 1 Monetag
> Popunder ringan (disarankan maksimal 1 kali per pengunjung per 24
> jam, di luar pool validasi klik). HilltopAds tidak dipakai di preset
> ini, tetapi tetap pilihan manual/rekonsiliasi. Catatan riset historis
> di bawah yang menyarankan mulai tanpa popunder adalah konteks awal,
> bukan preset aktif.
> Angka break-even historis di bawah tetap konteks riset, bukan tarif aktif.
> **Tanggal akses sumber:** 26 Desember 2026.
> **Ruang lingkup:** trafik halaman perantara (*interstitial/countdown*) shortlink
> DinozLink, terutama pengunjung Indonesia, dan hubungannya dengan CPM yang
> dijanjikan ke publisher DinozLink.
> **Bukan nasihat hukum, pajak, atau keuangan.** Kategori iklan sensitif dan
> struktur payout tetap perlu ditinjau sebelum produksi.

Dokumen ini memisahkan empat jenis informasi agar angka pemasaran tidak
diperlakukan sebagai pendapatan yang sudah terbukti:

| Label | Arti |
|---|---|
| **[Resmi]** | Tertulis di situs, help center, atau kebijakan resmi jaringan/Google pada tanggal akses. Tetap bisa berubah dan ketersediaan metode bisa bergantung negara akun. |
| **[Klaim pemasaran]** | Klaim jaringan, studi kasus pilihan, atau siaran pers. Berguna sebagai petunjuk, bukan jaminan CPM DinozLink. |
| **[Sekunder]** | Ulasan/pembanding pihak ketiga yang mengutip halaman resmi. Dipakai hanya bila halaman resmi publisher tidak terbaca/terindeks saat riset, dan wajib dikonfirmasi di dashboard/kontrak sebelum uang dipertaruhkan. |
| **[Hipotetis]** | Asumsi hitung untuk uji sensitivitas. Bukan data pasar dan bukan janji tarif. |

## 1. Kesimpulan singkat

1. **Tidak ditemukan rate card resmi yang dapat diverifikasi untuk CPM
   interstitial shortlink Indonesia** dari Adsterra, Monetag/PropellerAds,
   HilltopAds, Clickadu, atau Galaksion/ProfitOn. Jaringan-jaringan itu umumnya
   menyatakan CPM/eCPM dinamis menurut GEO, perangkat, format, kualitas trafik,
   dan permintaan advertiser. Karena itu CPM publisher DinozLink **tidak boleh
   dikunci dari blog, studi kasus, atau bid advertiser**.
2. **Shortlist uji realistis:** Monetag dan Adsterra lebih dulu, lalu
   HilltopAds. Clickadu layak sebagai cadangan setelah trafik dan saldo uji
   cukup besar. Galaksion sekarang menyalurkan publisher ke ProfitOn dan
   mensyaratkan trafik yang jauh lebih besar, sehingga bukan pilihan awal.
3. **AdSense tidak cocok untuk halaman countdown/interstitial DinozLink.**
   Kebijakan Google melarang iklan pada halaman non-konten/halaman yang dibuat
   khusus untuk menampilkan iklan, insentif klik/tampilan, pop-under, dan
   penempatan yang menimbulkan klik tidak sengaja di dekat kontrol navigasi.
   Model bagi hasil per klik valid juga memperbesar risiko insentif dan klik
   tidak valid. Jangan pasang AdSense di interstitial; penggunaan di halaman
   konten terpisah pun memerlukan penilaian kebijakan tersendiri.
4. **Format awal yang paling aman diuji** adalah banner/native, in-page push,
   vignette, atau Social Bar dengan *frequency cap*, label iklan yang jelas,
   dan jarak aman dari tombol “Lanjut”. **Jangan** menjadikan Smartlink/
   Direct Link/SKIM sebagai tombol lanjut ke tujuan, dan jangan mulai dengan
   popunder sebelum dampaknya ke penyelesaian redirect, reputasi domain, dan
   keluhan pengguna terukur.
5. **Model shortlink harus diungkapkan tertulis ke jaringan sebelum kode
   dipasang:** pengunjung melewati countdown, publisher DinozLink menerima
   bagi hasil berdasarkan event valid/billable, dan DinozLink melakukan
   penyaringan self-click/bot/duplikat. Persetujuan umum “situs diterima”
   belum tentu berarti model insentif ini diterima.
6. **CPM contoh lama Rp10.000 belum terbukti berkelanjutan; tarif aktif v1.2.1 adalah Rp35.000 dengan gerbang rekonsiliasi.**
   Pada skenario hipotetis konservatif di dokumen ini, tarif itu hanya aman
   bila eCPM bersih jaringan, rasio impresi, dan rasio billable cukup tinggi.
   Tarif awal sebaiknya ditetapkan sebagai persentase konservatif dari
   pendapatan bersih yang benar-benar diterima, atau CPM rendah yang direvisi
   setelah data uji dan payout pertama masuk.

## 2. Konteks DinozLink yang memengaruhi monetisasi

Berdasarkan `SPEC.md` MVP:

- Pengunjung membuka shortlink, menunggu countdown di halaman perantara,
  menekan lanjut, lalu diarahkan ke URL tujuan.
- `raw_visit`, `valid_click`, dan `billable_event` adalah hal berbeda.
  Earning publisher dihitung dari billable event, bukan dari setiap kunjungan
  mentah dan bukan otomatis dari setiap impresi iklan.
- Earning awal berstatus estimasi/pending dan baru dikonfirmasi setelah
  rekonsiliasi. Prinsip ini harus dipertahankan karena jaringan dapat
  menahan, mengurangi, atau membalikkan pendapatan invalid traffic.
- Slot iklan MVP masih adapter `null`/`manual`; belum terhubung ke jaringan
  mana pun dan AdSense memang tidak dipasang pada interstitial.

Konsekuensi ekonominya: satu billable event dapat menghasilkan nol, satu,
atau beberapa impresi yang dihitung jaringan. Sebaliknya, jaringan dapat
menghitung impresi dari kunjungan yang oleh DinozLink dinyatakan invalid.
Karena itu perbandingan yang benar bukan “CPM jaringan vs CPM publisher”
secara langsung, melainkan pendapatan bersih jaringan per 1.000 billable
event setelah semua potongan.

Risiko khas model ini:

- Publisher DinozLink punya insentif mendatangkan klik, termasuk klik sendiri,
  trafik beli, bot, atau ajakan klik. Jaringan dapat menilai pola itu sebagai
  *incentivized/artificial traffic* walaupun pengunjung akhir tidak dibayar.
- Tombol lanjut adalah kontrol navigasi utama. Iklan yang terlalu dekat,
  menyerupai tombol, membuka tab tak terduga, atau menutupi countdown akan
  menaikkan klik tidak sengaja dan keluhan.
- Tujuan shortlink dibuat pengguna dan dapat berubah kualitasnya. Kategori
  tujuan, laporan abuse, Safe Browsing, dan moderasi tautan memengaruhi
  reputasi domain redirect dan penerimaan jaringan.
- Vertikal yang sering mengisi inventaris pop/push — judi/iGaming, dewasa,
  dating, crypto, pinjaman, *sweepstakes*, mVAS/carrier billing, APK — dapat
  merusak kepercayaan dan menimbulkan risiko hukum/reputasi di Indonesia.
  Pengaturan awal harus *mainstream only* dan daftar pengecualian kategori
  harus diputuskan user sebelum uji.

## 3. Shortlist

| Prioritas | Jaringan | Alasan masuk shortlist | Hambatan utama | Format uji yang disarankan |
|---|---|---|---|---|
| 1A | **Monetag** (sisi publisher PropellerAds) | Tanpa minimum trafik ketat **[Resmi]**; payout minimum rendah via PayPal **[Resmi]**; format vignette/in-page push/SmartLink **[Resmi]** | Jadwal default akun baru lambat; SmartLink mudah disalahgunakan sebagai pengalih tujuan; kategori iklan harus dikendalikan | Vignette atau in-page push; SmartLink hanya tombol sponsor terpisah dan berlabel bila disetujui tertulis |
| 1B | **Adsterra** | Tanpa minimum trafik **[Resmi]**; Social Bar/interstitial/native/banner **[Resmi]**; opsi local bank transfer **[Resmi/Sekunder untuk rincian]** | Minimum PayPal lebih tinggi daripada Paxum/WebMoney; interstitial disebut sebagai bagian Social Bar dan mungkin perlu bantuan support **[Resmi]** | Social Bar, native, banner; interstitial hanya setelah persetujuan format dan uji UX |
| 2 | **HilltopAds** | Tanpa minimum trafik **[Resmi]**; payout mingguan Net7 mulai $20 **[Resmi]**; materi resmi khusus trafik Indonesia **[Klaim pemasaran]** | Minimum per metode tidak semuanya $20; status PayPal perlu dikonfirmasi di dashboard **[Sekunder]**; Direct Link berisi popunder **[Resmi]** | In-page, banner, MultiTag yang dibatasi; hindari Direct Link sebagai tombol lanjut |
| 3 | **Clickadu** | Format popunder/in-page push/banner/SKIM relevan dengan trafik perantara **[Sekunder]** | Minimum payout sekitar $50 **[Sekunder]**; halaman resmi publisher tidak cukup terbaca dalam riset ini; SKIM berisiko mengaburkan navigasi | In-page push/banner lebih dulu; SKIM hanya elemen sponsor terpisah |
| Nanti | **Galaksion → ProfitOn** | Pengalaman pop/push dan pasar Asia **[Sekunder]** | Publisher diarahkan ke ProfitOn; syarat sekitar 1.000 pengguna/hari dan minimum payout $50 **[Sekunder]** | Tunda sampai trafik harian stabil melewati syarat |
| Paralel | **Sponsor langsung** | Kontrol kategori, kreatif, harga, dan UX penuh; cocok untuk sponsor lokal/niche | Harus mencari sponsor, membuat kontrak, menagih, dan membuktikan trafik sendiri | Banner/native manual berlabel “Sponsor”, tautan sponsor terpisah dari tombol lanjut |
| Tolak untuk interstitial | **Google AdSense** | — | Kebijakan halaman non-konten, insentif, pop-under, dan klik tidak sengaja **[Resmi]** | Jangan pasang pada countdown/interstitial |

Urutan 1A/1B bukan berarti keduanya dipasang bersamaan di halaman yang sama.
Uji dilakukan bergantian atau dengan pembagian trafik yang terkendali agar
eCPM, invalid deduction, dan dampak UX dapat dibandingkan secara adil.

## 4. Penilaian per jaringan

### 4.1 Monetag / PropellerAds

Monetag adalah merek sisi publisher yang terkait PropellerAds; untuk
DinozLink, pendaftaran publisher dilakukan melalui Monetag, bukan dengan
membeli trafik sebagai advertiser PropellerAds.

**Syarat dan trafik**

- **[Resmi]** Tidak ada minimum trafik/pageview yang ketat dan situs baru
  dapat mulai, tetapi situs memerlukan trafik organik nyata, konten orisinal,
  kepatuhan kebijakan konten, dan domain self-hosted. Platform hosting gratis
  seperti Blogspot, WordPress.com, Wix, dan Weebly tidak didukung.
- **[Resmi]** Konten dewasa/ilegal dan trafik artifisial tidak disetujui.
  Bot, click fraud, klik berinsentif, dan trafik artifisial dilarang dan dapat
  menyebabkan suspensi akun.
- Implikasi DinozLink: domain produksi sendiri wajib. Karena halaman
  interstitial bukan halaman konten orisinal, persetujuan model shortlink
  harus diminta secara eksplisit; jangan mengandalkan lolos moderasi domain
  saja.

**Format**

- **[Resmi]** Popunder/pop ads, push notification, vignette banner, in-page
  push, SmartLink/Direct Link, serta solusi Telegram Mini App/APK.
- **[Resmi]** SmartLink dipromosikan untuk trafik redirect/404 dan tautan
  pada banner, tombol, atau teks. Untuk DinozLink, itu justru format paling
  berisiko bila dicampur dengan tombol lanjut karena pengguna mengharapkan
  URL tujuan, bukan penawaran advertiser.
- Klaim “kompatibel dengan AdSense”, “100% trafik”, “clean ads”, dan kenaikan
  yield AI adalah **[Klaim pemasaran]** dan tidak menghapus kebijakan Google
  maupun risiko kategori iklan.

**Payout**

- **[Resmi]** Minimum: PayPal $5, Skrill $5 (EUR), WebMoney $5,
  Payoneer $20/$30 menurut negara, kripto $100, wire/online banking/Revolut
  $500. Wire di bawah $1.000 dikenai biaya bank $50.
- **[Resmi]** Metode yang tersedia bergantung negara tempat tinggal akun;
  sebagian metode atau perubahan metode dapat memerlukan KYC. Monetag
  menyatakan tidak memungut komisi sendiri, tetapi penyedia pembayaran dapat
  memungut biaya.
- **[Resmi]** Akun baru default bulanan net30/hold30: bulan mencapai minimum,
  bulan berikutnya masa hold/review, pembayaran diproses tanggal 1–10 bulan
  sesudahnya. Jadwal dua mingguan tanggal 4 dan 19 dengan hold 4 hari dapat
  dipilih di dashboard. Mingguan setiap Kamis hanya untuk level Silver,
  Gold, dan Platinum Priority Program. Payout pertama tersedia dua minggu
  setelah mulai mengirim trafik.
- Implikasi: angka “weekly payout $5” di halaman pemasaran tidak boleh
  dibaca sebagai jadwal default akun baru.

**CPM Indonesia**

- **[Resmi]** Monetag menyatakan CPM bergantung GEO, perangkat, format, dan
  permintaan advertiser; modelnya eCPM. Tidak ditemukan tarif Indonesia
  resmi yang dapat dipakai untuk interstitial shortlink pada tanggal akses.

### 4.2 Adsterra

**Syarat dan trafik**

- **[Resmi]** Tidak ada minimum trafik publisher; akun, konfirmasi email,
  penambahan website, moderasi, pemilihan format, dan pemasangan kode adalah
  alur dasarnya. Smartlink dapat dipakai tanpa website.
- **[Resmi]** Trafik harus nyata dari manusia; bot dan trafik berinsentif
  dilarang.
- **[Resmi]** Saat menambah website ada pilihan kategori dan toggle
  “BOOST CPM” yang bila aktif mengizinkan semua jenis iklan. Untuk DinozLink,
  toggle semacam itu **jangan diaktifkan** sebelum daftar kategori yang
  dilarang diputuskan dan dikonfirmasi dapat diblokir.
- Implikasi DinozLink: kemudahan moderasi bukan persetujuan atas model bagi
  hasil shortlink. Minta konfirmasi tertulis dan pengaturan kategori
  mainstream.

**Format**

- **[Resmi]** Popunder, Social Bar, interstitial, native, banner, in-page
  push, video, dan Smartlink/Direct Link.
- **[Resmi]** Panduan format Adsterra menyebut interstitial datang bersama
  unit Social Bar, tidak selalu tampil sebagai unit tunggal di dashboard,
  dan menyarankan menghubungi live chat untuk kodenya.
- **[Klaim pemasaran]** “100% fill rate”, “high CPM”, persetujuan sangat
  cepat, dan contoh CPM maksimum geo/perangkat tertentu tidak boleh menjadi
  asumsi pendapatan DinozLink.

**Payout**

- **[Resmi]** Panduan publisher menyebut minimum $5 untuk Paxum, metode
  Paxum/PayPal/WebMoney/wire/local bank transfer, dan local bank transfer
  dalam 40+ mata uang lokal. Panduan yang sama menyebut minimum local bank
  transfer $50, sedangkan tabel help center yang dikutip sumber sekunder
  Desember 2026 menyebut $25; perbedaan ini wajib dikonfirmasi di dashboard
  akun Indonesia sebelum memilih metode.
- **[Sekunder]** Tabel yang mengutip help center Adsterra: Paxum/WebMoney $5,
  PayPal $25, local bank transfer $25, kripto $100, wire $1.000; pembayaran
  dua kali sebulan sekitar tanggal 1–2 dan 16–17, NET15/setelah hold dua
  minggu, otomatis bila minimum tercapai. Biaya dan KYC berbeda per metode.
- Implikasi: local bank transfer menarik untuk Indonesia bila benar tersedia
  untuk akun user, tetapi jangan menjanjikan jadwal payout publisher
  DinozLink sebelum metode, biaya, kurs, dan KYC terverifikasi.

**CPM Indonesia**

- **[Resmi]** CPM dihitung per website dan bergantung negara pengunjung,
  perangkat, browser, OS, format, dan kualitas trafik.
- **[Klaim pemasaran]** Siaran pers studi kasus Adsterra Juni 2026 menyebut
  satu situs hiburan Indonesia dengan rata-rata CPM $3,30, trafik Indonesia
  hingga $7,80, popunder sekitar $10,90, dan native sekitar $1,50, pada
  lebih dari 1,5 juta impresi bulanan. Ini satu publisher terpilih dengan
  trafik pencarian hiburan, bukan shortlink countdown, bukan rata-rata pasar,
  dan bukan tarif yang dijanjikan ke DinozLink. Angka ini hanya menunjukkan
  bahwa hasil tinggi *pernah diklaim* pada inventaris tertentu; angka ini
  tidak dipakai dalam skenario konservatif dokumen ini.

### 4.3 HilltopAds

**Syarat dan trafik**

- **[Resmi]** Tidak ada minimum trafik. Website diverifikasi dengan file TXT,
  meta tag, atau DNS TXT, lalu melewati moderasi manual yang disebut dapat
  memakan waktu hingga 24 jam.
- **[Resmi]** Direct Link dapat memonetisasi trafik media sosial tanpa
  website, tetapi trafik harus genuine dan penempatan harus mematuhi aturan
  HilltopAds serta platform asal.
- **[Resmi]** Halaman Indonesia HilltopAds menyarankan popunder, in-page
  push, dan Direct Link/Smartlink untuk trafik Indonesia yang mobile-first.
  Itu rekomendasi pemasaran, bukan bukti CPM DinozLink.
- Implikasi DinozLink: verifikasi domain dan moderasi manual memberi titik
  yang baik untuk mengungkapkan model shortlink secara tertulis sebelum uji.

**Format**

- **[Resmi]** Popunder/popup, in-page push, banner, video VAST, video slider,
  MultiTag, dan Direct Link.
- **[Resmi]** Direct Link berisi iklan popunder; klik mengarahkan pengguna
  ke halaman advertiser. Karena itu Direct Link tidak boleh menggantikan
  atau menyamar sebagai tombol lanjut DinozLink.
- **[Klaim pemasaran]** “Highest paying”, “100% safe ads”, dan “clean ad
  feeds” tetap memerlukan uji kreatif nyata dan kontrol kategori.

**Payout**

- **[Resmi]** Minimum mulai $20 menurut metode; pembayaran otomatis mingguan
  Net7 setiap Selasa setelah masa hold tujuh hari dari akhir periode,
  bila saldo mencapai minimum dan informasi invoice/pembayaran lengkap.
- **[Resmi]** Metode yang disebut meliputi BTC, USDT TRC20/ERC20,
  Capitalist, Wise, PayPal, wire transfer, Paxum, dan WebMoney.
- **[Sekunder]** Rincian minimum per metode yang dikutip dari help center
  tidak seragam: e-wallet tertentu $20, USDT sekitar $100, BTC lebih tinggi,
  wire/UnionPay $1.000, dan PayPal dilaporkan sempat dijeda pada akhir 2026.
  Konfirmasi metode yang benar-benar tersedia untuk akun Indonesia, minimum,
  dan biayanya di dashboard sebelum uji.
- Implikasi: Net7 mingguan membantu arus kas dan rekonsiliasi lebih cepat,
  tetapi minimum $20 bukan berarti semua metode dapat dicairkan pada $20.

**CPM Indonesia**

- **[Resmi]** CPM tidak tetap dan bergantung GEO, format, kualitas trafik,
  dan permintaan advertiser. Contoh resmi pada halaman publisher adalah
  popunder AS/Jerman/Inggris dan banner AS/China, bukan Indonesia.
- **[Klaim pemasaran]** Artikel Indonesia menyebut CPM tinggi dan popunder
  stabil, tetapi tidak memberikan rate card Indonesia yang dapat
  diverifikasi untuk interstitial shortlink.

### 4.4 Clickadu

**Syarat, format, dan invalid traffic**

- **[Sekunder]** Format yang dilaporkan: banner, popunder, push/in-page push,
  instant text message, video pre-roll, dan SKIM. SKIM adalah tautan pada
  elemen halaman yang setelah diklik membuka halaman advertiser.
- **[Sekunder]** Tidak ada minimum trafik yang dipublikasikan secara jelas
  dalam sumber yang terbaca; situs melewati peninjauan. Aktivitas terlarang
  yang dilaporkan meliputi bot, iframe tak terlihat, klik/impresi curang,
  halaman auto-reload, auto-spawning browser, dan framing tujuan klik.
- Karena halaman resmi publisher Clickadu tidak cukup terbaca/terindeks pada
  riset ini, seluruh syarat, kategori, dan kebijakan invalid traffic wajib
  dibaca ulang dari terms/dashboard resmi sebelum pendaftaran.

**Payout**

- **[Sekunder]** Minimum sekitar $50 untuk PayPal/Paxum/WebMoney dan $1.000
  untuk wire; jadwal mingguan Net7, dua kali sebulan, atau bulanan menurut
  kesepakatan/default akun. Biaya per metode dan KYC dapat berlaku.
- Implikasi: ambang $50 membuat Clickadu kurang cocok untuk validasi pertama
  bertrafik kecil karena saldo uji lebih lama tertahan dan risiko potongan
  invalid traffic lebih besar sebelum payout pertama membuktikan jaringan.

**CPM Indonesia**

- Tidak ditemukan rate card Indonesia resmi yang dapat diverifikasi untuk
  interstitial shortlink. Klaim contoh CPM per negara dari ulasan tidak
  dipakai sebagai dasar tarif publisher.

### 4.5 Galaksion / ProfitOn

- **[Sekunder]** Sejak 2025 sisi publisher Galaksion dipindahkan ke merek
  ProfitOn, sedangkan Galaksion lebih berfokus ke advertiser. Pendaftaran
  publisher baru karena itu harus dinilai sebagai ProfitOn, bukan asumsi lama
  tentang Galaksion.
- **[Sekunder]** ProfitOn mensyaratkan sekitar 1.000 pengguna per hari,
  trafik organik nyata tanpa bot/traffic farm/paid click, domain valid, dan
  kemungkinan pemeriksaan identitas/KYC.
- **[Sekunder]** Minimum payout dilaporkan $50 via PayPal/kripto, $100 via
  WebMoney, dan $1.000 via wire, dibayar dua kali sebulan sekitar tanggal
  1 dan 16 atau mengikuti jadwal dashboard.
- **[Sekunder]** Format dilaporkan meliputi pops, native banner, push, dan
  format sejenis melalui satu tag.
- Implikasi: tunda. DinozLink belum mempunyai bukti 1.000 pengguna harian
  stabil, dan ambang payoutnya lebih tinggi daripada Monetag/Adsterra/
  HilltopAds. Nilai kembali hanya setelah data trafik nyata tersedia dan
  syarat resmi ProfitOn dibaca langsung.

### 4.6 Sponsor langsung

Sponsor langsung adalah jalur paralel yang paling terkendali, bukan jalan
pintas tanpa pekerjaan.

**Model yang realistis**

- Jual slot banner/native manual pada interstitial dengan label “Sponsor”,
  periode tayang, batas frekuensi, kategori yang disetujui, dan tautan
  sponsor yang terpisah jelas dari tombol lanjut.
- Harga dapat berupa flat fee per periode, CPM sponsor, CPC, atau paket uji
  kecil. Harga ditentukan dari trafik nyata DinozLink, bukan dari CPM
  jaringan yang belum terbukti.
- Kontrak tertulis minimal memuat identitas sponsor, kreatif dan URL tujuan,
  kategori, periode, cara hitung impresi/klik, laporan, pembayaran di muka
  atau termin, hak menolak/menurunkan iklan, larangan redirect berantai,
  serta tanggung jawab atas klaim produk sponsor.
- Kreatif harus diperiksa manual: tidak menyerupai tombol lanjut, tidak
  memakai klaim penghasilan/kesehatan/keuangan yang menyesatkan, tidak
  mengarah ke judi/dewasa/penipuan/APK berbahaya, dan tidak membuka popunder.
- Sponsor lokal yang relevan — misalnya tools digital, kursus, hosting,
  layanan kreator, atau UMKM digital — lebih masuk akal daripada sponsor
  generik berisiko tinggi. Belum ada sponsor yang dihubungi dalam riset ini.

**Kelebihan dan risiko**

- Kelebihan: tidak bergantung pada fill rate jaringan, kategori dapat
  dikurasi, pembayaran dapat diminta di muka, dan UX dapat dijaga.
- Risiko: penjualan dan penagihan manual, sponsor meminta klik yang tidak
  dapat dijamin, konflik bila trafik kecil, dan reputasi DinozLink melekat
  langsung pada sponsor yang dipilih.
- Sponsor langsung cocok untuk membuktikan UX dan permintaan awal, tetapi
  tidak boleh dipakai untuk menjanjikan CPM publisher sebelum kontrak dan
  pembayaran benar-benar ada.

### 4.7 Mengapa AdSense tidak cocok untuk interstitial

- **[Resmi]** Google melarang klik/impresi tidak valid, mengklik iklan
  sendiri, dan segala cara menggelembungkan klik/impresi secara artifisial.
- **[Resmi]** Di luar rewarded inventory, publisher tidak boleh meminta orang
  mengklik/melihat iklan, memakai implementasi menipu, atau menawarkan
  kompensasi untuk melihat iklan. Bagi hasil DinozLink per billable event
  membuat publisher shortlink berkepentingan langsung atas kunjungan/klik,
  sehingga risiko insentifnya tinggi.
- **[Resmi]** Iklan tidak boleh ditempatkan pada halaman non-konten atau
  halaman yang diterbitkan khusus untuk menampilkan iklan. Halaman countdown
  yang fungsi utamanya menunggu lalu redirect berada tepat pada pola risiko
  ini.
- **[Resmi]** Iklan tidak boleh berada di pop-up/pop-under, situs tidak boleh
  memuat pop-under, dan penempatan tidak boleh menimbulkan klik tidak
  sengaja di dekat menu, navigasi, atau tombol unduh/lanjut.
- **[Resmi]** Panduan pemula Google secara eksplisit menyarankan tidak
  menempatkan content ads pada interstitial pages.
- Kesimpulan: **jangan pasang AdSense pada halaman countdown/interstitial
  DinozLink, jangan campur dengan popunder/Smartlink, dan jangan mempertaruhkan
  akun Google user untuk inventaris ini.** Bila kelak ada halaman konten
  orisinal terpisah, kelayakannya harus dinilai ulang dari kebijakan Google
  yang berlaku saat itu.

## 5. CPM Indonesia: apa yang diketahui dan tidak diketahui

### Yang dapat dinyatakan

- Jaringan yang dinilai memakai eCPM dinamis. Faktor yang disebut resmi
  meliputi GEO, perangkat/OS/browser, format, kualitas trafik, dan
  permintaan advertiser.
- Format popunder/full-tab umumnya diposisikan jaringan sebagai format
  bernilai lebih tinggi daripada banner, tetapi juga paling mengganggu dan
  paling berisiko bagi reputasi serta penyelesaian redirect.
- Trafik Indonesia mobile besar dan relevan untuk inventaris pop/push
  menurut materi HilltopAds **[Klaim pemasaran]**, tetapi volume pasar tidak
  sama dengan eCPM bersih yang akan diterima DinozLink.

### Yang tidak dapat dinyatakan secara jujur saat ini

- Tidak ada angka resmi “CPM interstitial shortlink Indonesia = $X” yang
  terverifikasi dari jaringan shortlist pada 26 Desember 2026.
- Bid/optimal CPM advertiser dari jaringan lain adalah harga sisi pembeli,
  bukan pendapatan publisher setelah revenue share jaringan, fill rate,
  invalid deduction, biaya payout, dan kurs.
- Studi kasus satu situs hiburan Indonesia tidak dapat dipindahkan ke
  shortlink dengan countdown, campuran tujuan pengguna, dan publisher yang
  menerima bagi hasil.
- Revenue share jaringan umumnya tidak dipublikasikan, sehingga eCPM yang
  tampil di dashboard — bila nanti ada — harus dibaca sebagai hasil akhir
  akun DinozLink, bukan dihitung mundur dari bid advertiser.

### Data yang harus dihasilkan uji DinozLink sendiri

Untuk setiap jaringan/format/periode, catat minimal:

- raw visit, billable event, dan rasio billable;
- impresi yang dihitung jaringan dan rasio impresi per raw visit;
- fill rate bila tersedia, klik iklan, CTR, dan eCPM dashboard;
- pendapatan kotor dashboard, potongan invalid traffic, pendapatan bersih,
  biaya payout, kurs konversi, dan jumlah yang benar-benar masuk;
- GEO, perangkat, browser, sumber trafik, dan kategori tujuan shortlink;
- tingkat penyelesaian tombol lanjut, waktu tunggu, keluhan, laporan abuse,
  dan peringatan Safe Browsing/domain;
- kategori iklan yang benar-benar tampil dari sampel manual berkala.

Tanpa data itu, setiap CPM publisher tetap tebakan.

## 6. Model break-even CPM publisher vs gross revenue

### 6.1 Definisi

```text
R  = raw visit pada interstitial
B  = billable event DinozLink
b  = B / R                         (rasio billable)
I  = impresi yang dihitung jaringan
i  = I / R                         (impresi jaringan per raw visit)
E  = eCPM jaringan (USD per 1.000 impresi yang dihitung jaringan)
d  = potongan invalid traffic/reversal (0–1)
f  = biaya payout + selisih kurs sebagai proporsi (0–1)
K  = kurs efektif IDR per USD yang benar-benar diterima
P  = CPM publisher DinozLink (IDR per 1.000 billable event)
s  = bagian pendapatan bersih untuk publisher (0–1)
C  = biaya operasional yang dialokasikan per 1.000 billable event (IDR)
```

Pendapatan bersih jaringan:

```text
Gross jaringan (USD)      = I / 1.000 × E
Net diterima (IDR)        = Gross × (1 − d) × (1 − f) × K
                            − biaya payout tetap terkonversi
```

Kewajiban ke publisher DinozLink:

```text
Kewajiban publisher (IDR) = B / 1.000 × P
```

Break-even sebelum margin dan biaya operasional:

```text
B / 1.000 × P = Net diterima
```

CPM publisher maksimum yang berkelanjutan per 1.000 billable event:

```text
P_maks = [Net diterima per 1.000 billable event × s] − C
```

Bila dinyatakan dari eCPM jaringan yang dibutuhkan:

```text
Impresi per 1.000 billable = 1.000 × i / b

E_dibutuhkan =
  (P + C) / s × b / (i × (1 − d) × (1 − f) × K)
```

Rumus terakhir menunjukkan empat hal yang sering dilupakan:

1. Semakin kecil `i` — misalnya adblock, iklan tidak terisi, pengguna pergi
   sebelum impresi dihitung — semakin tinggi eCPM yang dibutuhkan.
2. Semakin besar `b` relatif terhadap impresi — banyak billable event tetapi
   sedikit impresi berbayar — semakin berat kewajiban publisher.
3. Potongan invalid traffic dan biaya payout/kurs langsung menaikkan eCPM
   break-even.
4. Menambah format sampai `i > 1` dapat memperbaiki hitungan di atas kertas,
   tetapi dapat menurunkan penyelesaian redirect, kepercayaan, dan kualitas
   trafik; itu bukan keuntungan gratis.

### 6.2 Contoh break-even untuk CPM publisher Rp10.000

Seluruh angka pada subbab ini **[Hipotetis]**: kurs efektif Rp16.000/USD,
publisher menerima 70% pendapatan bersih jaringan (`s = 0,70`), biaya
operasional belum dimasukkan (`C = 0`), dan biaya payout tetap diabaikan.
Ini bukan kurs live dan bukan rekomendasi bagi hasil final.

| Skenario hipotetis | `i` impresi/raw | `b` billable/raw | Potongan `d` | Impresi per 1.000 billable | eCPM jaringan yang dibutuhkan agar CPM publisher Rp10.000 tertutup |
|---|---:|---:|---:|---:|---:|
| Lemah | 0,50 | 0,80 | 25% | 625 | **$1,905** |
| Konservatif | 0,70 | 0,60 | 20% | 1.167 | **$0,957** |
| Sedang | 1,00 | 0,70 | 15% | 1.429 | **$0,735** |
| Banyak format | 1,50 | 0,70 | 15% | 2.143 | **$0,490** |

Artinya, CPM Rp10.000 bukan mustahil secara matematis, tetapi belum aman
dijanjikan. Pada kondisi konservatif, DinozLink membutuhkan eCPM jaringan
sekitar $0,96 sebelum biaya operasional, biaya payout tetap, pajak, dan
cadangan reversal. Bila eCPM nyata hanya $0,30–$0,60, tarif Rp10.000 akan
menggerus margin atau merugi kecuali rasio impresi dinaikkan dengan format
yang lebih agresif.

### 6.3 Skenario konservatif: CPM publisher maksimum

Masih **[Hipotetis]** dengan kurs efektif Rp16.000/USD, bagian publisher
70% dari pendapatan bersih, dan tanpa biaya operasional/biaya tetap.
eCPM pada kolom pertama adalah eCPM jaringan yang *diandaikan*, bukan data
Indonesia yang terverifikasi.

| eCPM jaringan andaian | Lemah `i=0,50; b=0,80; d=25%` | Konservatif `i=0,70; b=0,60; d=20%` | Sedang `i=1,00; b=0,70; d=15%` | Banyak format `i=1,50; b=0,70; d=15%` |
|---:|---:|---:|---:|---:|
| $0,30 | Rp1.575 | Rp3.136 | Rp4.080 | Rp6.120 |
| $0,60 | Rp3.150 | Rp6.272 | Rp8.160 | Rp12.240 |
| $1,00 | Rp5.250 | Rp10.453 | Rp13.600 | Rp20.400 |
| $2,00 | Rp10.500 | Rp20.907 | Rp27.200 | Rp40.800 |

Pembacaan yang aman:

- Pada eCPM andaian $0,30, CPM publisher yang berkelanjutan hanya sekitar
  Rp1.600–Rp6.100 pada skenario di atas, sebelum biaya operasional.
- Pada eCPM andaian $0,60, CPM Rp10.000 hanya tertutup pada skenario banyak
  format; skenario konservatif/sedang belum cukup.
- Pada eCPM andaian $1,00, CPM Rp10.000 mulai tertutup pada skenario
  konservatif, tetapi margin platform sudah dipakai dalam asumsi bagian
  publisher 70% dan biaya operasional belum dihitung.
- Skenario banyak format tidak boleh dijadikan target awal karena risiko UX,
  invalid traffic, dan reputasi domain naik bersama jumlah format.

### 6.4 Aturan tarif yang disarankan sebelum data nyata

1. Jangan umumkan CPM tetap sebagai janji. Bila angka contoh ditampilkan,
   labeli jelas sebagai contoh dan bukan tarif yang dijamin.
2. Selama uji, earning publisher tetap `estimated/pending` sampai pendapatan
   jaringan melewati hold, rekonsiliasi, dan payout pertama benar-benar
   diterima.
3. Tetapkan CPM awal dari batas bawah hasil uji, bukan rata-rata terbaik:
   misalnya gunakan persentil rendah eCPM bersih per 1.000 billable event
   setelah potongan, lalu ambil bagian publisher yang konservatif.
4. Simpan cadangan reversal invalid traffic. Jangan konfirmasi seluruh
   pendapatan dashboard sebelum masa hold jaringan selesai.
5. Revisi CPM hanya pada periode yang diumumkan sebelumnya dan simpan
   snapshot tarif pada setiap earning record, sesuai desain MVP.
6. Pisahkan laporan “gross dashboard”, “net diterima”, dan “kewajiban
   publisher”. Ketiganya tidak boleh dicampur dalam satu angka pendapatan.

## 7. Risiko utama dan mitigasi

| Risiko | Dampak | Mitigasi sebelum/during uji |
|---|---|---|
| Jaringan menolak model bagi hasil shortlink | Akun ditutup, saldo ditahan | Ungkapkan model tertulis; simpan jawaban support/manager; jangan sembunyikan countdown atau insentif publisher |
| Invalid traffic dari publisher DinozLink | Potongan/reversal, suspensi jaringan, kewajiban publisher tetap tercatat | Self-click/bot/duplikat disaring; earning pending; cadangan reversal; sanksi publisher; audit sumber trafik |
| Kategori iklan judi/dewasa/penipuan | Risiko hukum, reputasi, pemblokiran domain | Mainstream only; daftar blokir kategori; sampel kreatif manual; tombol laporkan iklan; hak mematikan jaringan seketika |
| Popunder/Smartlink mengaburkan tombol lanjut | Pengguna tidak sampai tujuan, keluhan, klik tidak sengaja | Format non-popunder dulu; label sponsor; jarak dari tombol; frequency cap; ukur penyelesaian redirect |
| Domain redirect ditandai berbahaya | Trafik dan kepercayaan runtuh | Domain aplikasi dan redirect terpisah; moderasi URL tujuan; Safe Browsing/URLhaus; proses takedown cepat |
| Payout tertahan karena KYC/metode | Arus kas dan janji withdrawal publisher terganggu | Verifikasi metode negara Indonesia dan KYC sebelum trafik; tarik pada ambang rendah; jangan janji tanggal pasti |
| Kurs dan biaya payout | Pendapatan IDR lebih kecil dari dashboard USD | Hitung kurs efektif diterima; masukkan biaya tetap dan selisih kurs ke break-even |
| Ketergantungan satu jaringan | Fill/eCPM turun mendadak, akun ditutup | Adapter jaringan, sponsor langsung paralel, cadangan HilltopAds/Clickadu, tidak mengunci CPM jangka panjang |
| Pajak dan status penerima payout | Kewajiban administrasi user | User memutuskan penerima payout dan konsultasi pajak; simpan invoice/laporan jaringan |
| Privasi dan persetujuan cookie | Keluhan dan ketidakpatuhan kebijakan jaringan | Privacy policy menyebut jaringan iklan/cookie; consent bila diperlukan; minimisasi data pengunjung |

Catatan kategori sensitif: materi sekunder yang ditinjau menggambarkan judi
online dan promosinya sebagai terlarang dan aktif ditindak di Indonesia.
Dokumen ini tidak menyimpulkan nasihat hukum, tetapi cukup untuk menetapkan
keputusan operasional awal: **jangan terima iklan/sponsor judi untuk trafik
Indonesia tanpa tinjau hukum tertulis**, dan perlakukan klaim “lisensi luar
negeri” sebagai tidak cukup.

## 8. Rekomendasi urutan uji

### Fase 0 — Persiapan tanpa jaringan

- Domain produksi, privacy policy, terms, halaman report abuse, dan kontak
  operator siap.
- Kategori iklan terlarang, format yang boleh, frequency cap, dan kriteria
  berhenti uji diputuskan user.
- Slot manual/house ad dipakai untuk menguji jarak iklan dari tombol lanjut,
  label sponsor, kecepatan halaman, dan penyelesaian redirect.
- Dashboard internal siap mencatat metrik pada Bagian 5.

### Fase 1 — Monetag, format ringan

- Daftar hanya setelah user menyetujui dan dengan identitas/payout user
  sendiri. Ungkapkan model shortlink ke support/manager.
- Uji vignette atau in-page push, mainstream only, frequency cap rendah.
- Tujuan fase ini adalah membuktikan penerimaan model, kualitas kreatif,
  eCPM bersih per raw/billable, dan payout PayPal ambang rendah — bukan
  memaksimalkan impresi.
- Catat jadwal payout default dan perubahan ke dua mingguan secara eksplisit;
  jangan mengasumsikan mingguan.

### Fase 2 — Adsterra, format ringan

- Uji Social Bar/native/banner pada irisan trafik yang sebanding, bukan
  ditumpuk di atas Monetag pada halaman yang sama.
- Jangan aktifkan “BOOST CPM”/semua kategori. Konfirmasi interstitial,
  local bank transfer Indonesia, minimum, biaya, dan KYC.
- Bandingkan eCPM bersih, potongan invalid, kualitas kreatif, dan dampak UX
  dengan Fase 1.

### Fase 3 — HilltopAds

- Uji in-page/banner/MultiTag terbatas setelah dua fase pertama memberi
  baseline. Manfaatkan Net7 untuk rekonsiliasi lebih cepat bila metode
  payout Indonesia benar tersedia.
- Jangan memakai Direct Link sebagai tombol lanjut. Popunder hanya bila user
  secara sadar menyetujui eksperimen terpisah dengan frequency cap ketat dan
  kriteria berhenti.

### Fase 4 — Sponsor langsung paralel

- Setelah ada data trafik nyata, tawarkan paket uji kecil ke sponsor lokal
  yang kategorinya aman. Pembayaran di muka lebih disukai.
- Sponsor langsung dapat mengisi slot manual tanpa menunggu fill jaringan
  dan menjadi pembanding harga yang nyata.

### Fase 5 — Cadangan dan skala

- Clickadu dipertimbangkan bila trafik cukup untuk mencapai minimum $50
  dalam waktu wajar dan terms resminya sudah dibaca.
- ProfitOn dipertimbangkan hanya setelah trafik stabil sekitar 1.000
  pengguna/hari atau syarat resmi terbaru terpenuhi.
- Pemenang uji dipilih dari pendapatan bersih per 1.000 billable event,
  potongan invalid, kualitas iklan, penyelesaian redirect, dan keluhan —
  bukan eCPM dashboard tertinggi semata.

### Kriteria berhenti segera

Matikan format/jaringan bila muncul iklan judi/dewasa/penipuan yang tidak
dapat diblokir, redirect tak terduga, tombol lanjut tertutup/menyesatkan,
peringatan Safe Browsing, lonjakan keluhan, atau jaringan menyatakan model
DinozLink tidak diterima. Pendapatan uji tidak sebanding dengan kehilangan
domain dan akun.

## 9. Checklist pendaftaran dan verifikasi

Checklist ini untuk dijalankan **setelah user menyetujui pendaftaran**.
Riset ini tidak mendaftarkan akun dan tidak mengirim data user.

### Sebelum daftar

- [ ] User memilih jaringan pertama dan menyetujui kategori iklan terlarang.
- [x] User memutuskan popunder dipakai terbatas pada preset v1.7.0 (Artikel 1 + landing ringan); jangan tambah popunder jaringan lain sebelum hasil uji terukur.
- [ ] Domain aplikasi dan domain redirect produksi sudah final dan HTTPS aktif.
- [ ] Privacy policy menyebut iklan pihak ketiga, cookie/identifier, dan
      cara menghubungi operator.
- [ ] Terms publisher DinozLink melarang self-click, bot, trafik beli,
      ajakan klik, dan tujuan ilegal/menyesatkan.
- [ ] Email bisnis khusus, password unik, dan 2FA disiapkan oleh user.
- [ ] Metode payout yang dimiliki user dipilih: PayPal/Payoneer/Wise/local
      bank/e-wallet/kripto, termasuk nama penerima yang konsisten.
- [ ] Dokumen KYC disiapkan user sendiri bila jaringan memintanya; jangan
      kirim dokumen melalui pihak yang tidak perlu.
- [ ] Pertanyaan tertulis ke jaringan disiapkan: model shortlink countdown,
      bagi hasil publisher, kategori mainstream yang dapat diblokir,
      frequency cap, format yang diizinkan, invalid traffic, hold/reversal,
      minimum/biaya payout Indonesia, dan laporan yang dapat diekspor.

### Saat daftar dan moderasi

- [ ] Daftar sebagai publisher dengan data user yang benar; satu akun saja
      kecuali jaringan mengizinkan lain secara tertulis.
- [ ] Tambahkan domain yang benar dan selesaikan verifikasi kepemilikan.
- [ ] Simpan tangkapan layar/tanggal terms, minimum payout, jadwal, kategori,
      dan jawaban support tentang model DinozLink.
- [ ] Atur mainstream only dan blokir judi, dewasa, dating, crypto,
      pinjaman, sweepstakes, mVAS, APK, dan kategori lain sesuai keputusan user.
- [ ] Pilih satu format ringan dan frequency cap rendah untuk uji pertama.
- [ ] Pastikan kode iklan tidak menutupi countdown/tombol lanjut dan tidak
      mengubah tujuan redirect.
- [ ] Uji di Android dan desktop, browser dengan/tanpa adblock, serta koneksi
      lambat. Jangan mengklik iklan sendiri untuk “menguji pendapatan”.

### Selama uji dan rekonsiliasi

- [ ] Catat metrik Bagian 5 per hari, jaringan, format, GEO, dan perangkat.
- [ ] Ambil sampel kreatif yang tampil dan catat kategori/domain advertiser.
- [ ] Bandingkan raw/billable DinozLink dengan impresi/pendapatan jaringan.
- [ ] Tahan earning publisher sebagai estimated/pending sampai hold dan
      rekonsiliasi selesai.
- [ ] Tarik payout pertama pada ambang rendah yang masuk akal untuk membuktikan
      metode, biaya, kurs efektif, dan waktu terima.
- [ ] Hitung ulang break-even dari uang yang benar-benar diterima, bukan
      dashboard.
- [ ] Putuskan lanjut, ganti format, ganti jaringan, atau berhenti berdasarkan
      kriteria yang ditetapkan sebelum uji.

## 10. Keputusan yang membutuhkan user

1. **Kategori iklan:** kategori apa saja yang dilarang mutlak, terutama judi,
   dewasa, dating, crypto, pinjaman, sweepstakes, mVAS/carrier billing, dan APK?
2. **Popunder:** dilarang sepenuhnya, atau boleh eksperimen terbatas setelah
   format ringan terbukti aman?
3. **Jaringan pertama:** Monetag untuk payout PayPal rendah, atau Adsterra
   untuk Social Bar/local bank transfer?
4. **Payout jaringan:** metode apa yang dimiliki dan bersedia dipakai user
   untuk menerima USD, termasuk kesediaan KYC atas nama sendiri?
5. **Ekonomi publisher:** bagian pendapatan bersih untuk publisher, margin
   platform, cadangan reversal, CPM awal, dan minimum withdrawal publisher.
6. **Countdown dan UX:** durasi countdown, jumlah slot iklan, frequency cap,
   dan batas gangguan yang masih diterima.
7. **Sponsor langsung:** target sponsor lokal, kategori yang diterima, harga
   paket uji, dan apakah pembayaran wajib di muka.
8. **Identitas usaha/pajak:** penerima payout dan pencatatan pajak atas nama
   siapa.
9. **Domain produksi:** domain aplikasi dan domain redirect final yang akan
   diajukan ke jaringan.
10. **Toleransi risiko:** apakah user bersedia menghentikan jaringan ber-eCPM
    tinggi bila kreatifnya merusak kepercayaan, walaupun pendapatan turun?

## 11. Sumber

Semua URL berikut diakses 26 Desember 2026. Halaman pemasaran dan help center
dapat berubah; angka payout/kategori harus dikonfirmasi ulang di dashboard
dan terms akun Indonesia sebelum pendaftaran atau pemasangan kode.

### Sumber resmi/primer

1. Adsterra — panduan syarat publisher, tanpa minimum trafik, bot/insentif
   dilarang, format, CPM dinamis, metode payout:
   https://adsterra.com/blog/set-up-publishers-dashboard/
2. Adsterra — panduan format, termasuk interstitial bersama Social Bar dan
   Smartlink:
   https://adsterra.com/blog/quick-publishers-manual-to-ad-formats/
3. Monetag — halaman publisher, format, syarat trafik, larangan bot/insentif,
   eCPM dinamis, ringkasan minimum payout:
   https://monetag.com/
4. Monetag Help Center — metode dan minimum payout, KYC, biaya wire:
   https://help.monetag.com/en/articles/6745951-payment-methods-available-in-monetag
5. Monetag Help Center — jadwal payout default net30/hold30, dua mingguan,
   dan mingguan Priority Program:
   https://help.monetag.com/en/articles/6745983-getting-paid-by-monetag-payout-schedules-explained
6. HilltopAds — halaman publisher, format, tanpa minimum trafik, verifikasi,
   moderasi, CPM dinamis, minimum mulai $20, Net7:
   https://hilltopads.com/publishers
7. HilltopAds — materi trafik Indonesia dan format yang disarankan
   **[Klaim pemasaran]**:
   https://hilltopads.com/blog/how-to-turn-indonesian-traffic-into-a-real-revenue-stream/
8. HilltopAds Help Center — Direct Link berisi popunder dan mengarahkan klik
   ke advertiser:
   https://hilltopads.com/publishers-help/en/articles/10939949-how-to-create-a-directlink
9. Google — AdSense Program Policies, invalid clicks, insentif, sumber
   trafik, halaman non-konten, pop-under:
   https://support.google.com/publisherpolicies/answer/48182?hl=en
10. Google — Ad placement policies, klik tidak sengaja, auto-refresh/pre-roll,
    pop-up/pop-under:
    https://support.google.com/adsense/answer/1346295?sjid=11554993179431172170-AP
11. Google — panduan pemula kebijakan AdSense, termasuk saran tidak
    menempatkan content ads pada interstitial pages:
    https://support.google.com/adsense/answer/23921

### Klaim pemasaran dan sumber sekunder

12. Siaran pers studi kasus Adsterra tentang satu publisher hiburan Indonesia
    **[Klaim pemasaran, bukan rate card]**:
    https://www.einpresswire.com/article-print/921826407/adsterra-presents-indonesian-entertainment-website-growth-case-study
13. Pembanding Adsterra yang mengutip help center untuk rincian payout
    **[Sekunder]**:
    https://www.bannertag.com/adsterra-review/
14. Pembanding HilltopAds untuk rincian minimum per metode dan status PayPal
    **[Sekunder, wajib konfirmasi dashboard]**:
    https://azkmedia.net/networks/hilltopads/
15. Pembanding Clickadu untuk format, minimum payout, jadwal, dan aktivitas
    terlarang **[Sekunder, wajib konfirmasi terms resmi]**:
    https://www.bannertag.com/clickadu-review/
16. Pembanding Galaksion/ProfitOn untuk perpindahan sisi publisher, syarat
    1.000 pengguna/hari, dan minimum payout **[Sekunder, wajib konfirmasi
    terms resmi ProfitOn]**:
    https://azkmedia.net/networks/galaksion/
17. Data bid pop Indonesia sisi advertiser **[bukan pendapatan publisher]**:
    https://remoby.com/blog/pop-ads-cpm-in-indonesia/
18. Ringkasan sekunder risiko promosi judi online di Indonesia **[bukan
    nasihat hukum]**:
    https://henkwolff.com/markets/indonesia/affiliates/

## 12. Batas validasi

- Belum ada akun, moderasi domain, persetujuan model shortlink, kode iklan,
  trafik uji, dashboard eCPM, potongan invalid traffic, atau payout nyata.
- Ketersediaan metode payout untuk akun berdomisili Indonesia, minimum final,
  biaya, KYC, dan kategori yang dapat diblokir belum terverifikasi dari
  dashboard.
- Clickadu dan Galaksion/ProfitOn masih bertumpu pada sumber sekunder dalam
  dokumen ini karena halaman resmi publisher/terms yang lengkap tidak cukup
  terbaca saat riset; keduanya tidak boleh dipilih hanya berdasarkan dokumen
  ini.
- Angka skenario adalah alat sensitivitas. Keputusan CPM publisher final
  harus menunggu data uji DinozLink dan uang payout yang benar-benar diterima.

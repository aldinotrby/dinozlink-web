# Cek Domain DinozLink — 26 Desember 2026

> Pengecekan publik saja (DNS-over-HTTPS + RDAP registry). **Tidak ada pembelian,
> signup, atau reservasi.** Hasil di bawah adalah sinyal pada saat dicek
> (26 Des 2026, ±11.22 WIB), **bukan jaminan ketersediaan atau harga** — status
> final hanya bisa dipastikan di halaman checkout registrar, dan domain yang
> hari ini kosong bisa diambil orang lain kapan saja.

## Metode

1. **DNS-over-HTTPS (DoH)** ke Google (`dns.google`) dan Cloudflare
   (`cloudflare-dns.com`), query `NS`. `Status=3` = **NXDOMAIN** (nama tidak
   ada di DNS publik). Resolver lokal VM tidak dipakai karena mengembalikan IP
   sintetis `198.18.x.x` untuk semua nama.
2. **RDAP** langsung ke server registry per TLD (daftar server dari bootstrap
   IANA `data.iana.org/rdap/dns.json`). HTTP **404** = objek domain tidak
   ditemukan di registry (sinyal kuat belum terdaftar). HTTP 200 = terdaftar.
3. Sanity check metode: `google.com`/`google.net`/`google.xyz` → RDAP 200 dan
   DoH `Status=0` dengan record NS, jadi jalur ceknya terbukti membedakan
   domain terdaftar vs tidak.

Keterbatasan: NXDOMAIN saja tidak membuktikan domain bisa dibeli (bisa saja
terdaftar tapi tanpa delegasi DNS, berstatus premium/reserved, atau ditahan
registry). Karena itu kolom RDAP adalah penentu utama; baris tanpa RDAP 404
ditandai **ambigu**.

## Hasil

| Domain | DoH (Google) | DoH (Cloudflare) | RDAP registry | Kesimpulan |
|---|---|---|---|---|
| `dinozlink.com` | NXDOMAIN | NXDOMAIN | **404** (Verisign) | Sinyal kuat belum terdaftar |
| `dinozlink.link` | NXDOMAIN | NXDOMAIN | **404** (Uniregistry/Identity Digital) | Sinyal kuat belum terdaftar |
| `dinozlink.id` | NXDOMAIN | NXDOMAIN | **404** (PANDI) | Sinyal kuat belum terdaftar |
| `dinozlink.site` | NXDOMAIN | NXDOMAIN | **404** (Radix) | Sinyal kuat belum terdaftar |
| `dinozlink.online` | NXDOMAIN | NXDOMAIN | **404** (Radix) | Sinyal kuat belum terdaftar |
| `dinozlink.app` | NXDOMAIN | NXDOMAIN | **404** (Google Registry) | Sinyal kuat belum terdaftar |
| `dinozlink.net` | NXDOMAIN | — | **404** (Verisign, retry) | Sinyal kuat belum terdaftar |
| `dinozlink.click` | NXDOMAIN | — | **404** (registry.click) | Sinyal kuat belum terdaftar |
| `dinozlink.top` | NXDOMAIN | — | **404** (ZDNS) | Sinyal kuat belum terdaftar |
| `dinozlink.cc` | NXDOMAIN | — | **404** (Verisign) | Sinyal kuat belum terdaftar |
| `dinozlink.fun` | NXDOMAIN | — | **404** (Radix) | Sinyal kuat belum terdaftar |
| `dinoz.link` | NXDOMAIN | NXDOMAIN | **404** (Uniregistry/Identity Digital) | Sinyal kuat belum terdaftar |
| `dinoz.id` | NXDOMAIN | — | **404** (PANDI) | Sinyal kuat belum terdaftar |
| `dinozlink.xyz` | NXDOMAIN | — | 403 (CentralNic memblokir klien ini; `google.xyz` juga 403 saat retry, walau sempat 200) | **Ambigu** — hanya NXDOMAIN |
| `dinozlink.org` | NXDOMAIN | — | 403 (PIR memblokir; `google.org` juga 403) | **Ambigu** — hanya NXDOMAIN |
| `dinozlink.pro` | NXDOMAIN | — | 403 (Identity Digital memblokir; `google.pro` juga 403) | **Ambigu** — hanya NXDOMAIN |
| `dinozlink.co` | NXDOMAIN | NXDOMAIN | Tidak ada server RDAP di bootstrap IANA | **Ambigu** — hanya NXDOMAIN |
| `dinozlink.io` | NXDOMAIN | NXDOMAIN | Tidak ada server RDAP di bootstrap IANA | **Ambigu** — hanya NXDOMAIN |
| `dinozlink.me` | NXDOMAIN | NXDOMAIN | Tidak ada server RDAP di bootstrap IANA | **Ambigu** — hanya NXDOMAIN |

Tidak ada harga yang dicantumkan karena tidak ada cek ke registrar; harga
tahun pertama dan perpanjangan (renewal) sering berbeda jauh, terutama TLD
promo seperti `.site`/`.online`/`.fun`/`.click`/`.top` — selalu cek harga
renewal sebelum membeli, bukan hanya harga tahun pertama.

## Rekomendasi pasangan dual-domain

Arsitektur DinozLink memisahkan domain aplikasi dan domain redirect
(lihat `README.md` di folder ini). Rekomendasi:

1. **Domain aplikasi: `dinozlink.com`** — paling kredibel untuk landing,
   dashboard (`app.dinozlink.com`), email, dan kepercayaan advertiser/publisher.
2. **Domain shortlink: `dinozlink.link`** — semantiknya jelas, masih satu
   brand. Alternatif lebih pendek: **`dinoz.link`** (total 9 karakter vs 13)
   bila kependekan link yang dibagikan lebih penting daripada konsistensi nama.

Catatan pertimbangan:

- Hindari menjadikan `.click`/`.top`/`.xyz`/`.fun` sebagai domain shortlink
  utama: TLD murah bervolume abuse tinggi lebih sering kena flag filter
  spam/Safe Browsing, dan itu risiko eksistensial untuk layanan shortlink.
- `dinozlink.id` menarik untuk pasar Indonesia, tetapi registrasi `.id`
  umumnya mensyaratkan identitas/dokumen Indonesia di registrar — verifikasi
  syaratnya saat checkout. Cocok sebagai domain defensif/redirect ke `.com`.
- `.app` mewajibkan HTTPS (HSTS preload) — tidak masalah karena runbook ini
  memang HTTPS-only, tapi `.com` tetap lebih netral.
- Pertimbangkan membeli juga varian defensif murah (`.net`, `.id`) dan
  redirect ke `.com` agar tidak dipakai pihak lain untuk phishing atas nama
  DinozLink. Ini opsional, tergantung anggaran.
- Aktifkan **registrar lock**, **auto-renew**, dan **2FA akun registrar**
  sejak hari pertama; domain shortlink yang kedaluwarsa/dibajak menghancurkan
  semua link yang sudah dibagikan publisher.

## Langkah user (blocker)

1. Putuskan pasangan domain final (rekomendasi di atas atau alternatifnya).
2. Beli di registrar pilihan sendiri dan verifikasi ketersediaan + harga
   renewal di checkout — dokumen ini tidak menjamin keduanya.
3. Setelah terbeli, kabari domain finalnya agar placeholder di `deploy/`
   diganti dan DNS diarahkan mengikuti runbook.

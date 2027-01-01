# Anti-fraud klik DinozLink

## Aturan inti

Satu shortlink hanya menghasilkan **satu klik terhitung (kandidat) per
pengunjung dalam 24 jam** (jendela dapat diatur admin lewat
`duplicate_window_hours`, bawaan 24). Klik berikutnya tetap diarahkan ke
tujuan, tetapi dicatat `invalid_click` dan tidak menghasilkan earning.

## Pengunjung dikenali berlapis

Satu sinyal saja mudah diakali, jadi deduplikasi memakai gabungan
sinyal berikut. Cocok **salah satu saja** sudah dianggap pengunjung
yang sama. Semua disimpan sebagai hash HMAC berkunci server; IP mentah
tidak disimpan di tabel event.

| Sinyal | Menutup celah |
| --- | --- |
| `ip_hash` (IP persis) | Ganti browser / User-Agent / mode incognito di IP yang sama (`duplicate_ip`) |
| `device_hash` (cookie perangkat acak 1 tahun) | Pindah IP / VPN / ganti jaringan di browser yang sama (`duplicate_device`) |
| `fingerprint_hash` (canvas + WebGL + layar + zona waktu + bahasa + platform, di-hash di browser) | Hapus cookie **dan** pindah IP di perangkat yang sama (`duplicate_fingerprint`) |
| `ip_prefix_hash` (subnet IPv4 /24, IPv6 /64) | Bahan analisis rotasi alamat dalam satu jaringan |
| `visitor_hash` lama | Event sebelum identitas berlapis tetap terdeteksi (`duplicate_visitor`) |

Lapisan tambahan:

- **IP tidak bisa dipalsukan lewat header.** `X-Forwarded-For` hanya
  dipercaya dari proxy yang didaftarkan di `TRUSTED_PROXIES` (.env).
  Kosong berarti header dari pengunjung diabaikan.
- **Sesi terikat pengunjung.** Token tahap tidak bisa dipindah ke
  IP + perangkat lain di tengah alur (`visitor_mismatch`). IP boleh
  berganti di tengah alur asal cookie perangkatnya sama (jaringan
  seluler).
- **Self-click.** Pemilik link yang sedang login, atau perangkat
  terakhir pemilik login walau sudah logout, tidak terhitung
  (`self_click`).
- **Bot.** User-Agent kosong/otomasi (bot, crawler, headless, curl,
  selenium, playwright, dll.) tidak terhitung (`bot_user_agent`),
  ditambah token berotasi sekali pakai dan timer server per tahap.
- **Batas kecepatan.** Identitas yang sama melebihi 60 klik kandidat
  per jam, atau 30 klik kandidat per hari untuk publisher yang sama,
  ditandai `velocity_limit` (ambang di `.env`:
  `DINOZLINK_MAX_CANDIDATES_PER_HOUR`,
  `DINOZLINK_MAX_CANDIDATES_PER_PUBLISHER_PER_DAY`).
- **Anti-balapan.** Pemeriksaan duplikat diulang di dalam transaksi
  terkunci, jadi dua sesi paralel dari pengunjung yang sama tidak bisa
  sama-sama lolos.

## Batas jujur sistem ini

Tidak ada sistem web yang bisa menutup 100% kecurangan: orang yang
memakai perangkat berbeda + IP residensial berbeda (mis. HP lain di
jaringan lain) terlihat seperti pengunjung baru yang sah, karena memang
tidak bisa dibedakan dari pengunjung asli. VPN residensial juga tidak
selalu terdeteksi tanpa layanan intelijen IP berbayar.

Karena itu perlindungan uangnya berlapis sampai ke hilir: klik yang
lolos pun baru berstatus **kandidat**. Earning hanya lahir dari
pendapatan provider yang benar-benar masuk dan direkonsiliasi
(rata-rata pool di atas Rp35/klik kandidat menyetujui semua klik;
rata-rata Rp35 atau lebih rendah hanya menyetujui kuota
proporsional `floor(total pool / Rp70)`, minimal 1 klik bila pool
positif). Klik curang yang lolos tidak menciptakan uang
dari ketiadaan — ia hanya mengencerkan pool yang sama, dan pola
abnormalnya terlihat di statistik invalid/kandidat untuk ditinjau
admin sebelum payout manual disetujui.

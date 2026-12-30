@extends('layouts.public')

@section('title', 'Shortlink termonetisasi yang transparan')
@section('description', 'Buat shortlink, pantau kunjungan mentah, klik kandidat, klik valid hasil rekonsiliasi, dan klik tidak valid secara terpisah. Kelola earning pending/terkonfirmasi, wallet ledger, dan withdrawal manual bank/e-wallet melalui DinozLink.')

@section('content')
{{-- ================= HERO ================= --}}
<section class="wrap hero">
    <div>
        <img class="hero-logo" src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="102" height="86">
        <span class="eyebrow"><span class="dot"></span>Platform shortlink publisher Indonesia</span>
        <h1>Ubah tautan menjadi <span class="accent">penghasilan</span> yang <span class="accent-cyan">terukur.</span></h1>
        <p class="lead">Buat shortlink, bagikan ke audiens, lalu pantau kunjungan mentah, klik kandidat, klik valid hasil rekonsiliasi, dan klik tidak valid secara terpisah. Klik yang selesai alur menjadi kandidat dan baru masuk saldo pending setelah pendapatan iklan direkonsiliasi, biasanya H+1 mengikuti laporan penyedia.</p>
        <div class="actions">
            <a class="btn" href="{{ $frontendUrl }}/register">
                Mulai buat shortlink
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <a class="btn secondary" href="#cara-kerja">Lihat cara kerja</a>
        </div>
        <div class="hero-points">
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Alias khusus &amp; QR code</span>
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Statistik valid vs tidak valid</span>
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Payout bank / e-wallet</span>
        </div>
        <p class="micro-note">Tanpa janji kaya cepat. Tarif final mengikuti jaringan iklan atau pengiklan langsung yang benar-benar terhubung.</p>
    </div>

    <div style="position:relative">
        <div class="float-chip chip-a" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.6-3 8.4-7 10-4-1.6-7-5.4-7-10V6l7-3z"/><path d="m9 12 2 2 4-4"/></svg>
            Countdown tervalidasi server
        </div>
        <div class="float-chip chip-b" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/></svg>
            Ledger saldo teraudit
        </div>
        <div class="mock" role="img" aria-label="Pratinjau tampilan dashboard DinozLink dengan contoh data tampilan">
            <span class="mock-tag">Pratinjau dashboard</span>
            <div class="mock-bar" aria-hidden="true">
                <span class="dot" style="background:#38c8ee"></span>
                <span class="dot" style="background:#0e8fa8"></span>
                <span class="dot" style="background:#0b2a3f"></span>
                <span class="mock-url">app.dinozlink.example/dashboard</span>
            </div>
            <div class="mock-link">
                <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="" width="52" height="44" aria-hidden="true">
                <div style="min-width:0">
                    <span class="short">dinoz.link/artikel-saya</span>
                    <span class="dest">→ blog.example.com/artikel-terbaru</span>
                </div>
                <span class="copy">Salin</span>
            </div>
            <div class="mock-stats">
                <div class="mock-stat"><small>Kunjungan mentah</small><b>1.284</b></div>
                <div class="mock-stat valid"><small>Klik valid</small><b>1.031</b></div>
                <div class="mock-stat invalid"><small>Tidak valid</small><b>253</b></div>
                <div class="mock-stat billable"><small>Klik kandidat</small><b>964</b></div>
            </div>
            <div class="mock-chart" aria-hidden="true">
                <i style="height:38%"></i><i style="height:52%"></i><i style="height:44%"></i><i style="height:63%"></i><i style="height:57%"></i><i style="height:74%"></i><i style="height:66%"></i><i style="height:82%"></i><i style="height:71%"></i><i style="height:90%"></i><i style="height:84%"></i><i style="height:100%"></i>
            </div>
            <div class="mock-wallet">
                <div class="w pending"><small>Menunggu rekonsiliasi</small><b>Rp48.200</b></div>
                <div class="w"><small>Saldo tersedia</small><b>Rp125.750</b></div>
            </div>
            <p class="micro-note" style="margin:14px 2px 0">Angka di atas hanya contoh tampilan dashboard, bukan statistik pengguna DinozLink.</p>
        </div>
    </div>
</section>

@if (collect($adSlots ?? [])->where('position', 'top')->isNotEmpty())
<section class="wrap" aria-label="Iklan">
    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'top'])
</section>
@endif

{{-- ================= TRUST STRIP ================= --}}
<section class="wrap" aria-label="Keunggulan utama DinozLink">
    <div class="trust reveal">
        <div class="trust-item">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/></svg></div>
            <div><h3>Countdown server-side</h3><p>Token sekali pakai dan waktu tunggu divalidasi server, bukan sekadar timer di browser.</p></div>
        </div>
        <div class="trust-item">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg></div>
            <div><h3>Statistik terpisah</h3><p>Kunjungan mentah, kandidat, valid hasil rekonsiliasi, dan tidak valid tidak dicampur jadi satu angka.</p></div>
        </div>
        <div class="trust-item">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-3-2-2.5 2L11 19l-2.5 2L6 19V4a1 1 0 0 1 1-1z" transform="translate(-.5 0)"/><path d="M9 8h6M9 12h6"/></svg></div>
            <div><h3>Ledger saldo immutable</h3><p>Setiap mutasi earning dan withdrawal tercatat append-only dan bisa ditelusuri.</p></div>
        </div>
        <div class="trust-item">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/></svg></div>
            <div><h3>Payout manual jelas</h3><p>Withdrawal bank/e-wallet dengan status pengajuan yang bisa dipantau sampai dibayar.</p></div>
        </div>
    </div>
</section>

{{-- ================= CARA KERJA ================= --}}
<section class="wrap section" id="cara-kerja">
    <div class="section-head center reveal">
        <span class="eyebrow">Cara kerja</span>
        <h2>Sederhana untuk publisher, <span class="accent">ketat di belakang layar.</span></h2>
        <p class="lead">Empat langkah dari membuat tautan sampai saldo siap ditarik. Halaman perantara memakai countdown tervalidasi server dan token sekali pakai, jadi klik sendiri, bot, dan kunjungan berulang tidak otomatis menjadi earning.</p>
    </div>
    <div class="grid grid-4">
        <article class="card step reveal">
            <span class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7.1 0l2.4-2.4a5 5 0 0 0-7.1-7.1L11 5.9"/><path d="M14 10a5 5 0 0 0-7.1 0L4.5 12.4a5 5 0 0 0 7.1 7.1L13 18.1"/></svg></span>
            <div class="num">01</div>
            <h3>Buat shortlink</h3>
            <p>Masukkan URL tujuan, pilih alias khusus bila tersedia, tambahkan judul, catatan internal, dan masa berlaku tautan.</p>
        </article>
        <article class="card step reveal d1">
            <span class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="12" r="3"/><circle cx="18" cy="6" r="3"/><circle cx="18" cy="18" r="3"/><path d="m8.6 10.6 6.8-3.2M8.6 13.4l6.8 3.2"/></svg></span>
            <div class="num">02</div>
            <h3>Bagikan tautan</h3>
            <p>Sebarkan shortlink atau QR code-nya ke blog, media sosial, komunitas, dan kanal konten Anda.</p>
        </article>
        <article class="card step reveal d2">
            <span class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/></svg></span>
            <div class="num">03</div>
            <h3>Pengunjung melewati perantara</h3>
            <p>Pengunjung menunggu countdown di halaman perantara DinozLink, lalu diarahkan ke tujuan asli setelah token tervalidasi.</p>
        </article>
        <article class="card step reveal d3">
            <span class="step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/></svg></span>
            <div class="num">04</div>
            <h3>Pantau &amp; tarik saldo</h3>
            <p>Lihat statistik kandidat/valid/tidak valid dan saldo pending/terkonfirmasi, lalu ajukan withdrawal manual ke bank atau e-wallet.</p>
        </article>
    </div>
</section>

{{-- ================= TUTORIAL BUAT LINK ================= --}}
<section class="wrap section" id="tutorial">
    <div class="section-head reveal">
        <span class="eyebrow">Tutorial</span>
        <h2>Cara membuat link, <span class="accent">langkah demi langkah.</span></h2>
        <p class="lead">Dari daftar sampai tautan siap dibagikan, cukup ikuti enam langkah ini. Contoh tampilannya ada di samping.</p>
    </div>
    <div class="tutorial">
        <ol class="tut-steps">
            <li class="tut-step reveal">
                <span class="n">1</span>
                <div>
                    <h3>Daftar atau masuk</h3>
                    <p>Buat akun publisher dengan email dan kata sandi kuat (minimal 8 karakter, huruf kapital, angka, dan simbol) plus asal domisili/kota, atau langsung masuk memakai akun Google.</p>
                </div>
            </li>
            <li class="tut-step reveal">
                <span class="n">2</span>
                <div>
                    <h3>Tekan tombol buat link</h3>
                    <p>Di HP, tekan <strong>tombol logo DinozLink di tengah navigasi bawah</strong>. Di desktop, buka menu <strong>Shortlink</strong> lalu klik <strong>Shortlink baru</strong>. Formulir buat link akan muncul.</p>
                </div>
            </li>
            <li class="tut-step reveal">
                <span class="n">3</span>
                <div>
                    <h3>Isi URL tujuan</h3>
                    <p>Tempel alamat asli yang ingin dibagikan, contoh <code>https://blog-anda.com/artikel</code>. URL harus diawali <code>http://</code> atau <code>https://</code> dan tidak boleh mengarah ke DinozLink sendiri atau jaringan privat.</p>
                </div>
            </li>
            <li class="tut-step reveal">
                <span class="n">4</span>
                <div>
                    <h3>Atur alias dan detail (opsional)</h3>
                    <p>Isi <strong>alias khusus</strong> agar tautan mudah diingat, misalnya <code>promo-januari</code>. Tambahkan judul, catatan internal, status aktif/nonaktif, dan tanggal kedaluwarsa bila perlu. Alias kosong akan dibuatkan kode acak.</p>
                </div>
            </li>
            <li class="tut-step reveal">
                <span class="n">5</span>
                <div>
                    <h3>Klik Buat shortlink, lalu salin</h3>
                    <p>Tekan <strong>Buat shortlink</strong>. Tautan pendek Anda langsung jadi di menu <strong>Shortlink saya</strong> — salin dengan tombol <strong>Salin</strong>, atau unduh <strong>QR code</strong>-nya untuk poster dan materi offline.</p>
                </div>
            </li>
            <li class="tut-step reveal">
                <span class="n">6</span>
                <div>
                    <h3>Bagikan dan pantau hasilnya</h3>
                    <p>Sebarkan tautan ke blog, media sosial, dan komunitas. Pengunjung melewati halaman perantara lalu sampai ke tujuan; satu pengunjung dihitung satu klik terhitung per link per 24 jam, dan earning masuk saldo pending setelah rekonsiliasi pendapatan, biasanya H+1.</p>
                </div>
            </li>
        </ol>
        <div class="tut-phone reveal d1" role="img" aria-label="Contoh formulir buat shortlink DinozLink yang sudah terisi">
            <h3>Buat shortlink baru</h3>
            <p class="sub">Contoh formulir yang muncul saat tombol tengah ditekan.</p>
            <div class="tut-field">
                <label>URL tujuan</label>
                <div class="tut-input filled">https://blog-anda.com/artikel-promo</div>
            </div>
            <div class="tut-field">
                <label>Alias khusus (opsional)</label>
                <div class="tut-input filled">promo-januari</div>
            </div>
            <div class="tut-field">
                <label>Judul</label>
                <div class="tut-input filled">Promo Januari</div>
            </div>
            <span class="btn" style="width:100%">Buat shortlink</span>
            <div class="tut-result">
                <span class="short">go.dinozlink.com/promo-januari</span>
                <span class="copy">Salin</span>
            </div>
            <div class="tut-nav" aria-hidden="true">
                <span>Dashboard</span>
                <span>Wallet</span>
                <span class="center"><img src="{{ asset('images/logo-dinozlink.svg') }}" alt="">Buat link</span>
                <span>WD</span>
                <span>Lainnya</span>
            </div>
        </div>
    </div>
    <div class="actions reveal" style="justify-content:center">
        <a class="btn" href="{{ $frontendUrl }}/register">Mulai buat link pertama Anda</a>
    </div>
</section>

{{-- ================= FITUR ================= --}}
<section class="wrap section" id="fitur">
    <div class="section-head reveal">
        <span class="eyebrow">Fitur utama</span>
        <h2>Semua yang publisher butuhkan, <span class="accent">tanpa angka karangan.</span></h2>
        <p class="lead">Fitur di bawah ini adalah kemampuan yang benar-benar sudah dibangun di DinozLink, bukan daftar janji roadmap.</p>
    </div>
    <div class="grid grid-4">
        <article class="card feature reveal">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7.1 0l2.4-2.4a5 5 0 0 0-7.1-7.1L11 5.9"/><path d="M14 10a5 5 0 0 0-7.1 0L4.5 12.4a5 5 0 0 0 7.1 7.1L13 18.1"/></svg></div>
            <h3>Alias khusus</h3>
            <p>Buat shortlink yang mudah diingat dengan alias pilihan, judul, catatan internal, status aktif/nonaktif, dan masa berlaku.</p>
        </article>
        <article class="card feature reveal d1">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM21 14v.01M14 21v.01M18 18h3v3h-3z"/></svg></div>
            <h3>QR code siap unduh</h3>
            <p>Setiap shortlink dilengkapi QR code untuk poster, kemasan, presentasi, dan materi offline lainnya.</p>
        </article>
        <article class="card feature reveal d2">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg></div>
            <h3>Statistik empat lapis</h3>
            <p>Kunjungan mentah, klik kandidat, klik valid hasil rekonsiliasi, dan klik tidak valid dihitung terpisah, lengkap dengan grafik dashboard.</p>
        </article>
        <article class="card feature reveal d3">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2.5h6"/></svg></div>
            <h3>Countdown anti-manipulasi</h3>
            <p>Token hash sekali pakai, batas waktu tunggu server, dan pemeriksaan pengunjung yang sama sebelum redirect.</p>
        </article>
        <article class="card feature reveal">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.6-3 8.4-7 10-4-1.6-7-5.4-7-10V6l7-3z"/><path d="m9 12 2 2 4-4"/></svg></div>
            <h3>Anti self-click &amp; bot</h3>
            <p>Klik pemilik sendiri, bot dasar, token dipakai ulang, dan duplikat dalam jendela deduplikasi tidak menghasilkan earning.</p>
        </article>
        <article class="card feature reveal d1">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-3-2-2.5 2L11 19l-2.5 2L6 19V4a1 1 0 0 1 1-1z" transform="translate(-.5 0)"/><path d="M9 8h6M9 12h6"/></svg></div>
            <h3>Wallet ledger transparan</h3>
            <p>Saldo pending, tersedia, dan ter-reservasi dengan riwayat mutasi append-only, saldo sebelum/sesudah, dan kunci idempotensi.</p>
        </article>
        <article class="card feature reveal d2">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/></svg></div>
            <h3>Withdrawal manual terpantau</h3>
            <p>Ajukan penarikan ke bank/e-wallet; dana ter-reservasi saat pengajuan dan statusnya jelas sampai dibayar atau dikembalikan.</p>
        </article>
        <article class="card feature reveal d3">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4"/><path d="M5 4h12l-2.5 4L17 12H5"/></svg></div>
            <h3>Report abuse &amp; moderasi</h3>
            <p>Pengunjung dapat melaporkan tautan berbahaya; admin dapat menonaktifkan link dan menangguhkan akun pelanggar.</p>
        </article>
    </div>
</section>

@if (collect($adSlots ?? [])->where('position', 'middle')->isNotEmpty())
<section class="wrap" aria-label="Iklan">
    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'middle'])
</section>
@endif

{{-- ================= DASHBOARD PREVIEW ================= --}}
<section class="wrap section" id="dashboard">
    <div class="preview">
        <div class="reveal">
            <span class="eyebrow">Dashboard publisher</span>
            <h2>Lihat performa tautan <span class="accent">apa adanya.</span></h2>
            <p class="lead">Dashboard DinozLink memisahkan angka yang sering dicampur layanan lain, supaya Anda tahu persis kunjungan mana yang benar-benar bernilai.</p>
            <ul class="check-list">
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Grafik 14 hari</strong> untuk kunjungan dan klik kandidat, bukan hanya total seumur tautan.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Menunggu rekonsiliasi vs pending vs terkonfirmasi</strong> dibedakan jelas; kandidat tidak menyamar sebagai saldo.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Riwayat ledger lengkap</strong> untuk setiap earning, reservasi, pembayaran, dan pengembalian dana.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Kelola banyak tautan</strong> dengan pencarian, pagination, status, dan masa berlaku per shortlink.</span></li>
            </ul>
        </div>
        <div class="mock reveal d1" role="img" aria-label="Pratinjau statistik dashboard DinozLink dengan contoh data tampilan">
            <span class="mock-tag">Contoh tampilan</span>
            <div class="mock-bar" aria-hidden="true">
                <span class="dot" style="background:#38c8ee"></span>
                <span class="dot" style="background:#0e8fa8"></span>
                <span class="dot" style="background:#0b2a3f"></span>
                <span class="mock-url">app.dinozlink.example/statistik</span>
            </div>
            <div class="mock-stats">
                <div class="mock-stat"><small>Mentah</small><b>8.412</b></div>
                <div class="mock-stat valid"><small>Valid</small><b>6.930</b></div>
                <div class="mock-stat invalid"><small>Tidak valid</small><b>1.482</b></div>
                <div class="mock-stat billable"><small>Kandidat</small><b>6.215</b></div>
            </div>
            <div class="mock-chart" aria-hidden="true">
                <i style="height:34%"></i><i style="height:48%"></i><i style="height:42%"></i><i style="height:58%"></i><i style="height:51%"></i><i style="height:69%"></i><i style="height:62%"></i><i style="height:78%"></i><i style="height:70%"></i><i style="height:86%"></i><i style="height:79%"></i><i style="height:94%"></i><i style="height:88%"></i><i style="height:100%"></i>
            </div>
            <div class="mock-wallet">
                <div class="w pending"><small>Pending rekonsiliasi</small><b>Rp62.150</b></div>
                <div class="w"><small>Terkonfirmasi</small><b>Rp310.400</b></div>
            </div>
            <p class="micro-note" style="margin:14px 2px 0">Contoh visual dashboard. Angka sebenarnya mengikuti trafik dan rekonsiliasi akun Anda.</p>
        </div>
    </div>
</section>

{{-- ================= KALKULATOR + TARIF ================= --}}
<section class="wrap section" id="kalkulator">
    <div class="section-head reveal">
        <span class="eyebrow">Kalkulator estimasi</span>
        <h2>Hitung potensi earning <span class="accent">dengan asumsi terbuka.</span></h2>
        <p class="lead">Geser jumlah klik valid hasil rekonsiliasi untuk melihat estimasi berdasarkan CPM member yang sedang dikonfigurasi. Ini alat perencanaan; earning hanya lahir setelah rekonsiliasi pendapatan provider memenuhi ambang.</p>
    </div>
    <div class="calc">
        <div class="card reveal">
            <label for="billable-range">Jumlah klik valid hasil rekonsiliasi per bulan</label>
            <div class="range-row">
                <input type="range" id="billable-range" min="0" max="100000" step="500" value="10000" aria-describedby="calc-note">
                <input type="number" id="billable-input" min="0" max="10000000" step="500" value="10000" aria-label="Jumlah klik valid hasil rekonsiliasi per bulan">
            </div>
            <div class="calc-presets" role="group" aria-label="Pilihan cepat jumlah klik valid hasil rekonsiliasi">
                <button type="button" data-events="1000">1.000</button>
                <button type="button" data-events="5000">5.000</button>
                <button type="button" data-events="10000" class="active">10.000</button>
                <button type="button" data-events="50000">50.000</button>
                <button type="button" data-events="100000">100.000</button>
            </div>
            <div class="calc-result" aria-live="polite">
                <small>Estimasi earning per bulan</small>
                <div class="amount" id="calc-amount">Rp{{ number_format((float) $cpmSample * 10, 0, ',', '.') }}</div>
                <p id="calc-note">Berdasarkan CPM member Rp{{ number_format((float) $cpmSample, 0, ',', '.') }} per 1.000 klik valid hasil rekonsiliasi (Rp{{ number_format((float) $cpmSample / 1000, 0, ',', '.') }} per klik). Contoh: 50.000 klik valid = Rp{{ number_format((float) $cpmSample * 50, 0, ',', '.') }}. Klik kandidat yang pool pendapatan iklannya di bawah ambang tidak masuk pending.</p>
            </div>
        </div>
        <aside class="card price-card reveal d1" id="tarif" aria-label="Ringkasan tarif member dan pembayaran">
            <span class="eyebrow">Tarif member &amp; pembayaran</span>
            <div class="stat"><span>CPM member</span><b>Rp{{ number_format((float) $cpmSample, 0, ',', '.') }}</b></div>
            <div class="stat"><span>Per klik valid</span><b>Rp{{ number_format((float) $cpmSample / 1000, 0, ',', '.') }}</b></div>
            <div class="stat"><span>Minimum withdrawal</span><b>Rp{{ number_format((float) $minimumWithdrawal, 0, ',', '.') }}</b></div>
            <div class="stat"><span>Metode payout</span><b>Bank / e-wallet manual</b></div>
            <div class="stat"><span>Status earning awal</span><b>Pending</b></div>
            <div class="notice"><strong>Catatan jujur:</strong> member menerima Rp{{ number_format((float) $cpmSample / 1000, 0, ',', '.') }} per klik yang lolos rekonsiliasi pendapatan provider. Klik kandidat di bawah ambang pendapatan tidak menghasilkan earning, dan earning menjadi saldo tersedia setelah dikonfirmasi dari pendapatan iklan yang benar-benar diterima. Baca <a href="{{ route('legal', 'payment') }}" style="font-weight:800;text-decoration:underline">kebijakan pembayaran</a> untuk detailnya.</div>
        </aside>
    </div>
</section>

{{-- ================= VALID VS INVALID ================= --}}
<section class="wrap section" id="validitas">
    <div class="section-head center reveal">
        <span class="eyebrow">Transparansi hitungan</span>
        <h2>Tidak semua klik <span class="accent">dihitung sama.</span></h2>
        <p class="lead">DinozLink memisahkan perjalanan setiap kunjungan menjadi tiga tahap yang bisa Anda audit di dashboard.</p>
    </div>
    <div class="grid grid-3">
        <article class="card flow-card reveal">
            <span class="tag raw">Tahap 1 · Mentah</span>
            <h3>Kunjungan mentah (raw)</h3>
            <p>Setiap pembukaan shortlink tercatat sebagai kunjungan mentah, termasuk yang nantinya gugur. Angka ini menunjukkan jangkauan, bukan penghasilan.</p>
        </article>
        <article class="card flow-card reveal d1">
            <span class="tag valid">Tahap 2 · Valid</span>
            <h3>Klik valid</h3>
            <p>Pengunjung menyelesaikan countdown, token sekali pakai tervalidasi server, dan pemeriksaan dasar bot/self-click lolos.</p>
        </article>
        <article class="card flow-card reveal d2">
            <span class="tag billable">Tahap 3 · Valid hasil rekonsiliasi</span>
            <h3>Klik kandidat</h3>
            <p>Klik kandidat yang pendapatan pool iklan periodenya mencapai ambang valid. Hanya tahap inilah yang masuk saldo pending.</p>
        </article>
    </div>
    <div class="invalid-box reveal">
        <h3>Yang tidak menghasilkan earning</h3>
        <p>Agar pengiklan dan publisher sama-sama terlindungi, kunjungan berikut ditandai tidak valid dan tidak menjadi klik kandidat:</p>
        <div class="invalid-tags">
            <span>Klik pemilik sendiri</span>
            <span>Bot / trafik otomatis</span>
            <span>Token dipakai ulang</span>
            <span>Token kedaluwarsa</span>
            <span>Countdown dimanipulasi</span>
            <span>Duplikat dalam jendela deduplikasi</span>
            <span>Pengunjung tidak cocok dengan sesi</span>
        </div>
    </div>
</section>

{{-- ================= USE CASE ================= --}}
<section class="wrap section" id="penggunaan">
    <div class="section-head reveal">
        <span class="eyebrow">Untuk siapa</span>
        <h2>Dibuat untuk publisher <span class="accent">yang membagikan tautan setiap hari.</span></h2>
    </div>
    <div class="grid grid-3">
        <article class="card feature use-card reveal">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg></div>
            <h3>Kreator &amp; media sosial</h3>
            <p>Bagikan tautan unduhan, portofolio, atau halaman pendukung di bio dan caption dengan alias yang mudah diingat audiens.</p>
        </article>
        <article class="card feature use-card reveal d1">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h11l3 3v13H5z"/><path d="M16 4v3h3M9 12h6M9 16h6"/></svg></div>
            <h3>Blogger &amp; penulis</h3>
            <p>Monetisasi tautan referensi dan unduhan di artikel sambil tetap melihat artikel mana yang menghasilkan kunjungan valid.</p>
        </article>
        <article class="card feature use-card reveal d2">
            <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 20c.8-3.2 3.2-5 6-5s5.2 1.8 6 5"/><circle cx="17.5" cy="9.5" r="2.5"/><path d="M16.5 15.2c2.3.3 4 1.9 4.5 4.3"/></svg></div>
            <h3>Komunitas &amp; grup</h3>
            <p>Sebarkan tautan materi, formulir, dan pengumuman ke grup dengan QR code, lalu pantau responsnya dari satu dashboard.</p>
        </article>
    </div>
</section>

{{-- ================= KEAMANAN ================= --}}
<section class="wrap section" id="keamanan">
    <div class="security">
        <div class="shield-visual reveal" aria-hidden="true">
            <div class="halo"></div>
            <span class="ring"></span>
            <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="" width="300" height="253">
        </div>
        <div class="reveal d1">
            <span class="eyebrow">Keamanan &amp; anti-fraud</span>
            <h2>Saldo dan akun Anda <span class="accent">dijaga berlapis.</span></h2>
            <p class="lead">Keamanan bukan tempelan: validasi URL, proteksi sesi, dan audit trail dibangun sejak fondasi DinozLink.</p>
            <ul class="check-list">
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>URL tujuan disaring</strong> — hanya http/https, tanpa kredensial tertanam, dan alamat jaringan privat/metadata diblokir.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Privasi pengunjung</strong> — IP mentah tidak disimpan permanen di tabel event; deduplikasi memakai hash HMAC.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Akun terlindungi</strong> — verifikasi email, reset kata sandi aman, sesi cookie, dan dukungan Turnstile pada formulir sensitif.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Admin dengan 2FA TOTP</strong> dan recovery code, plus audit log untuk aksi penting seperti konfirmasi earning dan payout.</span></li>
                <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span><span><strong>Nomor tujuan payout terenkripsi</strong> dan tersamar di sisi publisher; hanya admin pemroses yang melihatnya penuh.</span></li>
            </ul>
            <div class="actions">
                <a class="btn secondary" href="{{ route('legal', 'anti-fraud') }}">Baca kebijakan anti-fraud</a>
                <a class="btn secondary" href="{{ route('report-abuse') }}">Laporkan tautan berbahaya</a>
            </div>
        </div>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="wrap section" id="faq">
    <div class="section-head center reveal">
        <span class="eyebrow">Pertanyaan umum</span>
        <h2>Yang sering ditanyakan <span class="accent">publisher baru.</span></h2>
    </div>
    <div class="faq">
        <details class="reveal">
            <summary>Apakah CPM Rp{{ number_format((float) $cpmSample, 0, ',', '.') }} dibayar untuk semua klik?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Tidak semua klik. CPM tersebut setara Rp{{ number_format((float) $cpmSample / 1000, 0, ',', '.') }} per klik valid hasil rekonsiliasi. Klik awal berstatus kandidat; earning hanya masuk pending bila rata-rata pendapatan provider periode itu memenuhi ambang, dan kredit tetap dibatasi bagian publisher dari pendapatan nyata.</p></div>
        </details>
        <details class="reveal">
            <summary>Apa bedanya klik kandidat dan klik valid?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Klik kandidat adalah kunjungan yang menyelesaikan alur artikel dan lolos anti-fraud. Klik menjadi valid dan masuk saldo pending hanya setelah laporan pendapatan penyedia iklan direkonsiliasi, biasanya H+1; bila rata-rata pendapatan per klik di bawah ambang tolak, klik tidak masuk pending.</p></div>
        </details>
        <details class="reveal">
            <summary>Kapan earning bisa ditarik?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Klik kandidat menunggu rekonsiliasi pendapatan iklan. Bila lolos ambang, earning masuk saldo pending; setelah dikonfirmasi admin, saldo berpindah menjadi tersedia dan dapat diajukan withdrawal bila mencapai minimum Rp{{ number_format((float) $minimumWithdrawal, 0, ',', '.') }}.</p></div>
        </details>
        <details class="reveal">
            <summary>Bagaimana proses withdrawal-nya?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Withdrawal diproses manual ke bank atau e-wallet. Saat pengajuan dibuat, dana direservasi agar tidak bisa ditarik dua kali. Anda dapat membatalkan pengajuan yang masih pending; pengajuan yang ditolak atau gagal akan dikembalikan ke saldo tersedia melalui ledger.</p></div>
        </details>
        <details class="reveal">
            <summary>Bolehkah mengklik shortlink sendiri?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Tidak untuk menghasilkan earning. Klik pemilik sendiri, bot, click farming, dan manipulasi countdown ditandai tidak valid. Trafik seperti itu merugikan pengiklan dan dapat membuat akun ditangguhkan.</p></div>
        </details>
        <details class="reveal">
            <summary>Konten apa saja yang dilarang?<span class="chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <div class="answer"><p>Phishing, malware, perjudian ilegal, pelanggaran hak cipta, spam, penipuan, dan konten lain yang melanggar hukum Indonesia dilarang. Tautan yang melanggar dapat dinonaktifkan dan akun pemiliknya ditangguhkan. Pengunjung dapat melaporkannya melalui halaman report abuse.</p></div>
        </details>
    </div>
</section>

@if (collect($adSlots ?? [])->whereIn('position', ['bottom', 'sidebar'])->isNotEmpty())
<section class="wrap" aria-label="Iklan">
    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => ['bottom', 'sidebar']])
</section>
@endif

{{-- ================= CTA ================= --}}
<section class="wrap section" style="padding-bottom:6px">
    <div class="cta reveal">
        <div class="cta-dots" aria-hidden="true"></div>
        <div class="cta-ring" aria-hidden="true"></div>
        <div class="cta-blob" aria-hidden="true"></div>
        <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="124" height="104">
        <h2>Mulai ubah tautan Anda jadi penghasilan terukur.</h2>
        <p>Buat akun, buat shortlink pertama, dan pantau sendiri perbedaan kunjungan mentah, klik kandidat, dan klik valid hasil rekonsiliasi dari dashboard DinozLink.</p>
        <div class="actions">
            <a class="btn" href="{{ $frontendUrl }}/register">Buat akun gratis</a>
            <a class="btn secondary" href="{{ $frontendUrl }}/login">Sudah punya akun? Masuk</a>
        </div>
    </div>
</section>

@include('partials.ad-slots', ['slots' => $adSlots ?? collect(), 'position' => 'sticky_bottom'])
@endsection

@push('scripts')
<script>
(function () {
    var cpm = {{ (float) $cpmSample }};
    var range = document.getElementById('billable-range');
    var input = document.getElementById('billable-input');
    var amount = document.getElementById('calc-amount');
    var presets = document.querySelectorAll('.calc-presets button');
    if (!range || !input || !amount) return;

    function formatRupiah(value) {
        return 'Rp' + Math.round(value).toLocaleString('id-ID');
    }
    function render(events, source) {
        events = Math.max(0, Math.min(10000000, Number(events) || 0));
        if (source !== range) range.value = Math.min(100000, events);
        if (source !== input) input.value = events;
        amount.textContent = formatRupiah(events / 1000 * cpm);
        presets.forEach(function (btn) {
            btn.classList.toggle('active', Number(btn.dataset.events) === events);
        });
    }
    range.addEventListener('input', function () { render(range.value, range); });
    input.addEventListener('input', function () { render(input.value, input); });
    presets.forEach(function (btn) {
        btn.addEventListener('click', function () { render(btn.dataset.events); });
    });
    render(10000);
})();
</script>
@endpush

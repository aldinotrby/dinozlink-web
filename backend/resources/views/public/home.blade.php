@extends('layouts.public')

@section('title', 'Shortlink termonetisasi yang transparan')
@section('description', 'Buat shortlink, pantau kunjungan valid dan tidak valid, kelola saldo pending/terkonfirmasi, dan ajukan withdrawal manual melalui DinozLink.')

@section('content')
<section class="wrap hero">
    <div>
        <span class="eyebrow">MVP publisher Indonesia</span>
        <h1>Ubah tautan menjadi <span>penghasilan yang terukur.</span></h1>
        <p class="lead">Buat shortlink, bagikan ke audiens, lalu pantau kunjungan mentah, klik valid, klik tidak valid, dan billable event secara terpisah. Earning dicatat sebagai estimasi sampai dikonfirmasi dari pendapatan iklan.</p>
        <div class="actions">
            <a class="btn" href="{{ $frontendUrl }}/register">Mulai buat shortlink</a>
            <a class="btn secondary" href="#cara-kerja">Lihat cara kerja</a>
        </div>
        <p class="muted">Tanpa janji kaya cepat. Tarif final mengikuti jaringan iklan atau pengiklan langsung yang benar-benar terhubung.</p>
    </div>
    <aside class="card" aria-label="Ringkasan konfigurasi MVP">
        <span class="eyebrow">Konfigurasi contoh</span>
        <div class="stat"><span>CPM publisher contoh</span><b>Rp{{ number_format((float) $cpmSample, 0, ',', '.') }}</b></div>
        <div class="stat"><span>Per 1.000 billable event</span><b>Estimasi</b></div>
        <div class="stat"><span>Minimum withdrawal</span><b>Rp{{ number_format((float) $minimumWithdrawal, 0, ',', '.') }}</b></div>
        <div class="stat"><span>Payout</span><b>Bank / e-wallet manual</b></div>
        <div class="notice"><strong>Catatan jujur:</strong> CPM di atas adalah nilai contoh untuk pengujian MVP, bukan tarif final atau jaminan penghasilan.</div>
    </aside>
</section>

<section class="wrap" id="cara-kerja">
    <span class="eyebrow">Cara kerja</span>
    <h2 style="font-size:40px;letter-spacing:-.04em;margin:16px 0 8px">Sederhana untuk publisher, ketat di belakang layar.</h2>
    <p class="lead">Halaman perantara memakai countdown tervalidasi server dan token sekali pakai. Klik sendiri, bot, dan kunjungan berulang tidak otomatis menjadi earning.</p>
    <div class="grid">
        <article class="card feature"><div class="icon">01</div><h3>Buat shortlink</h3><p>Masukkan URL tujuan, alias khusus bila tersedia, judul, catatan, dan masa berlaku.</p></article>
        <article class="card feature"><div class="icon">02</div><h3>Bagikan tautan</h3><p>Pengunjung melewati halaman perantara DinozLink sebelum diarahkan ke tujuan asli.</p></article>
        <article class="card feature"><div class="icon">03</div><h3>Pantau dan tarik saldo</h3><p>Lihat statistik valid/invalid, saldo pending dan tersedia, lalu ajukan withdrawal manual.</p></article>
    </div>
</section>
@endsection

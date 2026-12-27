@extends('layouts.public')

@section('title', 'Pratinjau iklan '.$placementLabel)
@section('description', 'Pratinjau slot iklan aktif DinozLink untuk placement '.$placementLabel.'.')

@push('head')
    <meta name="robots" content="noindex,nofollow">
    <style>
        .preview-slot-list{display:grid;gap:10px;margin:24px 0 6px;text-align:left}
        .preview-slot-list .item{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px 18px}
        .preview-slot-list .item b{color:var(--navy)}
        .preview-slot-list .item span{color:var(--muted);font-size:14px}
    </style>
@endpush

@section('content')
<section class="wrap page">
    <div class="prose" style="margin:0 auto">
        <span class="eyebrow"><span class="dot"></span>Pratinjau iklan</span>
        <h1>Pratinjau: {{ $placementLabel }}</h1>
        <p>Halaman ini menampilkan slot iklan <strong>aktif</strong> untuk placement <code>{{ $placement }}</code> persis seperti yang dimuat ke pengunjung. Slot nonaktif tidak ditampilkan. Posisi <code>sticky_bottom</code> menempel di bagian bawah layar dan <code>sidebar</code> tampil sebagai blok biasa pada pratinjau ini.</p>

        @if (collect($adSlots)->isEmpty())
            <div class="notice"><strong>Belum ada slot aktif</strong> untuk placement ini, atau iklan placement ini sedang dimatikan dari pengaturan admin. Pengunjung tidak melihat kotak iklan apa pun di posisi ini.</div>
        @else
            <div class="preview-slot-list" aria-label="Daftar slot aktif">
                @foreach ($adSlots as $slot)
                    <div class="item">
                        <b>{{ $slot->name }}</b>
                        <span>{{ $slot->platform }} · posisi {{ $slot->position }} · {{ $slot->render_mode }} · urutan {{ $slot->sort_order }}</span>
                    </div>
                @endforeach
            </div>

            @include('partials.ad-slots', ['slots' => $adSlots])
        @endif
    </div>
</section>
@endsection

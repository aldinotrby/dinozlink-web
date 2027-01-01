{{--
    Render slot iklan aktif.

    Pemakaian:
      @include('partials.ad-slots', ['slots' => $adSlots])
      @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'top'])
      @include('partials.ad-slots', ['slots' => $adSlots, 'position' => ['bottom', 'sidebar']])

    Tanpa slot yang cocok, partial ini tidak merender apa pun (tidak ada
    kotak kosong / label sisa). Kode iklan berasal dari admin:
    render_mode page_script dirender raw di halaman, render_mode iframe
    diisolasi dalam iframe sandbox dengan srcdoc ter-escape.
--}}
@php
    $adSlotsToRender = collect($slots ?? []);
    if (isset($position)) {
        $adPositions = is_array($position) ? $position : [$position];
        $adSlotsToRender = $adSlotsToRender->filter(
            fn ($slot) => in_array($slot->position, $adPositions, true)
        );
    }
    $hasStickyAdSlot = $adSlotsToRender->contains(fn ($slot) => $slot->position === 'sticky_bottom');
@endphp
@foreach ($adSlotsToRender as $slot)
    <div class="ad-slot ad-slot-{{ $slot->position }}" data-ad-placement="{{ $slot->placement }}" data-ad-position="{{ $slot->position }}" role="complementary" aria-label="Konten tambahan">
        <span class="ad-slot-label">Konten tambahan</span>
        @if ($slot->render_mode === 'iframe')
            <iframe class="ad-slot-frame" title="Konten tambahan" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" srcdoc="{{ $slot->code }}"></iframe>
        @else
            <div class="ad-slot-code">{!! $slot->code !!}</div>
        @endif
    </div>
@endforeach
@if ($hasStickyAdSlot)
    {{-- Ruang bawah agar iklan sticky tidak menutupi tombol/konten akhir. --}}
    <style>body{padding-bottom:190px}</style>
@endif

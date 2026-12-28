@extends('layouts.public')

@section('title', 'Langkah terakhir menuju tautan tujuan')
@section('description', 'Langkah terakhir sebelum diarahkan ke tautan tujuan melalui DinozLink.')

@push('head')
    <meta name="robots" content="noindex,nofollow">
    <style>
        .final-wrap{padding:52px 0 88px;display:grid;place-items:center}
        .final-card{width:min(720px,100%);background:rgba(255,255,255,.97);border:1.5px solid rgba(14,143,168,.28);border-radius:30px;box-shadow:var(--shadow);padding:clamp(26px,5vw,44px);text-align:center;min-width:0}
        .final-card .final-logo{height:96px;width:auto;object-fit:contain;margin:0 auto}
        .final-card h1{font-size:clamp(30px,5.4vw,44px);margin:18px 0 12px}
        .final-card .lead{margin:0 auto;font-size:16.5px}
        .step-segments{display:flex;gap:6px;max-width:460px;margin:22px auto 0}
        .step-segments span{height:8px;flex:1;border-radius:999px;background:#d7ecf4}
        .step-segments span.done{background:var(--teal)}
        .step-segments span.current{background:var(--cyan)}
        .destination{word-break:break-all;background:var(--sky-soft);border:1px solid var(--line);border-radius:16px;padding:14px 16px;color:var(--navy-soft);font-size:14px;font-weight:700;margin:24px 0 4px;text-align:left}
        .destination small{display:block;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:5px}
        .final-count{font-size:58px;font-weight:950;letter-spacing:-.05em;line-height:1;color:var(--teal);margin:26px 0 4px}
        .final-count-label{color:var(--muted);margin:0 0 8px;font-size:14.5px}
        .final-button{width:100%;max-width:520px;padding:17px 28px;font-size:17px;margin-top:16px}
        .flow-error{border:1px solid #fecdd3;background:#fff5f6;color:#9f1239;border-radius:16px;padding:14px 16px;margin:20px 0 0;font-weight:650;line-height:1.6}
        .final-note{margin:20px auto 0;max-width:560px;color:var(--muted);font-size:13.5px;line-height:1.65}
        .final-note a{font-weight:750;color:var(--teal-deep)}
        @media(max-width:640px){.final-wrap{padding:30px 0 64px}.final-card{border-radius:24px}}
    </style>
@endpush

@section('content')
<section class="wrap final-wrap">
    <div class="final-card">
        <img class="final-logo" src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="114" height="96">
        <div>
            <span class="eyebrow"><span class="dot"></span>Langkah terakhir · Langkah {{ $stepNumber }} dari {{ $totalSteps }}</span>
        </div>
        <div class="step-segments" aria-hidden="true">
            @for ($i = 1; $i <= $totalSteps; $i++)
                <span class="{{ $i < $stepNumber ? 'done' : 'current' }}"></span>
            @endfor
        </div>

        <h1>Tautan Anda hampir siap.</h1>
        <p class="lead">Terima kasih sudah membaca artikel DinozLink. Tunggu hitung mundur selesai, tekan <strong>Generate Link Tujuan</strong>, lalu klik tombol menuju tautan tujuan Anda. Setiap langkah divalidasi oleh server.</p>

        <div class="destination">
            <small>Anda akan diarahkan ke</small>
            {{ $link->destination_url }}
        </div>

        @include('partials.ad-slots', ['slots' => $adSlots, 'position' => ['top', 'middle']])

        @if (!empty($error))
            <p class="flow-error" role="alert">{{ $error }}</p>
        @endif

        <div id="generate-area" @if ($showDestination) hidden @endif>
            <div class="final-count" id="final-countdown">{{ $remainingSeconds }}</div>
            <p class="final-count-label" id="final-countdown-label">{{ $remainingSeconds > 0 ? 'detik tersisa' : 'Siap dibuat' }}</p>
            <button class="btn final-button" id="generate-button" type="button" @disabled($remainingSeconds > 0)>
                Generate Link Tujuan
            </button>
        </div>

        <form method="POST" action="{{ route('shortlink.destination', $link->code) }}" id="destination-form" @if (!$showDestination) hidden @endif>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button class="btn final-button" id="destination-button" type="submit" @disabled($remainingSeconds > 0)>
                Klik untuk ke Link Tujuan
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>

        @include('partials.ad-slots', ['slots' => $adSlots, 'position' => ['bottom', 'sidebar']])

        <p class="final-note">
            Token langkah terakhir ini hanya dapat dipakai satu kali.
            <a href="{{ route('report-abuse') }}">Laporkan tautan ini</a> bila bermasalah, atau
            <a href="{{ $frontendUrl }}/register">buat shortlink sendiri</a> di DinozLink.
        </p>
    </div>

    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'sticky_bottom'])
</section>
@endsection

@push('scripts')
<script>
(function () {
    var minWaitAt = {{ $minWaitTimestamp }} * 1000;
    var count = document.getElementById('final-countdown');
    var label = document.getElementById('final-countdown-label');
    var generateArea = document.getElementById('generate-area');
    var generateButton = document.getElementById('generate-button');
    var destinationForm = document.getElementById('destination-form');
    var destinationButton = document.getElementById('destination-button');
    if (!generateButton || !destinationForm || !destinationButton) return;

    function tick() {
        var remaining = Math.max(0, Math.ceil((minWaitAt - Date.now()) / 1000));
        if (count) count.textContent = remaining;
        if (label) label.textContent = remaining > 0 ? 'detik tersisa' : 'Siap dibuat';
        generateButton.disabled = remaining > 0;
        destinationButton.disabled = remaining > 0;
        if (remaining > 0) window.setTimeout(tick, 250);
    }

    generateButton.addEventListener('click', function () {
        if (generateButton.disabled) return;
        if (generateArea) generateArea.hidden = true;
        destinationForm.hidden = false;
        destinationButton.focus();
    });

    tick();
})();
</script>
@endpush

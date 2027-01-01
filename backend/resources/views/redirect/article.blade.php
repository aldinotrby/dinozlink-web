@extends('layouts.public')

@section('title', $article['title'])
@section('description', $article['excerpt'] ?? 'Artikel DinozLink')
@section('compact-footer', '1')

@push('head')
    <meta name="robots" content="noindex,nofollow">
    <style>
        #reading-progress{position:fixed;top:0;left:0;right:0;height:4px;z-index:60;background:rgba(14,143,168,.18)}
        #reading-progress-bar{display:block;height:100%;width:0;background:var(--cyan);transition:width .12s linear}
        .article-wrap{padding:44px 0 36px}
        .article-layout{display:grid;grid-template-columns:minmax(0,780px);justify-content:center;gap:34px}
        .article-layout.has-sidebar{grid-template-columns:minmax(0,760px) 300px}
        .article-card{background:rgba(255,255,255,.96);border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow-sm);padding:clamp(24px,4.5vw,46px);min-width:0}
        .article-card h1{font-size:clamp(29px,4.6vw,43px);line-height:1.16;letter-spacing:-.035em;margin:16px 0 14px}
        .article-excerpt{font-size:17.5px;line-height:1.72;color:var(--muted);margin:0}
        .step-indicator{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
        .step-segments{display:flex;gap:6px;flex:1;min-width:140px}
        .step-segments span{height:8px;flex:1;border-radius:999px;background:#d7ecf4}
        .step-segments span.done{background:var(--teal)}
        .step-segments span.current{background:var(--cyan)}
        .article-meta{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:20px;padding-top:18px;border-top:1px solid var(--line);color:var(--muted);font-size:14px}
        .article-meta .author{display:inline-flex;align-items:center;gap:9px;font-weight:800;color:var(--navy)}
        .article-meta .author img{height:34px;width:auto;object-fit:contain}
        .article-cover{width:100%;aspect-ratio:16/9;object-fit:cover;display:block;border-radius:20px;margin:24px 0 4px;border:1px solid var(--line);background:#e8f4f9}
        .article-cover-placeholder{aspect-ratio:16/9;border-radius:20px;margin:24px 0 4px;border:1px dashed var(--line);background:#eef7fb;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;color:var(--muted);font-weight:700}
        .article-cover-placeholder img{height:64px;width:auto;object-fit:contain}
        .article-body{margin-top:10px;font-size:17px;line-height:1.85;color:var(--ink-soft)}
        .article-body p{margin:0 0 20px;overflow-wrap:break-word}
        .article-body h2{font-size:clamp(22px,3.4vw,28px);margin:34px 0 14px;letter-spacing:-.025em}
        .article-sidebar{min-width:0}
        .article-sidebar .sidebar-sticky{position:sticky;top:96px}
        .continue-box{margin-top:34px;border-top:1px solid var(--line);padding-top:26px;text-align:center}
        .continue-hint{color:var(--muted);font-size:14.5px;margin:0 0 16px;line-height:1.65}
        .continue-button{width:auto;min-width:190px;max-width:min(260px,100%);min-height:46px;padding:12px 24px;font-size:15px}
        .continue-note{margin:18px auto 0;max-width:560px;color:var(--muted);font-size:13.5px;line-height:1.65}
        .continue-note a{font-weight:750;color:var(--teal-deep)}
        .flow-error{border:1px solid #fecdd3;background:#fff5f6;color:#9f1239;border-radius:16px;padding:14px 16px;margin:0 0 18px;font-weight:650;line-height:1.6}
        @media(max-width:1020px){
            .article-layout.has-sidebar{grid-template-columns:minmax(0,780px)}
            .article-sidebar .sidebar-sticky{position:static}
        }
        @media(max-width:640px){
            .article-wrap{padding:26px 0 28px}
            .article-card{border-radius:22px}
            .article-body{font-size:16.5px}
        }
    </style>
@endpush

@section('content')
<div id="reading-progress" aria-hidden="true"><span id="reading-progress-bar"></span></div>

<section class="wrap article-wrap">
    @php($hasSidebarSlots = collect($adSlots ?? [])->where('position', 'sidebar')->isNotEmpty())
    <div class="article-layout {{ $hasSidebarSlots ? 'has-sidebar' : '' }}">
        <article class="article-card">
            <div class="step-indicator">
                <span class="eyebrow"><span class="dot"></span>Langkah {{ $stepNumber }} dari {{ $totalSteps }}</span>
                <div class="step-segments" aria-hidden="true">
                    @for ($i = 1; $i <= $totalSteps; $i++)
                        <span class="{{ $i < $stepNumber ? 'done' : ($i === $stepNumber ? 'current' : '') }}"></span>
                    @endfor
                </div>
            </div>

            <h1>{{ $article['title'] }}</h1>
            @if (!empty($article['excerpt']))
                <p class="article-excerpt">{{ $article['excerpt'] }}</p>
            @endif

            <div class="article-meta">
                <span class="author">
                    <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="" width="40" height="34" aria-hidden="true">
                    {{ $article['author_name'] ?: 'Redaksi DinozLink' }}
                </span>
                @if (!empty($article['published_at']))
                    <span aria-hidden="true">·</span>
                    <time datetime="{{ $article['published_at']->toDateString() }}">{{ $article['published_at']->locale('id')->translatedFormat('d F Y') }}</time>
                @endif
                <span aria-hidden="true">·</span>
                <span>Artikel DinozLink tahap {{ $stage }} dari {{ $totalStages }}</span>
            </div>

            @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'top'])

            @if (!empty($article['cover_url']))
                <img class="article-cover" src="{{ $article['cover_url'] }}" alt="Gambar sampul: {{ $article['title'] }}" loading="lazy"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="article-cover-placeholder" style="display:none" aria-hidden="true">
                    <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="">
                    <span>Sampul belum tersedia</span>
                </div>
            @endif

            <div class="article-body">
                @foreach ($blocks as $index => $block)
                    @if ($block['type'] === 'h2')
                        <h2>{{ $block['text'] }}</h2>
                    @else
                        <p>{{ $block['text'] }}</p>
                    @endif
                    @if ($index === $middleAfterIndex)
                        @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'middle'])
                    @endif
                @endforeach
                @if ($middleAfterIndex < 0)
                    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'middle'])
                @endif
            </div>

            @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'bottom'])

            <div id="article-end" aria-hidden="true"></div>
            <div class="continue-box" id="continue-box">
                @if (!empty($error))
                    <p class="flow-error" role="alert">{{ $error }}</p>
                @endif
                <p class="continue-hint" id="stage-timer" aria-live="polite">
                    Timer tahap ini: <strong id="stage-timer-seconds">{{ $remainingSeconds }}</strong>
                    dari {{ $stageSeconds ?? $remainingSeconds }} detik
                </p>
                <p class="continue-hint" id="continue-hint">
                    @if ($scrollRequired)
                        Scroll ke bawah untuk melanjutkan.
                    @else
                        Tekan tombol di bawah untuk melanjutkan.
                    @endif
                </p>
                <form method="POST" action="{{ route('shortlink.advance', $link->code) }}" id="continue-form">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="stage" value="{{ $stage }}">
                    <input type="hidden" name="scroll_completed" id="scroll-completed" value="0">
                    @include('redirect.fingerprint')
                    <button class="btn continue-button" id="continue-button" type="submit" @disabled($remainingSeconds > 0 || $scrollRequired)>
                        Lanjutkan
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>
                <p class="continue-note">
                    Anda sedang dalam perjalanan menuju tautan tujuan melalui DinozLink.
                    @if ($stage < $totalStages)
                        Setelah artikel ini masih ada {{ $totalStages - $stage }} artikel dan satu langkah terakhir.
                    @else
                        Setelah artikel ini tinggal satu langkah terakhir.
                    @endif
                    <a href="{{ route('report-abuse') }}">Laporkan tautan ini</a> bila bermasalah.
                </p>
            </div>
        </article>

        @if ($hasSidebarSlots)
            <aside class="article-sidebar" aria-label="Konten samping">
                <div class="sidebar-sticky">
                    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'sidebar'])
                </div>
            </aside>
        @endif
    </div>

    @include('partials.ad-slots', ['slots' => $adSlots, 'position' => 'sticky_bottom'])
</section>
@endsection

@push('scripts')
<script>
(function () {
    var minWaitAt = {{ $minWaitTimestamp }} * 1000;
    var scrollRequired = {{ $scrollRequired ? 'true' : 'false' }};
    var button = document.getElementById('continue-button');
    var timerSeconds = document.getElementById('stage-timer-seconds');
    var hint = document.getElementById('continue-hint');
    var scrollInput = document.getElementById('scroll-completed');
    var progressBar = document.getElementById('reading-progress-bar');
    if (!button || !hint || !scrollInput) return;

    var endMarker = document.getElementById('article-end');
    var continueBox = document.getElementById('continue-box');
    var endSeen = false;

    function markEndSeen() {
        if (!endSeen) { endSeen = true; update(); }
    }

    // Syarat scroll terpenuhi begitu akhir artikel / kotak tombol terlihat
    // di layar — bukan persentase seluruh dokumen (footer & konten tambahan membuat
    // ambang persen lama tidak tercapai di HP walau tombol sudah terlihat).
    if ('IntersectionObserver' in window) {
        var endObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    markEndSeen();
                    endObserver.disconnect();
                }
            });
        }, { threshold: 0, rootMargin: '0px 0px -8% 0px' });
        if (endMarker) endObserver.observe(endMarker);
        if (continueBox) endObserver.observe(continueBox);
    }

    function endVisible() {
        if (endSeen) return true;
        var target = continueBox || endMarker;
        if (!target) return true;
        var rect = target.getBoundingClientRect();
        // Kotak tombol sudah masuk layar, atau artikel pendek sehingga
        // halaman tidak bisa di-scroll: syarat scroll dianggap terpenuhi.
        var doc = document.documentElement;
        var maxScroll = Math.max(0, doc.scrollHeight - window.innerHeight);
        if (maxScroll <= 4 || rect.top < window.innerHeight) {
            endSeen = true;
            return true;
        }
        return false;
    }

    function readingFraction() {
        var body = document.querySelector('.article-body');
        if (!body) return endSeen ? 1 : 0;
        var rect = body.getBoundingClientRect();
        var total = Math.max(1, rect.height - window.innerHeight * 0.5);
        var read = Math.min(total, Math.max(0, -rect.top + window.innerHeight * 0.5));
        return Math.min(1, read / total);
    }

    function update() {
        var scrolled = !scrollRequired || endVisible();
        var remaining = Math.max(0, Math.ceil((minWaitAt - Date.now()) / 1000));
        if (progressBar) progressBar.style.width = ((scrolled ? 1 : readingFraction()) * 100) + '%';
        scrollInput.value = scrolled ? '1' : '0';
        if (timerSeconds) timerSeconds.textContent = remaining;
        button.disabled = !(scrolled && remaining <= 0);

        if (scrolled && remaining <= 0) {
            hint.textContent = 'Siap! Tekan tombol Lanjutkan untuk ke langkah berikutnya.';
        } else if (!scrolled && remaining > 0) {
            hint.textContent = 'Scroll ke bawah sampai akhir artikel · tunggu ' + remaining + ' detik lagi.';
        } else if (!scrolled) {
            hint.textContent = 'Scroll ke bawah sampai akhir artikel untuk melanjutkan.';
        } else {
            hint.textContent = 'Sudah sampai bawah. Tunggu ' + remaining + ' detik lagi sebelum melanjutkan.';
        }
    }

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    window.setInterval(update, 250);
    update();
})();
</script>
@endpush

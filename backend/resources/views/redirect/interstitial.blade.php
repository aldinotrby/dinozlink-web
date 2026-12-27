<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Menuju tautan tujuan — DinozLink</title>
    <meta name="theme-color" content="#0b2a3f">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Inter,ui-sans-system,system-ui,sans-serif;color:#0b2a3f;background:#f4fafc;overflow:hidden;position:relative}
        .bg{position:fixed;inset:0;pointer-events:none;overflow:hidden}
        .bg .band{position:absolute;left:-10%;right:-10%;height:44vh;background:#e9f6fa;transform:skewY(-4deg)}
        .bg .band.top{top:-26vh}.bg .band.bottom{bottom:-30vh;transform:skewY(3deg)}
        .bg .grid{position:absolute;inset:0;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='54' height='54'%3E%3Cpath d='M54 0H0v54' fill='none' stroke='rgba(14,143,168,0.10)' stroke-width='1'/%3E%3C/svg%3E");background-size:54px 54px;animation:grid-pan 28s linear infinite}
        @keyframes grid-pan{from{background-position:0 0}to{background-position:54px 54px}}
        .bg .blob{position:absolute;border-radius:50%}
        .bg .blob-a{width:440px;height:440px;left:-170px;top:-190px;background:rgba(56,200,238,.16);animation:drift-a 22s ease-in-out infinite alternate}
        .bg .blob-b{width:380px;height:380px;right:-150px;bottom:-170px;background:rgba(14,143,168,.14);animation:drift-b 26s ease-in-out infinite alternate}
        @keyframes drift-a{from{transform:translate(0,0)}to{transform:translate(76px,58px)}}
        @keyframes drift-b{from{transform:translate(0,0)}to{transform:translate(-66px,-72px)}}
        .bg .ring{position:absolute;width:300px;height:300px;right:-110px;top:56px;border:2px solid rgba(14,143,168,.22);border-radius:50%;animation:spin 48s linear infinite}
        .bg .ring::after{content:"";position:absolute;top:-6px;left:50%;width:10px;height:10px;border-radius:50%;background:#1fb6e0;box-shadow:0 0 0 5px rgba(31,182,224,.18)}
        @keyframes spin{to{transform:rotate(360deg)}}
        .bg .particle{position:absolute;border-radius:50%;background:#1fb6e0;opacity:.55;animation:float 14s ease-in-out infinite alternate}
        @keyframes float{from{transform:translate(0,0)}to{transform:translate(26px,-44px)}}
        .card{position:relative;width:min(680px,100%);background:rgba(255,255,255,.96);border:1.5px solid rgba(14,143,168,.26);border-radius:30px;padding:30px;box-shadow:0 28px 70px rgba(11,42,63,.16);text-align:center}
        .brand img{height:92px;width:auto;object-fit:contain;margin:0 auto}
        h1{font-size:clamp(30px,6vw,46px);letter-spacing:-.045em;margin:18px 0 10px;color:#0b2a3f}
        p{color:#527488;line-height:1.7}
        .destination{word-break:break-all;background:#eef8fb;border:1px solid rgba(14,143,168,.24);border-radius:16px;padding:14px;color:#14425e;font-size:14px;font-weight:650}
        .ad{min-height:180px;margin:24px 0;border:1.5px dashed rgba(14,143,168,.5);border-radius:22px;background:#eef8fb;display:grid;place-items:center;padding:22px;color:#0a6e82}
        .ad strong{display:block;font-size:18px;margin-bottom:6px;color:#0b2a3f}
        .ad small{color:#527488;line-height:1.6}
        .count{font-size:56px;font-weight:950;letter-spacing:-.06em;margin:10px 0 0;color:#0e8fa8;line-height:1}
        .btn{width:100%;border:0;border-radius:999px;padding:16px 22px;font:inherit;font-weight:900;color:#fff;background:#0e8fa8;cursor:pointer;box-shadow:0 16px 34px rgba(14,143,168,.30);transition:background .2s ease,transform .2s ease}
        .btn:hover:not(:disabled){background:#0b2a3f;transform:translateY(-2px)}
        .btn:disabled{opacity:.5;cursor:not-allowed}
        .btn:focus-visible,a:focus-visible{outline:3px solid rgba(31,182,224,.55);outline-offset:2px}
        .error{color:#be123c;background:#fff1f2;border:1px solid #fecdd3;padding:12px;border-radius:14px;margin:16px 0}
        .links{display:flex;justify-content:center;gap:16px;flex-wrap:wrap;margin-top:20px;font-size:13px}
        .links a{color:#527488;font-weight:650}
        .links a:hover{color:#0a6e82}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms !important;animation-iteration-count:1 !important;transition-duration:.01ms !important}}
    </style>
</head>
<body>
<div class="bg" aria-hidden="true">
    <div class="band top"></div><div class="band bottom"></div><div class="grid"></div>
    <div class="blob blob-a"></div><div class="blob blob-b"></div><div class="ring"></div>
    <span class="particle" style="width:8px;height:8px;left:9%;top:24%"></span>
    <span class="particle" style="width:6px;height:6px;right:12%;top:66%;background:#0e8fa8"></span>
    <span class="particle" style="width:7px;height:7px;left:18%;top:78%"></span>
</div>
<main class="card">
    <div class="brand"><img src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="109" height="92"></div>
    <h1>Tautan Anda hampir siap.</h1>
    <p>Anda akan diarahkan ke alamat berikut setelah hitung mundur selesai. Tombol lanjut divalidasi oleh server.</p>
    <div class="destination">{{ $link->destination_url }}</div>

    <section class="ad" aria-label="Ruang iklan">
        @if (!empty($adSlot['html']))
            <div>{!! $adSlot['html'] !!}</div>
        @else
            <div>
                <strong>{{ $adSlot['label'] }}</strong>
                <small>Slot ini memakai adapter null/manual untuk MVP. Belum ada jaringan iklan aktif dan tidak ada iklan AdSense di halaman perantara ini.</small>
            </div>
        @endif
    </section>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <div class="count" id="countdown">{{ $countdown }}</div>
    <p id="countdown-label">detik tersisa</p>

    <form method="POST" action="{{ route('shortlink.continue', $link->code) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <button class="btn" id="continue-button" type="submit" @disabled($countdown > 0)>
            {{ $countdown > 0 ? 'Tunggu hitung mundur...' : 'Lanjutkan ke tujuan' }}
        </button>
    </form>

    <div class="links">
        <a href="{{ route('report-abuse') }}">Laporkan tautan ini</a>
        <a href="{{ route('legal', 'privacy') }}">Privasi</a>
        <a href="{{ $frontendUrl }}/register">Buat shortlink sendiri</a>
    </div>
</main>
<script>
(() => {
    const target = {{ $minWaitTimestamp }} * 1000;
    const count = document.getElementById('countdown');
    const label = document.getElementById('countdown-label');
    const button = document.getElementById('continue-button');
    const tick = () => {
        const remaining = Math.max(0, Math.ceil((target - Date.now()) / 1000));
        count.textContent = remaining;
        if (remaining <= 0) {
            label.textContent = 'Siap dilanjutkan';
            button.disabled = false;
            button.textContent = 'Lanjutkan ke tujuan';
            return;
        }
        label.textContent = 'detik tersisa';
        window.setTimeout(tick, 250);
    };
    tick();
})();
</script>
</body>
</html>

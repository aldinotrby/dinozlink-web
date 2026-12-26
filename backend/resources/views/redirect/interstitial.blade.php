<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Menuju tautan tujuan — DinozLink</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Inter,ui-sans-system,system-ui,sans-serif;color:#111827;background:radial-gradient(circle at top left,#ede9fe,transparent 34rem),radial-gradient(circle at bottom right,#fce7f3,transparent 30rem),#f8fafc}
        .card{width:min(680px,100%);background:rgba(255,255,255,.94);border:1px solid #e2e8f0;border-radius:30px;padding:30px;box-shadow:0 28px 80px rgba(15,23,42,.12);text-align:center}
        .brand{font-weight:950;letter-spacing:-.04em;font-size:26px}.brand span{color:#7c3aed}h1{font-size:clamp(30px,6vw,46px);letter-spacing:-.05em;margin:20px 0 10px}p{color:#64748b;line-height:1.7}
        .destination{word-break:break-all;background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:14px;color:#334155;font-size:14px}
        .ad{min-height:180px;margin:24px 0;border:1.5px dashed #c4b5fd;border-radius:22px;background:linear-gradient(135deg,#faf5ff,#fdf2f8);display:grid;place-items:center;padding:22px;color:#6d28d9}
        .ad strong{display:block;font-size:18px;margin-bottom:6px}.ad small{color:#64748b;line-height:1.6}
        .count{font-size:54px;font-weight:950;letter-spacing:-.06em;margin:10px 0}.btn{width:100%;border:0;border-radius:999px;padding:16px 22px;font:inherit;font-weight:900;color:#fff;background:linear-gradient(135deg,#7c3aed,#db2777);cursor:pointer;box-shadow:0 16px 34px rgba(219,39,119,.24)}
        .btn:disabled{opacity:.5;cursor:not-allowed}.error{color:#be123c;background:#fff1f2;border:1px solid #fecdd3;padding:12px;border-radius:14px;margin:16px 0}.links{display:flex;justify-content:center;gap:16px;flex-wrap:wrap;margin-top:20px;font-size:13px}.links a{color:#64748b}
    </style>
</head>
<body>
<main class="card">
    <div class="brand">Dinoz<span>Link</span></div>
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

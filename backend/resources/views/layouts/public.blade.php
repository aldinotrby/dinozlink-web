<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DinozLink') — DinozLink</title>
    <meta name="description" content="@yield('description', 'DinozLink adalah platform shortlink termonetisasi dengan statistik transparan, ledger saldo, dan payout manual.')">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%237c3aed'/%3E%3Cpath d='M22 42c7-14 13-20 20-20-2 8-8 14-20 20Z' fill='white'/%3E%3Ccircle cx='24' cy='24' r='5' fill='%23fbbf24'/%3E%3C/svg%3E">
    <style>
        :root{color-scheme:light;--ink:#111827;--muted:#64748b;--line:#e2e8f0;--brand:#7c3aed;--brand2:#db2777;--gold:#f59e0b;--bg:#f8fafc;--card:#fff}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,ui-sans-system,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:radial-gradient(circle at top left,#ede9fe 0,transparent 34rem),radial-gradient(circle at top right,#fce7f3 0,transparent 30rem),var(--bg)}
        a{color:inherit;text-decoration:none}.wrap{width:min(1120px,calc(100% - 32px));margin:0 auto}
        header{position:sticky;top:0;z-index:10;backdrop-filter:blur(16px);background:rgba(248,250,252,.82);border-bottom:1px solid rgba(226,232,240,.8)}
        .nav{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 0}.brand{display:flex;align-items:center;gap:10px;font-weight:900;letter-spacing:-.03em;font-size:22px}
        .logo{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--brand),var(--brand2));box-shadow:0 12px 28px rgba(124,58,237,.28)}
        .links{display:flex;align-items:center;gap:18px;color:#475569;font-size:14px;font-weight:650}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:11px 18px;font-weight:800;cursor:pointer;background:linear-gradient(135deg,var(--brand),var(--brand2));color:#fff;box-shadow:0 12px 28px rgba(219,39,119,.22)}
        .btn.secondary{background:#fff;color:var(--ink);border:1px solid var(--line);box-shadow:none}.btn:disabled{opacity:.55;cursor:not-allowed}
        .hero{padding:76px 0 52px;display:grid;grid-template-columns:1.08fr .92fr;gap:42px;align-items:center}.eyebrow{display:inline-flex;padding:7px 11px;border-radius:999px;background:#ede9fe;color:#6d28d9;font-size:12px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
        h1{font-size:clamp(42px,7vw,76px);line-height:.95;letter-spacing:-.065em;margin:18px 0}h1 span{background:linear-gradient(90deg,var(--brand),var(--brand2),var(--gold));-webkit-background-clip:text;background-clip:text;color:transparent}
        .lead{font-size:19px;line-height:1.7;color:var(--muted);max-width:680px}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:28px}
        .card{background:rgba(255,255,255,.9);border:1px solid var(--line);border-radius:28px;padding:26px;box-shadow:0 24px 70px rgba(15,23,42,.09)}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;padding:28px 0 70px}.feature h3{margin:14px 0 8px}.feature p,.muted{color:var(--muted);line-height:1.65}
        .icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:#f5f3ff;color:var(--brand);font-weight:900}
        .stat{display:flex;justify-content:space-between;gap:16px;padding:15px 0;border-bottom:1px solid var(--line)}.stat:last-child{border:0}.stat b{font-size:20px}
        .notice{border:1px solid #fde68a;background:#fffbeb;color:#92400e;border-radius:18px;padding:16px;line-height:1.6}
        .page{padding:56px 0 80px}.prose{max-width:820px}.prose h1{font-size:clamp(38px,6vw,60px)}.prose p{color:#475569;line-height:1.8;font-size:17px}
        label{display:block;font-weight:750;margin:18px 0 8px}input,select,textarea{width:100%;border:1px solid #cbd5e1;border-radius:14px;padding:13px 14px;font:inherit;background:#fff}textarea{min-height:130px;resize:vertical}
        .error{color:#be123c;font-size:14px;margin-top:6px}.success{border:1px solid #bbf7d0;background:#f0fdf4;color:#166534;border-radius:16px;padding:14px;margin-bottom:18px}
        footer{border-top:1px solid var(--line);padding:34px 0;color:var(--muted);background:rgba(255,255,255,.65)}.foot{display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap}.footlinks{display:flex;gap:16px;flex-wrap:wrap}
        @media(max-width:820px){.hero{grid-template-columns:1fr;padding-top:44px}.grid{grid-template-columns:1fr}.links a:not(.btn){display:none}}
    </style>
    @stack('head')
</head>
<body>
<header>
    <div class="wrap nav">
        <a class="brand" href="{{ route('home') }}"><span class="logo">D</span>DinozLink</a>
        <nav class="links">
            <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
            <a href="{{ route('legal', 'payment') }}">Pembayaran</a>
            <a href="{{ route('report-abuse') }}">Laporkan link</a>
            <a href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/login">Masuk</a>
            <a class="btn" href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/register">Buat akun</a>
        </nav>
    </div>
</header>
<main>@yield('content')</main>
<footer>
    <div class="wrap foot">
        <div><strong>DinozLink</strong><br>Shortlink transparan untuk publisher Indonesia.</div>
        <div class="footlinks">
            <a href="{{ route('legal', 'terms') }}">Syarat</a>
            <a href="{{ route('legal', 'privacy') }}">Privasi</a>
            <a href="{{ route('legal', 'payment') }}">Pembayaran</a>
            <a href="{{ route('legal', 'anti-fraud') }}">Anti-fraud</a>
            <a href="{{ route('report-abuse') }}">Report abuse</a>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>

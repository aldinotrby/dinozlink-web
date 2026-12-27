<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} — DinozLink</title>
    <meta name="theme-color" content="#0b2a3f">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Inter,ui-sans-system,system-ui,sans-serif;background:#f4fafc;color:#0b2a3f;overflow:hidden;position:relative}
        .bg{position:fixed;inset:0;pointer-events:none;overflow:hidden}
        .bg .band{position:absolute;left:-10%;right:-10%;height:44vh;background:#e9f6fa;transform:skewY(-4deg)}
        .bg .band.top{top:-26vh}.bg .band.bottom{bottom:-30vh;transform:skewY(3deg)}
        .bg .grid{position:absolute;inset:0;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='54' height='54'%3E%3Cpath d='M54 0H0v54' fill='none' stroke='rgba(14,143,168,0.10)' stroke-width='1'/%3E%3C/svg%3E");background-size:54px 54px;animation:grid-pan 28s linear infinite}
        @keyframes grid-pan{from{background-position:0 0}to{background-position:54px 54px}}
        .bg .blob{position:absolute;width:400px;height:400px;left:-160px;top:-180px;border-radius:50%;background:rgba(56,200,238,.16);animation:drift 22s ease-in-out infinite alternate}
        @keyframes drift{from{transform:translate(0,0)}to{transform:translate(70px,54px)}}
        .bg .ring{position:absolute;width:280px;height:280px;right:-104px;bottom:40px;border:2px solid rgba(14,143,168,.22);border-radius:50%;animation:spin 48s linear infinite}
        .bg .ring::after{content:"";position:absolute;top:-6px;left:50%;width:10px;height:10px;border-radius:50%;background:#1fb6e0;box-shadow:0 0 0 5px rgba(31,182,224,.18)}
        @keyframes spin{to{transform:rotate(360deg)}}
        main{position:relative;width:min(560px,100%);background:rgba(255,255,255,.96);border:1.5px solid rgba(14,143,168,.26);border-radius:28px;padding:34px;text-align:center;box-shadow:0 24px 60px rgba(11,42,63,.14)}
        .brand img{height:88px;width:auto;object-fit:contain;margin:0 auto}
        h1{letter-spacing:-.04em;color:#0b2a3f}
        p{color:#527488;line-height:1.7}
        a{display:inline-flex;margin-top:16px;text-decoration:none;background:#0e8fa8;color:#fff;font-weight:850;padding:12px 22px;border-radius:999px;box-shadow:0 14px 30px rgba(14,143,168,.28);transition:background .2s ease,transform .2s ease}
        a:hover{background:#0b2a3f;transform:translateY(-2px)}
        a:focus-visible{outline:3px solid rgba(31,182,224,.55);outline-offset:2px}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms !important;animation-iteration-count:1 !important;transition-duration:.01ms !important}}
    </style>
</head>
<body>
<div class="bg" aria-hidden="true"><div class="band top"></div><div class="band bottom"></div><div class="grid"></div><div class="blob"></div><div class="ring"></div></div>
<main>
    <div class="brand"><img src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="105" height="88"></div>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ route('home') }}">Kembali ke DinozLink</a>
</main>
</body>
</html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} — DinozLink</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Inter,ui-sans-system,system-ui,sans-serif;background:#f8fafc;color:#111827}
        main{width:min(560px,100%);background:#fff;border:1px solid #e2e8f0;border-radius:28px;padding:34px;text-align:center;box-shadow:0 24px 70px rgba(15,23,42,.1)}
        .brand{font-weight:950;font-size:24px}.brand span{color:#7c3aed}h1{letter-spacing:-.04em}p{color:#64748b;line-height:1.7}a{display:inline-block;margin-top:16px;color:#7c3aed;font-weight:800}
    </style>
</head>
<body>
<main>
    <div class="brand">Dinoz<span>Link</span></div>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ route('home') }}">Kembali ke DinozLink</a>
</main>
</body>
</html>

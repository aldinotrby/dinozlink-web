<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DinozLink') — DinozLink</title>
    <meta name="description" content="@yield('description', 'DinozLink adalah platform shortlink termonetisasi dengan statistik transparan, ledger saldo, dan payout manual.')">
    <meta name="theme-color" content="#0b2a3f">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    <script>document.documentElement.classList.add('js');</script>
    <style>
        :root{
            color-scheme:light;
            --navy:#0b2a3f;--navy-deep:#07202f;--navy-soft:#14425e;
            --cyan:#1fb6e0;--cyan-bright:#38c8ee;--teal:#0e8fa8;--teal-deep:#0a6e82;
            --ink:#0b2a3f;--ink-soft:#2c4f66;--muted:#527488;
            --line:rgba(14,143,168,.20);--bg:#f4fafc;--sky:#e6f4f9;--sky-soft:#eef8fb;
            --card:rgba(255,255,255,.92);--radius:24px;
            --shadow:0 24px 60px rgba(11,42,63,.14);--shadow-sm:0 10px 30px rgba(11,42,63,.10);
            --green:#15803d;--red:#be123c;
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth;overflow-x:hidden}
        body{margin:0;font-family:Inter,ui-sans-system,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:var(--bg);overflow-x:hidden;line-height:1.6}
        ::selection{background:#bfe9f5;color:var(--navy-deep)}
        a{color:inherit;text-decoration:none}
        img,svg{display:block}
        img{max-width:100%}
        .hero>*,.preview>*,.security>*,.calc>*,.grid>*,.mock-link>div{min-width:0}
        .wrap{width:min(1180px,calc(100% - 40px));margin:0 auto;position:relative;z-index:1}
        section[id]{scroll-margin-top:104px}

        /* ---------- Animated solid-color background ---------- */
        .bg-scene{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none;background:var(--bg)}
        .bg-band{position:absolute;left:-10%;right:-10%;height:46vh;background:var(--sky-soft);transform:skewY(-4deg)}
        .bg-band.top{top:-24vh}
        .bg-band.bottom{bottom:-30vh;background:#e9f6fa;transform:skewY(3deg)}
        .bg-grid{position:absolute;inset:-2px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='54' height='54'%3E%3Cpath d='M54 0H0v54' fill='none' stroke='rgba(14,143,168,0.10)' stroke-width='1'/%3E%3C/svg%3E");background-size:54px 54px;animation:grid-pan 28s linear infinite}
        @keyframes grid-pan{from{background-position:0 0,0 0}to{background-position:54px 54px,54px 54px}}
        .bg-dots{position:absolute;right:-60px;top:-60px;width:56%;height:48%;border-bottom-left-radius:50%;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Ccircle cx='3' cy='3' r='1.7' fill='rgba(14,143,168,0.28)'/%3E%3C/svg%3E");background-size:30px 30px;animation:dots-drift 24s linear infinite}
        @keyframes dots-drift{from{background-position:0 0}to{background-position:60px -30px}}
        .blob{position:absolute;border-radius:50%;will-change:transform}
        .blob-a{width:520px;height:520px;left:-190px;top:-210px;background:rgba(56,200,238,.16);animation:blob-drift-a 24s ease-in-out infinite alternate}
        .blob-b{width:440px;height:440px;right:-170px;top:-120px;background:rgba(14,143,168,.13);animation:blob-drift-b 29s ease-in-out infinite alternate}
        .blob-c{width:400px;height:400px;left:36%;bottom:-280px;background:rgba(31,182,224,.12);animation:blob-drift-c 33s ease-in-out infinite alternate}
        @keyframes blob-drift-a{from{transform:translate(0,0) scale(1)}to{transform:translate(90px,64px) scale(1.12)}}
        @keyframes blob-drift-b{from{transform:translate(0,0) scale(1.08)}to{transform:translate(-78px,92px) scale(.94)}}
        @keyframes blob-drift-c{from{transform:translate(0,0) scale(.95)}to{transform:translate(-64px,-74px) scale(1.14)}}
        .ring{position:absolute;border:2px solid rgba(14,143,168,.22);border-radius:50%;animation:ring-spin 52s linear infinite}
        .ring::after{content:"";position:absolute;top:-6px;left:50%;width:10px;height:10px;border-radius:50%;background:var(--cyan);box-shadow:0 0 0 5px rgba(31,182,224,.18)}
        .ring.teal{border-color:rgba(10,110,130,.20)}
        .ring.teal::after{background:var(--teal);box-shadow:0 0 0 5px rgba(14,143,168,.16)}
        @keyframes ring-spin{to{transform:rotate(360deg)}}
        .particle{position:absolute;border-radius:50%;background:var(--cyan);opacity:.55;animation:particle-float var(--dur,15s) ease-in-out var(--delay,0s) infinite alternate;will-change:transform}
        .particle.teal{background:var(--teal)}
        .particle.navy{background:var(--navy-soft);opacity:.35}
        @keyframes particle-float{from{transform:translate(0,0)}to{transform:translate(var(--dx,28px),var(--dy,-48px))}}
        .connector{position:absolute;overflow:visible}
        .connector path{fill:none;stroke:rgba(14,143,168,.38);stroke-width:2;stroke-linecap:round;stroke-dasharray:5 9;animation:dash-flow 3.4s linear infinite}
        .connector circle{fill:#fff;stroke:var(--teal);stroke-width:2.5}
        @keyframes dash-flow{to{stroke-dashoffset:-56}}
        .arc{position:absolute;border-radius:50%;border:26px solid rgba(56,200,238,.12);border-top-color:rgba(14,143,168,.20);border-right-color:transparent;border-bottom-color:transparent;animation:arc-sway 18s ease-in-out infinite alternate}
        @keyframes arc-sway{from{transform:rotate(-8deg)}to{transform:rotate(22deg)}}

        /* ---------- Header ---------- */
        header{position:sticky;top:0;z-index:50;backdrop-filter:blur(16px) saturate(1.4);-webkit-backdrop-filter:blur(16px) saturate(1.4);background:rgba(244,250,252,.86);border-bottom:1px solid var(--line)}
        .nav{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:10px 0}
        .brand{display:inline-flex;align-items:center;flex:none}
        .brand img{height:54px;width:auto;object-fit:contain}
        .links{display:flex;align-items:center;gap:22px;color:var(--ink-soft);font-size:14.5px;font-weight:650}
        .links a:not(.btn){position:relative;padding:4px 0}
        .links a:not(.btn)::after{content:"";position:absolute;left:0;bottom:0;height:2.5px;width:0;border-radius:2px;background:var(--cyan);transition:width .25s ease}
        .links a:not(.btn):hover{color:var(--teal-deep)}
        .links a:not(.btn):hover::after{width:100%}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:12px 22px;font-weight:800;font-size:15px;cursor:pointer;color:#fff;background:var(--teal);box-shadow:0 14px 30px rgba(14,143,168,.30);transition:transform .2s ease,background .2s ease,box-shadow .2s ease}
        .btn:hover{transform:translateY(-2px);background:var(--navy);box-shadow:0 18px 36px rgba(11,42,63,.30)}
        .btn:active{transform:translateY(0)}
        .btn.secondary{background:#fff;color:var(--navy);border:1.5px solid var(--line);box-shadow:var(--shadow-sm)}
        .btn.secondary:hover{border-color:var(--cyan);color:var(--teal-deep);background:var(--sky-soft)}
        .btn.small{padding:10px 18px;font-size:14px}
        .btn:disabled{opacity:.55;cursor:not-allowed}
        .btn:focus-visible,a:focus-visible,summary:focus-visible,input:focus-visible{outline:3px solid rgba(31,182,224,.55);outline-offset:2px}
        .nav-menu{display:none;position:relative}
        .nav-menu summary{list-style:none;cursor:pointer;width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:#fff;border:1px solid var(--line);color:var(--navy)}
        .nav-menu summary::-webkit-details-marker{display:none}
        .nav-menu .menu-panel{position:absolute;right:0;top:calc(100% + 10px);width:min(280px,calc(100vw - 40px));background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow);padding:10px;display:grid;gap:2px}
        .nav-menu .menu-panel a{padding:11px 14px;border-radius:12px;font-weight:650;color:var(--ink-soft)}
        .nav-menu .menu-panel a:hover{background:var(--sky);color:var(--teal-deep)}
        .nav-menu .menu-panel .btn{margin-top:6px;color:#fff}

        main{position:relative;z-index:1}

        /* ---------- Shared pieces ---------- */
        .eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border-radius:999px;background:#dcf2fa;color:var(--teal-deep);font-size:12px;font-weight:900;letter-spacing:.09em;text-transform:uppercase;border:1px solid rgba(14,143,168,.25)}
        .eyebrow .dot{width:7px;height:7px;border-radius:50%;background:var(--cyan);animation:pulse-dot 2.2s ease-in-out infinite}
        @keyframes pulse-dot{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.5);opacity:.6}}
        h1{font-size:clamp(42px,6.4vw,74px);line-height:1.03;letter-spacing:-.05em;margin:20px 0 18px;font-weight:900;color:var(--navy)}
        h1 .accent,h2 .accent{color:var(--teal)}
        h1 .accent-cyan{color:var(--cyan)}
        h2{font-size:clamp(30px,4.2vw,46px);line-height:1.12;letter-spacing:-.038em;margin:16px 0 12px;font-weight:900;color:var(--navy)}
        h3{letter-spacing:-.02em;color:var(--navy)}
        .lead{font-size:18.5px;line-height:1.72;color:var(--muted);max-width:680px;margin:0}
        .section{padding:76px 0 10px}
        .section-head{max-width:760px;margin-bottom:36px}
        .section-head.center{margin-left:auto;margin-right:auto;text-align:center}
        .section-head.center .lead{margin-left:auto;margin-right:auto}
        .card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:26px;box-shadow:var(--shadow-sm)}
        .muted{color:var(--muted)}
        .notice{border:1px solid #a5dcf0;background:#eef8fc;color:var(--navy-soft);border-radius:18px;padding:16px 18px;line-height:1.65;font-size:14.5px}
        .notice strong{color:var(--teal-deep)}
        .stat{display:flex;justify-content:space-between;align-items:baseline;gap:16px;padding:14px 0;border-bottom:1px solid var(--line)}
        .stat:last-of-type{border-bottom:0}
        .stat b{font-size:20px;letter-spacing:-.02em;text-align:right;color:var(--navy)}
        .icon{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;background:#dcf2fa;color:var(--teal-deep);border:1px solid rgba(14,143,168,.22)}
        .icon svg{width:24px;height:24px}
        .feature{transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}
        .feature:hover{transform:translateY(-5px);box-shadow:var(--shadow);border-color:rgba(31,182,224,.55)}
        .feature h3{margin:16px 0 8px;font-size:18px}
        .feature p{color:var(--muted);line-height:1.68;margin:0;font-size:15px}
        .grid{display:grid;gap:18px}
        .grid-2{grid-template-columns:repeat(2,1fr)}
        .grid-3{grid-template-columns:repeat(3,1fr)}
        .grid-4{grid-template-columns:repeat(4,1fr)}
        .check-list{list-style:none;margin:18px 0 0;padding:0;display:grid;gap:12px}
        .check-list li{display:flex;gap:11px;align-items:flex-start;color:var(--ink-soft);line-height:1.6}
        .check-list .tick{flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:var(--teal);color:#fff;margin-top:2px}
        .check-list .tick svg{width:12px;height:12px}
        .actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:30px}
        .micro-note{margin-top:16px;font-size:13.5px;color:var(--muted)}

        .js .reveal{opacity:0;transform:translateY(26px);transition:opacity .7s ease,transform .7s cubic-bezier(.22,.8,.32,1)}
        .js .reveal.in{opacity:1;transform:none}
        .js .reveal.d1{transition-delay:.08s}.js .reveal.d2{transition-delay:.16s}.js .reveal.d3{transition-delay:.24s}

        /* ---------- Hero ---------- */
        .hero{padding:72px 0 30px;display:grid;grid-template-columns:1.02fr .98fr;gap:52px;align-items:center}
        .hero-logo{height:86px;width:auto;object-fit:contain;margin-bottom:6px;filter:drop-shadow(0 14px 26px rgba(11,42,63,.20))}
        .hero-points{display:flex;flex-wrap:wrap;gap:10px 22px;margin-top:26px;color:var(--ink-soft);font-size:14px;font-weight:650}
        .hero-points span{display:inline-flex;align-items:center;gap:8px}
        .hero-points svg{width:17px;height:17px;color:var(--teal)}
        .mock{position:relative;background:#fff;border:1.5px solid rgba(14,143,168,.28);border-radius:28px;box-shadow:0 34px 80px rgba(11,42,63,.18);padding:22px;animation:mock-float 7s ease-in-out infinite alternate}
        @keyframes mock-float{from{transform:translateY(0)}to{transform:translateY(-10px)}}
        .mock-bar{display:flex;align-items:center;gap:8px;padding-bottom:16px;border-bottom:1px solid var(--line)}
        .mock-bar .dot{width:11px;height:11px;border-radius:50%}
        .mock-url{margin-left:8px;flex:1;background:var(--sky-soft);border:1px solid var(--line);border-radius:999px;padding:7px 14px;font-size:13px;font-weight:700;color:var(--teal-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .mock-link{display:flex;align-items:center;gap:12px;margin-top:18px;background:var(--sky-soft);border:1.5px dashed rgba(14,143,168,.45);border-radius:16px;padding:13px 16px}
        .mock-link img{height:44px;width:auto;object-fit:contain;flex:none}
        .mock-link .short{font-weight:900;letter-spacing:-.01em;color:var(--navy)}
        .mock-link .dest{display:block;font-size:12.5px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:280px}
        .mock-link .copy{margin-left:auto;flex:none;font-size:12px;font-weight:800;color:#fff;background:var(--teal);border-radius:999px;padding:7px 13px}
        .mock-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:16px}
        .mock-stat{background:var(--sky-soft);border:1px solid var(--line);border-radius:16px;padding:12px 13px}
        .mock-stat small{display:block;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
        .mock-stat b{font-size:19px;letter-spacing:-.02em;color:var(--navy)}
        .mock-stat.valid b{color:var(--green)}.mock-stat.invalid b{color:var(--red)}.mock-stat.billable b{color:var(--teal-deep)}
        .mock-chart{display:flex;align-items:flex-end;gap:7px;height:92px;margin-top:18px;padding:14px 14px 0;background:var(--sky-soft);border:1px solid var(--line);border-radius:16px}
        .mock-chart i{flex:1;border-radius:7px 7px 3px 3px;background:var(--cyan);transform-origin:bottom;animation:bar-grow 1.4s cubic-bezier(.22,.8,.32,1) both}
        .mock-chart i:nth-child(3n){background:var(--teal)}
        .mock-chart i:nth-child(5n){background:var(--navy-soft)}
        @keyframes bar-grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
        .mock-wallet{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}
        .mock-wallet .w{border-radius:16px;padding:14px 16px;border:1px solid var(--line);background:#fff}
        .mock-wallet .w.pending{background:#eef8fc;border-color:#a5dcf0}
        .mock-wallet small{display:block;font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
        .mock-wallet b{font-size:18px;letter-spacing:-.02em;color:var(--navy)}
        .mock-tag{position:absolute;right:18px;top:-15px;background:var(--navy);color:#fff;font-size:11.5px;font-weight:900;letter-spacing:.05em;text-transform:uppercase;border-radius:999px;padding:7px 13px;box-shadow:0 12px 26px rgba(11,42,63,.30)}
        .float-chip{position:absolute;display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px 14px;font-size:13px;font-weight:800;color:var(--navy);box-shadow:var(--shadow-sm);animation:particle-float 6s ease-in-out infinite alternate;z-index:2}
        .float-chip svg{width:18px;height:18px;color:var(--teal)}
        .chip-a{left:-26px;top:64px;--dx:-8px;--dy:-16px}
        .chip-b{right:-18px;bottom:56px;--dx:10px;--dy:-20px;animation-delay:1.2s}

        /* ---------- Trust strip ---------- */
        .trust{margin-top:56px;background:rgba(255,255,255,.9);border:1px solid var(--line);border-radius:26px;box-shadow:var(--shadow-sm);display:grid;grid-template-columns:repeat(4,1fr);overflow:hidden}
        .trust-item{display:flex;gap:13px;align-items:flex-start;padding:22px}
        .trust-item + .trust-item{border-left:1px solid var(--line)}
        .trust-item h3{margin:0 0 4px;font-size:15.5px}
        .trust-item p{margin:0;font-size:13.5px;color:var(--muted);line-height:1.55}
        .trust-item .icon{width:42px;height:42px;border-radius:13px;flex:none}
        .trust-item .icon svg{width:21px;height:21px}

        /* ---------- Steps ---------- */
        .step{position:relative;overflow:hidden}
        .step .num{font-size:52px;font-weight:900;letter-spacing:-.05em;line-height:1;color:#bfe3f2}
        .step h3{margin:14px 0 8px;font-size:18px}
        .step p{margin:0;color:var(--muted);line-height:1.68;font-size:15px}
        .step::after{content:"";position:absolute;right:-38px;top:-38px;width:108px;height:108px;border-radius:50%;background:rgba(56,200,238,.14)}
        .step .step-icon{position:absolute;right:20px;top:20px;color:var(--teal);opacity:.9}
        .step .step-icon svg{width:26px;height:26px}


        /* ---------- Tutorial buat link ---------- */
        .tutorial{display:grid;grid-template-columns:1.05fr .95fr;gap:48px;align-items:start}
        .tut-steps{display:grid;gap:14px;margin:0;padding:0;list-style:none;counter-reset:tut}
        .tut-step{display:flex;gap:16px;background:var(--card);border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow-sm);padding:18px 20px}
        .tut-step .n{flex:none;width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:var(--teal);color:#fff;font-weight:900;font-size:16px;box-shadow:0 10px 22px rgba(14,143,168,.35)}
        .tut-step h3{margin:2px 0 5px;font-size:16.5px}
        .tut-step p{margin:0;color:var(--muted);line-height:1.65;font-size:14.5px}
        .tut-step code{background:var(--sky-soft);border:1px solid var(--line);border-radius:7px;padding:1px 7px;font-size:13px;font-weight:700;color:var(--teal-deep)}
        .tut-phone{position:sticky;top:96px;background:#fff;border:1.5px solid rgba(14,143,168,.28);border-radius:30px;box-shadow:0 34px 80px rgba(11,42,63,.16);padding:22px}
        .tut-phone h3{margin:0 0 4px;font-size:18px}
        .tut-phone .sub{margin:0 0 16px;color:var(--muted);font-size:13.5px;line-height:1.6}
        .tut-field{margin-bottom:12px}
        .tut-field label{display:block;font-size:12px;font-weight:900;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
        .tut-input{border:1.5px solid var(--line);border-radius:14px;padding:11px 14px;font-size:14px;font-weight:650;color:var(--ink-soft);background:#fbfdff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .tut-input.filled{border-color:rgba(31,182,224,.65);color:var(--navy)}
        .tut-result{display:flex;align-items:center;gap:10px;background:#e8f7ee;border:1.5px dashed rgba(22,163,74,.5);border-radius:16px;padding:12px 14px;margin-top:16px}
        .tut-result .short{font-weight:900;color:var(--navy);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .tut-result .copy{margin-left:auto;flex:none;font-size:12px;font-weight:800;color:#fff;background:var(--green,#16a34a);border-radius:999px;padding:7px 13px}
        .tut-nav{display:grid;grid-template-columns:repeat(5,1fr);align-items:end;text-align:center;margin-top:20px;border:1px solid var(--line);border-radius:24px;padding:10px 4px 8px;background:#fbfdff;font-size:10.5px;font-weight:800;color:var(--muted)}
        .tut-nav .center{color:var(--teal-deep)}
        .tut-nav .center img{width:52px;height:52px;border-radius:50%;background:#fff;border:4px solid var(--cyan);object-fit:contain;padding:3px;margin:-30px auto 2px;display:block;box-shadow:0 14px 28px rgba(14,143,168,.35)}

        /* ---------- Dashboard preview ---------- */
        .preview{display:grid;grid-template-columns:.92fr 1.08fr;gap:48px;align-items:center}
        .preview .mock{animation:none}

        /* ---------- Calculator / pricing ---------- */
        .calc{display:grid;grid-template-columns:1.08fr .92fr;gap:22px;align-items:stretch}
        .calc label{display:block;font-weight:800;margin:0 0 10px;font-size:15px;color:var(--navy)}
        .calc .range-row{display:flex;align-items:center;gap:16px}
        .calc input[type=range]{flex:1;accent-color:var(--teal);height:6px;cursor:pointer}
        .calc input[type=number]{width:132px;border:1.5px solid rgba(14,143,168,.4);border-radius:14px;padding:12px 14px;font:inherit;font-weight:800;background:#fff;color:var(--navy)}
        .calc-presets{display:flex;flex-wrap:wrap;gap:9px;margin-top:16px}
        .calc-presets button{border:1px solid var(--line);background:#fff;border-radius:999px;padding:8px 15px;font:inherit;font-size:13.5px;font-weight:750;color:var(--ink-soft);cursor:pointer;transition:all .2s ease}
        .calc-presets button:hover,.calc-presets button.active{background:var(--teal);color:#fff;border-color:var(--teal)}
        .calc-result{margin-top:24px;background:var(--navy);color:#fff;border-radius:20px;padding:24px;position:relative;overflow:hidden}
        .calc-result::before{content:"";position:absolute;right:-56px;top:-76px;width:200px;height:200px;border-radius:50%;border:30px solid rgba(56,200,238,.22)}
        .calc-result::after{content:"";position:absolute;right:44px;bottom:-64px;width:130px;height:130px;border-radius:50%;background:rgba(14,143,168,.35)}
        .calc-result small{font-size:12px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:#9fdcf2;position:relative;z-index:1}
        .calc-result .amount{font-size:clamp(34px,4.6vw,48px);font-weight:900;letter-spacing:-.04em;line-height:1.1;margin:6px 0 4px;position:relative;z-index:1}
        .calc-result p{margin:0;color:#cfeaf4;font-size:14px;max-width:440px;position:relative;z-index:1}
        .price-card{display:flex;flex-direction:column}
        .price-card .notice{margin-top:auto}

        /* ---------- Valid vs invalid ---------- */
        .flow-card .tag{display:inline-block;font-size:11.5px;font-weight:900;letter-spacing:.07em;text-transform:uppercase;border-radius:999px;padding:6px 12px;margin-bottom:14px}
        .tag.raw{background:#e2eef5;color:var(--navy-soft)}.tag.valid{background:#dcfce7;color:#166534}.tag.billable{background:#dcf2fa;color:var(--teal-deep)}
        .flow-card h3{margin:0 0 8px;font-size:19px}
        .flow-card p{margin:0;color:var(--muted);line-height:1.68;font-size:15px}
        .invalid-box{margin-top:18px;border:1px solid #fecdd3;background:#fff5f6;border-radius:var(--radius);padding:24px 26px}
        .invalid-box h3{margin:0 0 6px;color:#9f1239}
        .invalid-box p{margin:0;color:#881337;line-height:1.65}
        .invalid-tags{display:flex;flex-wrap:wrap;gap:9px;margin-top:16px}
        .invalid-tags span{background:#fff;border:1px solid #fecdd3;color:#9f1239;border-radius:999px;padding:7px 14px;font-size:13.5px;font-weight:750}

        /* ---------- Use case / security ---------- */
        .use-card{position:relative;overflow:hidden}
        .use-card::before{content:"";position:absolute;inset:0 0 auto;height:5px;background:var(--cyan)}
        .use-card:nth-child(2)::before{background:var(--teal)}
        .use-card:nth-child(3)::before{background:var(--navy-soft)}
        .security{display:grid;grid-template-columns:.9fr 1.1fr;gap:48px;align-items:center}
        .shield-visual{position:relative;display:grid;place-items:center;min-height:340px}
        .shield-visual .halo{position:absolute;width:310px;height:310px;border-radius:50%;background:rgba(56,200,238,.16);animation:halo-pulse 5s ease-in-out infinite alternate}
        @keyframes halo-pulse{from{transform:scale(.94);opacity:.75}to{transform:scale(1.08);opacity:1}}
        .shield-visual .ring{width:292px;height:292px}
        .shield-visual img{position:relative;width:min(300px,78vw);height:auto;object-fit:contain;filter:drop-shadow(0 26px 44px rgba(11,42,63,.28));animation:mock-float 6s ease-in-out infinite alternate}

        /* ---------- FAQ ---------- */
        .faq{display:grid;gap:13px;max-width:860px;margin:0 auto}
        .faq details{background:var(--card);border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow-sm);overflow:hidden;transition:border-color .2s ease}
        .faq details[open]{border-color:rgba(31,182,224,.6)}
        .faq summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:20px 24px;font-weight:800;font-size:16.5px;color:var(--navy)}
        .faq summary::-webkit-details-marker{display:none}
        .faq summary .chev{flex:none;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#dcf2fa;color:var(--teal-deep);transition:transform .3s ease}
        .faq details[open] summary .chev{transform:rotate(180deg)}
        .faq .answer{padding:0 24px 22px;color:var(--muted);line-height:1.72}
        .faq .answer p{margin:0}

        /* ---------- Final CTA ---------- */
        .cta{position:relative;overflow:hidden;border-radius:34px;padding:64px 40px;text-align:center;color:#fff;background:var(--navy);box-shadow:0 36px 80px rgba(11,42,63,.34)}
        .cta .cta-dots{position:absolute;left:0;top:0;width:54%;height:100%;border-bottom-right-radius:50%;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Ccircle cx='3' cy='3' r='1.7' fill='rgba(56,200,238,0.34)'/%3E%3C/svg%3E");background-size:30px 30px;animation:dots-drift 22s linear infinite}
        .cta .cta-ring{position:absolute;width:340px;height:340px;border-radius:50%;border:2px solid rgba(56,200,238,.35);right:-120px;top:-170px;animation:ring-spin 46s linear infinite}
        .cta .cta-ring::after{content:"";position:absolute;top:-6px;left:50%;width:11px;height:11px;border-radius:50%;background:var(--cyan-bright)}
        .cta .cta-blob{position:absolute;width:280px;height:280px;border-radius:50%;background:rgba(14,143,168,.34);left:-110px;bottom:-160px;animation:blob-drift-a 16s ease-in-out infinite alternate}
        .cta img{position:relative;z-index:1;height:104px;width:auto;object-fit:contain;margin:0 auto 10px;filter:drop-shadow(0 18px 32px rgba(0,0,0,.35))}
        .cta h2{color:#fff;margin-top:6px;position:relative;z-index:1}
        .cta p{color:#cfeaf4;max-width:620px;margin:0 auto;line-height:1.72;position:relative;z-index:1}
        .cta .actions{justify-content:center;position:relative;z-index:1}
        .cta .btn{background:var(--cyan);color:var(--navy-deep);box-shadow:0 18px 38px rgba(31,182,224,.36)}
        .cta .btn:hover{background:#fff;color:var(--navy)}
        .cta .btn.secondary{background:transparent;color:#fff;border-color:rgba(255,255,255,.5);box-shadow:none}
        .cta .btn.secondary:hover{background:rgba(255,255,255,.12);color:#fff}

        /* ---------- Legal / forms ---------- */
        .page{padding:64px 0 90px}
        .prose{max-width:820px}
        .prose h1{font-size:clamp(38px,6vw,60px)}
        .prose p{color:var(--ink-soft);line-height:1.82;font-size:17px}
        form label{display:block;font-weight:750;margin:18px 0 8px;color:var(--navy)}
        form input:not([type=range]),form select,form textarea{width:100%;border:1.5px solid #c3d9e4;border-radius:14px;padding:13px 14px;font:inherit;background:#fff;color:var(--ink)}
        form textarea{min-height:130px;resize:vertical}
        .error{color:var(--red);font-size:14px;margin-top:6px}
        .success{border:1px solid #bbf7d0;background:#f0fdf4;color:#166534;border-radius:16px;padding:14px;margin-bottom:18px}

        /* ---------- Ad slots ---------- */
        .ad-slot{position:relative;margin:30px auto;max-width:100%;text-align:center;clear:both}
        .ad-slot-label{display:block;font-size:11px;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:8px}
        .ad-slot-code{max-width:100%;overflow:hidden;margin:0 auto}
        .ad-slot-code img,.ad-slot-code iframe,.ad-slot-code video{max-width:100%}
        .ad-slot-frame{display:block;width:100%;min-height:160px;border:0;background:#fff;margin:0 auto}
        .ad-slot-sidebar{margin:0 auto 26px}
        .ad-slot-sticky_bottom{position:fixed;left:50%;transform:translateX(-50%);bottom:0;z-index:55;width:min(760px,100%);margin:0;background:rgba(255,255,255,.97);border-top:1px solid var(--line);box-shadow:0 -14px 36px rgba(11,42,63,.18);padding:7px 14px 12px}
        .ad-slot-sticky_bottom .ad-slot-label{margin-bottom:4px}
        .ad-slot-sticky_bottom .ad-slot-frame{min-height:90px}

        /* ---------- Footer ---------- */
        footer{position:relative;z-index:1;margin-top:96px;border-top:1px solid var(--line);background:rgba(255,255,255,.88);backdrop-filter:blur(14px)}
        .foot-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:36px;padding:50px 0 40px}
        .foot-brand img{height:76px;width:auto;object-fit:contain}
        .foot-brand p{color:var(--muted);line-height:1.7;max-width:340px;margin:12px 0 0;font-size:14.5px}
        .foot-col h3{font-size:13px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-soft);margin:4px 0 16px}
        .foot-col a{display:block;padding:5px 0;color:var(--muted);font-size:14.5px;font-weight:600}
        .foot-col a:hover{color:var(--teal-deep)}
        .foot-bottom{border-top:1px solid var(--line);padding:20px 0 26px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;color:var(--muted);font-size:13.5px}
        footer.foot-compact{margin-top:0}
        .foot-mini{display:flex;align-items:center;justify-content:center;gap:8px 18px;flex-wrap:wrap;padding:16px 0 20px;color:var(--muted);font-size:13px;text-align:center}
        .foot-mini a{font-weight:700;color:var(--teal-deep)}

        @media(max-width:1020px){
            .links>a:not(.btn){display:none}
            .nav-menu{display:block}
            .hero{grid-template-columns:1fr;gap:64px;padding-top:48px}
            .preview,.security,.tutorial{grid-template-columns:1fr;gap:44px}
            .tut-phone{position:static}
            .calc{grid-template-columns:1fr}
            .grid-4{grid-template-columns:repeat(2,1fr)}
            .trust{grid-template-columns:repeat(2,1fr)}
            .trust-item:nth-child(3){border-left:0}
            .trust-item:nth-child(n+3){border-top:1px solid var(--line)}
            .foot-grid{grid-template-columns:1fr 1fr}
            .chip-a{left:6px}.chip-b{right:6px}
        }
        @media(max-width:640px){
            .wrap{width:calc(100% - 32px)}
            .links>.btn{display:none}
            .brand img{height:46px}
            .hero{padding-top:36px}
            .hero-logo{height:68px}
            .section{padding-top:56px}
            .grid-2,.grid-3,.grid-4{grid-template-columns:1fr}
            .trust{grid-template-columns:1fr}
            .trust-item + .trust-item{border-left:0;border-top:1px solid var(--line)}
            .mock-stats{grid-template-columns:repeat(2,1fr)}
            .mock-wallet{grid-template-columns:1fr}
            .float-chip{display:none}
            .calc .range-row{flex-direction:column;align-items:stretch}
            .calc input[type=number]{width:100%}
            .cta{padding:48px 24px}
            .foot-grid{grid-template-columns:1fr;gap:28px}
            .actions .btn{flex:1}
        }
        @media(prefers-reduced-motion:reduce){
            html{scroll-behavior:auto}
            *,*::before,*::after{animation-duration:.01ms !important;animation-iteration-count:1 !important;transition-duration:.01ms !important}
            .js .reveal{opacity:1;transform:none}
            .mock,.shield-visual img{animation:none}
        }
    </style>
    @stack('head')
</head>
<body>
<div class="bg-scene" aria-hidden="true">
    <div class="bg-band top"></div>
    <div class="bg-band bottom"></div>
    <div class="bg-grid"></div>
    <div class="bg-dots"></div>
    <div class="blob blob-a"></div>
    <div class="blob blob-b"></div>
    <div class="blob blob-c"></div>
    <span class="arc" style="width:420px;height:420px;right:-190px;top:64px"></span>
    <span class="arc" style="width:300px;height:300px;left:-150px;top:58%"></span>
    <span class="ring" style="width:330px;height:330px;right:-118px;top:150px"></span>
    <span class="ring teal" style="width:224px;height:224px;left:-92px;top:54%"></span>
    <svg class="connector" style="left:4%;top:118px" width="300" height="120" viewBox="0 0 300 120" aria-hidden="true">
        <path d="M8 104 C 80 20, 170 118, 292 26"/>
        <circle cx="8" cy="104" r="6"/><circle cx="292" cy="26" r="6"/>
    </svg>
    <svg class="connector" style="right:3%;top:62%" width="280" height="110" viewBox="0 0 280 110" aria-hidden="true">
        <path d="M8 22 C 90 104, 180 6, 272 84"/>
        <circle cx="8" cy="22" r="6"/><circle cx="272" cy="84" r="6"/>
    </svg>
    <span class="particle" style="width:9px;height:9px;left:7%;top:21%;--dur:13s;--dx:34px;--dy:-52px"></span>
    <span class="particle teal" style="width:7px;height:7px;left:16%;top:64%;--dur:17s;--delay:1.4s;--dx:-26px;--dy:-64px"></span>
    <span class="particle" style="width:8px;height:8px;right:9%;top:30%;--dur:15s;--delay:.7s;--dx:-38px;--dy:-46px"></span>
    <span class="particle navy" style="width:6px;height:6px;right:19%;top:72%;--dur:19s;--delay:2s;--dx:24px;--dy:-58px"></span>
    <span class="particle teal" style="width:7px;height:7px;left:44%;top:12%;--dur:16s;--delay:1s;--dx:30px;--dy:40px"></span>
    <span class="particle" style="width:6px;height:6px;left:62%;top:84%;--dur:14s;--delay:.4s;--dx:-22px;--dy:-48px"></span>
    <span class="particle navy" style="width:5px;height:5px;left:30%;top:40%;--dur:18s;--delay:.9s;--dx:20px;--dy:-38px"></span>
    <span class="particle teal" style="width:5px;height:5px;right:34%;top:16%;--dur:12s;--delay:1.8s;--dx:-18px;--dy:34px"></span>
</div>

<header>
    <div class="wrap nav">
        <a class="brand" href="{{ route('home') }}" aria-label="DinozLink — beranda">
            <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="64" height="54">
        </a>
        <nav class="links" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
            <a href="{{ route('home') }}#tutorial">Tutorial</a>
            <a href="{{ route('home') }}#fitur">Fitur</a>
            <a href="{{ route('home') }}#tarif">Tarif &amp; pembayaran</a>
            <a href="{{ route('home') }}#keamanan">Keamanan</a>
            <a href="{{ route('home') }}#faq">FAQ</a>
            <a href="{{ route('report-abuse') }}">Laporkan link</a>
            <a href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/login">Masuk</a>
            <a class="btn small" href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/register">Buat akun</a>
            <details class="nav-menu">
                <summary aria-label="Buka menu navigasi">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </summary>
                <div class="menu-panel">
                    <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
                    <a href="{{ route('home') }}#tutorial">Tutorial buat link</a>
                    <a href="{{ route('home') }}#fitur">Fitur</a>
                    <a href="{{ route('home') }}#tarif">Tarif &amp; pembayaran</a>
                    <a href="{{ route('home') }}#keamanan">Keamanan</a>
                    <a href="{{ route('home') }}#faq">FAQ</a>
                    <a href="{{ route('report-abuse') }}">Laporkan link</a>
                    <a href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/login">Masuk</a>
                    <a class="btn" href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/register">Buat akun gratis</a>
                </div>
            </details>
        </nav>
    </div>
</header>

<main>@yield('content')</main>

@if (View::hasSection('compact-footer'))
<footer class="foot-compact">
    <div class="wrap foot-mini">
        <span>© {{ date('Y') }} DinozLink</span>
        <a href="{{ route('report-abuse') }}">Laporkan link</a>
    </div>
</footer>
@else
<footer>
    <div class="wrap">
        <div class="foot-grid">
            <div class="foot-brand">
                <img src="{{ asset('images/logo-dinozlink.svg') }}" alt="Logo DinozLink" width="90" height="76">
                <p>Platform shortlink termonetisasi untuk publisher Indonesia, dengan statistik kunjungan yang terpisah jelas, ledger saldo yang dapat diaudit, dan payout manual bank/e-wallet.</p>
            </div>
            <nav class="foot-col" aria-label="Produk">
                <h3>Produk</h3>
                <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
                <a href="{{ route('home') }}#fitur">Fitur</a>
                <a href="{{ route('home') }}#kalkulator">Kalkulator estimasi</a>
                <a href="{{ route('home') }}#tarif">Tarif &amp; pembayaran</a>
                <a href="{{ route('home') }}#faq">FAQ</a>
            </nav>
            <nav class="foot-col" aria-label="Kebijakan">
                <h3>Kebijakan</h3>
                <a href="{{ route('legal', 'terms') }}">Syarat layanan</a>
                <a href="{{ route('legal', 'privacy') }}">Kebijakan privasi</a>
                <a href="{{ route('legal', 'payment') }}">Kebijakan pembayaran</a>
                <a href="{{ route('legal', 'anti-fraud') }}">Kebijakan anti-fraud</a>
            </nav>
            <nav class="foot-col" aria-label="Bantuan dan akun">
                <h3>Bantuan</h3>
                <a href="{{ route('report-abuse') }}">Laporkan link bermasalah</a>
                <a href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/login">Masuk</a>
                <a href="{{ $frontendUrl ?? config('dinozlink.frontend_url') }}/register">Buat akun</a>
            </nav>
        </div>
        <div class="foot-bottom">
            <span>© {{ date('Y') }} DinozLink. Seluruh hak cipta dilindungi.</span>
            <span>CPM yang ditampilkan adalah contoh estimasi, bukan jaminan penghasilan.</span>
        </div>
    </div>
</footer>
@endif

<script>
(function () {
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var items = document.querySelectorAll('.reveal');
    if (reduced || !('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('in'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('in');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (el) { observer.observe(el); });
})();
</script>
@stack('scripts')
</body>
</html>

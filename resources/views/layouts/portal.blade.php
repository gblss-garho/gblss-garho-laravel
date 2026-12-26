<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name')) &middot; GBLSS Garho</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0F5132">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;500;600;700&family=Noto+Nastaliq+Urdu:wght@400;500;600;700&family=Noto+Serif:wght@500;600;700&family=Baloo+2:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); font-display: swap; unicode-range: U+0000-0635, U+0637-0683, U+0685-FFFF; }
        @font-face { font-family: 'SindhiAuto'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); font-display: swap; unicode-range: U+0600-0635, U+0637-0683, U+0685-06FF, U+0750-077F, U+FB50-FDFF, U+FE70-FEFF; }
        :root { --g:#0F5132; --g2:#1B7A4D; --g3:#0a3a24; --gold:#DBB43C; --gold2:#c9a22c; --bg:#F7F5EE; --ink:#2b2b2b; --muted:#6b6b6b; --red:#9b2c2c; }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body { margin:0; background:var(--bg); color:var(--ink); font-family: 'SindhiAuto','Inter',system-ui,-apple-system,'Segoe UI',Roboto,'CustomSindhi','Noto Naskh Arabic',sans-serif; line-height:1.55; min-height:100vh; display:flex; flex-direction:column; }
        a { color: var(--g2); }
        h1, h2, h3, .brand b { font-family: 'SindhiAuto','Noto Serif',Georgia,'CustomSindhi','Noto Naskh Arabic',serif; }
        body.has-bg::before { content:""; position:fixed; inset:0; z-index:-1; background: linear-gradient(#F7F5EFF2,#F7F5EFF2), var(--bgimg) center/cover no-repeat; }
        .wrap { width:100%; max-width: 1000px; margin: 0 auto; padding: 0 16px; }

        /* Sindhi text uses CustomSindhi. Its ض and ڄ are missing or wrong, so those two letters (and only those letters) are left out of the font's unicode-range above and are drawn by Noto Naskh Arabic from the font stack. No spans, so layouts are never split. */
        input.ur, textarea.ur, select.ur { line-height:1.7; }
        /* Urdu is drawn in a real Urdu font (Nastaliq); the Sindhi font draws ے ٹ ڈ ڑ ں ہ wrongly. Added by the script at the bottom, or by hand with the ur class / lang=ur. */
        .ur, .sd.ur, .dc-ur, :lang(ur) { font-family: 'Noto Nastaliq Urdu','Noto Naskh Arabic',serif !important; line-height: 2.25; font-size: 1em; word-spacing: 1px; }
        .sd, .err, .ok { unicode-bidi: plaintext; }
        .sd, :lang(sd) { font-family: 'CustomSindhi','Noto Naskh Arabic', serif !important; font-size: 1.08em; line-height: 1.9; }
        .sd-note { color: var(--muted); }
        .highlights { display:grid; grid-template-columns:1fr; gap:10px; margin: 6px 0 18px; }
        @media (min-width:700px){ .highlights { grid-template-columns: repeat(2,1fr); } }
        .highlights div { background:#fff; border-radius:12px; padding:12px 14px; border-right:4px solid var(--gold); box-shadow:0 2px 10px rgba(0,0,0,.06); text-align:right; }

        /* header */
        .site-head { background: linear-gradient(160deg, #12613F, #0B3D26); color:#fff; position:sticky; top:0; z-index:40; box-shadow:0 6px 20px rgba(11,61,38,.25); }
        .site-head .top { display:flex; align-items:center; justify-content:space-between; gap:12px; padding: 12px 0 10px; }
        .brand { display:flex; align-items:center; gap:12px; text-decoration:none; color:#fff; min-width:0; }
        .brand img { width:52px; height:52px; border-radius:0; background:none; object-fit:contain; border:0; flex:none; padding:0; }
        .brand b { display:block; font-size: 15px; line-height:1.2; font-weight:700; }
        .brand small { display:block; opacity:.72; font-size: 11px; font-family: 'JetBrains Mono', ui-monospace, Menlo, Consolas, monospace; line-height:1.35; }
        .brand .dev { display:block; opacity:.55; font-size: 9px; letter-spacing:.5px; margin-top:2px; font-family:'JetBrains Mono', ui-monospace, monospace; }
        .head-right { display:flex; align-items:center; gap:8px; flex:none; }
        .flag { width:44px; height:44px; border-radius:50%; background:#0b3d26; border:1.5px solid rgba(201,162,39,.5); display:flex; align-items:center; justify-content:center; }
        .head-btn { display:inline-block; font: inherit; font-size:12px; font-weight:700; padding:8px 14px; border-radius:999px; background: linear-gradient(135deg,#DBB43C,#C9A227); color:#1F2A24; border:0; text-decoration:none; margin:0; box-shadow:0 3px 10px rgba(201,162,39,.4); cursor:pointer; }
        .head-btn:hover { background: linear-gradient(135deg,#DBB43C,#C9A227); transform: translateY(-1px); }
        .head-form { margin:0; }
        .ajrak { height:5px; background: linear-gradient(90deg,#C9A227,#0F5132 50%,#C9A227); }
        .nav { display:flex; gap:6px; overflow-x:auto; padding: 0 0 10px; scrollbar-width:none; }
        .nav::-webkit-scrollbar { display:none; }
        .ng-btn { flex:none; white-space:nowrap; font: inherit; font-size:14px; font-weight:600; padding:6px 14px; border-radius:999px; background:rgba(255,255,255,.10); color:#FAF6ECDD; border:1px solid rgba(255,255,255,.16); cursor:pointer; }
        .ng-btn i { font-style:normal; font-size:11px; opacity:.8; }
        .ng-btn:hover { background:rgba(255,255,255,.18); color:#fff; transform:none; }
        .ng-btn.on { background: linear-gradient(135deg,#DBB43C,#C9A227); color:#1F2A24; border-color:transparent; }
        .nav-sub { padding:0 0 10px; }
        .nav-sub .ng-links { display:flex; gap:6px; flex-wrap:wrap; }
        .nav-sub .ng-links[hidden] { display:none; }
        .nav-sub:not(:has(.ng-links:not([hidden]))) { display:none; }
        .more-grp { margin:10px 6px 2px; font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:#8B7B1E; }
        .nav a { flex:none; white-space:nowrap; text-decoration:none; color:#FAF6ECBB; font: inherit; font-size:14px; font-weight:500; padding: 6px 14px; border-radius:999px; }
        .nav a:hover { background: rgba(255,255,255,.12); color:#fff; }
        .nav a.on { background: linear-gradient(135deg,#DBB43C,#C9A227); color:#1F2A24; font-weight:600; }

        /* mobile bottom nav + More sheet (as in the old site) */
        .m-nav, .more-sheet, .more-backdrop { display:none; }
        @media (max-width:768px) {
            .site-head { position:static; }
            .site-head .top { padding:8px 0; gap:8px; }
            .brand { gap:8px; }
            .brand img { width:38px; height:38px; }
            .brand b { font-size:13px; }
            .brand small { display:none; }
            .flag { display:none; }
            .head-btn { font-size:11px; padding:6px 10px; }
            .nav, .nav-sub { display:none !important; }
            .m-nav { display:flex; position:fixed; left:10px; right:10px; bottom:10px; z-index:70; background:rgba(6,63,49,.96); backdrop-filter:blur(14px); border:1px solid rgba(217,169,26,.22); border-radius:18px; padding:6px; box-shadow:0 14px 36px rgba(0,0,0,.22); justify-content:space-around; }
            .m-nav a, .m-nav button { color:#fff; font: inherit; font-size:10px; font-weight:600; padding:7px 9px; border-radius:12px; min-width:58px; text-align:center; text-decoration:none; background:transparent; border:0; margin:0; cursor:pointer; }
            .m-nav a.on, .m-nav button.on { background:#D9A91A; color:#17231F; }
            .m-nav i { display:block; font-style:normal; font-size:17px; line-height:1; margin-bottom:2px; }
            .more-backdrop.open { display:block; position:fixed; inset:0; background:rgba(11,44,84,.45); z-index:68; }
            .more-sheet.open { display:flex; flex-direction:column; position:fixed; left:10px; right:10px; bottom:78px; z-index:69; background:#fff; border:1px solid #E3DCC7; border-radius:18px; box-shadow:0 18px 44px rgba(0,0,0,.28); max-height:65vh; overflow:hidden; }
            .more-head { display:flex; align-items:center; justify-content:space-between; padding:14px 16px; background:linear-gradient(135deg,#0F5132,#0B3D26); color:#FAF6EC; font-weight:800; font-size:14px; letter-spacing:.4px; flex-shrink:0; }
            .more-head button { background:rgba(255,255,255,.12); color:#FAF6EC; border-radius:999px; width:30px; height:30px; font-size:14px; line-height:1; padding:0; margin:0; }
            .more-list { overflow-y:auto; padding:8px; }
            .more-list a { display:flex; align-items:center; gap:12px; padding:11px 10px; border-radius:12px; font-size:13.5px; font-weight:600; color:#1F2A24; text-decoration:none; border-bottom:1px solid #F1EDE0; }
            .more-list a:last-child { border-bottom:0; }
            .more-list a.on { background:linear-gradient(135deg,#FCEFC0,#F3DFA0); color:#0B3D26; }
            .more-list .ic { width:30px; height:30px; flex:none; border-radius:9px; background:#EAF3EF; display:flex; align-items:center; justify-content:center; font-size:15px; }
            .more-list .lb { flex:1; } .more-list .ar { color:#B9AF98; font-size:16px; }
            .m-nav button:hover, .more-head button:hover { background:transparent; }
            .m-nav button.on:hover { background:#D9A91A; }
            main { padding-bottom: 86px; }
        }

        /* ---- phase B: shared old-site components (global, not mobile-only) ---- */
        .page-title h1 { background: linear-gradient(100deg,#0F5132,#1B7A4D 45%,#C9A227); -webkit-background-clip:text; background-clip:text; -webkit-text-fill-color:transparent; color:transparent; font-weight:700; }
        .page-title[data-n]:before { content:attr(data-n); flex:none; width:40px; height:40px; border-radius:50%; background:#0a3a24; color:#D9A91A; display:flex; align-items:center; justify-content:center; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:13px; font-weight:700; box-shadow:0 4px 12px rgba(10,58,36,.3); }
        .hero-lk { position:relative; overflow:hidden; text-align:center; color:#fff; border-radius:24px; margin: 22px 0 22px; padding: 34px 18px 38px; background: linear-gradient(160deg,#12613F,#0B3D26); box-shadow:0 12px 30px rgba(10,58,36,.25); }
        .hero-lk:after { content:""; position:absolute; left:0; right:0; bottom:0; height:6px; background:linear-gradient(90deg,#C9A227,#0F5132 50%,#C9A227); }
        .hero-lk .ring { width:112px; height:105px; margin:0 auto 12px; border-radius:0; border:0; background:none; padding:0; display:flex; }
        .hero-lk .ring img { width:100%; height:100%; border-radius:0; object-fit:contain; background:transparent; border:0; }
        .hero-lk h2 { font-family:'Noto Serif',Georgia,'CustomSindhi','Noto Naskh Arabic',serif; color:#fff; font-size:30px; line-height:1.3; margin:0 0 14px; font-weight:700; }
        .hero-lk .pill { display:inline-block; background:rgba(255,255,255,.14); border-radius:999px; padding:10px 22px; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:12px; letter-spacing:.14em; text-transform:uppercase; font-weight:600; }
        .hero-lk .dev { display:block; margin-top:20px; opacity:.55; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:13px; letter-spacing:.12em; }
        .lk-card { background:#fff; border:1px solid #E9E2CC; border-radius:24px; padding:26px 22px; box-shadow:0 1px 2px rgba(15,81,50,.04), 0 10px 24px -8px rgba(15,81,50,.14); margin:0 0 20px; }
        .lk-title { display:flex; align-items:center; gap:12px; margin:0 0 16px; font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-weight:700; font-size:22px; color:#0F5132; }
        .lk-title:before { content:""; width:14px; height:14px; border-radius:50%; background:#D9A91A; flex:none; }
        .lk-card input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=submit]), .lk-card select, .lk-card textarea { max-width:none; border-radius:16px; background:#F6F4EC; border:1.5px solid #E3DCC7; padding:14px 16px; }
        .lk-card label { color:#6f6a58; letter-spacing:.14em; }
        .btn-row { display:flex; gap:12px; flex-wrap:wrap; margin-top:6px; }
        .btn-row button, .btn-row .btn { padding:13px 34px; box-shadow:0 8px 20px rgba(15,81,50,.25); }
        .btn-row .ghost { background:transparent; color:#0F5132; border:1.5px solid #0F5132; box-shadow:none; }
        button, input[type=submit], .btn { background: linear-gradient(135deg,#0F5132,#0B3D26); box-shadow:0 6px 16px rgba(15,81,50,.22); }
        button:hover, .btn:hover { background: linear-gradient(135deg,#1B7A4D,#0F5132); }
        .btn.gold, button.gold { background: linear-gradient(135deg,#DBB43C,#C9A227); }
        .btn.ghost, button.ghost { background: transparent; box-shadow:none; }
        .pane { background:#fff; border:1px solid #E9E2CC; border-radius:26px; overflow:hidden; box-shadow:0 10px 26px -8px rgba(15,81,50,.16); margin:0 0 22px; }
        .pane-h { display:flex; align-items:center; gap:16px; padding:22px; color:#fff; background:linear-gradient(135deg,#0F6B47,#2d3a1a 120%); }
        .pane-h .ico { width:60px; height:60px; border-radius:18px; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:28px; flex:none; }
        .pane-h b { display:block; font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-size:24px; }
        .pane-h small { display:block; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:13px; letter-spacing:.16em; text-transform:uppercase; color:#e8d79a; margin-top:2px; }
        .pane-b { padding:22px; }
        .pane-b .tiles { margin:0; }
        .wel { display:flex; align-items:center; gap:16px; flex-wrap:wrap; justify-content:space-between; color:#fff; border-radius:26px; padding:22px; margin:0 0 22px; background:linear-gradient(135deg,#0F6B47,#063F31); box-shadow:0 12px 30px rgba(6,63,49,.28); }
        .wel .l { display:flex; align-items:center; gap:16px; min-width:0; }
        .wel .av { width:84px; height:84px; flex:none; border-radius:50%; padding:4px; background:linear-gradient(135deg,#C9A227,#9bd08a); }
        .wel .av img, .wel .av div { width:100%; height:100%; border-radius:50%; object-fit:cover; background:#fff; color:#0F5132; display:flex; align-items:center; justify-content:center; font-size:30px; }
        .wel h2 { color:#fff; margin:0; font-size:32px; line-height:1.15; }
        .wel .sub { font-family:'JetBrains Mono',ui-monospace,monospace; color:#e8d79a; font-size:14px; letter-spacing:.06em; margin-top:6px; }
        .wel .r { text-align:right; } .wel .r b { display:block; color:#D9A91A; font-size:18px; } .wel .r span { font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-size:26px; font-weight:700; }
        .tb-grid { display:grid; grid-template-columns:1fr; gap:18px; } @media (min-width:700px){ .tb-grid { grid-template-columns:repeat(3,1fr); } }
        .tb { background:#fff; border:1px solid #E9E2CC; border-radius:22px; overflow:hidden; box-shadow:0 10px 24px -8px rgba(15,81,50,.14); }
        .tb .cover { height:150px; background:#E8F1EA; display:flex; align-items:center; justify-content:center; font-size:54px; }
        .tb .cover img { width:100%; height:100%; object-fit:cover; }
        .tb .bd { padding:16px 18px 18px; } .tb .bd small { display:block; font-family:'JetBrains Mono',monospace; color:#8B7B1E; font-weight:700; font-size:13px; }
        .tb .bd b { display:block; font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-size:18px; color:#0F5132; margin:4px 0 12px; }
        .tb .open { display:block; text-align:center; background:#12513a; color:#fff; border-radius:12px; padding:12px; text-decoration:none; font-weight:700; }
        .fb-sum { display:flex; align-items:center; gap:12px; margin:8px 0 14px; font-weight:600; } .fb-sum .st { color:#D9A91A; font-size:30px; letter-spacing:4px; }
        .fb-item { background:#fff; border:1px solid #E9E2CC; border-radius:18px; padding:16px 18px; margin-bottom:12px; box-shadow:0 6px 16px -8px rgba(15,81,50,.16); }
        .fb-item .st { color:#D9A91A; } .fb-item small { color:var(--muted); }
        .tp { display:flex; align-items:center; gap:14px; background:#FDF1E1; border-radius:16px; padding:12px 14px; margin-bottom:10px; }

        @media (max-width:768px) { body .site-foot { padding-bottom: 110px; } }

        /* page */
        main { flex:1; padding-bottom: 20px; }
        .page-title { display:flex; align-items:center; gap:10px; margin: 24px 0 14px; }
        .page-title h1, main h1 { color: var(--g); font-size: 26px; margin: 22px 0 10px; }
        .page-title h1 { margin:0; }
        .page-title:after { content:""; flex:1; height:2px; background: linear-gradient(90deg, rgba(219,180,60,.55), transparent); }
        main h2 { color: var(--g); font-size: 20px; margin: 22px 0 8px; }
        main h3 { color: var(--g); font-size: 17px; margin: 18px 0 6px; }
        main p { margin: 8px 0; }

        .hero-card { background: linear-gradient(160deg, var(--g), var(--g3)); color:#fff; border-radius:18px; border-bottom:5px solid var(--gold); text-align:center; padding: 26px 16px; margin: 20px 0 18px; box-shadow:0 4px 16px rgba(0,0,0,.12); }
        .hero-card img { width:64px; height:64px; border-radius:50%; background:#fff; border:3px solid var(--gold); object-fit:cover; }
        .hero-card h2 { color:#fff; margin: 10px 0 8px; font-size: 22px; }
        .hero-card .pill { display:inline-block; background: rgba(255,255,255,.16); border-radius:999px; padding: 4px 14px; font-size:12px; letter-spacing:.08em; text-transform:uppercase; font-family: ui-monospace, Menlo, Consolas, monospace; }

        .card, .panel { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,.07); margin: 0 0 14px; }
        .narrow { max-width: 460px; margin-left:auto; margin-right:auto; }
        .card h2:first-child { margin-top:0; }

        /* dashboard tiles */
        .tiles { display:grid; grid-template-columns: 1fr; gap: 12px; margin: 10px 0 18px; }
        @media (min-width:560px) { .tiles { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width:860px) { .tiles { grid-template-columns: repeat(3, 1fr); } }
        .tile { display:block; background:#fff; border-radius:14px; padding:16px; text-decoration:none; color: var(--ink); box-shadow:0 2px 10px rgba(0,0,0,.07); border-top:4px solid var(--gold); transition: transform .12s ease, box-shadow .12s ease; }
        .tile:hover { transform: translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,.12); }
        .tile b { display:block; color: var(--g); font-size: 17px; }
        .tile span { display:block; color: var(--muted); font-size: 13px; margin-top:3px; }
        .who { color: var(--muted); font-size: 14px; margin: 0 0 6px; }

        /* forms */
        label { display:block; font-size: 12px; letter-spacing:.06em; text-transform:uppercase; color: var(--muted); font-family: ui-monospace, Menlo, Consolas, monospace; margin: 12px 0 4px; }
        label input[type=checkbox] { margin-right:6px; }
        input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=submit]), select, textarea {
            width:100%; max-width: 520px; padding: 10px 12px; border:1.5px solid #d9d4c3; border-radius:10px; background:#fff; font: inherit; color: var(--ink);
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--g2); box-shadow: 0 0 0 3px rgba(27,122,77,.15); }
        textarea { min-height: 96px; }
        button, input[type=submit], .btn { display:inline-block; background: var(--g); color:#fff; border:0; border-radius:999px; padding: 10px 22px; font: inherit; font-weight:bold; cursor:pointer; text-decoration:none; margin-top: 10px; }
        button:hover, .btn:hover { background: var(--g2); }
        button:disabled { opacity:.55; cursor:not-allowed; }
        .btn.gold, button.gold { background: var(--gold); color:#222; } .btn.gold:hover, button.gold:hover { background: var(--gold2); }
        .btn.ghost, button.ghost { background: transparent; color: var(--g); border:1.5px solid var(--g); }

        /* tables */
        table { border-collapse: collapse; width:100%; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,.06); margin: 8px 0 14px; }
        table[border] { border: 0; }
        th { background: var(--g); color:#fff; text-align:left; padding: 9px 10px; font-size:14px; }
        td { padding: 9px 10px; border-bottom:1px solid #eee; font-size:15px; }
        tr:nth-child(even) td { background:#fbf9f2; }
        .scroll { overflow-x:auto; }
        main > .wrap { overflow-x:auto; }
        main hr { border:0; border-top:1px solid #e3dfd0; margin: 18px 0; }
        main ul { padding-left: 20px; }
        main form { margin: 6px 0; }

        /* messages */
        .ok { background:#e6f4ec; color:#14532d; border:1px solid #b7dfc6; border-radius:10px; padding: 10px 14px; }
        .err { background:#fbeaea; color: var(--red); border:1px solid #efc4c4; border-radius:10px; padding: 10px 14px; }
        .ok p, .err p { margin: 2px 0; }
        video { max-width:100%; height:auto; border-radius:12px; }


        /* public pages */
        .notice-bar { display:flex; align-items:center; background:#7A1226; color:#fff; height:46px; border-radius:12px; overflow:hidden; margin: 18px 0 20px; }
        .notice-bar .lbl { flex:none; background:#5A0D1B; height:100%; display:flex; align-items:center; padding:0 12px; font-weight:700; font-size:12px; letter-spacing:1px; font-family:'JetBrains Mono', ui-monospace, monospace; }
        .notice-bar .run { flex:1; overflow:hidden; white-space:nowrap; height:100%; display:flex; align-items:center; }
        .notice-bar .run div { display:inline-block; padding-left:100%; animation: tick 40s linear infinite; font-size:14px; font-weight:600; }
        .notice-bar:hover .run div { animation-play-state: paused; }
        @keyframes tick { to { transform: translateX(-100%); } }
        .hero-card .ur { font-size:22px; opacity:.92; }
        .hero-card .motto { color: var(--gold); font-style:italic; margin: 6px 0 14px; }
        .hero-card .btn { margin: 4px; } .hero-card .btn.ghost { color: var(--gold); border-color: var(--gold); }
        .stats { display:grid; grid-template-columns: repeat(2,1fr); gap:12px; margin: 0 0 20px; }
        @media (min-width:700px){ .stats { grid-template-columns: repeat(4,1fr); } }
        .stat { background:#fff; border-radius:14px; padding:18px 10px; text-align:center; box-shadow:0 2px 10px rgba(0,0,0,.07); border-top:4px solid var(--gold); }
        .stat b { display:block; font-size:30px; color: var(--g); } .stat span { font-size:13px; color: var(--muted); }
        .bar { display:flex; align-items:center; gap:8px; margin:8px 0; } .bar i { display:block; height:12px; background: var(--g2); border-radius:6px; }
        .row { border-bottom:1px solid #eee; padding:8px 0; } .row:last-child { border:0; } .row small { color: var(--muted); } .row b { color: var(--g); }
        .grid { display:grid; grid-template-columns:1fr; gap:12px; } @media (min-width:700px){ .grid { grid-template-columns: repeat(2,1fr); } }
        .grid .card { margin:0; }
        .flex { display:flex; gap:14px; align-items:center; }
        .pic { width:72px; height:72px; border-radius:50%; object-fit:cover; background: var(--g2); color:#fff; display:flex; align-items:center; justify-content:center; font-size:26px; flex:none; border:3px solid var(--gold); }
        .photos { display:grid; grid-template-columns: repeat(2,1fr); gap:8px; } @media (min-width:700px){ .photos { grid-template-columns: repeat(4,1fr); } }
        .photos img { width:100%; height:120px; object-fit:cover; border-radius:10px; display:block; }
        .photos figcaption { font-size:13px; color: var(--muted); padding: 3px 2px; } .photos figure { margin:0; }
        .stars { display:flex; flex-direction:row-reverse; justify-content:flex-end; gap:4px; }
        .stars input { position:absolute; opacity:0; width:0; height:0; }
        .stars label { font-size:34px; line-height:1; color:#d9d4c3; cursor:pointer; margin:0; text-transform:none; letter-spacing:0; font-family:inherit; }
        .stars input:checked ~ label, .stars label:hover, .stars label:hover ~ label { color: var(--gold); }
        .stars input:focus-visible + label { outline:2px solid var(--g2); }

        .site-foot div { line-height:1.7; } .site-foot .ft-dev { margin-top:6px; } .site-foot .ft-dev b { color:var(--gold); } .site-foot .ft-sm { margin-top:6px; font-size:12px; opacity:.8; }
        .site-foot { background: var(--g3); color:#cfd8d2; text-align:center; padding: 18px 12px; font-size: 13px; font-family: ui-monospace, Menlo, Consolas, monospace; border-top: 4px solid var(--gold); }

        /* ---- left sidebar (admin/teacher). Desktop: fixed. Phone/tablet: slide-in drawer. ---- */
        .sb, .sb-back, .sb-burger { display:none; }
        body.has-sb .nav, body.has-sb .nav-sub { display:none !important; }
        .sb { position:fixed; left:0; top:0; bottom:0; width:250px; z-index:85; flex-direction:column; background:linear-gradient(180deg,#0F5132,#0a3a24); color:#fff; box-shadow:4px 0 22px rgba(0,0,0,.25); transform:translateX(-102%); transition:transform .22s ease; }
        .sb.open { display:flex; transform:none; }
        body.has-sb .sb { display:flex; }
        .sb-back.open { display:block; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:84; }
        .sb-head { display:flex; align-items:center; gap:10px; padding:14px 14px 12px; border-bottom:1px solid rgba(255,255,255,.14); flex:none; }
        .sb-head img { width:40px; height:40px; border-radius:10px; background:#fff; object-fit:contain; padding:2px; }
        .sb-head b { display:block; font-size:14px; line-height:1.2; } .sb-head small { color:#DBB43C; font-size:11.5px; }
        .sb-x { margin-left:auto; background:rgba(255,255,255,.12); color:#fff; border:0; border-radius:999px; width:30px; height:30px; font-size:14px; cursor:pointer; padding:0; }
        .sb-list { flex:1; overflow-y:auto; padding:10px 10px 18px; }
        .sb a.sb-i, .sb summary { display:flex; align-items:center; gap:10px; padding:9px 12px; margin:2px 0; border-radius:10px; font-size:14px; font-weight:600; color:#E6F2EC; text-decoration:none; cursor:pointer; list-style:none; }
        .sb summary::-webkit-details-marker { display:none; }
        .sb a.sb-i:hover, .sb summary:hover { background:rgba(255,255,255,.10); color:#fff; }
        .sb .ic { width:22px; text-align:center; flex:none; font-size:15px; }
        .sb summary .ch { margin-left:auto; opacity:.65; font-size:11px; transition:transform .15s; }
        .sb details[open] > summary .ch { transform:rotate(180deg); }
        .sb details.has-on > summary { color:#DBB43C; }
        .sb .sub { margin:0 0 6px 18px; padding-left:8px; border-left:1px solid rgba(255,255,255,.16); }
        .sb .sub a.sb-i { font-size:13.5px; font-weight:500; padding:7px 10px; }
        .sb a.sb-i.on { background:#DBB43C; color:#0a3a24; font-weight:700; box-shadow:0 2px 8px rgba(0,0,0,.3); }
        body.sb-open #pwa-install, body.sb-open #pwa-help, body.sb-open #pwa-ios { display:none !important; }
        body.more-open #pwa-install, body.more-open #pwa-help, body.more-open #pwa-ios { display:none !important; }
        .sb-burger { width:38px; height:38px; border-radius:10px; border:1px solid rgba(255,255,255,.25); background:rgba(255,255,255,.12); color:#fff; font-size:20px; line-height:1; cursor:pointer; padding:0; margin:0 8px 0 0; }
        @media (min-width:1024px) {
            body.has-sb { padding-left:250px; }
            body.has-sb .sb { transform:none; }
            body.has-sb .sb-x { display:none; }
        }
        @media (min-width:769px) and (max-width:1023px) { body.has-sb .sb-burger { display:inline-block; } }
    </style>
<style>
body.pub-sb .nav, body.pub-sb .nav-sub { display:none !important; }
body.pub-sb .sb-burger { display:inline-block; }
@media (max-width:768px) { body.pub-sb .sb-burger { display:none; } }
</style>
<style>
@media (max-width:768px) {
  .site-head .top { flex-wrap:wrap !important; justify-content:center !important; gap:10px !important; padding:10px 0 12px !important; }
  .site-head .brand { flex:1 1 100% !important; min-width:0; }
  .site-head .brand span { flex:1; min-width:0; }
  .site-head .brand b { font-size:22px !important; line-height:1.25 !important; }
  .site-head .head-right { flex:1 1 100% !important; justify-content:flex-end !important; gap:8px !important; }
  .site-head .head-right #pwa-install, .site-head .head-right .head-btn { min-height:0 !important; height:auto !important; font-size:12px !important; line-height:1.2 !important; padding:6px 12px !important; border-radius:999px !important; }
}
</style>
    <link rel="stylesheet" href="{{ asset('css/premium.css') }}?v={{ @filemtime(public_path('css/premium.css')) }}">
</head>
@php $info = \Illuminate\Support\Facades\DB::table('school_info')->first(); @endphp
<body class="{{ in_array(auth()->user()->role ?? null, ['admin', 'teacher'], true) ? 'has-sb ' : 'pub-sb ' }}{{ !empty($info->school_photo_url) ? 'has-bg' : '' }}{{ (($festive ?? null) === 'sindhi') ? ' sc-theme' : '' }}"@if (!empty($info->school_photo_url)) style="--bgimg:url('{{ $info->school_photo_url }}')"@endif>
@php
    $u = auth()->user();
    $role = $u->role ?? null;
    $info = \Illuminate\Support\Facades\DB::table('school_info')->first();
    $schoolName = $info->name ?? 'Government Boys Lower Secondary School Garho';
    // Put the school logo at public/images/logo.png to use it here; otherwise the emblem is shown.
    $logo = file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg'));
    $nav = [];
    if ($role === 'teacher') {
        $nav = [
            ['Dashboard', route('teacher.dashboard', [], false), 'teacher/dashboard*'],
            ['Marks Entry', route('results.index', [], false), 'marks-entry*'],
            ['My Results', route('results.mine', [], false), 'marks-entry/my-results*'],
            ['Class Gazette', route('results.gazette', [], false), 'marks-entry/gazette*'],
            ['Auto Paper', route('papers.index', [], false), 'papers*'],
            ['Daily Attendance', route('teacher.daily-attendance', [], false), 'teacher/daily-attendance*'],
            ['Attendance', route('teacher.attendance.index', [], false), 'teacher/attendance*'],
            ['Face Registration', route('teacher.face.enroll', [], false), 'teacher/face*'],
            ['QR Attendance', route('teacher.qr.scan', [], false), 'teacher/qr*'],
            ['Absentees', route('teacher.absentees', [], false), 'teacher/absentees*'],
            ['Students Record', route('teacher.class-attendance', [], false), 'teacher/class-attendance*'],
            ['Book Bank', route('teacher.bookbank.index', [], false), 'teacher/bookbank*'],
            ['Homework', route('teacher.homework.index', [], false), 'teacher/homework*'],
            ['Lesson Plans', route('teacher.lessonplans.index', [], false), 'teacher/lesson-plans*'],
            ['Leave', route('teacher.leave.index', [], false), 'teacher/leave*'],
            ['Student Leave', route('teacher.student-leave.index', [], false), 'teacher/student-leave*'],
            ['Time Table', route('teacher.timetable', [], false), 'teacher/timetable*'],
            ['Office Register', route('teacher.register.index', [], false), 'teacher/register*'],
            ['Notices', route('public.notices', [], false), 'notices*'],
            ['Date Sheet', route('public.datesheet', [], false), 'date-sheet*'],
            ['Syllabus', route('public.syllabus', [], false), 'syllabus*'],
            ['Downloads', route('downloads.index', [], false), 'downloads*'],
            ['ID Card', route('public.id-cards', [], false), 'id-cards*'],
            ['Staff ID Card', route('public.id-cards.staff', [], false), 'id-cards/staff*'],
            ['Admit Card', route('public.admit-card', [], false), 'admit-card*'],
            ['Dictionary', route('public.dictionary', [], false), 'dictionary*'],
            ['E-Library', route('public.elibrary', [], false), 'e-library*'],
            ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*'],
            ['Library Manage', route('elibrary.manage', [], false), 'e-library/manage*'],
        ];
    } elseif ($role === 'admin') {
        $nav = [
            ['Dashboard', route('admin.dashboard', [], false), 'admin/dashboard*'],
            ['Students', route('admin.students.index', [], false), 'admin/students*'],
            ['Teachers', route('admin.teachers.index', [], false), 'admin/teachers*'],
            ['Results', route('admin.results.index', [], false), 'admin/results*'],
            ['ID Cards', route('admin.id-cards.index', [], false), 'admin/id-cards*'],
            ['Admit Cards', route('admin.admit-cards.index', [], false), 'admin/admit-cards*'],
            ['GR Register', route('admin.gr-register', [], false), 'admin/gr-register*'],
            ['Notices', route('admin.content.index', [], false), 'admin/content*'],
            ['Leaving Certs', route('admin.leaving-certificates.index', [], false), 'admin/leaving-certificates*'],
            ['Progress Report', route('admin.progress-report', [], false), 'admin/progress-report*'],
            ['Lesson Plans', route('admin.lessonplans.index', [], false), 'admin/lesson-plans*'],
            ['Promotions', route('admin.promotions.history', [], false), 'admin/promotions*'],
            ['Book Bank', route('admin.bookbank.index', [], false), 'admin/bookbank*'],
            ['Downloads', route('downloads.index', [], false), 'downloads*'],
            ['Teacher Leave', route('admin.leave.index', [], false), 'admin/leave*'],
            ['Leave Balance', route('admin.leave-balance', [], false), 'admin/leave-balance*'],
            ['Student Leave', route('admin.student-leave.index', [], false), 'admin/student-leave*'],
            ['Gallery', route('admin.media.index', [], false), 'admin/media*'],
            ['Contact Msgs', route('admin.contact.index', [], false), 'admin/contact*'],
            ['Complaints', route('admin.complaints.index', [], false), 'admin/complaints*'],
            ['Date Sheet', route('admin.datesheets.index', [], false), 'admin/date-sheets*'],
            ['Dictionary', route('admin.dictionary.index', [], false), 'admin/dictionary*'],
            ['Syllabus', route('admin.syllabus.index', [], false), 'admin/syllabus*'],
            ['Awards', route('admin.awards', [], false), 'admin/awards*'],
            ['Appreciation', route('admin.certificates.index', [], false), 'admin/certificates*'],
            ['Monthly Report', route('admin.monthly-report', [], false), 'admin/monthly-report*'],
            ['Staff Report', route('admin.staff-report', [], false), 'admin/staff-report*'],
            ['Relief Roster', route('admin.relief', [], false), 'admin/relief*'],
            ['Data Extractor', route('admin.extractor', [], false), 'admin/extractor*'],
            ['Gender Check', route('admin.gender', [], false), 'admin/gender-check*'],
            ['Asset Register', route('admin.assets.index', [], false), 'admin/assets*'],
            ['Office Register', route('admin.register.index', [], false), 'admin/register*'],
            ['E-Library', route('public.elibrary', [], false), 'e-library*'],
            ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*'],
            ['Library Manage', route('elibrary.manage', [], false), 'e-library/manage*'],
            ['Security', route('admin.security.index', [], false), 'admin/security*'],
            ['Activity', route('admin.activity.index', [], false), 'admin/activity*'],
            ['Backups', route('admin.backups', [], false), 'admin/backups*'],
            ['Settings', route('admin.settings.edit', [], false), 'admin/settings*'],
        ];
    } else {
        $nav = [
            ['Home', route('home', [], false), '/'],
            ['Parents Corner', route('public.lookup', [], false), 'parent-lookup*'],
            ['Staff', route('public.staff', [], false), 'staff*'],
            ['Results', route('public.results', [], false), 'results*'],
            ['Toppers', route('public.toppers', [], false), 'toppers*'],
            ['ID Card', route('public.id-cards', [], false), 'id-cards*'],
            ['Admit Card', route('public.admit-card', [], false), 'admit-card*'],
            ['Leaving Cert.', route('public.leaving-certificate', [], false), 'leaving-certificate*'],
            ['Alumni', route('public.alumni', [], false), 'alumni*'],
            ['E-Library', route('public.elibrary', [], false), 'e-library*'],
            ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*'],
            ['Dictionary', route('public.dictionary', [], false), 'dictionary*'],
            ['Gallery', route('public.gallery', [], false), 'gallery*'],
            ['Textbooks', route('public.textbooks', [], false), 'textbooks*'],
            ['Notices', route('public.notices', [], false), 'notices*'],
            ['Calendar', route('public.calendar', [], false), 'calendar*'],
            ['Date Sheet', route('public.datesheet', [], false), 'date-sheet*'],
            ['Syllabus', route('public.syllabus', [], false), 'syllabus*'],
            ['Downloads', route('downloads.index', [], false), 'downloads*'],
            ['About', route('public.about', [], false), 'about*'],
            ['Contact Us', route('public.contact', [], false), 'contact*'],
            ['Feedback', route('public.feedback', [], false), 'feedback*'],
            ['Complaints', route('public.complaints', [], false), 'complaints*'],
        ];
    }
    // Signed-in staff see only their own tabs (plus one link back to the public website).
    if (in_array($role, ['admin', 'teacher'], true)) {
        $nav[] = ['|', null, '__sep__'];
        $nav[] = ['Website', route('home', [], false), '/'];
    }
@endphp
@php
    $dash = $role === 'teacher' ? route('teacher.dashboard', [], false) : ($role === 'admin' ? route('admin.dashboard', [], false) : route('login', [], false));
    $pub = [
        ['Staff', route('public.staff', [], false), 'staff*', '🧑‍🏫'],
        ['Results', route('public.results', [], false), 'results*', '📊'],
        ['Toppers', route('public.toppers', [], false), 'toppers*', '🏆'],
        ['ID Card', route('public.id-cards', [], false), 'id-cards*', '🪪'],
        ['Admit Card', route('public.admit-card', [], false), 'admit-card*', '🎫'],
        ['Leaving Certificate', route('public.leaving-certificate', [], false), 'leaving-certificate*', '📜'],
        ['Alumni', route('public.alumni', [], false), 'alumni*', '🎓'],
        ['E-Library', route('public.elibrary', [], false), 'e-library*', '📚'],
        ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*', '🧸'],
        ['Dictionary', route('public.dictionary', [], false), 'dictionary*', '📖'],
        ['Gallery', route('public.gallery', [], false), 'gallery*', '🖼️'],
        ['Text Books', route('public.textbooks', [], false), 'textbooks*', '📚'],
        ['Notices', route('public.notices', [], false), 'notices*', '📢'],
        ['Calendar', route('public.calendar', [], false), 'calendar*', '📅'],
        ['Date Sheet', route('public.datesheet', [], false), 'date-sheet*', '🗓️'],
        ['Syllabus', route('public.syllabus', [], false), 'syllabus*', '📚'],
        ['About', route('public.about', [], false), 'about*', 'ℹ️'],
        ['Contact Us', route('public.contact', [], false), 'contact*', '📞'],
        ['Feedback', route('public.feedback', [], false), 'feedback*', '📝'],
        ['Complaints', route('public.complaints', [], false), 'complaints*', '📣'],
    ];
    if ($role === 'admin') {
        $bottom = [
            ['Home', route('home', [], false), '/', '⌂'],
            ['Dashboard', $dash, 'admin/dashboard*', '▦'],
            ['Students', route('admin.students.index', [], false), 'admin/students*', '👥'],
            ['Results', route('admin.results.index', [], false), 'admin/results*', '🏆'],
        ];
        $more = [
            ['GR Register', route('admin.gr-register', [], false), 'admin/gr-register*', '📒'],
            ['Teachers', route('admin.teachers.index', [], false), 'admin/teachers*', '🧑‍🏫'],
            ['ID Cards', route('admin.id-cards.index', [], false), 'admin/id-cards*', '🪪'],
            ['Staff ID Cards', route('admin.staff-id-cards.index', [], false), 'admin/staff-id-cards*', '🪪'],
            ['Admit Cards', route('admin.admit-cards.index', [], false), 'admin/admit-cards*', '🎫'],
            ['Results History', route('admin.results.history', [], false), 'admin/results-history*', '📊'],
            ['Result Analytics', route('admin.results.analytics', [], false), 'admin/result-analytics*', '📈'],
            ['Notices & Calendar', route('admin.content.index', [], false), 'admin/content*', '📅'],
            ['Leaving Certificates', route('admin.leaving-certificates.index', [], false), 'admin/leaving-certificates*', '📄'],
            ['Promotions', route('admin.promotions.history', [], false), 'admin/promotions*', '🎓'],
            ['Book Bank', route('admin.bookbank.index', [], false), 'admin/bookbank*', '📖'],
            ['Downloads', route('downloads.index', [], false), 'downloads*', '⬇️'],
            ['Teacher Leave', route('admin.leave.index', [], false), 'admin/leave*', '🏖️'],
            ['Leave Balance', route('admin.leave-balance', [], false), 'admin/leave-balance*', '🧮'],
            ['Student Leave', route('admin.student-leave.index', [], false), 'admin/student-leave*', '📝'],
            ['Gallery & Textbooks', route('admin.media.index', [], false), 'admin/media*', '🖼️'],
            ['School Settings', route('admin.settings.edit', [], false), 'admin/settings*', '⚙️'],
            ['Contact Messages', route('admin.contact.index', [], false), 'admin/contact*', '📞'],
            ['Complaints', route('admin.complaints.index', [], false), 'admin/complaints*', '📣'],
            ['Date Sheet', route('admin.datesheets.index', [], false), 'admin/date-sheets*', '🗓️'],
            ['Dictionary', route('admin.dictionary.index', [], false), 'admin/dictionary*', '📖'],
            ['Syllabus', route('admin.syllabus.index', [], false), 'admin/syllabus*', '📚'],
            ['Month Awards', route('admin.awards', [], false), 'admin/awards*', '🏅'],
            ['Appreciation', route('admin.certificates.index', [], false), 'admin/certificates*', '🎖️'],
            ['Monthly Report', route('admin.monthly-report', [], false), 'admin/monthly-report*', '🗓️'],
            ['Staff Report', route('admin.staff-report', [], false), 'admin/staff-report*', '🧑‍🏫'],
            ['Relief Roster', route('admin.relief', [], false), 'admin/relief*', '🔄'],
            ['Data Extractor', route('admin.extractor', [], false), 'admin/extractor*', '📤'],
            ['Gender Check', route('admin.gender', [], false), 'admin/gender-check*', '⚥'],
            ['Asset Register', route('admin.assets.index', [], false), 'admin/assets*', '🗃️'],
            ['Office Register', route('admin.register.index', [], false), 'admin/register*', '📮'],
            ['E-Library', route('public.elibrary', [], false), 'e-library*', '📚'],
            ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*', '🧸'],
            ['Library Manage', route('elibrary.manage', [], false), 'e-library/manage*', '🎬'],
            ['Security Logs', route('admin.security.index', [], false), 'admin/security*', '🔐'],
            ['Activity Log', route('admin.activity.index', [], false), 'admin/activity*', '🕵️'],
            ['Backups', route('admin.backups', [], false), 'admin/backups*', '💾'],
        ];
    } else {
        if ($role === 'teacher') {
            $bottom = [
                ['Home', route('home', [], false), '/', '⌂'],
                ['Dashboard', $dash, 'teacher/dashboard*', '▦'],
                ['Attendance', route('teacher.attendance.index', [], false), 'teacher/attendance*', '⏱'],
                ['Homework', route('teacher.homework.index', [], false), 'teacher/homework*', '▤'],
            ];
        } else {
            // Visitors / parents: only public tabs (no staff-only shortcuts).
            $bottom = [
                ['Home', route('home', [], false), '/', '⌂'],
                ['Parents', route('public.lookup', [], false), 'parent-lookup*', '♧'],
                ['Results', route('public.results', [], false), 'results*', '🏆'],
                ['Notices', route('public.notices', [], false), 'notices*', '📢'],
            ];
        }
        $more = [];
        if ($role === 'teacher') {
            $more = [
                ['Attendance', route('teacher.attendance.index', [], false), 'teacher/attendance*', '⏱️'],
                ['Face Registration', route('teacher.face.enroll', [], false), 'teacher/face*', '🔒'],
                ['QR Attendance', route('teacher.qr.scan', [], false), 'teacher/qr*', '📷'],
                ['Lesson Plans', route('teacher.lessonplans.index', [], false), 'teacher/lesson-plans*', '📘'],
                ['Marks Entry', route('results.index', [], false), 'marks-entry*', '✍️'],
                ['My Results', route('results.mine', [], false), 'marks-entry/my-results*', '🖨️'],
                ['Class Gazette', route('results.gazette', [], false), 'marks-entry/gazette*', '🏆'],
                ['Auto Paper', route('papers.index', [], false), 'papers*', '📄'],
                ['Daily Attendance', route('teacher.daily-attendance', [], false), 'teacher/daily-attendance*', '✅'],
                ['Dictionary', route('public.dictionary', [], false), 'dictionary*', '🔤'],
                ['Absentees', route('teacher.absentees', [], false), 'teacher/absentees*', '📋'],
                ['Students Record', route('teacher.class-attendance', [], false), 'teacher/class-attendance*', '📊'],
                ['Book Bank', route('teacher.bookbank.index', [], false), 'teacher/bookbank*', '📖'],
                ['Downloads', route('downloads.index', [], false), 'downloads*', '⬇️'],
                ['Leave', route('teacher.leave.index', [], false), 'teacher/leave*', '🏖️'],
                ['Student Leave', route('teacher.student-leave.index', [], false), 'teacher/student-leave*', '📝'],
                ['Time Table', route('teacher.timetable', [], false), 'teacher/timetable*', '🕒'],
                ['Office Register', route('teacher.register.index', [], false), 'teacher/register*', '📮'],
                ['Notices', route('public.notices', [], false), 'notices*', '📢'],
                ['Date Sheet', route('public.datesheet', [], false), 'date-sheet*', '🗓️'],
                ['Syllabus', route('public.syllabus', [], false), 'syllabus*', '📚'],
                ['ID Card', route('public.id-cards', [], false), 'id-cards*', '🪪'],
                ['Staff ID Card', route('public.id-cards.staff', [], false), 'id-cards/staff*', '🪪'],
                ['Admit Card', route('public.admit-card', [], false), 'admit-card*', '🎫'],
                ['E-Library', route('public.elibrary', [], false), 'e-library*', '📚'],
                ['Kids Corner', route('public.kids-corner', [], false), 'kids-corner*', '🧸'],
                ['Library Manage', route('elibrary.manage', [], false), 'e-library/manage*', '🎬'],
                ];
        }
    }
    if (! in_array($role, ['admin', 'teacher'], true)) { $more = array_merge($more, $pub); }
    if (! $u) { $more[] = ['Staff Login', route('login', [], false), 'login', '🔑']; }
    $moreActive = collect($more)->contains(fn ($m) => request()->is($m[2]));
    // Sindhi labels for visitors and parents. Display only: the English names stay the keys for grouping and icons. Staff menus are unchanged.
    $sdMap = [
        'Home' => 'مکيه صفحو', 'Parents' => 'والدين', 'Parents Corner' => 'والدين ڪارنر', 'Results' => 'نتيجا', 'Notices' => 'نوٽيس', 'More' => 'وڌيڪ',
        'Staff' => 'اسٽاف', 'Toppers' => 'ٽاپرز', 'ID Card' => 'ID ڪارڊ', 'Admit Card' => 'ايڊمٽ ڪارڊ', 'Leaving Cert.' => 'ليونگ سرٽيفڪيٽ', 'Leaving Certificate' => 'ليونگ سرٽيفڪيٽ',
        'Alumni' => 'اڳوڻا شاگرد', 'E-Library' => 'اي لائبريري', 'Kids Corner' => 'ٻارن جو ڪارنر', 'Dictionary' => 'ڊڪشنري', 'Gallery' => 'گيلري',
        'Textbooks' => 'درسي ڪتاب', 'Text Books' => 'درسي ڪتاب', 'Calendar' => 'ڪئلينڊر', 'Date Sheet' => 'ڊيٽ شيٽ', 'Syllabus' => 'نصاب', 'Downloads' => 'ڊائونلوڊ',
        'About' => 'اسڪول بابت', 'Contact Us' => 'رابطو', 'Feedback' => 'راءِ ۽ صلاح', 'Complaints' => 'شڪايتون', 'Staff Login' => 'اسٽاف لاگ اِن',
        'Cards' => 'ڪارڊ', 'Learning' => 'سکيا', 'School' => 'اسڪول', 'Contact' => 'رابطو', 'Parents & Visitors' => 'والدين ۽ مهمان',
    ];
    $tr = fn ($t) => in_array($role, ['admin', 'teacher'], true) ? $t : ($sdMap[$t] ?? $t);
@endphp
<header class="site-head">
    <div class="wrap">
        <div class="top">
            <a class="brand" href="{{ route('home', [], false) }}">
                <img src="{{ $logo }}" alt="">
                <span>
                    <b>{{ $schoolName }}</b>
                    <small>Town Committee Garho, Taluka Ghorabari, District Thatta</small>
                    <small class="dev">Designed &amp; Developed by Sir Waris Ghafoor</small>
                </span>
            </a>
            <div class="head-right">
                <button type="button" class="sb-burger" id="sbBurger" aria-label="Menu">&#9776;</button>
                <span class="flag" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24"><path d="M15.5 4.2a8 8 0 1 0 0 15.6A9.2 9.2 0 0 1 15.5 4.2z" fill="#F7F5EE"/><path d="M18.2 8.6l.7 1.6 1.7.2-1.3 1.2.4 1.7-1.5-.9-1.5.9.4-1.7-1.3-1.2 1.7-.2z" fill="#F7F5EE"/></svg></span>
                @auth
                    <form class="head-form" method="POST" action="{{ route('logout', [], false) }}">
                        @csrf
                        <button type="submit" class="head-btn">&#10003; Staff &mdash; Logout</button>
                    </form>
                @else
                    <a class="head-btn" href="{{ route('login', [], false) }}">{{ $tr('Staff Login') }}</a>
                @endauth
            </div>
        </div>
        @php
            // Tabs are grouped (one chip per group) so the bar stays short. Links and routes are the same as before; only the arrangement changes.
            $groupMaps = [
                'admin' => [
                    'Students' => ['Students', 'GR Register', 'Promotions', 'Progress Report', 'Leaving Certs', 'Leaving Certificates', 'Gender Check'],
                    'Staff' => ['Teachers', 'Lesson Plans', 'Teacher Leave', 'Leave Balance', 'Student Leave', 'Appreciation', 'Monthly Report', 'Staff Report', 'Relief Roster', 'Data Extractor'],
                    'Exams' => ['Results', 'Results History', 'Result Analytics', 'Date Sheet', 'Syllabus', 'Awards', 'Month Awards', 'ID Cards', 'Staff ID Cards', 'Admit Cards'],
                    'Content' => ['Notices', 'Notices & Calendar', 'Gallery', 'Gallery & Textbooks', 'Downloads', 'Book Bank'],
                    'Library' => ['Dictionary', 'E-Library', 'Kids Corner', 'Library Manage'],
                    'Inbox' => ['Contact Msgs', 'Contact Messages', 'Complaints', 'Office Register'],
                    'System' => ['Security', 'Security Logs', 'Activity', 'Activity Log', 'Backups', 'Settings', 'School Settings', 'Asset Register'],
                ],
                'teacher' => [
                    'Attendance' => ['Attendance', 'Face Registration', 'QR Attendance', 'Daily Attendance', 'Absentees', 'Students Record'],
                    'Exams' => ['Marks Entry', 'Class Gazette', 'Auto Paper', 'Date Sheet', 'Syllabus'],
                    'Class' => ['Homework', 'Lesson Plans', 'Time Table', 'Book Bank', 'Student Leave', 'Leave'],
                    'Library' => ['E-Library', 'Kids Corner', 'Dictionary', 'Library Manage'],
                    'Cards' => ['ID Card', 'Staff ID Card', 'Admit Card'],
                    'Info' => ['Notices', 'Downloads', 'Office Register'],
                ],
                'public' => [
                    'Results' => ['Results', 'Toppers'],
                    'Cards' => ['ID Card', 'Admit Card', 'Leaving Cert.', 'Leaving Certificate'],
                    'Learning' => ['E-Library', 'Kids Corner', 'Dictionary', 'Textbooks', 'Text Books', 'Syllabus'],
                    'Notices' => ['Notices', 'Calendar', 'Date Sheet', 'Downloads'],
                    'School' => ['Staff', 'Gallery', 'Alumni', 'About'],
                    'Contact' => ['Contact Us', 'Feedback', 'Complaints'],
                ],
            ];
            $gm = $groupMaps[in_array($role, ['admin', 'teacher'], true) ? $role : 'public'];
            $groupOf = [];
            foreach ($gm as $gName => $labels) { foreach ($labels as $l) { $groupOf[$l] = $gName; } }
            // desktop bar: ungrouped tabs stay in place, each group is one chip at the spot of its first tab
            $navTop = []; $navGroups = [];
            foreach ($nav as $item) {
                $g = $groupOf[$item[0]] ?? null;
                if ($item[1] === null) { continue; }
                if ($g === null) { $navTop[] = ['link', $item]; continue; }
                if (! isset($navGroups[$g])) { $navGroups[$g] = []; $navTop[] = ['group', $g]; }
                $navGroups[$g][] = $item;
            }
            // chips and links follow the order in the map above, not the order the tabs happen to be listed in
            $order = array_keys($gm); sort($order, SORT_NATURAL | SORT_FLAG_CASE);
            $navGroups = array_replace(array_intersect_key(array_flip($order), $navGroups), $navGroups);
            $slots = array_values(array_filter(array_keys($navTop), fn ($i) => $navTop[$i][0] === 'group'));
            foreach (array_keys($navGroups) as $k => $gName) { $navTop[$slots[$k]] = ['group', $gName]; }
            foreach ($navGroups as $gName => $its) { usort($its, fn ($a, $b) => strcasecmp($a[0], $b[0])); $navGroups[$gName] = $its; }
            $activeGroup = null;
            foreach ($navGroups as $g => $items) { foreach ($items as $it) { if (request()->is($it[2])) { $activeGroup = $g; } } }
        @endphp
        <nav class="nav">
            @foreach ($navTop as [$kind, $v])
                @if ($kind === 'link')
                    <a href="{{ $v[1] }}" class="{{ request()->is($v[2]) ? 'on' : '' }}">{{ $tr($v[0]) }}</a>
                @else
                    <button type="button" class="ng-btn {{ $activeGroup === $v ? 'on' : '' }}" data-g="{{ \Illuminate\Support\Str::slug($v) }}">{{ $tr($v) }} <i>&#9662;</i></button>
                @endif
            @endforeach
        </nav>
        <nav class="nav nav-sub" id="navSub">
            @foreach ($navGroups as $g => $items)
                <div class="ng-links" data-g="{{ \Illuminate\Support\Str::slug($g) }}" @if ($activeGroup !== $g) hidden @endif>
                    @foreach ($items as $it)
                        <a href="{{ $it[1] }}" class="{{ request()->is($it[2]) ? 'on' : '' }}">{{ $tr($it[0]) }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </div>
    <div class="ajrak"></div>
</header>
@if (true)
@php
    $iconOf = [];
    foreach (array_merge($more ?? [], $bottom ?? []) as $m) { $iconOf[$m[0]] = $m[3]; }
    $iconOf += ['Dashboard' => '🏠', 'Marks Entry' => '📝', 'My Results' => '📄', 'Class Gazette' => '📊', 'Auto Paper' => '🧾', 'Daily Attendance' => '✅', 'Attendance' => '⏱', 'Face Registration' => '🙂', 'QR Attendance' => '🔳', 'Absentees' => '🚫', 'Students Record' => '👥', 'Homework' => '📚', 'Lesson Plans' => '📘', 'Leave' => '🏖️', 'Time Table' => '🕒', 'Notices' => '📢', 'ID Card' => '🪪', 'Staff ID Card' => '🪪', 'Admit Card' => '🎫', 'Students' => '👥', 'Teachers' => '🧑‍🏫', 'Results' => '🏆', 'Security' => '🔐', 'Activity' => '🕵️', 'Backups' => '💾', 'Settings' => '⚙️', 'Contact Msgs' => '📞', 'Awards' => '🏅', 'Leaving Certs' => '📄', 'Progress Report' => '📝', 'Staff Report' => '🧑‍🏫', 'Relief Roster' => '🔄', 'Leave Balance' => '🧮', 'Monthly Report' => '🗓️', 'Appreciation' => '🎖️'];
    $groupIcon = ['Students' => '🎓', 'Staff' => '🧑‍🏫', 'Exams' => '🏆', 'Content' => '📢', 'Library' => '📚', 'Inbox' => '📥', 'System' => '⚙️', 'Attendance' => '✅', 'Class' => '🏫', 'Cards' => '🪪', 'Info' => 'ℹ️'];
    $iconOf += ['Parents Corner' => '♧', 'Textbooks' => '📚', 'Leaving Cert.' => '📜', 'Downloads' => '⬇️'];
    $groupIcon += ['Results' => '📊', 'Learning' => '📖', 'Notices' => '📢', 'School' => '🏫', 'Contact' => '📞'];
@endphp
<aside class="sb" id="sb" aria-label="Menu">
    <div class="sb-head">
        <img src="{{ $logo }}" alt="">
        <div><b>{{ \Illuminate\Support\Str::limit($u->name ?? 'GBLSS Garho', 22) }}</b><small>{{ $role === 'admin' ? 'Admin' : ($role === 'teacher' ? 'Teacher' : $tr('Parents & Visitors')) }}</small></div>
        <button type="button" class="sb-x" id="sbClose" aria-label="Close">&#10005;</button>
    </div>
    <div class="sb-list">
        @foreach ($navTop as [$kind, $v])
            @if ($kind === 'link')
                <a href="{{ $v[1] }}" class="sb-i {{ request()->is($v[2]) ? 'on' : '' }}"><span class="ic">{{ $iconOf[$v[0]] ?? '•' }}</span>{{ $tr($v[0]) }}</a>
            @else
                <details @if ($activeGroup === $v) open @endif class="{{ $activeGroup === $v ? 'has-on' : '' }}">
                    <summary><span class="ic">{{ $groupIcon[$v] ?? '📁' }}</span>{{ $tr($v) }}<span class="ch">&#9662;</span></summary>
                    <div class="sub">
                        @foreach ($navGroups[$v] as $it)
                            <a href="{{ $it[1] }}" class="sb-i {{ request()->is($it[2]) ? 'on' : '' }}"><span class="ic">{{ $iconOf[$it[0]] ?? '•' }}</span>{{ $tr($it[0]) }}</a>
                        @endforeach
                    </div>
                </details>
            @endif
        @endforeach
        @if (! $u)
            <a href="{{ route('login', [], false) }}" class="sb-i"><span class="ic">🔑</span>{{ $tr('Staff Login') }}</a>
        @endif
    </div>
</aside>
<div class="sb-back" id="sbBack"></div>
<script>
(function () {
    var sb = document.getElementById('sb'), back = document.getElementById('sbBack');
    if (!sb) { return; }
    function set(o) { sb.classList.toggle('open', o); back.classList.toggle('open', o); document.body.classList.toggle('sb-open', o); }
    var b = document.getElementById('sbBurger'); if (b) { b.addEventListener('click', function () { set(true); }); }
    document.getElementById('sbClose').addEventListener('click', function () { set(false); });
    back.addEventListener('click', function () { set(false); });
    // phone: the bottom bar's "More" opens this menu instead of the old sheet
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('#moreBtn')) { e.stopImmediatePropagation(); e.preventDefault(); set(true); }
    }, true);
    var act = sb.querySelector('a.on'); if (act && act.scrollIntoView) { try { act.scrollIntoView({ block: 'center' }); } catch (e) {} }
})();
</script>
@endif

<script>
(function () {
    var bar = document.querySelector('.nav'), sub = document.getElementById('navSub');
    if (!bar || !sub) { return; }
    bar.addEventListener('click', function (e) {
        var b = e.target.closest('.ng-btn'); if (!b) { return; }
        var g = b.getAttribute('data-g'), box = sub.querySelector('.ng-links[data-g="' + g + '"]');
        var open = box && !box.hidden;
        sub.querySelectorAll('.ng-links').forEach(function (x) { x.hidden = true; });
        bar.querySelectorAll('.ng-btn').forEach(function (x) { x.classList.remove('open'); });
        if (box && !open) { box.hidden = false; b.classList.add('open'); }
        sub.style.display = (box && !open) ? 'block' : 'none';
    });
})();
</script>
<div class="more-backdrop" id="moreBackdrop"></div>
<div class="more-sheet" id="moreSheet" role="dialog" aria-label="More">
    <div class="more-head"><span>{{ $tr('More') }}</span><button type="button" id="moreClose" aria-label="Close">&#10005;</button></div>
    <div class="more-list">
        @php
            $moreTop = []; $moreG = [];
            foreach ($more as $it) { $g = $groupOf[$it[0]] ?? null; if ($g === null) { $moreTop[] = $it; } else { $moreG[$g][] = $it; } }
            $gmKeys = array_keys($gm); sort($gmKeys, SORT_NATURAL | SORT_FLAG_CASE);
            $moreG = array_replace(array_intersect_key(array_flip($gmKeys), $moreG), $moreG);
            usort($moreTop, fn ($a, $b) => strcasecmp($a[0], $b[0]));
            foreach ($moreG as $gk => $gi) { usort($gi, fn ($a, $b) => strcasecmp($a[0], $b[0])); $moreG[$gk] = $gi; }
        @endphp
        @foreach ($moreTop as [$label, $url, $pattern, $icon])
            <a href="{{ $url }}" class="{{ request()->is($pattern) ? 'on' : '' }}"><span class="ic">{{ $icon }}</span><span class="lb">{{ $tr($label) }}</span><span class="ar">&rsaquo;</span></a>
        @endforeach
        @foreach ($moreG as $g => $items)
            <div class="more-grp">{{ $tr($g) }}</div>
            @foreach ($items as [$label, $url, $pattern, $icon])
                <a href="{{ $url }}" class="{{ request()->is($pattern) ? 'on' : '' }}"><span class="ic">{{ $icon }}</span><span class="lb">{{ $tr($label) }}</span><span class="ar">&rsaquo;</span></a>
            @endforeach
        @endforeach
    </div>
</div>
<nav class="m-nav" aria-label="Main">
    @foreach ($bottom as [$label, $url, $pattern, $icon])
        <a href="{{ $url }}" class="{{ request()->is($pattern) ? 'on' : '' }}"><i>{{ $icon }}</i><span class="{{ $tr($label) !== $label ? 'sdl' : '' }}">{{ $tr($label) }}</span></a>
    @endforeach
    <button type="button" id="moreBtn" class="{{ $moreActive ? 'on' : '' }}"><i>&#8943;</i><span class="{{ $tr('More') !== 'More' ? 'sdl' : '' }}">{{ $tr('More') }}</span></button>
</nav>
<style>
@keyframes sheetUp { from { transform:translateY(60px); opacity:0; } to { transform:none; opacity:1; } }
.more-sheet.open { animation:sheetUp .25s ease-out; }
.more-sheet.open::before { content:''; position:absolute; top:6px; left:50%; width:40px; height:4px; margin-left:-20px; border-radius:4px; background:rgba(255,255,255,.45); z-index:2; }
.more-head { touch-action:none; padding-top:18px; }
.m-nav .sdl { font-size:12.5px; line-height:1.5; }
</style>
<script>
(function () {
    var sheet = document.getElementById('moreSheet'), back = document.getElementById('moreBackdrop');
    function set(open) { sheet.classList.toggle('open', open); back.classList.toggle('open', open); document.body.classList.toggle('more-open', open); }
    document.getElementById('moreBtn').addEventListener('click', function () { set(!sheet.classList.contains('open')); });
    document.getElementById('moreClose').addEventListener('click', function () { set(false); });
    back.addEventListener('click', function () { set(false); });
    (function () {
        var hd = sheet.querySelector('.more-head'), y0 = null, dy = 0;
        hd.addEventListener('touchstart', function (e) { y0 = e.touches[0].clientY; dy = 0; sheet.style.transition = 'none'; }, { passive: true });
        hd.addEventListener('touchmove', function (e) { if (y0 === null) return; dy = Math.max(0, e.touches[0].clientY - y0); sheet.style.transform = 'translateY(' + dy + 'px)'; }, { passive: true });
        hd.addEventListener('touchend', function () {
            if (y0 === null) return;
            y0 = null; sheet.style.transition = 'transform .2s ease';
            if (dy > 70) {
                sheet.style.transform = 'translateY(120%)';
                setTimeout(function () { set(false); sheet.style.transform = ''; sheet.style.transition = ''; }, 200);
            } else {
                sheet.style.transform = '';
                setTimeout(function () { sheet.style.transition = ''; }, 200);
            }
        });
    })();
})();
</script>

<style>
body:not(.has-sb) .sb { display:flex; visibility:hidden; transition:transform .22s ease, visibility 0s linear .22s; }
body:not(.has-sb) .sb.open { visibility:visible; transition:transform .22s ease; }
</style>
<script>
(function () {
    var sb = document.getElementById('sb'), x0 = null;
    if (!sb) { return; }
    sb.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    sb.addEventListener('touchend', function (e) {
        if (x0 === null) { return; }
        var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (dx < -70) { var c = document.getElementById('sbClose'); if (c) { c.click(); } }
    });
})();
</script>
<main>
    <div class="wrap">
        @yield('content')
    </div>
</main>

<footer class="site-foot">
    <div>{{ $schoolName }} &middot; SEMIS 404030082</div>
    <div>Town Committee Garho, Taluka Ghorabari, District Thatta</div>
    <div class="ft-dev">Designed &amp; Developed with &#10084;&#65039; by <b>Sir Waris Ghafoor</b></div>
    <div class="ft-sm">Records maintained per General Register &middot; <a href="{{ route('public.privacy', [], false) }}">Privacy</a></div>
</footer>
<script>
(function () {
    // Urdu text gets the Urdu font. Urdu is recognised by letters Sindhi does not use (including ہ and ی) and by the absence of Sindhi's own letters.
    // A text that mixes both (for example a dictionary line) is split word by word, so only the Urdu words use the Urdu font.
    var URDU = /[\u06D2\u0679\u0688\u0691\u06BA\u06C1\u06C2\u06C3\u06CC\u06D3]/, SINDHI = /[\u067A\u067B\u067D\u067F\u0680\u0683\u0684\u0687\u068A\u068C\u068D\u068F\u0699\u06A6\u06AA\u06B1\u06B3\u06BB\u06BF]/;
    function urduRuns(text) {
        var parts = text.split(/(\s+)/), cls = [], i, last = null;
        parts.forEach(function (w, k) { cls[k] = /^\s*$/.test(w) ? 0 : (SINDHI.test(w) ? 's' : (URDU.test(w) ? 'u' : null)); });
        for (i = cls.length - 1; i >= 0; i--) { if (cls[i]) { last = cls[i]; } else if (cls[i] === null) { cls[i] = last; } }
        last = null;
        for (i = 0; i < cls.length; i++) { if (cls[i]) { last = cls[i]; } else if (cls[i] === null) { cls[i] = last; } }
        var runs = [];
        parts.forEach(function (w, k) {
            var c = cls[k] === 'u' ? 'u' : 's';
            if (cls[k] === 0 && runs.length) { c = runs[runs.length - 1].c; }
            if (runs.length && runs[runs.length - 1].c === c) { runs[runs.length - 1].t += w; } else { runs.push({ c: c, t: w }); }
        });
        return runs;
    }
    function markUrdu(root) {
        var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null), n, mixed = [];
        while ((n = w.nextNode())) {
            var el = n.parentNode;
            if (!el || el.nodeType !== 1 || /^(SCRIPT|STYLE|TEXTAREA|INPUT|OPTION)$/.test(el.nodeName) || el.classList.contains('ur')) { continue; }
            var v = n.nodeValue, hu = URDU.test(v), hs = SINDHI.test(v);
            if (hu && !hs) { el.classList.add('ur'); }
            else if (hu && hs) { mixed.push(n); }
            else if (/[\u0600-\u06FF]/.test(v) && !el.classList.contains('sd') && !el.closest('.ur,.dc-ur,.dc-sd')) { el.classList.add('sd'); }
        }
        mixed.forEach(function (t) {
            var par = t.parentNode, frag = document.createDocumentFragment();
            if (!par.classList.contains('sd') && !par.closest('.ur,.dc-ur,.dc-sd')) { par.classList.add('sd'); }
            urduRuns(t.nodeValue).forEach(function (r) {
                if (r.c === 'u') { var s = document.createElement('span'); s.className = 'ur'; s.textContent = r.t; frag.appendChild(s); }
                else { frag.appendChild(document.createTextNode(r.t)); }
            });
            par.replaceChild(frag, t);
        });
        document.querySelectorAll('input[placeholder],textarea[placeholder]').forEach(function (f) {
            var ph = f.getAttribute('placeholder') || '';
            if (URDU.test(ph) && !SINDHI.test(ph)) { f.classList.add('ur'); }
        });
    }
    // Urdu typed or stored inside input boxes (for example the admin dictionary) gets the Urdu font too.
    function markField(f) {
        if (/^(checkbox|radio|file|hidden|number|date|time|email|password|submit|button)$/.test(f.type)) { return; }
        var v = f.value || '';
        if (URDU.test(v) && !SINDHI.test(v)) { f.classList.add('ur'); f.setAttribute('dir', 'rtl'); }
        else if (f.classList.contains('ur') && !URDU.test(f.getAttribute('placeholder') || '')) { f.classList.remove('ur'); if (f.getAttribute('dir') === 'rtl') { f.removeAttribute('dir'); } }
    }
    function markFields(root) { root.querySelectorAll('input,textarea').forEach(markField); }
    document.addEventListener('input', function (e) { if (e.target && /^(INPUT|TEXTAREA)$/.test(e.target.nodeName)) { markField(e.target); } });
    document.addEventListener('DOMContentLoaded', function () {
        markUrdu(document.body); markFields(document);
        var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { markUrdu(document.body); markFields(document); }, 150); }).observe(document.body, { childList: true, subtree: true });
    });
})();
</script>
    @include('partials.pwa')
</body>
</html>

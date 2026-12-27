@extends('layouts.portal')

@section('title', ($info->name ?? 'GBLSS Garho'))

@section('content')
<link rel="stylesheet" href="{{ asset('css/home-fx.css') }}?v={{ @filemtime(public_path('css/home-fx.css')) }}">
<style>
    .hm-hero { position:relative; overflow:hidden; border-radius:24px; margin: 0 0 40px; min-height:440px; display:flex; flex-direction:column; justify-content:center; color:#F8FAF8; box-shadow:0 22px 55px rgba(6,54,50,.38); background: radial-gradient(ellipse at 25% 15%, #0B7A5B 0%, #075C42 55%, #032E24 100%); }
    .hm-hero.photo { background-size:cover; background-position:center; }
    .hm-hero .in { position:relative; text-align:center; padding:48px 20px; }
    .hm-pill { display:inline-flex; align-items:center; gap:8px; padding:6px 16px; border-radius:999px; background:rgba(255,255,255,.08); border:1px solid #D9A91A88; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:11px; font-weight:700; letter-spacing:1.5px; color:#D9A91A; backdrop-filter:blur(6px); }
    .hm-pill:before { content:""; width:6px; height:6px; border-radius:99px; background:#D9A91A; box-shadow:0 0 8px #D9A91A; }
    .hm-hero h1 { font-family:'Baloo 2','Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-weight:800; font-size:clamp(30px,6vw,52px); line-height:1.12; text-shadow:0 4px 20px rgba(0,0,0,.35); max-width:760px; margin:18px auto 0; color:#fff; }
    .hm-tag { max-width:520px; margin:16px auto 0; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-weight:600; font-size:16px; background:linear-gradient(90deg,#D9A91A,#3AA982,#D9A91A); -webkit-background-clip:text; background-clip:text; -webkit-text-fill-color:transparent; }
    .hm-motto { max-width:460px; margin:12px auto 0; color:#F8FAF8CC; font-size:15px; }
    .hm-btns { display:flex; flex-wrap:wrap; justify-content:center; gap:12px; margin-top:30px; }
    .hm-btns a { padding:10px 24px; border-radius:999px; font-size:14px; font-weight:700; text-decoration:none; transition:transform .15s; }
    .hm-btns a:hover { transform: translateY(-2px); }
    .hm-b1 { background:linear-gradient(135deg,#D9A91A,#B98D08); color:#F8FAF8; box-shadow:0 6px 18px rgba(185,141,8,.42); }
    .hm-b2 { background:rgba(255,255,255,.08); color:#F8FAF8; border:1px solid rgba(255,249,242,.35); backdrop-filter:blur(6px); }
    .hm-b3 { background:rgba(217,169,26,.18); color:#D9A91A; border:1px solid #D9A91A66; }
    .hm-strip { height:5px; background:linear-gradient(90deg,#D9A91A,#0B7A5B,#D9A91A); position:relative; }
    .hm-stats { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; margin-bottom:40px; }
    @media (min-width:700px){ .hm-stats { grid-template-columns:repeat(4,1fr); } }
    .hm-stat { position:relative; overflow:hidden; background:#fff; border:1px solid #E4EBE7; border-radius:16px; padding:20px 10px; text-align:center; box-shadow:0 4px 16px rgba(11,79,74,.08); }
    .hm-stat:before { content:""; position:absolute; top:0; left:0; right:0; height:3px; background:var(--c); }
    .hm-stat .ic { font-size:20px; }
    .hm-stat b { display:block; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-weight:800; font-size:28px; color:#075C42; }
    .hm-stat span { font-size:12px; color:#66736D; font-family:'JetBrains Mono',ui-monospace,monospace; }
    .hm-head { text-align:center; margin: 0 0 22px; }
    .hm-head small { display:block; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:11px; letter-spacing:2px; color:#B98D08; font-weight:700; }
    .hm-head h2 { font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-weight:700; font-size:24px; color:#075C42; margin:4px 0 0; }
    .hm-sec { margin-bottom:40px; }
    .hm-aw { display:grid; grid-template-columns:1fr; gap:16px; } @media (min-width:700px){ .hm-aw { grid-template-columns:1fr 1fr; } }
    .hm-awc { display:flex; gap:14px; align-items:center; background:linear-gradient(160deg,#FFF8E1,#FDECB5); border:2px solid #D9A91A; border-radius:18px; padding:14px; box-shadow:0 8px 22px rgba(217,169,26,.25); }
    .hm-awc img, .hm-awc .ph { width:92px; height:110px; object-fit:cover; object-position:center 20%; border-radius:12px; border:3px solid #fff; flex:none; background:#E8E1CA; display:flex; align-items:center; justify-content:center; font-size:38px; }
    .hm-awc small { display:block; font-weight:800; letter-spacing:.08em; color:#8A6A00; font-size:11px; } .hm-awc b { display:block; font-size:19px; margin:3px 0; color:#222; } .hm-awc span { color:#555; font-size:14px; }
    .hm-wotd { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(160deg,#0B7A5B,#063F31); color:#fff; border-radius:16px; padding:16px 20px; text-decoration:none; }
    .hm-wotd b { font-size:26px; display:block; } .hm-wotd small { opacity:.85; letter-spacing:.08em; } .hm-wotd span { background:#FCD34D; color:#3b2a00; font-weight:700; padding:8px 16px; border-radius:999px; }
    .hm-two { display:grid; grid-template-columns:1fr; gap:20px; } @media (min-width:800px){ .hm-two { grid-template-columns:1fr 1fr; } }
    .hm-green { border-radius:16px; padding:24px; background:linear-gradient(160deg,#0B7A5B,#063F31); color:#F8FAF8; box-shadow:0 10px 28px rgba(6,54,50,.28); }
    .hm-green h3 { color:#fff; margin:0; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-size:16px; }
    .hm-green .tot { padding:3px 12px; border-radius:999px; font-size:12px; font-weight:700; background:rgba(217,169,26,.2); color:#D9A91A; border:1px solid #D9A91A66; }
    .hm-bar { display:flex; align-items:center; gap:10px; margin:14px 0; font-size:13px; }
    .hm-bar b { width:58px; color:#9be0c6; font-weight:600; }
    .hm-bar i { display:block; height:14px; border-radius:7px; background:linear-gradient(90deg,#D9A91A,#3AA982); }
    .hm-bar span { color:#D9A91A; font-weight:700; }
    .hm-white { border-radius:16px; padding:24px; background:#fff; border:1px solid #E4EBE7; box-shadow:0 6px 18px rgba(11,79,74,.07); }
    .hm-white h3 { margin:0 0 6px; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-size:16px; }
    .hm-feat { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; } @media (min-width:800px){ .hm-feat { grid-template-columns:repeat(4,1fr); } }
    .hm-fc { position:relative; overflow:hidden; background:#fff; border:1px solid #E4EBE7; border-radius:18px; padding:20px; box-shadow:0 6px 18px rgba(11,79,74,.07); }
    .hm-fc:before { content:""; position:absolute; top:0; left:0; right:0; height:4px; background:var(--c); }
    .hm-fc .ico { width:48px; height:48px; border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:24px; margin-bottom:14px; background:var(--t); }
    .hm-fc b { display:block; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-size:15px; color:#075C42; margin-bottom:4px; }
    .hm-fc div.sd { font-size:13px; color:#17231F; line-height:1.7; }
    .hm-label { font-family:'JetBrains Mono',ui-monospace,monospace; font-size:11px; font-weight:700; letter-spacing:2px; color:#D9A91A; }
    .hm-mod { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-top:18px; } @media (min-width:800px){ .hm-mod { grid-template-columns:repeat(4,1fr); } }
    .hm-m { display:flex; align-items:center; gap:12px; padding:14px; background:#fff; border:1px solid #E4EBE7; border-radius:18px; box-shadow:0 10px 30px rgba(6,63,49,.07); text-decoration:none; color:#075C42; font-size:14px; font-weight:600; transition:transform .2s, box-shadow .2s; }
    .hm-m:hover { transform:translateY(-3px); box-shadow:0 14px 30px rgba(6,63,49,.1); }
    .hm-m i { font-style:normal; width:40px; height:40px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:18px; background:#EAF3EF; flex:none; }
    .hm-m i.g { background:rgba(217,169,26,.12); }
    .hm-dark { border-radius:24px; padding:28px; background:linear-gradient(145deg,#063F31,#075C42); color:#fff; box-shadow:0 18px 42px rgba(6,63,49,.18); }
    .hm-dark h2, .hm-soft h2 { margin:8px 0 0; font-size:25px; font-weight:800; line-height:1.2; }
    .hm-dark h2 { color:#fff; } .hm-soft h2 { color:#075C42; }
    .hm-dark p { color:#C8DAD3; font-size:14px; } .hm-soft p { color:#66736D; font-size:14px; }
    .hm-chip { display:inline-block; padding:8px 12px; border-radius:12px; font-size:12px; font-weight:600; margin:0 6px 8px 0; }
    .hm-dark .hm-chip { background:rgba(255,255,255,.08); color:#E7F0EC; } .hm-soft .hm-chip { background:#EAF3EF; color:#075C42; }
    .hm-soft { border-radius:24px; padding:28px; background:#fff; border:1px solid #E4EBE7; box-shadow:0 10px 30px rgba(6,63,49,.07); }
    .hm-soft a.go { display:inline-block; margin-top:14px; padding:12px 20px; border-radius:12px; background:#D9A91A; color:#032E24; font-weight:700; font-size:14px; text-decoration:none; }
    .hm-team { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; } @media (min-width:800px){ .hm-team { grid-template-columns:repeat(3,1fr); } }
    .hm-t { position:relative; overflow:hidden; text-align:center; background:linear-gradient(#fff,#F8FAF8); border:1px solid #E4EBE7; border-radius:22px; padding:22px 12px 18px; box-shadow:0 6px 18px rgba(11,79,74,.07); }
    .hm-t:before { content:""; position:absolute; top:0; left:0; right:0; height:5px; background:linear-gradient(90deg,#C9A227,#0B7A5B,#C9A227); }
    .hm-t .av { width:76px; height:76px; margin:4px auto 10px; border-radius:50%; padding:3px; background:linear-gradient(135deg,#C9A227,#0F5132); }
    .hm-t .av img, .hm-t .av .ph { width:100%; height:100%; border-radius:50%; object-fit:cover; background:#fff; display:flex; align-items:center; justify-content:center; font-size:26px; color:#075C42; }
    .hm-t b { display:block; font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-size:15px; color:#075C42; }
    .hm-t .sub { display:inline-block; margin:6px 0; padding:3px 14px; border-radius:999px; background:#FDF1E1; color:#B98D08; font-size:13px; font-weight:600; }
    .hm-t p { font-style:italic; font-size:13px; color:#1F2A24; margin:6px 0 10px; }
    .hm-t a { display:inline-block; padding:6px 18px; border-radius:999px; border:1px solid #0B7A5B44; background:#E4F3F1; color:#0B7A5B; font-weight:700; font-size:13px; text-decoration:none; }
    .hm-all { display:inline-block; padding:11px 22px; border-radius:999px; background:linear-gradient(135deg,#D9A91A,#C9A227); color:#032E24; font-weight:700; text-decoration:none; box-shadow:0 4px 12px rgba(201,162,39,.35); }
    .hm-lead { background:#fff; border:1px solid #E4EBE7; border-top:4px solid #0B7A5B; border-radius:18px; padding:22px; box-shadow:0 6px 18px rgba(11,79,74,.07); }
    .hm-tabs { display:flex; gap:8px; margin:10px 0 18px; flex-wrap:wrap; }
    .hm-tabs button { margin:0; padding:7px 18px; border-radius:999px; background:#F1F4F2; color:#66736D; font-weight:600; font-size:14px; border:1px solid #E4EBE7; }
    .hm-tabs button.on { background:#0B7A5B; color:#fff; border-color:#0B7A5B; }
    .hm-tabs button:hover { background:#E4F3F1; }
    .hm-tabs button.on:hover { background:#0B7A5B; }
    .hm-lp { display:none; gap:16px; align-items:flex-start; } .hm-lp.on { display:flex; }
    .hm-lp .ph { width:70px; height:70px; flex:none; border-radius:50%; overflow:hidden; border:3px solid #fff; box-shadow:0 0 0 2px #0B7A5B; background:#E4F3F1; display:flex; align-items:center; justify-content:center; font-size:26px; }
    .hm-lp .ph img { width:100%; height:100%; object-fit:cover; }
    .hm-lp q { display:block; font-family:'Noto Serif','CustomSindhi','Noto Naskh Arabic',serif; font-style:italic; font-size:16px; line-height:1.7; color:#17231F; quotes:"\201C" "\201D"; }
    .hm-lp .who { color:#075C42; font-weight:700; margin-top:10px; font-size:15px; }
    .hm-lp details summary { cursor:pointer; color:#0B7A5B; font-weight:700; font-size:13px; margin-top:6px; }
    .hm-live { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:16px; margin:-14px 0 40px; align-items:start; }
    .hm-lc { background:#fff; border:1px solid #E4EBE7; border-radius:18px; padding:18px; box-shadow:0 6px 18px rgba(11,79,74,.07); }
    .hm-lc h3 { margin:0 0 12px; font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif; font-size:16px; color:#075C42; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .hm-lc h3 small { font-size:12px; color:#66736D; font-weight:500; }
    .hm-dot { width:9px; height:9px; border-radius:50%; background:#0A7A3D; box-shadow:0 0 0 0 rgba(10,122,61,.5); animation:hmPulse 1.8s infinite; }
    @keyframes hmPulse { 70% { box-shadow:0 0 0 8px rgba(10,122,61,0); } 100% { box-shadow:0 0 0 0 rgba(10,122,61,0); } }
    @media (prefers-reduced-motion:reduce){ .hm-dot { animation:none; } }
    .hm-lg { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
    .hm-lg div { text-align:center; background:#F4F8F6; border-radius:12px; padding:12px 4px; }
    .hm-lg b { display:block; font-size:24px; font-weight:800; color:#075C42; font-variant-numeric:tabular-nums; }
    .hm-lg span { font-size:12px; color:#66736D; }
    /* desktop: time on the left and weather beside it on one straight line, vacation banner under them; the holiday card sits below the whole strip */
    @media (min-width:900px) {
        .hm-live > .hm-clock { grid-column:1 / -1; display:flex; flex-wrap:wrap; align-items:center; gap:12px 48px; padding:18px 28px; }
        .hm-clock .hm-ckt { flex:0 0 auto; }
        .hm-clock .hm-ckw { flex:1 1 auto; min-width:260px; }
        .hm-clock .hm-wx { margin-top:0; padding-top:0; border-top:0; }
        .hm-clock .hm-vac { flex:1 1 300px; margin:0; align-self:center; }
        .hm-live > .hm-hol { grid-column:1 / -1; align-self:stretch; flex-direction:row; align-items:center; gap:10px 28px; flex-wrap:wrap; }
        .hm-hol h3 { margin:0; } .hm-hol .big { margin:0; }
    }
    .hm-occ { margin:0 0 12px; padding:12px 18px; border-radius:14px; background:linear-gradient(90deg,#FFF4D6,#FDE4A8); border:1px solid #E5BF5A; color:#6b4e00; font-weight:700; font-size:16px; text-align:center; box-shadow:0 4px 12px rgba(201,162,39,.15); }
    .hm-occ .e { font-size:22px; vertical-align:middle; }
    .hm-occ.has-ph { display:flex; align-items:center; justify-content:center; gap:14px; text-align:start; padding:8px 18px; }
    .hm-ph { position:relative; flex:0 0 auto; width:76px; height:76px; border-radius:14px; overflow:hidden; background:#3a2a00; border:2px solid #C9A227; box-shadow:0 3px 10px rgba(0,0,0,.25); perspective:400px; }
    .hm-ph img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; opacity:0; }
    .hm-ph img.prev { opacity:1; z-index:1; }
    .hm-ph img.on { opacity:1; z-index:2; }
    .hm-ph img.e0 { animation:phSlide .9s cubic-bezier(.2,.8,.2,1) both; }
    .hm-ph img.e1 { animation:phZoom .9s ease-out both; }
    .hm-ph img.e2 { animation:phFlip .9s ease-out both; }
    .hm-ph img.e3 { animation:phDrop .9s cubic-bezier(.2,.8,.2,1) both; }
    .hm-ph img.e4 { animation:phFade .9s ease both; }
    @keyframes phSlide { from { transform:translateX(100%); } to { transform:none; } }
    @keyframes phZoom { from { transform:scale(1.8); opacity:0; } to { transform:none; opacity:1; } }
    @keyframes phFlip { from { transform:rotateY(90deg); opacity:0; } to { transform:none; opacity:1; } }
    @keyframes phDrop { from { transform:translateY(-100%); } to { transform:none; } }
    @keyframes phFade { from { opacity:0; } to { opacity:1; } }
    /* new year's eve: night sky, ajrak borders, rising lanterns, live countdown and a year odometer */
    .hm-occ.nye { position:relative; overflow:hidden; padding:30px 16px 28px; border:0; color:#FFE9A8;
        background:radial-gradient(ellipse at 50% 120%, rgba(255,150,60,.35), transparent 60%), radial-gradient(ellipse at 10% 0%, rgba(80,110,210,.5), transparent 55%), linear-gradient(170deg,#070c26,#13204d 55%,#2b1750);
        box-shadow:0 10px 30px rgba(10,20,70,.5); }
    .hm-occ.nye .ajr { position:absolute; left:0; right:0; height:14px; z-index:3; background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='14'%3E%3Crect width='28' height='14' fill='%23162a6b'/%3E%3Cpath d='M14 1L21 7 14 13 7 7z' fill='%23b3122f'/%3E%3Ccircle cx='14' cy='7' r='2' fill='%23fff'/%3E%3Ccircle cx='0' cy='7' r='1.4' fill='%23fff'/%3E%3Ccircle cx='28' cy='7' r='1.4' fill='%23fff'/%3E%3Cpath d='M0 .6h28M0 13.4h28' stroke='%23fff' stroke-width='1.2'/%3E%3C/svg%3E") repeat-x; }
    .hm-occ.nye .ajr.top { top:0; } .hm-occ.nye .ajr.bot { bottom:0; }
    .hm-occ.nye::before { content:""; position:absolute; inset:0; pointer-events:none;
        background-image:radial-gradient(1.5px 1.5px at 12% 28%, #fff, transparent), radial-gradient(1px 1px at 27% 74%, #ffe9a8, transparent), radial-gradient(1.5px 1.5px at 43% 18%, #fff, transparent), radial-gradient(1px 1px at 58% 66%, #fff, transparent), radial-gradient(2px 2px at 71% 30%, #ffe9a8, transparent), radial-gradient(1px 1px at 84% 78%, #fff, transparent), radial-gradient(1.5px 1.5px at 93% 22%, #fff, transparent), radial-gradient(1px 1px at 6% 80%, #fff, transparent);
        animation:nyTwinkle 3.2s ease-in-out infinite alternate; }
    .hm-occ.nye .ln { position:absolute; bottom:-40px; width:16px; height:22px; border-radius:5px 5px 8px 8px; z-index:1; opacity:.85; pointer-events:none;
        background:linear-gradient(#ffe08a,#ff8f3d); box-shadow:0 0 16px 5px rgba(255,160,60,.6); animation:nyRise 12s linear infinite; }
    .hm-occ.nye .ln::before { content:""; position:absolute; left:3px; right:3px; top:-3px; height:4px; border-radius:3px; background:#7a4a14; }
    .hm-occ.nye .nyc { position:relative; z-index:2; display:flex; flex-direction:column; align-items:center; gap:12px; text-align:center; }
    .hm-occ.nye .cap { font-size:17px; font-weight:700; text-shadow:0 0 12px rgba(255,200,70,.5); }
    .hm-occ.nye .odo { display:flex; gap:6px; direction:ltr; font:800 56px/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; }
    .hm-occ.nye .odo > b { display:block; height:1em; overflow:hidden; min-width:.62em; text-align:center; font-weight:inherit; filter:drop-shadow(0 0 10px rgba(255,200,70,.55)); }
    .hm-occ.nye .odo > b:not(.w), .hm-occ.nye .odo .w > span > i { background:linear-gradient(180deg,#fff7d6,#f5c542 55%,#c98a0f); -webkit-background-clip:text; background-clip:text; color:transparent; -webkit-text-fill-color:transparent; }
    .hm-occ.nye .odo .w > span { display:block; transition:transform 1.4s cubic-bezier(.3,1.4,.4,1); }
    .hm-occ.nye .odo .w > span > i { display:block; height:1em; font-style:normal; }
    .hm-occ.nye.done .odo .w > span { transform:translateY(-1em); }
    .hm-occ.nye .lab { font-size:14px; opacity:.85; }
    .hm-occ.nye .cd { display:flex; gap:10px; direction:ltr; }
    .hm-occ.nye .cd > div { min-width:68px; padding:8px 6px 6px; border-radius:12px; background:rgba(255,255,255,.07); border:1px solid rgba(255,215,110,.35); box-shadow:inset 0 0 14px rgba(255,200,80,.08); }
    .hm-occ.nye .cd b { display:block; font:800 30px/1.1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; font-variant-numeric:tabular-nums; color:#FFE9A8; text-shadow:0 0 12px rgba(255,200,70,.6); }
    .hm-occ.nye .cd small { display:block; margin-top:2px; font-size:12px; opacity:.8; }
    .hm-occ.nye.done .cd, .hm-occ.nye.done .lab, .hm-occ.nye.done .cap { display:none; }
    .hm-occ.nye .fin { display:none; font-size:22px; font-weight:800; }
    .hm-occ.nye.done .fin { display:block; animation:nyPop .8s cubic-bezier(.3,1.5,.4,1) both; }
    @keyframes nyTwinkle { from { opacity:.35; } to { opacity:1; } }
    @keyframes nyRise { 0% { transform:translate(0,0); } 25% { transform:translate(10px,-60px); } 50% { transform:translate(-8px,-130px); } 75% { transform:translate(8px,-200px); } 100% { transform:translate(-4px,-290px); opacity:0; } }
    @keyframes nyPop { from { transform:scale(.5); opacity:0; } to { transform:scale(1); opacity:1; } }
    @media (max-width:520px) { .hm-occ.nye { padding:28px 10px 26px; } .hm-occ.nye .odo { font-size:48px; } .hm-occ.nye .cd { gap:7px; } .hm-occ.nye .cd > div { min-width:58px; } .hm-occ.nye .cd b { font-size:26px; } }
    @media (prefers-reduced-motion: reduce) { .hm-occ.nye::before, .hm-occ.nye .ln, .hm-occ.nye.done .fin { animation:none; } .hm-occ.nye .odo .w > span { transition:none; } }
    @media (max-width:520px) { .hm-ph { width:62px; height:62px; } .hm-occ.has-ph { gap:10px; font-size:15px; } }
    .hm-fx { position:fixed; inset:0; width:100%; height:100%; pointer-events:none; z-index:30; }
    .hm-hol { display:flex; flex-direction:column; justify-content:flex-start; align-self:start; padding:14px 16px; background:linear-gradient(160deg,#FFF8E1,#FDECB5); border:2px solid #D9A91A; }
    .hm-hol h3 { margin:0 0 6px; }
    /* font-weight stays normal: CustomSindhi has no bold face, and a faux-bold copy loses the dots of letters like ڀ ڻ */
    .hm-hol .big { font-size:22px; font-weight:400; color:#6b4e00; line-height:1.5; margin:2px 0 4px; }
    .hm-hol .nm { font-size:15px; font-weight:700; color:#3b2a00; } .hm-hol .dt { font-size:12px; color:#6b4e00; opacity:.85; }
    .hm-time { font-family:'JetBrains Mono',ui-monospace,monospace; font-size:34px; font-weight:800; color:#075C42; line-height:1.1; font-variant-numeric:tabular-nums; }
    .hm-time small { font-size:18px; opacity:.7; } .hm-time em { font-style:normal; font-size:14px; color:#B98D08; margin-left:4px; }
    .hm-date { font-size:13px; color:#66736D; margin-top:4px; }
    .hm-wx { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-top:14px; padding-top:12px; border-top:1px dashed #cbd5d1; }
    .hm-wx .e { font-size:30px; line-height:1; } .hm-wx b { font-size:26px; color:#075C42; } .hm-wx small { flex-basis:100%; color:#66736D; font-size:12px; }
    .hm-cr { font-size:10.5px; color:#8a948f; margin-top:6px; } .hm-cr a { color:inherit; }
    .hm-wx[hidden], .hm-cr[hidden] { display:none; }
    .hm-wxa { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top:10px; }
    .hm-wxa[hidden] { display:none; }
    .hm-lc .hm-wxb, .hm-lc .hm-wxb:hover, .hm-lc .hm-wxb:focus, .hm-lc .hm-wxb:active { padding:7px 14px; border-radius:999px; border:1px solid #0B7A5B66 !important; background:#E4F3F1 !important; color:#075C42 !important; font-weight:700; font-size:13px; cursor:pointer; box-shadow:none; }
    .hm-lc .hm-wxb[disabled] { opacity:.6; cursor:wait; }
    .hm-lc .hm-wxb[hidden] { display:none !important; }
    .hm-wxm { font-size:12px; color:#66736D; } .hm-wxm.bad { color:#8a1c12; }
    .hm-vac { margin-top:14px; padding:11px 14px; border-radius:12px; background:#FFF1E4; border:1px solid #F2C79B; color:#8a4b08; font-weight:700; font-size:15px; }
    .hm-vac small { display:block; font-weight:500; font-size:12px; margin-top:3px; }
    .hm-dots { display:flex; gap:7px; justify-content:center; margin-top:16px; }
    .hm-dots i { width:9px; height:9px; border-radius:50%; background:#D5DEDA; cursor:pointer; transition:all .25s; }
    .hm-dots i.on { width:26px; border-radius:6px; background:#0B7A5B; }
    .hm-faqbox { max-width:820px; margin:0 auto; }
    .hm-faqbox details { background:#fff; border:1px solid #E4EBE7; border-radius:14px; margin-bottom:10px; box-shadow:0 4px 12px rgba(11,79,74,.05); }
    .hm-faqbox summary { cursor:pointer; padding:14px 16px; font-weight:700; color:#075C42; list-style:none; display:flex; justify-content:space-between; align-items:center; gap:10px; }
    .hm-faqbox summary::-webkit-details-marker { display:none; }
    .hm-faqbox summary:after { content:"+"; font-size:20px; color:#B98D08; flex:none; }
    .hm-faqbox details[open] summary:after { content:"−"; }
    .hm-faqbox details p { margin:0; padding:0 16px 14px; color:#17231F; line-height:1.9; font-size:14px; }
    .hm-faqbox details p a { color:#0B7A5B; font-weight:700; }
</style>

@if (count($notices))
    <div class="notice-bar"><span class="lbl">&#128226; NOTICE</span><div class="run"><div>@foreach ($notices as $n){{ $n->pinned ? '📌' : ($n->type === 'urgent' ? '🔴' : 'ℹ️') }} {{ str($n->text ?? '')->limit(160) }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;@endforeach<a href="{{ route('public.notices') }}" style="color:#FFD66B">&nbsp;سڀ نوٽيس &rarr;</a></div></div></div>
@endif

@if (($festive ?? null) === 'sindhi')
    <link rel="stylesheet" href="{{ asset('css/sindhi-theme.css') }}?v={{ @filemtime(public_path('css/sindhi-theme.css')) }}">
    @include('pages._sindhi-ribbon')
@endif

<div class="hm-hero{{ !empty($info->school_photo_url) ? ' photo' : '' }}{{ ($festive ?? null) === 'sindhi' ? ' sc-on' : '' }}"@if (!empty($info->school_photo_url)) style="background-image:linear-gradient(180deg,rgba(6,54,50,.5) 0%,rgba(6,54,50,.68) 45%,rgba(4,36,32,.95) 100%),url('{{ $info->school_photo_url }}')"@endif>
    @if (($festive ?? null) === 'sindhi')@include('pages._sindhi-float')@include('pages._sindhi-folk')@endif
    <div class="in">
        <span class="hm-pill">GOVERNMENT SCHOOL &middot; GARHO</span>
        <h1>{{ $info->name ?? 'GBLSS Garho' }}</h1>
        <p class="hm-tag">Building Knowledge. Shaping Character. Creating Futures.</p>
        @if (!empty($info->urdu_name))<div class="sd" style="margin-top:10px;font-size:20px">{{ $info->urdu_name }}</div>@endif
        @if (!empty($info->motto))<p class="hm-motto sd">{{ $info->motto }}</p>@endif
        <div class="hm-btns">
            <a class="hm-b1 sd" href="{{ route('public.lookup', [], false) }}">پيرنٽس پورٽل &larr;</a>
            <a class="hm-b2 sd" href="{{ route('public.about', [], false) }}">اسڪول بابت</a>
            <a class="hm-b3 sd" href="{{ route('public.toppers', [], false) }}">ٽاپرز &larr;</a>
        </div>
    </div>
    <div class="hm-strip"></div>
</div>

<div class="hm-stats">
    <div class="hm-stat" style="--c:#D9A91A"><div class="ic">🎓</div><b>{{ $students }}</b><span class="sd">داخل شاگرد</span></div>
    <div class="hm-stat" style="--c:#0B7A5B"><div class="ic">🧑‍🏫</div><b>{{ $teachers }}</b><span class="sd">تدريسي اسٽاف</span></div>
    <div class="hm-stat" style="--c:#D9A91A"><div class="ic">🏫</div><b>{{ !empty($info->total_classes) ? $info->total_classes : '6 - 8' }}</b><span class="sd">ڪلاس</span></div>
    <div class="hm-stat" style="--c:#075C42"><div class="ic">🏛️</div><b>{{ $info->established_year ?? '—' }}</b><span class="sd">قائم ٿيو</span></div>
</div>

@php
    $attT = $attToday ?? null;
    $holN = null;
    if (! empty($nextHoliday)) {
        $holN = max(0, abs((int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse(substr((string) $nextHoliday->date, 0, 10)), false)));
    }
@endphp
@php
    // occasions: fixed dates from config/occasions.php, plus Eid from the school calendar
    $nowK = now('Asia/Karachi');
    $md = $nowK->format('m-d');
    $occ = [];
    foreach ((array) config('occasions.list', []) as $o) {
        $a = $o['start']; $z = $o['end'];
        $in = $a <= $z ? ($md >= $a && $md <= $z) : ($md >= $a || $md <= $z);
        if ($in) {
            $o['text'] = str_replace([':year', ':next'], [$nowK->format('Y'), $nowK->copy()->addYear()->format('Y')], $o['text']);
            if (! empty($o['badge'])) { $o['badge'] = str_replace([':year', ':next'], [$nowK->format('Y'), $nowK->copy()->addYear()->format('Y')], $o['badge']); }
            $occ[] = $o;
        }
    }
    if (! empty($nextHoliday) && $holN !== null && $holN <= 1 && preg_match('/eid/i', (string) $nextHoliday->title)) {
        $occ[] = ['key' => 'eid', 'emoji' => '🌙', 'theme' => 'confetti', 'text' => 'عيد مبارڪ! تقبل الله منا و منكم.'];
    }
    // first school day after the vacation (date comes from config/vacation.php, so it follows whatever reopening date is set there)
    $reopen = (string) config('vacation.reopen');
    if ($reopen !== '' && substr($reopen, 0, 10) === $nowK->toDateString()) {
        $occ[] = ['key' => 'welcome-back', 'emoji' => '🎒', 'theme' => 'confetti', 'text' => 'سياري جي موڪلن کانپوءِ ھڪ ڀيرو ٻيھر ڀليڪار!'];
    }
    $fx = null;
    if (config('occasions.effects', true)) {
        foreach ($occ as $o) { if (($o['theme'] ?? 'none') !== 'none') { $fx = $o['theme']; break; } }
        if ($fx === null) {
            $w = (array) config('occasions.winter', []);
            if (! empty($w['start']) && ! empty($w['end'])) {
                $a = $w['start']; $z = $w['end'];
                if ($a <= $z ? ($md >= $a && $md <= $z) : ($md >= $a || $md <= $z)) { $fx = 'snow'; }
            }
        }
    }
@endphp
@foreach ($occ as $o)
    @if (($o['style'] ?? '') === 'nye')
        @php
            $yy = (int) ($o['badge'] ?? $nowK->format('Y'));
            $ya = (string) $yy; $yb = (string) ($yy + 1);
            $lanterns = [[6, 9, 11], [17, 2, 14], [29, 6, 10], [41, 11, 13], [55, 4, 12], [68, 8, 15], [80, 1, 11], [92, 7, 13]];
        @endphp
        <div class="hm-occ sd nye" id="nyBox">
            <i class="ajr top"></i>
            @foreach ($lanterns as $ln)
                <span class="ln" aria-hidden="true" style="left:{{ $ln[0] }}%;animation-delay:-{{ $ln[1] }}s;animation-duration:{{ $ln[2] }}s"></span>
            @endforeach
            <div class="nyc">
                <div class="cap">{{ $o['emoji'] }} {{ $o['text'] }}</div>
                <div class="odo" dir="ltr" aria-hidden="true">
                    @for ($i = 0; $i < strlen($ya); $i++)
                        @if ($ya[$i] === ($yb[$i] ?? $ya[$i]))
                            <b>{{ $ya[$i] }}</b>
                        @else
                            <b class="w"><span><i>{{ $ya[$i] }}</i><i>{{ $yb[$i] }}</i></span></b>
                        @endif
                    @endfor
                </div>
                <div class="lab">سال ختم ٿيڻ ۾ باقي وقت</div>
                <div class="cd" dir="ltr" id="nyCd">
                    <div><b id="nyH">--</b><small>ڪلاڪ</small></div>
                    <div><b id="nyM">--</b><small>منٽ</small></div>
                    <div><b id="nyS">--</b><small>سيڪنڊ</small></div>
                </div>
                <div class="fin">🎉 نئون سال مبارڪ! 🎆</div>
            </div>
            <i class="ajr bot"></i>
        </div>
    @else
    <div class="hm-occ sd{{ ! empty($o['photos']) ? ' has-ph' : '' }}">
        @if (! empty($o['photos']))
            <div class="hm-ph" data-ph aria-hidden="true">
                @foreach ($o['photos'] as $k => $ph)
                    <img src="{{ asset($ph) }}" alt="" width="76" height="76" decoding="async"{!! $k === 0 ? ' class="on"' : ' loading="lazy"' !!}>
                @endforeach
            </div>
        @endif
        <span class="t"><span class="e">{{ $o['emoji'] }}</span> {!! nl2br(e($o['text'])) !!}</span>
    </div>
    @endif
@endforeach
<script>
(function () {
    var box = document.getElementById('nyBox');
    if (!box || !window.Intl) { return; }
    var H = document.getElementById('nyH'), M = document.getElementById('nyM'), S = document.getElementById('nyS'), fired = false;
    var tf = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Karachi', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
    function two(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
        var p = {}; tf.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
        var left = 86400 - (parseInt(p.hour, 10) * 3600 + parseInt(p.minute, 10) * 60 + parseInt(p.second, 10));
        if (left >= 86400 || left <= 0) { left = 0; }
        H.textContent = two(Math.floor(left / 3600)); M.textContent = two(Math.floor(left % 3600 / 60)); S.textContent = two(left % 60);
        if (left === 0 && !fired) { fired = true; box.classList.add('done'); if (window.hmFinale) { window.hmFinale(); } }
    }
    tick(); setInterval(tick, 1000);
})();
</script>
            </div>
        @endif
        <span class="t"><span class="e">{{ $o['emoji'] }}</span> {!! nl2br(e($o['text'])) !!}</span>
    </div>
@endforeach
<script>
(function () {
    var box = document.querySelector('[data-ph]');
    if (!box) { return; }
    var imgs = box.querySelectorAll('img');
    if (imgs.length < 2) { return; }
    var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var i = 0, k = 0;
    setInterval(function () {
        if (document.hidden) { return; }
        var prev = imgs[i];
        i = (i + 1) % imgs.length;
        imgs[i].className = 'on' + (calm ? '' : ' e' + (k++ % 5));
        prev.className = 'prev';
        setTimeout(function () { if (prev !== imgs[i]) { prev.className = ''; } }, 1000);
    }, 3200);
})();
</script>
<div class="hm-live">
    <div class="hm-lc hm-clock">
      <div class="hm-ckt">
        <h3 class="sd"><span class="hm-dot"></span>هاڻوڪو وقت</h3>
        <div class="hm-time" dir="ltr"><span id="hmHM">{{ now()->format('h:i') }}</span><small id="hmS">:{{ now()->format('s') }}</small> <em id="hmAP">{{ now()->format('A') }}</em></div>
        <div class="hm-date" id="hmDate" dir="ltr">{{ now()->format('l, d F Y') }}</div>
      </div>
      <div class="hm-ckw">
        @php $wx = $weather ?? null; @endphp
        <div class="hm-wx" id="hmWx"{!! empty($wx) ? ' hidden' : '' !!}>
            <span class="e" id="hmWxE">{{ $wx['emoji'] ?? '' }}</span><b dir="ltr" id="hmWxT">{{ ! empty($wx) ? $wx['temp'].'°C' : '' }}</b><span class="sd" id="hmWxL">{{ $wx['label'] ?? '' }}</span>
            <small id="hmWxS"><span class="sd">📍 <span id="hmWxP">ڳاڙهو</span></span> <span dir="ltr" id="hmWxN">{{ ! empty($wx) ? '· 💧 '.$wx['humidity'].'% · 💨 '.$wx['wind'].' km/h' : '' }}</span></small>
        </div>
        <div class="hm-wxa" id="hmWxA"><span class="hm-wxm sd" id="hmWxMsg"></span><button type="button" class="hm-wxb sd" id="hmWxBtn" hidden>↻ ٻيهر ڪوشش ڪريو</button></div>
        <div class="hm-cr" id="hmCr" dir="ltr"{!! empty($wx) ? ' hidden' : '' !!}>Weather: <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo.com</a></div>
      </div>
        @php
            $vac = (array) config('vacation', []);
            $vacOn = false;
            try {
                if (! empty($vac['start']) && ! empty($vac['end'])) {
                    $vacOn = now('Asia/Karachi')->between(\Carbon\Carbon::parse($vac['start'], 'Asia/Karachi')->startOfDay(), \Carbon\Carbon::parse($vac['end'], 'Asia/Karachi')->endOfDay());
                }
            } catch (\Throwable $e) { $vacOn = false; }
        @endphp
        @if ($vacOn)
            <div class="hm-vac sd">❄️ {{ $vac['message'] ?? 'موڪلن جون مبارڪون!' }}
                @if (! empty($vac['reopen']))<small>اسڪول کلڻ جي تاريخ: <span dir="ltr">{{ \Carbon\Carbon::parse($vac['reopen'])->format('d M Y') }}</span></small>@endif
            </div>
        @endif
    </div>
    @if (! empty($attT) && ! $vacOn)
        <div class="hm-lc">
            <h3 class="sd"><span class="hm-dot"></span>اڄ جي حاضري <small>({{ $attT['classes'] }} ڪلاس)</small></h3>
            <div class="hm-lg">
                <div><b>{{ $attT['present'] }}</b><span class="sd">حاضر</span></div>
                <div><b>{{ $attT['absent'] }}</b><span class="sd">غير حاضر</span></div>
                <div><b>{{ $attT['percent'] }}%</b><span class="sd">حاضري</span></div>
            </div>
        </div>
    @endif
    @if ($holN !== null)
        <div class="hm-lc hm-hol">
            <h3 class="sd">🗓️ ايندڙ موڪل</h3>
            <div class="big sd">{{ $holN === 0 ? 'اڄ موڪل آهي 🎉' : ($holN === 1 ? 'سڀاڻي موڪل آهي' : $holN.' ڏينهن باقي') }}</div>
            <div class="nm">{{ $nextHoliday->title }}</div>
            <div class="dt">{{ \Carbon\Carbon::parse(substr((string) $nextHoliday->date, 0, 10))->format('l, d M Y') }}</div>
        </div>
    @endif
</div>
@if ($fx)
<canvas class="hm-fx" id="hmFx" data-fx="{{ $fx }}" aria-hidden="true"></canvas>
<script>
(function () {
    var c = document.getElementById('hmFx');
    if (!c || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) { if (c) { c.remove(); } return; }
    var ctx = c.getContext('2d'), mode = c.getAttribute('data-fx'), W = 0, H = 0, P = [], raf = 0, t0 = Date.now(), dpr = Math.min(window.devicePixelRatio || 1, 2);
    var cols = ['#E53935', '#FDD835', '#43A047', '#1E88E5', '#8E24AA', '#FB8C00'];
    // fireworks: rockets rise and burst, with short trails; runs about a minute, then removes itself
    function fireworks() {
        var R = [], S = [], F = [], t = Date.now(), nextL = 0, dur = 60, gapA = 450, gapB = 900, small = innerWidth < 600,
            fc = ['#FF1744', '#FF9100', '#FFC400', '#00E676', '#2979FF', '#D500F9', '#00B8D4', '#FF4081'];
        function sz() { W = innerWidth; H = innerHeight; c.width = W * dpr; c.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); small = W < 600; }
        function pick() { return fc[(Math.random() * fc.length) | 0]; }
        function burst(x, y, col) {
            var n = (small ? 34 : 52) + ((Math.random() * 20) | 0), mix = Math.random() < 0.35, kind = Math.random(), i, a, sp;
            F.push({ x: x, y: y, l: 1, c: col });
            if (kind < 0.18) {
                for (i = 0; i < 40; i++) {
                    a = 6.2832 * i / 40; sp = 0.19;
                    S.push({ x: x, y: y, vx: 16 * Math.pow(Math.sin(a), 3) * sp, vy: -(13 * Math.cos(a) - 5 * Math.cos(2 * a) - 2 * Math.cos(3 * a) - Math.cos(4 * a)) * sp, l: 1, d: 0.012, c: '#FF4081', g: 0.022 });
                }
                return;
            }
            for (i = 0; i < n; i++) {
                a = 6.2832 * i / n + Math.random() * 0.1; sp = kind < 0.45 ? 3.4 : 1.2 + Math.random() * 3.4;
                S.push({ x: x, y: y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, l: 1, d: 0.011 + Math.random() * 0.009, c: mix ? pick() : col, k: Math.random() < 0.12 });
            }
        }
        function f() {
            var el = (Date.now() - t) / 1000;
            if (el > dur + 15 || (el > dur && !R.length && !S.length)) { c.remove(); raf = 0; return; }
            ctx.globalCompositeOperation = 'destination-out'; ctx.fillStyle = 'rgba(0,0,0,.2)'; ctx.fillRect(0, 0, W, H);
            ctx.globalCompositeOperation = 'source-over';
            if (el < dur && Date.now() > nextL) {
                R.push({ x: W * (0.1 + Math.random() * 0.8), y: H, ty: H * (0.12 + Math.random() * 0.36), vy: -(H / 75 + Math.random() * 3), c: pick() });
                nextL = Date.now() + gapA + Math.random() * gapB;
            }
            for (var i = R.length - 1; i >= 0; i--) {
                var r = R[i]; r.y += r.vy; r.vy += 0.05;
                ctx.fillStyle = r.c; ctx.beginPath(); ctx.arc(r.x, r.y, 2.2, 0, 6.2832); ctx.fill();
                if (r.vy > -1.2 || r.y <= r.ty) { burst(r.x, r.y, r.c); R.splice(i, 1); }
            }
            for (var m = F.length - 1; m >= 0; m--) {
                var fl = F[m], gr = ctx.createRadialGradient(fl.x, fl.y, 0, fl.x, fl.y, 90 * fl.l + 20);
                gr.addColorStop(0, 'rgba(255,255,255,' + (0.55 * fl.l) + ')'); gr.addColorStop(0.35, fl.c + '55'); gr.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.globalAlpha = Math.max(0, fl.l); ctx.fillStyle = gr; ctx.beginPath(); ctx.arc(fl.x, fl.y, 130, 0, 6.2832); ctx.fill();
                fl.l -= 0.12; if (fl.l <= 0) { F.splice(m, 1); }
            }
            for (var j = S.length - 1; j >= 0; j--) {
                var q = S[j]; q.x += q.vx; q.y += q.vy; q.vx *= 0.985; q.vy = q.vy * 0.985 + (q.g || 0.04); q.l -= q.d;
                if (q.k && q.l < 0.45 && Math.random() < 0.05) { S.push({ x: q.x, y: q.y, vx: (Math.random() - 0.5) * 1.6, vy: (Math.random() - 0.5) * 1.6, l: 0.5, d: 0.04, c: '#FFF3B0' }); q.k = false; }
                if (q.l <= 0) { S.splice(j, 1); continue; }
                ctx.globalAlpha = Math.min(1, q.l * 1.4); ctx.fillStyle = q.c;
                if (!small) { ctx.shadowColor = q.c; ctx.shadowBlur = 9; }
                ctx.beginPath(); ctx.arc(q.x, q.y, 1.2 + q.l * 1.6, 0, 6.2832); ctx.fill();
            }
            ctx.shadowBlur = 0; ctx.globalAlpha = 1;
            raf = requestAnimationFrame(f);
        }
        function go() { if (!raf) { raf = requestAnimationFrame(f); } }
        document.addEventListener('visibilitychange', function () { if (document.hidden) { cancelAnimationFrame(raf); raf = 0; } else { go(); } });
        addEventListener('resize', sz);
        // midnight: a bigger, faster show of about half a minute (also brings the canvas back if it had finished)
        window.hmFinale = function () { if (!c.parentNode) { document.body.appendChild(c); } t = Date.now(); dur = 30; gapA = 120; gapB = 260; nextL = 0; sz(); go(); };
        sz(); go();
    }
    if (mode === 'fireworks') { fireworks(); return; }
    function size() { W = innerWidth; H = innerHeight; c.width = W * dpr; c.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); }
    function make(top) {
        var o = { x: Math.random() * W, y: top ? -10 - Math.random() * H : Math.random() * H, r: 1.5 + Math.random() * 3, v: 0.5 + Math.random() * 1.1, p: Math.random() * 6.28, s: 0.01 + Math.random() * 0.02 };
        if (mode === 'confetti') { o.w = 6 + Math.random() * 5; o.h = 10 + Math.random() * 6; o.v = 1.5 + Math.random() * 2.2; o.c = cols[(Math.random() * cols.length) | 0]; o.a = Math.random() * 6.28; }
        if (mode === 'flags') { o.v = 0.7 + Math.random() * 0.8; o.f = 14 + Math.random() * 10; }
        return o;
    }
    function init() { size(); var n = Math.min(mode === 'confetti' ? 90 : 60, Math.floor(W / (mode === 'snow' ? 14 : 18))); P = []; for (var i = 0; i < n; i++) { P.push(make(false)); } }
    function frame() {
        ctx.clearRect(0, 0, W, H);
        var fade = 1;
        if (mode === 'confetti') { var el = (Date.now() - t0) / 1000; if (el > 30) { c.remove(); return; } if (el > 24) { fade = (30 - el) / 6; } }
        ctx.globalAlpha = fade;
        for (var i = 0; i < P.length; i++) {
            var o = P[i]; o.y += o.v; o.p += o.s; o.x += Math.sin(o.p) * (mode === 'snow' ? 0.6 : 1.1);
            if (o.y > H + 20) { if (mode === 'confetti' && fade < 1) { continue; } P[i] = make(true); o = P[i]; o.y = -12; }
            if (mode === 'snow') { ctx.beginPath(); ctx.fillStyle = 'rgba(255,255,255,.92)'; ctx.shadowColor = 'rgba(120,150,190,.55)'; ctx.shadowBlur = 3; ctx.arc(o.x, o.y, o.r, 0, 6.283); ctx.fill(); ctx.shadowBlur = 0; }
            else if (mode === 'confetti') { o.a += 0.08; ctx.save(); ctx.translate(o.x, o.y); ctx.rotate(o.a); ctx.fillStyle = o.c; ctx.fillRect(-o.w / 2, -o.h / 2, o.w, o.h * Math.abs(Math.cos(o.a * 0.6)) + 2); ctx.restore(); }
            else { ctx.font = o.f + 'px serif'; ctx.fillText('🇵🇰', o.x, o.y); }
        }
        ctx.globalAlpha = 1;
        raf = requestAnimationFrame(frame);
    }
    function start() { if (!raf) { raf = requestAnimationFrame(frame); } }
    function stop() { if (raf) { cancelAnimationFrame(raf); raf = 0; } }
    document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });
    addEventListener('resize', function () { size(); });
    init(); start();
})();
</script>
@endif
<script>
(function () {
    var hm = document.getElementById('hmHM'), sc = document.getElementById('hmS'), ap = document.getElementById('hmAP'), dt = document.getElementById('hmDate');
    if (!hm || !window.Intl) { return; }
    try {
        var tf = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Karachi', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        var df = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Karachi', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
        function tick() {
            var p = {}; tf.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
            hm.textContent = p.hour + ':' + p.minute; sc.textContent = ':' + p.second; ap.textContent = (p.dayPeriod || '').toUpperCase();
            dt.textContent = df.format(new Date());
        }
        tick(); setInterval(tick, 1000);
    } catch (e) {}
})();

// Weather of the place where the visitor is: the browser asks for the location by itself (and remembers a "no"),
// then takes the weather and the place name straight from Open-Meteo / BigDataCloud. Nothing goes to our server.
// Until then (or if refused) the weather of Garho is shown.
(function () {
    var box = document.getElementById('hmWx'), E = document.getElementById('hmWxE'), T = document.getElementById('hmWxT'),
        L = document.getElementById('hmWxL'), P = document.getElementById('hmWxP'), N = document.getElementById('hmWxN'),
        cr = document.getElementById('hmCr'), msg = document.getElementById('hmWxMsg'), btn = document.getElementById('hmWxBtn');
    if (!box || !btn) { return; }
    var CK = 'hmWxC', DK = 'hmWxD', FRESH = 30 * 60 * 1000, DENIED = 7 * 24 * 3600 * 1000, busy = false;
    function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function put(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    function del(k) { try { localStorage.removeItem(k); } catch (e) {} }
    function label(c) {
        if (c === 0) { return ['صاف آسمان', '☀️']; }
        if (c === 1 || c === 2) { return ['گهڻو ڪري صاف', '🌤️']; }
        if (c === 3) { return ['ڪڪرن وارو', '☁️']; }
        if (c === 45 || c === 48) { return ['ڌنڌ', '🌫️']; }
        if (c >= 51 && c <= 57) { return ['هلڪي برسات', '🌦️']; }
        if ((c >= 61 && c <= 67) || (c >= 80 && c <= 82)) { return ['برسات', '🌧️']; }
        if (c >= 95) { return ['گجگوڙ سان برسات', '⛈️']; }
        return ['موسم', '🌡️'];
    }
    function note(text, bad) { msg.textContent = text; msg.className = 'hm-wxm sd' + (bad ? ' bad' : ''); }
    function show(d) {
        var c = d.cur, l = label(Number(c.weather_code) || 0);
        E.textContent = l[1]; T.textContent = Math.round(c.temperature_2m) + '°C'; L.textContent = l[0];
        P.textContent = d.place || (d.lat.toFixed(2) + ', ' + d.lon.toFixed(2));
        N.textContent = '· 💧 ' + Math.round(c.relative_humidity_2m) + '% · 💨 ' + Math.round(c.wind_speed_10m) + ' km/h';
        box.hidden = false; cr.hidden = false; btn.hidden = true; note('', false);
    }
    function getJson(u) { return fetch(u).then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); }); }
    function locate() {
        if (busy) { return; }
        if (!navigator.geolocation || !window.fetch) { return; }
        busy = true; btn.hidden = true; note('جاءِ ڳولي رهيا آهيون…', false);
        navigator.geolocation.getCurrentPosition(function (pos) {
            var lat = pos.coords.latitude, lon = pos.coords.longitude, la = lat.toFixed(4), lo = lon.toFixed(4);
            var w = getJson('https://api.open-meteo.com/v1/forecast?latitude=' + la + '&longitude=' + lo +
                '&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code&timezone=auto');
            var g = getJson('https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=' + la + '&longitude=' + lo + '&localityLanguage=sd')
                .then(function (j) { return (j && (j.city || j.locality || j.principalSubdivision)) || null; }, function () { return null; });
            Promise.all([w, g]).then(function (r) {
                if (!r[0] || !r[0].current) { throw new Error('data'); }
                var d = { t: Date.now(), lat: lat, lon: lon, place: r[1], cur: r[0].current };
                put(CK, JSON.stringify(d)); del(DK); busy = false; show(d);
            }).catch(function () { busy = false; note('توهان جي جاءِ جو موسم هينئر نٿو ملي. ڳاڙهو جو موسم ڏيکاريل آهي.', true); btn.hidden = false; });
        }, function (err) {
            busy = false;
            if (err && err.code === 1) { put(DK, String(Date.now())); note('جاءِ جي اجازت بند آهي، تنهن ڪري ڳاڙهو جو موسم ڏيکاريل آهي.', true); }
            else { note('توهان جي جاءِ معلوم نه ٿي سگهي. ڳاڙهو جو موسم ڏيکاريل آهي.', true); btn.hidden = false; }
        }, { timeout: 10000, maximumAge: 600000 });
    }
    btn.addEventListener('click', function () { del(DK); locate(); });

    // 1) a recent result of this visitor: show it at once, no questions asked
    var c = null; try { c = JSON.parse(get(CK) || 'null'); } catch (e) { c = null; }
    if (c && c.cur && c.t && Date.now() - c.t < FRESH) { show(c); return; }
    // 2) refused lately: do not ask again
    var dn = Number(get(DK) || 0);
    if (dn && Date.now() - dn < DENIED) { note('جاءِ جي اجازت بند آهي، تنهن ڪري ڳاڙهو جو موسم ڏيکاريل آهي.', true); return; }
    // 3) ask the browser (it shows its own permission question the first time)
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(function (st) {
            if (st.state === 'denied') { put(DK, String(Date.now())); note('جاءِ جي اجازت بند آهي، تنهن ڪري ڳاڙهو جو موسم ڏيکاريل آهي.', true); } else { locate(); }
        }, locate);
    } else { locate(); }
})();
</script>

@if (($papers ?? collect())->isNotEmpty())
<div class="hm-sec">
    <div class="hm-head"><small>EXAMS</small><h2>ايندڙ پيپر</h2></div>
    <div class="hm-lead">@include('pages._upcoming-papers', ['papers' => $papers, 'showClass' => true])</div>
</div>
@endif

<div class="hm-sec">
    <div class="hm-head"><small>SNAPSHOT</small><h2 class="sd">شاگردن جو تعداد ۽ ٽاپرز</h2></div>
    <div class="hm-two">
        <div class="hm-green">
            <div style="display:flex;justify-content:space-between;align-items:center"><h3 class="sd">ڪلاس وار تعداد</h3><span class="tot sd">ڪل {{ $classCounts->sum() }}</span></div>
            @php $max = max(1, $classCounts->max()); @endphp
            @foreach ($classCounts as $cls => $n)
                <div class="hm-bar"><b class="sd">ڪلاس {{ $cls }}</b><i style="width: {{ max(4, round($n / $max * 62)) }}%"></i><span>{{ $n }}</span></div>
            @endforeach
        </div>
        <div class="hm-white">
            <h3 class="sd">ڪلاس ٽاپرز 🏆</h3>
            @if (!empty($info->current_exam_title) || !empty($info->current_exam_year))
                <div style="font-family:'JetBrains Mono',monospace;font-size:12px;color:#B98D08;margin-bottom:12px">{{ $info->current_exam_title ?: 'Annual Examination' }} {{ $info->current_exam_year }} Result</div>
            @endif
            <p class="sd" style="color:#66736D">ڪلاس وار ٽاپرز ڏسڻ لاءِ هيٺ ڏنل بٽڻ دٻايو.</p>
            <a class="hm-all sd" href="{{ route('public.toppers', [], false) }}">ٽاپرز ڏسو &larr;</a>
        </div>
    </div>
</div>

<div class="hm-sec">
    <div class="hm-head"><small>WHY CHOOSE US</small><h2 class="sd">هر ٻار لاءِ بهترين ماحول</h2></div>
    <div class="hm-feat">
        <div class="hm-fc" style="--c:#D9A91A;--t:#FCEAE1"><div class="ico">📚</div><b>Quality Education</b><div class="sd">سنڌ ٽيڪسٽ بڪ بورڊ نصاب سان تجربيڪار استاد</div></div>
        <div class="hm-fc" style="--c:#0B7A5B;--t:#E4F3F1"><div class="ico">🛡️</div><b>Safe Environment</b><div class="sd">هر ٻار لاءِ محفوظ ۽ دوستيءَ ڀريو ماحول</div></div>
        <div class="hm-fc" style="--c:#D9A91A;--t:#FDF1E1"><div class="ico">🏆</div><b>Co-Curricular Activities</b><div class="sd">راند روند، فن ۽ اضافي سرگرميون</div></div>
        <div class="hm-fc" style="--c:#075C42;--t:#E7EEEC"><div class="ico">🎓</div><b>Free Government Education</b><div class="sd">سنڌ حڪومت جي تحت مفت تعليم</div></div>
    </div>
</div>

<div class="hm-sec">
    <div class="hm-label">DIGITAL SCHOOL</div>
    <h2 style="font-family:'Baloo 2','CustomSindhi','Noto Naskh Arabic',serif;font-size:28px;font-weight:800;color:#075C42;margin:4px 0 0">A School Powered by Technology</h2>
    <p style="color:#66736D;font-size:14px;max-width:650px">A complete digital school experience — connecting teachers, students and parents through practical tools.</p>
    <div class="hm-mod">
        <a class="hm-m" href="{{ route('go', 'attendance', false) }}"><i class="g">✓</i>Smart Attendance</a>
        <a class="hm-m" href="{{ route('go', 'register', false) }}"><i>👥</i>Student Register</a>
        <a class="hm-m" href="{{ route('go', 'homework', false) }}"><i>📚</i>E-Homework</a>
        <a class="hm-m" href="{{ route('go', 'bookbank', false) }}"><i>📖</i>Book Bank</a>
        <a class="hm-m" href="{{ route('public.results', [], false) }}"><i>🏆</i>Results</a>
        <a class="hm-m" href="{{ route('public.id-cards', [], false) }}"><i>🪪</i>ID Cards</a>
        <a class="hm-m" href="{{ route('public.admit-card', [], false) }}"><i>🎫</i>Admit Cards</a>
        <a class="hm-m" href="{{ route('public.lookup', [], false) }}"><i class="g">📱</i>Parent Portal</a>
    </div>
</div>

<div class="hm-two hm-sec">
    <div class="hm-dark">
        <span class="hm-label">SMART ATTENDANCE</span>
        <h2>Attendance, made effortless.</h2>
        <p>QR ID Scan · Face Time In/Out · Leave Requests</p>
        <div style="margin-top:18px">
            <span class="hm-chip">Face Check-In</span><span class="hm-chip">QR Scan</span><span class="hm-chip">Absentees</span><span class="hm-chip">Leave</span>
        </div>
    </div>
    <div class="hm-soft">
        <span class="hm-label">PARENT PORTAL</span>
        <h2>Parents Are Always Connected</h2>
        <p>Attendance, today's homework, academic progress and leave applications in one place.</p>
        <div style="margin-top:14px">
            <span class="hm-chip">Attendance</span><span class="hm-chip">Today's Homework</span><span class="hm-chip">Academic Progress</span><span class="hm-chip">Results</span>
        </div>
        <a class="go" href="{{ route('public.lookup', [], false) }}">Open Parent Portal &rarr;</a>
    </div>
</div>

@if (!empty($awards))
<div class="hm-sec">
    <div class="hm-head"><small>REGULAR &amp; PUNCTUAL</small><h2>Star of the Month</h2></div>
    <div class="hm-aw">
        @foreach (['student' => 'STUDENT OF THE MONTH', 'teacher' => 'TEACHER OF THE MONTH'] as $kind => $title)
            @if (!empty($awards[$kind]))
                @php $a = $awards[$kind]; @endphp
                <div class="hm-awc">
                    @if (!empty($a['photo']))<img src="{{ $a['photo'] }}" alt="{{ $a['name'] }}" loading="lazy">@else<div class="ph">&#127942;</div>@endif
                    <div><small>&#127942; {{ $title }} &middot; {{ strtoupper($a['month']) }}</small><b>{{ $a['name'] }}</b><span>{{ $kind === 'student' ? 'Class '.$a['label'] : $a['label'] }}</span></div>
                </div>
            @endif
        @endforeach
    </div>
</div>
@endif

@if (!empty($wotd))
<div class="hm-sec">
    <a class="hm-wotd" href="{{ route('public.word', [], false) }}">
        <div><small>WORD OF THE DAY</small><b>{{ $wotd['word'] }}</b><div>{{ $wotd['meaning'] }}</div></div>
        <span>Make a sentence &middot; جملو ٺاهيو &rarr;</span>
    </a>
</div>
@endif

@if (count($team))
<div class="hm-sec">
    <div class="hm-head"><small>MEET THE TEAM</small><h2 class="sd">اسان جا استاد</h2></div>
    <div class="hm-team">
        @foreach ($team as $t)
            <div class="hm-t">
                <div class="av">@if (!empty($t->photo_url))<img src="{{ $t->photo_url }}" alt="{{ $t->name }}" loading="lazy">@else<div class="ph">{{ mb_substr($t->name, 0, 1) }}</div>@endif</div>
                <b>{{ $t->name }}</b>
                @if (!empty($t->subject))<span class="sub">{{ $t->subject }}</span>@endif
                @if (!empty($t->intro_line))<p>&ldquo;{{ $t->intro_line }}&rdquo;</p>@endif
                <a href="{{ route('public.staff', [], false) }}">View Details &rarr;</a>
            </div>
        @endforeach
    </div>
    @if ($teachers > 6)<div style="text-align:center;margin-top:22px"><a class="hm-all" href="{{ route('public.staff', [], false) }}">View All Teachers</a></div>@endif
</div>
@endif

@php
    $leaders = [];
    foreach ([['minister', 'وزير تعليم', 'Minister for Education, Sindh'], ['secretary', 'سيڪريٽري', 'Secretary School Education, Sindh'], ['deo', 'ڊي اي او', 'District Education Officer'], ['teo', 'ٽي اي او', 'Taluka Education Officer'], ['principal', 'هيڊ ماستر', 'Head Master']] as [$k, $tab, $full]) {
        $m = $info->{$k.'_message'} ?? null;
        if (!empty($m)) { $leaders[] = ['tab' => $tab, 'name' => $info->{$k.'_name'} ?? '', 'photo' => $info->{$k.'_photo_url'} ?? '', 'msg' => $m]; }
    }
@endphp
@if (count($leaders))
<div class="hm-sec">
    <div class="hm-lead" id="hmLead">
        <div class="hm-label sd" style="color:#B98D08">اڳواڻن جا پيغام</div>
        <div class="hm-tabs">
            @foreach ($leaders as $i => $l)<button type="button" data-lt="{{ $i }}" class="sd {{ $i === 0 ? 'on' : '' }}">{{ $l['tab'] }}</button>@endforeach
        </div>
        @foreach ($leaders as $i => $l)
            <div class="hm-lp{{ $i === 0 ? ' on' : '' }}" data-lp="{{ $i }}">
                <div class="ph">@if ($l['photo'])<img src="{{ $l['photo'] }}" alt="">@else 👤 @endif</div>
                <div>
                    @php $short = \Illuminate\Support\Str::limit($l['msg'], 170); @endphp
                    @if (mb_strlen($l['msg']) > 170)
                        <details><summary style="list-style:none"><q>{{ $short }}</q><span class="sd" style="color:#0B7A5B;font-weight:700;font-size:13px">وڌيڪ پڙهو &#9660;</span></summary><q>{{ $l['msg'] }}</q></details>
                    @else
                        <q>{{ $l['msg'] }}</q>
                    @endif
                    @if ($l['name'])<div class="who">&mdash; {{ $l['name'] }}</div>@endif
                </div>
            </div>
        @endforeach
        <div class="hm-dots" id="hmDots">@foreach ($leaders as $i => $l)<i data-ld="{{ $i }}" class="{{ $i === 0 ? 'on' : '' }}"></i>@endforeach</div>
    </div>
</div>
<script>
(function () {
    var tabs = document.querySelectorAll('[data-lt]'), panes = document.querySelectorAll('[data-lp]'), dots = document.querySelectorAll('[data-ld]');
    var cur = 0, timer = null, box = document.getElementById('hmLead');
    function show(i) {
        cur = i;
        tabs.forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-lt') === String(i)); });
        panes.forEach(function (p) { p.classList.toggle('on', p.getAttribute('data-lp') === String(i)); });
        dots.forEach(function (d) { d.classList.toggle('on', d.getAttribute('data-ld') === String(i)); });
    }
    function start() {
        stop();
        if (tabs.length < 2) { return; }
        timer = setInterval(function () { show((cur + 1) % tabs.length); }, 7000);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    tabs.forEach(function (b) { b.addEventListener('click', function () { show(parseInt(b.getAttribute('data-lt'), 10)); start(); }); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-ld'), 10)); start(); }); });
    if (box) {
        box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', start);
        box.addEventListener('touchstart', stop, { passive: true }); box.addEventListener('touchend', start, { passive: true });
        box.addEventListener('toggle', function (e) { if (e.target.open) { stop(); } else { start(); } }, true);
    }
    start();
})();
</script>
@endif

<div class="hm-sec hm-faq">
    <div class="hm-head"><small>FAQ</small><h2 class="sd">عام سوال</h2></div>
    <div class="hm-faqbox">
        <details><summary class="sd">ٻار جو نتيجو ڪيئن ڏسجي؟</summary>
            <p class="sd"><a href="{{ route('public.lookup', [], false) }}">Parent Portal</a> کوليو، ٻار جو GR نمبر ۽ تاريخ ولادت (اسڪول رڪارڊ موجب) لکو ۽ Search دٻايو. نتيجو تڏهن نظر ايندو جڏهن ڪلاس جو نتيجو شايع ٿي چڪو هجي.</p></details>
        <details><summary class="sd">GR نمبر ۽ تاريخ ولادت سان به ٻار نه ٿو ملي؟</summary>
            <p class="sd">تاريخ ولادت 2013-05-21 يا 21-05-2013 جهڙي فارميٽ ۾ لکو. ٻئي ڳالهيون اسڪول جي رڪارڊ ۾ درج ٿيل هجن. ڪيترائي غلط ڪوششون ڪرڻ تي حفاظت خاطر 15 منٽ لاءِ بند ٿي ويندو، ان کان پوءِ ٻيهر ڪوشش ڪريو. جيڪڏهن رڪارڊ ۾ غلطي آهي ته ڪلاس ٽيچر يا هيڊ ماستر سان ملو.</p></details>
        <details><summary class="sd">نتيجو ڪيئن شيئر ڪجي؟</summary>
            <p class="sd">ٻار جي نتيجي هيٺان "نتيجو ڪاپي ڪريو" يا "WhatsApp تي موڪليو" بٽڻ دٻايو. ٻارن جو GR نمبر ۽ تاريخ ولادت ان ۾ شامل نه ٿيندا.</p></details>
        <details><summary class="sd">موڪل جي درخواست ڪٿان ڏجي؟</summary>
            <p class="sd"><a href="{{ route('public.lookup', [], false) }}">Parent Portal</a> ۾ ٻار جو تفصيل کولي Leave Application فارم ڀريو. پويون درخواستون ۽ انهن جي حالت به اتي ڏسي سگهجي ٿي.</p></details>
        <details><summary class="sd">حاضري، هوم ورڪ ۽ ايندڙ پيپر ڪٿي ڏسجن؟</summary>
            <p class="sd"><a href="{{ route('public.lookup', [], false) }}">Parent Portal</a> ۾ ٻار جي حاضري، اڄ جو هوم ورڪ ۽ ايندڙ پيپر هڪ ئي جاءِ تي ملن ٿا.</p></details>
        <details><summary class="sd">ID ڪارڊ، رول نمبر سلپ ۽ ڊيٽ شيٽ ڪٿان ملندا؟</summary>
            <p class="sd"><a href="{{ route('public.id-cards', [], false) }}">ID Cards</a>، <a href="{{ route('public.admit-card', [], false) }}">Admit Cards</a> ۽ <a href="{{ route('public.datesheet', [], false) }}">Date Sheet</a> صفحن تان.</p></details>
        <details><summary class="sd">ڪو مسئلو يا صلاح هجي ته؟</summary>
            <p class="sd"><a href="{{ route('public.feedback', [], false) }}">Feedback</a> صفحي تي لکي موڪليو.</p></details>
    </div>
</div>

@if (count($events))
    <h2>ايندڙ ايونٽس</h2>
    <div class="card">
        @foreach ($events as $e)
            <div class="row"><b>{{ $e->title ?? ($e->name ?? '') }}</b><br><small>{{ substr($e->date ?? '', 0, 10) }}</small></div>
        @endforeach
    </div>
@endif

@if (count($photos))
    <h2>Gallery</h2>
    <style>
        .gs{position:relative;max-width:760px;margin:0 auto 12px;border-radius:14px;overflow:hidden;background:#0B3D26;aspect-ratio:16/9;box-shadow:0 6px 20px rgba(0,0,0,.18)}
        .gs .sl{position:absolute;inset:0;opacity:0;transition:opacity .7s;display:flex;align-items:center;justify-content:center}
        .gs .sl.on{opacity:1}
        .gs .sl img{width:100%;height:100%;object-fit:cover}
        .gs .cap{position:absolute;left:0;right:0;bottom:0;padding:22px 14px 10px;color:#fff;font-size:14px;background:linear-gradient(transparent,rgba(0,0,0,.65))}
        .gs .nv{position:absolute;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;border-radius:50%;background:rgba(255,255,255,.85);color:#0B3D26;font-size:22px;cursor:pointer;z-index:2}
        .gs .pv{left:8px}.gs .nx{right:8px}
        .gs .dots{position:absolute;bottom:8px;right:12px;display:flex;gap:6px;z-index:2}
        .gs .dots i{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.5);cursor:pointer}
        .gs .dots i.on{background:#DBB43C}
    </style>
    <div class="gs" id="gs">
        @foreach ($photos as $i => $p)
            <div class="sl{{ $i === 0 ? ' on' : '' }}">
                <img src="{{ $p->url ?? ($p->image_url ?? ($p->photo_url ?? '')) }}" alt="{{ $p->caption ?? '' }}" @if ($i > 0) loading="lazy" @endif>
                @if (!empty($p->caption))<div class="cap">{{ $p->caption }}</div>@endif
            </div>
        @endforeach
        @if (count($photos) > 1)
            <button type="button" class="nv pv" aria-label="Previous">&#8249;</button>
            <button type="button" class="nv nx" aria-label="Next">&#8250;</button>
            <div class="dots">@foreach ($photos as $i => $p)<i class="{{ $i === 0 ? 'on' : '' }}"></i>@endforeach</div>
        @endif
    </div>
    @if (count($photos) > 1)
    <script>
    (function () {
        var box = document.getElementById('gs'), sl = box.querySelectorAll('.sl'), dots = box.querySelectorAll('.dots i'), i = 0, t, x0 = null;
        function go(n) { sl[i].classList.remove('on'); dots[i].classList.remove('on'); i = (n + sl.length) % sl.length; sl[i].classList.add('on'); dots[i].classList.add('on'); }
        function run() { clearInterval(t); t = setInterval(function () { go(i + 1); }, 4000); }
        box.querySelector('.pv').onclick = function () { go(i - 1); run(); };
        box.querySelector('.nx').onclick = function () { go(i + 1); run(); };
        dots.forEach(function (d, n) { d.onclick = function () { go(n); run(); }; });
        box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
        box.addEventListener('touchend', function (e) { if (x0 === null) { return; } var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { go(i + (dx < 0 ? 1 : -1)); run(); } x0 = null; }, { passive: true });
        run();
    })();
    </script>
    @endif
    <p><a href="{{ route('public.gallery', [], false) }}">سموري گيلري &rarr;</a> | <a href="{{ route('public.textbooks', [], false) }}">Textbooks</a> | <a href="{{ route('public.feedback', [], false) }}">Feedback</a></p>
@endif
<script defer src="{{ asset('js/home-fx.js') }}?v={{ @filemtime(public_path('js/home-fx.js')) }}"></script>
@endsection

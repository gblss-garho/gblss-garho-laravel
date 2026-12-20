@extends('layouts.portal')

@section('title', 'Notice Board')

@section('content')
    @php
        $logo = file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg'));
        $badge = fn ($t) => $t === 'urgent' ? ['🔴 Urgent', '#FCE4E4', '#9B1C1C'] : ($t === 'holiday' ? ['🏖️ Holiday', '#FCEBE6', '#8B2E2E'] : ['ℹ️ Notice', '#E8F1EA', '#0F5132']);
    @endphp
    <div class="hero-lk">
        <div class="ring"><img src="{{ $logo }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">Notice Board</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    @if ($pinned->isEmpty() && $recent->isEmpty() && $archive->isEmpty())
        <div class="lk-card sd">اڃا ڪو نوٽيس شامل نه ڪيو ويو آهي.</div>
    @endif

    @foreach ([['📌 ضروري نوٽيس', $pinned, true], ['نوان نوٽيس', $recent, false]] as [$heading, $rows, $isPin])
        @if ($rows->isNotEmpty())
            <h2>{{ $heading }}</h2>
            <div class="nb-list">
                @foreach ($rows as $n)
                    @php [$lbl, $bg, $fg] = $badge($n->type); @endphp
                    <article class="nb-card{{ $isPin ? ' nb-pin' : '' }}">
                        <div class="nb-top">
                            <span class="nb-date">{{ $n->date->format('d M Y') }}</span>
                            <span class="nb-badge" style="background:{{ $bg }};color:{{ $fg }}">{{ $lbl }}</span>
                            @if ($n->expires_on)<span class="nb-exp">تائين: {{ $n->expires_on->format('d M Y') }}</span>@endif
                        </div>
                        <p class="nb-text" dir="auto">{{ $n->text }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    @endforeach

    @if ($archive->isNotEmpty())
        <h2>Purane notices</h2>
        <div class="nb-list nb-old">
            @foreach ($archive as $n)
                <article class="nb-card">
                    <div class="nb-top"><span class="nb-date">{{ $n->date->format('d M Y') }}</span><span class="nb-exp">Expires / ختم: {{ $n->expires_on->format('d M Y') }}</span></div>
                    <p class="nb-text" dir="auto">{{ $n->text }}</p>
                </article>
            @endforeach
        </div>
        <div style="margin-top:12px">{{ $archive->links() }}</div>
    @endif

    <style>
        .nb-list { display:grid; gap:12px; }
        .nb-card { background:#fff; border:1px solid #EDE6D6; border-radius:16px; padding:14px 16px; box-shadow:0 4px 14px rgba(15,81,50,.06); }
        .nb-pin { border-color:#D9A91A; background:linear-gradient(180deg,#FFFBEF,#fff); box-shadow:0 6px 18px rgba(217,169,26,.18); }
        .nb-old .nb-card { opacity:.75; }
        .nb-top { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .nb-date { font-family:'JetBrains Mono',ui-monospace,monospace; font-size:12px; font-weight:600; background:#F5F1E6; color:#0F5132; padding:4px 10px; border-radius:999px; }
        .nb-badge { font-size:12px; font-weight:600; padding:4px 10px; border-radius:999px; }
        .nb-exp { font-size:12px; color:#7a6a4f; }
        .nb-text { margin:10px 0 0; font-size:15px; line-height:1.8; color:#1F2A24; white-space:pre-line; }
    </style>
@endsection

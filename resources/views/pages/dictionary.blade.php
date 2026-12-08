@extends('layouts.portal')

@section('title', 'Dictionary')

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .dc-wrap { min-width:0; max-width:100%; overflow-x:hidden; }
    .dc-input { width:100%; box-sizing:border-box; border-radius:16px; background:#F6F4EC; border:1.5px solid #E3DCC7; padding:14px 16px; font-size:16px; margin:0 0 10px; }
    .dc-chips { display:flex; gap:8px; overflow-x:auto; padding-bottom:6px; margin:0 0 10px; }
    .dc-chip { flex:none; border-radius:999px; padding:8px 14px; font-weight:600; font-size:13px; background:#EAF3EF; color:#0F5132; text-decoration:none; }
    .dc-chip.on { background:#0F5132; color:#fff; }
    .dc-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:12px; }
    .dc-card { background:#fff; border:1px solid #E9E2CC; border-radius:16px; padding:14px; box-shadow:0 6px 16px -8px rgba(15,81,50,.16); }
    .dc-top { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; color:#0F5132; }
    .dc-tag { font-size:11px; background:#FDF3D8; color:#8B7B1E; border-radius:999px; padding:2px 8px; white-space:nowrap; }
    .dc-ur { text-align:right; direction:rtl; font-size:20px; line-height:2.1; font-family:'Noto Nastaliq Urdu','CustomSindhi',serif; }
    .dc-sd { text-align:right; direction:rtl; font-size:18px; color:#0F5132; font-family:'CustomSindhi','Noto Naskh Arabic','Noto Serif',serif; }
    .dc-az { display:flex; flex-wrap:wrap; gap:5px; margin:0 0 12px; }
    .dc-az a, .dc-az span { min-width:30px; text-align:center; padding:6px 0; border-radius:8px; font-weight:700; font-size:14px; text-decoration:none; background:#EAF3EF; color:#0F5132; }
    .dc-az a.on { background:#C9A227; color:#1F2A24; } .dc-az span { opacity:.35; }
    .dc-tr { font-size:13px; margin:0 0 10px; } .dc-tr a { color:#0F5132; font-weight:600; }
    .dc-meta { color:#8B7B1E; font-size:13px; font-weight:600; margin:6px 0 10px; }
</style>
<div class="dc-wrap">
    <div class="page-title" data-n="10"><h1>Dictionary</h1></div>
    <p class="sd-note">English &harr; Urdu &harr; Sindhi &mdash; {{ $total }} words. English, Urdu ya Sindhi koi bhi lafz likh kar dhoondhen.</p>
    <form method="GET" action="{{ route('public.dictionary') }}">
        @if ($cat !== 'All')<input type="hidden" name="cat" value="{{ $cat }}">@endif
        @if ($letter !== '')<input type="hidden" name="letter" value="{{ $letter }}">@endif
        <input class="dc-input" type="search" name="q" value="{{ $q }}" placeholder="Search a word (English, Urdu or Sindhi)…" autocomplete="off">
    </form>
    @if ($q !== '')
        <p class="dc-tr">Lafz yahan na mile to Google Translate mein dekhen:
            <a target="_blank" rel="noopener" href="https://translate.google.com/?sl=auto&tl=ur&text={{ urlencode($q) }}&op=translate">Urdu</a> &middot;
            <a target="_blank" rel="noopener" href="https://translate.google.com/?sl=auto&tl=sd&text={{ urlencode($q) }}&op=translate">Sindhi</a> &middot;
            <a target="_blank" rel="noopener" href="https://translate.google.com/?sl=auto&tl=en&text={{ urlencode($q) }}&op=translate">English</a></p>
    @endif
    <div class="dc-az">
        <a class="{{ $letter === '' ? 'on' : '' }}" href="{{ route('public.dictionary', ['q' => $q, 'cat' => $cat === 'All' ? null : $cat]) }}">A-Z</a>
        @foreach (range('A', 'Z') as $L)
            @if (($counts[$L] ?? 0) > 0)
                <a class="{{ $letter === $L ? 'on' : '' }}" href="{{ route('public.dictionary', ['q' => $q, 'cat' => $cat === 'All' ? null : $cat, 'letter' => $L]) }}" title="{{ $counts[$L] }} words">{{ $L }}</a>
            @else
                <span>{{ $L }}</span>
            @endif
        @endforeach
    </div>
    <div class="dc-chips">
        <a class="dc-chip {{ $cat === 'All' ? 'on' : '' }}" href="{{ route('public.dictionary', ['q' => $q, 'letter' => $letter ?: null]) }}">All</a>
        @foreach ($cats as $c)
            <a class="dc-chip {{ $cat === $c ? 'on' : '' }}" href="{{ route('public.dictionary', ['q' => $q, 'cat' => $c, 'letter' => $letter ?: null]) }}">{{ $c }}</a>
        @endforeach
    </div>
    <p class="dc-meta">{{ $words->total() }} word{{ $words->total() === 1 ? '' : 's' }}</p>
    <div class="dc-grid">
        @forelse ($words as $w)
            <div class="dc-card">
                <div class="dc-top"><b>{{ $w->en }}</b><span class="dc-tag">{{ $w->cat }}</span></div>
                <div class="dc-ur">{{ $w->ur }}</div>
                @if ($w->sd !== '')<div class="dc-sd">{{ $w->sd }}</div>@endif
            </div>
        @empty
            <p>Koi lafz nahi mila. Spelling check karen, ya Admin se is lafz ko add karwayen.</p>
        @endforelse
    </div>
    <div style="margin-top:14px">{{ $words->links() }}</div>
</div>
@endsection

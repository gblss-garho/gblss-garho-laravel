@extends('layouts.portal')

@section('title', 'Date Sheet')

@section('content')
    <style>
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            header, .m-nav, .more-sheet, .more-backdrop, .site-foot, footer, .hero-lk, .ds-tools, .ajrak { display:none !important; }
            html, body { background:#fff !important; height:auto !important; min-height:0 !important; }
            main { padding:0 !important; margin:0 !important; }
            .lk-card { box-shadow:none !important; border:0 !important; margin:0 !important; padding:0 !important; break-inside:avoid; page-break-inside:avoid; }
            .lk-title { text-align:center; font-size:16px; margin:0 0 4px; }
            .ds-sheet table { font-size:13px; width:100%; }
            .ds-sheet th, .ds-sheet td { padding:5px 6px !important; font-size:13px !important; }
            .ds-sheet { zoom:1; }
        }
    </style>
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">ڊيٽ شيٽ — امتحانن جو شيڊيول</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    <style>
        .ds-tabs { display:flex; flex-wrap:wrap; justify-content:center; gap:8px; margin:0 0 18px; }
        .ds-tabs a { padding:9px 18px; border-radius:999px; background:#EAF3EF; color:#0F5132; text-decoration:none; font-weight:700; font-size:14px; }
        .ds-tabs a.on { background:#0F5132; color:#fff; box-shadow:0 6px 14px -6px rgba(15,81,50,.6); }
        .ds-tabs a.pr { background:#C9A227; color:#fff; }
    </style>
    <p class="ds-tools ds-tabs">
        <a href="{{ route('public.datesheet', [], false) }}" class="sd {{ $class === null ? 'on' : '' }}">سڀ ڪلاس</a>
        @foreach ($classes as $c)<a href="{{ route('public.datesheet', ['class' => $c], false) }}" class="{{ $class === $c ? 'on' : '' }}">Class {{ $c }}</a>@endforeach
        <a href="#" class="pr sd" onclick="window.print();return false">🖨️ پرنٽ</a>
    </p>

    @forelse ($sheets as $sheet)
        <div class="lk-card ds-sheet">
            @if ($sheet->notes)<p dir="auto" style="font-size:14px">{{ $sheet->notes }}</p>@endif
            @include('pages._datesheet-grid', ['sheet' => $sheet, 'classes' => $classes, 'class' => $class, 'today' => $today])
        </div>
    @empty
        <div class="lk-card sd" dir="rtl" style="text-align:center">اڃا ڪا ڊيٽ شيٽ جاري نه ٿي آهي.</div>
    @endforelse
@endsection

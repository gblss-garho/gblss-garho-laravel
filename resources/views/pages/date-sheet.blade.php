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
        <span class="pill">Date Sheet &mdash; Imtihan ka schedule</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    <p class="ds-tools" style="text-align:center">
        <a href="{{ route('public.datesheet', [], false) }}" style="{{ $class === null ? 'font-weight:bold' : '' }}">Sab classes</a>
        @foreach ($classes as $c) &middot; <a href="{{ route('public.datesheet', ['class' => $c], false) }}" style="{{ $class === $c ? 'font-weight:bold' : '' }}">Class {{ $c }}</a>@endforeach
        &middot; <a href="#" onclick="window.print();return false">🖨️ Print</a>
    </p>

    @forelse ($sheets as $sheet)
        <div class="lk-card ds-sheet">
            <div class="lk-title">{{ $sheet->title }}</div>
            @if ($sheet->notes)<p dir="auto" style="font-size:14px">{{ $sheet->notes }}</p>@endif
            @include('pages._datesheet-grid', ['sheet' => $sheet, 'classes' => $classes, 'class' => $class, 'today' => $today])
        </div>
    @empty
        <div class="lk-card">Abhi koi date sheet jari nahi hui.</div>
    @endforelse
@endsection

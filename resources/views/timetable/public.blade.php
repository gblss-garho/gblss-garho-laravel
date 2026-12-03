@extends('layouts.portal')

@section('title', 'Class Timetable')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/timetable.css') }}">
    <style>
        .tt-printall { display:none; }
        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            header, .m-nav, .more-sheet, .more-backdrop, .site-foot, footer, .hero-lk, .ajrak { display:none !important; }
            html, body { background:#fff !important; height:auto !important; min-height:0 !important; }
            main { padding:0 !important; margin:0 !important; }
            .tt-screen { display:none !important; }
            .tt-printall { display:block; }
            .tt-printall h2 { text-align:center; font-size:17px; margin:0 0 2px; }
            .tt-printall h1 { text-align:center; font-size:14px; margin:0 0 6px; }
            .tt-printall h3 { font-size:13px; margin:6px 0 2px; }
            .tt-printall .tt-t { font-size:10px; width:100%; }
            .tt-printall .tt-t th, .tt-printall .tt-t td { padding:2px 3px !important; line-height:1.15; }
            .tt-printall .tt-t td b { font-size:10.5px; }
            .tt-printall .tt-t small { font-size:8.5px; }
            .tt-printall .tt-today { background:transparent !important; }
            .tt-printall table { break-inside:avoid; page-break-inside:avoid; }
        }
    </style>
    <div class="tt-printall">
        <h2>{{ \Illuminate\Support\Facades\DB::table('school_info')->value('name') ?: 'Government Boys Lower Secondary School Garho' }}</h2>
        <h1>School Time Table</h1>
        @foreach ($allGrids as $c => $g)
            <h3>Class {{ $c }}</h3>
            @include('timetable._grid', ['mode' => 'class', 'grid' => $g])
        @endforeach
    </div>
    <div class="tt tt-screen">
        <h1 style="margin:4px 0 2px">Class Timetable</h1>
        <p class="tt-note sd">ڪلاس جو هفتيوار ٽائم ٽيبل.</p>
        <form method="GET" action="{{ route('public.timetable', [], false) }}" class="tt-pick no-print">
            <label>Class
                <select name="class" onchange="this.form.submit()">
                    @foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>{{ $c }}</option>@endforeach
                </select>
            </label>
            <button class="tt-btn alt" type="button" onclick="window.print()">Print</button>
        </form>
        <h3 class="tt-title">Class {{ $class }}</h3>
        @include('timetable._grid', ['mode' => 'class'])
    </div>
@endsection

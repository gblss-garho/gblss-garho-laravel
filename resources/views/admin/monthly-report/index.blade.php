@extends('layouts.portal')

@section('title', 'Monthly Report')

@section('content')
    <style>
        .mr { width:100%; border-collapse:collapse; font-size:14px; margin:6px 0 14px; background:#fff; }
        .mr th, .mr td { border:1px solid #d9d9d9; padding:6px 8px; text-align:left; }
        .mr th { background:#0F5132; color:#fff; } .mr tr.tot td { font-weight:700; background:#f3efe0; }
        .note { font-size:12.5px; color:#666; }
        .mr.grid td, .mr.grid th { text-align:center; padding:4px 5px; font-size:12px; } .mr.grid td:first-child { text-align:left; }
        .c-A { background:#fde8e6; color:#a1281c; font-weight:700; } .c-V { background:#e8f1ff; } .c-T { background:#fff4d6; } .c-O { color:#bbb; }
        .mtabs a { display:inline-block; padding:6px 14px; border-radius:999px; background:#e8efe9; color:#0F5132; text-decoration:none; font-weight:700; margin:0 4px 6px 0; } .mtabs a.on { background:#0F5132; color:#fff; }
    </style>
    <div class="page-title"><h1>Monthly Report</h1></div>
    <p class="sd sd-note">مهيني جي رپورٽ: شاگرد، حاضري، اسٽاف ۽ موڪلون هڪ صفحي تي.</p>
    <div class="mtabs">
        <a href="{{ $base }}?month={{ $month }}" class="{{ $view === 'summary' ? 'on' : '' }}">Summary</a>
        <a href="{{ $base }}?month={{ $month }}&view=students" class="{{ $view === 'students' ? 'on' : '' }}">Students</a>
        <a href="{{ $base }}?month={{ $month }}&view=staff" class="{{ $view === 'staff' ? 'on' : '' }}">Staff</a>
    </div>
    <form method="GET" action="{{ $base }}" style="margin:8px 0">
        <input type="hidden" name="view" value="{{ $view }}"><label>Month <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></label>
        <a href="{{ $base }}?month={{ $month }}&view={{ $view }}&print=1" target="_blank" class="btn">Print / PDF</a>
        <a href="{{ $base }}/csv?month={{ $month }}&view={{ $view }}" class="btn">Excel (CSV)</a>
    </form>
    <h2>{{ $label }}</h2>
    <div style="overflow-x:auto">@include('admin.monthly-report._body')</div>
@endsection

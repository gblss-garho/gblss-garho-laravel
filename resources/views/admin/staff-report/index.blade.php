@extends('layouts.portal')

@section('title', 'Staff Performance Report')

@section('content')
    <style>
        .pr { width:100%; border-collapse:collapse; font-size:14px; background:#fff; margin:8px 0; }
        .pr th, .pr td { border:1px solid #d9d9d9; padding:6px 8px; text-align:left; } .pr th { background:#0F5132; color:#fff; }
        .lv-good { color:#1b7a4d; font-weight:700; } .lv-mid { color:#b7791f; font-weight:700; } .lv-bad { color:#c0392b; font-weight:700; } .lv-none { color:#888; }
    </style>
    <div class="page-title"><h1>Staff Performance Report</h1></div>
    <p class="sd sd-note">اسٽاف جي ماھوار ڪارڪردگي: حاضري، وقت جي پابندي ۽ موڪلون، هر استاد جو الڳ صفحو.</p>
    <form method="GET" action="{{ $base }}" class="card" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
        <label>Month <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></label>
        <a class="btn" target="_blank" href="{{ $base }}/print?month={{ $month }}">Print all staff</a>
    </form>
    <h2>{{ $label }}</h2>
    <div style="overflow-x:auto"><table class="pr">
        <tr><th>#</th><th>Name</th><th>Designation</th><th>Present</th><th>Late</th><th>Leave</th><th>Absent</th><th>Att. %</th><th></th></tr>
        @foreach ($items as $i => $r)
            @php $t = $r['teacher']; $tone = ! $r['enough'] ? 'none' : (($r['pct'] ?? 0) >= 85 ? 'good' : (($r['pct'] ?? 0) >= 70 ? 'mid' : 'bad')); @endphp
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $t->name }}</td><td>{{ $t->designation }}</td>
                <td>{{ $r['present'] }}</td><td>{{ $r['late'] }}</td><td>{{ $r['leave'] }}</td><td>{{ $r['absent'] }}</td>
                <td class="lv-{{ $tone }}">{{ $r['pct'] === null ? '—' : $r['pct'].'%' }}</td>
                <td><a target="_blank" href="{{ $base }}/print?month={{ $month }}&teacher={{ $t->id }}">Print</a></td>
            </tr>
        @endforeach
    </table></div>
    <p style="font-size:12.5px;color:#666">Att. % = Present (including late) ÷ (Present + Absent). Approved leave is not counted as absent. Grey = fewer than 5 days counted so far.</p>
@endsection

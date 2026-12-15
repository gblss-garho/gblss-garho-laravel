@extends('layouts.portal')

@section('title', 'Student Progress Report')

@section('content')
    <style>
        .pr { width:100%; border-collapse:collapse; font-size:14px; background:#fff; margin:8px 0; }
        .pr th, .pr td { border:1px solid #d9d9d9; padding:6px 8px; text-align:left; } .pr th { background:#0F5132; color:#fff; }
        .lv-regular { color:#1b7a4d; font-weight:700; } .lv-average { color:#b7791f; font-weight:700; } .lv-irregular { color:#c0392b; font-weight:700; }
        .pr-filter { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:8px; align-items:end; }
    </style>
    <div class="page-title"><h1>Student Progress Report</h1></div>
    <p class="sd sd-note">شاگردن جي مهيني جي ترقي: حاضري، امتحان جا نمبر ۽ ريمارڪس، هر شاگرد جو الڳ صفحو.</p>

    <form method="GET" action="{{ $base }}" class="card pr-filter">
        <label>Class <select name="class" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>{{ $c }}</option>@endforeach</select></label>
        <label>Month <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></label>
        <label>Exam marks
            <select name="exam" onchange="this.form.submit()">
                <option value="">— Attendance only —</option>
                @foreach ($exams as $e)<option value="{{ $e }}" @selected($e === $exam)>{{ $e }}</option>@endforeach
            </select>
        </label>
        <input type="hidden" name="year" value="{{ $year }}">
        <div><a class="btn" target="_blank" href="{{ $base }}/print?class={{ urlencode($class) }}&month={{ $month }}&year={{ urlencode($year) }}&exam={{ urlencode($exam) }}">Print whole class</a></div>
    </form>

    <h2>Class {{ $class }} &mdash; {{ $label }} <small style="font-weight:400">({{ $days }} school days with attendance)</small></h2>
    <div style="overflow-x:auto"><table class="pr">
        <tr><th>#</th><th>GR</th><th>Name</th><th>Present</th><th>Absent</th><th>Att. %</th>@if ($exam !== '')<th>Marks %</th><th>Result</th>@endif<th></th></tr>
        @foreach ($items as $i => $it)
            @php $a = $it['att']; $m = $it['mark']; @endphp
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $it['student']->gr_number }}</td><td>{{ $it['student']->name }}</td>
                <td>{{ $a['p'] ?? '—' }}</td><td>{{ $a['a'] ?? '—' }}</td>
                <td class="lv-{{ $days >= 5 ? ($a['level'] ?? 'none') : 'none' }}">{{ isset($a['pct']) && $a['pct'] !== null ? $a['pct'].'%' : '—' }}</td>
                @if ($exam !== '')
                    <td>{{ $m && $m['appeared'] ? round($m['pct'], 1).'%' : '—' }}</td>
                    <td>{{ $m && $m['appeared'] ? ($m['pass'] ? 'Pass' : 'Fail') : '—' }}</td>
                @endif
                <td><a target="_blank" href="{{ $base }}/print?class={{ urlencode($class) }}&month={{ $month }}&year={{ urlencode($year) }}&exam={{ urlencode($exam) }}&student={{ $it['student']->id }}">Print</a></td>
            </tr>
        @endforeach
    </table></div>
    <p style="font-size:12.5px;color:#666">Att. % = Present ÷ (Present + Absent). Green: 85% or more, amber: 70–84%, red: below 70%.</p>
@endsection

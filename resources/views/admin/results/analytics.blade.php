@extends('layouts.portal')

@section('title', 'Result Analytics')

@section('content')
    <h1>Result Analytics</h1>
    <p class="sd sd-note">ڪلاس ۽ مضمون وار پاس/فيل، سراسري نمبر، ڪمزور مضمون ۽ جن شاگردن کي مدد گهرجي.</p>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>

    <form method="GET" action="{{ route('admin.results.analytics', [], false) }}" style="margin-bottom:12px">
        <select name="year">@foreach ($years as $y)<option value="{{ $y }}" @selected((string) $y === $year)>{{ $y }}</option>@endforeach</select>
        <select name="exam">@foreach ($exams as $e)<option value="{{ $e }}" @selected($e === $exam)>{{ $e }}</option>@endforeach</select>
        <button type="submit">ڏيکاريو</button>
        <a href="{{ route('admin.results.analytics', ['year' => $year, 'exam' => $exam, 'csv' => 1], false) }}" style="margin-inline-start:10px">⬇ CSV</a>
    </form>

    @if (empty($report))
        <p class="sd">هن سال ۽ امتحان جا اڃا ڪي نتيجا داخل ٿيل ناهن.</p>
    @else
        <div class="lk-card">
            <div class="lk-title">پوري اسڪول جو خلاصو <small>({{ $exam }} · {{ $year }})</small></div>
            <p style="font-size:18px;line-height:2">
                Appeared: <b>{{ $school['appeared'] }}</b> &middot;
                Passed: <b style="color:#0F5132">{{ $school['passed'] }}</b> &middot;
                Failed: <b style="color:#9b2c2c">{{ $school['failed'] }}</b> &middot;
                Pass %: <b>{{ $school['pass_pct'] }}%</b>
            </p>
            <div style="background:#eee;border-radius:8px;height:14px;overflow:hidden"><div style="width:{{ $school['pass_pct'] }}%;height:100%;background:#0F5132"></div></div>
            <p class="sd-note sd" style="margin-top:8px">پاس معيار: ڪل مارڪس جو 33% (مضمون: 25%).</p>
        </div>

        <h2>ڪلاس وار</h2>
        <div style="overflow-x:auto"><table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;background:#fff">
            <tr><th>Class</th><th>Roll</th><th>Appeared</th><th>Passed</th><th>Failed</th><th>Pass %</th><th>Avg %</th><th>Top</th><th>Weakest</th><th>Strongest</th></tr>
            @foreach ($report as $r)
                <tr>
                    <td><b>{{ $r['class'] }}</b></td><td>{{ $r['roll'] }}</td><td>{{ $r['appeared'] }}</td>
                    <td>{{ $r['passed'] }}</td><td>{{ $r['failed'] }}</td><td><b>{{ $r['pass_pct'] }}%</b></td><td>{{ $r['avg_pct'] }}</td>
                    <td>{{ $r['top']['name'] ?? '—' }}@if ($r['top']) ({{ $r['top']['pct'] }}%)@endif</td>
                    <td style="color:#9b2c2c">{{ $r['weak']['label'] ?? '—' }}@if ($r['weak']) ({{ $r['weak']['avg'] }})@endif</td>
                    <td style="color:#0F5132">{{ $r['strong']['label'] ?? '—' }}@if ($r['strong']) ({{ $r['strong']['avg'] }})@endif</td>
                </tr>
            @endforeach
        </table></div>

        <h2>مضمون وار (سڀ ڪلاس)</h2>
        <p class="sd sd-note">سڀ کان ڪمزور مضمون مٿي.</p>
        <div style="overflow-x:auto"><table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;background:#fff">
            <tr><th>Subject</th><th>Students</th><th>Average</th><th>Pass %</th></tr>
            @foreach ($subjectSummary as $s)
                <tr><td>{{ $s['label'] }}</td><td>{{ $s['n'] }}</td><td>{{ $s['avg'] }}</td>
                    <td><div style="display:flex;align-items:center;gap:8px"><div style="flex:1;background:#eee;border-radius:6px;height:10px;overflow:hidden;min-width:70px"><div style="width:{{ $s['pass_pct'] }}%;height:100%;background:{{ $s['pass_pct'] < 60 ? '#9b2c2c' : '#0F5132' }}"></div></div>{{ $s['pass_pct'] }}%</div></td></tr>
            @endforeach
        </table></div>

        @foreach ($report as $r)
            <h2>Class {{ $r['class'] }} &mdash; مدد گهرندڙ شاگرد</h2>
            @if (empty($r['help']))
                <p class="sd">ڪو به شاگرد فيل يا سرحد تي ناهي. 👍</p>
            @else
                <div style="overflow-x:auto"><table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;background:#fff">
                    <tr><th>#</th><th>GR</th><th>Name</th><th>%</th><th>25% کان گهٽ مضمون</th><th>Status</th></tr>
                    @foreach ($r['help'] as $i => $h)
                        <tr><td>{{ $i + 1 }}</td><td>{{ $h['gr'] }}</td><td>{{ $h['name'] }}</td><td>{{ $h['pct'] }}</td><td>{{ $h['low'] }}</td>
                            <td style="color:{{ $h['status'] === 'Fail' ? '#9b2c2c' : '#8B6B00' }};font-weight:700">{{ $h['status'] }}</td></tr>
                    @endforeach
                </table></div>
            @endif
        @endforeach
    @endif
@endsection

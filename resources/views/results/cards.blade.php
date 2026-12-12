<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Result Cards - Class {{ $class }}</title>
    @php
        use App\Support\ResultSheet as RS;
        $pages = $rows->chunk(2);
    @endphp
    <style>
        @font-face { font-family: 'CardSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); unicode-range: U+0600-06FF, U+0750-077F; font-display: swap; }
        body { font-family: Arial, Helvetica, 'CardSindhi', sans-serif; margin: 0; color: #000; background: #fff; }
        .tools { padding: 12px; font-size: 14px; unicode-bidi: plaintext; }
        .tools .btn { display: inline-block; padding: 8px 14px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; border-radius: 6px; margin: 0 6px 6px 0; }
        .page { width: 190mm; margin: 0 auto 8mm; }
        .card { height: 138mm; border: 1.5px solid #075C42; padding: 4mm 5mm; box-sizing: border-box; margin-bottom: 4mm; position: relative; overflow: hidden; }
        .card h1, .card h2 { margin: 0; text-align: center; line-height: 1.25; }
        .card h1 { font-size: 14px; color: #075C42; } .card h2 { font-size: 12px; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 1px 12px; font-size: 11.5px; margin: 6px 0; padding: 4px 0; border-top: 1px solid #999; border-bottom: 1px solid #999; }
        table.m { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .m th, .m td { border: 1px solid #000; padding: 0 4px; height: 5.2mm; text-align: center; line-height: 1.1; }
        .m td.s { text-align: left; }
        .m tfoot td { font-weight: bold; background: #f1f1f1; }
        .res { display: flex; justify-content: space-between; font-size: 12px; margin-top: 6px; }
        .res b.fail { color: #b00; }
        .rk { font-weight: bold; }
        .sign { position: absolute; left: 5mm; right: 5mm; bottom: 4mm; display: flex; justify-content: space-between; font-size: 11px; }
        .sign span { border-top: 1px solid #000; padding: 2px 18px 0; }
        @page { size: A4 portrait; margin: 6mm 10mm; }
        @media print {
            .tools { display: none !important; }
            .page { margin: 0 auto; break-after: page; page-break-after: always; }
            .page:last-of-type { break-after: auto; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="tools">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ route('results.gazette', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Class Gazette</a>
        <form method="GET" action="{{ route('results.cards') }}" style="margin:6px 0">
            <select name="class" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>Class {{ $c }}</option>@endforeach</select>
            <select name="exam_type" onchange="this.form.submit()">@foreach ($examTypes as $et)<option value="{{ $et }}" @selected($et === $examType)>{{ $et }}</option>@endforeach</select>
            <input name="academic_year" value="{{ $academicYear }}" size="9" onchange="this.form.submit()">
            <label>مارڪون في مضمون <input type="number" name="max" value="{{ $perSubject }}" min="1" style="width:60px" onchange="this.form.submit()"></label>
        </form>
        @if ($rows->isEmpty())<p>ڪو به رزلٽ ڪارڊ ناهي: هن ڪلاس جون مارڪون اڃا داخل نه ٿيون آهن.</p>@endif
        <p style="font-size:13px">هر A4 صفحي تي ٻه ڪارڊ ڇپجن ٿا. هڪ شاگرد جو ڪارڊ: ڳنڍي ۾ <code>&amp;student=ID</code> وڌايو.</p>
    </div>

    @foreach ($pages as $pair)
        <div class="page">
            @foreach ($pair as $r)
                @php $st = $r['student']; @endphp
                <div class="card">
                    <h1>Government Boys Lower Secondary School, Town Committee Garho</h1>
                    <h2>Taluka Keti Bunder, District Thatta</h2>
                    <h2>Result Card — {{ $examType }} {{ $academicYear }}</h2>
                    <div class="info">
                        <div><b>Name:</b> {{ $st->name }}</div>
                        <div><b>Father's Name:</b> {{ $st->father_name ?: '-' }}</div>
                        <div><b>Class:</b> {{ $class }}</div>
                        <div><b>GR No.:</b> {{ $st->gr_number ?: '-' }} &nbsp; <b>Seat No.:</b> {{ $st->seat_no ?: '-' }}</div>
                    </div>
                    <table class="m">
                        <thead><tr><th>Sr</th><th>Subject</th><th>Total</th><th>Obtained</th><th>Result</th></tr></thead>
                        <tbody>
                            @foreach ($cols as $i => $c)
                                @php
                                    $v = $r['cells'][$i];
                                    $ok = $v !== null && $v !== '' && (float) $v / $perSubject * 100 >= $subjectPass;
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="s">{{ $c['subject'] }}</td>
                                    <td>{{ RS::fmt($perSubject) }}</td>
                                    <td>{{ $v === null ? 'A' : RS::fmt($v) }}</td>
                                    <td>{{ $ok ? 'Pass' : 'Fail' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="2">Grand Total</td><td>{{ RS::fmt($max, 3) }}</td><td>{{ RS::fmt($r['total'], 3) }}</td><td>{{ number_format($r['pct'], 1) }}%</td></tr>
                        </tfoot>
                    </table>
                    <div class="res">
                        <span>Result: <b class="{{ $r['pass'] ? '' : 'fail' }}">{{ $r['pass'] ? 'PASS' : 'FAIL' }}</b></span>
                        <span>@if ($r['rank'])<span class="rk">Position: {{ $r['rank'] }}</span>@endif</span>
                        <span>Percentage: {{ number_format($r['pct'], 1) }}%</span>
                    </div>
                    <div class="sign"><span>Class Teacher</span><span>Head Teacher</span><span>Parent / Guardian</span></div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>

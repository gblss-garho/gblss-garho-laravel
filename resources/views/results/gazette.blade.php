<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Result Sheet - Class {{ $class }}</title>
    @php
        use App\Support\ResultSheet as RS;
        $yearText = str_replace('-', ' - ', $academicYear);
        $pages = collect($sheet['rows'])->chunk(25);
        if ($pages->isEmpty()) { $pages = collect([collect()]); }
    @endphp
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; color: #000; background: #fff; }
        .tools { padding: 12px; font-size: 14px; }
        .tools .btn { display: inline-block; padding: 8px 14px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; border-radius: 6px; margin: 0 6px 6px 0; }
        .tools .pend { margin: 6px 0; padding: 8px 10px; background: #fff8e1; border: 1px solid #e0c060; border-radius: 6px; }
        .tools .pend.ok { background: #e8f5e9; border-color: #8bc34a; }
        .sheet { width: 277mm; margin: 0 auto 10mm; padding: 0; box-sizing: border-box; }
        .sheet h1, .sheet h2 { margin: 0; text-align: center; line-height: 1.25; }
        .sheet h1 { font-size: 15px; } .sheet h2 { font-size: 13px; }
        table.rs { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 10.5px; }
        .rs th, .rs td { border: 1px solid #000; padding: 0 3px; text-align: center; height: 5.1mm; line-height: 1; white-space: nowrap; }
        .rs th { font-weight: bold; }
        .rs td.name { text-align: left; }
        .rs .v { writing-mode: vertical-rl; transform: rotate(180deg); height: 17mm; padding: 2px 0; margin: 0 auto; white-space: normal; line-height: 1.15; }
        .rs th:has(.v) { white-space: normal; }
        .rs .fail { font-weight: bold; }
        .foot { display: flex; justify-content: space-between; font-size: 11px; margin-top: 5px; }
        .sign { display: flex; justify-content: space-around; font-size: 11px; margin-top: 22px; }
        .sign span { border-top: 1px solid #000; padding: 2px 24px 0; }
        @page { size: A4 landscape; margin: 6mm 8mm; }
        @media print {
            .tools { display: none !important; }
            .sheet { margin: 0 auto; page-break-after: always; break-after: page; }
            .sheet:last-of-type { page-break-after: auto; break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="tools">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ route('results.index', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Back to Marks Entry</a>
        <a class="btn" href="{{ route('results.cards', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Result Cards (هر شاگرد جو)</a>
        <a class="btn" href="{{ url('/') }}">Home</a>
        <form method="GET" action="{{ route('results.gazette') }}" style="margin:6px 0">
            <select name="class" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>Class {{ $c }}</option>@endforeach</select>
            <select name="exam_type" onchange="this.form.submit()">@foreach ($examTypes as $et)<option value="{{ $et }}" @selected($et === $examType)>{{ $et }}</option>@endforeach</select>
            <input name="academic_year" value="{{ $academicYear }}" size="9" onchange="this.form.submit()">
            <label>Marks per subject <input type="number" name="max" value="{{ $perSubject }}" min="1" style="width:60px" onchange="this.form.submit()"></label>
            <label><input type="checkbox" name="entered" value="1" @checked($onlyEntered) onchange="this.form.submit()"> رڳو مارڪن وارا مضمون</label>
        </form>
        @php $notDone = collect($sheet['pending'])->filter(fn ($p) => $p['done'] < $p['of']); @endphp
        @if (empty($sheet['columns']))
            <div class="pend">اڃا ڪا مارڪس انٽري نه ٿي آهي. استاد پنهنجي مضمونن جا مارڪس "Marks Entry" مان داخل ڪن، پوءِ هي شيٽ پاڻ ٺهندي.</div>
        @elseif ($notDone->isNotEmpty())
            <div class="pend"><b>مارڪس پورا ناهن</b> (جن جا مارڪس ناهن تن کي شيٽ ۾ "A" لکيو وڃي ٿو):
                @foreach ($notDone as $p) {{ $p['label'] }} {{ $p['done'] }}/{{ $p['of'] }}{{ $loop->last ? '' : ' · ' }} @endforeach
            </div>
        @else
            <div class="pend ok">سڀ مضمونن جا مارڪس پورا آهن ({{ count($sheet['columns']) }} subjects).</div>
        @endif
    </div>

    @foreach ($pages as $pi => $chunk)
        <div class="sheet">
            <h1>{{ $examType }} {{ $yearText }}</h1>
            <h1>Government Boys Lower Secondary School, Town Committee Garho (SEMIS Code: 404030082)</h1>
            <h2>Taluka Keti Bunder, District Thatta</h2>
            <h2>Consolidated Result Sheet of Class {{ $class }} Exam {{ $yearText }}</h2>
            <table class="rs">
                <thead>
                    <tr>
                        <th rowspan="2">Sr<br>No.</th>
                        <th rowspan="2">Seat<br>No.</th>
                        <th rowspan="2">General<br>Register<br>No.</th>
                        <th rowspan="2" style="width:62mm">Student's Full Name</th>
                        @foreach ($sheet['columns'] as $c)
                            <th rowspan="2"><div class="v">{{ $c['label'] }}</div></th>
                        @endforeach
                        <th colspan="2">Marks</th>
                        <th rowspan="2"><div class="v">Percentage</div></th>
                        <th rowspan="2"><div class="v">Pass / Fail</div></th>
                        <th rowspan="2">Remarks</th>
                    </tr>
                    <tr><th><div class="v">Obtained</div></th><th><div class="v">Total</div></th></tr>
                </thead>
                <tbody>
                    @foreach ($chunk as $r)
                        @php $st = $r['student']; @endphp
                        <tr>
                            <td>{{ str_pad($r['sr'], 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $st->seat_no ?: '-' }}</td>
                            <td>{{ $st->gr_number ?: '-' }}</td>
                            <td class="name">{{ $st->name }} {{ filled($st->father_name) ? (in_array(strtolower((string) $st->gender), ['f', 'female']) ? 'D/o ' : 'S/o ').$st->father_name : '' }}</td>
                            @foreach ($r['cells'] as $v)
                                <td>{{ $v === null ? 'A' : ($v === '' ? '' : RS::fmt($v)) }}</td>
                            @endforeach
                            <td>{{ RS::fmt($r['total'], 3) }}</td>
                            <td>{{ RS::fmt($sheet['max'], 3) }}</td>
                            <td>{{ str_pad(number_format($r['pct'], 1), 4, '0', STR_PAD_LEFT) }}%</td>
                            <td class="{{ $r['pass'] ? '' : 'fail' }}">{{ $r['pass'] ? 'Pass' : 'Fail' }}</td>
                            <td>{{ $r['rank'] ? 'Rank: '.str_pad($r['rank'], 2, '0', STR_PAD_LEFT) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="foot">
                <div>Total on Roll: {{ $sheet['stats']['roll'] }}<br>Total Appeared: {{ $sheet['stats']['appeared'] }}</div>
                <div>No. of Passed: {{ $sheet['stats']['passed'] }}<br>No. of Failed: {{ $sheet['stats']['failed'] }}</div>
                <div>Page {{ $pi + 1 }} / {{ $pages->count() }}</div>
            </div>
            <div class="sign"><span>Checked by</span><span>Head Teacher</span><span>Taluka Education Officer</span></div>
        </div>
    @endforeach
    <script>
        // long names or many subjects: shrink the table's text until it fits the page width
        document.querySelectorAll('table.rs').forEach(function (t) {
            var size = 10.5;
            while (t.offsetWidth > t.parentElement.clientWidth + 1 && size > 7) {
                size -= 0.25;
                t.style.fontSize = size + 'px';
            }
        });
    </script>
</body>
</html>

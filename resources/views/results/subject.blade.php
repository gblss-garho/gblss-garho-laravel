<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subject Result - GBLSS Garho</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; color: #000; background: #fff; }
        .tools { padding: 12px; font-size: 14px; }
        .tools .btn { display: inline-block; padding: 8px 14px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; border-radius: 6px; margin: 0 6px 6px 0; }
        .sheet { max-width: 190mm; margin: 0 auto 10mm; padding: 0 6px; }
        h1, h2 { margin: 0; text-align: center; line-height: 1.3; }
        h1 { font-size: 15px; } h2 { font-size: 13px; }
        .meta { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 12px; margin: 8px 0 4px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border: 1px solid #000; padding: 2px 4px; text-align: center; height: 5mm; }
        td.name { text-align: left; }
        tr { break-inside: avoid; }
        .foot { display: flex; justify-content: space-between; font-size: 12px; margin-top: 8px; }
        .sign { display: flex; justify-content: space-between; font-size: 12px; margin-top: 30px; break-inside: avoid; }
        .sign span { border-top: 1px solid #000; padding: 2px 24px 0; }
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            .tools { display: none !important; }
            .sheet { margin: 0 auto; padding: 0; break-after: page; page-break-after: always; }
            .sheet:last-of-type { break-after: auto; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="tools">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ route('results.mine', ['academic_year' => $academicYear, 'exam_type' => $examType]) }}">منهنجا نتيجا</a>
        <form method="GET" action="{{ route('results.subject') }}" style="margin:6px 0">
            @foreach (['class', 'subject', 'academic_year', 'exam_type'] as $k)
                @if (request()->filled($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif
            @endforeach
            <label>Total marks <input type="number" name="max" value="{{ $perSubject }}" min="1" style="width:70px" onchange="this.form.submit()"></label>
        </form>
        @if (empty($sheets))<p>اڃا ڪنهن مضمون جون مارڪون داخل نه ٿيون آهن.</p>@endif
    </div>

    @foreach ($sheets as $s)
        <div class="sheet">
            <h1>Government Boys Lower Secondary School, Town Committee Garho</h1>
            <h2>Taluka Keti Bunder, District Thatta</h2>
            <h2>Subject Result — {{ $examType }} {{ $academicYear }}</h2>
            <div class="meta">
                <span>Class: {{ $s['class'] }}</span>
                <span>Subject: {{ $s['subject'] }}</span>
                <span>Teacher: {{ $s['teacher'] ?? '__________' }}</span>
            </div>
            <table>
                <thead>
                    <tr><th>Sr</th><th>Seat No.</th><th>GR No.</th><th>Student's Name</th><th>Father's Name</th><th>Total</th><th>Obtained</th><th>Pass / Fail</th><th>Rank</th></tr>
                </thead>
                <tbody>
                    @foreach ($s['students'] as $st)
                        @php $v = $s['scores'][$st->id] ?? null; @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $st->seat_no ?: '-' }}</td>
                            <td>{{ $st->gr_number ?: '-' }}</td>
                            <td class="name">{{ $st->name }}</td>
                            <td class="name">{{ $st->father_name ?: '-' }}</td>
                            <td>{{ \App\Support\ResultSheet::fmt($perSubject) }}</td>
                            {{-- nothing entered at all: left blank to be written by hand --}}
                            <td>{{ $v !== null ? \App\Support\ResultSheet::fmt($v) : ($s['appeared'] ? 'A' : '') }}</td>
                            <td>{{ $v !== null ? ((float) $v / $perSubject * 100 >= \App\Support\ResultSheet::SUBJECT_PASS_PERCENT ? 'Pass' : 'Fail') : ($s['appeared'] ? 'Fail' : '') }}</td>
                            <td><b>{{ $s['ranks'][$st->id] ?? '' }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="foot">
                <span>Total on Roll: {{ $s['students']->count() }}</span>
                <span>Appeared: {{ $s['appeared'] }}</span>
                <span>Passed: {{ $s['passed'] }}</span>
                <span>Failed: {{ $s['appeared'] - $s['passed'] }}</span>
            </div>
            <div class="sign"><span>Subject Teacher</span><span>Head Teacher</span></div>
        </div>
    @endforeach
</body>
</html>

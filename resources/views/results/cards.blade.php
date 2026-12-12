<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Result Cards - Class {{ $class }}</title>
    @php
        use App\Support\ResultSheet as RS;
        $full = request('layout') === 'full';
        $pages = $rows->chunk($full ? 1 : 2);
    @endphp
    <style>
        @font-face { font-family: 'CardSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); unicode-range: U+0600-06FF, U+0750-077F; font-display: swap; }
        :root { --g1: #064e3b; --g2: #0b6b4f; --gold: #c9a227; --ink: #1f2937; --soft: #f3f7f4; --line: #cfd8d3; --bad: #b42318; --ok: #0a7a3d; }
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Roboto, Arial, Helvetica, 'CardSindhi', sans-serif; margin: 0; color: var(--ink); background: #e9eeeb; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .tools { padding: 12px 14px; font-size: 14px; unicode-bidi: plaintext; background: #fff; border-bottom: 1px solid var(--line); }
        .tools .btn { display: inline-block; padding: 9px 16px; border: 0; background: var(--g2); color: #fff; text-decoration: none; cursor: pointer; border-radius: 8px; margin: 0 6px 6px 0; font-weight: 600; }
        .tools .btn.alt { background: #fff; color: var(--g1); border: 1px solid var(--g2); }
        .tools select, .tools input { padding: 6px 8px; border: 1px solid var(--line); border-radius: 6px; }

        .page.full { width: 190mm; }
        .page { width: 190mm; margin: 10px auto; }
        .card { position: relative; height: 138mm; margin-bottom: 4mm; background: #fff; border: 1.2px solid var(--g1); border-radius: 3mm; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
        .card::before { content: ''; position: absolute; inset: 1.6mm; border: .5px solid var(--gold); border-radius: 2mm; pointer-events: none; }
        .card::after { content: ''; position: absolute; left: 50%; top: 58%; width: 62mm; height: 62mm; transform: translate(-50%, -50%); background: url('{{ asset('images/logo.png') }}') center / contain no-repeat; opacity: .06; pointer-events: none; }

        .hd { position: relative; display: flex; align-items: center; gap: 4mm; padding: 2.2mm 5mm; color: #fff; background: linear-gradient(110deg, var(--g1), var(--g2)); border-bottom: 1.2mm solid var(--gold); }
        .hd img { width: 13mm; height: 13mm; object-fit: contain; background: #fff; border-radius: 50%; padding: 1mm; flex: none; }
        .hd .t { flex: 1; text-align: center; line-height: 1.25; }
        .hd .t b { display: block; font-size: 13px; letter-spacing: .2px; }
        .hd .t span { display: block; font-size: 10.5px; opacity: .9; }
        .hd .ex { flex: none; text-align: right; font-size: 10px; line-height: 1.35; }
        .hd .ex b { display: block; font-size: 11.5px; color: #ffe08a; }
        .ttl { text-align: center; margin: 1.2mm 0 0; font-size: 11px; font-weight: 700; letter-spacing: 2.5px; text-transform: uppercase; color: var(--g1); }

        .body { position: relative; flex: 1; display: flex; flex-direction: column; padding: 0 6mm 3mm; z-index: 1; }
        .info { display: grid; grid-template-columns: 1.2fr 1fr; gap: 1.2mm 5mm; background: var(--soft); border: 1px solid var(--line); border-radius: 2mm; padding: 1.2mm 3mm; margin: 1.5mm 0 2mm; font-size: 11px; }
        .info div { display: flex; gap: 6px; align-items: baseline; }
        .info i { font-style: normal; font-size: 9.5px; text-transform: uppercase; letter-spacing: .6px; color: #5b6b63; min-width: 17mm; }
        .info b { color: #0f172a; }

        table.m { width: 100%; border-collapse: collapse; font-size: 11.5px; border-radius: 2mm; overflow: hidden; }
        .m thead th { background: var(--g1); color: #fff; font-weight: 600; padding: .9mm 2mm; font-size: 10px; letter-spacing: .4px; text-align: center; }
        .m td { padding: 0 2mm; height: 5.2mm; font-size: 11px; text-align: center; border-bottom: 1px solid #e3e9e5; }
        .m tbody tr:nth-child(even) td { background: #f7faf8; }
        .m td.s { text-align: left; font-weight: 600; }
        .m td.num { font-variant-numeric: tabular-nums; font-weight: 700; }
        .m .pass { color: var(--ok); font-weight: 700; }
        .m .fail { color: var(--bad); font-weight: 700; }
        .m tfoot td { background: #e7f1ec; font-weight: 800; border-top: 1.5px solid var(--g1); border-bottom: 0; height: 5mm; }

        .sum { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3mm; margin-top: 2.5mm; }
        .box { border: 1px solid var(--line); border-radius: 2mm; text-align: center; padding: 1mm 1mm; background: #fff; }
        .box i { display: block; font-style: normal; font-size: 8.5px; letter-spacing: .8px; text-transform: uppercase; color: #5b6b63; }
        .box b { display: block; font-size: 14px; line-height: 1.25; }
        .box.res.p { background: var(--ok); border-color: var(--ok); color: #fff; }
        .box.res.f { background: var(--bad); border-color: var(--bad); color: #fff; }
        .box.res i { color: rgba(255,255,255,.85); }
        .box.pos { background: linear-gradient(135deg, #f6d365, #e0a91c); border-color: #b8860b; color: #4a3500; }
        .box.pos i { color: #6b4e00; }
        .gap { flex: 1; min-height: 1mm; }
        .sign { padding-top: 5mm; display: flex; justify-content: space-between; gap: 8mm; font-size: 10.5px; color: #374151; }
        .sign span { flex: 1; text-align: center; border-top: 1px solid #6b7280; padding-top: 1mm; }

        /* Full page (vertical) layout: one big card per A4 page */
        .full .card { height: 275mm; margin-bottom: 0; border-radius: 4mm; }
        .full .card::after { width: 110mm; height: 110mm; top: 55%; opacity: .07; }
        .full .hd { padding: 6mm 8mm; gap: 6mm; }
        .full .hd img { width: 24mm; height: 24mm; }
        .full .hd .t b { font-size: 19px; }
        .full .hd .t span { font-size: 13px; margin-top: 1mm; }
        .full .hd .ex { font-size: 12.5px; }
        .full .hd .ex b { font-size: 15px; }
        .full .ttl { font-size: 19px; letter-spacing: 6px; margin: 6mm 0 1mm; }
        .full .body { padding: 0 10mm 8mm; }
        .full .info { font-size: 15px; padding: 3.5mm 5mm; gap: 3mm 8mm; margin: 4mm 0 6mm; }
        .full .info i { font-size: 11px; min-width: 24mm; }
        .full .m thead th { font-size: 13px; padding: 2.4mm 2mm; }
        .full .m td { height: 11mm; font-size: 15px; }
        .full .m tfoot td { height: 11mm; font-size: 15.5px; }
        .full .sum { gap: 5mm; margin-top: 7mm; }
        .full .box { padding: 3mm 1mm; border-radius: 3mm; }
        .full .box i { font-size: 11px; }
        .full .box b { font-size: 20px; margin-top: 1mm; }
        .full .sign { font-size: 13.5px; padding-top: 14mm; gap: 12mm; }
        .full .sign span { padding-top: 2mm; }

        @page { size: A4 portrait; margin: 6mm 10mm; }
        @media print {
            body { background: #fff; }
            .tools { display: none !important; }
            .page { margin: 0 auto; break-after: page; page-break-after: always; }
            .page:last-of-type { break-after: auto; page-break-after: auto; }
            .card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="tools">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
        <a class="btn alt" href="{{ route('results.gazette', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Class Gazette</a>
        <form method="GET" action="{{ route('results.cards') }}" style="margin:6px 0">
            @if ($full)<input type="hidden" name="layout" value="full">@endif
            <select name="class" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>Class {{ $c }}</option>@endforeach</select>
            <select name="exam_type" onchange="this.form.submit()">@foreach ($examTypes as $et)<option value="{{ $et }}" @selected($et === $examType)>{{ $et }}</option>@endforeach</select>
            <input name="academic_year" value="{{ $academicYear }}" size="9" onchange="this.form.submit()">
            <label>مارڪون في مضمون <input type="number" name="max" value="{{ $perSubject }}" min="1" style="width:60px" onchange="this.form.submit()"></label>
        </form>
        <a class="btn alt" href="{{ request()->fullUrlWithQuery(['layout' => $full ? null : 'full']) }}">{{ $full ? 'Layout: 1 card / page → switch to 2 / page' : 'Layout: 2 cards / page → switch to 1 full page (vertical)' }}</a>
        @if ($rows->isEmpty())<p>ڪو به رزلٽ ڪارڊ ناهي: هن ڪلاس جون مارڪون اڃا داخل نه ٿيون آهن.</p>@endif
        <p style="font-size:13px">{{ $full ? 'هر A4 صفحي تي هڪ وڏو ڪارڊ ڇپجي ٿو.' : 'هر A4 صفحي تي ٻه ڪارڊ ڇپجن ٿا.' }} هڪ شاگرد جو ڪارڊ: ڳنڍي ۾ <code>&amp;student=ID</code> وڌايو.</p>
    </div>

    @foreach ($pages as $pair)
        <div class="page {{ $full ? 'full' : '' }}">
            @foreach ($pair as $r)
                @php $st = $r['student']; @endphp
                <div class="card">
                    <div class="hd">
                        <img src="{{ asset('images/logo.png') }}" alt="">
                        <div class="t">
                            <b>Government Boys Lower Secondary School, Town Committee Garho</b>
                            <span>Taluka Keti Bunder, District Thatta &nbsp;·&nbsp; SEMIS Code 404030082</span>
                        </div>
                        <div class="ex"><b>{{ $academicYear }}</b>{{ $examType }}</div>
                    </div>
                    <div class="body">
                        <div class="ttl">Result Card</div>
                        <div class="info">
                            <div><i>Name</i><b>{{ $st->name }}</b></div>
                            <div><i>Class</i><b>{{ $class }}</b></div>
                            <div><i>Father</i><b>{{ $st->father_name ?: '-' }}</b></div>
                            <div><i>GR / Seat</i><b>{{ $st->gr_number ?: '-' }} / {{ $st->seat_no ?: '-' }}</b></div>
                        </div>
                        <table class="m">
                            <thead><tr><th style="width:9mm">Sr</th><th style="text-align:left">Subject</th><th>Total</th><th>Obtained</th><th>Result</th></tr></thead>
                            <tbody>
                                @foreach ($cols as $i => $c)
                                    @php
                                        $v = $r['cells'][$i];
                                        $none = $v === '';
                                        $ok = $v !== null && ! $none && (float) $v / $perSubject * 100 >= $subjectPass;
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="s">{{ $c['subject'] }}</td>
                                        <td>{{ RS::fmt($perSubject) }}</td>
                                        <td class="num">{{ $none ? '—' : ($v === null ? 'A' : RS::fmt($v)) }}</td>
                                        <td class="{{ $none ? '' : ($ok ? 'pass' : 'fail') }}">{{ $none ? '—' : ($ok ? 'Pass' : 'Fail') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="2">Grand Total</td><td>{{ RS::fmt($max, 3) }}</td><td>{{ RS::fmt($r['total'], 3) }}</td><td>{{ number_format($r['pct'], 1) }}%</td></tr>
                            </tfoot>
                        </table>
                        <div class="sum">
                            <div class="box"><i>Obtained</i><b>{{ RS::fmt($r['total'], 3) }} / {{ RS::fmt($max, 3) }}</b></div>
                            <div class="box"><i>Percentage</i><b>{{ number_format($r['pct'], 1) }}%</b></div>
                            <div class="box res {{ $r['pass'] ? 'p' : 'f' }}"><i>Result</i><b>{{ $r['pass'] ? 'PASS' : 'FAIL' }}</b></div>
                            @if ($r['rank'])
                                <div class="box pos"><i>Position</i><b>{{ $r['rank'] }}{{ [1 => 'st', 2 => 'nd', 3 => 'rd'][$r['rank']] }}</b></div>
                            @else
                                <div class="box"><i>Position</i><b>—</b></div>
                            @endif
                        </div>
                        <div class="gap"></div>
                        <div class="sign"><span>Class Teacher</span><span>Head Master</span><span>Parent / Guardian</span></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>

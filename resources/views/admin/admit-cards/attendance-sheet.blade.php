<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Attendance Sheets</title>
<style>
    @page { margin: 22px 30px 18px; }
    body { font-family: DejaVu Sans, sans-serif; color: #000; font-size: 11px; margin: 0; }
    table { border-collapse: collapse; }
    .t1 { text-align: center; font-weight: bold; font-size: 16px; margin: 0; }
    .t2 { text-align: center; font-weight: bold; font-size: 13px; margin: 2px 0; }
    .t3 { text-align: center; font-size: 9.5px; margin: 0 0 6px; }
    .meta td { padding: 2px 0; font-size: 11px; }
    .g { width: 100%; }
    .g th, .g td { border: 1px solid #000; padding: 0 4px; text-align: center; }
    .g th { background: #E7E6E6; font-size: 10px; height: 30px; }
    .g td { height: 25px; font-size: 10.5px; }
    .g td.nm { text-align: left; }
    .pg { page-break-after: always; }
    .pg.last { page-break-after: auto; }
    .ft { width: 100%; font-size: 9px; margin-top: 6px; }
</style>
</head>
<body>
@php $total = count($pages); $exam = trim(($school['exam_title'] ?: 'Examination').($school['exam_year'] ? ' '.$school['exam_year'] : '')); @endphp
@foreach ($pages as $i => $p)
    <div class="pg {{ $loop->last ? 'last' : '' }}">
        <div class="t1">{{ $exam }}</div>
        <div class="t2">Attendance Sheet</div>
        <div class="t3">Centre: {{ $school['name'] }} (SEMIS Code: {{ $school['code'] }})</div>
        <table class="meta" style="width:100%"><tr>
            <td style="width:60%"><b>Subject:</b> {{ $subject !== '' ? $subject : '' }}@if ($subject === '') ______________________ @endif</td>
            <td style="text-align:right"><b>Date:</b> {{ $date !== '' ? $date : '' }}@if ($date === '') ____ / ____ / ________ @endif</td>
        </tr><tr><td colspan="2"><b>Class {{ $p['class'] }}</b></td></tr></table>
        <table class="g">
            <tr><th style="width:34px">SN</th><th style="width:44px">Seat No.</th><th style="width:40px">GR No.</th><th style="width:38px">Class</th><th>Name of Candidate<br>(with Father's Name)</th><th style="width:130px">Signature</th></tr>
            @for ($k = 0; $k < 25; $k++)
                @php $s = $p['students'][$k] ?? null; @endphp
                <tr>
                    <td>{{ $s ? $p['start'] + $k + 1 : '' }}</td>
                    <td>{{ $s?->seat_no }}</td>
                    <td>{{ $s?->gr_number }}</td>
                    <td>{{ $s ? $p['class'] : '' }}</td>
                    <td class="nm">@if ($s){{ $s->name }} {{ $s->gender === 'F' ? 'D/o' : 'S/o' }} {{ $s->father_name }}@endif</td>
                    <td></td>
                </tr>
            @endfor
        </table>
        <table class="ft"><tr><td>Invigilator: ____________________</td><td style="text-align:right"><i>Page {{ $i + 1 }} of {{ $total }}</i></td></tr></table>
    </div>
@endforeach
</body>
</html>

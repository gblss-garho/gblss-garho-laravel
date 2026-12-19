@php
    $sch = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $schSd = $school->sindhi_name ?? '';
    $principal = $school->principal_name ?? '';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
    $title = ['in' => ['Inward Register', 'آيل رجسٽر'], 'out' => ['Outward Register', 'روانو رجسٽر'], '' => ['Inward / Outward Register', 'آيل / روانو رجسٽر']][$f['dir']];
    $sub = collect([$f['from'] ? 'From '.\Illuminate\Support\Carbon::parse($f['from'])->format('d M Y') : null, $f['to'] ? 'To '.\Illuminate\Support\Carbon::parse($f['to'])->format('d M Y') : null, $f['status'] ? 'Status: '.$f['status'] : null, $f['q'] ? 'Search: '.$f['q'] : null])->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title[0] }}</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); }
    @page { size: A4 landscape; margin: 8mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    :root { --g: #0F5132; --g2: #1b7a4d; --gold: #DBB43C; --ink: #1f2a24; }
    body { font-family: 'Inter', Arial, sans-serif; color: var(--ink); font-size: 11.5px; margin: 0; padding: 8px; background: #eef1ee; }
    .sd { font-family: 'CustomSindhi', 'Noto Naskh Arabic', serif; direction: rtl; unicode-bidi: embed; line-height: 1.6; }
    .pg { width: 281mm; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.15); padding-bottom: 14px; }
    .head { background: linear-gradient(135deg, #0a3a24, #1b7a4d); color: #fff; padding: 8px 16px; text-align: center; border-bottom: 4px solid var(--gold); position: relative; }
    .head img { position: absolute; left: 14px; top: 8px; width: 46px; height: 46px; background: #fff; border-radius: 50%; padding: 3px; object-fit: contain; }
    .head h1 { font-family: 'Baloo 2', 'Inter', sans-serif; font-size: 17px; margin: 0; }
    .head .sd-n { font-size: 14px; color: #f4e4a6; }
    .pill { display: inline-block; margin-top: 4px; background: var(--gold); color: #3a2c00; border-radius: 999px; padding: 2px 16px; font-weight: 700; font-size: 12.5px; }
    .pill .sd { font-size: 13px; margin-left: 8px; }
    .sub { margin: 8px 14px 4px; color: #555; font-size: 11px; }
    table { width: calc(100% - 28px); margin: 4px 14px; border-collapse: collapse; }
    th { background: var(--g); color: #fff; padding: 5px 4px; font-size: 10.5px; text-align: left; vertical-align: top; }
    th .sd { display: block; font-size: 11px; color: #f4e4a6; font-weight: 400; direction: ltr; text-align: left; }
    td { padding: 5px 4px; border-bottom: 1px solid #d8e4d8; font-size: 11px; vertical-align: top; }
    tr:nth-child(even) td { background: #f6f9f6; }
    td small { color: #777; display: block; }
    .sign { display: flex; justify-content: space-between; margin: 28px 14px 0; }
    .sign div { width: 28%; border-top: 1px solid #333; text-align: center; padding-top: 2px; font-size: 11px; } .sign .sd { font-size: 12px; display: block; }
    .bar { text-align: center; margin: 4px 0 10px; } .bar button { padding: 8px 22px; border-radius: 8px; border: 0; background: var(--g); color: #fff; font-size: 14px; }
    @media print { body { background: #fff; padding: 0; } .bar { display: none; } .pg { margin: 0; border-radius: 0; box-shadow: none; width: auto; } thead { display: table-header-group; } tr { page-break-inside: avoid; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button></div>
<div class="pg">
    <div class="head">
        <img src="{{ $logo }}" alt="">
        <h1>{{ $sch }}</h1>
        @if ($schSd)<div class="sd sd-n">{{ $schSd }}</div>@endif
        <div class="pill">{{ $title[0] }}<span class="sd">{{ $title[1] }}</span></div>
    </div>
    <div class="sub">As on {{ now()->format('d M Y') }}@if ($sub) · {{ $sub }}@endif · {{ $items->count() }} entries</div>
    <table>
        <thead><tr>
            <th>Diary No<span class="sd">ڊائري نمبر</span></th><th>Date<span class="sd">تاريخ</span></th><th>Letter No / Date<span class="sd">خط نمبر / تاريخ</span></th>
            <th>From / To<span class="sd">کان / ڏانهن</span></th><th>Subject<span class="sd">موضوع</span></th><th>Mode<span class="sd">ذريعو</span></th><th>Status<span class="sd">حالت</span></th><th>Remarks<span class="sd">ريمارڪس</span></th>
        </tr></thead>
        @foreach ($items as $i)
            <tr>
                <td><b>{{ $i->diary_no }}</b></td><td>{{ \Illuminate\Support\Carbon::parse($i->entry_date)->format('d M Y') }}</td>
                <td>{{ $i->letter_no }}@if ($i->letter_date)<small>{{ \Illuminate\Support\Carbon::parse($i->letter_date)->format('d M Y') }}</small>@endif</td>
                <td>{{ $i->party }}</td><td>{{ $i->subject }}</td><td>{{ $i->mode }}</td><td>{{ $i->status }}</td><td>{{ $i->remarks }}</td>
            </tr>
        @endforeach
    </table>
    <div class="sign">
        <div>Clerk / In-charge<span class="sd">ڪلارڪ / انچارج</span></div>
        <div>Date<span class="sd">تاريخ</span></div>
        <div>{{ $principal ?: 'Head Master' }}<span class="sd">هيڊ ماستر</span></div>
    </div>
</div>
</body>
</html>

@php
    $sch = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $schSd = $school->sindhi_name ?? '';
    $principal = $school->principal_name ?? '';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Relief Roster {{ $dateLabel }}</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); }
    @page { size: A4 portrait; margin: 8mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    :root { --g: #0F5132; --g2: #1b7a4d; --gold: #DBB43C; --ink: #1f2a24; }
    body { font-family: 'Inter', Arial, sans-serif; color: var(--ink); font-size: 12.5px; margin: 0; padding: 8px; background: #eef1ee; }
    .sd { font-family: 'CustomSindhi', 'Noto Naskh Arabic', serif; direction: rtl; unicode-bidi: embed; line-height: 1.7; }
    .pg { width: 194mm; min-height: 280mm; margin: 0 auto; background: #fff; border-radius: 14px; overflow: hidden; position: relative; box-shadow: 0 2px 12px rgba(0,0,0,.15); padding-bottom: 26mm; }
    .head { background: linear-gradient(135deg, #0a3a24, #1b7a4d); color: #fff; padding: 12px 16px 10px; text-align: center; border-bottom: 4px solid var(--gold); position: relative; }
    .head img { position: absolute; left: 14px; top: 12px; width: 54px; height: 54px; background: #fff; border-radius: 50%; padding: 3px; object-fit: contain; }
    .head h1 { font-family: 'Baloo 2', 'Inter', sans-serif; font-size: 19px; margin: 0; }
    .head .sd-n { font-size: 15px; color: #f4e4a6; }
    .pill { display: inline-block; margin-top: 6px; background: var(--gold); color: #3a2c00; border-radius: 999px; padding: 3px 16px; font-weight: 700; font-size: 13px; }
    .pill .sd { font-size: 14px; margin-left: 8px; }
    .meta { display: flex; justify-content: space-between; margin: 14px 16px 8px; font-size: 14px; font-weight: 700; color: var(--g); }
    .meta .sd { display: inline-block; font-size: 14px; font-weight: 400; color: #555; margin: 0 6px; }
    table { width: calc(100% - 32px); margin: 0 16px; border-collapse: collapse; }
    th { background: var(--g); color: #fff; padding: 6px 5px; font-size: 11.5px; text-align: left; vertical-align: top; }
    th .sd { display: block; font-size: 12px; color: #f4e4a6; font-weight: 400; text-align: left; direction: ltr; }
    td { padding: 8px 5px; border-bottom: 1px solid #d8e4d8; font-size: 12.5px; vertical-align: middle; }
    tr:nth-child(even) td { background: #f6f9f6; }
    td small { color: #777; display: block; font-size: 10.5px; }
    .sig { width: 70px; }
    .none { color: #c0392b; font-style: italic; }
    .sign { position: absolute; left: 16px; right: 16px; bottom: 10px; display: flex; justify-content: space-between; }
    .sign div { width: 30%; border-top: 1px solid #333; text-align: center; padding-top: 2px; font-size: 11px; } .sign .sd { font-size: 12.5px; display: block; }
    .bar { text-align: center; margin: 4px 0 10px; } .bar button { padding: 8px 22px; border-radius: 8px; border: 0; background: var(--g); color: #fff; font-size: 14px; }
    @media print { body { background: #fff; padding: 0; } .bar { display: none; } .pg { margin: 0; border-radius: 0; box-shadow: none; width: auto; min-height: 281mm; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button></div>
<div class="pg">
    <div class="head">
        <img src="{{ $logo }}" alt="">
        <h1>{{ $sch }}</h1>
        @if ($schSd)<div class="sd sd-n">{{ $schSd }}</div>@endif
        <div class="pill">Relief Roster<span class="sd">ريليف ڊيوٽي جي لسٽ</span></div>
    </div>
    <div class="meta"><span>Date <span class="sd">تاريخ</span> : <span dir="ltr">{{ $dateLabel }}</span></span><span>{{ $dayName }}</span></div>
    @if (empty($needs))
        <p style="text-align:center;margin-top:30px">No relief needed.<span class="sd" style="display:block">ڪا ريليف ڊيوٽي گهربل ناهي.</span></p>
    @else
        <table>
            <tr>
                <th>Period<span class="sd">پيريڊ</span></th>
                <th>Class<span class="sd">ڪلاس</span></th>
                <th>Subject<span class="sd">مضمون</span></th>
                <th>Absent teacher<span class="sd">غير حاضر استاد</span></th>
                <th>Relief teacher<span class="sd">ريليف استاد</span></th>
                <th class="sig">Sign<span class="sd">دستخط</span></th>
            </tr>
            @foreach ($needs as $n)
                <tr>
                    <td><b>{{ $n['period'] }}</b>@if ($n['time'])<small>{{ $n['time'] }}</small>@endif</td>
                    <td>{{ $n['class'] }}</td>
                    <td>{{ $n['subject'] }}</td>
                    <td>{{ $n['absent']?->name }}</td>
                    <td>@if ($n['chosen'])<b>{{ $byId->get($n['chosen'])?->name }}</b>@else<span class="none">—</span>@endif</td>
                    <td></td>
                </tr>
            @endforeach
        </table>
    @endif
    <div class="sign">
        <div>Time Table In-charge<span class="sd">ٽائيم ٽيبل انچارج</span></div>
        <div>Date<span class="sd">تاريخ</span></div>
        <div>{{ $principal ?: 'Head Master' }}<span class="sd">هيڊ ماستر</span></div>
    </div>
</div>
</body>
</html>

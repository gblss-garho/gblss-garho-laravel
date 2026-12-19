@php
    $sch = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $schSd = $school->sindhi_name ?? '';
    $principal = $school->principal_name ?? '';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
    $sub = collect(['category', 'location', 'condition'])->map(fn ($k) => ! empty($f[$k]) ? ucfirst($k).': '.$f[$k] : null)->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Asset Register</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); }
    @page { size: {{ $hto ? 'A4 portrait' : 'A4 landscape' }}; margin: 8mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    :root { --g: #0F5132; --g2: #1b7a4d; --gold: #DBB43C; --ink: #1f2a24; }
    body { font-family: 'Inter', Arial, sans-serif; color: var(--ink); font-size: 11.5px; margin: 0; padding: 8px; background: #eef1ee; }
    .sd { font-family: 'CustomSindhi', 'Noto Naskh Arabic', serif; direction: rtl; unicode-bidi: embed; line-height: 1.6; }
    .pg { width: {{ $hto ? '194mm' : '281mm' }}; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.15); padding-bottom: 14px; }
    .head { background: linear-gradient(135deg, #0a3a24, #1b7a4d); color: #fff; padding: 8px 16px 8px; text-align: center; border-bottom: 4px solid var(--gold); position: relative; }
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
    td.c { text-align: center; }
    tr.tot td { background: #fff6dc !important; font-weight: 800; border-top: 2px solid var(--gold); }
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
        <div class="pill">Asset Register<span class="sd">اثاثن جو رجسٽر</span></div>
    </div>
    @if ($hto)
        <div class="sub" style="text-align:center;font-size:13px;font-weight:700;color:var(--g)">Handing Taking Over (HTO) &nbsp;·&nbsp; Dated: {{ $htoDate }}</div>
        <table>
            <thead><tr><th style="width:36px">SN<span class="sd">نمبر</span></th><th>Name of Article<span class="sd">سامان جو نالو</span></th><th class="c" style="width:48px">Qty<span class="sd">تعداد</span></th><th>Remarks<span class="sd">ريمارڪس</span></th></tr></thead>
            @foreach ($items as $n => $i)
                <tr><td>{{ sprintf('%02d', $n + 1) }}</td><td>{{ $i->name }}</td><td class="c"><b>{{ sprintf('%02d', $i->quantity) }}</b></td><td>{{ trim(preg_replace('/^HTO 12-10-2024\s*—?\s*/', '', (string) $i->remarks)) }}</td></tr>
            @endforeach
        </table>
        <div class="sign" style="margin-top:60px"><div>Over Handed by<span class="sd">حوالي ڪندڙ</span></div><div></div><div>Over Taken by<span class="sd">وصول ڪندڙ</span></div></div>
    @else
    <div class="sub">As on {{ now()->format('d M Y') }}@if ($sub) · {{ $sub }}@endif</div>
    <table>
        <thead><tr>
            <th>Reg. No<span class="sd">نمبر</span></th><th>Item<span class="sd">سامان</span></th><th>Category<span class="sd">قسم</span></th>
            <th class="c">Qty<span class="sd">تعداد</span></th><th>Location<span class="sd">جڳهه</span></th><th>Condition<span class="sd">حالت</span></th>
            <th>Source / Date<span class="sd">ذريعو / تاريخ</span></th><th>Amount<span class="sd">رقم</span></th><th>Remarks<span class="sd">ريمارڪس</span></th>
        </tr></thead>
        @foreach ($items as $i)
            <tr>
                <td>{{ $i->reg_no }}</td><td><b>{{ $i->name }}</b></td><td>{{ $i->category }}</td><td class="c"><b>{{ $i->quantity }}</b></td>
                <td>{{ $i->location }}</td><td>{{ $i->condition }}</td>
                <td>{{ $i->source }}@if ($i->acquired_on)<br>{{ \Illuminate\Support\Carbon::parse($i->acquired_on)->format('d M Y') }}@endif</td>
                <td>{{ $i->amount !== null ? number_format($i->amount) : '' }}</td><td>{{ $i->remarks }}</td>
            </tr>
        @endforeach
        <tr class="tot"><td colspan="3">Total — {{ $items->count() }} items</td><td class="c">{{ $totalQty }}</td><td colspan="3"></td><td>{{ $totalAmount ? number_format($totalAmount) : '' }}</td><td></td></tr>
    </table>
    @endif
    @unless ($hto)
    <div class="sign">
        <div>Store In-charge<span class="sd">اسٽور انچارج</span></div>
        <div>Date<span class="sd">تاريخ</span></div>
        <div>{{ $principal ?: 'Head Master' }}<span class="sd">هيڊ ماستر</span></div>
    </div>
    @endunless
</div>
</body>
</html>

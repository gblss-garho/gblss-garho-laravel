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
<title>Leave Statement {{ $t->name }} {{ $year }}</title>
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
    .stu { display: flex; align-items: center; gap: 14px; margin: 14px 16px 8px; padding: 12px; background: linear-gradient(135deg, #f4f8f4, #fffbea); border: 1px solid #d8e4d8; border-radius: 14px; }
    .ph { width: 74px; height: 74px; border-radius: 50%; background: var(--g2); color: #fff; font: 800 30px 'Baloo 2', sans-serif; display: grid; place-items: center; overflow: hidden; border: 3px solid var(--gold); flex: none; }
    .ph img { width: 100%; height: 100%; object-fit: cover; }
    .stu .nm { font: 800 21px 'Baloo 2', sans-serif; color: var(--g); line-height: 1.15; }
    .kv { display: flex; flex-wrap: wrap; gap: 4px 22px; margin-top: 4px; font-size: 12px; } .kv small { color: #6a6a6a; }
    .sum { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 0 16px 10px; }
    .sum div { text-align: center; border-radius: 12px; padding: 7px 4px; background: #f6f8f6; border: 1px solid #e0e8e0; }
    .sum b { display: block; font: 800 22px 'Baloo 2', sans-serif; line-height: 1.15; } .sum span { font-size: 10.5px; color: #555; display: block; } .sum .sd { font-size: 11.5px; }
    .sum .u b { color: #c0392b; } .sum .r b { color: #1b7a4d; }
    h3 { margin: 12px 16px 4px; font-size: 13px; color: var(--g); } h3 .sd { font-size: 13px; color: #666; margin-left: 8px; font-weight: 400; }
    table { width: calc(100% - 32px); margin: 0 16px; border-collapse: collapse; }
    th { background: var(--g); color: #fff; padding: 6px 5px; font-size: 11.5px; text-align: left; vertical-align: top; }
    th .sd { display: block; font-size: 12px; color: #f4e4a6; font-weight: 400; direction: ltr; text-align: left; }
    td { padding: 6px 5px; border-bottom: 1px solid #d8e4d8; font-size: 12.5px; vertical-align: middle; }
    tr:nth-child(even) td { background: #f6f9f6; }
    td .sd { display: block; font-size: 12px; color: #666; direction: ltr; text-align: left; line-height: 1.4; }
    td.n { text-align: center; font-weight: 700; } .neg { color: #c0392b; } .pos { color: #1b7a4d; }
    tr.tot td { background: #fff6dc !important; font-weight: 800; border-top: 2px solid var(--gold); }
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
        <div class="pill">Leave Statement &bull; {{ $year }}<span class="sd">موڪل جو بيان</span></div>
    </div>

    <div class="stu">
        <div class="ph">@if (! empty($t->photo_url))<img src="{{ \Illuminate\Support\Str::startsWith($t->photo_url, ['data:','http','/']) ? $t->photo_url : '/'.$t->photo_url }}" alt="" onerror="this.remove()">@else{{ mb_strtoupper(mb_substr($t->name, 0, 1)) }}@endif</div>
        <div>
            <div class="nm">{{ $t->name }}</div>
            <div class="kv">
                <span><small>Designation</small> <b>{{ $t->designation ?: '—' }}</b></span>
                @if ($t->subject)<span><small>Subject</small> <b>{{ $t->subject }}</b></span>@endif
            </div>
        </div>
    </div>

    <div class="sum">
        <div><b>{{ $total }}</b><span>Yearly quota</span><span class="sd">سالياني ڪوٽا</span></div>
        <div class="u"><b>{{ $usedTotal }}</b><span>Used</span><span class="sd">استعمال ٿيل</span></div>
        <div class="r"><b>{{ $total - $usedTotal }}</b><span>Remaining</span><span class="sd">باقي</span></div>
        <div><b>{{ $optional }}</b><span>Optional leaves taken</span><span class="sd">ٻيون (گهرجي مطابق) موڪلون</span></div>
    </div>

    <table>
        <tr>
            <th>Leave type<span class="sd">موڪل جو قسم</span></th>
            <th style="text-align:center">Total<span class="sd" style="text-align:center">ڪل</span></th>
            <th style="text-align:center">Used<span class="sd" style="text-align:center">استعمال</span></th>
            <th style="text-align:center">Remaining<span class="sd" style="text-align:center">باقي</span></th>
        </tr>
        @foreach ($rows as $r)
            <tr>
                <td>{{ $r['name'] }}<span class="sd">{{ $r['sd'] }}</span></td>
                <td class="n">{{ $r['total'] > 0 ? $r['total'] : '—' }}</td>
                <td class="n">{{ $r['used'] }}</td>
                <td class="n {{ ($r['left'] ?? 0) < 0 ? 'neg' : 'pos' }}">{{ $r['left'] ?? '—' }}</td>
            </tr>
        @endforeach
        <tr class="tot"><td>Total (quota leave)</td><td class="n">{{ $total }}</td><td class="n">{{ $usedTotal }}</td><td class="n">{{ $total - $usedTotal }}</td></tr>
    </table>
    <p style="margin:6px 16px 0;font-size:11px;color:#666">Other leave types are optional and need-based, with no fixed quota. <span class="sd" style="display:block;direction:rtl;font-size:12px">ٻيون موڪلون گهرجي مطابق آهن، انهن جو ڪو مقرر ڪوٽا ناهي.</span></p>

    @if ($taken->isNotEmpty())
        <h3>Leaves taken in {{ $year }}<span class="sd">هن سال وٺيل موڪلون</span></h3>
        <table>
            <tr><th>Date</th><th>Type</th><th>Reason</th></tr>
            @foreach ($taken as $l)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($l->date)->format('d M Y') }}</td><td>{{ ($l->leave_type ?? null) ?: 'Casual Leave' }}</td><td>{{ \Illuminate\Support\Str::limit($l->reason, 70) }}</td></tr>
            @endforeach
        </table>
    @endif

    <div class="sign">
        <div>Teacher<span class="sd">استاد</span></div>
        <div>Date<span class="sd">تاريخ</span></div>
        <div>{{ $principal ?: 'Head Master' }}<span class="sd">هيڊ ماستر</span></div>
    </div>
</div>
</body>
</html>

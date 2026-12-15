@php
    $sch = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $schSd = $school->sindhi_name ?? '';
    $principal = $school->principal_name ?? '';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
    $col = fn ($v) => $v === null ? '#bbb' : ($v >= 85 ? '#1b7a4d' : ($v >= 70 ? '#d99a1b' : '#c0392b'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Report {{ $label }}</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); }
    @page { size: A4 portrait; margin: 8mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    :root { --g: #0F5132; --g2: #1b7a4d; --gold: #DBB43C; --ink: #1f2a24; }
    body { font-family: 'Inter', Arial, sans-serif; color: var(--ink); font-size: 12.5px; margin: 0; padding: 8px; background: #eef1ee; }
    .sd { font-family: 'CustomSindhi', 'Noto Naskh Arabic', serif; direction: rtl; unicode-bidi: embed; line-height: 1.7; }
    .pg { width: 194mm; min-height: 280mm; margin: 0 auto 10px; background: #fff; border-radius: 14px; overflow: hidden; position: relative; page-break-after: always; box-shadow: 0 2px 12px rgba(0,0,0,.15); padding-bottom: 26mm; }
    .pg:last-of-type { page-break-after: auto; }
    .head { background: linear-gradient(135deg, #0a3a24, #1b7a4d); color: #fff; padding: 12px 16px 10px; text-align: center; border-bottom: 4px solid var(--gold); position: relative; }
    .head img { position: absolute; left: 14px; top: 12px; width: 54px; height: 54px; background: #fff; border-radius: 50%; padding: 3px; object-fit: contain; }
    .head h1 { font-family: 'Baloo 2', 'Inter', sans-serif; font-size: 19px; margin: 0; letter-spacing: .3px; }
    .head .sd-n { font-size: 15px; color: #f4e4a6; }
    .pill { display: inline-block; margin-top: 6px; background: var(--gold); color: #3a2c00; border-radius: 999px; padding: 3px 16px; font-weight: 700; font-size: 13px; }
    .pill .sd { font-size: 14px; margin-left: 8px; }
    .stu { display: flex; align-items: center; gap: 14px; margin: 14px 16px 6px; padding: 12px; background: linear-gradient(135deg, #f4f8f4, #fffbea); border: 1px solid #d8e4d8; border-radius: 14px; }
    .ph { width: 74px; height: 74px; border-radius: 50%; background: var(--g2); color: #fff; font: 800 30px 'Baloo 2', sans-serif; display: grid; place-items: center; overflow: hidden; border: 3px solid var(--gold); flex: none; }
    .ph img { width: 100%; height: 100%; object-fit: cover; }
    .stu .nm { font: 800 21px 'Baloo 2', sans-serif; color: var(--g); line-height: 1.15; }
    .kv { display: flex; flex-wrap: wrap; gap: 4px 22px; margin-top: 4px; } .kv span { font-size: 12px; } .kv small { color: #6a6a6a; } .kv .sd { font-size: 11.5px; color: #6a6a6a; margin: 0 4px; }
    .sec { margin: 12px 16px 0; }
    .st { display: flex; justify-content: space-between; align-items: center; background: var(--g); color: #fff; border-radius: 10px 10px 0 0; padding: 5px 12px; font-weight: 700; font-size: 13px; }
    .st .sd { font-size: 14px; color: #f4e4a6; }
    .body { border: 1px solid #d8e4d8; border-top: 0; border-radius: 0 0 10px 10px; padding: 10px 12px; }
    .att { display: flex; gap: 14px; align-items: center; }
    .ring { --p: 0; --c: #1b7a4d; width: 92px; height: 92px; border-radius: 50%; background: conic-gradient(var(--c) calc(var(--p) * 1%), #e6e6e6 0); display: grid; place-items: center; flex: none; }
    .ring i { width: 68px; height: 68px; border-radius: 50%; background: #fff; display: grid; place-items: center; font: 800 19px 'Baloo 2', sans-serif; font-style: normal; color: var(--c); }
    .face { font-size: 38px; line-height: 1; flex: none; text-align: center; }
    .tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; flex: 1; }
    .tile { text-align: center; border-radius: 10px; padding: 5px 2px; background: #f6f8f6; border: 1px solid #e0e8e0; }
    .tile b { display: block; font: 800 20px 'Baloo 2', sans-serif; line-height: 1.1; } .tile span { display: block; font-size: 10.5px; color: #555; } .tile .sd { font-size: 11.5px; }
    .t-p b { color: #1b7a4d; } .t-a b { color: #c0392b; } .t-l b { color: #2f6fd0; }
    .trend { margin-top: 6px; font-size: 11.5px; color: #444; } .up { color: #1b7a4d; font-weight: 700; } .down { color: #c0392b; font-weight: 700; }
    .subj { display: flex; align-items: center; gap: 8px; margin: 5px 0; }
    .subj .n { width: 92px; font-weight: 600; flex: none; }
    .subj .tr { flex: 1; height: 15px; background: #e9ece9; border-radius: 99px; overflow: hidden; }
    .subj .tr i { display: block; height: 100%; border-radius: 99px; }
    .subj .v { width: 42px; text-align: right; font-weight: 800; flex: none; }
    .sum { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 10px; }
    .sum div { text-align: center; border-radius: 12px; padding: 7px 4px; background: #f6f8f6; border: 1px solid #e0e8e0; }
    .sum b { display: block; font: 800 20px 'Baloo 2', sans-serif; line-height: 1.15; } .sum span { font-size: 10.5px; color: #555; display: block; } .sum .sd { font-size: 11.5px; }
    .ok { background: #e4f4ea !important; border-color: #8fcfa7 !important; } .ok b { color: #1b7a4d; } .no { background: #fde8e6 !important; border-color: #eba39c !important; } .no b { color: #c0392b; }
    .rm { list-style: none; margin: 0; padding: 0; }
    .rm li { display: flex; gap: 10px; align-items: center; margin: 5px 0; padding: 6px 10px; border-radius: 10px; border-left: 5px solid; }
    .rm .good { background: #e8f5ee; border-color: #1b7a4d; } .rm .mid { background: #fff6dc; border-color: #e0a52b; } .rm .bad { background: #fde8e6; border-color: #c0392b; }
    .rm .e { flex: 1; font-size: 12px; } .rm .s { flex: 1; font-size: 14px; text-align: right; }
    .lines div { border-bottom: 1px solid #9a9a9a; height: 24px; }
    .sign { position: absolute; left: 16px; right: 16px; bottom: 10px; display: flex; justify-content: space-between; }
    .sign div { width: 30%; border-top: 1px solid #333; text-align: center; padding-top: 2px; font-size: 11px; } .sign .sd { font-size: 12.5px; display: block; }
    .bar { text-align: center; margin: 4px 0 10px; } .bar button { padding: 8px 22px; border-radius: 8px; border: 0; background: var(--g); color: #fff; font-size: 14px; }

    .days { display: grid; grid-template-columns: repeat(auto-fill, minmax(34px, 1fr)); gap: 4px; }
    .dd { text-align: center; border-radius: 7px; padding: 2px 0; font-size: 10px; border: 1px solid #dde4dd; background: #f6f8f6; }
    .dd b { display: block; font-size: 13px; line-height: 1.2; } .dd i { font-style: normal; font-size: 9px; color: #777; }
    .dd.P { background: #e4f4ea; border-color: #8fcfa7; } .dd.P b { color: #1b7a4d; }
    .dd.T { background: #fff3cf; border-color: #e0c060; } .dd.T b { color: #a87400; }
    .dd.V { background: #e6efff; border-color: #a9c4f0; } .dd.V b { color: #2f6fd0; }
    .dd.A { background: #fde8e6; border-color: #eba39c; } .dd.A b { color: #c0392b; }
    .leg { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-top: 8px; font-size: 11px; color: #444; } .leg .sd { font-size: 12px; margin-left: 3px; }
    .stars { font-size: 22px; letter-spacing: 3px; color: #DBB43C; } .stars .off { color: #d9d9d9; }
    .rate { text-align: center; flex: none; } .rate b { display: block; font: 800 15px 'Baloo 2', sans-serif; color: var(--g); }
    @media print { body { background: #fff; padding: 0; } .bar { display: none; } .pg { margin: 0; border-radius: 0; box-shadow: none; width: auto; min-height: 281mm; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button></div>
@foreach ($items as $it)
    @php
        $t = $it['teacher']; $pct = $it['pct']; $ok = $it['enough'];
        $stars = $ok ? (int) round(($pct ?? 0) / 20) : 0;
        [$rEn, $rSd] = ! $ok ? ['Not enough days yet', 'اڃا ڪافي ڏينهن ناهن'] : ($pct >= 95 ? ['Excellent', 'شاندار'] : ($pct >= 85 ? ['Good', 'سٺو'] : ($pct >= 70 ? ['Average', 'اوسط'] : ['Needs improvement', 'بهتر ٿيڻ گهرجي'])));
    @endphp
    <div class="pg">
        <div class="head">
            <img src="{{ $logo }}" alt="">
            <h1>{{ $sch }}</h1>
            @if ($schSd)<div class="sd sd-n">{{ $schSd }}</div>@endif
            <div class="pill">Staff Monthly Performance Report &bull; {{ $label }}<span class="sd">اسٽاف ماھوار ڪارڪردگي رپورٽ</span></div>
        </div>

        <div class="stu">
            <div class="ph">@if (! empty($t->photo_url))<img src="{{ \Illuminate\Support\Str::startsWith($t->photo_url, ['data:','http','/']) ? $t->photo_url : '/'.$t->photo_url }}" alt="" onerror="this.remove()">@else{{ mb_strtoupper(mb_substr($t->name, 0, 1)) }}@endif</div>
            <div style="flex:1">
                <div class="nm">{{ $t->name }}</div>
                <div class="kv">
                    <span><small>Designation</small><span class="sd">عهدو</span> <b>{{ $t->designation ?: '—' }}</b></span>
                    @if ($t->subject)<span><small>Subject</small><span class="sd">مضمون</span> <b>{{ $t->subject }}</b></span>@endif
                    @if ($t->qualification)<span><small>Qualification</small><span class="sd">تعليم</span> <b>{{ $t->qualification }}</b></span>@endif
                </div>
            </div>
            <div class="rate"><div class="stars">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $stars ? '' : 'off' }}">★</span>@endfor</div><b>{{ $rEn }}</b><span class="sd" style="font-size:12.5px">{{ $rSd }}</span></div>
        </div>

        <div class="sec">
            <div class="st"><span>Attendance &amp; punctuality &mdash; {{ $label }}</span><span class="sd">حاضري ۽ وقت جي پابندي</span></div>
            <div class="body">
                <div class="att">
                    <div class="ring" style="--p: {{ $pct ?? 0 }}; --c: {{ $ok ? $col($pct) : '#8a8a8a' }}"><i>{{ $pct === null ? '—' : $pct.'%' }}</i></div>
                    <div class="tiles" style="grid-template-columns: repeat(5, 1fr)">
                        <div class="tile t-p"><b>{{ $it['present'] }}</b><span>Present</span><span class="sd">حاضر</span></div>
                        <div class="tile"><b style="color:#a87400">{{ $it['late'] }}</b><span>Late</span><span class="sd">دير سان</span></div>
                        <div class="tile t-l"><b>{{ $it['leave'] }}</b><span>Leave</span><span class="sd">موڪل</span></div>
                        <div class="tile t-a"><b>{{ $it['absent'] }}</b><span>Absent</span><span class="sd">غير حاضر</span></div>
                        <div class="tile"><b>{{ $it['late_minutes'] }}</b><span>Late minutes</span><span class="sd">دير جا منٽ</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sec">
            <div class="st"><span>Day by day</span><span class="sd">ڏينهون ڏينهن</span></div>
            <div class="body">
                <div class="days">
                    @foreach ($days as $k => $day)
                        @php $code = $it['cells'][$k]['code'] ?? '-'; @endphp
                        <div class="dd {{ $code }}"><b>{{ $day['date']->format('j') }}</b><i>{{ $code === '-' || $code === 'O' ? '' : $code }}</i></div>
                    @endforeach
                </div>
                <div class="leg">
                    <span><b style="color:#1b7a4d">P</b> Present<span class="sd">حاضر</span></span>
                    <span><b style="color:#a87400">T</b> Late<span class="sd">دير سان</span></span>
                    <span><b style="color:#2f6fd0">V</b> Leave<span class="sd">موڪل</span></span>
                    <span><b style="color:#c0392b">A</b> Absent<span class="sd">غير حاضر</span></span>
                </div>
            </div>
        </div>

        <div class="sec">
            <div class="st"><span>Remarks</span><span class="sd">ريمارڪس</span></div>
            <div class="body">
                <ul class="rm">
                    @foreach ($it['remarks'] as [$tone, $en, $sd])
                        <li class="{{ $tone }}"><span class="e">{{ $en }}</span><span class="s sd">{{ $sd }}</span></li>
                    @endforeach
                </ul>
                <div class="lines"><div></div><div></div></div>
            </div>
        </div>

        <div class="sign">
            <div>Teacher<span class="sd">استاد</span></div>
            <div>Date<span class="sd">تاريخ</span></div>
            <div>{{ $principal ?: 'Head Master' }}<span class="sd">هيڊ ماستر</span></div>
        </div>
    </div>
@endforeach
</body>
</html>

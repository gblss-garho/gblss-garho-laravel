@php
    $sch = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $schSd = $school->sindhi_name ?? '';
    $principal = $school->principal_name ?? '';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
    $faces = ['regular' => '😊', 'average' => '😐', 'irregular' => '😟', 'none' => '📅'];
    $col = fn ($v) => $v === null ? '#bbb' : ($v >= 85 ? '#1b7a4d' : ($v >= 70 ? '#d99a1b' : '#c0392b'));
    $bar = fn ($v) => $v < 33 ? '#c0392b' : ($v < 50 ? '#e0a52b' : '#1b7a4d');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Progress Report {{ $class }} {{ $label }}</title>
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
    @media print { body { background: #fff; padding: 0; } .bar { display: none; } .pg { margin: 0; border-radius: 0; box-shadow: none; width: auto; min-height: 281mm; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button></div>
@foreach ($items as $it)
    @php $s = $it['student']; $a = $it['att']; $m = $it['mark']; $pct = $a['pct'] ?? null; $pp = $it['prevPct'];
         $trend = ($pct !== null && $pp !== null) ? $pct - $pp : null; $lvl = $enough ? ($a['level'] ?? 'none') : 'none'; @endphp
    <div class="pg">
        <div class="head">
            <img src="{{ $logo }}" alt="">
            <h1>{{ $sch }}</h1>
            @if ($schSd)<div class="sd sd-n">{{ $schSd }}</div>@endif
            <div class="pill">Monthly Performance Report &bull; {{ $label }}<span class="sd">ماھوار ڪارڪردگي رپورٽ</span></div>
        </div>

        <div class="stu">
            <div class="ph">@if (! empty($s->photo_url))<img src="{{ $s->photo_url }}" alt="" onerror="this.remove()">@else{{ mb_strtoupper(mb_substr($s->name, 0, 1)) }}@endif</div>
            <div>
                <div class="nm">{{ $s->name }}</div>
                <div class="kv">
                    <span><small>Father</small><span class="sd">پيءُ</span> <b>{{ $s->father_name ?: '—' }}</b></span>
                    <span><small>GR No.</small><span class="sd">GR نمبر</span> <b>{{ $s->gr_number }}</b></span>
                    <span><small>Class</small><span class="sd">ڪلاس</span> <b>{{ $class }}</b></span>
                </div>
            </div>
        </div>

        <div class="sec">
            <div class="st"><span>Attendance &mdash; {{ $label }}</span><span class="sd">حاضري</span></div>
            <div class="body">
                <div class="att">
                    <div class="ring" style="--p: {{ $pct ?? 0 }}; --c: {{ $enough ? $col($pct) : '#8a8a8a' }}"><i>{{ $pct === null ? '—' : $pct.'%' }}</i></div>
                    <div class="face">{{ $faces[$lvl] }}</div>
                    <div class="tiles">
                        <div class="tile"><b>{{ $days }}</b><span>School days</span><span class="sd">اسڪول جا ڏينهن</span></div>
                        <div class="tile t-p"><b>{{ $a['p'] ?? '—' }}</b><span>Present</span><span class="sd">حاضر</span></div>
                        <div class="tile t-a"><b>{{ $a['a'] ?? '—' }}</b><span>Absent</span><span class="sd">غير حاضر</span></div>
                        <div class="tile t-l"><b>{{ $a['l'] ?? '—' }}</b><span>Leave</span><span class="sd">موڪل</span></div>
                    </div>
                </div>
                @if ($trend !== null)
                    <div class="trend"><span>Compared with last month</span>
                        <b class="{{ $trend >= 0 ? 'up' : 'down' }}">{{ $trend > 0 ? '▲ +' : ($trend < 0 ? '▼ ' : '= ') }}{{ $trend }}%</b>
                        <span class="sd" style="display:inline-block">گذريل مهيني جي ڀيٽ ۾</span></div>
                @endif
            </div>
        </div>

        @if ($exam !== '')
            <div class="sec">
                <div class="st"><span>{{ $exam }} &mdash; {{ $year }}</span><span class="sd">امتحان جا نمبر</span></div>
                <div class="body">
                    @if ($m && $m['appeared'])
                        @foreach ($columns as $ci => $c)
                            @php $v = $m['cells'][$ci] ?? ''; @endphp
                            <div class="subj">
                                <span class="n">{{ $c['label'] }}</span>
                                <span class="tr">@if (is_numeric($v))<i style="width: {{ min(100, max(2, (float) $v)) }}%; background: {{ $bar((float) $v) }}"></i>@endif</span>
                                <span class="v">{{ $v === null ? 'Abs' : ($v === '' ? '—' : \App\Support\ResultSheet::fmt($v, 0)) }}</span>
                            </div>
                        @endforeach
                        <div class="sum">
                            <div><b>{{ \App\Support\ResultSheet::fmt($m['total'], 0) }}</b><span>Total</span><span class="sd">ڪل نمبر</span></div>
                            <div><b>{{ round($m['pct'], 1) }}%</b><span>Percentage</span><span class="sd">سيڪڙو</span></div>
                            <div class="{{ $m['pass'] ? 'ok' : 'no' }}"><b>{{ $m['pass'] ? 'Pass ✓' : 'Fail ✗' }}</b><span>Result</span><span class="sd">{{ $m['pass'] ? 'پاس' : 'فيل' }}</span></div>
                            <div><b>{{ $m['position'] ?? '—' }}</b><span>Position</span><span class="sd">پوزيشن</span></div>
                        </div>
                    @else
                        <p>Marks not entered. <span class="sd">نمبر داخل نه ڪيا ويا آهن.</span></p>
                    @endif
                </div>
            </div>
        @endif

        <div class="sec">
            <div class="st"><span>Remarks</span><span class="sd">ريمارڪس</span></div>
            <div class="body">
                <ul class="rm">
                    @foreach ($it['remarks'] as [$tone, $en, $sd])
                        <li class="{{ $tone }}"><span class="e">{{ $en }}</span><span class="s sd">{{ $sd }}</span></li>
                    @endforeach
                </ul>
                <div class="lines"><div></div><div></div><div></div></div>
            </div>
        </div>

        <div class="sign">
            <div>Class Teacher<span class="sd">ڪلاس ٽيچر</span></div>
            <div>Parent / Guardian<span class="sd">والدين / سرپرست</span></div>
            <div>{{ $principal ?: 'Head Master' }}<span class="sd">{{ $principal ? 'هيڊ ماستر' : 'هيڊ ماستر' }}</span></div>
        </div>
    </div>
@endforeach
</body>
</html>

{{-- expects $sheet, $classes, $class (null = all), $today --}}
    @php
        $show = array_values(array_filter($classes, fn ($c) => $class === null || $class === $c));
        $by = $sheet->entries->groupBy('class_name');
        // one row per (date, time); one column per class, merged into "VI-VIII" when every class has the same papers
        $slots = $sheet->entries->filter(fn ($e) => in_array($e->class_name, $show, true))
            ->sortBy(fn ($e) => $e->paper_date->toDateString().'-'.str_pad((string) $e->id, 9, '0', STR_PAD_LEFT))
            ->map(fn ($e) => $e->paper_date->toDateString().'|'.$e->time_text)->unique()->values();
        $cell = fn ($c, $slot) => ($by[$c] ?? collect())->first(fn ($e) => $e->paper_date->toDateString().'|'.$e->time_text === $slot);
        $text = fn ($c, $slot) => ($e = $cell($c, $slot)) ? $e->subject.($e->note ? ' ('.$e->note.')' : '') : '';
        $same = count($show) > 1 && collect($slots)->every(fn ($sl) => collect($show)->map(fn ($c) => $text($c, $sl))->unique()->count() === 1);
        $cols = $same ? [implode('-', [$show[0], end($show)]) => $show[0]] : array_combine($show, $show);
    @endphp
    @once
    <style>
        .ds-cap { text-align:center; margin:0 0 14px; }
        .ds-cap b { display:block; font-family:'Noto Serif',Georgia,serif; font-size:20px; color:#0F5132; letter-spacing:.02em; }
        .ds-cap span { display:inline-block; margin-top:6px; padding:5px 16px; border-radius:999px; background:#FDF3D8; color:#8B6B00; font-weight:700; font-size:13px; letter-spacing:.12em; text-transform:uppercase; }
        .ds-wrap { overflow-x:auto; border-radius:16px; border:1px solid #D9CFA8; box-shadow:0 8px 20px -12px rgba(15,81,50,.35); }
        table.ds-table { border-collapse:separate; border-spacing:0; width:100%; text-align:center; background:#fff; }
        .ds-table th { background:linear-gradient(180deg,#0F5132,#0a3a24); color:#fff; font-weight:700; padding:12px 10px; font-size:14px; letter-spacing:.04em; border-bottom:3px solid #C9A227; }
        .ds-table th + th { border-left:1px solid rgba(255,255,255,.18); }
        .ds-table td { padding:12px 10px; font-size:15px; border-top:1px solid #EFE8CF; border-left:1px solid #EFE8CF; vertical-align:middle; }
        .ds-table td:first-child { border-left:0; }
        .ds-table tbody tr:nth-child(even) td { background:#FBF9F0; }
        .ds-table td.ds-date { background:#EAF3EF !important; color:#0F5132; white-space:nowrap; line-height:1.35; }
        .ds-table td.ds-date b { display:block; font-size:15px; }
        .ds-table td.ds-date small { color:#6f6a58; font-size:13px; }
        .ds-table td.ds-time { white-space:nowrap; font-weight:600; color:#0F5132; }
        .ds-table td.ds-sub { font-weight:700; color:#1F2A24; }
        .ds-table tr.ds-today td { background:#FFF4CC !important; box-shadow:inset 0 0 0 1px #E3C25A; }
        .ds-table tr.ds-past td { opacity:.55; }
        .ds-badge { display:inline-block; margin-left:6px; padding:1px 8px; border-radius:999px; background:#C9A227; color:#fff; font-size:11px; font-weight:700; }
        @media (max-width: 560px) {
            .ds-table th { padding:9px 4px; font-size:12px; letter-spacing:0; }
            .ds-table td { padding:9px 4px; font-size:13px; }
            .ds-table td.ds-date b { font-size:13px; } .ds-table td.ds-date small { font-size:11px; }
            .ds-badge { display:block; margin:3px 0 0; }
            .lk-card.ds-sheet { padding:16px 10px; }
        }
        @media print {
            .ds-wrap { border:0; box-shadow:none; border-radius:0; overflow:visible; }
            .ds-table th { background:#0F5132 !important; color:#fff !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; padding:6px !important; }
            .ds-table td { padding:6px !important; }
            .ds-table tr.ds-past td { opacity:1; }
            .ds-table tr.ds-today td { background:inherit !important; box-shadow:none; }
            .ds-badge { display:none; }
            .ds-cap b { font-size:16px; } .ds-cap span { padding:0; background:none; }
        }
    </style>
    @endonce
    @php
        // "9:00 AM to 11:00 AM" -> "9:00 – 11:00 AM" (same AM/PM is written once)
        $short = fn ($t) => preg_match('/^\s*(\d{1,2}:\d{2})\s*(AM|PM)\s*to\s*(\d{1,2}:\d{2})\s*(AM|PM)\s*$/i', $t, $m)
            ? (strtoupper($m[2]) === strtoupper($m[4]) ? $m[1].' – '.$m[3].' '.strtoupper($m[4]) : $m[1].' '.strtoupper($m[2]).' – '.$m[3].' '.strtoupper($m[4]))
            : $t;
    @endphp
    @if ($slots->isEmpty())
        <p style="color:#666" class="sd" dir="rtl">هن ڪلاس جا پيپر اڃا شامل نه ٿيا آهن.</p>
    @else
        <div class="ds-cap"><b>{{ $sheet->title }}</b><span>Class {{ count($show) > 1 ? $show[0].' to '.end($show) : $show[0] }} &middot; Date Sheet</span></div>
        <div class="ds-wrap">
        <table class="ds-table">
            <thead><tr><th>Date &amp; Day</th><th>Time</th>@foreach ($cols as $label => $c)<th>Class {{ $label }}</th>@endforeach</tr></thead>
            <tbody>
            @php $perDate = $slots->map(fn ($sl) => explode('|', $sl)[0])->countBy(); $printed = []; @endphp
            @foreach ($slots as $slot)
                @php [$d, $t] = explode('|', $slot); $dt = \Illuminate\Support\Carbon::parse($d); $past = $d < $today; $isToday = $d === $today; @endphp
                <tr class="{{ $past ? 'ds-past' : '' }} {{ $isToday ? 'ds-today' : '' }}">
                    @if (! isset($printed[$d]))
                        @php $printed[$d] = true; @endphp
                        <td class="ds-date" rowspan="{{ $perDate[$d] }}"><b>{{ $dt->format('l') }}</b><small>{{ $dt->format('d-m-Y') }}</small>@if ($isToday)<span class="ds-badge">Today</span>@endif</td>
                    @endif
                    <td class="ds-time">{{ $short($t) }}</td>
                    @foreach ($cols as $label => $c)<td class="ds-sub">{{ $text($c, $slot) }}</td>@endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @endif

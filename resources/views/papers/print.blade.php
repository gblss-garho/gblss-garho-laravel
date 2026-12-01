<!DOCTYPE html>
<html lang="en" dir="{{ $paper->direction }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $paper->exam_title }} - {{ $paper->subject }} ({{ $paper->version_label }})</title>
    @php
        $L = \App\Support\PaperLabels::for($paper->medium);
        $ltr = $paper->direction !== 'rtl';
        $lay = (array) ($paper->layout ?? []);
        $start = $ltr ? 'left' : 'right';
    @endphp
    <style>
        @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); font-display: swap; }
        @page { size: A4 portrait; margin: 10mm 12mm; }
        :root { --fs: 1; }
        * { box-sizing: border-box; }
        body {
            font-family: {!! $ltr ? "'Times New Roman', Times, 'Liberation Serif', serif" : "'CustomSindhi', 'Noto Naskh Arabic', system-ui, serif" !!};
            margin: 0; padding: 12px; color: #111; background: #fff;
            direction: {{ $paper->direction }}; text-align: {{ $start }};
        }
        .no-print { direction: ltr; text-align: left; font-family: system-ui, sans-serif; }
        .tools { margin-bottom: 12px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .btn { padding: 7px 12px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; font-size: 14px; border-radius: 6px; font-family: system-ui, sans-serif; }
        .box { border: 1px solid #999; border-radius: 8px; padding: 10px; background: #fafafa; margin-bottom: 10px; max-width: 760px; }
        .box label { display: block; font-size: 12px; font-weight: 600; margin-top: 6px; }
        .box input[type=text], .box input[type=date], .box input[type=number], .box textarea, .box select { width: 100%; padding: 6px; border: 1px solid #888; border-radius: 5px; font-size: 14px; }
        .box .row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 10px; }
        .flash { padding: 8px 12px; border-radius: 6px; margin-bottom: 8px; }

        /* the paper itself: sized in em so one number (--fs) can shrink it to fit 4 A4 pages */
        #sheet { font-size: calc(14px * var(--fs)); line-height: 1.45; width: 100%; max-width: 186mm; margin: 0 auto; }
        .paper-header { border: 1.5px solid #075C42; padding: 8px 12px; margin-bottom: 8px; }
        .school-title { display: block; font-size: 1.35em; font-weight: bold; text-align: center; color: #075C42; line-height: 1.7; }
        .school-sub { display: block; font-size: .9em; text-align: center; line-height: 1.7; margin-bottom: 3px; }
        .meta-grid { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 2px 12px; font-size: .95em; border-top: 1px solid #999; padding-top: 5px; line-height: 1.6; }
        .stu-row { display: flex; gap: 14px; margin-top: 7px; font-size: .95em; line-height: 1.5; }
        .stu-f { flex: 1; display: flex; align-items: flex-end; gap: 5px; white-space: nowrap; }
        .stu-f .ln { flex: 1; border-bottom: 1px solid #111; height: 1.2em; min-width: 24px; }
        .instr { margin-top: 6px; font-size: .92em; line-height: 1.5; }
        .sec { display: flex; justify-content: space-between; gap: 10px; font-weight: bold; border-bottom: 1.5px solid #111; margin: 10px 0 4px; font-size: 1.05em; line-height: 1.6; break-after: avoid; page-break-after: avoid; }
        .sec-note { font-size: .9em; margin: 0 0 3px; font-style: italic; line-height: 1.5; }
        .grp { display: flex; justify-content: space-between; gap: 10px; font-weight: bold; margin: 6px 0 3px; font-size: 1em; line-height: 1.5; break-after: avoid; page-break-after: avoid; }
        .q-item { margin: 0 0 5px; break-inside: avoid; page-break-inside: avoid; }
        .q-text { font-weight: 600; line-height: 1.5; }
        .q-text .m { font-weight: normal; font-size: .85em; }
        .opts { display: flex; flex-wrap: wrap; column-gap: 1.6em; row-gap: 0; margin-top: 1px; padding-{{ $start }}: 1.5em; line-height: 1.45; }
        .ans-key { margin-top: 2px; font-size: .92em; color: #0b5ed7; font-weight: 600; }
        .q-tools { display: flex; gap: 6px; margin: 3px 0 0; align-items: flex-start; flex-wrap: wrap; font-size: 13px; }
        .q-tools .btn { padding: 3px 9px; font-size: 12px; }
        .q-edit { border: 1px solid #999; border-radius: 6px; padding: 8px; background: #fafafa; margin-top: 6px; width: min(560px, 92vw); }
        .q-edit label { display: block; font-size: 12px; font-weight: 600; margin-top: 4px; }
        .q-edit input[type=text], .q-edit textarea { width: 100%; padding: 5px; border: 1px solid #888; border-radius: 4px; margin: 2px 0 4px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 0; }
            #sheet { max-width: none; }
        }
    </style>
</head>
<body>
    <div class="no-print tools">
        <button type="button" class="btn" onclick="window.print()">Print / Save PDF (A4)</button>
        <a href="{{ route('papers.print', ['paper' => $paper->id, 'key' => $showKey ? 0 : 1]) }}" class="btn">{{ $showKey ? 'Hide Answer Key' : 'Show Answer Key' }}</a>
        <a href="{{ route('papers.index') }}" class="btn">Back to Paper Generator</a>
        <a href="{{ url('/') }}" class="btn">Home</a>
        <span id="pg-info" style="font-size:13px;font-weight:600"></span>
    </div>

    @if(session('success'))<div class="no-print flash" style="background:#dcfce7;border:1px solid #16a34a">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="no-print flash" style="background:#fee2e2;border:1px solid #dc2626">{{ $errors->first() }}</div>@endif

    <details class="no-print box">
        <summary style="cursor:pointer;font-weight:700">Paper ki settings edit karen (title, time, date, zaban, sections)</summary>
        <form method="POST" action="{{ route('papers.update', $paper->id) }}">
            @csrf @method('PUT')
            <div class="row">
                <div><label>Exam ka naam</label><input type="text" name="exam_title" value="{{ $paper->exam_title }}" required></div>
                <div><label>Set / version</label><input type="text" name="version_label" value="{{ $paper->version_label }}" required></div>
                <div><label>Class</label><select name="class_name">@foreach(['VI', 'VII', 'VIII'] as $c)<option value="{{ $c }}" @selected($paper->class_name === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" value="{{ $paper->subject }}" required></div>
                <div><label>Time</label><input type="text" name="duration" value="{{ $paper->duration }}" required></div>
                <div><label>Tareekh</label><input type="date" name="exam_date" value="{{ $paper->exam_date?->format('Y-m-d') }}"></div>
                <div><label>Zaban</label><select name="medium">@foreach(['english' => 'English', 'sindhi' => 'Sindhi', 'urdu' => 'Urdu'] as $k => $v)<option value="{{ $k }}" @selected($paper->medium === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label>Total marks (khali = sawalon ka jod)</label><input type="number" step="0.5" name="total_marks" value="{{ rtrim(rtrim((string) $paper->total_marks, '0'), '.') }}"></div>
            </div>
            <label>Hidayat (instructions)</label><textarea name="instructions" rows="2" dir="auto">{{ $paper->instructions }}</textarea>
            @foreach(['objective' => 'Section A (objective)', 'short' => 'Section B (short)', 'long' => 'Section C (long)'] as $k => $lab)
                <div class="row">
                    <div><label>{{ $lab }}: heading</label><input type="text" name="titles[{{ $k }}]" dir="auto" value="{{ $lay['titles'][$k] ?? '' }}" placeholder="khali = tayyar naam"></div>
                    <div><label>{{ $lab }}: hidayat</label><input type="text" name="notes[{{ $k }}]" dir="auto" value="{{ $lay['notes'][$k] ?? '' }}" placeholder="jaise: Sab sawal hal karen"></div>
                </div>
            @endforeach
            <div style="margin-top:8px"><button type="submit" class="btn">Settings save karen</button></div>
        </form>
        <form method="POST" action="{{ route('papers.format.save', $paper->id) }}" style="display:flex;gap:6px;margin:10px 0 0">
            @csrf
            <input type="text" name="name" placeholder="Is paper ka format naam" maxlength="100" required style="padding:6px;border:1px solid #333;border-radius:6px;flex:1">
            <button type="submit" class="btn">Format save karen</button>
        </form>
    </details>

    <div id="sheet">
        <div class="paper-header">
            <span class="school-title">{{ $L['school'] }}</span>
            <span class="school-sub">SEMIS 404030082 | {{ $paper->exam_title }} ({{ $paper->version_label }})</span>
            <div class="meta-grid">
                <div><strong>{{ $L['class'] }}:</strong> {{ $paper->class_name }}</div>
                <div><strong>{{ $L['subject'] }}:</strong> {{ $paper->subject }}</div>
                <div><strong>{{ $L['time'] }}:</strong> {{ $paper->duration }}</div>
                <div><strong>{{ $L['total'] }}:</strong> {{ rtrim(rtrim((string) $paper->total_marks, '0'), '.') }}</div>
                @if($paper->exam_date)
                    <div><strong>{{ $L['date'] }}:</strong> {{ $paper->exam_date->format('d-m-Y') }}</div>
                @endif
            </div>
            <div class="stu-row">
                <div class="stu-f"><strong>{{ $L['student'] }}:</strong><span class="ln"></span></div>
                <div class="stu-f"><strong>{{ $L['father'] }}:</strong><span class="ln"></span></div>
            </div>
            <div class="stu-row">
                <div class="stu-f"><strong>{{ $L['section'] }}:</strong><span class="ln"></span></div>
                <div class="stu-f"><strong>{{ $L['gr'] }}:</strong><span class="ln"></span></div>
                <div class="stu-f"><strong>{{ $L['seat'] }}:</strong><span class="ln"></span></div>
            </div>
            @if($paper->instructions)
                <div class="instr"><strong>{{ $L['instructions'] }}:</strong> {{ $paper->instructions }}</div>
            @endif
        </div>

        @php
            $titles = $L['titles'];
            $groups = $paper->items->filter(fn ($i) => $i->question)->groupBy(fn ($i) => $i->question->type);
            $optLetter = fn ($k) => $L['opt'][ord(strtolower((string) $k)) - 97] ?? strtoupper((string) $k);
            $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
            $secNo = 0;
            $qNo = 0;
        @endphp
        @foreach(\App\Support\PaperLabels::SECTIONS as $secKey => $types)
            @php
                $present = collect($types)->filter(fn ($t) => $groups->has($t))->values();
                if ($present->isEmpty()) { continue; }
                $secMarks = $present->sum(fn ($t) => $groups[$t]->sum(fn ($i) => (float) $i->marks));
                $secTitle = $lay['titles'][$secKey] ?? ($secKey === 'objective' ? $L['objective'] : $titles[$secKey]);
            @endphp
            <div class="sec">
                <span>{{ $L['part'] }} {{ $L['letters'][$secNo] ?? $secNo + 1 }} &mdash; {{ $secTitle }}</span>
                <span dir="ltr">{{ $fmt($secMarks) }} {{ (float) $secMarks === 1.0 ? $L['mark'] : $L['marks'] }}</span>
            </div>
            @if(! empty($lay['notes'][$secKey]))<div class="sec-note">{{ $lay['notes'][$secKey] }}</div>@endif
            @php $secNo++; @endphp
            @foreach($present as $type)
                @php $rows = $groups[$type]->values(); $gMarks = $rows->sum(fn ($i) => (float) $i->marks); $qNo++; @endphp
                <div class="grp">
                    <span>{{ $L['q'] }}{{ $qNo }} &mdash; {{ $titles[$type] }}</span>
                    <span dir="ltr" style="font-weight:normal">{{ $fmt($gMarks) }} {{ (float) $gMarks === 1.0 ? $L['mark'] : $L['marks'] }}</span>
                </div>
                @foreach($rows as $n => $item)
                    @php $q = $item->question; @endphp
                    <div class="q-item">
                        <div class="q-text">{{ $n + 1 }}. {{ $q->question_text }} <span class="m">({{ $fmt($item->marks) }})</span></div>
                        @if($q->type === 'mcq' && is_array($q->options))
                            <div class="opts">
                                @foreach($q->options as $key => $val)
                                    <div>({{ $optLetter($key) }}) {{ $val }}</div>
                                @endforeach
                            </div>
                        @endif
                        @if($showKey && $q->correct_answer)
                            <div class="ans-key">{{ $L['answer'] }}: {{ ($q->type === 'mcq' && preg_match('/^[a-dA-D]$/', (string) $q->correct_answer)) ? $optLetter($q->correct_answer) : $q->correct_answer }}</div>
                        @endif
                        <div class="no-print q-tools">
                            <form method="POST" action="{{ route('papers.items.move', [$paper->id, $item->id]) }}" style="margin:0;display:flex;gap:3px">@csrf
                                <button type="submit" name="dir" value="up" class="btn" title="Upar">&uarr;</button><button type="submit" name="dir" value="down" class="btn" title="Neeche">&darr;</button>
                            </form>
                            <form method="POST" action="{{ route('papers.items.swap', [$paper->id, $item->id]) }}" style="margin:0">@csrf<button type="submit" class="btn" title="Bank se isi qisam ka doosra sawal">Badlen</button></form>
                            <form method="POST" action="{{ route('papers.items.destroy', [$paper->id, $item->id]) }}" style="margin:0" onsubmit="return confirm('Ye sawal paper se hata den?')">@csrf @method('DELETE')<button type="submit" class="btn" style="color:#b91c1c">Hatayen</button></form>
                            <details>
                                <summary class="btn" style="display:inline-block">Edit</summary>
                                <form method="POST" action="{{ route('papers.items.update', [$paper->id, $item->id]) }}" class="q-edit">
                                    @csrf @method('PUT')
                                    <label>Qisam (section isi se tay hota hai)</label>
                                    <select name="type" style="width:auto;padding:5px">@foreach(\App\Support\PaperFormats::TYPES as $tk => $tl)<option value="{{ $tk }}" @selected($q->type === $tk)>{{ $tl }}</option>@endforeach</select>
                                    <label>Sawal</label><textarea name="question_text" rows="3" dir="auto" required>{{ $q->question_text }}</textarea>
                                    <label>MCQ ho to options (warna khali chhor den)</label>
                                    @foreach(['a', 'b', 'c', 'd'] as $k)
                                        <input type="text" name="options[{{ $k }}]" dir="auto" value="{{ $q->options[$k] ?? '' }}" placeholder="Option {{ strtoupper($k) }}">
                                    @endforeach
                                    <label>Sahi jawab / key</label><input type="text" name="correct_answer" dir="auto" value="{{ $q->correct_answer }}">
                                    <label>Marks</label><input type="text" name="marks" value="{{ $fmt($item->marks) }}" style="width:80px">
                                    <div style="margin-top:6px"><button type="submit" class="btn">Save karen</button></div>
                                </form>
                            </details>
                        </div>
                    </div>
                @endforeach
            @endforeach
        @endforeach
    </div>

    <div class="no-print box" style="margin-top:14px">
        <form method="POST" action="{{ route('papers.items.add', $paper->id) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            @csrf
            <b>Bank se sawal shamil karen:</b>
            <select name="type" style="padding:6px;width:auto">@foreach(\App\Support\PaperFormats::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
            <button type="submit" class="btn">+ Add</button>
        </form>
        <details style="margin-top:10px">
            <summary style="cursor:pointer;font-weight:700">+ Apna naya sawal likh kar shamil karen</summary>
            <form method="POST" action="{{ route('papers.items.own', $paper->id) }}">
                @csrf
                <div class="row">
                    <div><label>Qisam</label><select name="type">@foreach(\App\Support\PaperFormats::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label>Marks</label><input type="text" name="marks" value="1"></div>
                </div>
                <label>Sawal</label><textarea name="question_text" rows="3" dir="auto" required></textarea>
                <div class="row">
                    @foreach(['a', 'b', 'c', 'd'] as $k)<div><label>Option {{ strtoupper($k) }} (sirf MCQ)</label><input type="text" name="options[{{ $k }}]" dir="auto"></div>@endforeach
                </div>
                <label>Sahi jawab / key (optional)</label><input type="text" name="correct_answer" dir="auto">
                <div style="margin-top:8px"><button type="submit" class="btn">Sawal shamil karen</button></div>
            </form>
        </details>
    </div>

    <script>
        // Keep the printout on A4 and within 4 pages: shrink the text a little if the paper is longer.
        (function () {
            var MAX_PAGES = 4, PAGE_H = (297 - 20) * 96 / 25.4, W_MM = 186, root = document.documentElement;
            function pages() {
                var s = document.getElementById('sheet');
                var m = s.cloneNode(true);
                m.removeAttribute('id');
                m.style.cssText = 'position:absolute;left:-99999px;top:0;visibility:hidden;max-width:none;width:' + W_MM + 'mm';
                [].forEach.call(m.querySelectorAll('.no-print'), function (n) { n.parentNode.removeChild(n); });
                document.body.appendChild(m);
                var h = m.getBoundingClientRect().height;
                document.body.removeChild(m);
                return Math.max(1, Math.ceil(h * 1.04 / PAGE_H));
            }
            function fit() {
                var fs = 1, n = pages();
                while (n > MAX_PAGES && fs > 0.72) {
                    fs = Math.round((fs - 0.04) * 100) / 100;
                    root.style.setProperty('--fs', fs);
                    n = pages();
                }
                var el = document.getElementById('pg-info');
                if (el) {
                    el.textContent = 'A4 · ' + n + ' page' + (n > 1 ? 's' : '') + ' (max ' + MAX_PAGES + ')' + (fs < 1 ? ' · text chhota kiya' : '');
                    el.style.color = n > MAX_PAGES ? '#b91c1c' : '#166534';
                    if (n > MAX_PAGES) { el.textContent += ' — paper lamba hai, kuch sawal hatayen'; }
                }
            }
            if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); } else { window.addEventListener('load', fit); }
        })();
    </script>
</body>
</html>

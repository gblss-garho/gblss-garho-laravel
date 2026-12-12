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
        $fmt = fn ($n) => \App\Support\PaperLayout::fmt($n);
        $groupOpts = collect($built['sections'])->flatMap(fn ($sec) => $sec['blocks'])->filter(fn ($b) => ! $b['auto'])
            ->map(fn ($b) => ['key' => $b['key'], 'label' => $L['q'].$b['no'].' - '.\Illuminate\Support\Str::limit($b['heading'] ?: 'group', 40)])->values();
    @endphp
    <style>
        @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); font-display: swap; }
        @page { size: A4 portrait; margin: 10mm 12mm 15mm;
            @bottom-center { content: "{{ $L['page'] }} " counter(page) " {{ $L['of'] }} " counter(pages); font-size: 9pt; color: #444; font-family: {!! $ltr ? "'Times New Roman', serif" : "'CustomSindhi', serif" !!}; } }
        :root { --fs: 1; }
        * { box-sizing: border-box; }
        body {
            font-family: {!! $ltr ? "'Times New Roman', Times, 'Liberation Serif', serif" : "'CustomSindhi', 'Noto Naskh Arabic', system-ui, serif" !!};
            margin: 0; padding: 12px; color: #111; background: #fff;
            direction: {{ $paper->direction }}; text-align: {{ $start }};
        }
        .no-print { direction: ltr; text-align: left; font-family: system-ui, sans-serif; }
        .no-print label, .no-print summary, .no-print b, .no-print .flash div { unicode-bidi: plaintext; }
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
        .banner { display: block; text-align: center; font-weight: bold; font-size: 1.15em; letter-spacing: .04em; margin-bottom: 2px; }
        .gins { font-size: .92em; font-style: italic; margin: 0 0 3px; line-height: 1.5; }
        .passage { border: 1px solid #888; border-radius: 3px; padding: 5px 8px; margin: 3px 0 5px; font-size: .96em; line-height: 1.55; text-align: justify; break-inside: avoid; page-break-inside: avoid; }
        .wbox { border: 1.2px solid #111; padding: 3px 8px; margin: 3px 0 5px; text-align: center; font-weight: 600; line-height: 1.6; break-inside: avoid; page-break-inside: avoid; }
        .or-row { text-align: center; font-weight: bold; margin: 2px 0 4px; }
        .al { margin-top: 2px; } .al-line { border-bottom: 1px solid #777; height: 1.75em; }
        .nl { display: flex; align-items: flex-end; gap: 5px; height: 1.9em; margin-bottom: 2px; } .nl .ln { flex: 1; border-bottom: 1px solid #777; height: 1.2em; }
        .g-tools { display: flex; gap: 6px; flex-wrap: wrap; align-items: flex-start; margin: 2px 0 6px; font-size: 13px; }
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
        <summary style="cursor:pointer;font-weight:700">پيپر جون settings بدلايو (title, time, date, ٻولي, sections)</summary>
        <form method="POST" action="{{ route('papers.update', $paper->id) }}">
            @csrf @method('PUT')
            <div class="row">
                <div><label>امتحان جو نالو</label><input type="text" name="exam_title" value="{{ $paper->exam_title }}" required></div>
                <div><label>Set / version</label><input type="text" name="version_label" value="{{ $paper->version_label }}" required></div>
                <div><label>Class</label><select name="class_name">@foreach(['VI', 'VII', 'VIII'] as $c)<option value="{{ $c }}" @selected($paper->class_name === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" value="{{ $paper->subject }}" required></div>
                <div><label>Time</label><input type="text" name="duration" value="{{ $paper->duration }}" required></div>
                <div><label>تاريخ</label><input type="date" name="exam_date" value="{{ $paper->exam_date?->format('Y-m-d') }}"></div>
                <div><label>ٻولي</label><select name="medium">@foreach(['english' => 'English', 'sindhi' => 'Sindhi', 'urdu' => 'Urdu'] as $k => $v)<option value="{{ $k }}" @selected($paper->medium === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label>ڪل مارڪون (خالي = سوالن جو جوڙ)</label><input type="number" step="0.5" name="total_marks" value="{{ rtrim(rtrim((string) $paper->total_marks, '0'), '.') }}"></div>
            </div>
            <div class="row">
                <div><label>Section جا نالا</label><select name="scheme"><option value="classic" @selected(($lay['scheme'] ?? 'classic') === 'classic')>Objective / Short / Long</option><option value="board" @selected(($lay['scheme'] ?? '') === 'board')>MCQs / CRQs / ERQs (board style)</option></select></div>
                <div><label>پيپر جو banner (مٿي وڏو نالو، مثال MONTHLY TEST OCTOBER 2026)</label><input type="text" name="banner" dir="auto" value="{{ $lay['banner'] ?? '' }}"></div>
            </div>
            <label>Header ۾ ڪهڙا خانا ڇپجن</label>
            <div style="display:flex;gap:12px;flex-wrap:wrap;font-size:13px">
                @php $on = \App\Support\PaperLayout::fields($lay); @endphp
                @foreach(\App\Support\PaperLayout::FIELDS as $fk => $fl)<label style="display:inline-flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="fields[]" value="{{ $fk }}" @checked(in_array($fk, $on, true))> {{ $fl }}</label>@endforeach
                <label style="display:inline-flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="long_date" value="1" @checked(! empty($lay['long_date']))> ڊگهي تاريخ (Monday, 19 October 2026)</label>
                <label style="display:inline-flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="answer_lines" value="1" @checked(! empty($lay['answer_lines']))> جواب لاءِ سٽون: Short/Long هيٺان مارڪن جي حساب سان</label>
            </div>
            <label>هدايتون (instructions)</label><textarea name="instructions" rows="2" dir="auto">{{ $paper->instructions }}</textarea>
            @foreach(['objective' => 'Section A (objective)', 'short' => 'Section B (short)', 'long' => 'Section C (long)'] as $k => $lab)
                <div class="row">
                    <div><label>{{ $lab }}: heading</label><input type="text" name="titles[{{ $k }}]" dir="auto" value="{{ $lay['titles'][$k] ?? '' }}" placeholder="خالي = تيار نالو"></div>
                    <div><label>{{ $lab }}: هدايت</label><input type="text" name="notes[{{ $k }}]" dir="auto" value="{{ $lay['notes'][$k] ?? '' }}" placeholder="مثال: سڀ سوال حل ڪريو"></div>
                </div>
            @endforeach
            <div style="margin-top:8px"><button type="submit" class="btn">Settings محفوظ ڪريو</button></div>
        </form>
        <form method="POST" action="{{ route('papers.format.save', $paper->id) }}" style="display:flex;gap:6px;margin:10px 0 0">
            @csrf
            <input type="text" name="name" placeholder="هن پيپر جي format جو نالو" maxlength="100" required style="padding:6px;border:1px solid #333;border-radius:6px;flex:1">
            <button type="submit" class="btn">Format محفوظ ڪريو</button>
        </form>
    </details>

    @if(! empty($built['warnings']))
        <div class="no-print flash" style="background:#fef3c7;border:1px solid #d97706;max-width:760px">
            <b>مارڪن جو حساب:</b>
            @foreach($built['warnings'] as $w)<div>&bull; {{ $w }}</div>@endforeach
        </div>
    @endif

    <div id="sheet">
        <div class="paper-header">
            @if(! empty($lay['banner']))<span class="banner">{{ $lay['banner'] }}</span>@endif
            <span class="school-title">{{ $L['school'] }}</span>
            <span class="school-sub">SEMIS Code 404030082 | {{ $paper->exam_title }} ({{ $paper->version_label }})</span>
            <div class="meta-grid">
                <div><strong>{{ $L['class'] }}:</strong> {{ $paper->class_name }}</div>
                <div><strong>{{ $L['subject'] }}:</strong> {{ $paper->subject }}</div>
                <div><strong>{{ $L['time'] }}:</strong> {{ $paper->duration }}</div>
                <div><strong>{{ $L['total'] }}:</strong> {{ rtrim(rtrim((string) $paper->total_marks, '0'), '.') }}</div>
                @if($paper->exam_date)
                    <div><strong>{{ $L['date'] }}:</strong> {{ ! empty($lay['long_date']) ? $paper->exam_date->format('l, d F Y') : $paper->exam_date->format('d-m-Y') }}</div>
                @endif
            </div>
            @php $flds = \App\Support\PaperLayout::fields($lay); $rows = array_merge([array_slice($flds, 0, 2)], array_chunk(array_slice($flds, 2), 3)); @endphp
            @foreach($rows as $row)
                @if($row)
                <div class="stu-row">
                    @foreach($row as $f)<div class="stu-f"><strong>{{ $L[$f] }}:</strong><span class="ln"></span></div>@endforeach
                </div>
                @endif
            @endforeach
            @if($paper->instructions)
                <div class="instr"><strong>{{ $L['instructions'] }}:</strong> {{ $paper->instructions }}</div>
            @endif
        </div>

        @php $optLetter = fn ($k) => $L['opt'][ord(strtolower((string) $k)) - 97] ?? strtoupper((string) $k); $secNo = 0; @endphp
        @foreach($built['sections'] as $secKey => $sec)
            <div class="sec">
                <span>{{ $L['part'] }} {{ $L['letters'][$secNo] ?? $secNo + 1 }} &mdash; {{ $sec['title'] }}</span>
                <span dir="ltr">{{ $fmt($sec['marks']) }} {{ (float) $sec['marks'] === 1.0 ? $L['mark'] : $L['marks'] }}</span>
            </div>
            @if(! empty($lay['notes'][$secKey]))<div class="sec-note">{{ $lay['notes'][$secKey] }}</div>@endif
            @php $secNo++; @endphp
            @foreach($sec['blocks'] as $b)
                @php
                    $hide = $b['each'] !== null || (int) ($b['attempt'] ?? 0) > 0 || $b['choice'];
                    $head = $b['heading'];
                    if ((int) $b['attempt'] > 0 && ! preg_match('/\bany\b|attempt/i', $head)) { $head .= ' ('.($b['choice'] ? 'Attempt ANY ONE' : 'Attempt any '.$b['attempt']).')'; }
                    $mk = $b['each'] !== null ? '('.$fmt($b['each']).' '.$L['marks'].' '.$L['each'].')' : '['.$fmt($b['counted']).' '.((float) $b['counted'] === 1.0 ? $L['mark'] : $L['marks']).']';
                @endphp
                <div class="grp">
                    <span>{{ $L['q'] }}{{ $b['no'] }}: {{ $head }}</span>
                    <span dir="ltr" style="font-weight:normal;white-space:nowrap">{{ $mk }}</span>
                </div>
                @if(filled($b['instruction']))<div class="gins">{{ $b['instruction'] }}</div>@endif
                @if(filled($b['passage']))<div class="passage" dir="auto">{{ $b['passage'] }}</div>@endif
                @if(! empty($b['words']))<div class="wbox" dir="auto">{{ implode('   ·   ', $b['words']) }}</div>@endif
                @foreach($b['items'] as $n => $item)
                    @php $q = $item->question; $isLines = ! empty($lay['answer_lines']) && in_array($q->type, ['short', 'long'], true); @endphp
                    @if($b['choice'] && $n > 0)<div class="or-row">{{ $L['or'] }}</div>@endif
                    <div class="q-item">
                        <div class="q-text">{{ $b['choice'] ? chr(65 + $n) : $n + 1 }}. {{ $q->question_text }} @unless($hide)<span class="m">({{ $fmt($item->marks) }} {{ (float) $item->marks === 1.0 ? $L['mark'] : $L['marks'] }})</span>@endunless</div>
                        @if($q->type === 'mcq' && is_array($q->options))
                            <div class="opts">
                                @foreach($q->options as $key => $val)
                                    <div>({{ $optLetter($key) }}) {{ $val }}</div>
                                @endforeach
                            </div>
                        @endif
                        @if($isLines)
                            <div class="al">@for($k = 0; $k < max(1, min(8, (int) round((float) $item->marks))); $k++)<div class="al-line"></div>@endfor</div>
                        @endif
                        @if($showKey && $q->correct_answer)
                            <div class="ans-key">{{ $L['answer'] }}: {{ ($q->type === 'mcq' && preg_match('/^[a-dA-D]$/', (string) $q->correct_answer)) ? $optLetter($q->correct_answer) : $q->correct_answer }}</div>
                        @endif
                        <div class="no-print q-tools">
                            <form method="POST" action="{{ route('papers.items.move', [$paper->id, $item->id]) }}" style="margin:0;display:flex;gap:3px">@csrf
                                <button type="submit" name="dir" value="up" class="btn" title="مٿي">&uarr;</button><button type="submit" name="dir" value="down" class="btn" title="هيٺ">&darr;</button>
                            </form>
                            <form method="POST" action="{{ route('papers.items.swap', [$paper->id, $item->id]) }}" style="margin:0">@csrf<button type="submit" class="btn" title="بينڪ مان ساڳي قسم جو ٻيو سوال">بدلايو</button></form>
                            <form method="POST" action="{{ route('papers.items.destroy', [$paper->id, $item->id]) }}" style="margin:0" onsubmit="return confirm('هي سوال پيپر مان هٽايون؟')">@csrf @method('DELETE')<button type="submit" class="btn" style="color:#b91c1c">هٽايو</button></form>
                            <details>
                                <summary class="btn" style="display:inline-block">Edit</summary>
                                <form method="POST" action="{{ route('papers.items.update', [$paper->id, $item->id]) }}" class="q-edit">
                                    @csrf @method('PUT')
                                    <label>قسم</label>
                                    <select name="type" style="width:auto;padding:5px">@foreach(\App\Support\PaperFormats::TYPES as $tk => $tl)<option value="{{ $tk }}" @selected($q->type === $tk)>{{ $tl }}</option>@endforeach</select>
                                    <label>ڪهڙي group (Q) ۾</label>
                                    <select name="group_key" style="width:auto;padding:5px"><option value="">پاڻمرادو (قسم جي حساب سان)</option>@foreach($groupOpts as $go)<option value="{{ $go['key'] }}" @selected($item->group_key === $go['key'])>{{ $go['label'] }}</option>@endforeach</select>
                                    <label>سوال</label><textarea name="question_text" rows="3" dir="auto" required>{{ $q->question_text }}</textarea>
                                    <label>جيڪڏهن MCQ آهي ته options (نه ته خالي ڇڏيو)</label>
                                    @foreach(['a', 'b', 'c', 'd'] as $k)
                                        <input type="text" name="options[{{ $k }}]" dir="auto" value="{{ $q->options[$k] ?? '' }}" placeholder="Option {{ strtoupper($k) }}">
                                    @endforeach
                                    <label>صحيح جواب / key</label><input type="text" name="correct_answer" dir="auto" value="{{ $q->correct_answer }}">
                                    <label>Marks</label><input type="text" name="marks" value="{{ $fmt($item->marks) }}" style="width:80px">
                                    <div style="margin-top:6px"><button type="submit" class="btn">محفوظ ڪريو</button></div>
                                </form>
                            </details>
                        </div>
                    </div>
                @endforeach
                @for($k = 1; $k <= (int) $b['lines']; $k++)
                    <div class="nl"><span>{{ $k }}.</span><span class="ln"></span></div>
                @endfor
                @if(! $b['auto'])
                    <div class="no-print g-tools">
                        <form method="POST" action="{{ route('papers.groups.move', [$paper->id, $b['key']]) }}" style="margin:0;display:flex;gap:3px">@csrf
                            <button type="submit" name="dir" value="up" class="btn" title="Group مٿي">&uarr; Q</button><button type="submit" name="dir" value="down" class="btn" title="Group هيٺ">&darr; Q</button>
                        </form>
                        <details>
                            <summary class="btn" style="display:inline-block">Q{{ $b['no'] }} edit</summary>
                            <form method="POST" action="{{ route('papers.groups.update', [$paper->id, $b['key']]) }}" class="q-edit">
                                @csrf @method('PUT')
                                @include('papers._group-fields', ['g' => $b])
                                <div style="margin-top:6px"><button type="submit" class="btn">Group محفوظ ڪريو</button></div>
                            </form>
                            <form method="POST" action="{{ route('papers.groups.destroy', [$paper->id, $b['key']]) }}" style="margin-top:6px" onsubmit="return confirm('هي group هٽايون؟ (سوال پيپر ۾ رهندا)')">@csrf @method('DELETE')<button type="submit" class="btn" style="color:#b91c1c">Group هٽايو</button></form>
                        </details>
                    </div>
                @endif
            @endforeach
        @endforeach
    </div>

    <div class="no-print box" style="margin-top:14px">
        <form method="POST" action="{{ route('papers.items.add', $paper->id) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            @csrf
            <b>بينڪ مان سوال شامل ڪريو:</b>
            <select name="type" style="padding:6px;width:auto">@foreach(\App\Support\PaperFormats::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
            <select name="group_key" style="padding:6px;width:auto"><option value="">پاڻمرادو</option>@foreach($groupOpts as $go)<option value="{{ $go['key'] }}">{{ $go['label'] }}</option>@endforeach</select>
            <button type="submit" class="btn">+ Add</button>
        </form>
        <details style="margin-top:10px">
            <summary style="cursor:pointer;font-weight:700">+ نئون group (Q): passage, word box, "any ONE", lines</summary>
            <form method="POST" action="{{ route('papers.groups.store', $paper->id) }}" class="q-edit" style="width:100%">
                @csrf
                @include('papers._group-fields', ['g' => ['section' => 'short', 'heading' => '', 'instruction' => '', 'passage' => '', 'words' => [], 'attempt' => null, 'marks' => null, 'lines' => 0, 'choice' => false]])
                <div style="margin-top:6px"><button type="submit" class="btn">Group ٺاهيو</button></div>
            </form>
        </details>
        <details style="margin-top:10px">
            <summary style="cursor:pointer;font-weight:700">+ پنهنجو نئون سوال لکي شامل ڪريو</summary>
            <form method="POST" action="{{ route('papers.items.own', $paper->id) }}">
                @csrf
                <div class="row">
                    <div><label>قسم</label><select name="type">@foreach(\App\Support\PaperFormats::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label>Marks</label><input type="text" name="marks" value="1"></div>
                    <div><label>Group</label><select name="group_key"><option value="">پاڻمرادو</option>@foreach($groupOpts as $go)<option value="{{ $go['key'] }}">{{ $go['label'] }}</option>@endforeach</select></div>
                </div>
                <label>سوال</label><textarea name="question_text" rows="3" dir="auto" required></textarea>
                <div class="row">
                    @foreach(['a', 'b', 'c', 'd'] as $k)<div><label>Option {{ strtoupper($k) }} (رڳو MCQ)</label><input type="text" name="options[{{ $k }}]" dir="auto"></div>@endforeach
                </div>
                <label>صحيح جواب / key (optional)</label><input type="text" name="correct_answer" dir="auto">
                <div style="margin-top:8px"><button type="submit" class="btn">سوال شامل ڪريو</button></div>
            </form>
        </details>
    </div>

    <script>
        // Keep the printout on A4 and within 4 pages: shrink the text a little if the paper is longer.
        (function () {
            var MAX_PAGES = 4, PAGE_H = (297 - 25) * 96 / 25.4, W_MM = 186, root = document.documentElement;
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
                    el.textContent = 'A4 · ' + n + ' page' + (n > 1 ? 's' : '') + ' (max ' + MAX_PAGES + ')' + (fs < 1 ? ' · text ننڍو ڪيو ويو' : '');
                    el.style.color = n > MAX_PAGES ? '#b91c1c' : '#166534';
                    if (n > MAX_PAGES) { el.textContent += ' — پيپر ڊگهو آهي، ڪجهه سوال هٽايو'; }
                }
            }
            if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); } else { window.addEventListener('load', fit); }
        })();
    </script>
</body>
</html>

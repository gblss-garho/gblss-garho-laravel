<!DOCTYPE html>
<html lang="en" dir="{{ $paper->direction }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $paper->exam_title }} - {{ $paper->subject }} ({{ $paper->version_label }})</title>
    @php $L = \App\Support\PaperLabels::for($paper->medium); @endphp
    <style>
        @font-face { font-family: 'CustomSindhi'; src: url('{{ asset('fonts/CustomSindhi.ttf') }}') format('truetype'); font-display: swap; }
        body {
            font-family: 'CustomSindhi', 'Noto Naskh Arabic', system-ui, serif;
            margin: 20px;
            color: #111;
            direction: {{ $paper->direction }};
            text-align: {{ $paper->direction === 'rtl' ? 'right' : 'left' }};
        }
        .no-print { margin-bottom: 16px; display: flex; gap: 10px; flex-wrap: wrap; direction: ltr; text-align: left; font-family: system-ui, sans-serif; }
        .btn { padding: 8px 14px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; font-size: 14px; border-radius: 6px; }
        .paper-header { border: 2px solid #075C42; padding: 12px 16px; margin-bottom: 16px; }
        .school-title { font-size: 20px; font-weight: bold; text-align: center; color: #075C42; }
        .school-sub { font-size: 13px; text-align: center; margin-bottom: 8px; }
        .meta-grid { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 14px; border-top: 1px solid #999; padding-top: 8px; }
        .stu-row { display: flex; gap: 18px; margin-top: 10px; font-size: 14px; font-family: inherit; }
        .stu-f { flex: 1; display: flex; align-items: flex-end; gap: 5px; white-space: nowrap; }
        .stu-f.fixed { flex: 0 0 auto; }
        .stu-f .ln { flex: 1; border-bottom: 1px solid #111; height: 1.2em; min-width: 28px; }
        .q-item { margin-bottom: 12px; page-break-inside: avoid; }
        .q-text { font-weight: 600; font-size: 16px; line-height: 1.7; }
        .opts { margin-top: 4px; padding-{{ $paper->direction === 'rtl' ? 'right' : 'left' }}: 18px; line-height: 1.6; }
        .q-tools { gap: 6px; margin: 4px 0 0; align-items: flex-start; font-family: system-ui, sans-serif; font-size: 13px; }
        .q-tools .btn { padding: 3px 9px; font-size: 12px; }
        .q-edit { border: 1px solid #999; border-radius: 6px; padding: 8px; background: #fafafa; margin-top: 6px; max-width: 560px; }
        .q-edit input[type=text], .q-edit textarea { width: 100%; box-sizing: border-box; padding: 5px; border: 1px solid #888; border-radius: 4px; margin: 2px 0 6px; }
        .ans-key { margin-top: 4px; font-size: 14px; color: #0b5ed7; font-weight: 600; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn" onclick="window.print()">Print / Save PDF</button>
        <a href="{{ route('papers.print', ['paper' => $paper->id, 'key' => $showKey ? 0 : 1]) }}" class="btn">
            {{ $showKey ? 'Hide Answer Key' : 'Show Answer Key' }}
        </a>
        <a href="{{ route('papers.index') }}" class="btn">Back to Paper Generator</a>
        <a href="{{ url('/') }}" class="btn">Home</a>
        <form method="POST" action="{{ route('papers.format.save', $paper->id) }}" style="display:flex;gap:6px;margin:0">
            @csrf
            <input type="text" name="name" placeholder="Is paper ka format naam" maxlength="100" required style="padding:6px;border:1px solid #333;border-radius:6px">
            <button type="submit" class="btn">Format save karen</button>
        </form>
    </div>
    @if(session('success'))<div class="no-print" style="background:#dcfce7;border:1px solid #16a34a;padding:8px 12px;border-radius:6px;font-family:system-ui,sans-serif">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="no-print" style="background:#fee2e2;border:1px solid #dc2626;padding:8px 12px;border-radius:6px;font-family:system-ui,sans-serif">{{ $errors->first() }}</div>@endif

    <div class="paper-header">
        <div class="school-title">{{ $L['school'] }}</div>
        <div class="school-sub">SEMIS 404030082 | {{ $paper->exam_title }} ({{ $paper->version_label }})</div>
        <div class="meta-grid">
            <div><strong>{{ $L['class'] }}:</strong> {{ $paper->class_name }}</div>
            <div><strong>{{ $L['subject'] }}:</strong> {{ $paper->subject }}</div>
            <div><strong>{{ $L['time'] }}:</strong> {{ $paper->duration }}</div>
            <div><strong>{{ $L['total'] }}:</strong> {{ rtrim(rtrim((string)$paper->total_marks, '0'), '.') }}</div>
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
            <div style="margin-top:8px; font-size:14px;"><strong>{{ $L['instructions'] }}:</strong> {{ $paper->instructions }}</div>
        @endif
    </div>

    @php
        $titles = $L['titles'];
        $groups = $paper->items->filter(fn ($i) => $i->question)->groupBy(fn ($i) => $i->question->type);
        $secNo = 0;
        $optLetter = fn ($k) => $L['opt'][ord(strtolower((string) $k)) - 97] ?? strtoupper((string) $k);
    @endphp
    @foreach($titles as $type => $title)
        @if($groups->has($type))
            @php $rows = $groups[$type]; $secMarks = $rows->sum(fn ($i) => (float) $i->marks); @endphp
            <div style="display:flex;justify-content:space-between;font-weight:bold;border-bottom:1px solid #111;margin:14px 0 8px;font-size:15px;">
                <span>{{ $L['part'] }} {{ $L['letters'][$secNo] ?? $secNo + 1 }} &mdash; {{ $title }}</span>
                <span dir="ltr">{{ rtrim(rtrim(number_format($secMarks, 2, '.', ''), '0'), '.') }} {{ (float) $secMarks === 1.0 ? $L['mark'] : $L['marks'] }}</span>
            </div>
            @php $secNo++; @endphp
            @foreach($rows->values() as $n => $item)
                @php $q = $item->question; @endphp
                <div class="q-item">
                    <div class="q-text">
                        {{ $n + 1 }}. {{ $q->question_text }}
                        <span style="font-size:13px;">({{ rtrim(rtrim((string)$item->marks, '0'), '.') }})</span>
                    </div>
                    @if($q->type === 'mcq' && is_array($q->options))
                        <div class="opts">
                            @foreach($q->options as $key => $val)
                                <div>({{ $optLetter($key) }}) {{ $val }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="no-print q-tools">
                        <form method="POST" action="{{ route('papers.items.swap', [$paper->id, $item->id]) }}" style="margin:0">@csrf<button type="submit" class="btn" title="Bank se isi qisam ka doosra sawal">Badlen</button></form>
                        <form method="POST" action="{{ route('papers.items.destroy', [$paper->id, $item->id]) }}" style="margin:0" onsubmit="return confirm('Ye sawal paper se hata den?')">@csrf @method('DELETE')<button type="submit" class="btn" style="color:#b91c1c">Hatayen</button></form>
                        <details>
                            <summary class="btn" style="display:inline-block">Edit</summary>
                            <form method="POST" action="{{ route('papers.items.update', [$paper->id, $item->id]) }}" class="q-edit">
                                @csrf @method('PUT')
                                <label>Sawal</label><textarea name="question_text" rows="3" dir="auto" required>{{ $q->question_text }}</textarea>
                                @if($q->type === 'mcq')
                                    @foreach(['a', 'b', 'c', 'd'] as $k)
                                        <label>Option {{ strtoupper($k) }}</label><input type="text" name="options[{{ $k }}]" dir="auto" value="{{ $q->options[$k] ?? '' }}">
                                    @endforeach
                                @endif
                                <label>Sahi jawab / key</label><input type="text" name="correct_answer" dir="auto" value="{{ $q->correct_answer }}">
                                <label>Marks</label><input type="text" name="marks" value="{{ rtrim(rtrim((string) $item->marks, '0'), '.') }}" style="width:80px">
                                <div><button type="submit" class="btn">Save karen</button></div>
                            </form>
                        </details>
                    </div>
                    @if($showKey && $q->correct_answer)
                        <div class="ans-key">{{ $L['answer'] }}: {{ ($q->type === 'mcq' && preg_match('/^[a-dA-D]$/', (string) $q->correct_answer)) ? $optLetter($q->correct_answer) : $q->correct_answer }}</div>
                    @endif
                </div>
            @endforeach
        @endif
    @endforeach
    <form method="POST" action="{{ route('papers.items.add', $paper->id) }}" class="no-print" style="margin-top:18px;align-items:center;font-family:system-ui,sans-serif">
        @csrf
        <b>Sawal shamil karen (bank se):</b>
        <select name="type" style="padding:6px">@foreach(\App\Support\PaperFormats::TYPES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
        <button type="submit" class="btn">+ Add</button>
    </form>
</body>
</html>

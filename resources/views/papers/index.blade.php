<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Paper Generator - GBLSS Garho</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 16px; background: #f8fafc; color: #0f172a; }
        .container { max-width: 960px; margin: auto; }
        .card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin-bottom: 18px; }
        h1, h2 { margin-top: 0; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #94a3b8; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        button { background: #0f766e; color: #fff; border: none; padding: 10px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .alert-ok { background: #dcfce7; border: 1px solid #16a34a; padding: 10px; border-radius: 6px; margin-bottom: 12px; }
        .alert-err { background: #fee2e2; border: 1px solid #dc2626; padding: 10px; border-radius: 6px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
<div class="container">
    <p style="margin:0 0 6px"><a href="{{ auth()->user()?->role === 'admin' ? route('admin.dashboard') : route('teacher.dashboard') }}">&larr; Dashboard</a></p>
    <h1>GBLSS Garho — Auto Paper Generator (Classes VI–VIII)</h1>

    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-err">{{ $errors->first() }}</div>
    @endif
    @foreach((array) session('warnings', []) as $w)
        <div class="alert-err" style="background:#fef9c3;border-color:#ca8a04">{{ $w }}</div>
    @endforeach
    @if(session('import_errors'))
        <div class="alert-err"><b>Ye sawal nahi liye gaye:</b>
            @foreach(session('import_errors') as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <!-- 1. Auto Generate Paper -->
        <!-- 0. Easy way -->
    <div class="card" style="border-color:#075C42">
        <h2>Naya paper: aasaan tareeqa</h2>
        <p style="font-size:13px;margin-top:0">Sirf class, subject aur format chunen, baaqi sab khud ho jayega. Sawal bank se mil kar aate hain.</p>
        <form method="POST" action="{{ route('papers.quick') }}" id="quick-form">
            @csrf
            @php $refs = $formats->filter(fn ($f) => $f->hasReference()); @endphp
            @if($refs->isNotEmpty())
                <div style="margin-bottom:10px;padding:10px;background:#ecfdf5;border-radius:8px">
                    <label><b>Purane paper se shuru karen</b> (optional)</label>
                    <select name="reference" id="quick-ref" onchange="quickRef(this)">
                        <option value="">-- Nahi, bank se naya paper --</option>
                        @foreach($refs as $f)
                            <option value="{{ $f->id }}" @selected((string) old('reference') === (string) $f->id)>{{ $f->name }} ({{ $f->class_name }} {{ $f->subject }}: {{ $f->summary() }})</option>
                        @endforeach
                    </select>
                    <div style="font-size:12px;margin-top:4px">Isse purane paper ke wahi sawal naye paper mein aa jayenge. Phir print page par har sawal "Badlen" (bank se doosra), "Edit" ya "Hatayen" kar sakte hain.</div>
                </div>
            @endif
            <div class="grid" id="quick-fields">
                <div><label>Class</label><select name="class_name" required>@foreach($classes as $c)<option value="{{ $c }}" @selected(old('class_name') === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" list="subjects-list" value="{{ old('subject') }}" placeholder="bank wala subject chunen" required></div>
                <div><label>Format (kitne sawal)</label>
                    <select name="format" required>
                        <optgroup label="Tayyar formats">
                            @foreach(\App\Support\PaperFormats::PRESETS as $k => $p)
                                <option value="p:{{ $k }}" @selected(old('format') === 'p:'.$k)>{{ $p['name'] }}: {{ \App\Support\PaperFormats::describe($p['counts']) }}</option>
                            @endforeach
                        </optgroup>
                        @if($formats->isNotEmpty())
                            <optgroup label="Hamare save kiye huye formats">
                                @foreach($formats as $f)
                                    <option value="f:{{ $f->id }}" @selected(old('format') === 'f:'.$f->id)>{{ $f->name }}: {{ $f->summary() }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select></div>
                <div><label>Paper ki zaban</label>
                    <select name="medium">
                        <option value="auto">Khud (subject se)</option>
                        <option value="sindhi">Sindhi</option>
                        <option value="urdu">Urdu</option>
                        <option value="english">English</option>
                    </select></div>
                <div><label>Tareekh (optional)</label><input type="date" name="exam_date" value="{{ old('exam_date') }}"></div>
                <div><label>Kitne sets (A, B, C, D)</label><input type="number" min="1" max="4" name="sets" value="1"></div>
            </div>
            <button type="submit">Paper banayen</button>
        </form>
        <script>
            function quickRef(sel) {
                var on = sel.value !== '';
                ['class_name', 'subject', 'format'].forEach(function (n) {
                    var el = document.querySelector('#quick-fields [name="' + n + '"]');
                    if (el) { el.disabled = on; el.closest('div').style.opacity = on ? .4 : 1; }
                });
            }
            (function () { var s = document.getElementById('quick-ref'); if (s) quickRef(s); })();
        </script>
    </div>

    <!-- 0a. Purana paper upload -->
    <div class="card" style="border:2px solid #0f766e">
        <h2>Purana paper upload karen</h2>
        <p style="font-size:13px;margin-top:0">Purane paper ki Word (.docx) ya .txt file den (ya neeche matn paste karen). Sawal bank mein chale jayenge aur us paper ki shakal (kis qisam ke kitne sawal, time) ka <b>format</b> khud ban jayega. Phir upar "Naya paper" mein wo format chun kar usi shakal ka naya paper banayen.</p>
        <form method="POST" action="{{ route('papers.pastpaper') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <div><label>Class</label><select name="class_name" required>@foreach($classes as $c)<option value="{{ $c }}" @selected(old('class_name') === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" list="subjects-list" value="{{ old('subject') }}" required></div>
                <div><label>Format ka naam (optional)</label><input type="text" name="format_name" maxlength="100" value="{{ old('format_name') }}" placeholder="Jaise: Annual 2025 VII"></div>
                <div><label>Paper ki file (.docx / .txt)</label><input type="file" name="paper_file" accept=".docx,.txt"></div>
            </div>
            <div style="margin-top:10px"><label>Ya paper ka matn yahan paste karen</label><textarea name="text" rows="5" dir="auto">{{ old('text') }}</textarea></div>
            <button type="submit">Paper add karen</button>
        </form>
    </div>

    <!-- 0b. Saved formats -->
    <div class="card">
        <h2>Formats aur purane papers</h2>
        <p style="font-size:13px;margin-top:0">Format = kis qisam ke kitne sawal. Purana paper upar "Purana paper upload karen" se daalen to uska format khud ban jata hai. Kisi bane huye paper ke print page se bhi format save ho sakta hai.</p>
        <table>
            <thead><tr><th>Naam</th><th>Sawal</th><th>Time</th><th></th></tr></thead>
            <tbody>
                @forelse($formats as $f)
                    <tr>
                        <td>{{ $f->name }}@if($f->hasReference())<br><small>{{ $f->class_name }} {{ $f->subject }} &middot; purana paper (reference)</small>@endif</td>
                        <td>{{ $f->summary() }}</td>
                        <td>{{ $f->duration }}</td>
                        <td>
                            @if($f->hasReference())
                                <form method="POST" action="{{ route('papers.quick') }}" style="margin:0 0 4px">
                                    @csrf<input type="hidden" name="reference" value="{{ $f->id }}">
                                    <button type="submit" style="margin:0;padding:4px 8px">Isi jaisa paper banayen</button>
                                </form>
                            @endif
                            @if(auth()->user()->role === 'admin' || (int) $f->created_by === (int) auth()->id())
                                <form method="POST" action="{{ route('papers.formats.destroy', $f->id) }}" onsubmit="return confirm('Ye format hata den?')" style="margin:0">
                                    @csrf @method('DELETE')<button type="submit" style="margin:0;padding:4px 8px;background:#b91c1c">Hatayen</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Abhi koi apna format save nahi. Upar ke tayyar formats istemal karen.</td></tr>
                @endforelse
            </tbody>
        </table>
        <details style="margin-top:10px">
            <summary><b>+ Naya format haath se banayen</b></summary>
            <form method="POST" action="{{ route('papers.formats.store') }}" style="margin-top:8px">
                @csrf
                <div class="grid">
                    <div><label>Format ka naam</label><input type="text" name="name" required maxlength="100" placeholder="Jaise: Mid Term VII"></div>
                    <div><label>Exam title</label><input type="text" name="exam_title" value="Mid Term Examination" required></div>
                    <div><label>Time</label><input type="text" name="duration" value="1 Hour" required></div>
                    <div><label>Zaban</label><select name="medium"><option value="">Khud (subject se)</option><option value="sindhi">Sindhi</option><option value="urdu">Urdu</option><option value="english">English</option></select></div>
                    <div><label>MCQ</label><input type="number" min="0" max="60" name="mcq_count" value="0"></div>
                    <div><label>Fill in blank</label><input type="number" min="0" max="60" name="fill_blank_count" value="0"></div>
                    <div><label>True / False</label><input type="number" min="0" max="60" name="true_false_count" value="0"></div>
                    <div><label>Short</label><input type="number" min="0" max="60" name="short_count" value="0"></div>
                    <div><label>Long</label><input type="number" min="0" max="60" name="long_count" value="0"></div>
                </div>
                <div style="margin-top:8px"><label>Hidayat (optional)</label><input type="text" name="instructions"></div>
                <button type="submit">Format save karen</button>
            </form>
        </details>
    </div>

    <details style="margin-bottom:18px">
    <summary style="cursor:pointer;margin-bottom:8px"><b>Zyada options (purana tafseeli tareeqa)</b></summary>
    <div class="card">
        <h2>1. Generate Auto Paper</h2>
        <form method="POST" action="{{ route('papers.generate') }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Class</label>
                    <select name="class_name" required>
                        @foreach($classes as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Subject (Sindhi default; Urdu/English auto)</label>
                    <input type="text" name="subject" list="subjects-list" placeholder="e.g. Science, Mathematics, English, Urdu" required>
                </div>
                <div>
                    <label>Exam Title</label>
                    <input type="text" name="exam_title" value="Monthly Test" required>
                </div>
                <div>
                    <label>Paper ki zaban (header aur section ke alfaz)</label>
                    <select name="medium">
                        <option value="auto">Khud (subject se)</option>
                        <option value="sindhi">Sindhi</option>
                        <option value="urdu">Urdu</option>
                        <option value="english">English</option>
                    </select>
                </div>
                <div>
                    <label>Version / Set</label>
                    <input type="text" name="version_label" value="Set A" required>
                </div>
                <div>
                    <label>Total Marks</label>
                    <input type="number" step="0.5" name="total_marks" value="25" required>
                </div>
                <div>
                    <label>Duration</label>
                    <input type="text" name="duration" value="1 Hour" required>
                </div>
                <div>
                    <label>Exam Date</label>
                    <input type="date" name="exam_date">
                </div>
                <div>
                    <label>Difficulty Filter (Optional)</label>
                    <select name="difficulty">
                        <option value="">All Levels</option>
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>
                <div>
                    <label>Source Filter (Optional)</label>
                    <select name="source">
                        <option value="">All Sources</option>
                        <option value="exercise">Exercise</option>
                        <option value="past_paper">Past Paper</option>
                        <option value="additional">Additional</option>
                    </select>
                </div>
            </div>
            <h3 style="margin-bottom:4px">Kitne sawal chahiye (optional)</h3>
            <p style="margin:0 0 8px;font-size:13px">Agar yahan koi ginti likhen to paper isi hisaab se banega (Total Marks khud hisaab ho jayenge) aur sawal easy/medium/hard mila kar chune jayenge. Sab 0 chhorren to upar wale Total Marks tak random sawal liye jayenge.</p>
            <div class="grid">
                <div><label>MCQ</label><input type="number" min="0" max="60" name="mcq_count" value="0"></div>
                <div><label>Fill in blank</label><input type="number" min="0" max="60" name="fill_blank_count" value="0"></div>
                <div><label>True / False</label><input type="number" min="0" max="60" name="true_false_count" value="0"></div>
                <div><label>Short</label><input type="number" min="0" max="60" name="short_count" value="0"></div>
                <div><label>Long</label><input type="number" min="0" max="60" name="long_count" value="0"></div>
                <div><label>Kitne sets (A, B, C, D)</label><input type="number" min="1" max="4" name="sets" value="1"></div>
            </div>
            <div style="margin-top:10px;">
                <label>Instructions (Optional)</label>
                <input type="text" name="instructions" placeholder="All questions are compulsory.">
            </div>
            <button type="submit">Generate & Preview Paper</button>
        </form>
    </div>
    </details>

    <!-- 2. Add Question to Bank -->
    <div class="card">
        <h2>2. Add Question to Question Bank</h2>
        <form method="POST" action="{{ route('papers.questions.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Class</label>
                    <select name="class_name" required>
                        @foreach($classes as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Subject</label>
                    <input type="text" name="subject" id="q_subject" list="subjects-list" placeholder="e.g. Science, English, Urdu" required oninput="updateDir()">
                </div>
                <div>
                    <label>Chapter (Optional)</label>
                    <select name="paper_chapter_id">
                        <option value="">-- None --</option>
                        @foreach($chapters as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->class_name }} - {{ $ch->subject }} (Ch {{ $ch->chapter_number }}: {{ $ch->title }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Question Type</label>
                    <select name="type" id="q_type" onchange="toggleMcq()" required>
                        <option value="mcq">MCQ</option>
                        <option value="short">Short Question</option>
                        <option value="long">Long Question</option>
                        <option value="fill_blank">Fill in the Blank</option>
                        <option value="true_false">True / False</option>
                    </select>
                </div>
                <div>
                    <label>Difficulty</label>
                    <select name="difficulty" required>
                        <option value="easy">Easy</option>
                        <option value="medium" selected>Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>
                <div>
                    <label>Source</label>
                    <select name="source" required>
                        <option value="exercise">Exercise</option>
                        <option value="past_paper">Past Paper</option>
                        <option value="additional">Additional</option>
                    </select>
                </div>
                <div>
                    <label>Marks</label>
                    <input type="number" step="0.5" name="default_marks" value="1" required>
                </div>
            </div>

            <div style="margin-top:10px;">
                <label>Question Text</label>
                <textarea name="question_text" id="q_text" rows="3" dir="rtl" required></textarea>
            </div>

            <div id="mcq_box" class="grid" style="margin-top:10px;">
                <div><label>Option A</label><input type="text" name="option_a" class="rtl-input" dir="rtl"></div>
                <div><label>Option B</label><input type="text" name="option_b" class="rtl-input" dir="rtl"></div>
                <div><label>Option C</label><input type="text" name="option_c" class="rtl-input" dir="rtl"></div>
                <div><label>Option D</label><input type="text" name="option_d" class="rtl-input" dir="rtl"></div>
            </div>

            <div style="margin-top:10px;">
                <label>Correct Answer / Key</label>
                <input type="text" name="correct_answer" class="rtl-input" dir="rtl">
            </div>

            <button type="submit">Save Question</button>
        </form>
    </div>

    <!-- 2a. AI draft -->
    <div class="card">
        <h2>2a. AI se sawal ka draft</h2>
        <p style="font-size:13px">Chapter ka matn ya topic likhen; AI sawal ka draft banayegi aur neeche "Bohat saare sawal" ke dabbe mein rakh degi. AI ghalti kar sakti hai, is liye <b>har sawal aur jawab khud parh kar</b> theek karen, phir Import dabayen.</p>
        <form method="POST" action="{{ route('papers.ai-draft') }}">
            @csrf
            <div class="grid">
                <div><label>Class</label><select name="class_name" required>@foreach($classes as $c)<option value="{{ $c }}" @selected(old('class_name') === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" list="subjects-list" value="{{ old('subject') }}" required></div>
                <div><label>Zaban</label><select name="language">@foreach(['English','Sindhi','Urdu'] as $l)<option value="{{ $l }}" @selected(old('language') === $l)>{{ $l }}</option>@endforeach</select></div>
                <div><label>Difficulty</label><select name="difficulty"><option value="easy" @selected(old('difficulty') === 'easy')>Easy</option><option value="medium" @selected(old('difficulty', 'medium') === 'medium')>Medium</option><option value="hard" @selected(old('difficulty') === 'hard')>Hard</option></select></div>
                <div><label>MCQ kitne</label><input type="number" min="0" max="20" name="mcq_count" value="{{ old('mcq_count', 5) }}"></div>
                <div><label>Likhe huye kitne</label><input type="number" min="0" max="20" name="written_count" value="{{ old('written_count', 3) }}"></div>
                <div><label>Likhe huye ki qisam</label><select name="written_type">@foreach(['short' => 'Short', 'long' => 'Long', 'fill_blank' => 'Fill in the Blank', 'true_false' => 'True / False'] as $k => $l)<option value="{{ $k }}" @selected(old('written_type') === $k)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div style="margin-top:10px;"><label>Topic ya chapter ka matn</label><textarea name="material" rows="6" dir="auto" required>{{ old('material') }}</textarea></div>
            <button type="submit">Draft banayen</button>
        </form>
    </div>

    <!-- 2b. Bulk import -->
    <div class="card">
        <h2>2b. Bohat saare sawal ek saath daalen</h2>
        <p style="font-size:13px">Har sawal ke beech ek khali line. MCQ ke options <b>a) b) c) d)</b> likhen aur aakhir mein <b>Ans: b</b>. Likhe huye sawal mein options na likhen; model jawab <b>Ans:</b> se likh sakte hain.</p>
        <form method="POST" action="{{ route('papers.import') }}">
            @csrf
            <div class="grid">
                <div><label>Class</label><select name="class_name" required>@foreach($classes as $c)<option value="{{ $c }}" @selected(old('class_name') === $c)>{{ $c }}</option>@endforeach</select></div>
                <div><label>Subject</label><input type="text" name="subject" list="subjects-list" value="{{ old('subject') }}" required></div>
                <div><label>Chapter (Optional)</label>
                    <select name="paper_chapter_id"><option value="">-- None --</option>
                        @foreach($chapters as $ch)<option value="{{ $ch->id }}">{{ $ch->class_name }} - {{ $ch->subject }} (Ch {{ $ch->chapter_number }}: {{ $ch->title }})</option>@endforeach
                    </select></div>
                <div><label>Difficulty</label><select name="difficulty"><option value="easy" @selected(old('difficulty') === 'easy')>Easy</option><option value="medium" @selected(old('difficulty', 'medium') === 'medium')>Medium</option><option value="hard" @selected(old('difficulty') === 'hard')>Hard</option></select></div>
                <div><label>Source</label><select name="source"><option value="exercise">Exercise</option><option value="past_paper">Past Paper</option><option value="additional">Additional</option></select></div>
                <div><label>Likhe huye sawal ki qisam</label><select name="written_type"><option value="short" @selected(old('written_type') === 'short')>Short</option><option value="long" @selected(old('written_type') === 'long')>Long</option><option value="fill_blank" @selected(old('written_type') === 'fill_blank')>Fill in the Blank</option><option value="true_false" @selected(old('written_type') === 'true_false')>True / False</option></select></div>
                <div><label>Likhe huye sawal ke marks</label><input type="number" step="0.5" name="marks" value="2" required></div>
            </div>
            <div style="margin-top:10px;"><label>Format bhi save karen (optional): naam likhen, jaise "Purana Annual VII"</label><input type="text" name="format_name" maxlength="100" value="{{ old('format_name') }}"></div>
            <div style="margin-top:10px;"><textarea name="text" rows="8" dir="auto" required>{{ session('draft_text', old('text')) }}</textarea></div>
            <button type="submit">Import karen</button>
        </form>
    </div>

    <!-- 2c. Latest questions -->
    <div class="card">
        <h2>Bank ke taaza sawal</h2>
        <table>
            <thead><tr><th>Class / Subject</th><th>Type</th><th>Sawal</th><th>Marks</th><th></th></tr></thead>
            <tbody>
                @forelse($questions as $q)
                    <tr>
                        <td>{{ $q->class_name }}<br><small>{{ $q->subject }}</small></td>
                        <td>{{ $q->type }}<br><small>{{ $q->difficulty }}</small></td>
                        <td dir="auto">{{ \Illuminate\Support\Str::limit($q->question_text, 90) }}</td>
                        <td>{{ rtrim(rtrim((string) $q->default_marks, '0'), '.') }}</td>
                        <td>
                            <form method="POST" action="{{ route('papers.questions.destroy', $q->id) }}" onsubmit="return confirm('Ye sawal hata den?')" style="margin:0">
                                @csrf @method('DELETE')<button type="submit" style="margin:0;padding:4px 8px;background:#b91c1c">Hatayen</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Abhi bank khali hai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 3. Add Chapter -->
    <div class="card">
        <h2>3. Add Chapter</h2>
        <form method="POST" action="{{ route('papers.chapters.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Class</label>
                    <select name="class_name" required>
                        @foreach($classes as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Subject</label>
                    <input type="text" name="subject" list="subjects-list" required>
                </div>
                <div>
                    <label>Chapter No.</label>
                    <input type="number" name="chapter_number" value="1" min="1" required>
                </div>
                <div>
                    <label>Chapter Title</label>
                    <input type="text" name="title" required>
                </div>
            </div>
            <button type="submit">Add Chapter</button>
        </form>
    </div>

    <!-- 4. Recent Generated Papers -->
    <div class="card">
        <h2>Recent Generated Papers</h2>
        <table>
            <thead>
                <tr>
                    <th>Class</th>
                    <th>Subject</th>
                    <th>Exam</th>
                    <th>Set</th>
                    <th>Marks</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($papers as $p)
                    <tr>
                        <td>{{ $p->class_name }}</td>
                        <td>{{ $p->subject }}</td>
                        <td>{{ $p->exam_title }}</td>
                        <td>{{ $p->version_label }}</td>
                        <td>{{ $p->total_marks }}</td>
                        <td>
                            <a href="{{ route('papers.print', $p->id) }}">Print Paper</a> |
                            <a href="{{ route('papers.print', ['paper' => $p->id, 'key' => 1]) }}">Answer Key</a> |
                            <form method="POST" action="{{ route('papers.destroy', $p->id) }}" style="display:inline;margin:0" onsubmit="return confirm('Ye paper delete karen?')">@csrf @method('DELETE')<button type="submit" style="margin:0;padding:2px 8px;background:#b91c1c">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No papers generated yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<datalist id="subjects-list">
    <option value="سائنس (Science)">
    <option value="رياضي (Mathematics)">
    <option value="سماجي اڀياس (Social Studies)">
    <option value="اسلاميات (Islamiat)">
    <option value="سنڌي (Sindhi)">
    <option value="اردو (Urdu)">
    <option value="English">
    @foreach($bankSubjects as $bs)
        <option value="{{ $bs }}">
    @endforeach
    @foreach($textbooks as $tb)
        <option value="{{ $tb->subject }}">
    @endforeach
</datalist>

<script>
function toggleMcq() {
    const type = document.getElementById('q_type').value;
    document.getElementById('mcq_box').style.display = (type === 'mcq') ? 'grid' : 'none';
}
function updateDir() {
    const sub = document.getElementById('q_subject').value.toLowerCase();
    const dir = sub.includes('english') ? 'ltr' : 'rtl';
    document.getElementById('q_text').setAttribute('dir', dir);
    document.querySelectorAll('.rtl-input').forEach(el => el.setAttribute('dir', dir));
}
</script>
</body>
</html>

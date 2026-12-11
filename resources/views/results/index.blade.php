<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results & Gazette - GBLSS Garho</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 16px; background: #f8fafc; color: #0f172a; }
        .container { max-width: 980px; margin: auto; }
        .card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin-bottom: 18px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #94a3b8; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        button, .btn { display: inline-block; background: #0f766e; color: #fff; border: none; padding: 9px 14px; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-sec { background: #334155; }
        .alert-ok { background: #dcfce7; border: 1px solid #16a34a; padding: 10px; border-radius: 6px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
<div class="container">
    <h1>GBLSS Garho — Results & Marks Entry</h1>

    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-ok" style="background:#fee2e2;border-color:#dc2626">{{ session('error') }}</div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('results.index') }}">
            <div class="grid">
                <div>
                    <label>Class</label>
                    <select name="class" onchange="this.form.submit()">
                        @foreach($classes as $c)
                            <option value="{{ $c }}" {{ $class === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Academic Year</label>
                    <input type="text" name="academic_year" value="{{ $academicYear }}" onchange="this.form.submit()">
                </div>
                <div>
                    <label>Exam Type</label>
                    <select name="exam_type" onchange="this.form.submit()">
                        @foreach($examTypes as $et)
                            <option value="{{ $et }}" {{ $examType === $et ? 'selected' : '' }}>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Subject</label>
                    <select name="subject" onchange="this.form.submit()">
                        @if($mine->isNotEmpty())
                            <optgroup label="Mere subjects">
                                @foreach($mine as $sub)<option value="{{ $sub }}" {{ $subject === $sub ? 'selected' : '' }}>{{ $sub }}</option>@endforeach
                            </optgroup>
                            <optgroup label="Baqi subjects">
                                @foreach($others as $sub)<option value="{{ $sub }}" {{ $subject === $sub ? 'selected' : '' }}>{{ $sub }}</option>@endforeach
                            </optgroup>
                        @else
                            @foreach($subjects as $sub)<option value="{{ $sub }}" {{ $subject === $sub ? 'selected' : '' }}>{{ $sub }}</option>@endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div style="margin-top:10px; display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit">Load Class</button>
                <a class="btn btn-sec" href="{{ route('results.gazette', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">
                    Print Class Gazette
                </a>
                <a class="btn btn-sec" href="{{ route('results.subject', ['class' => $class, 'subject' => $subject, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Is Subject ka Print</a>
                <a class="btn btn-sec" href="{{ route('results.mine', ['academic_year' => $academicYear, 'exam_type' => $examType]) }}">Mere Results</a>
                <a class="btn btn-sec" href="{{ route('papers.index') }}">Auto Paper Generator</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Marks Entry — Class {{ $class }} · {{ $subject }}</h2>
        <p style="margin:0 0 6px;font-size:13px;color:#475569">{{ $examType }} {{ $academicYear }} &middot; {{ $existingScores->count() }} / {{ $students->count() }} شاگردن جا مارڪس محفوظ آهن. مضمون يا امتحان بدلائڻ تي لسٽ پاڻ ريلوڊ ٿيندي.</p>
        <form method="POST" action="{{ route('results.marks.save') }}">
            @csrf
            <input type="hidden" name="class" value="{{ $class }}">
            <input type="hidden" name="academic_year" value="{{ $academicYear }}">
            <input type="hidden" name="exam_type" value="{{ $examType }}">
            <input type="hidden" name="subject" value="{{ $subject }}">

            <table>
                <thead>
                    <tr>
                        <th>GR No</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $st)
                        <tr>
                            <td>{{ $st->gr_number ?? '-' }}</td>
                            <td>{{ $st->name }}</td>
                            <td>{{ $st->father_name ?? '-' }}</td>
                            <td style="width:140px;">
                                <input type="number" step="0.5" name="scores[{{ $st->id }}]" value="{{ $existingScores[$st->id] ?? '' }}">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No students found in Class {{ $class }}.</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if($students->isNotEmpty())
                <button type="submit">Save Marks</button>
            @endif
        </form>
    </div>
</div>


</body>
</html>

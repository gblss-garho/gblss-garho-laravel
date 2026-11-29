<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Result - GBLSS Garho</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 16px; background: #f8fafc; color: #0f172a; }
        .container { max-width: 780px; margin: auto; }
        .card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        input { padding: 9px; border: 1px solid #94a3b8; border-radius: 6px; font-size: 14px; }
        button { padding: 9px 16px; background: #0f766e; color: #fff; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>GBLSS Garho (SEMIS 404030082) — Student Result</h2>
        <form method="GET" action="{{ route('public.results') }}" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="text" name="gr_number" value="{{ $gr }}" placeholder="Enter GR Number" required>
            <button type="submit">Search Result</button>
        </form>
    </div>

    @if($gr !== '')
        <div class="card">
            @if($student)
                <div><strong>Name:</strong> {{ $student->name }} | <strong>Father:</strong> {{ $student->father_name ?? '-' }} | <strong>Class:</strong> {{ $student->class }}</div>
                @if($results->isNotEmpty())
                    <table>
                        <thead>
                            <tr>
                                <th>Academic Year</th>
                                <th>Exam</th>
                                <th>Subject</th>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $r)
                                <tr>
                                    <td>{{ $r->academic_year }}</td>
                                    <td>{{ $r->exam_type }}</td>
                                    <td>{{ $r->subject }}</td>
                                    <td>{{ rtrim(rtrim((string)$r->score, '0'), '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p style="margin-top:10px;">No result records found yet.</p>
                @endif
            @else
                <p>No student found with GR Number "{{ $gr }}".</p>
            @endif
        </div>
    @endif
</div>
</body>
</html>

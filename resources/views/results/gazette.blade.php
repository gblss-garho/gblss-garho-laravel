<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Result Gazette - Class {{ $class }}</title>
    <style>
        body { font-family: 'CustomSindhi', 'Noto Naskh Arabic', system-ui, serif; margin: 20px; color: #111; }
        .no-print { margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; font-family: system-ui, sans-serif; }
        .btn { padding: 8px 14px; border: 1px solid #333; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; font-size: 14px; border-radius: 6px; }
        .header { text-align: center; border: 2px solid #075C42; padding: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        th { background: #eee; }
        @media print { .no-print { display: none !important; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ route('results.index', ['class' => $class, 'academic_year' => $academicYear, 'exam_type' => $examType]) }}">Back to Marks Entry</a>
        <a class="btn" href="{{ route('papers.index') }}">Auto Paper Generator</a>
        <a class="btn" href="{{ url('/') }}">Home</a>
    </div>

    <div class="header">
        <div style="font-size:18px; font-weight:bold; color:#075C42;">Government Boys Lower Secondary School Garho</div>
        <div style="font-size:13px;">SEMIS 404030082 | Result Gazette — Class {{ $class }} | {{ $examType }} ({{ $academicYear }})</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>GR No</th>
                <th>Student Name</th>
                @foreach($subjects as $sub)
                    <th>{{ $sub }}</th>
                @endforeach
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $i => $st)
                @php
                    $rows = $byStudent->get($st->id, collect())->keyBy('subject');
                    $total = $rows->sum('score');
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $st->gr_number ?? '-' }}</td>
                    <td>{{ $st->name }}</td>
                    @foreach($subjects as $sub)
                        <td>{{ isset($rows[$sub]) ? rtrim(rtrim((string)$rows[$sub]->score, '0'), '.') : '-' }}</td>
                    @endforeach
                    <td><strong>{{ rtrim(rtrim((string)$total, '0'), '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

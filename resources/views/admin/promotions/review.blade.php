@extends('layouts.portal')

@section('title', 'Promotion Review — Batch #' . $batch->id)

@section('content')
    <h1>Promotion Review — Batch #{{ $batch->id }} ({{ $batch->academic_year }})</h1>
    <p><a href="{{ route('admin.promotions.history') }}">&larr; Promotion History</a></p>

    @if (session('status'))
        <p><strong>{{ session('status') }}</strong></p>
    @endif

    <p>In batch mein {{ $flagged->count() }} شاگرد flag ٿيا آهن (نتيجو غائب يا معيار پورو نه ٿيو). هيٺ ڏسي هٿ سان نتيجو/ڪلاس درست ڪريو، پوءِ ضرورت هجي ته انفرادي undo ڪريو.</p>

    @if ($flagged->isEmpty())
        <p>هن batch ۾ ڪو flagged شاگرد باقي ناهي (سڀ اڳ ۾ حل يا undone).</p>
    @else
        <table border="1" cellpadding="6">
            <tr>
                <th>GR Number</th>
                <th>Name</th>
                <th>Current Class</th>
                <th>Reason</th>
                <th>Overall %</th>
                <th>Action</th>
            </tr>
            @foreach ($flagged as $log)
                @php $student = $students->get($log->student_id); @endphp
                <tr>
                    <td>{{ $student->gr_number ?? 'N/A' }}</td>
                    <td>{{ $student->name ?? '(deleted student)' }}</td>
                    <td>{{ $student->class ?? '-' }}</td>
                    <td>
                        @if ($log->outcome === 'skipped_missing_result')
                            نتيجو داخل نه ٿيو
                        @elseif ($log->outcome === 'skipped_did_not_meet_criteria')
                            Pass جو معيار پورو نه ٿيو
                        @elseif ($log->outcome === 'skipped_unknown_class')
                            ڪلاس جي ويليو سمجهه ۾ نه آئي ({{ $log->previous_class }})
                        @else
                            {{ $log->outcome }}
                        @endif
                    </td>
                    <td>{{ $log->overall_percentage !== null ? $log->overall_percentage . '%' : '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.promotions.undoStudent', [$batch, $log->student_id]) }}" style="display:inline">
                            @csrf
                            <button type="submit">هن شاگرد جو لاگ صاف ڪريو</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
@endsection

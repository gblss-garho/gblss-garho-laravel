@extends('layouts.portal')

@section('title', 'Teacher Leave Requests')

@section('content')
    <h1>Teacher Leave Requests</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('ok'))<p style="color:green">{{ session('ok') }}</p>@endif

    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
        <tr><th>Date</th><th>Teacher</th><th>Reason</th><th>Type</th><th>Status</th><th></th></tr>
        @forelse ($items as $i)
            <tr>
                <td>{{ substr($i->date, 0, 10) }}</td>
                <td>{{ $i->teacher_name }}</td>
                <td>{{ $i->reason }}</td>
                <td>{{ ($i->leave_type ?? null) ?: 'Casual Leave' }}</td>
                <td>{{ ucfirst($i->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.leave.update', $i->id, false) }}">
                        @csrf @method('PUT')
                        <select name="leave_type" style="max-width:190px">
                            @foreach ($types as $name => $info)
                                <option value="{{ $name }}" @selected((($i->leave_type ?? null) ?: 'Casual Leave') === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $st => $label)
                            @if ($i->status !== $st)<button type="submit" name="status" value="{{ $st }}">{{ $label }}</button>@endif
                        @endforeach
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><span class="sd">اڃا ڪا درخواست موصول نه ٿي آهي.</span></td></tr>
        @endforelse
    </table>
@endsection

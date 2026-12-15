@extends('layouts.portal')

@section('title', 'Leave Request')

@section('content')
    <h1>Leave Request</h1>
    <p class="sd sd-note">موڪل جي درخواست.</p>
    <p><a href="{{ route('teacher.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('ok'))<p style="color:green">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p style="color:red">{{ $errors->first() }}</p>@endif

    <form method="POST" action="{{ route('teacher.leave.store', [], false) }}">
        @csrf
        <p>ڪهڙي ڏينهن جي موڪل<br><input type="date" name="date" min="{{ now()->toDateString() }}" required></p>
        <p>موڪل جو قسم / Leave type<br>
            <select name="leave_type">
                @foreach ($types as $name => $info)<option value="{{ $name }}">{{ $name }} — {{ $info[0] }}{{ $info[1] > 0 ? '' : ' (optional)' }}</option>@endforeach
            </select></p>
        <p>Reason<br><textarea name="reason" rows="3" cols="40" required></textarea></p>
        <p><button type="submit">درخواست موڪليو</button></p>
    </form>

    @if (! empty($balance))
        <h2>My leave balance {{ $year }} <span class="sd" style="font-size:15px">منهنجي موڪل جو حساب</span></h2>
        <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
            <tr><th>Type</th><th>Total</th><th>Used</th><th>Left</th></tr>
            @foreach ($balance as $b)
                <tr><td>{{ $b['name'] }} <small class="sd">{{ $b['sd'] }}</small></td><td>{{ $b['total'] > 0 ? $b['total'] : '—' }}</td><td>{{ $b['used'] }}</td><td style="{{ ($b['left'] ?? 0) < 0 ? 'color:#c0392b;font-weight:700' : '' }}">{{ $b['left'] ?? '—' }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Meri darkhwastein</h2>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
        <tr><th>Date</th><th>Type</th><th>Reason</th><th>Status</th></tr>
        @forelse ($items as $i)
            <tr><td>{{ substr($i->date, 0, 10) }}</td><td>{{ ($i->leave_type ?? null) ?: 'Casual Leave' }}</td><td>{{ $i->reason }}</td><td>{{ ucfirst($i->status) }}</td></tr>
        @empty
            <tr><td colspan="4"><span class="sd">اڃا ڪا درخواست موصول نه ٿي آهي.</span></td></tr>
        @endforelse
    </table>
@endsection

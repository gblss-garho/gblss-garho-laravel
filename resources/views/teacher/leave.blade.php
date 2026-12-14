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
        <p>Reason<br><textarea name="reason" rows="3" cols="40" required></textarea></p>
        <p><button type="submit">درخواست موڪليو</button></p>
    </form>

    <h2>Meri darkhwastein</h2>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
        <tr><th>Date</th><th>Reason</th><th>Status</th></tr>
        @forelse ($items as $i)
            <tr><td>{{ substr($i->date, 0, 10) }}</td><td>{{ $i->reason }}</td><td>{{ ucfirst($i->status) }}</td></tr>
        @empty
            <tr><td colspan="3"><span class="sd">اڃا ڪا درخواست موصول نه ٿي آهي.</span></td></tr>
        @endforelse
    </table>
@endsection

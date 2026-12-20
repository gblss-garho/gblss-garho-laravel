@extends('layouts.portal')

@section('title', 'Complaints & Suggestions')

@section('content')
    <h1>Complaints &amp; Suggestions</h1>
    <p class="sd sd-note">شڪايت / صلاح.</p>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif

    <p>
        @foreach (\App\Models\Complaint::STATUSES as $k => $label)
            <a href="{{ route('admin.complaints.index', ['status' => $k], false) }}" style="margin-right:10px;{{ $status === $k ? 'font-weight:bold' : '' }}">{{ $label }} ({{ $counts[$k] ?? 0 }})</a>
        @endforeach
        <a href="{{ route('admin.complaints.index', [], false) }}">سڀ</a> &middot;
        <a href="{{ route('admin.complaints.index', ['kind' => 'complaint'], false) }}">رڳو شڪايت</a> &middot;
        <a href="{{ route('admin.complaints.index', ['kind' => 'suggestion'], false) }}">رڳو صلاح</a>
    </p>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>Code</th><th>Type / قسم</th><th>Subject / موضوع</th><th>Details / تفصيل</th><th>Status</th><th>Date / تاريخ</th></tr>
        @forelse ($items as $c)
            <tr style="{{ $c->status === 'new' ? 'background:#fff8e1' : '' }}">
                <td><a href="{{ route('admin.complaints.show', $c->id, false) }}">{{ $c->code }}</a></td>
                <td>{{ $c->kindLabel() }}</td>
                <td>{{ $c->category }}</td>
                <td dir="auto">{{ \Illuminate\Support\Str::limit($c->message, 70) }}</td>
                <td>{{ $c->statusLabel() }}</td>
                <td style="white-space:nowrap">{{ $c->created_at->timezone('Asia/Karachi')->format('d M H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="6">اڃا ڪا ناهي.</td></tr>
        @endforelse
    </table>
    </div>
    <div style="margin-top:10px">{{ $items->links() }}</div>
@endsection

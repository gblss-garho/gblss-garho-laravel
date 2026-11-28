@extends('layouts.portal')

@section('title', 'Activity Log')

@section('content')
    <h1>Activity Log</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
    <p style="font-size:13px;color:#555">Admin ne kya badla, kab aur kahan se. Sirf field ke naam likhe jate hain, qeemat (marks, password wagaira) kabhi nahi. 180 din baad purane record khud hat jate hain.</p>

    <form method="GET" action="{{ route('admin.activity.index', [], false) }}" style="display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin-bottom:12px">
        <label>Pichle din <input type="number" name="days" value="{{ $days }}" min="1" max="365" style="width:80px"></label>
        <label>Qisam
            <select name="type">
                <option value="">Sab</option>
                <option value="changes" @selected($type === 'changes')>Tabdeeliyan</option>
                <option value="logins" @selected($type === 'logins')>Login / Logout</option>
                <option value="passwords" @selected($type === 'passwords')>Password</option>
            </select>
        </label>
        <label>Talash <input type="text" name="q" value="{{ $q }}" placeholder="naam, route, IP"></label>
        <button type="submit">Dekhein</button>
    </form>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>Waqt</th><th>Kis ne</th><th>Kya</th><th>Tafseel</th><th>IP</th></tr>
        @forelse ($logs as $l)
            @php
                $label = match ($l->action) {
                    'login' => '✅ Login',
                    'login_failed' => '⚠️ Login naakaam',
                    'logout' => 'Logout',
                    'password_changed' => '🔑 Password badla',
                    default => ($l->method ?? '').' '.($l->route ?: $l->path),
                };
            @endphp
            <tr>
                <td style="white-space:nowrap">{{ $l->created_at?->timezone('Asia/Karachi')->format('d M H:i') }}</td>
                <td>{{ $l->user_name ?: '—' }} <small>{{ $l->role }}</small></td>
                <td>{{ $label }}</td>
                <td style="font-size:12px;word-break:break-word">{{ $l->detail }}</td>
                <td style="font-size:12px">{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Koi record nahi.</td></tr>
        @endforelse
    </table>
    </div>
    <div style="margin-top:10px">{{ $logs->links() }}</div>
@endsection

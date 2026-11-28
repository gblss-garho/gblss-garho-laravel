@extends('layouts.portal')

@section('title', 'Backups')

@section('content')
    <h1>Database Backups</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('err'))<div class="err">{{ session('err') }}</div>@endif

    @if ($stale)
        <div class="err"><b>⚠️ Naya backup nahi hai.</b> Aakhri backup {{ $rows->isEmpty() ? 'koi nahi' : '36 ghante se purana' }} hai. Server ka roz ka cron check karein ya neeche se abhi banayein.</div>
    @else
        <div class="ok">✅ Aakhri backup: {{ $rows->first()['at']->format('d M Y H:i') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.backup', [], false) }}" style="margin:10px 0">@csrf
        <button type="submit">⬇ Abhi naya backup banayein aur download karein</button>
    </form>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>File</th><th>Waqt</th><th>Size</th><th>Jaanch</th><th></th></tr>
        @forelse ($rows as $r)
            <tr>
                <td style="font-size:12px">{{ $r['name'] }}</td>
                <td style="white-space:nowrap">{{ $r['at']->format('d M H:i') }}</td>
                <td>{{ $r['kb'] }} KB</td>
                <td>{{ $r['check']['ok'] ? '✅' : '❌' }} {{ $r['check']['message'] }}</td>
                <td><a href="{{ route('admin.backups.file', $r['name'], false) }}">Download</a></td>
            </tr>
        @empty
            <tr><td colspan="5">Abhi koi backup nahi.</td></tr>
        @endforelse
    </table>
    </div>

    <div class="lk-card" style="margin-top:14px">
        <h3>Backup mehfooz rakhein</h3>
        <p>Backup isi server ke andar rehte hain. Server kharab ho gaya to ye bhi chale jayenge, is liye <b>har hafte ek backup apne phone ya Google Drive mein download karke rakhein</b>.</p>
        <p>Email par khud bhejna:
            @if ($emailTo && $mailReady) ✅ chalu hai ({{ $emailTo }})
            @elseif ($emailTo) ⚠️ <code>BACKUP_EMAIL_TO</code> set hai magar <code>MAIL_MAILER</code> abhi theek nahi
            @else band hai. Chalu karne ke liye server <code>.env</code> mein <code>BACKUP_EMAIL_TO=aap@gmail.com</code> aur MAIL_* settings daalein.
            @endif
        </p>
        <h3>Restore kaise karein</h3>
        <ol>
            <li>Upar se sahi (✅) backup download karein.</li>
            <li>Hosting panel mein <b>phpMyAdmin</b> kholein, apna database chunein.</li>
            <li><b>Import</b> par jayein, file chunein (<code>.sql.gz</code> seedha chal jati hai) aur Go dabayein.</li>
            <li>Restore se pehle maujooda database ka ek naya backup zaroor le lein.</li>
        </ol>
    </div>
@endsection

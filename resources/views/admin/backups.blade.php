@extends('layouts.portal')

@section('title', 'Backups')

@section('content')
    <h1>Database Backups</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('err'))<div class="err">{{ session('err') }}</div>@endif

    @if ($stale)
        <div class="err"><b>⚠️ نئون backup ناهي.</b> آخري backup {{ $rows->isEmpty() ? 'ڪو ناهي' : '36 ڪلاڪ کان پراڻو' }} آهي. سرور جو روزانو cron چيڪ ڪريو يا هيٺان هاڻي ٺاهيو.</div>
    @else
        <div class="ok">✅ Aakhri backup: {{ $rows->first()['at']->format('d M Y H:i') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.backup', [], false) }}" style="margin:10px 0">@csrf
        <button type="submit">⬇ هاڻي نئون backup ٺاهيو ۽ download ڪريو</button>
    </form>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>File</th><th>Time / وقت</th><th>Size</th><th>Check / جاچ</th><th></th></tr>
        @forelse ($rows as $r)
            <tr>
                <td style="font-size:12px">{{ $r['name'] }}</td>
                <td style="white-space:nowrap">{{ $r['at']->format('d M H:i') }}</td>
                <td>{{ $r['kb'] }} KB</td>
                <td>{{ $r['check']['ok'] ? '✅' : '❌' }} {{ $r['check']['message'] }}</td>
                <td><a href="{{ route('admin.backups.file', $r['name'], false) }}">Download</a></td>
            </tr>
        @empty
            <tr><td colspan="5">اڃا ڪو backup ناهي.</td></tr>
        @endforelse
    </table>
    </div>

    <div class="lk-card" style="margin-top:14px">
        <h3>Backup محفوظ رکو</h3>
        <p>Backup هن ئي سرور اندر رهن ٿا. سرور خراب ٿيو ته اهي به هليا ويندا، تنهن ڪري <b>هر هفتي هڪ backup پنهنجي فون يا Google Drive ۾ download ڪري رکو</b>.</p>
        <p>Email par khud bhejna:
            @if ($emailTo && $mailReady) ✅ هلندڙ آهي ({{ $emailTo }})
            @elseif ($emailTo) ⚠️ <code>BACKUP_EMAIL_TO</code> set آهي پر <code>MAIL_MAILER</code> اڃا ٺيڪ ناهي
            @else بند آهي. هلائڻ لاءِ سرور <code>.env</code> ۾ <code>BACKUP_EMAIL_TO=aap@gmail.com</code> ۽ MAIL_* settings وجهو.
            @endif
        </p>
        <h3>Restore ڪيئن ڪجي</h3>
        <ol>
            <li>مٿان صحيح (✅) backup download ڪريو.</li>
            <li>Hosting panel ۾ <b>phpMyAdmin</b> کوليو، پنهنجو database چونڊيو.</li>
            <li><b>Import</b> تي وڃو، فائل چونڊيو (<code>.sql.gz</code> سڌو هلي ٿي) ۽ Go دٻايو.</li>
            <li>Restore کان اڳ موجوده database جو هڪ نئون backup ضرور وٺو.</li>
        </ol>
    </div>
@endsection

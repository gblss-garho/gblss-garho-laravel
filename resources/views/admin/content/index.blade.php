@extends('layouts.portal')

@section('title', 'Notices & Calendar')

@section('content')
    <p><a href="{{ route('admin.dashboard') }}">&larr; Dashboard</a></p>
    <h1>Notices &amp; Calendar</h1>
    <p class="sd sd-note">نوٽيس بورڊ سنڀاليو.</p>
    @if (session('ok'))<p style="color:green">{{ session('ok') }}</p>@endif
    @if ($errors->any())
        <ul style="color:red">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif

    <h2>Notices</h2>
    <form method="POST" action="{{ route('admin.content.notice.add') }}">
        @csrf
        <p><textarea name="text" rows="3" style="width:90%" placeholder="مثال: سڀاڻي اسڪول بند رهندو" required></textarea></p>
        <input name="type" list="ntypes" placeholder="Type (info)" value="info">
        <datalist id="ntypes"><option value="info"><option value="urgent"><option value="holiday"></datalist>
        <label>Date <input type="date" name="date"></label>
        <label>Khatam hone ki tareekh <input type="date" name="expires_on"></label>
        <label><input type="checkbox" name="pinned" value="1"> Pin (sab se upar)</label>
        <button type="submit">Notice add karein</button>
    </form>
    <p style="font-size:13px;color:#666">Khatam hone ki tareekh ke baad notice home ke ticker aur Notice Board se hat kar &ldquo;Purane notices&rdquo; mein chala jata hai.</p>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%;margin-top:10px">
        <tr><th>Date</th><th>Type</th><th>Status</th><th>Notice</th><th></th></tr>
        @forelse ($notices as $n)
            <tr>
                <td>{{ substr($n->date, 0, 10) }}</td>
                <td>{{ $n->type }}</td>
                <td>
                    @if ($n->pinned) &#128204; Pinned<br>@endif
                    @if ($n->expires_on && substr($n->expires_on, 0, 10) < now('Asia/Karachi')->toDateString())<span style="color:#9B1C1C">Expired ({{ substr($n->expires_on, 0, 10) }})</span>
                    @elseif ($n->expires_on)Tak {{ substr($n->expires_on, 0, 10) }}
                    @else Chalu @endif
                </td>
                <td>{{ $n->text }}</td>
                <td>
                    <a href="{{ route('admin.content.notice.edit', $n->id) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.content.notice.pin', $n->id) }}" style="display:inline">@csrf<button type="submit">{{ $n->pinned ? 'Unpin' : 'Pin' }}</button></form>
                    <form method="POST" action="{{ route('admin.content.notice.delete', $n->id) }}" onsubmit="return confirm('Ye notice delete karna hai?')">
                        @csrf @method('DELETE')
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Koi notice nahi.</td></tr>
        @endforelse
    </table>

    <h2>Calendar events</h2>
    <form method="POST" action="{{ route('admin.content.event.add') }}">
        @csrf
        <input name="title" placeholder="Event ka naam" required>
        <input type="date" name="date" required>
        <input name="type" list="etypes" placeholder="Type (event)" value="event">
        <datalist id="etypes"><option value="event"><option value="holiday"><option value="exam"></datalist>
        <button type="submit">Event add karein</button>
    </form>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%;margin-top:10px">
        <tr><th>Date</th><th>Type</th><th>Event</th><th></th></tr>
        @forelse ($events as $e)
            <tr>
                <td>{{ substr($e->date, 0, 10) }}</td>
                <td>{{ $e->type }}</td>
                <td>{{ $e->title }}</td>
                <td>
                    <a href="{{ route('admin.content.event.edit', $e->id) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.content.event.delete', $e->id) }}" onsubmit="return confirm('Ye event delete karna hai?')">
                        @csrf @method('DELETE')
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><span class="sd">اڃا ڪئلينڊر ۾ ڪا تاريخ شامل نه ڪئي وئي.</span></td></tr>
        @endforelse
    </table>
@endsection

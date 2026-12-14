@extends('layouts.portal')

@section('title', 'Complaint Status')

@section('content')
    <div class="hero-lk">
        <h2>Complaint Status</h2>
        <p class="sd">شڪايت / صلاح جو اسٽيٽس.</p>
        <span class="pill">Tracking</span>
    </div>

    @if (session('submitted') && $complaint)
        <div class="ok">
            <b>مهرباني، توهان جي ڳالهه ملي وئي.</b><br>
            توهان جو ٽريڪنگ ڪوڊ: <b style="font-size:22px;letter-spacing:2px">{{ $complaint->code }}</b><br>
            هي ڪوڊ ڪٿي لکي ڇڏيو يا اسڪرين شاٽ وٺو، ان سان ئي توهان اسٽيٽس ڏسي سگهندا.
        </div>
    @endif

    <div class="lk-card">
        <form method="GET" action="{{ route('public.complaints.track', [], false) }}">
            <label for="code">TRACKING CODE</label>
            <input id="code" name="code" value="{{ $code }}" placeholder="GB-XXXXXX" maxlength="20" autocomplete="off">
            <div class="btn-row"><button type="submit">ڏسو</button></div>
        </form>
    </div>

    @if ($searched && ! $complaint)
        <div class="err">هي ڪوڊ نه مليو. ٻيهر چيڪ ڪريو.</div>
    @endif

    @if ($complaint)
        @php $cls = ['new' => '#8B6B00', 'review' => '#1F5FA8', 'resolved' => '#0F5132'][$complaint->status] ?? '#333'; @endphp
        <div class="lk-card">
            <p><b>{{ $complaint->kindLabel() }}</b> &middot; {{ $complaint->category }} &middot; {{ $complaint->created_at->timezone('Asia/Karachi')->format('d M Y') }}</p>
            <p>Status: <b style="color:{{ $cls }}">{{ $complaint->statusLabel() }}</b>
                @if ($complaint->resolved_at) <small>({{ $complaint->resolved_at->timezone('Asia/Karachi')->format('d M Y') }})</small>@endif
            </p>
            <p dir="auto" style="background:#f6f4ec;padding:10px;border-radius:8px">{{ $complaint->message }}</p>
            @if ($complaint->reply)
                <p><b>اسڪول جو جواب:</b></p>
                <p dir="auto" style="background:#e8f3ec;padding:10px;border-radius:8px">{{ $complaint->reply }}</p>
            @else
                <p style="color:#555">اڃا اسڪول جو جواب نه آيو آهي. ٿوري دير کان پوءِ ٻيهر ڏسو.</p>
            @endif
        </div>
    @endif
@endsection

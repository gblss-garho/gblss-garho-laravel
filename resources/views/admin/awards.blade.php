@extends('layouts.portal')

@section('title', 'Student / Teacher of the Month')

@section('content')
    <h1>Student &amp; Teacher of the Month</h1>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    <p class="sd sd-note">Mahine ke aakhir mein sab se regular aur punctual student aur teacher khud chun liya jata hai aur home page par dikhta hai. Yahan se doosra naam chun sakte hain ya chhupa sakte hain.</p>
    <form method="GET" action="{{ route('admin.awards', [], false) }}" style="margin:8px 0">
        <label>Mahina <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></label>
    </form>
    <p style="font-size:13px">Hisab: hazri % minus 1.5 number har late din ka. Kam az kam {{ $min }} din ki hazri chahiye. Leave ko absent nahi ginta.</p>

    @foreach (['student' => 'Student of the Month', 'teacher' => 'Teacher of the Month'] as $kind => $title)
        <div class="lk-card" style="margin:12px 0">
            <div class="lk-title">{{ $title }} &mdash; {{ $label }}</div>
            @php $cur = $current->get($kind); @endphp
            @if ($cur)
                <p><b>{{ $cur->name }}</b> ({{ $cur->label }}) {{ $cur->manual ? '— aap ne chuna' : '— khud chuna gaya' }} {{ $cur->hidden ? '— HOME PAR CHHUPA HAI' : '' }}</p>
                <form method="POST" action="{{ route('admin.awards.hide', [], false) }}" style="display:inline">@csrf <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="kind" value="{{ $kind }}"><button type="submit" class="ghost">{{ $cur->hidden ? 'Dobara dikhayen' : 'Home se chhupayen' }}</button></form>
            @else
                <p>Is mahine ke liye koi nahi (hazri ka data kam hai).</p>
            @endif
            @if ($cand[$kind])
                <table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:14px">
                    <tr style="text-align:left"><th>#</th><th>Naam</th><th>Class / Post</th><th>Present</th><th>Absent</th><th>Late</th><th>%</th><th>Score</th><th></th></tr>
                    @foreach ($cand[$kind] as $i => $c)
                        <tr style="border-top:1px solid #eee">
                            <td>{{ $i + 1 }}</td><td>{{ $c['name'] }}</td><td>{{ $c['label'] }}</td><td>{{ $c['present'] }}</td><td>{{ $c['absent'] }}</td><td>{{ $c['late'] }}</td><td>{{ $c['pct'] }}%</td><td>{{ $c['score'] }}</td>
                            <td>@if (! $cur || $cur->subject_id !== $c['id'])<form method="POST" action="{{ route('admin.awards.pick', [], false) }}">@csrf <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="id" value="{{ $c['id'] }}"><button type="submit" class="ghost" style="padding:2px 10px">Winner banayen</button></form>@else &#10003;@endif</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endforeach
    <form method="POST" action="{{ route('admin.awards.recompute', [], false) }}" onsubmit="return confirm('Is mahine ke dono winner dobara nikalen? (aap ke chune hue bhi hat jayenge)')">@csrf <input type="hidden" name="month" value="{{ $month }}"><button type="submit" class="ghost">Dobara hisab karen</button></form>
@endsection

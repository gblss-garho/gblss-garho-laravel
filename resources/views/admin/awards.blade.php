@extends('layouts.portal')

@section('title', 'Student / Teacher of the Month')

@section('content')
    <h1>Student &amp; Teacher of the Month</h1>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    <p class="sd sd-note">مهيني جي آخر ۾ سڀ کان باقاعدي ۽ وقت جو پابند شاگرد ۽ استاد پاڻ چونڊجي ٿو ۽ home page تي ڏسجي ٿو. هتان ٻيو نالو چونڊي يا لڪائي سگهو ٿا.</p>
    <form method="GET" action="{{ route('admin.awards', [], false) }}" style="margin:8px 0">
        <label>Mahina <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></label>
    </form>
    <p style="font-size:13px">حساب: حاضري % مائنس 1.5 نمبر هر دير وارو ڏينهن. گهٽ ۾ گهٽ {{ $min }} ڏينهن جي حاضري گهربل آهي. Leave کي absent نٿو ڳڻجي.</p>

    @foreach (['student' => 'Student of the Month', 'teacher' => 'Teacher of the Month'] as $kind => $title)
        <div class="lk-card" style="margin:12px 0">
            <div class="lk-title">{{ $title }} &mdash; {{ $label }}</div>
            @php $cur = $current->get($kind); @endphp
            @if ($cur)
                <p><b>{{ $cur->name }}</b> ({{ $cur->label }}) {{ $cur->manual ? '— aap ne chuna' : '— khud chuna gaya' }} {{ $cur->hidden ? '— HOME PAR CHHUPA HAI' : '' }}</p>
                <form method="POST" action="{{ route('admin.awards.hide', [], false) }}" style="display:inline">@csrf <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="kind" value="{{ $kind }}"><button type="submit" class="ghost">{{ $cur->hidden ? 'Dobara dikhayen' : 'Home se chhupayen' }}</button></form>
            @else
                <p>هن مهيني لاءِ ڪو ناهي (حاضري جو ڊيٽا گهٽ آهي).</p>
            @endif
            @if ($cand[$kind])
                <table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:14px">
                    <tr style="text-align:left"><th>#</th><th>Name / نالو</th><th>Class / Post</th><th>Present</th><th>Absent</th><th>Late</th><th>%</th><th>Score</th><th></th></tr>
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
    <form method="POST" action="{{ route('admin.awards.recompute', [], false) }}" onsubmit="return confirm('هن مهيني جا ٻئي winner ٻيهر ڪڍڻا آهن؟ (توهان جا چونڊيل به هٽي ويندا)')">@csrf <input type="hidden" name="month" value="{{ $month }}"><button type="submit" class="ghost">ٻيهر حساب ڪريو</button></form>
@endsection

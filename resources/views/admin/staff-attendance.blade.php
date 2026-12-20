@extends('layouts.portal')

@section('title', 'Staff Attendance Log')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/staff-attendance.css') }}">
    <div class="sa">
        <p style="margin:0"><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>
        <h1 style="margin:4px 0 2px">Staff Attendance Log</h1>
        <p class="sa-note">هر استاد جو Time In / Time Out. وقت هميشه سرور جي گھڙي مان اچي ٿو، فون جي گھڙي مان نه، تنهن ڪري بدلائي نٿو سگهجي.</p>

        @unless ($geoSet)
            <div class="sa-warn">اسڪول جي لوڪيشن Settings ۾ سيٽ ناهي، تنهن ڪري هاڻي ڪو استاد حاضري نٿو لڳائي سگهي. <a href="{{ route('admin.settings.edit', [], false) }}">Settings کوليو</a>.</div>
        @endunless

        <form method="GET" action="{{ route('admin.staff-attendance', [], false) }}" class="sa-pick">
            <label>کان <input type="date" name="from" value="{{ $from->toDateString() }}"></label>
            <label>تائين <input type="date" name="to" value="{{ $to->toDateString() }}"></label>
            <label>Teacher
                <select name="teacher">
                    <option value="">سڀ</option>
                    @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($t->id === $teacherId)>{{ $t->name }}</option>@endforeach
                </select>
            </label>
            <button class="sa-btn" type="submit">Show / ڏيکاريو</button>
        </form>

        <div class="sa-scroll"><table class="sa-t">
            <thead><tr>
                <th class="nm">Teacher</th>
                @unless ($single)<th>تاريخ</th>@endunless
                <th>Time In</th><th>Time Out</th><th>ڪلاڪ</th><th>Late</th><th>اسڪول کان فاصلو (In / Out)</th><th>تصوير</th><th>نشان</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr class="st-{{ $r['status'] }}">
                    <td class="nm">{{ $r['teacher']->name }}<small>{{ $r['teacher']->designation }}</small></td>
                    @unless ($single)<td>{{ $r['date']->format('d M') }}</td>@endunless
                    @if ($r['in'])
                        <td><b>{{ $r['in'] }}</b></td>
                        <td>{{ $r['out'] ?? '—' }}</td>
                        <td>{{ $r['hours'] ?? '—' }}</td>
                        <td>{{ $r['late'] > 0 ? $r['late'].' min' : 'On time / وقت تي' }}</td>
                        <td>{{ $r['in_dist'] !== null ? $r['in_dist'].' m' : '—' }} / {{ $r['out_dist'] !== null ? $r['out_dist'].' m' : '—' }}@if ($r['in_acc'] !== null)<small>GPS &plusmn;{{ $r['in_acc'] }} m</small>@endif</td>
                        <td>@if ($r['in_photo'])<a href="{{ route('admin.staff-attendance.photo', ['id' => $r['id'], 'kind' => 'in'], false) }}" target="_blank" rel="noopener"><img class="sa-ph" loading="lazy" alt="In" src="{{ route('admin.staff-attendance.photo', ['id' => $r['id'], 'kind' => 'in'], false) }}"></a>@endif @if ($r['out_photo'])<a href="{{ route('admin.staff-attendance.photo', ['id' => $r['id'], 'kind' => 'out'], false) }}" target="_blank" rel="noopener"><img class="sa-ph" loading="lazy" alt="Out" src="{{ route('admin.staff-attendance.photo', ['id' => $r['id'], 'kind' => 'out'], false) }}"></a>@endif @unless ($r['in_photo'] || $r['out_photo'])—@endunless</td>
                        <td>@foreach ($r['flags'] as $f)<span class="sa-flag">{{ $f }}</span>@endforeach</td>
                    @else
                        <td colspan="7" class="sa-none">{{ ['absent' => 'Absent', 'leave' => 'Leave (approved) / موڪل (منظور)', 'off' => 'School off / اسڪول بند', 'pending' => 'Pending / باقي'][$r['status']] ?? '' }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="9" class="sa-none">هن عرصي ۾ ڪو رڪارڊ ناهي.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="sa-note">تصوير: حاضري وقت ڪئميرا مان ورتي وئي، رڳو ايڊمن کي ڏسجي ٿي ۽ 90 ڏينهن کان پوءِ پاڻ هٽجي وڃي ٿي. پٺئين جاءِ ڏسو: اسڪول آهي يا گهر. فاصلو GPS سان ماپيو وڃي ٿو. حد: اسڪول کان {{ $radius }} m. "نشان" ۾ اهي شيون اچن ٿيون جن تي نظر رکڻ گهرجي.</p>

        <h3 class="sa-h">Refused koshishen</h3>
        <p class="sa-note">جڏهن ڪنهن اسڪول کان ٻاهران يا ڪمزور/غلط لوڪيشن سان حاضري لڳائڻ جي ڪوشش ڪئي، يا چهرو ميچ نه ٿيو.</p>
        <div class="sa-scroll"><table class="sa-t">
            <thead><tr><th class="nm">Teacher</th><th>Time / وقت</th><th>Status / ڪهڙي حالت</th></tr></thead>
            <tbody>
            @forelse ($attempts as $a)
                <tr><td class="nm">{{ $a['name'] }}</td><td>{{ $a['at']->format('d M, h:i A') }}</td><td>{{ $a['what'] }}</td></tr>
            @empty
                <tr><td colspan="3" class="sa-none">ڪو ناهي.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection

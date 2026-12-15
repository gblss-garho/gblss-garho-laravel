@extends('layouts.portal')

@section('title', 'Relief Roster')

@section('content')
    <div class="page-title"><h1>Relief Roster</h1></div>
    <p class="sd sd-note">استاد غير حاضر هجي ته سندس پيريڊ ٻئي فري استاد کي ڏيو. فهرست ٽائيم ٽيبل مان پاڻ ٺهندي آهي.</p>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form class="card" method="GET" action="{{ route('admin.relief', [], false) }}">
        <input type="hidden" name="go" value="1">
        <label>Date <input type="date" name="date" value="{{ $date }}"></label>
        <p style="margin:6px 0 4px"><b>Absent teachers</b> <span class="sd">(غير حاضر استاد)</span></p>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
            @foreach ($teachers as $t)
                <label style="display:inline-flex;align-items:center;gap:5px;border:1px solid #cfd8cf;border-radius:999px;padding:3px 11px;font-size:13px;background:{{ in_array($t->id, $absent, true) ? '#fde8e6' : '#fff' }}">
                    <input type="checkbox" name="absent[]" value="{{ $t->id }}" @checked(in_array($t->id, $absent, true)) style="width:auto">
                    {{ $t->name }}@if (isset($reason[$t->id])) <small style="color:#a33">· {{ $reason[$t->id] === 'leave' ? 'Leave' : 'No check-in' }}</small>@endif
                </label>
            @endforeach
        </div>
        <button type="submit" style="margin-top:10px">Show / Update list</button>
    </form>

    <h2>{{ $dayName }}, {{ $dateLabel }}</h2>

    @if (! $hasTT)
        <p>هن ڏينهن تي ٽائيم ٽيبل ناهي (هفتو ۽ آچر موڪل).</p>
    @elseif (empty($needs))
        <p>{{ count($absent) ? 'چونڊيل استادن جا هن ڏينهن تي ڪي پيريڊ ناهن.' : 'ڪو به استاد غير حاضر نه چونڊيو ويو آهي.' }}</p>
    @else
        <form method="POST" action="{{ route('admin.relief.save', [], false) }}">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
                <tr style="text-align:left;border-bottom:2px solid #ddd"><th>Period</th><th>Class</th><th>Subject</th><th>Absent teacher</th><th>Relief teacher</th></tr>
                @foreach ($needs as $i => $n)
                    <tr style="border-bottom:1px solid #eee">
                        <td>{{ $n['period'] }}@if ($n['time'])<br><small style="color:#777">{{ $n['time'] }}</small>@endif
                            <input type="hidden" name="rows[{{ $i }}][period]" value="{{ $n['period'] }}"><input type="hidden" name="rows[{{ $i }}][class]" value="{{ $n['class'] }}"></td>
                        <td>{{ $n['class'] }}</td>
                        <td>{{ $n['subject'] }}</td>
                        <td>{{ $n['absent']?->name }}</td>
                        <td>
                            <select name="rows[{{ $i }}][relief]">
                                <option value="">— none —</option>
                                @foreach ($n['options'] as $o)
                                    <option value="{{ $o->id }}" @selected($n['chosen'] === $o->id)>{{ $o->name }}{{ $o->subject ? ' ('.$o->subject.')' : '' }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endforeach
            </table></div>
            <p style="margin-top:10px">
                <button type="submit">Save roster</button>
                @if ($savedAny)<a href="{{ route('admin.relief.print', ['date' => $date], false) }}" target="_blank" style="margin-left:12px">🖨 Print</a>@endif
            </p>
            <p class="sd sd-note">ڊراپ ڊائون ۾ رڳو اهي استاد ايندا جيڪي ان پيريڊ ۾ فري آهن. تجويز: ساڳيو مضمون پهرين، پوءِ جنهن جون هن مهيني گھٽ ريليف ڊيوٽيون آهن. پرنٽ لاءِ پهرين Save ڪريو.</p>
        </form>
    @endif

    @if (! empty($month))
        <h2>Relief duties — {{ $monthLabel }}</h2>
        <p class="sd sd-note">هن مهيني ۾ هر استاد جون ريليف ڊيوٽيون (Save ٿيل).</p>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
            @foreach ($month as $tid => $c)
                <span style="border:1px solid #cfd8cf;border-radius:999px;padding:3px 12px;font-size:13px;background:#f4f8f4">{{ $byId->get($tid)?->name ?? $tid }} <b>{{ $c }}</b></span>
            @endforeach
        </div>
    @endif
@endsection

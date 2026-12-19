@extends('layouts.portal')

@section('title', 'Office Register')

@section('content')
    @php $base = $isAdmin ? 'admin.register.index' : 'teacher.register.index'; @endphp
    <div class="page-title"><h1>Inward / Outward Register</h1></div>
    <p class="sd sd-note">اسڪول آفيس جو آيل ۽ روانو ٿيل خط/ڊاڪ جو رجسٽر.@if (! $isAdmin) رڳو ڏسڻ لاءِ؛ اندراج هيڊ ماستر ڪندو.@endif</p>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px">
        <a href="{{ route($base, [], false) }}" style="padding:5px 14px;border-radius:999px;border:1px solid #cfd8cf;{{ $f['dir'] === '' ? 'background:#0F5132;color:#fff' : '' }}">All <b>{{ $counts['in'] + $counts['out'] }}</b></a>
        <a href="{{ route($base, ['dir' => 'in'], false) }}" style="padding:5px 14px;border-radius:999px;border:1px solid #cfd8cf;{{ $f['dir'] === 'in' ? 'background:#0F5132;color:#fff' : '' }}">Inward <span class="sd">آيل</span> <b>{{ $counts['in'] }}</b></a>
        <a href="{{ route($base, ['dir' => 'out'], false) }}" style="padding:5px 14px;border-radius:999px;border:1px solid #cfd8cf;{{ $f['dir'] === 'out' ? 'background:#0F5132;color:#fff' : '' }}">Outward <span class="sd">روانو</span> <b>{{ $counts['out'] }}</b></a>
        <a href="{{ route($base, ['status' => 'Pending'], false) }}" style="padding:5px 14px;border-radius:999px;border:1px solid #e2c27a;background:#fff6dc">Pending <span class="sd">باقي</span> <b>{{ $counts['pending'] }}</b></a>
    </div>

    @if ($isAdmin)
        <details @if ($errors->any()) open @endif>
            <summary><b>＋ New entry</b> <span class="sd">(نئون اندراج)</span></summary>
            <form class="card" method="POST" action="{{ route('admin.register.store', [], false) }}">
                @csrf
                @include('register._form', ['dir' => $f['dir'] ?: 'in'])
                <button type="submit">Save</button>
            </form>
        </details>
    @endif

    <form class="card" method="GET" action="{{ route($base, [], false) }}" style="margin-top:10px">
        <input type="hidden" name="dir" value="{{ $f['dir'] }}">
        <label>Search <input type="text" name="q" value="{{ $f['q'] }}" placeholder="subject / from / letter no / IN-2026-001"></label>
        <label>From date <input type="date" name="from" value="{{ $f['from'] }}"></label>
        <label>To date <input type="date" name="to" value="{{ $f['to'] }}"></label>
        <label>Status <select name="status"><option value="">All</option><option value="Pending" @selected($f['status'] === 'Pending')>Pending</option><option value="Done" @selected($f['status'] === 'Done')>Done</option></select></label>
        <button type="submit">Filter</button>
        @if ($isAdmin)<a href="{{ route('admin.register.print', array_filter($f), false) }}" target="_blank" style="margin-left:10px">🖨 Print</a>@endif
    </form>

    @if ($items->isEmpty())
        <p>ڪو اندراج ناهي.</p>
    @else
        <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
            <tr style="text-align:left;border-bottom:2px solid #ddd"><th>Diary No</th><th>Date</th><th>Letter</th><th>From / To</th><th>Subject</th><th>Status</th>@if ($isAdmin)<th></th>@endif</tr>
            @foreach ($items as $i)
                <tr style="border-bottom:1px solid #eee;vertical-align:top">
                    <td style="white-space:nowrap"><b style="color:{{ $i->direction === 'in' ? '#1E4E8C' : '#9A2A5C' }}">{{ $i->diary_no }}</b><br><small style="color:#777">{{ $i->direction === 'in' ? 'Inward' : 'Outward' }}</small></td>
                    <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($i->entry_date)->format('d M Y') }}</td>
                    <td>{{ $i->letter_no }}@if ($i->letter_date)<br><small style="color:#777">{{ \Illuminate\Support\Carbon::parse($i->letter_date)->format('d M Y') }}</small>@endif</td>
                    <td>{{ $i->party }}@if ($i->mode)<br><small style="color:#777">{{ $i->mode }}</small>@endif</td>
                    <td>{{ $i->subject }}@if ($i->remarks)<br><small style="color:#777">{{ $i->remarks }}</small>@endif</td>
                    <td style="font-weight:700;color:{{ $i->status === 'Done' ? '#1b7a4d' : '#a87400' }}">{{ $i->status }}</td>
                    @if ($isAdmin)
                        <td style="white-space:nowrap">
                            <form method="POST" action="{{ route('admin.register.done', $i->id, false) }}" style="display:inline">@csrf @method('PATCH')<button type="submit" style="padding:2px 10px">{{ $i->status === 'Done' ? 'Reopen' : 'Done' }}</button></form>
                            <a href="{{ route('admin.register.edit', $i->id, false) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.register.destroy', $i->id, false) }}" style="display:inline" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button type="submit" style="padding:2px 10px">Delete</button></form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </table></div>
        @if ($items->count() >= 500)<p class="sd sd-note">پهرين 500 اندراج ڏيکاريا ويا آهن. فلٽر استعمال ڪريو.</p>@endif
    @endif
@endsection

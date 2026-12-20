@extends('layouts.portal')

@section('title', 'Data Extractor')

@section('content')
    @php $v = fn ($k, $d = '') => $q[$k] ?? $d; @endphp
    <div class="page-title"><h1>Data Extractor</h1></div>
    <p class="sd sd-note">فهرست چونڊيو، گهربل ڪالم چونڊيو، پوءِ ڏسو، Excel (CSV) ۾ ڊائونلوڊ ڪريو يا پرنٽ ڪريو.</p>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">
        @foreach ($sources as $k => [$en, $sd])
            <a href="{{ route('admin.extractor', ['src' => $k], false) }}" style="padding:6px 16px;border-radius:999px;border:1px solid #cfd8cf;{{ $src === $k ? 'background:#0F5132;color:#fff' : '' }}">{{ $en }} <span class="sd">{{ $sd }}</span></a>
        @endforeach
    </div>

    <form class="card" method="GET" action="{{ route('admin.extractor', [], false) }}" id="exForm">
        <input type="hidden" name="src" value="{{ $src }}">
        <input type="hidden" name="go" value="1">

        @if ($src === 'results')
            <label>Class <span class="sd">(ڪلاس)</span> <select name="class"><option value="">—</option>@foreach ($classes as $c)<option value="{{ $c }}" @selected($v('class') === $c)>{{ $c }}</option>@endforeach</select></label>
            <label>Academic year <span class="sd">(تعليمي سال)</span> <select name="year"><option value="">—</option>@foreach ($years as $y)<option value="{{ $y }}" @selected($v('year') === $y)>{{ $y }}</option>@endforeach</select></label>
            <label>Exam <span class="sd">(امتحان)</span> <select name="exam"><option value="">—</option>@foreach ($exams as $e)<option value="{{ $e }}" @selected($v('exam') === $e)>{{ $e }}</option>@endforeach</select></label>
        @elseif ($src === 'leaving')
            <label>Year <span class="sd">(سال)</span> <select name="year"><option value="">All</option>@foreach ($lcYears as $y)<option value="{{ $y }}" @selected($v('year') === $y)>{{ $y }}</option>@endforeach</select></label>
            <label>Passed class <span class="sd">(پاس ڪيل ڪلاس)</span> <select name="passed_class"><option value="">All</option>@foreach ($lcClasses as $c)<option value="{{ $c }}" @selected($v('passed_class') === $c)>{{ $c }}</option>@endforeach</select></label>
            <label>Issued from <input type="date" name="from" value="{{ $v('from') }}"></label>
            <label>Issued to <input type="date" name="to" value="{{ $v('to') }}"></label>
        @else
            <label>Issued from <input type="date" name="from" value="{{ $v('from') }}"></label>
            <label>Issued to <input type="date" name="to" value="{{ $v('to') }}"></label>
        @endif

        <p style="margin:10px 0 4px"><b>Columns</b> <span class="sd">(ڪالم)</span>
            <a href="#" onclick="document.querySelectorAll('#exForm .excol').forEach(c=>c.checked=true);return false">All</a> ·
            <a href="#" onclick="document.querySelectorAll('#exForm .excol').forEach(c=>c.checked=false);return false">None</a></p>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
            @foreach ($defs as $k => [$en, $sd])
                <label style="display:inline-flex;align-items:center;gap:5px;border:1px solid #cfd8cf;border-radius:999px;padding:3px 11px;font-size:13px">
                    <input type="checkbox" class="excol" name="cols[]" value="{{ $k }}" style="width:auto" @checked(in_array($k, $picked, true))> {{ $en }} <small class="sd">{{ $sd }}</small></label>
            @endforeach
        </div>

        <p style="margin-top:12px">
            <button type="submit">Preview</button>
            <button type="submit" formaction="{{ route('admin.extractor.csv', [], false) }}">⬇ Download Excel (CSV)</button>
            <button type="submit" formaction="{{ route('admin.extractor.print', [], false) }}" formtarget="_blank">🖨 Print</button>
        </p>
    </form>

    @if ($set)
        @if ($set['error'])
            <div class="err">{{ $set['error'] }}</div>
        @else
            <p><b>{{ $set['title'] }}</b> · {{ $set['note'] }}@if (count($set['rows']) > 60) · <span class="sd">پهرين 60 قطارون ڏيکاريل آهن؛ ڊائونلوڊ/پرنٽ ۾ سڀ ايندا.</span>@endif</p>
            @if (empty($set['rows']))
                <p>ڪو ڊيٽا نه مليو.</p>
            @else
                <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:13px">
                    <tr style="text-align:left;border-bottom:2px solid #ddd">@foreach ($set['headers'] as $h)<th style="padding:4px 6px;white-space:nowrap">{{ $h }}</th>@endforeach</tr>
                    @foreach (array_slice($set['rows'], 0, 60) as $row)
                        <tr style="border-bottom:1px solid #eee">@foreach ($row as $c)<td style="padding:4px 6px;white-space:nowrap">{{ $c }}</td>@endforeach</tr>
                    @endforeach
                </table></div>
            @endif
        @endif
    @endif
@endsection

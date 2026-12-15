@extends('layouts.portal')

@section('title', 'Leave Balance')

@section('content')
    <div class="page-title"><h1>Leave Balance</h1></div>
    <p class="sd sd-note">هر استاد جي سال جي موڪلن جو حساب: ڪل، استعمال ٿيل ۽ باقي. صرف منظور ٿيل موڪلون ڳڻيون وڃن ٿيون.</p>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif

    <form class="card" method="GET" action="{{ route('admin.leave-balance', [], false) }}">
        <label>Year <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" style="width:100px"></label>
        <button type="submit">Show</button>
    </form>

    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
        <tr style="text-align:left;border-bottom:2px solid #ddd">
            <th>Teacher</th>
            <th style="text-align:center">Casual Leave<br><small style="color:#777">{{ $types['Casual Leave'][0] }} · ڪوٽا {{ $quotas['Casual Leave'] }}</small></th>
            <th style="text-align:center">Remaining<br><small style="color:#777">باقي</small></th>
            <th>Optional leaves taken<br><small style="color:#777">ٻيون موڪلون (گهرجي مطابق)</small></th><th></th>
        </tr>
        @foreach ($teachers as $t)
            @php
                $u = $used[$t->id] ?? [];
                $cas = $u['Casual Leave'] ?? 0; $tot = $quotas['Casual Leave'] ?? 0; $left = $tot - $cas;
                $others = array_diff_key($u, ['Casual Leave' => 1]);
            @endphp
            <tr style="border-bottom:1px solid #eee">
                <td>{{ $t->name }}@if ($t->designation)<br><small style="color:#777">{{ $t->designation }}</small>@endif</td>
                <td style="text-align:center">{{ $cas }}</td>
                <td style="text-align:center;{{ $left < 0 ? 'background:#fde8e6;color:#c0392b;font-weight:700' : 'color:#1b7a4d;font-weight:700' }}">{{ $left }}</td>
                <td>@forelse ($others as $name => $n){{ str_replace(' Leave', '', $name) }} <b>{{ $n }}</b>@if (! $loop->last), @endif @empty <span style="color:#aaa">—</span> @endforelse</td>
                <td style="white-space:nowrap"><a href="{{ route('admin.leave-balance.show', ['id' => $t->id, 'year' => $year], false) }}" target="_blank">Statement</a></td>
            </tr>
        @endforeach
    </table></div>
    <p class="sd sd-note">صرف Casual Leave جو مقرر ڪوٽا آهي. ٻيون موڪلون گهرجي مطابق آهن (ڪو ڪوٽا ناهي) ۽ رڳو استعمال ٿيڻ تي هتي ڏيکاريون وڃن ٿيون. ڳاڙهو مطلب Casual ڪوٽا ختم.</p>

    <details style="margin-top:14px">
        <summary><b>Yearly quotas</b> <span class="sd">(سالياني ڪوٽا بدلايو)</span></summary>
        <p class="sd sd-note">0 مطلب ڪو مقرر ڪوٽا ناهي (گهرجي مطابق). ڪنهن موڪل لاءِ ڪوٽا مقرر ڪرڻو هجي ته انگ لکو.</p>
        <form class="card" method="POST" action="{{ route('admin.leave-balance.quotas', [], false) }}">
            @csrf
            @foreach (array_keys($types) as $i => $name)
                <label>{{ $name }} <small style="color:#777">{{ $types[$name][0] }}</small>
                    <input type="number" name="quota[{{ $i }}]" value="{{ $quotas[$name] }}" min="0" max="5000"></label>
            @endforeach
            <button type="submit">Save quotas</button>
        </form>
    </details>
@endsection

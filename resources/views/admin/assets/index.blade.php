@extends('layouts.portal')

@section('title', 'Asset Register')

@section('content')
    @php $cats = \App\Http\Controllers\AdminAssetController::CATS; $conds = \App\Http\Controllers\AdminAssetController::CONDS; @endphp
    <div class="page-title"><h1>Asset Register</h1></div>
    <p class="sd sd-note">اسڪول جي سامان جو رجسٽر: فرنيچر، ڪمپيوٽر، ڪتاب، راند جو سامان وغيره، تعداد، جڳهه ۽ حالت سان.</p>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @if ($summary->isNotEmpty())
        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px">
            @foreach ($summary as $cat => $s)
                <span style="border:1px solid #cfd8cf;border-radius:12px;padding:4px 12px;font-size:13px;background:#f4f8f4">{{ $cat }} <small class="sd">{{ $cats[$cat] ?? '' }}</small><br><b>{{ $s->n }}</b> items · <b>{{ $s->qty }}</b> qty</span>
            @endforeach
        </div>
    @endif

    <div class="card" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
        <form method="POST" action="{{ route('admin.assets.import-hto', [], false) }}" onsubmit="return confirm('Add the 23 items of the HTO list (12-10-2024) to the register? / HTO لسٽ (12-10-2024) جون 23 شيون رجسٽر ۾ داخل ڪجن؟')">@csrf
            <button type="submit">⬇ Import HTO list (12-10-2024)</button></form>
        <a href="{{ route('admin.assets.print', ['hto' => 1], false) }}" target="_blank">🖨 Print HTO format</a>
        <span class="sd sd-note" style="margin:0">هينڊنگ ٽيڪنگ اوور (HTO) جي لسٽ هڪ ڪلڪ ۾ رجسٽر ۾ شامل ڪريو يا ان فارميٽ ۾ پرنٽ ڪريو.</span>
    </div>

    <details @if ($errors->any()) open @endif>
        <summary><b>＋ Add item</b> <span class="sd">(نئون سامان درج ڪريو)</span></summary>
        <form class="card" method="POST" action="{{ route('admin.assets.store', [], false) }}">
            @csrf
            @include('admin.assets._form')
            <datalist id="assetLocs">@foreach ($locations as $l)<option value="{{ $l }}">@endforeach</datalist>
            <button type="submit">Save</button>
        </form>
    </details>

    <form class="card" method="GET" action="{{ route('admin.assets.index', [], false) }}" style="margin-top:10px">
        <label>Search <input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="name / room / AR-001"></label>
        <label>Category <select name="category"><option value="">All</option>@foreach ($cats as $k => $sd)<option value="{{ $k }}" @selected(($f['category'] ?? '') === $k)>{{ $k }}</option>@endforeach</select></label>
        <label>Location <select name="location"><option value="">All</option>@foreach ($locations as $l)<option value="{{ $l }}" @selected(($f['location'] ?? '') === $l)>{{ $l }}</option>@endforeach</select></label>
        <label>Condition <select name="condition"><option value="">All</option>@foreach ($conds as $k => $sd)<option value="{{ $k }}" @selected(($f['condition'] ?? '') === $k)>{{ $k }}</option>@endforeach</select></label>
        <button type="submit">Filter</button>
        <a href="{{ route('admin.assets.print', array_filter($f), false) }}" target="_blank" style="margin-left:10px">🖨 Print register</a>
    </form>

    @if ($items->isEmpty())
        <p>ڪو سامان درج ناهي.</p>
    @else
        <p class="sd sd-note">{{ $items->count() }} items · ڪل تعداد {{ $items->sum('quantity') }}</p>
        <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px">
            <tr style="text-align:left;border-bottom:2px solid #ddd"><th>No.</th><th>Item</th><th>Category</th><th>Qty</th><th>Location</th><th>Condition</th><th></th></tr>
            @foreach ($items as $i)
                @php $col = ['Good' => '#1b7a4d', 'Usable' => '#a87400', 'Needs repair' => '#d9731b', 'Condemned' => '#c0392b'][$i->condition] ?? '#555'; @endphp
                <tr style="border-bottom:1px solid #eee">
                    <td>{{ $i->reg_no }}</td>
                    <td>{{ $i->name }}@if ($i->remarks)<br><small style="color:#777">{{ $i->remarks }}</small>@endif</td>
                    <td>{{ $i->category }}</td><td><b>{{ $i->quantity }}</b></td><td>{{ $i->location }}</td>
                    <td style="color:{{ $col }};font-weight:700">{{ $i->condition }}</td>
                    <td style="white-space:nowrap">
                        <a href="{{ route('admin.assets.edit', $i->id, false) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.assets.destroy', $i->id, false) }}" style="display:inline" onsubmit="return confirm('Delete this item?')">@csrf @method('DELETE') <button type="submit" style="padding:2px 10px">Delete</button></form>
                    </td>
                </tr>
            @endforeach
        </table></div>
    @endif
@endsection

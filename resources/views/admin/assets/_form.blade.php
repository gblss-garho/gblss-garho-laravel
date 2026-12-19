@php $v = fn ($k, $d = '') => old($k, $a->$k ?? $d); @endphp
<label>Item name <span class="sd">(سامان جو نالو)</span> <input type="text" name="name" value="{{ $v('name') }}" required maxlength="120" placeholder="e.g. Student desk, Computer, Football"></label>
<label>Category <span class="sd">(قسم)</span>
    <select name="category">@foreach (\App\Http\Controllers\AdminAssetController::CATS as $k => $sd)<option value="{{ $k }}" @selected($v('category', 'Furniture') === $k)>{{ $k }} — {{ $sd }}</option>@endforeach</select></label>
<label>Quantity <span class="sd">(تعداد)</span> <input type="number" name="quantity" value="{{ $v('quantity', 1) }}" min="0" max="100000" required></label>
<label>Location <span class="sd">(جڳهه / ڪمرو)</span> <input type="text" name="location" value="{{ $v('location') }}" maxlength="80" placeholder="e.g. Room 3, Office, Store" list="assetLocs"></label>
<label>Condition <span class="sd">(حالت)</span>
    <select name="condition">@foreach (\App\Http\Controllers\AdminAssetController::CONDS as $k => $sd)<option value="{{ $k }}" @selected($v('condition', 'Good') === $k)>{{ $k }} — {{ $sd }}</option>@endforeach</select></label>
<label>Source <span class="sd">(ذريعو)</span>
    <select name="source"><option value="">—</option>@foreach (\App\Http\Controllers\AdminAssetController::SOURCES as $k => $sd)<option value="{{ $k }}" @selected($v('source') === $k)>{{ $k }} — {{ $sd }}</option>@endforeach</select></label>
<label>Date received <span class="sd">(ملڻ جي تاريخ)</span> <input type="date" name="acquired_on" value="{{ $v('acquired_on') ? substr($v('acquired_on'), 0, 10) : '' }}"></label>
<label>Amount (Rs.) <span class="sd">(رقم، اختياري)</span> <input type="number" name="amount" value="{{ $v('amount') }}" min="0"></label>
<label>Remarks <span class="sd">(ريمارڪس)</span> <input type="text" name="remarks" value="{{ $v('remarks') }}" maxlength="300"></label>

@php $v = fn ($k, $d = '') => old($k, $a->$k ?? $d); $modes = \App\Http\Controllers\OfficeRegisterController::MODES; @endphp
@if (! $a)
    <label>Type <span class="sd">(قسم)</span>
        <select name="direction"><option value="in" @selected($v('direction', $dir ?? 'in') === 'in')>Inward — آيل</option><option value="out" @selected($v('direction', $dir ?? 'in') === 'out')>Outward — روانو</option></select></label>
@endif
<label>Date <span class="sd">(تاريخ)</span> <input type="date" name="entry_date" value="{{ substr($v('entry_date', now()->toDateString()), 0, 10) }}" max="{{ now()->toDateString() }}" required></label>
<label>Letter No. <span class="sd">(خط نمبر)</span> <input type="text" name="letter_no" value="{{ $v('letter_no') }}" maxlength="60"></label>
<label>Letter date <span class="sd">(خط جي تاريخ)</span> <input type="date" name="letter_date" value="{{ $v('letter_date') ? substr($v('letter_date'), 0, 10) : '' }}"></label>
<label>From / To <span class="sd">(ڪنهن کان آيو / ڪنهن ڏانهن موڪليو)</span> <input type="text" name="party" value="{{ $v('party') }}" required maxlength="160" placeholder="e.g. ADEO Ketibandar, DEO Thatta"></label>
<label>Subject <span class="sd">(موضوع)</span> <input type="text" name="subject" value="{{ $v('subject') }}" required maxlength="240"></label>
<label>Mode <span class="sd">(ذريعو)</span>
    <select name="mode"><option value="">—</option>@foreach ($modes as $k => $sd)<option value="{{ $k }}" @selected($v('mode') === $k)>{{ $k }} — {{ $sd }}</option>@endforeach</select></label>
<label>Status <span class="sd">(حالت)</span>
    <select name="status"><option value="Pending" @selected($v('status', 'Pending') === 'Pending')>Pending — باقي</option><option value="Done" @selected($v('status') === 'Done')>Done — مڪمل</option></select></label>
<label>Remarks <span class="sd">(ريمارڪس)</span> <input type="text" name="remarks" value="{{ $v('remarks') }}" maxlength="300"></label>

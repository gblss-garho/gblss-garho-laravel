@php $w = is_array($g['words'] ?? null) ? implode(', ', $g['words']) : ($g['words'] ?? ''); @endphp
<label>Sawal ka unwan / hidayat (jaise "Fill in the blanks using the words in the box")</label>
<textarea name="heading" rows="2" dir="auto">{{ $g['heading'] ?? '' }}</textarea>
<label>Extra hidayat (optional)</label><input type="text" name="instruction" dir="auto" value="{{ $g['instruction'] ?? '' }}">
<label>Passage (parha hua matn, optional)</label><textarea name="passage" rows="3" dir="auto">{{ $g['passage'] ?? '' }}</textarea>
<label>Word box (comma se alag, optional)</label><input type="text" name="words" dir="auto" value="{{ $w }}">
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
    <div><label>Kitne hal karen (any N)</label><input type="text" name="attempt" value="{{ $g['attempt'] ?? '' }}" placeholder="khali = sab"></div>
    <div><label>Group ke marks</label><input type="text" name="marks" value="{{ ! empty($g['marks']) ? \App\Support\PaperLayout::fmt($g['marks']) : '' }}" placeholder="khali = jod"></div>
    <div><label>Khali numbered lines</label><input type="text" name="lines" value="{{ $g['lines'] ?? 0 }}"></div>
</div>
<label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="choice" value="1" @checked(! empty($g['choice'])) style="width:auto"> A / B (OR) ka intekhab: sawalon ke beech "OR" likhen</label>
<label>Section</label>
<select name="section" style="width:auto;padding:5px">@foreach(['objective' => 'Section A', 'short' => 'Section B', 'long' => 'Section C'] as $k => $l)<option value="{{ $k }}" @selected(($g['section'] ?? 'short') === $k)>{{ $l }}</option>@endforeach</select>

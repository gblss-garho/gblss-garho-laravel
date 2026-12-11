@php $w = is_array($g['words'] ?? null) ? implode(', ', $g['words']) : ($g['words'] ?? ''); @endphp
<label>سوال جو عنوان / هدايت (مثال "Fill in the blanks using the words in the box")</label>
<textarea name="heading" rows="2" dir="auto">{{ $g['heading'] ?? '' }}</textarea>
<label>اضافي هدايت (optional)</label><input type="text" name="instruction" dir="auto" value="{{ $g['instruction'] ?? '' }}">
<label>Passage (پڙهڻ وارو متن، optional)</label><textarea name="passage" rows="3" dir="auto">{{ $g['passage'] ?? '' }}</textarea>
<label>لفظن جو خانو (comma سان الڳ، optional)</label><input type="text" name="words" dir="auto" value="{{ $w }}">
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
    <div><label>ڪيترا حل ڪرڻا آهن (any N)</label><input type="text" name="attempt" value="{{ $g['attempt'] ?? '' }}" placeholder="خالي = سڀ"></div>
    <div><label>Group جون مارڪون</label><input type="text" name="marks" value="{{ ! empty($g['marks']) ? \App\Support\PaperLayout::fmt($g['marks']) : '' }}" placeholder="خالي = جوڙ"></div>
    <div><label>خالي نمبر واريون سٽون</label><input type="text" name="lines" value="{{ $g['lines'] ?? 0 }}"></div>
</div>
<label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="choice" value="1" @checked(! empty($g['choice'])) style="width:auto"> چونڊ A / B (OR): سوالن جي وچ ۾ "OR" لکيو</label>
<label>Section</label>
<select name="section" style="width:auto;padding:5px">@foreach(['objective' => 'Section A', 'short' => 'Section B', 'long' => 'Section C'] as $k => $l)<option value="{{ $k }}" @selected(($g['section'] ?? 'short') === $k)>{{ $l }}</option>@endforeach</select>

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <label for="class_name">CLASS</label>
    <select id="class_name" name="class_name" required>
        @foreach ($classes as $c)<option value="{{ $c }}" @selected(old('class_name', $s?->class_name) === $c)>{{ $c }}</option>@endforeach
    </select>
    <label for="subject">MAZMOON</label>
    <input id="subject" name="subject" list="subj" maxlength="60" required value="{{ old('subject', $s?->subject) }}">
    <datalist id="subj">@foreach ($subjects as $x)<option value="{{ $x }}">@endforeach</datalist>
    <label for="term">TERM</label>
    <select id="term" name="term" required>
        @foreach ($terms as $t)<option value="{{ $t }}" @selected(old('term', $s?->term) === $t)>{{ $t }}</option>@endforeach
    </select>
    <label for="content">SYLLABUS (har chapter / unit nayi line par)</label>
    <textarea id="content" name="content" rows="7" dir="auto" maxlength="6000" required>{{ old('content', $s?->content) }}</textarea>
    <div class="btn-row"><button type="submit">Save</button></div>
</form>

@extends('layouts.portal')

@section('title', 'Notice edit')

@section('content')
    <p><a href="{{ route('admin.content.index') }}">&larr; Notices &amp; Calendar</a></p>
    <h1>Notice edit</h1>
    @if ($errors->any())
        <ul style="color:red">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    <form method="POST" action="{{ route('admin.content.notice.update', $notice->id) }}">
        @csrf @method('PUT')
        <p><textarea name="text" rows="5" style="width:90%" required>{{ old('text', $notice->text) }}</textarea></p>
        <p>Type: <input name="type" list="ntypes" value="{{ old('type', $notice->type) }}">
            <datalist id="ntypes"><option value="info"><option value="urgent"><option value="holiday"></datalist></p>
        <p>Date: <input type="date" name="date" value="{{ old('date', substr($notice->date, 0, 10)) }}" required></p>
        <p>Khatam hone ki tareekh (khali = hamesha): <input type="date" name="expires_on" value="{{ old('expires_on', $notice->expires_on ? substr($notice->expires_on, 0, 10) : '') }}"></p>
        <p><label><input type="checkbox" name="pinned" value="1" @checked(old('pinned', $notice->pinned))> Pin (sab se upar)</label></p>
        <button type="submit">Save karein</button>
    </form>
@endsection

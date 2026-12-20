@extends('layouts.portal')

@section('title', 'Event edit')

@section('content')
    <p><a href="{{ route('admin.content.index') }}">&larr; Notices &amp; Calendar</a></p>
    <h1>Event edit</h1>
    @if ($errors->any())
        <ul style="color:red">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    <form method="POST" action="{{ route('admin.content.event.update', $event->id) }}">
        @csrf @method('PUT')
        <p>Name / نالو: <input name="title" value="{{ old('title', $event->title) }}" style="width:80%" required></p>
        <p>Date: <input type="date" name="date" value="{{ old('date', substr($event->date, 0, 10)) }}" required></p>
        <p>Type: <input name="type" list="etypes" value="{{ old('type', $event->type) }}">
            <datalist id="etypes"><option value="event"><option value="holiday"><option value="celebration"><option value="exam"></datalist></p>
        <button type="submit">محفوظ ڪريو</button>
    </form>
@endsection

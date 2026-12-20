@extends('layouts.portal')

@section('title', 'Provisional Students')

@section('content')
    <p><a href="{{ route('admin.students.index') }}">&larr; Students</a></p>
    <h1>Provisional Students</h1>
    <p class="sd sd-note">عارضي شاگرد (هڪ ئي وقت).</p>
    <p class="sd sd-note">جن شاگردن جا دستاويز پورا ناهن، انهن کي هتان گڏ شامل ڪريو. هر هڪ کي ترتيب سان ايندڙ seat نمبر ملندو.</p>

    @if ($errors->any())
        <ul style="color:red">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif

    <form method="GET" action="{{ route('admin.students.provisional') }}" style="margin:8px 0">
        Class <select name="class" onchange="this.form.submit()">@foreach (array_keys(\App\Services\SeatNumbers::BASE) as $c)<option value="{{ $c }}" @selected($class === $c)>{{ $c }}</option>@endforeach</select>
    </form>

    @if ($unseated > 0)
        <p style="color:#991B1B" class="sd"><b>{{ $unseated }}</b> موجوده شاگردن کي اڃا seat نمبر ناهي. پهريان Admit Cards ۾ "Seat No لڳايو" دٻايو، پوءِ هتي شامل ڪريو.</p>
    @else
        <p>Pehla seat number: <b>{{ $nextSeat }}</b></p>
    @endif

    <form method="POST" action="{{ route('admin.students.provisional.store') }}">
        @csrf
        <input type="hidden" name="class" value="{{ $class }}">
        <p>One student per line: <code>Name | Father's name</code> (father's name is optional) / هر سٽ ۾ هڪ شاگرد: <code>نالو | والد جو نالو</code> (والد جو نالو ضروري ناهي)<br>
            <textarea name="lines" rows="14" style="width:100%" placeholder="Rehan | M. Jumman&#10;Riaz&#10;Niaz">{{ old('lines') }}</textarea></p>
        <button type="submit" @disabled($unseated > 0)>Add / شامل ڪريو</button>
    </form>
@endsection

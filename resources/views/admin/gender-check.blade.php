@extends('layouts.portal')

@section('title', 'Gender Check')

@section('content')
    <h1>Gender Check</h1>
    @if (session('success'))<div class="ok">{{ session('success') }}</div>@endif
    <p class="sd sd-note">Boys / Girls ka hisab naam se khud lagaya jata hai. Agar kisi ka andaza ghalat ho ya naam samajh na aaye to yahan theek karen.</p>
    <form method="GET" action="{{ route('admin.gender', [], false) }}" style="margin:8px 0">
        <label>Class <select name="class" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c }}" @selected($c === $class)>{{ $c }}</option>@endforeach</select></label>
    </form>
    @if ($unknown)<p style="color:#B45309;font-weight:700">{{ $unknown }} bachchon ka naam pehchana nahi gaya, neeche peele rang mein hain.</p>@endif
    <form method="POST" action="{{ route('admin.gender.save', [], false) }}">
        @csrf <input type="hidden" name="class" value="{{ $class }}">
        <table style="width:100%;border-collapse:collapse;font-size:15px">
            <tr style="text-align:left"><th>GR</th><th>Naam</th><th>Walid</th><th>Gender</th></tr>
            @foreach ($students as $s)
                <tr style="border-top:1px solid #eee;{{ $s->gender ? '' : 'background:#FEF3C7' }}">
                    <td>{{ $s->gr_number }}</td><td>{{ $s->name }}</td><td>{{ $s->father_name }}</td>
                    <td><select name="gender[{{ $s->id }}]" style="padding:5px"><option value="">?</option><option value="M" @selected($s->gender === 'M')>Boy</option><option value="F" @selected($s->gender === 'F')>Girl</option></select></td>
                </tr>
            @endforeach
        </table>
        <p><button type="submit">Save karen</button></p>
    </form>
@endsection

@extends('layouts.portal')

@section('title', 'Mere Results')

@section('content')
    <h1>{{ $own ? 'Mere Results' : 'Subject-wise Results' }}</h1>

    <form method="GET" action="{{ route('results.mine') }}">
        <select name="exam_type" onchange="this.form.submit()">@foreach ($examTypes as $et)<option value="{{ $et }}" @selected($et === $examType)>{{ $et }}</option>@endforeach</select>
        <input name="academic_year" value="{{ $academicYear }}" size="10" onchange="this.form.submit()">
        <button type="submit">Dikhayen</button>
    </form>

    @if (! $own && auth()->user()->role === 'teacher')
        <p>Aap ke naam par koi subject assign nahi, is liye sab subjects dikhaye gaye hain. Admin se Timetable assignments mein apne subjects add karwayen.</p>
    @endif

    <p><a href="{{ route('results.subject', ['academic_year' => $academicYear, 'exam_type' => $examType]) }}"><b>🖨 {{ $own ? 'Mere sab subjects' : 'Sab subjects' }} ek sath print</b></a></p>

    <div style="overflow-x:auto">
        <table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
            <tr><th>Class</th><th>Subject</th><th>Marks</th><th></th></tr>
            @foreach ($list as $x)
                @php $q = ['class' => $x['class'], 'subject' => $x['subject'], 'academic_year' => $academicYear, 'exam_type' => $examType]; @endphp
                <tr>
                    <td>{{ $x['class'] }}</td>
                    <td>{{ $x['subject'] }}</td>
                    <td>{{ $x['done'] }} / {{ $x['of'] }}</td>
                    <td><a href="{{ route('results.index', $q) }}">Marks likhen</a> · <a href="{{ route('results.subject', $q) }}">Print</a></td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection

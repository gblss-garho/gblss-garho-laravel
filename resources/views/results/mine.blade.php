@extends('layouts.portal')

@section('title', 'My Results')

@section('content')
    <h1>{{ $own ? 'My Results' : 'Subject-wise Results' }}</h1>
    <p class="sd sd-note">{{ $own ? 'منهنجا نتيجا' : 'مضمون وار نتيجا' }}</p>

    <form method="GET" action="{{ route('results.mine') }}">
        <select name="exam_type" onchange="this.form.submit()">@foreach ($examTypes as $et)<option value="{{ $et }}" @selected($et === $examType)>{{ $et }}</option>@endforeach</select>
        <input name="academic_year" value="{{ $academicYear }}" size="10" onchange="this.form.submit()">
        <button type="submit">ڏيکاريو</button>
    </form>

    @if (! $own && auth()->user()->role === 'teacher')
        <p>توهان جي نالي ڪو مضمون مقرر ناهي، تنهن ڪري سڀ مضمون ڏيکاريا ويا آهن. پنهنجا مضمون Timetable assignments ۾ admin کان شامل ڪرايو.</p>
    @endif

    <p><a href="{{ route('results.subject', ['academic_year' => $academicYear, 'exam_type' => $examType]) }}"><b>🖨 {{ $own ? 'منهنجا سڀ مضمون' : 'سڀ مضمون' }} گڏ print ڪريو</b></a></p>

    <div style="overflow-x:auto">
        <table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
            <tr><th>ڪلاس</th><th>مضمون</th><th>مارڪون</th><th></th></tr>
            @foreach ($list as $x)
                @php $q = ['class' => $x['class'], 'subject' => $x['subject'], 'academic_year' => $academicYear, 'exam_type' => $examType]; @endphp
                <tr>
                    <td>{{ $x['class'] }}</td>
                    <td>{{ $x['subject'] }}</td>
                    <td>{{ $x['done'] }} / {{ $x['of'] }}</td>
                    <td><a href="{{ route('results.index', $q) }}">مارڪون لکو</a> · <a href="{{ route('results.subject', $q) }}">Print</a></td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection

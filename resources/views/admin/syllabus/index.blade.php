@extends('layouts.portal')

@section('title', 'Syllabus')

@section('content')
    <h1>Syllabus</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a> &middot; <a href="{{ route('admin.datesheets.index', [], false) }}">Date Sheets</a></p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="lk-card">
        <h3>Write Syllabus <span class="sd">/ سليبس لکو</span></h3>
        <p style="font-size:13px;color:#555">ساڳيو ڪلاس، مضمون ۽ ٽرم ٻيهر لکندا ته پراڻو سليبس بدلجي ويندو.</p>
        @include('admin.syllabus._form', ['s' => null, 'action' => route('admin.syllabus.store', [], false), 'method' => 'POST'])
    </div>

    <p>
        <a href="{{ route('admin.syllabus.index', [], false) }}" style="{{ $class === '' ? 'font-weight:bold' : '' }}">سڀ</a>
        @foreach ($classes as $c) &middot; <a href="{{ route('admin.syllabus.index', ['class' => $c], false) }}" style="{{ $class === $c ? 'font-weight:bold' : '' }}">{{ $c }}</a>@endforeach
    </p>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>Class</th><th>Subject / مضمون</th><th>Term</th><th>Syllabus</th><th></th></tr>
        @forelse ($items as $i)
            <tr>
                <td>{{ $i->class_name }}</td><td>{{ $i->subject }}</td><td>{{ $i->term }}</td>
                <td dir="auto" style="font-size:13px">{{ \Illuminate\Support\Str::limit($i->content, 90) }}</td>
                <td style="white-space:nowrap">
                    <a href="{{ route('admin.syllabus.edit', $i->id, false) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.syllabus.destroy', $i->id, false) }}" style="display:inline" onsubmit="return confirm('Ye syllabus hatayein?')">
                        @csrf @method('DELETE')<button type="submit" class="ghost">Hatayein</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">اڃا ڪو سليبس ناهي.</td></tr>
        @endforelse
    </table>
    </div>
@endsection

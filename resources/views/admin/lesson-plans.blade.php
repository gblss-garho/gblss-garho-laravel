@extends('layouts.portal')

@section('title', 'Lesson Plans')

@section('content')
    <div class="page-title"><h1>Teachers' Lesson Plans</h1></div>
    <p class="sd sd-note">استادن جا روزانا سبق جا منصوبا. هتان ڏسو ته ڪنهن ڪيترا منصوبا لکيا آهن.</p>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a></p>

    @if (! $ready)
        <p class="sd">Lesson Plan جو ڊيٽابيس اڃا تيار ناهي (سسٽم اپڊيٽ مڪمل ڪريو).</p>
    @else
    <h2>This month <span class="sd">/ هن مهيني</span></h2>
    <table border="1" cellpadding="6" style="border-collapse:collapse;min-width:260px">
        <tr><th>Teacher</th><th>Plans</th></tr>
        @forelse ($summary as $s)
        <tr><td>{{ $s->teacher_name }}</td><td>{{ $s->n }}</td></tr>
        @empty
        <tr><td colspan="2"><span class="sd">هن مهيني ۾ اڃا ڪو منصوبو ناهي.</span></td></tr>
        @endforelse
    </table>

    <h2>All plans <span class="sd">/ سڀ منصوبا</span></h2>
    <form method="GET" action="{{ route('admin.lessonplans.index', [], false) }}" style="margin-bottom:10px">
        <select name="teacher"><option value="">All teachers</option>
            @foreach ($teachers as $t)<option value="{{ $t }}" @selected(($f['teacher'] ?? '') === $t)>{{ $t }}</option>@endforeach
        </select>
        <input name="class_name" placeholder="Class" value="{{ $f['class_name'] ?? '' }}" style="width:80px">
        <input type="date" name="from" value="{{ $f['from'] ?? '' }}"> &ndash; <input type="date" name="to" value="{{ $f['to'] ?? '' }}">
        <button type="submit">Filter</button>
    </form>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
        <tr><th>Date</th><th>Teacher</th><th>Class</th><th>Subject</th><th>Topic</th><th></th></tr>
        @forelse ($items as $p)
        <tr>
            <td>{{ $p->plan_date->format('d-m-Y') }}</td>
            <td>{{ $p->teacher_name }}</td>
            <td>{{ $p->class_name }}</td>
            <td>{{ $p->subject }}</td>
            <td>{{ $p->topic }}</td>
            <td><a href="{{ route('admin.lessonplans.print', $p->id, false) }}" target="_blank">Print</a></td>
        </tr>
        @empty
        <tr><td colspan="6"><span class="sd">ڪو منصوبو ناهي مليو.</span></td></tr>
        @endforelse
    </table>
    @endif
@endsection

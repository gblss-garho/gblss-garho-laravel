@extends('layouts.portal')

@section('title', 'Date Sheets')

@section('content')
    <h1>Date Sheets</h1>
    <p><a href="{{ route('admin.dashboard', [], false) }}">&larr; Dashboard</a> &middot; <a href="{{ route('admin.syllabus.index', [], false) }}">Syllabus</a></p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="lk-card">
        <h3>New date sheet <span class="sd">/ نئين ڊيٽ شيٽ</span></h3>
        <form method="POST" action="{{ route('admin.datesheets.store', [], false) }}">
            @csrf
            <label for="title">NAAM (jaise: Annual Exam 2027)</label>
            <input id="title" name="title" maxlength="120" required value="{{ old('title') }}">
            <label for="notes">HIDAYAT (optional)</label>
            <textarea id="notes" name="notes" rows="2" dir="auto" maxlength="1000">{{ old('notes') }}</textarea>
            <div class="btn-row"><button type="submit">Banayein</button></div>
        </form>
    </div>

    <div style="overflow-x:auto">
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
        <tr><th>Name / نالو</th><th>Papers</th><th>Status</th><th></th></tr>
        @forelse ($sheets as $s)
            <tr>
                <td>{{ $s->title }}</td>
                <td>{{ $s->entries_count }}</td>
                <td>{{ $s->published ? '✅ Public' : 'Chhupi hui (draft)' }}</td>
                <td><a href="{{ route('admin.datesheets.show', $s->id, false) }}">Kholein</a></td>
            </tr>
        @empty
            <tr><td colspan="4">اڃا ڪا ڊيٽ شيٽ ناهي.</td></tr>
        @endforelse
    </table>
    </div>
@endsection

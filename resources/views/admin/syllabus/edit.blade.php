@extends('layouts.portal')

@section('title', 'Syllabus edit')

@section('content')
    <h1>Syllabus edit</h1>
    <p><a href="{{ route('admin.syllabus.index', ['class' => $s->class_name], false) }}">&larr; Back / واپس</a></p>
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    <div class="lk-card">
        @include('admin.syllabus._form', ['action' => route('admin.syllabus.update', $s->id, false), 'method' => 'PUT'])
    </div>
@endsection

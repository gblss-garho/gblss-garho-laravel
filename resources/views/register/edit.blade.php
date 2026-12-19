@extends('layouts.portal')

@section('title', 'Edit Register Entry')

@section('content')
    <div class="page-title"><h1>Edit {{ $a->diary_no }}</h1></div>
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form class="card" method="POST" action="{{ route('admin.register.update', $a->id, false) }}">
        @csrf @method('PUT')
        <input type="hidden" name="direction" value="{{ $a->direction }}">
        @include('register._form')
        <button type="submit">Save</button> <a href="{{ route('admin.register.index', ['dir' => $a->direction], false) }}">Cancel</a>
    </form>
@endsection

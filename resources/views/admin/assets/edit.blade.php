@extends('layouts.portal')

@section('title', 'Edit Asset')

@section('content')
    <div class="page-title"><h1>Edit {{ $a->reg_no }}</h1></div>
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form class="card" method="POST" action="{{ route('admin.assets.update', $a->id, false) }}">
        @csrf @method('PUT')
        @include('admin.assets._form')
        <button type="submit">Save</button> <a href="{{ route('admin.assets.index', [], false) }}">Cancel</a>
    </form>
@endsection

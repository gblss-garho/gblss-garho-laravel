@extends('layouts.portal')

@section('title', 'Dictionary (Admin)')

@section('content')
<div class="page-title" data-n="10"><h1>Dictionary</h1></div>
@if (session('success'))<p style="background:#dcfce7;border:1px solid #16a34a;padding:8px;border-radius:6px">{{ session('success') }}</p>@endif
@if ($errors->any())<p style="background:#fee2e2;border:1px solid #dc2626;padding:8px;border-radius:6px">{{ $errors->first() }}</p>@endif
<p><a href="{{ route('public.dictionary') }}">Public Dictionary page dekhen &rarr;</a></p>

<h3>Naya lafz</h3>
<form method="POST" action="{{ route('admin.dictionary.store') }}" style="display:grid;gap:6px;max-width:420px">
    @csrf
    <input name="en" placeholder="English" required>
    <input name="ur" placeholder="Urdu" dir="rtl">
    <input name="sd" placeholder="Sindhi" dir="rtl">
    <input name="cat" placeholder="Category (jaise Animals)" list="dc-cats">
    <button type="submit">Save</button>
</form>
<datalist id="dc-cats">@foreach ($cats as $c)<option value="{{ $c }}">@endforeach</datalist>

<details style="margin:14px 0"><summary><b>Bohat se words ek sath</b></summary>
    <form method="POST" action="{{ route('admin.dictionary.import') }}" style="margin-top:8px">
        @csrf
        <p style="font-size:13px">Har line mein ek lafz: <code>English | Urdu | Sindhi | Category</code> (Category zaroori nahi). Pehle se maujood English lafz update ho jata hai.</p>
        <textarea name="lines" rows="6" style="width:100%" placeholder="Pen | قلم | قلم | School"></textarea>
        <button type="submit">Import</button>
    </form>
</details>

<h3>Sab words</h3>
<form method="GET" style="margin:8px 0"><input type="search" name="q" value="{{ $q }}" placeholder="Search…" style="width:100%;max-width:420px"></form>
@foreach ($words as $w)
    <form method="POST" action="{{ route('admin.dictionary.update', $w->id) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:6px;border:1px solid #E3DCC7;border-radius:10px;padding:8px;margin:0 0 8px">
        @csrf @method('PUT')
        <input name="en" value="{{ $w->en }}" required>
        <input name="ur" value="{{ $w->ur }}" dir="rtl">
        <input name="sd" value="{{ $w->sd }}" dir="rtl">
        <input name="cat" value="{{ $w->cat }}" list="dc-cats">
        <span style="display:flex;gap:6px">
            <button type="submit">Save</button>
            <button type="submit" form="del-{{ $w->id }}" onclick="return confirm('Delete {{ addslashes($w->en) }}?')">Delete</button>
        </span>
    </form>
    <form id="del-{{ $w->id }}" method="POST" action="{{ route('admin.dictionary.destroy', $w->id) }}" style="display:none">@csrf @method('DELETE')</form>
@endforeach
{{ $words->links() }}
@endsection

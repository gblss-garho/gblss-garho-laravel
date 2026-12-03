@extends('layouts.portal')

@section('title', 'E-Library Manage')

@section('content')
    @include('pages._hero', ['pill' => 'E-Library — Manage (Staff)'])
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    <p class="sd sd-note">Yahan se story, poem, book, video aur song add / edit / delete karen. Public E-Library mein sirf dekhne ke liye hain. <a href="{{ route('public.elibrary', [], false) }}">E-Library dekhen</a></p>

            <div class="lk-card">
            <div class="lk-title">{{ $edit ? 'Edit Item' : 'Add Item' }}</div>
            <form method="POST" action="{{ route('elibrary.store', [], false) }}">
                @csrf
                @if ($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <label for="f_type">Type</label>
                <select id="f_type" name="type">
                    @foreach ($types as $key => [$label])<option value="{{ $key }}" @selected(old('type', $edit->type ?? $type ?? 'story') === $key)>{{ $label }}</option>@endforeach
                </select>
                <label for="f_title">Title</label>
                <input id="f_title" name="title" required maxlength="200" value="{{ old('title', $edit->title ?? '') }}">
                <label for="f_media">Video / Song / Book link (optional)</label>
                <input id="f_media" name="media_url" type="url" placeholder="https://" value="{{ old('media_url', $edit->media_url ?? '') }}">
                <label for="f_img">Image link (optional)</label>
                <input id="f_img" name="image_url" type="url" placeholder="https://" value="{{ old('image_url', $edit->image_url ?? '') }}">
                <label for="f_content">Text (story / poem)</label>
                <textarea id="f_content" name="content" rows="5" dir="auto">{{ old('content', $edit->content ?? '') }}</textarea>
                <div class="btn-row"><button type="submit">Save</button>
                    @if ($edit)<a class="btn ghost" href="{{ route('elibrary.manage', [], false) }}">Cancel</a>@endif</div>
            </form>
        </div>


    <h2>Sab items ({{ $items->count() }})</h2>
    @forelse ($items as $f)
        <div class="fb-item">
            <small>{{ $types[$f->type][1] }} {{ $types[$f->type][0] }}</small>
            <h3 dir="auto" style="margin:4px 0 8px">{{ $f->title }}</h3>
            <a href="{{ route('elibrary.manage', ['edit' => $f->id], false) }}">Edit</a>
            <form method="POST" action="{{ route('elibrary.destroy', $f->id, false) }}" style="display:inline" onsubmit="return confirm('Ye item delete karein?')">
                @csrf @method('DELETE')
                <button type="submit" class="ghost" style="padding:2px 10px;color:#8B2E2E;border-color:#8B2E2E">Delete</button>
            </form>
        </div>
    @empty
        <p class="sd sd-note">Abhi koi item nahi.</p>
    @endforelse
@endsection

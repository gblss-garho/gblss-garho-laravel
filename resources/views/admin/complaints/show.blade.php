@extends('layouts.portal')

@section('title', $c->code)

@section('content')
    <h1>{{ $c->kindLabel() }} {{ $c->code }}</h1>
    <p><a href="{{ route('admin.complaints.index', [], false) }}">&larr; Fehrist</a></p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="lk-card">
        <p><b>{{ $c->category }}</b> &middot; {{ $c->created_at->timezone('Asia/Karachi')->format('d M Y H:i') }}</p>
        <p dir="auto" style="background:#f6f4ec;padding:10px;border-radius:8px">{{ $c->message }}</p>
        <p>
            Naam: {{ $c->name ?: 'nahi diya' }} &middot;
            @if ($c->phone) Phone: <a href="tel:{{ preg_replace('/[^\d+]/', '', $c->phone) }}">{{ $c->phone }}</a>
            @else Phone: nahi diya (rabta nahi ho sakta, jawab sirf tracking code se dikhega) @endif
        </p>
    </div>

    <div class="lk-card">
        <form method="POST" action="{{ route('admin.complaints.update', $c->id, false) }}">
            @csrf @method('PUT')
            <label for="status">STATUS</label>
            <select id="status" name="status">
                @foreach (\App\Models\Complaint::STATUSES as $k => $label)<option value="{{ $k }}" @selected(old('status', $c->status) === $k)>{{ $label }}</option>@endforeach
            </select>
            <label for="reply">JAWAB (bhejne wale ko tracking page par dikhega)</label>
            <textarea id="reply" name="reply" rows="4" dir="auto" maxlength="1500">{{ old('reply', $c->reply) }}</textarea>
            <label for="internal_note">APNA NOTE (sirf admin ko dikhega)</label>
            <textarea id="internal_note" name="internal_note" rows="3" dir="auto" maxlength="1500">{{ old('internal_note', $c->internal_note) }}</textarea>
            <div class="btn-row"><button type="submit">Save</button></div>
        </form>
        <form method="POST" action="{{ route('admin.complaints.destroy', $c->id, false) }}" onsubmit="return confirm('Ye hamesha ke liye delete ho jayega. Pakka?')" style="margin-top:12px">
            @csrf @method('DELETE')
            <button type="submit" class="ghost" style="color:#8B2E2E;border-color:#8B2E2E">Delete</button>
        </form>
    </div>
@endsection

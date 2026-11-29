@extends('layouts.portal')

@section('title', 'Our Staff')

@section('content')
    <h1>Hamara Staff ({{ count($teachers) }})</h1>
    <p class="sd sd-note">اسان جا تجربيڪار استاد.</p>
    <div class="card" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap;">
  <a href="{{ route('papers.index') }}" class="btn" style="padding:10px 14px;background:#075C42;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;">Auto Paper Generator</a>
  <a href="{{ route('results.index') }}" class="btn" style="padding:10px 14px;background:#0f766e;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;">Results & Gazette</a>
  <a href="{{ route('results.gazette') }}" class="btn" style="padding:10px 14px;background:#334155;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;">Print Gazette</a>
</div>
<div class="grid">
        @foreach ($teachers as $t)
            <div class="card flex">
                @if (!empty($t->photo_url))
                    <img class="pic" src="{{ $t->photo_url }}" alt="{{ $t->name }}" loading="lazy">
                @else
                    <div class="pic">{{ mb_substr($t->name, 0, 1) }}</div>
                @endif
                <div>
                    <b>{{ $t->name }}</b><br>
                    @if (!empty($t->designation)){{ $t->designation }}<br>@endif
                    @if (!empty($t->subject))<small>Subject: {{ $t->subject }}</small><br>@endif
                    @if (!empty($t->qualification))<small>{{ $t->qualification }}</small><br>@endif
                    @if (!empty($t->intro_line))<small><i>{{ $t->intro_line }}</i></small>@endif
                </div>
            </div>
        @endforeach
    </div>
@endsection

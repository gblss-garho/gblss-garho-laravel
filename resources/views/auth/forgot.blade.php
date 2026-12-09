@extends('layouts.portal')

@section('title', 'Password bhool gaye')

@section('content')
    <div class="hero-lk">
        <h2>Password bhool gaye?</h2>
        <span class="pill">Teachers &amp; Admin</span>
    </div>

    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    <div class="lk-card">
        <p>پنهنجي لاگ اِن اي ميل لکو. ان تي <b>6 انگن وارو ڪوڊ</b> موڪليو ويندو، جيڪو 15 منٽ هلندو.</p>
        <form method="POST" action="{{ route('password.forgot.send', [], false) }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            <div class="btn-row"><button type="submit">Code bhejein</button></div>
        </form>
        <p style="margin-top:12px"><a href="{{ route('login', [], false) }}">&larr; Login par wapas</a></p>
    </div>
@endsection

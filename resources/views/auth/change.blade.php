@extends('layouts.portal')

@section('title', 'Password badlein')

@section('content')
    <div class="hero-lk">
        <h2>Password badlein</h2>
        <span class="pill">Teachers &amp; Admin</span>
    </div>

    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    <div class="lk-card">
        <form method="POST" action="{{ route('password.change.save', [], false) }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autofocus autocomplete="username">

            <label for="current_password">Maujooda password / PIN</label>
            <input id="current_password" type="password" name="current_password" required autocomplete="current-password">

            <label for="password">Naya password (kam az kam 8 harf)</label>
            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">

            <label for="password_confirmation">Naya password dobara</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">

            <div class="btn-row"><button type="submit">Password badlein</button></div>
        </form>
        <p style="margin-top:12px"><a href="{{ route('password.forgot', [], false) }}">Maujooda password yaad nahi?</a> &middot; <a href="{{ route('login', [], false) }}">Login</a></p>
    </div>
@endsection

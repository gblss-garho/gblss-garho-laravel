@extends('layouts.portal')

@section('title', 'New Password')

@section('content')
    <div class="hero-lk">
        <h2>Set New Password</h2>
        <p class="sd">نئون پاسورڊ لڳايو.</p>
        <span class="pill">ڪوڊ اي ميل تي موڪليو ويو</span>
    </div>

    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    <div class="lk-card">
        <form method="POST" action="{{ route('password.reset.save', [], false) }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">

            <label for="code">6 انگن وارو ڪوڊ</label>
            <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" autofocus>

            <label for="password">نئون پاسورڊ (گهٽ ۾ گهٽ 8 اکر)</label>
            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">

            <label for="password_confirmation">نئون پاسورڊ ٻيهر</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">

            <div class="btn-row"><button type="submit">Change Password</button></div>
        </form>
        <p style="margin-top:12px"><a href="{{ route('password.forgot', [], false) }}">ڪوڊ نه مليو؟ ٻيهر گهرايو</a> &middot; <a href="{{ route('login', [], false) }}">Login</a></p>
    </div>
@endsection

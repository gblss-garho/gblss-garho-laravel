@extends('layouts.portal')

@section('title', 'Password badlein')

@section('content')
    <h1>Password badlein</h1>
    <p><a href="{{ route(auth()->user()->role === 'admin' ? 'admin.dashboard' : 'teacher.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if ($errors->any())
        <div class="err">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    <div class="lk-card">
        <p>Login: <b>{{ auth()->user()->email }}</b></p>
        <form method="POST" action="{{ route('account.password.update', [], false) }}">
            @csrf @method('PUT')
            <label for="current_password">Maujooda password / PIN</label>
            <input id="current_password" type="password" name="current_password" required autocomplete="current-password">

            <label for="password">Naya password (kam az kam 8 harf)</label>
            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">

            <label for="password_confirmation">Naya password dobara</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">

            <div class="btn-row"><button type="submit">Password badlein</button></div>
        </form>
        <p style="font-size:13px;color:#555;margin-top:10px">Password aisa rakhein jo koi aur na jaanta ho. Kisi ke saath share na karein.</p>
    </div>
@endsection

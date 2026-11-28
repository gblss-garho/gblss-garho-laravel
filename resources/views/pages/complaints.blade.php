@extends('layouts.portal')

@section('title', 'Shikayat / Mashwara')

@section('content')
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">Shikayat &amp; Mashwara</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="lk-card">
        <div class="lk-title sd">پنهنجي شڪايت يا صلاح موڪليو</div>
        <p style="font-size:14px">Aap ki baat seedhi Head Master tak pahunchti hai. Bhejne par ek <b>tracking code</b> milega jis se aap baad mein dekh sakte hain ke kya hua.</p>
        <form method="POST" action="{{ route('public.complaints.store', [], false) }}">
            @csrf
            <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <label for="kind">KIYA BHEJNA HAI</label>
            <select id="kind" name="kind" required>
                @foreach ($kinds as $k => $label)<option value="{{ $k }}" @selected(old('kind', 'complaint') === $k)>{{ $label }}</option>@endforeach
            </select>
            <label for="category">MAUZOO</label>
            <select id="category" name="category" required>
                <option value="">Select one</option>
                @foreach ($categories as $c)<option value="{{ $c }}" @selected(old('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            <label for="message">AAP KI BAAT</label>
            <textarea id="message" name="message" rows="5" dir="auto" minlength="10" maxlength="2000" required placeholder="Tafseel se likhein (kam az kam 10 harf)">{{ old('message') }}</textarea>
            <label for="name">NAAM (OPTIONAL)</label>
            <input id="name" name="name" maxlength="80" value="{{ old('name') }}" placeholder="Chhor sakte hain">
            <label for="phone">PHONE (OPTIONAL)</label>
            <input id="phone" name="phone" maxlength="30" value="{{ old('phone') }}" placeholder="03XX-XXXXXXX">
            <p style="font-size:12px;color:#555">Naam aur phone dena zaroori nahi. Dene se school aap se rabta kar sakta hai.</p>
            <div class="btn-row"><button type="submit" class="gold">Bhejein</button></div>
        </form>
    </div>

    <div class="lk-card">
        <a class="btn ghost" href="{{ route('public.complaints.track', [], false) }}">🔎 Pehle se bheji hui baat ka status dekhein</a>
    </div>
@endsection

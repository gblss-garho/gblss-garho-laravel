@extends('layouts.portal')

@section('title', 'Complaints & Suggestions')

@section('content')
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">شڪايت ۽ صلاح</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <div class="lk-card">
        <div class="lk-title sd">پنهنجي شڪايت يا صلاح موڪليو</div>
        <p style="font-size:14px">توهان جي ڳالهه سڌو هيڊ ماستر تائين پهچي ٿي. موڪلڻ تي هڪ <b>ٽريڪنگ ڪوڊ</b> ملندو جنهن سان توهان پوءِ ڏسي سگهو ٿا ته ڇا ٿيو.</p>
        <form method="POST" action="{{ route('public.complaints.store', [], false) }}">
            @csrf
            <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <label for="kind">ڇا موڪلڻ چاهيو ٿا</label>
            <select id="kind" name="kind" required>
                @foreach ($kinds as $k => $label)<option value="{{ $k }}" @selected(old('kind', 'complaint') === $k)>{{ $label }}</option>@endforeach
            </select>
            <label for="category">موضوع</label>
            <select id="category" name="category" required>
                <option value="">چونڊيو</option>
                @foreach ($categories as $c)<option value="{{ $c }}" @selected(old('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            <label for="message">توهان جي ڳالهه</label>
            <textarea id="message" name="message" rows="5" dir="auto" minlength="10" maxlength="2000" required placeholder="تفصيل سان لکو (گهٽ ۾ گهٽ 10 اکر)">{{ old('message') }}</textarea>
            <label for="name">نالو (اختياري)</label>
            <input id="name" name="name" maxlength="80" value="{{ old('name') }}" placeholder="ڇڏي سگهو ٿا">
            <label for="phone">فون (اختياري)</label>
            <input id="phone" name="phone" maxlength="30" value="{{ old('phone') }}" placeholder="03XX-XXXXXXX">
            <p style="font-size:12px;color:#555">نالو ۽ فون ڏيڻ ضروري ناهي. ڏيڻ سان اسڪول توهان سان رابطو ڪري سگهي ٿو.</p>
            <div class="btn-row"><button type="submit" class="gold">موڪليو</button></div>
        </form>
    </div>

    <div class="lk-card">
        <a class="btn ghost" href="{{ route('public.complaints.track', [], false) }}">🔎 اڳ موڪليل ڳالهه جو اسٽيٽس ڏسو</a>
    </div>
@endsection

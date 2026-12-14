@extends('layouts.portal')

@section('title', 'Enroll Face')

@section('content')
    <h1>Face Registration</h1>
    <p class="sd sd-note">Time In/Out لاءِ پهريان اڄ جو پنهنجو چهرو enroll ڪريو.</p>

    @if (session('status'))<div class="at-ok">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="at-err">{{ $errors->first() }}</div>@endif

    @if ($isEnrolled)
        <p>توهان جو چهرو اڳ ۾ رجسٽر آهي. ٻيهر رجسٽر ڪرڻ سان پراڻو بدلجي ويندو.</p>
    @endif

    @include('teacher._face-scanner', [
        'action' => route('teacher.face.enroll.store', [], false),
        'btn' => 'اسڪين شروع ڪريو',
        'title' => 'چهرو رجسٽر',
        'sub' => 'هڪ ڀيرو رجسٽر ڪريو. اصلي انسان جي تصديق لاءِ هڪ ننڍو ڪم (پلڪ ڇنڀڻ يا مٿو ورائڻ) ٿيندو.',
        'challenges' => $challenges,
        'initialFail' => $errors->first(),
    ])

    <p style="text-align:center"><a href="{{ route('teacher.attendance.index', [], false) }}">&larr; Attendance par wapas</a></p>
@endsection

@extends('layouts.portal')

@section('title', 'Teacher Dashboard')

@section('content')
    @php
        $me = auth()->user();
        $t = \Illuminate\Support\Facades\DB::table('teachers')->where('user_id', $me->id)->first();
        $tm = $t ? \App\Models\Teacher::find($t->id) : null;
        $classes = $tm ? implode(', ', $tm->assigned_classes_list) : '';
        $sub = collect([$t->designation ?? null, $t->subject ?? null, $classes ? 'Class '.$classes : null])->filter()->implode(' · ');
    @endphp
    <div class="page-title" data-n="00"><h1>Dashboard</h1></div>
    <div class="wel">
        <div class="l">
            <div class="av">@if (!empty($t->photo_url))<img src="{{ $t->photo_url }}" alt="">@else<div>{{ mb_substr($me->name, 0, 1) }}</div>@endif</div>
            <div><h2>{{ $t->name ?? $me->name }}</h2>@if ($sub)<div class="sub">{{ $sub }}</div>@endif</div>
        </div>
        <div class="r"><b>{{ now()->format('l') }}</b><span>{{ now()->format('M j, Y') }}</span></div>
    </div>
    @php
        $myC = collect($tm?->assigned_classes_list ?? [])->map(fn ($c) => \App\Support\ExamClasses::from($c))->filter()->unique()->values()->all();
        $papers = \App\Models\DateSheet::upcoming($myC ?: null, 8);
    @endphp
    @if ($papers->isNotEmpty())
        <div class="pane">
            <div class="pane-h"><span class="ico">📝</span><div><b class="sd">ايندڙ پيپر</b><small>{{ $myC ? 'Class '.implode(', ', $myC) : 'سڀ ڪلاس' }}</small></div></div>
            <div class="pane-b">@include('pages._upcoming-papers', ['papers' => $papers, 'showClass' => count($myC) !== 1])</div>
        </div>
    @endif
    @php $vacNow = \App\Support\Vacation::current(); @endphp
    @if ($vacNow)
        <div class="att-card" style="padding:16px 18px;border-radius:16px;background:#FFF1E4;border:1px solid #F2C79B;color:#8a4b08;font-weight:700;margin:0 0 14px">
            <span class="sd">❄️ {{ $vacNow['message'] ?? 'سياري جي موڪلن جون مبارڪون!' }} اسڪول بند آهي، شاگردن ۽ استادن جي حاضري نه لڳندي.</span>
            @if (! empty($vacNow['reopen']))<small class="sd" style="display:block;font-weight:500;margin-top:4px">اسڪول کلڻ جي تاريخ: <span dir="ltr">{{ \Carbon\Carbon::parse($vacNow['reopen'])->format('d M Y') }}</span></small>@endif
        </div>
    @endif
    <p class="sd sd-note">پنهنجي ڪلاس جي حاضري، Homework ۽ موڪل جون درخواستون هتان سنڀاليو.</p>

    <div class="pane">
        <div class="pane-h"><span class="ico">⏱️</span><div><b>Time Clock</b><small>روزانو حاضري &middot; چهري جي تصديق</small></div></div>
        <div class="pane-b">
            <div class="tiles">
                <a class="tile" href="{{ route('teacher.attendance.index', [], false) }}"><b>Attendance</b><span>چهري سان Check In / Check Out</span></a>
                <a class="tile" href="{{ route('papers.index', [], false) }}"><b>Auto Paper</b><span>سوالن جي بئنڪ مان پيپر ٺاهيو ۽ پرنٽ ڪريو</span></a>
                <a class="tile" href="{{ route('results.gazette', [], false) }}"><b>Class Gazette</b><span>نتيجي جي شيٽ ۽ پرنٽ</span></a>
                <a class="tile" href="{{ route('teacher.daily-attendance', [], false) }}"><b>Daily Attendance</b><span>Present / Absent / Leave هٿ سان</span></a>
                <a class="tile" href="{{ route('teacher.face.enroll', [], false) }}"><b>Face Registration</b><span>پنهنجو چهرو رجسٽر ڪريو</span></a>
                <a class="tile" href="{{ route('results.index', [], false) }}"><b>Marks Entry</b><span>پنهنجي مضمون جا مارڪس لکو</span></a>
                <a class="tile" href="{{ route('results.mine', [], false) }}"><b>My Results</b><span>مضمون وار نتيجي جو پرنٽ</span></a>
                <a class="tile" href="{{ route('teacher.timetable', [], false) }}"><b>My Timetable</b><span>هفتي جا پيريڊ</span></a>
                <a class="tile" href="{{ route('teacher.register.index', [], false) }}"><b>Office Register</b><span>آيل ۽ روانو ڊاڪ (رڳو ڏسڻ لاءِ)</span></a>
                <a class="tile" href="{{ route('teacher.qr.scan', [], false) }}"><b>QR Attendance</b><span>QR ڪوڊ سان شاگردن جي حاضري</span></a>
            </div>
        </div>
    </div>
    <div class="pane">
        <div class="pane-h"><span class="ico">📋</span><div><b>Class Work</b><small>غير حاضر &middot; هوم ورڪ &middot; موڪل</small></div></div>
        <div class="pane-b">
            <div class="tiles">
                <a class="tile" href="{{ route('teacher.absentees', [], false) }}"><b>Absentees</b><span>غير حاضر شاگرد (WhatsApp)</span></a>
                <a class="tile" href="{{ route('teacher.bookbank.index', [], false) }}"><b>Book Bank</b><span>ڪتاب جاري، واپسي، رجسٽر</span></a>
                <a class="tile" href="{{ route('teacher.homework.index', [], false) }}"><b>Homework</b><span>روزاني ڊائري / هوم ورڪ</span></a>
                <a class="tile" href="{{ route('teacher.leave.index', [], false) }}"><b>Leave Request</b><span>پنهنجي موڪل لاءِ درخواست</span></a>
                <a class="tile" href="{{ route('teacher.class-attendance', [], false) }}"><b>Students Record</b><span>هفتيوار / مهينيوار، اسٽيٽس، سرچ</span></a>
            </div>
        </div>
    </div>
@endsection

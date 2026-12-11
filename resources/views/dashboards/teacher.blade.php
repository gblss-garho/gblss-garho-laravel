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
    <p class="sd sd-note">پنهنجي ڪلاس جي حاضري، Homework ۽ موڪل جون درخواستون هتان سنڀاليو.</p>

    <div class="pane">
        <div class="pane-h"><span class="ico">⏱️</span><div><b>Time Clock</b><small>Daily attendance &middot; face verified</small></div></div>
        <div class="pane-b">
            <div class="tiles">
                <a class="tile" href="{{ route('papers.index', [], false) }}"><b>Auto Paper</b><span>Question bank & print paper</span></a>
<a class="tile" href="{{ route('results.index', [], false) }}"><b>Marks Entry</b><span>پنهنجي مضمون جا مارڪس لکو</span></a>
<a class="tile" href="{{ route('results.mine', [], false) }}"><b>Mere Results</b><span>Subject-wise result print</span></a>
<a class="tile" href="{{ route('results.gazette', [], false) }}"><b>Class Gazette</b><span>Result sheet & print</span></a>
<a class="tile" href="{{ route('teacher.attendance.index', [], false) }}"><b>Attendance</b><span>Check In / Check Out (چهري سان)</span></a>
                <a class="tile" href="{{ route('teacher.face.enroll', [], false) }}"><b>چهرو رجسٽر ڪريو</b><span>پنهنجو چهرو رجسٽر ڪريو</span></a>
                <a class="tile" href="{{ route('teacher.timetable', [], false) }}"><b>منهنجو ٽائيم ٽيبل</b><span>هفتي جا پيريڊ</span></a>
                <a class="tile" href="{{ route('teacher.daily-attendance', [], false) }}"><b>Daily Attendance</b><span>Present / Absent / Leave هٿ سان</span></a>
                <a class="tile" href="{{ route('teacher.qr.scan', [], false) }}"><b>QR Attendance</b><span>شاگردن جي حاضري</span></a>
            </div>
        </div>
    </div>
    <div class="pane">
        <div class="pane-h"><span class="ico">📋</span><div><b>Class Work</b><small>Absentees &middot; homework &middot; leave</small></div></div>
        <div class="pane-b">
            <div class="tiles">
                <a class="tile" href="{{ route('teacher.bookbank.index', [], false) }}"><b>Book Bank</b><span>ڪتاب جاري، واپسي، رجسٽر</span></a>
                <a class="tile" href="{{ route('teacher.class-attendance', [], false) }}"><b>شاگردن جو رڪارڊ</b><span>هفتيوار / مهينيوار، اسٽيٽس، سرچ</span></a>
                <a class="tile" href="{{ route('teacher.absentees', [], false) }}"><b>Absentees</b><span>غير حاضر شاگرد (WhatsApp)</span></a>
                <a class="tile" href="{{ route('teacher.homework.index', [], false) }}"><b>Homework</b><span>Daily diary / homework</span></a>
                <a class="tile" href="{{ route('teacher.leave.index', [], false) }}"><b>موڪل جي درخواست</b><span>پنهنجي موڪل لاءِ درخواست</span></a>
            </div>
        </div>
    </div>
@endsection

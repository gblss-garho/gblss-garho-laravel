@extends('layouts.portal')

@section('title', 'Parents Corner')

@section('content')
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>{{ $schoolName ?? 'Government Boys Lower Secondary School Garho' }}</h2>
        <span class="pill">Parent's Corner &mdash; <span class="sd">GR نمبر ۽ تاريخ پيدائش سان ڏسو</span></span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    <div class="lk-card">
        <div class="lk-title sd">پنهنجي ٻار جي تفصيل ڏسو</div>
        <p>پنهنجي ٻار جو GR نمبر ۽ تاريخ ولادت لکي نتيجو ڏسو.</p>

        @if ($error)<div class="err"><p>{{ $error }}</p></div>@endif

        <form method="POST" action="{{ route('public.lookup.check') }}">
            @csrf
            <label for="gr_number">GR / Roll number <span class="sd">(GR نمبر داخل ڪريو)</span></label>
            <input id="gr_number" name="gr_number" value="{{ old('gr_number') }}" required inputmode="numeric" placeholder="GR number">

            <label for="dob">Date of birth <span class="sd">(رڪارڊ موجب)</span></label>
            <input id="dob" name="dob" type="date" value="{{ old('dob') }}" required>

            <div class="btn-row">
                <button type="submit">Search</button>
                <a class="btn ghost" href="{{ route('public.lookup', [], false) }}">Reset</a>
            </div>
        </form>
    </div>

    @if ($student)
        <link rel="stylesheet" href="{{ asset('css/parent-portal.css') }}">
        @if ($ok)<div class="pp-ok">{{ $ok }}</div>@endif
        <div class="lk-card pp-head">
            <div class="pp-name"><h2>{{ $student->name }}</h2><small>GR {{ $student->gr_number }} &middot; Class {{ $student->class }}{{ $student->section ? '-'.$student->section : '' }} &middot; پيءُ: {{ $student->father_name }}</small></div>
            <div class="pp-stats">
                <div><small>ATTENDANCE</small>
                    @if ($att['percent'] !== null)<b class="{{ $att['percent'] >= 85 ? 'g' : ($att['percent'] >= 70 ? 'y' : 'r') }}">{{ $att['percent'] }}%</b><em>{{ $att['present'] }} / {{ $att['days'] }} ڏينهن</em>
                    @else<b class="y">&mdash;</b><em>اڃا رڪارڊ ناهي</em>@endif
                </div>
                <div><small>OVERALL PROGRESS</small>
                    @if ($progress['percent'] !== null)<b class="{{ $progress['percent'] >= 60 ? 'g' : ($progress['percent'] >= 40 ? 'y' : 'r') }}">{{ $progress['percent'] }}%</b><em>{{ $progress['got'] }} / {{ $progress['max'] }} marks</em>
                    @else<b class="y">&mdash;</b><em>نتيجو اڃا جاري نه ٿيو</em>@endif
                </div>
            </div>
        </div>

        @include('pages._ai-tutor')

        @forelse ($exams as $exam => $rows)
            @php
                $rsMod = \App\Support\ResultSheet::class;
                $sc = $rows->filter(fn ($r) => $rsMod::isReal($r->subject) && $r->score !== null)->values();
                $got = (float) $sc->sum('score');
                $of = $sc->count() * 100;
                $pc = $of > 0 ? $got / $of * 100 : null;
                $best = $sc->count() > 1 ? $sc->sortByDesc('score')->first() : null;
                $weak = $sc->count() > 1 ? $sc->sortBy('score')->first() : null;
                $weakN = $sc->filter(fn ($r) => (float) $r->score < $rsMod::SUBJECT_PASS_PERCENT)->count();
                $passed = $pc !== null && $pc >= $rsMod::PASS_PERCENT;
                $remark = $pc === null ? null : ($pc >= 80 ? 'شاباش! تمام سٺي ڪارڪردگي آهي. ساڳي محنت جاري رکو.'
                    : ($pc >= 60 ? 'سٺي ڪارڪردگي آهي. ٿوري وڌيڪ محنت سان اڃا بهتر ٿي سگهي ٿي.'
                    : ($pc >= $rsMod::PASS_PERCENT ? 'ٻار پاس آهي، پر وڌيڪ محنت جي ضرورت آهي. روزانو پڙهائيءَ لاءِ وقت مقرر ڪريو.'
                    : 'نتيجو ڪمزور آهي. ڪلاس ٽيچر سان ملي ڪمزور مضمونن تي خاص ڌيان ڏيو.')));
                $shareText = ($schoolName ?? 'Government Boys Lower Secondary School Garho')."\n"
                    .'نالو: '.$student->name."\n"
                    .'ڪلاس: '.$student->class.($student->section ? '-'.$student->section : '')."\n"
                    .'امتحان: '.ucfirst($exam)."\n\n"
                    .$sc->map(fn ($r) => '• '.ucfirst($r->subject).': '.rtrim(rtrim(number_format((float) $r->score, 1, '.', ''), '0'), '.').' / 100')->implode("\n")
                    .($pc !== null ? "\n\n".'ڪل: '.rtrim(rtrim(number_format($got, 1, '.', ''), '0'), '.').' / '.$of.' ('.number_format($pc, 1).'%)'."\n".'نتيجو: '.($passed ? 'پاس' : 'فيل') : '')
                    ."\n\n".url('/');
            @endphp
            <div class="pane">
                <div class="pane-h"><span class="ico">🏆</span><div><b>{{ ucfirst($exam) }}</b><small>نتيجو</small></div></div>
                <div class="pane-b">
                <div class="scroll">
                    <table>
                        <tr><th>Subject</th><th>Marks</th></tr>
                        @foreach ($rows as $r)
                            <tr><td>{{ ucfirst($r->subject) }}</td><td>{{ $r->score }}</td></tr>
                        @endforeach
                        <tr><td><b>Total</b></td><td><b>{{ $rows->sum('score') }}</b></td></tr>
                    </table>
                </div>

                @if ($pc !== null)
                    <style>
                        .rs-box{margin-top:14px;border-top:1px dashed #cbd5d1;padding-top:12px}
                        .rs-box h4{margin:0 0 8px;font-size:14px}
                        .rs-row{display:flex;align-items:center;gap:8px;margin:5px 0;font-size:13px}
                        .rs-row .n{flex:0 0 38%;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
                        .rs-row .t{flex:1;height:10px;border-radius:6px;background:#e5e7eb;overflow:hidden}
                        .rs-row .t i{display:block;height:100%;border-radius:6px}
                        .rs-row .v{flex:0 0 34px;text-align:right;font-weight:700;font-variant-numeric:tabular-nums}
                        .rs-r{background:#b42318}.rs-y{background:#d99a00}.rs-g{background:#0a7a3d}
                        .rs-chips{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0}
                        .rs-chip{font-size:12px;padding:3px 9px;border-radius:12px;background:#eef3f0;color:#064e3b}
                        .rs-chip.w{background:#fdecea;color:#8a1c12}
                        .rs-sum{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:8px 0}
                        .rs-sum b.p{color:#0a7a3d}.rs-sum b.f{color:#b42318}
                        .rs-rem{background:#fff8e1;border-right:4px solid #d99a00;border-left:4px solid #d99a00;border-radius:6px;padding:8px 10px;font-size:13px;margin:8px 0}
                        .rs-note{font-size:11.5px;opacity:.75;margin:6px 0}
                        .rs-btns{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
                        .rs-btns button{padding:9px 14px;border:0;border-radius:8px;font-weight:600;cursor:pointer;color:#fff;background:#064e3b}
                        .rs-btns button.wa{background:#1fa855}
                    </style>
                    <div class="rs-box">
                        <h4 class="sd">مضمون وار ڪارڪردگي</h4>
                        @foreach ($sc as $r)
                            @php $sv = max(0, min(100, (float) $r->score)); @endphp
                            <div class="rs-row">
                                <span class="n">{{ ucfirst($r->subject) }}</span>
                                <span class="t"><i class="{{ $sv < $rsMod::SUBJECT_PASS_PERCENT ? 'rs-r' : ($sv < 60 ? 'rs-y' : 'rs-g') }}" style="width:{{ $sv }}%"></i></span>
                                <span class="v">{{ rtrim(rtrim(number_format($sv, 1, '.', ''), '0'), '.') }}</span>
                            </div>
                        @endforeach

                        @if ($best && $weak)
                            <div class="rs-chips">
                                <span class="rs-chip sd">⭐ بهترين: {{ ucfirst($best->subject) }} ({{ rtrim(rtrim(number_format((float) $best->score, 1, '.', ''), '0'), '.') }})</span>
                                <span class="rs-chip w sd">🎯 ڌيان: {{ ucfirst($weak->subject) }} ({{ rtrim(rtrim(number_format((float) $weak->score, 1, '.', ''), '0'), '.') }})</span>
                            </div>
                        @endif

                        <div class="rs-sum">
                            <span>{{ rtrim(rtrim(number_format($got, 1, '.', ''), '0'), '.') }} / {{ $of }}</span>
                            <span><b>{{ number_format($pc, 1) }}%</b></span>
                            <span class="sd"><b class="{{ $passed ? 'p' : 'f' }}">{{ $passed ? 'پاس' : 'فيل' }}</b></span>
                        </div>

                        <div class="rs-rem sd">{{ $remark }}@if ($weakN > 0) <br>ڪمزور مضمون (25٪ کان گهٽ): {{ $weakN }}@endif</div>
                        <p class="rs-note sd">پاس جو اصول: هر مضمون ۾ گهٽ ۾ گهٽ 25٪، ۽ ڪل 33٪.</p>

                        <div class="rs-btns">
                            <button type="button" class="rs-copy sd" data-text="{{ $shareText }}">📋 نتيجو ڪاپي ڪريو</button>
                            <button type="button" class="rs-wa wa sd" data-text="{{ $shareText }}">📲 WhatsApp تي موڪليو</button>
                        </div>
                    </div>
                @endif
                </div>
            </div>
        @empty
            <div class="card"><p class="sd">نتيجو اڃا شايع نه ٿيو آهي</p></div>
        @endforelse

        <script>
            (function () {
                function copy(t, done) {
                    function fallback() {
                        var a = document.createElement('textarea');
                        a.value = t; a.style.position = 'fixed'; a.style.opacity = '0';
                        document.body.appendChild(a); a.select();
                        try { document.execCommand('copy'); done(); } catch (e) {}
                        document.body.removeChild(a);
                    }
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(t).then(done, fallback);
                    } else { fallback(); }
                }
                [].forEach.call(document.querySelectorAll('.rs-copy'), function (b) {
                    b.addEventListener('click', function () {
                        var old = b.textContent;
                        copy(b.getAttribute('data-text'), function () {
                            b.textContent = '✓ ڪاپي ٿي ويو';
                            setTimeout(function () { b.textContent = old; }, 1800);
                        });
                    });
                });
                [].forEach.call(document.querySelectorAll('.rs-wa'), function (b) {
                    b.addEventListener('click', function () {
                        window.open('https://wa.me/?text=' + encodeURIComponent(b.getAttribute('data-text')), '_blank', 'noopener');
                    });
                });
            })();
        </script>

        @php
            $todayHw = $homework->filter(fn ($h) => $h->date->isToday());
            $subjects = $homework->pluck('subject')->filter()->map(fn ($x) => ucfirst($x))->unique()->sort()->values();
        @endphp
        <div class="pane">
            <div class="pane-h"><span class="ico">📚</span><div><b>Homework</b><small>اڄ جو هوم ورڪ</small></div></div>
            <div class="pane-b">
            <small>Class {{ $student->class }}</small>
            @forelse ($todayHw as $h)
                <div class="pp-hw"><span class="tag">{{ ucfirst($h->subject) }}</span><p>{!! nl2br(e($h->text)) !!}</p>
                    @if ($h->attachment_path)<a href="{{ asset('storage/' . $h->attachment_path) }}" target="_blank">{{ $h->attachment_name ?: 'File' }}</a>@endif<small>&mdash; {{ $h->teacher_name }}</small></div>
            @empty
                <div class="pp-empty sd">اڄ لاءِ هن ڪلاس جو ڪو Homework/Diary داخل نه ٿيو آهي.</div>
            @endforelse

            <h4 style="margin:18px 0 8px">Previous Homework <span class="sd">&mdash; پويون Homework</span></h4>
            <div class="pp-filters">
                <label>Subject<select id="hwSub"><option value="">All Subjects</option>@foreach ($subjects as $sb)<option>{{ $sb }}</option>@endforeach</select></label>
                <label>Range<select id="hwRange"><option value="0">All Time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 3 months</option></select></label>
            </div>
            <div id="hwList">
                @foreach ($homework->reject(fn ($h) => $h->date->isToday()) as $h)
                    <div class="pp-hw" data-sub="{{ ucfirst($h->subject) }}" data-age="{{ $h->date->diffInDays(now()->startOfDay()) }}">
                        <span class="tag">{{ ucfirst($h->subject) }}</span> <small>{{ $h->date->format('d M Y') }}</small>
                        <p>{!! nl2br(e($h->text)) !!}</p>
                        @if ($h->attachment_path)<a href="{{ asset('storage/' . $h->attachment_path) }}" target="_blank">{{ $h->attachment_name ?: 'File' }}</a>@endif
                        <small>&mdash; {{ $h->teacher_name }}</small>
                    </div>
                @endforeach
                <div class="pp-empty" id="hwNone" hidden>هن فلٽر مطابق ڪو هوم ورڪ ناهي.</div>
            </div>
            </div>
        </div>
        <script>
            (function () {
                var sub = document.getElementById('hwSub'), rng = document.getElementById('hwRange'), none = document.getElementById('hwNone');
                function run() {
                    var shown = 0, days = +rng.value;
                    [].forEach.call(document.querySelectorAll('#hwList .pp-hw'), function (el) {
                        var ok = (!sub.value || el.dataset.sub === sub.value) && (!days || +el.dataset.age <= days);
                        el.hidden = !ok; if (ok) shown++;
                    });
                    none.hidden = shown > 0;
                }
                sub.onchange = rng.onchange = run; run();
            })();
        </script>

        <div class="pane">
            <div class="pane-h"><span class="ico">✉️</span><div><b>Leave Application</b><small>موڪل جي درخواست</small></div></div>
            <div class="pane-b">
            @if ($leaveError)<div class="err"><p>{{ $leaveError }}</p></div>@endif
            <form method="POST" action="{{ route('public.lookup.leave', [], false) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="gr_number" value="{{ $student->gr_number }}"><input type="hidden" name="dob" value="{{ $dob }}">
                <div class="pp-two">
                    <label>Date<input type="date" name="leave_date" value="{{ old('leave_date', now()->toDateString()) }}" required></label>
                    <label>Purpose<select name="purpose">@foreach (\App\Http\Controllers\PublicLeaveController::PURPOSES as $pu)<option>{{ $pu }}</option>@endforeach</select></label>
                </div>
                <label>Reason <span class="sd">(ڪلاس ٽيچر لاءِ درخواست)</span><textarea name="reason" rows="3" maxlength="1000" required>{{ old('reason') }}</textarea></label>
                <label>Attach application / media (optional, image or PDF, up to 5MB)<input type="file" name="attachment" accept="image/jpeg,image/png,application/pdf"></label>
                <div class="btn-row"><button type="submit">Submit Application</button></div>
            </form>
            @if ($leaves->isNotEmpty())
                <h4 style="margin:18px 0 6px">پويون درخواستون</h4>
                @foreach ($leaves as $lv)
                    <div class="pp-lv"><b>{{ substr($lv->leave_date, 0, 10) }}</b> &middot; {{ $lv->purpose }} <span class="st {{ $lv->status }}">{{ ucfirst($lv->status) }}</span></div>
                @endforeach
            @endif
            </div>
        </div>

        @php
            $p = (int) ($attMonth['P'] ?? 0); $a = (int) ($attMonth['A'] ?? 0); $l = (int) ($attMonth['L'] ?? 0);
            $tot = $p + $a + $l;
        @endphp
        <div class="pane">
            <div class="pane-h"><span class="ico">🗓️</span><div><b>Monthly Attendance</b><small>هن مهيني جي حاضري ({{ now()->format('F Y') }})</small></div></div>
            <div class="pane-b">
            @if ($tot > 0)
                <p>Present: {{ $p }} | Absent: {{ $a }} | Leave: {{ $l }} | سيڪڙو: {{ round((($p + $l) / $tot) * 100) }}%</p>
            @else
                <p class="sd">هن دوري لاءِ ڪو رڪارڊ نه مليو.</p>
            @endif
            </div>
        </div>

        <div class="pane">
            <div class="pane-h"><span class="ico">📝</span><div><b>Upcoming Papers</b><small>ڪلاس {{ $student->class }}</small></div></div>
            <div class="pane-b">
            @if (($papers ?? collect())->isNotEmpty())
                @include('pages._upcoming-papers', ['papers' => $papers, 'showClass' => false])
            @else
                <p>اڃا هن ڪلاس جو ڪو پيپر جاري نه ٿيو آهي. <a href="{{ route('public.datesheet', [], false) }}">ڊيٽ شيٽ ڏسو</a></p>
            @endif
            </div>
        </div>

        <div class="pane">
            <div class="pane-h"><span class="ico">📢</span><div><b>Latest Notices</b><small>تازا نوٽيس</small></div></div>
            <div class="pane-b">
            @forelse ($notices as $n)
                <p><b>{{ substr($n->date, 0, 10) }}</b> &mdash; {{ $n->text }}</p>
            @empty
                <p>ڪو نوٽيس ناهي.</p>
            @endforelse
            </div>
        </div>

        <div class="pane">
            <div class="pane-h"><span class="ico">🎉</span><div><b>Upcoming Events</b><small>ايندڙ ايونٽس</small></div></div>
            <div class="pane-b">
            @forelse ($events as $e)
                <p><b>{{ substr($e->date, 0, 10) }}</b> &mdash; {{ $e->title }}</p>
            @empty
                <p>ڪو ايونٽ ناهي.</p>
            @endforelse
            </div>
        </div>
    @endif
@endsection

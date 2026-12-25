@extends('layouts.portal')

@section('title', 'Lesson Plans')

@section('content')
    @php
        $editing = ! empty($plan);
        $v = fn ($k, $d = '') => old($k, $editing ? ($plan->{$k} ?? $d) : $d);
        $taStyle = 'width:100%;max-width:640px;';
    @endphp
    <div class="page-title"><h1>Daily Lesson Plan</h1></div>
    <p class="sd sd-note">پنهنجي روزاني سبق جو منصوبو (Lesson Plan) لکو. Template ڀري پوءِ پنهنجي مطابق تبديل ڪريو، محفوظ ڪريو ۽ پرنٽ ڪريو.</p>
    <p><a href="{{ route('teacher.dashboard', [], false) }}">&larr; Dashboard</a></p>
    @if (session('ok'))<p style="color:green">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p style="color:red">{{ $errors->first() }}</p>@endif

    @if (! $ready)
        <p class="sd">Lesson Plan جو ڊيٽابيس اڃا تيار ناهي. ايڊمن کان چيو ته سسٽم اپڊيٽ مڪمل ڪري.</p>
    @elseif (count($classes) === 0)
        <p class="sd">توهان جي ٽيچر رڪارڊ ۾ اڃا ڪا ڪلاس مقرر ناهي ٿيل. ايڊمن کان پنهنجي پروفائل ۾ 'Assigned Class' سيٽ ڪرايو.</p>
    @else
    <form method="POST" id="lpForm" action="{{ $editing ? route('teacher.lessonplans.update', $plan->id, false) : route('teacher.lessonplans.store', [], false) }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2>{{ $editing ? 'Edit lesson plan' : 'New lesson plan' }}</h2>
        <p>
            <select name="class_name" id="lpClass" required>
                @foreach ($classes as $c)<option value="{{ $c }}" @selected($v('class_name') === (string) $c)>Class {{ $c }}</option>@endforeach
            </select>
            <input name="subject" id="lpSubject" list="lpSubjects" placeholder="Subject" value="{{ $v('subject') }}" required autocomplete="off">
            <datalist id="lpSubjects"></datalist>
            <input type="date" name="plan_date" value="{{ $editing ? $plan->plan_date->toDateString() : old('plan_date', now()->toDateString()) }}" required>
            <input name="duration" placeholder="Duration" value="{{ $v('duration', '40 minutes') }}" style="width:120px">
        </p>
        <p><input name="topic" id="lpTopic" placeholder="Topic / Chapter (مثال: Chapter 3 - Fractions)" value="{{ $v('topic') }}" required style="{{ $taStyle }}"></p>
        <p><button type="button" id="lpTpl">📋 Template ڀريو</button> <span class="sd" style="font-size:13px">Subject ۽ Topic لکي پوءِ دٻايو؛ پوءِ سڀ ڪجهه تبديل ڪري سگهو ٿا.</span></p>

        @foreach ([
            'slos' => 'Student Learning Outcomes (SLOs)',
            'materials' => 'Materials / Resources',
            'introduction' => 'Introduction / Warm-up',
            'activities' => 'Development / Activities',
            'assessment' => 'Assessment',
            'homework' => 'Homework',
            'reflection' => 'Reflection (after the lesson, optional)',
        ] as $k => $label)
            <p><label><b>{{ $label }}</b><br><textarea name="{{ $k }}" id="lp_{{ $k }}" rows="{{ in_array($k, ['activities', 'slos']) ? 6 : 3 }}" style="{{ $taStyle }}">{{ $v($k) }}</textarea></label></p>
        @endforeach

        <p><button type="submit">{{ $editing ? 'Update / تبديلي محفوظ ڪريو' : 'Save / محفوظ ڪريو' }}</button>
            @if ($editing) <a href="{{ route('teacher.lessonplans.index', [], false) }}">Cancel</a> @endif</p>
    </form>
    <script>
    (function () {
        var tpl = @json($templates), map = @json($subjectMap), fields = ['slos','materials','introduction','activities','assessment','homework'];
        var cls = document.getElementById('lpClass'), sub = document.getElementById('lpSubject'), dl = document.getElementById('lpSubjects'), topic = document.getElementById('lpTopic');
        function refill() {
            var list = (map[cls.value] || []).slice();
            ['English','Sindhi','Urdu','Mathematics','Science','Islamiyat','Social Studies','Computer','Drawing'].forEach(function (s) { if (list.indexOf(s) < 0) { list.push(s); } });
            dl.innerHTML = '';
            list.forEach(function (s) { var o = document.createElement('option'); o.value = s; dl.appendChild(o); });
        }
        cls.addEventListener('change', refill); refill();
        function pick(subject) {
            var s = (subject || '').toLowerCase(), best = 'default';
            Object.keys(tpl).forEach(function (k) {
                (tpl[k].match || []).forEach(function (m) {
                    var hit = m.length > 3 ? s.indexOf(m) >= 0 : new RegExp('(^|[^a-z])' + m + '($|[^a-z])').test(s);
                    if (hit) { best = k; }
                });
            });
            return tpl[best];
        }
        document.getElementById('lpTpl').addEventListener('click', function () {
            var t = pick(sub.value), name = (topic.value || '').trim() || 'the topic';
            var has = fields.some(function (f) { return document.getElementById('lp_' + f).value.trim() !== ''; });
            if (has && !confirm('موجوده لکيل ختم ڪري Template ڀريان؟')) { return; }
            fields.forEach(function (f) { document.getElementById('lp_' + f).value = (t[f] || '').split('{topic}').join(name); });
        });
    })();
    </script>
    @endif

    @if ($ready && ! $editing)
    <h2>My lesson plans <span class="sd">/ منهنجا منصوبا</span></h2>
    <table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
        <tr><th>Date</th><th>Class</th><th>Subject</th><th>Topic</th><th></th></tr>
        @forelse ($items as $p)
        <tr>
            <td>{{ $p->plan_date->format('d-m-Y') }}</td>
            <td>{{ $p->class_name }}</td>
            <td>{{ $p->subject }}</td>
            <td>{{ $p->topic }}</td>
            <td style="white-space:nowrap">
                <a href="{{ route('teacher.lessonplans.print', $p->id, false) }}" target="_blank">Print</a> |
                <a href="{{ route('teacher.lessonplans.edit', $p->id, false) }}">Edit</a>
                <form method="POST" action="{{ route('teacher.lessonplans.destroy', $p->id, false) }}" style="display:inline" onsubmit="return confirm('هي منصوبو ڊليٽ ڪرڻو آهي؟')">
                    @csrf @method('DELETE')
                    <button type="submit">Delete</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="5"><span class="sd">اڃا ڪو Lesson Plan محفوظ نه ڪيو ويو آهي.</span></td></tr>
        @endforelse
    </table>
    @endif
@endsection

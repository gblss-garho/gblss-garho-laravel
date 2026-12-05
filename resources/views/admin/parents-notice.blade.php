@extends('layouts.portal')

@section('content')
    <p><a href="{{ route('admin.students.index') }}">&larr; Students</a></p>
    <div class="page-title" data-n="02"><h1>Parents ko Notice</h1></div>

    <form method="GET" style="margin:8px 0">
        <select name="class" onchange="this.form.submit()">
            <option value="">Sab classes</option>
            @foreach ($classes as $c)<option value="{{ $c }}" @selected($selected === $c)>Class {{ $c }}</option>@endforeach
        </select>
    </form>

    <p><b>Paigham</b> (yahin badal saktay hain):</p>
    <textarea id="msg" dir="rtl" rows="6" style="width:100%;font-size:17px;line-height:1.7">{{ $message }}</textarea>
    <p>
        <button type="button" id="copy">Paigham copy karen</button>
        <small>Har number ke saamne wala button dabayen: WhatsApp (ya SMS) khulega aur paigham likha hua hoga, bas "Send" dabana hai. Bhejne ke baad number par &#10003; lag jata hai.</small>
    </p>

    <p><b>{{ count($rows) }}</b> numbers par bhejna hai
        ({{ $total }} active students; {{ $noNumber }} ka number nahi hai@if (count($bad)), {{ count($bad) }} ka number theek nahi@endif).
        <button type="button" id="reset" class="ghost">&#10003; nishan saaf karen</button></p>

    <table class="data" style="width:100%">
        <tr><th>#</th><th>Class</th><th>Student(s)</th><th>Number</th><th></th></tr>
        @foreach ($rows as $i => $r)
            <tr data-p="{{ $r['phone'] }}">
                <td>{{ $i + 1 }}</td>
                <td>{{ collect($r['students'])->pluck('class')->unique()->implode(', ') }}</td>
                <td>@foreach ($r['students'] as $s){{ $s->name }} <small>({{ $s->father_name }})</small>@if (! $loop->last)<br>@endif @endforeach</td>
                <td dir="ltr">0{{ substr($r['phone'], 2) }}</td>
                <td style="white-space:nowrap">
                    <a class="wa" href="#" target="_blank" rel="noopener">WhatsApp</a> &middot;
                    <a class="sm" href="#">SMS</a>
                    <span class="ok" hidden>&#10003;</span>
                </td>
            </tr>
        @endforeach
    </table>

    @if (count($bad))
        <p><b>Number theek nahi (mobile format nahi):</b></p>
        <ul>@foreach ($bad as $s)<li>{{ $s->name }} ({{ $s->class }}): {{ $s->guardian_phone }}</li>@endforeach</ul>
    @endif

    <script>
    (function () {
        var msg = document.getElementById('msg');
        var KEY = 'parents-notice-sent-' + @json(md5($message));
        var sent = {};
        try { sent = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}
        function save() { try { localStorage.setItem(KEY, JSON.stringify(sent)); } catch (e) {} }
        function paint(tr) { tr.querySelector('.ok').hidden = !sent[tr.dataset.p]; tr.style.opacity = sent[tr.dataset.p] ? .55 : 1; }
        document.querySelectorAll('tr[data-p]').forEach(function (tr) {
            var p = tr.dataset.p;
            var wa = tr.querySelector('.wa'), sm = tr.querySelector('.sm');
            function go() { wa.href = 'https://wa.me/' + p + '?text=' + encodeURIComponent(msg.value); sm.href = 'sms:+' + p + '?body=' + encodeURIComponent(msg.value); }
            go(); msg.addEventListener('input', go);
            [wa, sm].forEach(function (a) { a.addEventListener('click', function () { go(); sent[p] = 1; save(); paint(tr); }); });
            paint(tr);
        });
        document.getElementById('copy').onclick = function () { msg.select(); try { document.execCommand('copy'); } catch (e) {} };
        document.getElementById('reset').onclick = function () { sent = {}; save(); document.querySelectorAll('tr[data-p]').forEach(paint); };
    })();
    </script>
@endsection

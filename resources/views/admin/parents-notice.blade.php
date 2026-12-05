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
    <textarea id="msg" dir="auto" rows="6" style="width:100%;font-size:17px;line-height:1.7">{{ $message }}</textarea>
    <p><label><input type="checkbox" id="withname" checked> Har message mein student ka naam, GR number aur class shamil karen</label><br>
        <small id="bulknote">Is surat mein har number ko alag message jata hai, is liye "ek sath" SMS buttons band rehte hain. Ek sath bhejna ho to ye nishan hata den.</small></p>
    <p>
        <button type="button" id="copy">Paigham copy karen</button>
        <small>Har number ke saamne wala button dabayen: WhatsApp (ya SMS) khulega aur paigham likha hua hoga, bas "Send" dabana hai. Bhejne ke baad number par &#10003; lag jata hai.</small>
    </p>

    <p><b>{{ count($rows) }}</b> numbers par bhejna hai
        ({{ $total }} active students; {{ $noNumber }} ka number nahi hai{{ count($bad) ? ', '.count($bad).' ka number theek nahi' : '' }}).
        <button type="button" id="reset" class="ghost">&#10003; nishan saaf karen</button></p>

    <div style="margin:10px 0;padding:10px;border:1px solid #ccc;border-radius:8px">
        <p style="margin:0 0 6px"><b>Ek sath sab ko bhejen</b></p>
        <p style="margin:0 0 6px"><small>SMS: neeche har button 20 numbers ko ek hi message bhejta hai (Android par group message ban sakta hai, jis mein sab numbers aapas mein dikhte hain).</small></p>
        <div id="bulk" style="display:flex;flex-wrap:wrap;gap:6px"></div>
        <p style="margin:8px 0 4px"><small>WhatsApp ek sath nahi bhej sakta (Meta ki approval chahiye). Iske liye: contacts file phone mein import karen, phir WhatsApp mein <b>New broadcast</b> bana kar un sab ko select karen, aur message ek bar bhej den.</small></p>
        <button type="button" id="vcf">Contacts file (.vcf) download karen</button>
    </div>

    <table class="data" style="width:100%">
        <tr><th>#</th><th>Class</th><th>Student(s)</th><th>Number</th><th></th></tr>
        @foreach ($rows as $i => $r)
            <tr data-p="{{ $r['phone'] }}" data-info="{{ collect($r['students'])->map(fn ($s) => 'Student: '.$s->name.' (GR '.$s->gr_number.', Class '.$s->class.')')->implode("\n") }}">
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
        var withname = document.getElementById('withname');
        function text(tr) { return msg.value + (withname.checked ? '\n\n' + tr.dataset.info : ''); }
        var sent = {};
        try { sent = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}
        function save() { try { localStorage.setItem(KEY, JSON.stringify(sent)); } catch (e) {} }
        function paint(tr) { tr.querySelector('.ok').hidden = !sent[tr.dataset.p]; tr.style.opacity = sent[tr.dataset.p] ? .55 : 1; }
        document.querySelectorAll('tr[data-p]').forEach(function (tr) {
            var p = tr.dataset.p;
            var wa = tr.querySelector('.wa'), sm = tr.querySelector('.sm');
            function go() { var t = text(tr); wa.href = 'https://wa.me/' + p + '?text=' + encodeURIComponent(t); sm.href = 'sms:+' + p + '?body=' + encodeURIComponent(t); }
            go(); msg.addEventListener('input', go); withname.addEventListener('change', go);
            [wa, sm].forEach(function (a) { a.addEventListener('click', function () { go(); sent[p] = 1; save(); paint(tr); }); });
            paint(tr);
        });
        var all = Array.prototype.map.call(document.querySelectorAll('tr[data-p]'), function (tr) {
            return { p: tr.dataset.p, n: tr.children[2].textContent.replace(/\s+/g, ' ').trim(), c: tr.children[1].textContent.trim() };
        });
        var bulk = document.getElementById('bulk');
        function bulkState() {
            bulk.style.opacity = withname.checked ? .4 : 1; bulk.style.pointerEvents = withname.checked ? 'none' : 'auto';
            document.getElementById('bulknote').style.display = withname.checked ? '' : 'none';
        }
        withname.addEventListener('change', bulkState); bulkState();
        for (var i = 0; i < all.length; i += 20) {
            (function (chunk, from) {
                var a = document.createElement('a');
                a.className = 'btn'; a.href = '#'; a.style.cssText = 'padding:6px 10px;border:1px solid #14532d;border-radius:6px;text-decoration:none';
                a.textContent = 'SMS ' + (from + 1) + '-' + (from + chunk.length);
                a.addEventListener('click', function () {
                    a.href = 'sms:' + chunk.map(function (x) { return '+' + x.p; }).join(',') + '?body=' + encodeURIComponent(msg.value);
                    chunk.forEach(function (x) { sent[x.p] = 1; });
                    save(); document.querySelectorAll('tr[data-p]').forEach(paint);
                });
                bulk.appendChild(a);
            })(all.slice(i, i + 20), i);
        }
        document.getElementById('vcf').onclick = function () {
            var v = all.map(function (x) {
                return 'BEGIN:VCARD\r\nVERSION:3.0\r\nFN:GBLSS Parent ' + x.c + ' - ' + x.n.replace(/\(.*?\)/g, '').trim() + '\r\nTEL;TYPE=CELL:+' + x.p + '\r\nEND:VCARD\r\n';
            }).join('');
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob([v], { type: 'text/vcard' }));
            a.download = 'GBLSS_Parents.vcf'; document.body.appendChild(a); a.click(); a.remove();
        };
        document.getElementById('copy').onclick = function () { msg.select(); try { document.execCommand('copy'); } catch (e) {} };
        document.getElementById('reset').onclick = function () { sent = {}; save(); document.querySelectorAll('tr[data-p]').forEach(paint); };
    })();
    </script>
@endsection

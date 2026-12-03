@extends('layouts.portal')

@section('title', 'Word of the Day')

@section('content')
    @include('pages._hero', ['pill' => 'Word of the Day — Roz ek naya lafz'])
    <style>
        .wd { max-width: 640px; margin: 0 auto 40px; }
        .wd-card { background: linear-gradient(160deg,#0B7A5B,#063F31); color: #fff; border-radius: 20px; padding: 22px; text-align: center; box-shadow: 0 10px 28px rgba(6,54,50,.28); }
        .wd-card h2 { margin: 0; font-size: 40px; letter-spacing: .02em; color: #fff; } .wd-card .pos { opacity: .8; font-style: italic; }
        .wd-card .ur { font-size: 24px; margin: 6px 0; font-family: 'Noto Nastaliq Urdu','Noto Naskh Arabic',serif; }
        .wd-card .ex { background: rgba(255,255,255,.12); border-radius: 12px; padding: 10px 12px; margin-top: 10px; text-align: left; }
        .wd-card button { font: inherit; border: 0; background: #FCD34D; color: #3b2a00; font-weight: 700; padding: 8px 16px; border-radius: 999px; cursor: pointer; margin-top: 10px; }
        .wd-box { background: #fff; border: 1px solid #E3DCC7; border-radius: 16px; padding: 14px 16px; margin: 14px 0; }
        .wd-box h3 { margin: 0 0 8px; font-size: 17px; }
        .wd-task { display: flex; gap: 10px; align-items: flex-start; padding: 6px 0; font-size: 15px; } .wd-task input { width: 20px; height: 20px; margin-top: 2px; flex: none; }
        .wd-bar { height: 10px; background: #EFE9D6; border-radius: 999px; overflow: hidden; margin-top: 6px; } .wd-bar i { display: block; height: 100%; width: 0; background: #16A34A; transition: width .3s; }
        .wd-box input[type=text] { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #D9D3BD; border-radius: 12px; font: inherit; }
        .wd-box .go { font: inherit; font-weight: 700; margin-top: 8px; padding: 10px 18px; border: 0; border-radius: 999px; background: #0F5132; color: #fff; cursor: pointer; }
        .wd-ok { color: #0F5132; font-weight: 700; } .wd-bad { color: #B91C1C; font-weight: 700; }
        .wd-list { padding-left: 20px; } .wd-list li { margin: 4px 0; }
        .wd-opts { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px; }
        .wd-opts button { font: inherit; padding: 10px; border-radius: 12px; border: 1.5px solid #D9D3BD; background: #fff; cursor: pointer; font-weight: 600; }
        .wd-opts button.right { background: #16A34A; color: #fff; border-color: #16A34A; } .wd-opts button.wrong { background: #B91C1C; color: #fff; border-color: #B91C1C; }
    </style>
    <div class="wd">
        <div class="wd-card">
            <small>{{ \Carbon\Carbon::parse($w['date'])->format('l, d F Y') }}</small>
            <h2 id="wdWord">{{ $w['word'] }}</h2>
            <div class="pos">({{ $w['pos'] }})</div>
            <div class="ur" dir="rtl">{{ $w['urdu'] }}</div>
            <div><b>Meaning:</b> {{ $w['meaning'] }}</div>
            <div class="ex"><b>Example:</b> {{ $w['example'] }}</div>
            <div style="margin-top:8px"><b>Synonym:</b> {{ $w['synonym'] }}@if ($w['antonym'] !== '-') &nbsp;|&nbsp; <b>Opposite:</b> {{ $w['antonym'] }}@endif</div>
            <button type="button" id="wdSay">&#128266; Suno</button>
        </div>

        <div class="wd-box">
            <h3>Aaj ke kaam (poora din)</h3>
            <p class="sd sd-note" style="margin:0 0 6px">اڄ جو لفظ ڏينهن ۾ ڪيترائي ڀيرا استعمال ڪريو.</p>
            <label class="wd-task"><input type="checkbox" data-t="0"> <span>Subah: lafz 3 baar bol kar parhen aur meaning yaad karen.</span></label>
            <label class="wd-task"><input type="checkbox" data-t="1"> <span>Class mein: copy mein is lafz ka ek sentence likhen.</span></label>
            <label class="wd-task"><input type="checkbox" data-t="2"> <span>Break mein: dost ko apna sentence suna kar is lafz ko bol-chaal mein istemal karen.</span></label>
            <label class="wd-task"><input type="checkbox" data-t="3"> <span>Ghar par: walidain ko lafz ka matlab batayen.</span></label>
            <label class="wd-task"><input type="checkbox" data-t="4"> <span>Raat ko: aaj ke apne sentences copy mein saaf likhen.</span></label>
            <div class="wd-bar"><i id="wdBar"></i></div><small id="wdProg"></small>
        </div>

        <div class="wd-box">
            <h3>1. Apna sentence banayen</h3>
            <input type="text" id="wdSent" maxlength="200" placeholder="Is lafz ke saath apna sentence likhen (kam az kam 5 alfaz)">
            <button type="button" class="go" id="wdAdd">Check &amp; Save</button>
            <div id="wdMsg" style="margin-top:6px"></div>
            <ol class="wd-list" id="wdList"></ol>
            <small>Streak: <b id="wdStreak">0</b> din lagataar</small>
        </div>

        <div class="wd-box">
            <h3>2. Khali jagah bharen</h3>
            <div id="wdBlank" dir="auto"></div>
            <div class="wd-opts" id="wdBlankOpts"></div>
        </div>

        <div class="wd-box">
            <h3>3. Same meaning wala lafz (Synonym)</h3>
            <div>Is lafz ke barabar matlab: <b>{{ $w['word'] }}</b></div>
            <div class="wd-opts" id="wdSynOpts"></div>
        </div>
        <p><a href="{{ route('public.kids-corner', [], false) }}">&larr; Kids Corner</a></p>
    </div>
    <script>
    (function () {
        var W = @json($w), WRONG_W = @json($wrongWords), WRONG_S = @json($wrongSyns);
        var KEY = 'wd:' + W.date, STREAK = 'wd:streak';
        function load() { try { return JSON.parse(localStorage.getItem(KEY)) || { t: [], s: [] }; } catch (e) { return { t: [], s: [] }; } }
        function save(d) { try { localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {} }
        var data = load();
        function shuffle(a) { return a.map(function (x) { return [Math.random(), x]; }).sort(function (a, b) { return a[0] - b[0]; }).map(function (p) { return p[1]; }); }
        function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

        document.getElementById('wdSay').onclick = function () {
            if (!window.speechSynthesis) { return; }
            var u = new SpeechSynthesisUtterance(W.word); u.lang = 'en-US'; u.rate = .8; speechSynthesis.cancel(); speechSynthesis.speak(u);
        };

        // tasks
        var boxes = document.querySelectorAll('.wd-task input');
        function paintTasks() {
            var n = 0; [].forEach.call(boxes, function (b) { b.checked = data.t.indexOf(b.dataset.t) >= 0; if (b.checked) { n++; } });
            document.getElementById('wdBar').style.width = (n / boxes.length * 100) + '%';
            document.getElementById('wdProg').textContent = n + ' / ' + boxes.length + ' kaam mukammal' + (n === boxes.length ? ' - shabash!' : '');
        }
        [].forEach.call(boxes, function (b) { b.onchange = function () { var i = data.t.indexOf(b.dataset.t); if (b.checked && i < 0) { data.t.push(b.dataset.t); } if (!b.checked && i >= 0) { data.t.splice(i, 1); } save(data); paintTasks(); }; });

        // sentences
        var stem = W.word.toLowerCase().replace(/(e|y)$/, '');
        stem = stem.length > 4 ? stem.slice(0, -1) : stem;
        function usesWord(s) { return s.toLowerCase().split(/[^a-z']+/).some(function (t) { return t.indexOf(stem) === 0 && t.length <= W.word.length + 4; }); }
        function paintSent() {
            document.getElementById('wdList').innerHTML = data.s.map(function (s) { return '<li>' + esc(s) + ' <span class="wd-ok">&#10003;</span></li>'; }).join('');
            var st = 0; try { st = JSON.parse(localStorage.getItem(STREAK) || '{}').n || 0; } catch (e) {} document.getElementById('wdStreak').textContent = st;
        }
        function bumpStreak() {
            try {
                var s = JSON.parse(localStorage.getItem(STREAK) || '{}'), y = new Date(W.date); y.setDate(y.getDate() - 1);
                if (s.last === W.date) { return; }
                s.n = (s.last === y.toISOString().slice(0, 10)) ? (s.n || 0) + 1 : 1; s.last = W.date; localStorage.setItem(STREAK, JSON.stringify(s));
            } catch (e) {}
        }
        document.getElementById('wdAdd').onclick = function () {
            var inp = document.getElementById('wdSent'), s = inp.value.trim(), m = document.getElementById('wdMsg');
            if (s.split(/\s+/).length < 5) { m.innerHTML = '<span class="wd-bad">Sentence thora bara likhen (kam az kam 5 alfaz).</span>'; return; }
            if (!usesWord(s)) { m.innerHTML = '<span class="wd-bad">Sentence mein lafz "' + esc(W.word) + '" istemal karen.</span>'; return; }
            if (!/^[A-Z]/.test(s) || !/[.!?]$/.test(s)) { m.innerHTML = '<span class="wd-bad">Capital letter se shuru karen aur full stop (.) ya ? ! par khatam karen.</span>'; return; }
            if (data.s.indexOf(s) >= 0) { m.innerHTML = '<span class="wd-bad">Ye sentence pehle likh chuke hain. Naya likhen.</span>'; return; }
            data.s.push(s); save(data); bumpStreak(); inp.value = '';
            m.innerHTML = '<span class="wd-ok">Bohat khoob! Sentence #' + data.s.length + ' mukammal. Ab doosra likhen.</span>'; paintSent();
        };

        // fill in the blank
        var blank = W.example.replace(new RegExp('\\b' + stem + '\\w*', 'i'), '_______');
        document.getElementById('wdBlank').textContent = blank;
        function quiz(el, right, wrongs, onDone) {
            var opts = shuffle([right].concat(wrongs.slice(0, 3)));
            el.innerHTML = opts.map(function (o) { return '<button type="button">' + esc(o) + '</button>'; }).join('');
            el.onclick = function (e) {
                var b = e.target.closest('button'); if (!b || el.dataset.done) { return; }
                el.dataset.done = '1'; b.classList.add(b.textContent === right ? 'right' : 'wrong');
                if (b.textContent !== right) { [].forEach.call(el.children, function (x) { if (x.textContent === right) { x.classList.add('right'); } }); }
            };
        }
        quiz(document.getElementById('wdBlankOpts'), W.word, WRONG_W);
        quiz(document.getElementById('wdSynOpts'), W.synonym, WRONG_S);
        paintTasks(); paintSent();
    })();
    </script>
@endsection

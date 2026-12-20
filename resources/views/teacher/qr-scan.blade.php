@extends('layouts.portal')

@section('title', 'QR Attendance')

@section('content')
    <h1>QR Attendance</h1>
    <p class="sd sd-note">شاگرد جي ID ڪارڊ جو QR اسڪين ڪري حاضري لڳايو.</p>
    <p><a href="{{ route('teacher.dashboard', [], false) }}">Dashboard</a></p>

    @if (! $teacher && ! ($isAdmin ?? false))
        <p style="color: red;">توهان جو لاگ ان ڪنهن ٽيچر رڪارڊ سان لنڪ ٿيل ناهي. ايڊمن کان پنهنجو AUTH EMAIL فيلڊ سيٽ ڪرايو.</p>
    @elseif (! $canScan)
        <p style="color: red;">QR حاضري رڳو اسڪول جي ڏينهن ۽ وقت ۾ ٿي سگهي ٿي.</p>
    @else
        <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
        <style>
            .fs-qr .fs-cam video { transform: none; }
            .fs-qr .fs-aim { position: absolute; inset: 24%; border-radius: 22px; pointer-events: none; z-index: 2; opacity: .85;
                background:
                  linear-gradient(#FCD34D,#FCD34D) top left / 22px 3px no-repeat, linear-gradient(#FCD34D,#FCD34D) top left / 3px 22px no-repeat,
                  linear-gradient(#FCD34D,#FCD34D) top right / 22px 3px no-repeat, linear-gradient(#FCD34D,#FCD34D) top right / 3px 22px no-repeat,
                  linear-gradient(#FCD34D,#FCD34D) bottom left / 22px 3px no-repeat, linear-gradient(#FCD34D,#FCD34D) bottom left / 3px 22px no-repeat,
                  linear-gradient(#FCD34D,#FCD34D) bottom right / 22px 3px no-repeat, linear-gradient(#FCD34D,#FCD34D) bottom right / 3px 22px no-repeat; }
            .fs-qr[data-state=scan] .fs-aim, .fs-qr[data-state=ok] .fs-aim, .fs-qr[data-state=fail] .fs-aim { display: none; }
            .fs-qr .fs-who { font-weight: 700; font-size: 17px; min-height: 22px; margin: 10px 0 0; }
            .sc-card { display: none; max-width: 420px; margin: 10px auto 0; padding: 10px; border-radius: 16px; background: #fff; border: 2px solid #0F5132; gap: 12px; align-items: center; text-align: left; }
            .sc-card.on { display: flex; } .sc-card.late { border-color: #DC2626; } .sc-card.already { border-color: #D97706; }
            .sc-card img, .sc-card .sc-ph { width: 84px; height: 100px; object-fit: cover; object-position: center 20%; border-radius: 10px; background: #E5E7EB; flex: none; display: flex; align-items: center; justify-content: center; font-size: 34px; color: #6B7280; }
            .sc-card .n { font-weight: 800; font-size: 19px; line-height: 1.2; } .sc-card .c { font-size: 15px; margin-top: 2px; }
            .sc-tag { display: inline-block; margin-top: 6px; padding: 3px 10px; border-radius: 999px; font-weight: 700; font-size: 14px; color: #fff; background: #0F5132; }
            .sc-tag.late { background: #DC2626; } .sc-tag.already { background: #D97706; } .sc-tag.leave { background: #2563EB; }
            .qr-more { max-width: 420px; margin: 12px auto; font-size: 14px; }
            .qr-more input[type=text] { padding: 9px 10px; border: 1px solid #D9D3BD; border-radius: 12px; font: inherit; }
            .qr-more button { font: inherit; padding: 9px 14px; border: 0; border-radius: 12px; background: #0F5132; color: #fff; }
        </style>

        <div class="fs fs-qr" id="qrfs" data-state="loading">
            <h2 class="fs-title">Student QR Attendance</h2>
            <p class="fs-sub">ID ڪارڊ جو QR گول فريم اندر رکو.</p>
            <div class="fs-stage">
                <div class="fs-cam"><video id="video" autoplay muted playsinline></video></div>
                <div class="fs-aim" aria-hidden="true"></div>
                <svg class="fs-svg" viewBox="0 0 100 100" aria-hidden="true">
                    <circle class="fs-ticks" cx="50" cy="50" r="46"/>
                    <circle class="fs-arc" cx="50" cy="50" r="46"/>
                </svg>
                <div class="fs-check" aria-hidden="true">&#10003;</div>
            </div>
            <p class="fs-act" id="act" lang="sd" dir="rtl" aria-live="assertive"></p>
            <p class="fs-who" id="who"></p>
            <div class="sc-card" id="sc"></div>
            <p class="fs-msg" id="result" role="status" aria-live="polite">ڪئميرا لوڊ ٿي رهيو آهي...</p>
            <div class="fs-tips"><span>&#9728; سٺي روشني</span><span>15-25 cm پري</span><span>QR سڌو رکو</span></div>
        </div>
        <canvas id="canvas" hidden></canvas>

        <details class="qr-more">
            <summary>Camera na chale ya QR kharab ho</summary>
            <p>Type the code / ڪوڊ پاڻ لکو:</p>
            <input type="text" id="manual_code" maxlength="64" autocapitalize="characters">
            <button type="button" id="manual_submit">Mark Present</button>
            <p>يا گيلري/اسڪرين شاٽ مان QR تصوير چونڊيو:</p>
            <input type="file" id="qr_file" accept="image/*">
        </details>

        <h2>هاڻوڪيون اسڪينون</h2>
        <ul id="log"></ul>

        <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
        <script>
            const SCAN_URL = @json(route('teacher.qr.scan.store', [], false));
            const CSRF = @json(csrf_token());
            const SAME_CODE_MS = 5000;
            const TICK_MS = 250;
            const MAX_WIDTH = 960;
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            const result = document.getElementById('result');
            const box = document.getElementById('qrfs');
            const act = document.getElementById('act');
            const who = document.getElementById('who');
            const MIN_PROCESS_MS = 900, HOLD_MS = 4000;
            const SD = { marked: 'اسڪين مڪمل ٿي وئي', already_present: 'هي شاگرد اڳ ۾ ئي حاضر آهي', error: 'اسڪين ناڪام ٿي', net: 'نيٽ ورڪ جو مسئلو آهي' };
            const sc = document.getElementById('sc');
            function esc(t) { const d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
            function showCard(data) {
                const st = data.student || {};
                const tag = data.status === 'already_present' ? ['already', 'اڳ ۾ حاضري لڳل آهي'] : data.status === 'on_leave' ? ['leave', 'موڪل تي آهي'] : ['', 'حاضر (Present)'];
                const late = data.late ? '<span class="sc-tag late">LATE' + (data.late_minutes ? ' ' + data.late_minutes + ' min' : '') + '</span> ' : '';
                const pic = st.photo ? '<img src="' + esc(st.photo) + '" alt="">' : '<div class="sc-ph">&#128100;</div>';
                sc.className = 'sc-card on' + (data.late ? ' late' : '') + (data.status === 'already_present' ? ' already' : '');
                sc.innerHTML = pic + '<div><div class="n">' + esc(st.name) + '</div><div class="c">Class ' + esc(st.class) + (st.section ? ' - ' + esc(st.section) : '') + (st.gr_number ? ' | GR ' + esc(st.gr_number) : '') + '</div>'
                    + '<div class="c">Time / وقت: <b>' + esc(data.time) + '</b></div>'
                    + '<span class="sc-tag ' + tag[0] + '">' + tag[1] + '</span> ' + late + '</div>';
            }
            function hideCard() { sc.className = 'sc-card'; sc.innerHTML = ''; }
            function setState(st) { box.setAttribute('data-state', st); }
            const log = document.getElementById('log');
            let busy = false, lastCode = '', lastAt = 0, lastTick = 0;

            function show(message) { result.textContent = message; }

            function addLog(message) {
                const li = document.createElement('li');
                li.textContent = new Date().toLocaleTimeString() + ' - ' + message;
                log.prepend(li);
                while (log.children.length > 20) { log.lastChild.remove(); }
            }

            const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

            async function submitCode(code) {
                if (busy) { return; }
                busy = true;
                setState('scan');
                act.textContent = 'اسڪين ٿي رهي آهي…';
                who.textContent = '';
                show('اسڪين ٿي رهيو آهي، انتظار ڪريو...');
                const t0 = Date.now();
                let ok = false, state = 'error', message = '', name = '', card = null;
                try {
                    const res = await fetch(SCAN_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({ qr_code: code }),
                    });
                    let data = null;
                    try { data = await res.json(); } catch (e) { data = null; }
                    message = (data && data.message) ? data.message : 'Server error (' + res.status + ')';
                    ok = res.ok;
                    state = ok ? ((data && data.status) || 'marked') : 'error';
                    name = ok && data && data.student ? data.student.name + ' (' + data.student.class + ')' : '';
                    card = ok ? data : null;
                } catch (e) {
                    state = 'net'; message = 'نيٽ ورڪ جو مسئلو آهي، ٻيهر ڪوشش ڪريو.';
                }
                const wait = MIN_PROCESS_MS - (Date.now() - t0);
                if (wait > 0) { await sleep(wait); }
                setState(ok ? 'ok' : 'fail');
                act.textContent = SD[state] || SD.error;
                who.textContent = name;
                if (card) { showCard(card); } else { hideCard(); }
                show(message);
                addLog(message + (card && card.late ? ' (LATE)' : ''));
                await sleep(HOLD_MS);
                setState('idle');
                act.textContent = '';
                who.textContent = '';
                hideCard();
                show('ايندڙ QR ڪارڊ ڪئميري اڳيان رکو.');
                lastAt = Date.now();
                busy = false;
            }

            function tick(ts) {
                if (ts - lastTick >= TICK_MS && !busy && video.readyState === video.HAVE_ENOUGH_DATA) {
                    lastTick = ts;
                    const scale = Math.min(1, MAX_WIDTH / video.videoWidth);
                    canvas.width = Math.round(video.videoWidth * scale);
                    canvas.height = Math.round(video.videoHeight * scale);
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const found = jsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
                    if (found && found.data) {
                        const code = found.data.trim().toUpperCase();
                        const now = Date.now();
                        if (code !== lastCode || now - lastAt > SAME_CODE_MS) {
                            lastCode = code;
                            lastAt = now;
                            submitCode(code);
                        }
                    }
                }
                requestAnimationFrame(tick);
            }

            async function startCamera() {
                if (typeof jsQR === 'undefined') {
                    show('QR ريڊر لوڊ نه ٿيو. انٽرنيٽ چيڪ ڪريو يا ڪوڊ پاڻ لکو.'); setState('fail');
                    return;
                }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    show('هي براؤزر ڪئميرا سپورٽ نٿو ڪري (HTTPS ضروري آهي).'); setState('fail');
                    return;
                }
                try {
                    video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } } });
                    await video.play();
                    setState('idle');
                    show('QR ڪارڊ گول فريم اندر رکو.');
                    requestAnimationFrame(tick);
                } catch (e) {
                    show('ڪئميرا کلي نه سگهيو. اجازت ڏيو يا ڪوڊ پاڻ لکو.'); setState('fail');
                }
            }

            document.getElementById('manual_submit').addEventListener('click', function () {
                const input = document.getElementById('manual_code');
                const code = input.value.trim().toUpperCase();
                if (code) { submitCode(code); input.value = ''; }
            });

            document.getElementById('qr_file').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) { return; }
            const img = new Image();
            img.onload = function () {
                const scale = Math.min(1, MAX_WIDTH / img.width);
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                const data = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const found = jsQR(data.data, data.width, data.height, { inversionAttempts: 'attemptBoth' });
                if (found && found.data) {
                    submitCode(found.data.trim().toUpperCase());
                } else {
                    show('QR تصوير ۾ ڪوڊ نه مليو.');
                }
            };
            img.onerror = function () { show('تصوير لوڊ نه ٿي سگهي.'); };
            img.src = URL.createObjectURL(file);
            e.target.value = '';
        });

        window.addEventListener('pagehide', function () {
                if (video.srcObject) { video.srcObject.getTracks().forEach(function (t) { t.stop(); }); }
            });

            startCamera();
        </script>
    @endif
@endsection

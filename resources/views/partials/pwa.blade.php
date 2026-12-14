{{-- PWA: service worker + "App انسٽال ڪريو" button --}}
<button type="button" id="pwa-install" hidden style="position:fixed;left:14px;bottom:84px;z-index:9999;background:#0F5132;color:#fff;border:2px solid #DBB43C;border-radius:30px;padding:10px 18px;font-size:15px;font-weight:700;box-shadow:0 4px 14px rgba(0,0,0,.3);cursor:pointer">📲 App انسٽال ڪريو</button>
<div id="pwa-ios" hidden style="position:fixed;left:10px;right:10px;bottom:84px;z-index:9999;background:#fff;color:#2b2b2b;border:2px solid #DBB43C;border-radius:14px;padding:12px 14px;font-size:14px;line-height:1.7;box-shadow:0 4px 14px rgba(0,0,0,.3);text-align:center">
    iPhone تي: Safari ۾ <b>Share</b> دٻايو، پوءِ <b>Add to Home Screen</b> چونڊيو.
    <button type="button" onclick="this.parentNode.hidden=true;try{localStorage.setItem('pwaIosHide','1')}catch(e){}" style="margin-inline-start:8px">ٺيڪ</button>
</div>
<script>
(function () {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
    }
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    if (standalone) return;
    var btn = document.getElementById('pwa-install'), ev = null;
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); ev = e; btn.hidden = false; });
    btn.addEventListener('click', function () {
        if (!ev) return; ev.prompt();
        ev.userChoice.then(function () { ev = null; btn.hidden = true; });
    });
    window.addEventListener('appinstalled', function () { btn.hidden = true; });
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
    var hide = false; try { hide = localStorage.getItem('pwaIosHide') === '1'; } catch (e) {}
    if (ios && !hide) document.getElementById('pwa-ios').hidden = false;
})();
</script>

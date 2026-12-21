{{-- PWA: service worker + "App انسٽال ڪريو" button --}}
<button type="button" id="pwa-install" hidden style="position:fixed;left:14px;bottom:84px;z-index:9999;background:#0F5132;color:#fff;border:2px solid #DBB43C;border-radius:30px;padding:10px 18px;font-size:15px;font-weight:700;box-shadow:0 4px 14px rgba(0,0,0,.3);cursor:pointer">📲 App انسٽال ڪريو</button>
<div id="pwa-help" hidden style="position:fixed;left:10px;right:10px;bottom:84px;z-index:10000;background:#fff;color:#2b2b2b;border:2px solid #DBB43C;border-radius:14px;padding:12px 14px;font-size:14px;line-height:1.8;box-shadow:0 4px 14px rgba(0,0,0,.3);text-align:center">
    Chrome جي مينيو (<b>⋮</b>) ۾ وڃو، پوءِ <b>Install and create shortcut</b> (يا <b>Add to Home screen</b>) چونڊيو.
</div>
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
    function place() {
        var h = document.querySelector('.head-right');
        if (!h) { btn.style.display = 'none'; return; }
        btn.style.cssText = 'position:static;background:#0F5132;color:#fff;border:1.5px solid #DBB43C;border-radius:999px;padding:6px 10px;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap';
        btn.textContent = '\uD83D\uDCF2 Install';
        var top = document.querySelector('.site-head .top');
        if (top && window.matchMedia('(max-width:768px)').matches) {
            var w = document.createElement('div'); w.style.cssText = 'text-align:center';
            btn.style.margin = '0 0 8px'; w.appendChild(btn); top.parentNode.insertBefore(w, top.nextSibling);
        } else { h.insertBefore(btn, h.firstChild); }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', place); } else { place(); }
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); ev = e; btn.hidden = false; });
    var help = document.getElementById('pwa-help');
    function showHelp() { help.hidden = false; setTimeout(function () { help.hidden = true; }, 12000); }
    btn.addEventListener('click', function () {
        if (!ev) { showHelp(); return; }
        var e = ev; ev = null;
        try {
            Promise.resolve(e.prompt()).then(function () { return e.userChoice; }).then(function (c) {
                if (c && c.outcome === 'accepted') { btn.hidden = true; } else { showHelp(); }
            }).catch(function () { showHelp(); });
        } catch (x) { showHelp(); }
    });
    window.addEventListener('appinstalled', function () { btn.hidden = true; });
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
    var hide = false; try { hide = localStorage.getItem('pwaIosHide') === '1'; } catch (e) {}
    if (ios && !hide) document.getElementById('pwa-ios').hidden = false;
})();
</script>
<style>@media print { #pwa-install { display:none !important; } }</style>

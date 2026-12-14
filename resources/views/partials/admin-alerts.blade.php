@if (! empty($alerts))
<style>
.sa{margin:10px 0 14px;display:grid;gap:8px}
.sa-i{display:flex;align-items:center;gap:10px;border-radius:12px;padding:10px 12px;border:1px solid;background:#fff}
.sa-i.warn{background:#fff4d6;border-color:#e8c766}.sa-i.info{background:#e8f1ff;border-color:#a9c4f0}.sa-i.bad{background:#fde8e6;border-color:#eba39c}
.sa-i div{flex:1;min-width:0}.sa-i b{display:block;font-size:14px;color:#2b2b2b}.sa-i small{display:block;font-size:12.5px;color:#555;margin-top:2px}
.sa-i a{flex:none;background:#0F5132;color:#FAF6EC;text-decoration:none;font-weight:700;font-size:12.5px;padding:7px 14px;border-radius:999px}
</style>
<section class="sa" aria-label="Alerts">
    @foreach ($alerts as $a)
        <div class="sa-i {{ $a['level'] }}">
            <span>{{ $a['level'] === 'bad' ? '🔴' : ($a['level'] === 'warn' ? '⚠️' : '🔔') }}</span>
            <div><b>{{ $a['text'] }}</b><small class="sd">{{ $a['sub'] }}</small></div>
            <a href="{{ $a['url'] }}">{{ $a['btn'] }}</a>
        </div>
    @endforeach
</section>
@endif

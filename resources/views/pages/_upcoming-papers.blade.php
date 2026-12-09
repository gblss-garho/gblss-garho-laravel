@php $showClass = $showClass ?? true; @endphp
@if ($papers->isNotEmpty())
    @once
    <style>
        .up-cap { margin:0 0 10px; font-size:12px; font-weight:700; letter-spacing:.06em; color:#8B7B1E; text-transform:uppercase; }
        .up-day { display:flex; gap:12px; align-items:stretch; margin:0 0 10px; }
        .up-date { flex:none; align-self:flex-start; width:56px; border-radius:14px; background:#0F5132; color:#fff; text-align:center; padding:8px 0 6px; line-height:1.1; }
        .up-date b { display:block; font-size:22px; font-weight:800; }
        .up-date span { display:block; font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:#E8D79A; }
        .up-date em { display:block; font-style:normal; font-size:10px; opacity:.8; margin-top:2px; }
        .up-list { flex:1; min-width:0; display:flex; flex-direction:column; gap:6px; }
        .up-row { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; background:#F6F4EC; border:1px solid #E9E2CC; border-radius:12px; padding:8px 12px; }
        .up-sub { font-weight:700; color:#1F2A24; font-size:14px; }
        .up-tags { display:flex; gap:6px; flex-wrap:wrap; }
        .up-tag { font-size:11px; border-radius:999px; padding:2px 9px; white-space:nowrap; background:#EAF3EF; color:#0F5132; font-weight:600; }
        .up-tag.t { background:#FDF3D8; color:#8B7B1E; }
        .up-more { display:inline-block; margin-top:4px; font-weight:700; color:#0F5132; text-decoration:none; }
    </style>
    @endonce
    <div class="up-cap">{{ $papers->first()->sheet->title }}</div>
    @foreach ($papers->groupBy(fn ($p) => $p->paper_date->toDateString()) as $day => $rows)
        @php $d = $rows->first()->paper_date; @endphp
        <div class="up-day">
            <div class="up-date"><b>{{ $d->format('d') }}</b><span>{{ $d->format('M') }}</span><em>{{ $d->format('D') }}</em></div>
            <div class="up-list">
                @foreach ($rows as $p)
                    <div class="up-row">
                        <span class="up-sub">{{ $p->subject }}</span>
                        <span class="up-tags">
                            @if ($showClass)<span class="up-tag">Class {{ $p->class_name }}</span>@endif
                            @if ($p->time_text)<span class="up-tag t">{{ $p->time_text }}</span>@endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <a class="up-more sd" href="{{ route('public.datesheet', [], false) }}">پوري ڊيٽ شيٽ ڏسو &rarr;</a>
@endif

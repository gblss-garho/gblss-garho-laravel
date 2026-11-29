@php $showClass = $showClass ?? true; @endphp
@if ($papers->isNotEmpty())
    <p style="margin:0 0 6px;font-size:13px;color:#555">{{ $papers->first()->sheet->title }}</p>
    @foreach ($papers as $p)
        <p style="margin:4px 0">
            <b>{{ $p->paper_date->format('d M') }}</b> <small>{{ $p->paper_date->format('l') }}</small> &mdash; {{ $p->subject }}
            @if ($showClass)<small>(Class {{ $p->class_name }})</small>@endif
            @if ($p->time_text)<small>&middot; {{ $p->time_text }}</small>@endif
        </p>
    @endforeach
    <p style="margin-top:8px"><a href="{{ route('public.datesheet', [], false) }}">Poori date sheet dekhein &rarr;</a></p>
@endif

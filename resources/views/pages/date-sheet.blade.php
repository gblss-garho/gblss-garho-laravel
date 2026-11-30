@extends('layouts.portal')

@section('title', 'Date Sheet')

@section('content')
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">Date Sheet &mdash; Imtihan ka schedule</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    <p style="text-align:center">
        <a href="{{ route('public.datesheet', [], false) }}" style="{{ $class === null ? 'font-weight:bold' : '' }}">Sab classes</a>
        @foreach ($classes as $c) &middot; <a href="{{ route('public.datesheet', ['class' => $c], false) }}" style="{{ $class === $c ? 'font-weight:bold' : '' }}">Class {{ $c }}</a>@endforeach
        &middot; <a href="#" onclick="window.print();return false">🖨️ Print</a>
    </p>

    @forelse ($sheets as $sheet)
        <div class="lk-card">
            <div class="lk-title">{{ $sheet->title }}</div>
            @if ($sheet->notes)<p dir="auto" style="font-size:14px">{{ $sheet->notes }}</p>@endif
            @php
                $show = array_values(array_filter($classes, fn ($c) => $class === null || $class === $c));
                $by = $sheet->entries->groupBy('class_name');
                // one row per (date, time); one column per class, merged into "VI-VIII" when every class has the same papers
                $slots = $sheet->entries->filter(fn ($e) => in_array($e->class_name, $show, true))
                    ->map(fn ($e) => $e->paper_date->toDateString().'|'.$e->time_text)->unique()->sort()->values();
                $cell = fn ($c, $slot) => ($by[$c] ?? collect())->first(fn ($e) => $e->paper_date->toDateString().'|'.$e->time_text === $slot);
                $text = fn ($c, $slot) => ($e = $cell($c, $slot)) ? $e->subject.($e->note ? ' ('.$e->note.')' : '') : '';
                $same = count($show) > 1 && collect($slots)->every(fn ($sl) => collect($show)->map(fn ($c) => $text($c, $sl))->unique()->count() === 1);
                $cols = $same ? [implode('-', [$show[0], end($show)]) => $show[0]] : array_combine($show, $show);
            @endphp
            @if ($slots->isEmpty())
                <p style="color:#666">Is class ke papers abhi shamil nahi hue.</p>
            @else
                <div style="text-align:center;font-weight:bold;margin:6px 0 10px;text-transform:uppercase">TIME TABLE {{ $sheet->title }}<br>CLASS - {{ implode('-', [$show[0], end($show)]) }}</div>
                <div style="overflow-x:auto">
                <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;text-align:center">
                    <tr><th>Date &amp; Day</th><th>Time</th>@foreach ($cols as $label => $c)<th>{{ $label }}</th>@endforeach</tr>
                    @php $perDate = $slots->map(fn ($sl) => explode('|', $sl)[0])->countBy(); $printed = []; @endphp
                    @foreach ($slots as $slot)
                        @php [$d, $t] = explode('|', $slot); $dt = \Illuminate\Support\Carbon::parse($d); $past = $d < $today; @endphp
                        <tr style="{{ $past ? 'opacity:.55' : '' }}">
                            @if (! isset($printed[$d]))
                                @php $printed[$d] = true; @endphp
                                <td rowspan="{{ $perDate[$d] }}" style="white-space:nowrap"><b>{{ $dt->format('l') }}</b><br>{{ $dt->format('d-m-Y') }}</td>
                            @endif
                            <td>{{ $t }}</td>
                            @foreach ($cols as $label => $c)<td>{{ $text($c, $slot) }}</td>@endforeach
                        </tr>
                    @endforeach
                </table>
                </div>
            @endif
        </div>
    @empty
        <div class="lk-card">Abhi koi date sheet jari nahi hui.</div>
    @endforelse
@endsection

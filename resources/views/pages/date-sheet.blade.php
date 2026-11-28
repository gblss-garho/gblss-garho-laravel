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
            @php $by = $sheet->entries->groupBy('class_name'); @endphp
            @foreach ($classes as $c)
                @continue($class !== null && $class !== $c)
                <h3>Class {{ $c }}</h3>
                @if (($by[$c] ?? collect())->isEmpty())
                    <p style="color:#666">Is class ke papers abhi shamil nahi hue.</p>
                @else
                    <div style="overflow-x:auto">
                    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">
                        <tr><th>Tareekh</th><th>Din</th><th>Mazmoon</th><th>Waqt</th></tr>
                        @foreach ($by[$c] as $e)
                            @php $past = $e->paper_date->toDateString() < $today; @endphp
                            <tr style="{{ $past ? 'opacity:.55' : '' }}">
                                <td style="white-space:nowrap">{{ $e->paper_date->format('d M Y') }}</td>
                                <td>{{ $e->paper_date->format('l') }}</td>
                                <td>{{ $e->subject }}@if ($e->note) <small>({{ $e->note }})</small>@endif</td>
                                <td>{{ $e->time_text }}</td>
                            </tr>
                        @endforeach
                    </table>
                    </div>
                @endif
            @endforeach
        </div>
    @empty
        <div class="lk-card">Abhi koi date sheet jari nahi hui.</div>
    @endforelse
@endsection

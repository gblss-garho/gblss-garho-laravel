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
            @include('pages._datesheet-grid', ['sheet' => $sheet, 'classes' => $classes, 'class' => $class, 'today' => $today])
        </div>
    @empty
        <div class="lk-card">Abhi koi date sheet jari nahi hui.</div>
    @endforelse
@endsection

@extends('layouts.portal')

@section('title', 'Syllabus')

@section('content')
    <div class="hero-lk">
        <div class="ring"><img src="{{ file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg')) }}" alt=""></div>
        <h2>Government Boys Lower Secondary School Garho</h2>
        <span class="pill">Syllabus &mdash; Class {{ $class }}</span>
        <span class="dev">Designed &amp; Developed by Sir Waris Ghafoor</span>
    </div>

    <p style="text-align:center">
        @foreach ($classes as $c)
            <a href="{{ route('public.syllabus', ['class' => $c, 'term' => $term], false) }}" style="margin:0 6px;{{ $class === $c ? 'font-weight:bold' : '' }}">Class {{ $c }}</a>
        @endforeach
    </p>
    <p style="text-align:center">
        <a href="{{ route('public.syllabus', ['class' => $class], false) }}" style="margin:0 6px;{{ $term === null ? 'font-weight:bold' : '' }}">Sab</a>
        @foreach ($terms as $t)
            <a href="{{ route('public.syllabus', ['class' => $class, 'term' => $t], false) }}" style="margin:0 6px;{{ $term === $t ? 'font-weight:bold' : '' }}">{{ $t }}</a>
        @endforeach
    </p>

    @forelse ($items as $i)
        <div class="lk-card">
            <div class="lk-title">{{ $i->subject }} <small>&middot; {{ $i->term }}</small></div>
            <div dir="auto" style="white-space:pre-line;line-height:1.7">{{ $i->content }}</div>
        </div>
    @empty
        <div class="lk-card">Class {{ $class }} ka syllabus abhi shamil nahi hua.</div>
    @endforelse
@endsection

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lesson Plan - {{ $p->subject }} - Class {{ $p->class_name }} - {{ $p->plan_date->format('d-m-Y') }}</title>
@php
    $logo = file_exists(public_path('images/logo-glow.png')) ? asset('images/logo-glow.png') : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg'));
    $schoolName = $school->name ?? 'Government Boys Lower Secondary School Garho';
    $sections = ['slos' => 'Student Learning Outcomes (SLOs)', 'materials' => 'Materials / Resources', 'introduction' => 'Introduction / Warm-up', 'activities' => 'Development / Activities', 'assessment' => 'Assessment', 'homework' => 'Homework', 'reflection' => 'Reflection'];
@endphp
<style>
    @page { size: A4; margin: 14mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 13px; margin: 0; padding: 14px; }
    .head { display: flex; align-items: center; gap: 12px; border-bottom: 3px solid #075C42; padding-bottom: 8px; margin-bottom: 10px; }
    .head img { width: 56px; height: 56px; object-fit: contain; }
    .head h1 { font-size: 17px; margin: 0; color: #075C42; } .head p { margin: 2px 0 0; font-size: 12px; }
    h2 { text-align: center; font-size: 16px; letter-spacing: 1px; margin: 8px 0; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    td, th { border: 1px solid #444; padding: 6px 8px; vertical-align: top; text-align: left; }
    th { background: #E4F3F1; width: 24%; }
    .sec { white-space: pre-wrap; min-height: 34px; line-height: 1.5; }
    .sign { display: flex; justify-content: space-between; margin-top: 46px; font-size: 12px; }
    .sign div { border-top: 1px solid #111; padding-top: 4px; width: 40%; text-align: center; }
    .noprint { margin-bottom: 10px; } .noprint button { padding: 8px 18px; font-size: 14px; }
    @media print { .noprint { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="noprint"><button onclick="window.print()">🖨️ Print</button></div>
<div class="head">
    <img src="{{ $logo }}" alt="">
    <div><h1>{{ $schoolName }}</h1><p>Town Committee Garho, Taluka Ghorabari, District Thatta</p></div>
</div>
<h2>DAILY LESSON PLAN</h2>
<table>
    <tr><th>Teacher</th><td>{{ $p->teacher_name }}</td><th>Date</th><td>{{ $p->plan_date->format('d-m-Y') }}</td></tr>
    <tr><th>Class</th><td>{{ $p->class_name }}</td><th>Subject</th><td>{{ $p->subject }}</td></tr>
    <tr><th>Topic</th><td>{{ $p->topic }}</td><th>Duration</th><td>{{ $p->duration }}</td></tr>
</table>
<table>
    @foreach ($sections as $k => $label)
        @if ($k !== 'reflection' || ! empty($p->reflection))
        <tr><th>{{ $label }}</th><td class="sec">{{ $p->{$k} }}</td></tr>
        @endif
    @endforeach
</table>
<div class="sign"><div>Teacher</div><div>Head Master</div></div>
</body>
</html>

@php $sch = $school->name ?? 'Government Boys Lower Secondary School Garho'; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Monthly Report {{ $label }}</title>
<style>
    @page { size: A4 {{ $view === 'staff' ? 'landscape' : 'portrait' }}; margin: 12mm; }
    body { font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 12px; margin: 0; padding: 12px; }
    h1 { font-size: 18px; margin: 0; text-align: center; } .sub { text-align: center; margin: 2px 0 10px; color: #444; }
    h3 { font-size: 13px; margin: 12px 0 2px; }
    .mr { width: 100%; border-collapse: collapse; margin: 4px 0; }
    .mr th, .mr td { border: 1px solid #555; padding: 3px 6px; text-align: left; }
    .mr th { background: #e8e8e8; } .mr tr.tot td { font-weight: 700; }
    .mr.grid td, .mr.grid th { text-align: center; padding: 2px 3px; font-size: 9px; } .mr.grid td:first-child { text-align: left; white-space: nowrap; }
    .cls { page-break-after: always; } .cls:last-child { page-break-after: auto; }
    .note { font-size: 10.5px; color: #555; }
    .sign { display: flex; justify-content: space-between; margin-top: 36px; } .sign div { border-top: 1px solid #333; width: 180px; text-align: center; padding-top: 2px; }
    .bar { text-align: center; margin-bottom: 10px; } .bar button { padding: 7px 18px; }
    @media print { .bar { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button></div>
<h1>{{ $sch }}</h1>
<div class="sub">Monthly Report ({{ ['summary' => 'Summary', 'students' => 'Students', 'staff' => 'Staff'][$view] }}) &mdash; {{ $label }}@if (! empty($school->semis_code)) &nbsp;|&nbsp; SEMIS Code: {{ $school->semis_code }}@endif</div>
@include('admin.monthly-report._body')
<div class="sign"><div>Prepared by</div><div>{{ ! empty($school->principal_name) ? $school->principal_name : 'Head Master' }}</div></div>
</body>
</html>

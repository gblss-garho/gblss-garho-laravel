@php
    $name = $info->name ?? 'Government Boys Lower Secondary School Garho';
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : asset('images/lc/emblem.jpg');
    $principal = $info->principal_name ?? '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $c->title }} - {{ $c->recipient_name }}</title>
<style>
    @page { size: A4 landscape; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e9e6da; font-family: Georgia, 'Times New Roman', serif; color: #1f2a24; }
    .bar { text-align: center; padding: 10px; font-family: system-ui, sans-serif; }
    .bar button, .bar a { font: inherit; padding: 8px 18px; border-radius: 8px; border: 0; background: #0F5132; color: #fff; text-decoration: none; cursor: pointer; margin: 0 4px; }
    .sheet { width: 297mm; height: 210mm; margin: 0 auto; background: #fffdf6; padding: 9mm; position: relative; }
    .b1 { border: 3mm double #0F5132; height: 100%; padding: 3mm; }
    .b2 { border: 0.6mm solid #DBB43C; height: 100%; text-align: center; padding: 8mm 16mm; display: flex; flex-direction: column; }
    .logo { width: 24mm; height: 24mm; object-fit: contain; margin: 0 auto; }
    .school { font-size: 22pt; font-weight: 700; color: #0F5132; margin: 2mm 0 0; letter-spacing: .5px; }
    .gov { font-size: 11pt; color: #6b6b6b; }
    .title { font-size: 34pt; color: #9a7b14; margin: 6mm 0 2mm; font-variant: small-caps; letter-spacing: 1.5px; }
    .line { width: 60mm; height: 0.6mm; background: #DBB43C; margin: 0 auto 6mm; }
    .pre { font-size: 13pt; font-style: italic; }
    .who { font-size: 30pt; font-weight: 700; color: #0F5132; margin: 4mm 0 1mm; border-bottom: 0.4mm solid #bbb; display: inline-block; padding: 0 12mm 1mm; align-self: center; }
    .des { font-size: 13pt; color: #555; }
    .why { font-size: 15pt; line-height: 1.6; margin: 6mm 12mm 0; }
    .foot { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-start; font-size: 11pt; }
    .sig { width: 62mm; border-top: 0.3mm solid #333; padding-top: 1.5mm; }
    .meta { font-size: 10pt; color: #666; }
    @media print { body { background: none; } .bar { display: none; } .sheet { margin: 0; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print</button> <a href="{{ route('admin.certificates.index', [], false) }}">Back</a></div>
<div class="sheet"><div class="b1"><div class="b2">
    <img class="logo" src="{{ $logo }}" alt="">
    <div class="school">{{ $name }}</div>
    <div class="gov">Education &amp; Literacy Department, Government of Sindh</div>
    <div class="title">{{ $c->title }}</div>
    <div class="line"></div>
    <div class="pre">This certificate is proudly presented to</div>
    <div class="who">{{ $c->recipient_name }}</div>
    @if ($c->designation)<div class="des">{{ $c->designation }}</div>@endif
    <div class="why">{{ $c->reason }}</div>
    <div class="foot">
        <div class="sig">Date: {{ \Illuminate\Support\Carbon::parse($c->issued_on)->format('d F Y') }}<div class="meta">No. {{ $c->serial }}</div></div>
        <div class="sig">{{ $principal ?: 'Head Master' }}<div class="meta">{{ $principal ? 'Head Master' : '' }}</div></div>
    </div>
</div></div></div>
</body>
</html>

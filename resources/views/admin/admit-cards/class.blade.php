<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admit Cards - Class {{ $class }}</title>
<style>
    @page { margin: 14px 18px; }
    body { font-family: DejaVu Sans, sans-serif; color: #1F2A24; font-size: 11px; margin: 0; }
    table { border-collapse: collapse; }
    td { padding: 0; vertical-align: top; }
    .slip { width: 380px; border: 1px solid #C9A227; margin: 0 auto; }
    .hdr { background: #0B3D26; color: #FAF6EC; text-align: center; padding: 9px 16px; }
    .badge { display: inline-block; background: #16553533; border: 1px solid #DBB43C; color: #F0D989; font-size: 9px; font-weight: bold; letter-spacing: 1px; padding: 3px 12px; margin-top: 8px; }
    .row td { border-bottom: 1px dashed #E3DCC7; padding: 3px 0; }
    .lbl { width: 120px; font-weight: bold; color: #0F5132; }
    .foot { padding: 0 16px 9px; font-size: 10px; color: #4A4237; }
    .bar { height: 6px; background: #C9A227; }
</style>
<style>.slip-wrap { margin: 0 auto 16px; page-break-inside: avoid; }</style>
</head>
<body>
{{-- 4 admit cards per A4 page: 2 x 2, with dashed cut lines --}}
@foreach ($students->chunk(4) as $page)
    <table style="width:100%;border-collapse:collapse;@if (! $loop->last)page-break-after:always;@endif">
        @foreach ($page->chunk(2) as $pair)
            <tr>
                @foreach ($pair as $student)
                    <td style="width:50%;height:520px;vertical-align:middle;border:1px dashed #B8B0A0;padding:8px 6px;">
                        @include('admin.admit-cards._slip-small', ['student' => $student, 'school' => $school])
                    </td>
                @endforeach
                @if ($pair->count() < 2)<td style="width:50%;border:1px dashed #B8B0A0;"></td>@endif
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>

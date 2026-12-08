{{-- Smaller admit card for the "4 per A4 page" class print (2 x 2). DomPDF-safe: tables only. Same data as _slip. --}}
@php
    $logo = collect([public_path('images/logo-glow.png'), public_path('images/logo.png'), public_path('images/lc/emblem.jpg')])->first(fn ($f) => is_file($f)) ?: public_path('images/logo.png');
    $logoOk = is_file($logo);
    $examLine = ($school['exam_title'] ?? null) ?: '—';
    $examYear = $school['exam_year'] ?? null;
    $examLine .= $examYear ? ' ('.$examYear.')' : '';
    $class = $student->class.($student->section ? '-'.$student->section : '');
    $photo = (string) \App\Support\PdfPhoto::small($student->photo_url, 340, false, true);
    $photoOk = $photo !== '';
    $rows = [
        ['Exam', $examLine],
        ['Seat No', $student->seat_no],
        ['Name', $student->name],
        ["Father's Name", $student->father_name],
        ['Class', $class],
        ['GR No', $student->gr_number],
    ];
@endphp
<div style="width:330px;border:1px solid #C9A227;background:#fff;margin:0 auto;">
    <table style="width:100%;background:#0B3D26;color:#FAF6EC;"><tr>
        @if ($logoOk)<td style="width:66px;padding:8px 0 8px 10px;vertical-align:middle;"><img src="{{ $logo }}" height="56"></td>@endif
        <td style="text-align:center;vertical-align:middle;padding:8px 10px;">
            <div style="font-weight:bold;font-size:12px;line-height:1.3;">{{ $school['name'] }}</div>
            <div style="font-size:8.5px;color:#F0D989;margin-top:4px;letter-spacing:1px;font-weight:bold;">ADMIT CARD</div>
        </td>
    </tr></table>
    <table style="width:100%;margin-top:10px;"><tr>
        <td style="width:92px;text-align:center;padding:2px 0 0 10px;vertical-align:top;">
            <div style="border:2px solid #DBB43C;padding:2px;width:76px;">
                @if ($photoOk)
                    <img src="{{ $photo }}" width="76" height="90">
                @else
                    <div style="width:76px;height:60px;padding-top:30px;background:#F5F1E6;text-align:center;font-size:26px;color:#0F5132;">{{ mb_strtoupper(mb_substr($student->name ?? '?', 0, 1)) }}</div>
                @endif
            </div>
        </td>
        <td style="padding:0 10px 0 10px;vertical-align:top;">
            <table style="width:100%;">
                @foreach ($rows as [$label, $val])
                    <tr><td style="width:66px;font-weight:bold;color:#0F5132;font-size:9.5px;border-bottom:1px dashed #E3DCC7;padding:5px 0;">{{ $label }}</td><td style="font-size:10px;border-bottom:1px dashed #E3DCC7;padding:5px 0;">{{ $val ?: '—' }}</td></tr>
                @endforeach
            </table>
        </td>
    </tr></table>
    <div style="margin:12px 10px 0;font-size:8.5px;color:#4A4237;line-height:1.5;">
        <b style="color:#0F5132;">Instructions:</b> Bring this card to every paper. Reach the exam hall on time. Do not carry any unfair material.
    </div>
    <table style="width:100%;margin-top:34px;"><tr>
        <td style="width:50%;text-align:center;font-size:8.5px;color:#4A4237;"><div style="border-top:1px solid #8B8371;margin:0 14px;padding-top:3px;">Student</div></td>
        <td style="width:50%;text-align:center;font-size:8.5px;color:#4A4237;"><div style="border-top:1px solid #8B8371;margin:0 14px;padding-top:3px;">Head Master</div></td>
    </tr></table>
    <div style="height:6px;background:#C9A227;margin-top:12px;"></div>
</div>

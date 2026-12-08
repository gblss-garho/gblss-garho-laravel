<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>ID Cards - Class {{ $class }}</title></head>
<body>
@php
    // 4 students per A4 page: each row = front | back, scaled to 80% so two cards sit side by side.
    $k = 0.8;
    $scale = function (string $html) use ($k) {
        $html = preg_replace_callback('/(\d+(?:\.\d+)?)px/', fn ($m) => round($m[1] * $k, 2).'px', $html);

        return preg_replace_callback('/\b(width|height)="(\d+)"/', fn ($m) => $m[1].'="'.round($m[2] * $k).'"', $html);
    };
    $cards = [];
    foreach ($students as $student) {
        $gr = str_pad(trim((string) $student->gr_number), 3, '0', STR_PAD_LEFT);
        $admYear = $student->admission_date ? \Carbon\Carbon::parse($student->admission_date)->year : now()->year;
        $idText = 'GBLSS-GARHO-'.$admYear.'-'.$gr;
        $qr = app(\App\Services\QrCodeService::class)->dataUri($student->ensureQrCode(), 300, 1);
        $html = $scale(view('admin.id-cards._card', ['type' => 'student', 'person' => $student, 'idText' => $idText, 'qr' => $qr, 'public' => $public ?? false, 'school' => $school])->render());
        [$front, $back] = array_pad(explode('<!--BACK-->', $html, 2), 2, '');
        $cards[] = ['front' => $front, 'back' => $back];
    }
@endphp
<style>.card { margin: 0 auto 0 !important; }</style>
@foreach (array_chunk($cards, 4) as $page)
    <table style="width:100%;border-collapse:collapse;@if (! $loop->last)page-break-after:always;@endif">
        @foreach ($page as $c)
            <tr>
                <td style="width:50%;height:262px;vertical-align:middle;padding:0 0 0 4px;">{!! $c['front'] !!}</td>
                <td style="width:50%;height:262px;vertical-align:middle;padding:0 4px 0 0;">{!! '<style>.card{margin:0 auto !important}</style>'.$c['back'] !!}</td>
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>

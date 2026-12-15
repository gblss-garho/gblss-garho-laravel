<?php

namespace App\Http\Controllers;

use App\Services\AttendanceOverview;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Monthly performance report of every staff member: attendance, punctuality, leave, with short bilingual remarks. */
class AdminStaffReportController extends Controller
{
    /** Fewer counted days than this is too little to judge a person by. */
    private const MIN_DAYS = 5;

    private function data(Request $request, AttendanceOverview $ov): array
    {
        $now = Carbon::now();
        $month = (string) $request->query('month', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : $now->format('Y-m');
        $from = Carbon::parse($month.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $staff = $ov->staff($from, $to, $now, 'month');

        $items = [];
        foreach ($staff['rows'] as $r) {
            $counted = $r['present'] + $r['leave'] + $r['absent'];
            $items[] = $r + ['counted' => $counted, 'enough' => $counted >= self::MIN_DAYS, 'remarks' => $this->remarks($r, $counted)];
        }

        return [
            'month' => $month, 'label' => $from->format('F Y'), 'days' => $staff['days'], 'items' => $items,
            'school' => DB::table('school_info')->first(),
            'base' => route('admin.staff-report', [], false),
        ];
    }

    /** @return array<int, array{0:string,1:string,2:string}> tone, English, Sindhi */
    private function remarks(array $r, int $counted): array
    {
        if ($counted < self::MIN_DAYS) {
            return [['mid', "Attendance for this month is not complete yet (only {$counted} day(s) counted).", "هن مهيني جي حاضري اڃا مڪمل ناهي (رڳو {$counted} ڏينهن ڳڻيا ويا آهن)."]];
        }
        $out = [];
        $pct = $r['pct'] ?? 0;
        if ($pct >= 95) {
            $out[] = ['good', 'Excellent attendance.', 'حاضري شاندار آهي.'];
        } elseif ($pct >= 85) {
            $out[] = ['good', 'Good attendance.', 'حاضري سٺي آهي.'];
        } elseif ($pct >= 70) {
            $out[] = ['mid', 'Attendance is average and should improve.', 'حاضري اوسط آهي، بهتر ٿيڻ گهرجي.'];
        } else {
            $out[] = ['bad', 'Attendance is poor; an explanation is required.', 'حاضري ڪمزور آهي؛ وضاحت گهربل آهي.'];
        }
        if ($r['late'] === 0) {
            $out[] = ['good', 'Always on time.', 'هميشه وقت تي پهتو.'];
        } elseif ($r['late'] >= 3) {
            $out[] = ['mid', "Late arrivals: {$r['late']} time(s), {$r['late_minutes']} minutes in total.", "دير سان پهچڻ: {$r['late']} ڀيرا، ڪل {$r['late_minutes']} منٽ."];
        }
        if ($r['leave'] > 0) {
            $out[] = ['mid', "Approved leave: {$r['leave']} day(s).", "منظور ٿيل موڪل: {$r['leave']} ڏينهن."];
        }
        if ($r['absent'] > 0) {
            $out[] = ['bad', "Absent without leave: {$r['absent']} day(s).", "بغير موڪل غير حاضر: {$r['absent']} ڏينهن."];
        }

        return $out;
    }

    public function index(Request $request, AttendanceOverview $ov)
    {
        return view('admin.staff-report.index', $this->data($request, $ov));
    }

    public function print(Request $request, AttendanceOverview $ov)
    {
        $d = $this->data($request, $ov);
        $only = (string) $request->query('teacher', '');
        if ($only !== '') {
            $d['items'] = array_values(array_filter($d['items'], fn ($i) => (string) $i['teacher']->id === $only));
        }
        abort_if(empty($d['items']), 404);

        return view('admin.staff-report.print', $d);
    }
}

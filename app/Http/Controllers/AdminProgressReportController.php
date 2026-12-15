<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\ClassAttendanceReport;
use App\Services\ResultSessionFix;
use App\Support\ResultSheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Monthly progress report of every student: attendance of the month, marks of one exam, short remarks. */
class AdminProgressReportController extends Controller
{
    /** Fewer attendance days than this in a month is too little to judge a child by. */
    private const MIN_DAYS = 5;

    private function data(Request $request, ClassAttendanceReport $rep): array
    {
        $order = ResultSessionFix::ORDER;
        $classes = Student::where('passed_out', false)->distinct()->pluck('class')->filter()->values()->all();
        usort($classes, function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);

            return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
        });
        $class = (string) $request->query('class', $classes[0] ?? '');
        if (! in_array($class, $classes, true)) {
            $class = $classes[0] ?? '';
        }

        $month = (string) $request->query('month', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : Carbon::now()->format('Y-m');
        $from = Carbon::parse($month.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();

        $years = DB::table('student_results')->where('class', $class)->distinct()->orderByDesc('academic_year')->pluck('academic_year')->filter()->values();
        $year = (string) $request->query('year', $years->first() ?? '');
        $exams = DB::table('student_results')->where('class', $class)->where('academic_year', $year)->distinct()->orderBy('exam_type')->pluck('exam_type')->filter()->values();
        $exam = (string) $request->query('exam', '');
        if ($exam !== '' && ! $exams->contains($exam)) {
            $exam = '';
        }

        $students = ResultSheet::sortStudents(Student::where('class', $class)->where('passed_out', false)->get());

        $cur = $class === '' ? null : $rep->build($class, $from, $to, 'month');
        $att = collect($cur['students'] ?? [])->keyBy(fn ($r) => $r['student']->id);
        $days = $cur['summary']['class_days'] ?? 0;
        $pb = $class === '' ? null : $rep->build($class, $from->copy()->subMonthNoOverflow()->startOfMonth(), $from->copy()->subMonthNoOverflow()->endOfMonth(), 'month');
        $prev = collect($pb['students'] ?? [])->keyBy(fn ($r) => $r['student']->id);
        $prevDays = $pb['summary']['class_days'] ?? 0;

        $sheet = null;
        $marks = collect();
        if ($exam !== '') {
            $results = DB::table('student_results')->where('class', $class)->where('academic_year', $year)->where('exam_type', $exam)->get();
            $sheet = ResultSheet::build($students, $results, 100, []);
            $marks = collect($sheet['rows'])->keyBy(fn ($r) => $r['student']->id);
            // position among those who appeared; equal totals share a position
            $pos = 0;
            $n = 0;
            $prevTotal = null;
            foreach (collect($sheet['rows'])->where('appeared', true)->sortByDesc('total') as $r) {
                $n++;
                if ($prevTotal === null || $r['total'] < $prevTotal) {
                    $pos = $n;
                }
                $prevTotal = $r['total'];
                $marks[$r['student']->id] = $r + ['position' => $pos];
            }
        }

        $items = [];
        foreach ($students as $s) {
            $a = $att->get($s->id);
            $p = $prev->get($s->id);
            $m = $marks->get($s->id);
            $items[] = [
                'student' => $s,
                'att' => $a, 'prevPct' => ($days >= self::MIN_DAYS && $prevDays >= self::MIN_DAYS) ? ($p['pct'] ?? null) : null,
                'mark' => $m, 'remarks' => $this->remarks($a, $m, $sheet, $days),
            ];
        }

        return [
            'classes' => $classes, 'class' => $class, 'month' => $month, 'label' => $from->format('F Y'),
            'years' => $years, 'year' => $year, 'exams' => $exams, 'exam' => $exam,
            'items' => $items, 'columns' => $sheet['columns'] ?? [], 'days' => $days, 'enough' => $days >= self::MIN_DAYS,
            'school' => DB::table('school_info')->first(),
            'base' => route('admin.progress-report', [], false),
        ];
    }

    /** Short remarks in English and Sindhi (many parents read Sindhi only). */
    private function remarks(?array $a, ?array $m, ?array $sheet, int $days): array
    {
        $out = [];
        $lvl = $days >= self::MIN_DAYS ? ($a['level'] ?? 'none') : 'few';
        $out[] = match ($lvl) {
            'few' => ['mid', "Attendance for this month is not complete yet (only {$days} day(s) recorded).", "هن مهيني جي حاضري اڃا مڪمل ناهي (رڳو {$days} ڏينهن درج ٿيا آهن)."],
            'regular' => ['good', 'Attendance is regular. Keep it up.', 'حاضري باقاعدي آهي. جاري رکو.'],
            'average' => ['mid', 'Attendance is average and should improve.', 'حاضري اوسط آهي، بهتر ٿيڻ گهرجي.'],
            'irregular' => ['bad', 'Attendance is poor. Parents are requested to send the child daily.', 'حاضري ڪمزور آهي. والدين کي گذارش آهي ته ٻار کي روزانو اسڪول موڪليو.'],
            default => ['mid', 'No attendance was recorded for this month.', 'هن مهيني جي حاضري درج نه ٿي آهي.'],
        };
        if ($m && $m['appeared']) {
            $pct = round($m['pct'], 1);
            $out[] = $m['pass']
                ? ['good', "Passed the exam with {$pct}%.", "امتحان ۾ {$pct}% نمبرن سان پاس ٿيو."]
                : ['bad', 'Did not reach the pass mark; extra effort is needed.', 'پاس ٿيڻ جا نمبر حاصل نه ڪري سگهيو؛ وڌيڪ محنت گهرجي.'];
            $weak = [];
            foreach ($sheet['columns'] as $i => $c) {
                $v = $m['cells'][$i] ?? '';
                if (is_numeric($v) && (float) $v < 40) {
                    $weak[] = $c['label'];
                }
            }
            if ($weak) {
                $list = implode(', ', array_slice($weak, 0, 4));
                $out[] = ['mid', "Needs more attention in: {$list}.", "هنن مضمونن ڏانهن وڌيڪ ڌيان گهرجي: \u{2066}{$list}\u{2069}."];
            }
        }

        return $out;
    }

    public function index(Request $request, ClassAttendanceReport $rep)
    {
        return view('admin.progress-report.index', $this->data($request, $rep));
    }

    public function print(Request $request, ClassAttendanceReport $rep)
    {
        $d = $this->data($request, $rep);
        $only = (string) $request->query('student', '');
        if ($only !== '') {
            $d['items'] = array_values(array_filter($d['items'], fn ($i) => (string) $i['student']->id === $only));
        }
        abort_if(empty($d['items']), 404);

        return view('admin.progress-report.print', $d);
    }
}

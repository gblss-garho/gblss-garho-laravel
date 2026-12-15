<?php

namespace App\Http\Controllers;

use App\Models\LeavingCertificate;
use App\Models\Student;
use App\Services\AttendanceOverview;
use App\Services\ClassAttendanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One-page monthly report for the Head Master: enrolment, attendance (students + staff), leaves, admissions. */
class AdminMonthlyReportController extends Controller
{
    private function data(Request $request, AttendanceOverview $ov): array
    {
        $now = Carbon::now();
        $month = (string) $request->query('month', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : $now->copy()->subMonthNoOverflow()->format('Y-m');
        $from = Carbon::parse($month.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $range = [$from->toDateString(), $to->toDateString()];

        $students = $ov->students($from, $to, 'month');
        $staff = $ov->staff($from, $to, $now, 'month');

        $admitted = Student::whereBetween('admission_date', $range)->get(['class'])->countBy('class')->all();
        $left = 0;
        try {
            $left = LeavingCertificate::whereBetween('leaving_date', $range)->count();
        } catch (\Throwable $e) {
            \Log::warning('Monthly report (left): '.$e->getMessage());
        }

        $count = function (string $table, string $dateCol, ?string $statusCol = null) use ($range) {
            try {
                if (! Schema::hasTable($table)) {
                    return [];
                }
                $q = DB::table($table)->whereBetween($dateCol, $range);

                return $statusCol ? $q->get([$statusCol])->countBy($statusCol)->all() : ['all' => $q->count()];
            } catch (\Throwable $e) {
                \Log::warning("Monthly report ({$table}): ".$e->getMessage());

                return [];
            }
        };

        $view = in_array($request->query('view'), ['students', 'staff'], true) ? $request->query('view') : 'summary';
        $detail = [];
        if ($view === 'students') {
            $rep = app(ClassAttendanceReport::class);
            foreach ($students['rows'] as $r) {
                $b = $rep->build($r['class'], $from, $to, 'month');
                $detail[] = ['class' => $r['class'], 'days' => $b['summary']['class_days'], 'rows' => $b['students']];
            }
        }

        return [
            'view' => $view, 'detail' => $detail,
            'month' => $month, 'label' => $from->format('F Y'), 'from' => $from, 'to' => $to,
            'students' => $students, 'staff' => $staff, 'admitted' => $admitted, 'left' => $left,
            'teacherLeave' => $count('leave_requests', 'date', 'status'),
            'studentLeave' => $count('student_leave_applications', 'leave_date', 'status'),
            'school' => DB::table('school_info')->first(),
            'schoolDays' => count($staff['days']),
            'base' => route('admin.monthly-report', [], false),
        ];
    }

    public function index(Request $request, AttendanceOverview $ov)
    {
        $d = $this->data($request, $ov);

        return view($request->boolean('print') ? 'admin.monthly-report.print' : 'admin.monthly-report.index', $d);
    }

    public function csv(Request $request, AttendanceOverview $ov)
    {
        $d = $this->data($request, $ov);
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Monthly report', $d['label']]);
        fputcsv($out, []);
        fputcsv($out, ['Class', 'Strength', 'Admitted this month', 'Present', 'Absent', 'Leave', 'Attendance %']);
        foreach ($d['students']['rows'] as $r) {
            fputcsv($out, [$r['class'], $r['strength'], $d['admitted'][$r['class']] ?? 0, $r['p'], $r['a'], $r['l'], $r['pct'] ?? '']);
        }
        $t = $d['students']['total'];
        fputcsv($out, ['Total', $t['strength'], array_sum($d['admitted']), $t['p'], $t['a'], $t['l'], $t['pct'] ?? '']);
        fputcsv($out, []);
        fputcsv($out, ['Staff', 'Designation', 'Present', 'Late', 'Leave', 'Absent', 'Attendance %']);
        foreach ($d['staff']['rows'] as $r) {
            fputcsv($out, [$r['teacher']->name, $r['teacher']->designation, $r['present'], $r['late'], $r['leave'], $r['absent'], $r['pct'] ?? '']);
        }
        foreach ($d['detail'] as $cls) {
            fputcsv($out, []);
            fputcsv($out, ['Class '.$cls['class'], 'GR', 'Name', 'Father', 'Present', 'Absent', 'Leave', 'Attendance %']);
            foreach ($cls['rows'] as $i => $r) {
                fputcsv($out, [$i + 1, $r['student']->gr_number, $r['student']->name, $r['student']->father_name, $r['p'], $r['a'], $r['l'], $r['pct'] ?? '']);
            }
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="monthly-report-'.$d['month'].'.csv"',
        ]);
    }
}

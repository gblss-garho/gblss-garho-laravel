<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\ResultSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Result analytics for the head master: pass rate, subject averages and students who need help. */
class AdminResultAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $years = DB::table('student_results')->distinct()->orderByDesc('academic_year')->pluck('academic_year')->filter()->values();
        $exams = DB::table('student_results')->distinct()->orderBy('exam_type')->pluck('exam_type')->filter()->values();

        $latest = DB::table('student_results')->orderByDesc('updated_at')->orderByDesc('id')->first();
        $year = (string) $request->query('year', $latest->academic_year ?? ($years->first() ?? ''));
        $exam = (string) $request->query('exam', $latest->exam_type ?? ($exams->first() ?? ''));

        $classes = DB::table('student_results')->where('academic_year', $year)->where('exam_type', $exam)
            ->distinct()->orderBy('class')->pluck('class')->filter()->values();

        $report = [];
        $schoolSubjects = [];
        foreach ($classes as $class) {
            $students = ResultSheet::sortStudents(Student::where('class', $class)
                ->where(function ($q) {
                    $q->whereNull('passed_out')->orWhere('passed_out', 0);
                })->get());
            $results = DB::table('student_results')->where('class', $class)
                ->where('academic_year', $year)->where('exam_type', $exam)->get();
            $sheet = ResultSheet::build($students, $results, 100, []);
            $rows = collect($sheet['rows']);
            $appeared = $rows->where('appeared', true);

            // subject statistics (numeric marks only)
            $subjects = [];
            foreach ($sheet['columns'] as $ci => $col) {
                $vals = $rows->where('appeared', true)->map(fn ($r) => $r['cells'][$ci])->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);
                if ($vals->isEmpty()) {
                    continue;
                }
                $pass = $vals->filter(fn ($v) => $v >= ResultSheet::SUBJECT_PASS_PERCENT)->count();
                $subjects[] = [
                    'label' => $col['label'], 'n' => $vals->count(), 'avg' => round($vals->avg(), 1),
                    'max' => $vals->max(), 'pass_pct' => round($pass / $vals->count() * 100),
                ];
                $schoolSubjects[$col['label']][] = ['sum' => $vals->sum(), 'n' => $vals->count(), 'pass' => $pass];
            }
            $weak = collect($subjects)->sortBy('avg')->first();
            $strong = collect($subjects)->sortByDesc('avg')->first();

            // students who need help: failed, or passed by less than 7 percentage points
            $help = [];
            foreach ($appeared as $ci => $r) {
                $low = 0;
                foreach ($r['cells'] as $v) {
                    if (is_numeric($v) && (float) $v < ResultSheet::SUBJECT_PASS_PERCENT) {
                        $low++;
                    }
                }
                $border = $r['pass'] && $r['pct'] < ResultSheet::PASS_PERCENT + 7;
                if (! $r['pass'] || $border) {
                    $help[] = [
                        'name' => $r['student']->name, 'gr' => $r['student']->gr_number,
                        'pct' => round($r['pct'], 1), 'low' => $low, 'status' => $r['pass'] ? 'Borderline' : 'Fail',
                    ];
                }
            }
            usort($help, fn ($a, $b) => $a['pct'] <=> $b['pct']);

            $top = $appeared->where('pass', true)->sortByDesc('total')->first();
            $report[] = [
                'class' => $class,
                'roll' => $sheet['stats']['roll'], 'appeared' => $sheet['stats']['appeared'],
                'passed' => $sheet['stats']['passed'],
                'failed' => max(0, $sheet['stats']['appeared'] - $sheet['stats']['passed']),
                'pass_pct' => $sheet['stats']['appeared'] ? round($sheet['stats']['passed'] / $sheet['stats']['appeared'] * 100) : 0,
                'avg_pct' => $appeared->count() ? round($appeared->avg('pct'), 1) : 0,
                'top' => $top ? ['name' => $top['student']->name, 'pct' => round($top['pct'], 1)] : null,
                'weak' => $weak, 'strong' => $strong,
                'subjects' => $subjects, 'help' => $help,
            ];
        }

        $school = [
            'appeared' => array_sum(array_column($report, 'appeared')),
            'passed' => array_sum(array_column($report, 'passed')),
        ];
        $school['failed'] = max(0, $school['appeared'] - $school['passed']);
        $school['pass_pct'] = $school['appeared'] ? round($school['passed'] / $school['appeared'] * 100) : 0;

        $subjectSummary = collect($schoolSubjects)->map(function ($g, $label) {
            $n = array_sum(array_column($g, 'n'));

            return ['label' => $label, 'n' => $n, 'avg' => $n ? round(array_sum(array_column($g, 'sum')) / $n, 1) : 0,
                'pass_pct' => $n ? round(array_sum(array_column($g, 'pass')) / $n * 100) : 0];
        })->sortBy('avg')->values();

        if ($request->boolean('csv')) {
            return $this->csv($report, $year, $exam);
        }

        return view('admin.results.analytics', compact('years', 'exams', 'year', 'exam', 'report', 'school', 'subjectSummary'));
    }

    private function csv(array $report, string $year, string $exam)
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Class', 'Roll', 'Appeared', 'Passed', 'Failed', 'Pass %', 'Average %', 'Weakest subject', 'Strongest subject']);
        foreach ($report as $r) {
            fputcsv($out, [$r['class'], $r['roll'], $r['appeared'], $r['passed'], $r['failed'], $r['pass_pct'], $r['avg_pct'],
                $r['weak']['label'] ?? '', $r['strong']['label'] ?? '']);
        }
        rewind($out);
        $body = stream_get_contents($out);
        fclose($out);

        return response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="result-analytics-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $year.'-'.$exam).'.csv"',
        ]);
    }
}

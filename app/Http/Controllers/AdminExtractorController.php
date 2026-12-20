<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\ResultSessionFix;
use App\Support\ResultSheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Data Extractor: pick a list (results, leaving certificates, appreciation certificates), choose the columns, then preview, download as CSV or print. */
class AdminExtractorController extends Controller
{
    public const SOURCES = ['results' => ['Results', 'نتيجا'], 'leaving' => ['Leaving Certificates', 'اسڪول ڇڏڻ جا سرٽيفڪيٽ'], 'appreciation' => ['Appreciation Certificates', 'تعريفي سرٽيفڪيٽ']];

    /** key => [English, Sindhi, ticked by default]. Date columns are listed in DATES. */
    public const RESULT_COLS = [
        'gr_number' => ['GR No', 'جي آر نمبر', 1], 'name' => ['Name', 'نالو', 1], 'father_name' => ['Father Name', 'پيءُ جو نالو', 1], 'class' => ['Class', 'ڪلاس', 0],
        'gender' => ['Gender', 'جنس', 0], 'guardian_phone' => ['Phone', 'فون', 0], 'marks' => ['Subject-wise marks', 'مضمونن جا نمبر', 1],
        'total' => ['Total', 'ڪل', 1], 'pct' => ['Percentage', 'سيڪڙو', 1], 'result' => ['Result', 'نتيجو', 1], 'position' => ['Position', 'پوزيشن', 1],
    ];
    public const LEAVING_COLS = [
        'serial_no' => ['Serial No', 'سيريل نمبر', 1], 'gr_number' => ['GR No', 'جي آر نمبر', 1], 'name' => ['Name', 'نالو', 1], 'father_name' => ['Father Name', 'پيءُ جو نالو', 1],
        'dob' => ['Date of birth', 'تاريخ ولادت', 1], 'caste' => ['Caste', 'ذات', 0], 'religion' => ['Religion', 'مذهب', 0], 'place_of_birth' => ['Place of birth', 'ڄمڻ جي جڳهه', 0],
        'admission_date' => ['Admission date', 'داخلا جي تاريخ', 1], 'admitted_class' => ['Admitted class', 'داخلا ڪلاس', 0], 'passed_class' => ['Passed class', 'پاس ڪيل ڪلاس', 1],
        'year' => ['Year', 'سال', 1], 'progress' => ['Progress', 'ترقي', 0], 'conduct' => ['Conduct', 'چال چلت', 0], 'dues' => ['Dues', 'واجبات', 0], 'reason' => ['Reason', 'سبب', 0],
        'remarks' => ['Remarks', 'ريمارڪس', 0], 'last_school' => ['Last school', 'اڳئين اسڪول', 0], 'leaving_date' => ['Leaving date', 'ڇڏڻ جي تاريخ', 1], 'issue_date' => ['Issue date', 'جاري ٿيڻ جي تاريخ', 1],
    ];
    public const APPR_COLS = [
        'serial' => ['Serial No', 'سيريل نمبر', 1], 'recipient_name' => ['Recipient', 'وصول ڪندڙ', 1], 'designation' => ['Designation', 'عهدو', 1],
        'title' => ['Title', 'عنوان', 1], 'reason' => ['Reason', 'سبب', 1], 'issued_on' => ['Issued on', 'جاري ڪرڻ جي تاريخ', 1],
    ];
    private const DATES = ['dob', 'admission_date', 'leaving_date', 'issue_date', 'issued_on'];

    private function cols(string $src): array
    {
        return match ($src) {
            'results' => self::RESULT_COLS, 'leaving' => self::LEAVING_COLS, default => self::APPR_COLS,
        };
    }

    private function src(Request $r): string
    {
        return array_key_exists((string) $r->query('src'), self::SOURCES) ? (string) $r->query('src') : 'results';
    }

    private function classes(): array
    {
        $order = ResultSessionFix::ORDER;
        $classes = Student::where('passed_out', false)->distinct()->pluck('class')->filter()->values()->all();
        usort($classes, function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);

            return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
        });

        return $classes;
    }

    private function num($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
    }

    private function date($v): string
    {
        try {
            return $v ? Carbon::parse($v)->format('d-m-Y') : '';
        } catch (\Throwable $e) {
            return (string) $v;
        }
    }

    /** @return array{title:string,note:string,headers:array,rows:array,error:?string} */
    private function dataset(Request $r, string $src): array
    {
        $defs = $this->cols($src);
        $picked = $r->query('go') ? array_values(array_intersect(array_keys($defs), (array) $r->query('cols', []))) : array_keys(array_filter($defs, fn ($d) => $d[2]));
        $out = ['title' => self::SOURCES[$src][0], 'note' => '', 'headers' => [], 'rows' => [], 'error' => null, 'picked' => $picked];
        if (! $picked) {
            $out['error'] = 'Select at least one column. / گهٽ ۾ گهٽ هڪ ڪالم چونڊيو.';

            return $out;
        }

        if ($src === 'results') {
            $class = (string) $r->query('class', '');
            $year = (string) $r->query('year', '');
            $exam = (string) $r->query('exam', '');
            if ($class === '' || $year === '' || $exam === '') {
                $out['error'] = 'Select Class, Year and Exam. / ڪلاس، سال ۽ امتحان ٽيئي چونڊيو.';

                return $out;
            }
            $students = ResultSheet::sortStudents(Student::where('class', $class)->where('passed_out', false)->get());
            $results = DB::table('student_results')->where('class', $class)->where('academic_year', $year)->where('exam_type', $exam)->get();
            $sheet = ResultSheet::build($students, $results, 100, []);
            $rows = collect($sheet['rows']);
            $position = [];
            $pos = 0;
            $n = 0;
            $prevTotal = null;
            foreach ($rows->where('appeared', true)->sortByDesc('total') as $row) {
                $n++;
                if ($prevTotal === null || $row['total'] < $prevTotal) {
                    $pos = $n;
                }
                $prevTotal = $row['total'];
                $position[$row['student']->id] = $pos;
            }
            $out['title'] = "Result — Class $class, $exam, $year";
            $out['note'] = $rows->count().' students';
            $headers = ['Sr'];
            foreach ($picked as $k) {
                if ($k === 'marks') {
                    foreach ($sheet['columns'] as $c) {
                        $headers[] = $c['label'];
                    }
                } else {
                    $headers[] = $defs[$k][0];
                }
            }
            $out['headers'] = $headers;
            foreach ($rows as $i => $row) {
                $st = $row['student'];
                $line = [$i + 1];
                foreach ($picked as $k) {
                    $line = array_merge($line, match ($k) {
                        'marks' => array_map(fn ($c) => $c === null ? 'A' : ($c === '' ? '' : $this->num($c)), $row['cells']),
                        'total' => [$row['appeared'] ? $this->num($row['total']) : ''],
                        'pct' => [$row['appeared'] ? $this->num($row['pct']) : ''],
                        'result' => [$row['appeared'] ? ($row['pass'] ? 'Pass' : 'Fail') : 'Not appeared'],
                        'position' => [$position[$st->id] ?? ''],
                        'gender' => [['M' => 'Boy', 'F' => 'Girl'][$st->gender ?? ''] ?? ''],
                        default => [(string) ($st->{$k} ?? '')],
                    });
                }
                $out['rows'][] = $line;
            }

            return $out;
        }

        $headers = array_map(fn ($k) => $defs[$k][0], $picked);
        if ($src === 'leaving') {
            $q = DB::table('leaving_certificates');
            if (($y = trim((string) $r->query('year', ''))) !== '') {
                $q->where('year', $y);
            }
            if (($c = trim((string) $r->query('passed_class', ''))) !== '') {
                $q->where('passed_class', $c);
            }
            $q = $this->dateRange($q, $r, 'issue_date');
            $items = $q->orderBy('serial_no')->orderBy('name')->get();
        } else {
            if (! Schema::hasTable('appreciation_certificates')) {
                $out['error'] = 'No Appreciation Certificate has been made yet. / اڃا ڪو تعريفي سرٽيفڪيٽ ناهي ٺهيو.';

                return $out;
            }
            $items = $this->dateRange(DB::table('appreciation_certificates'), $r, 'issued_on')->orderBy('issued_on')->orderBy('id')->get();
        }
        $out['note'] = $items->count().' certificates';
        $out['headers'] = array_merge(['Sr'], $headers);
        foreach ($items as $i => $row) {
            $line = [$i + 1];
            foreach ($picked as $k) {
                $line[] = in_array($k, self::DATES, true) ? $this->date($row->{$k} ?? null) : (string) ($row->{$k} ?? '');
            }
            $out['rows'][] = $line;
        }

        return $out;
    }

    private function dateRange($q, Request $r, string $col)
    {
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query($k))) {
                $q->where($col, $op, (string) $r->query($k));
            }
        }

        return $q;
    }

    public function index(Request $request)
    {
        $src = $this->src($request);
        $data = ['src' => $src, 'sources' => self::SOURCES, 'defs' => $this->cols($src), 'go' => (bool) $request->query('go'), 'q' => $request->query()];
        $data['classes'] = $this->classes();
        $data['years'] = DB::table('student_results')->distinct()->orderByDesc('academic_year')->pluck('academic_year')->filter()->values();
        $data['exams'] = DB::table('student_results')->distinct()->orderBy('exam_type')->pluck('exam_type')->filter()->values();
        $data['lcYears'] = DB::table('leaving_certificates')->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $data['lcClasses'] = DB::table('leaving_certificates')->whereNotNull('passed_class')->distinct()->orderBy('passed_class')->pluck('passed_class');
        $data['set'] = $data['go'] ? $this->dataset($request, $src) : null;
        $data['picked'] = $data['set']['picked'] ?? array_keys(array_filter($this->cols($src), fn ($d) => $d[2]));

        return view('admin.extractor.index', $data);
    }

    public function csv(Request $request)
    {
        $set = $this->dataset($request, $this->src($request));
        abort_if($set['error'], 422, (string) $set['error']);
        $name = 'extract-'.$this->src($request).'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($set) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");   // BOM so that Excel reads Sindhi / Urdu text correctly
            $safe = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v;
            fputcsv($f, $set['headers']);
            foreach ($set['rows'] as $row) {
                fputcsv($f, array_map($safe, $row));
            }
            fclose($f);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request)
    {
        $set = $this->dataset($request, $this->src($request));
        abort_if($set['error'], 422, (string) $set['error']);

        return view('admin.extractor.print', ['set' => $set, 'school' => DB::table('school_info')->first()]);
    }
}

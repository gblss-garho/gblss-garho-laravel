<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\ResultSheet;
use Illuminate\Support\Facades\DB;

class ResultsController extends Controller
{
    private array $classes = ['VI', 'VII', 'VIII'];

    public const EXAM_TYPES = ['Monthly Test', 'Terminal Examination', 'Annual Examination'];

    private const STANDARD_SUBJECTS = ['English', 'Mathematics', 'General Science', 'Social Studies', 'Islamiat', 'Arabic', 'Drawing', 'Sindhi', 'Urdu', 'Computer', 'Home Economics'];

    /** The school year starts in April: December 2026 is 2026-2027, February 2027 is still 2026-2027. */
    public static function currentYear(): string
    {
        $y = (int) date('Y');

        return (int) date('n') >= 4 ? $y.'-'.($y + 1) : ($y - 1).'-'.$y;
    }

    /** Subjects of a class, never "All". */
    private function classSubjects(string $class): \Illuminate\Support\Collection
    {
        $subjects = DB::table('textbooks')->where('class_name', $class)->pluck('subject')
            ->filter(fn ($x) => ResultSheet::isReal($x))->map(fn ($x) => trim($x))->unique()->values();

        return $subjects->isEmpty() ? collect(self::STANDARD_SUBJECTS) : $subjects;
    }

    /** The class subjects a teacher is assigned (matched by subject, not by spelling); empty for admin / no assignment. */
    private function mySubjects(string $class): \Illuminate\Support\Collection
    {
        $user = auth()->user();
        if (! $user || $user->role !== 'teacher') {
            return collect();
        }
        $teacher = \App\Models\Teacher::where('user_id', $user->id)->first();
        if (! $teacher) {
            return collect();
        }
        $mine = \App\Models\TeachingAssignment::where('teacher_id', $teacher->id)->where('class_name', $class)->pluck('subject')
            ->map(fn ($x) => ResultSheet::key($x))->all();

        return $this->classSubjects($class)->filter(fn ($x) => in_array(ResultSheet::key($x), $mine, true))->values();
    }

    private function examTypes(string $current): array
    {
        return in_array($current, self::EXAM_TYPES, true) ? self::EXAM_TYPES : array_merge(self::EXAM_TYPES, [$current]);
    }

    public function index(Request $request)
    {
        $class = $request->get('class', 'VI');
        $academicYear = $request->get('academic_year', self::currentYear());
        $examType = $request->get('exam_type', 'Terminal Examination');

        $students = DB::table('students')
            ->where('class', $class)
            ->where(function ($q) {
                $q->whereNull('passed_out')->orWhere('passed_out', 0);
            })
            ->get();
        $students = ResultSheet::sortStudents($students);

        // everybody may enter any subject (the teachers share the work); a teacher's own subjects are listed first
        $subjects = $this->classSubjects($class);
        $mine = $this->mySubjects($class);
        $others = $subjects->reject(fn ($x) => $mine->contains($x))->values();
        $subject = (string) $request->get('subject', '');
        if (! $subjects->contains($subject)) {
            $subject = (string) ($mine->first() ?? $subjects->first());     // "All" or a typo can never be the subject
        }

        $existingScores = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->where('subject', $subject)
            ->pluck('score', 'student_id');

        $examTypes = $this->examTypes($examType);

        return view('results.index', compact(
            'class',
            'academicYear',
            'examType',
            'subject',
            'students',
            'subjects',
            'mine',
            'others',
            'existingScores',
            'examTypes'
        ))->with('classes', $this->classes);
    }

    public function saveMarks(Request $request)
    {
        $data = $request->validate([
            'class' => 'required|string|max:20',
            'academic_year' => 'required|string|max:30',
            'exam_type' => 'required|string|max:60',
            'subject' => 'required|string|max:120',
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0|max:1000',
        ]);

        if (! $this->classSubjects($data['class'])->contains($data['subject'])) {
            return back()->withInput()->with('error', 'هي مضمون هن ڪلاس جو ناهي: '.$data['subject'].'. مٿان مضمون چونڊي ٻيهر ڪوشش ڪريو.');
        }

        $now = now();
        $scores = $data['scores'] ?? [];

        DB::transaction(function () use ($data, $scores, $now) {
            foreach ($scores as $studentId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $existing = DB::table('student_results')
                    ->where('student_id', $studentId)
                    ->where('academic_year', $data['academic_year'])
                    ->where('class', $data['class'])
                    ->where('exam_type', $data['exam_type'])
                    ->where('subject', $data['subject'])
                    ->first();

                if ($existing) {
                    DB::table('student_results')
                        ->where('id', $existing->id)
                        ->update([
                            'score' => $score,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('student_results')->insert([
                        'student_id' => $studentId,
                        'academic_year' => $data['academic_year'],
                        'class' => $data['class'],
                        'exam_type' => $data['exam_type'],
                        'subject' => $data['subject'],
                        'score' => $score,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });

        return redirect()->route('results.index', [
            'class' => $data['class'],
            'academic_year' => $data['academic_year'],
            'exam_type' => $data['exam_type'],
            'subject' => $data['subject'],
        ])->with('success', 'Marks saved successfully.');
    }

    public function printGazette(Request $request)
    {
        $class = $request->get('class', 'VI');
        // without a year / exam in the link (teacher dashboard tile) show the latest marks entered for this class
        $latest = DB::table('student_results')->where('class', $class)->orderByDesc('updated_at')->orderByDesc('id')->first();
        $academicYear = $request->get('academic_year', $latest->academic_year ?? self::currentYear());
        $examType = $request->get('exam_type', $latest->exam_type ?? 'Terminal Examination');
        $perSubject = max(1, (float) $request->get('max', 100));

        $students = \App\Models\Student::where('class', $class)
            ->where(function ($q) {
                $q->whereNull('passed_out')->orWhere('passed_out', 0);
            })
            ->get();
        $students = ResultSheet::sortStudents($students);

        $results = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->get();

        $onlyEntered = $request->boolean('entered');
        $all = $onlyEntered || $results->isEmpty() ? [] : $this->classSubjects($class)->all();
        $sheet = ResultSheet::build($students, $results, $perSubject, $all);

        $examTypes = $this->examTypes($examType);
        $classes = $this->classes;

        return view('results.gazette', compact('class', 'academicYear', 'examType', 'sheet', 'examTypes', 'classes', 'perSubject', 'onlyEntered'));
    }

    /** Individual result cards (two per A4 page) of a whole class, or of one student (?student=id). */
    public function printCards(Request $request)
    {
        $class = (string) $request->get('class', 'VI');
        abort_unless(in_array($class, $this->classes, true), 404);
        $latest = DB::table('student_results')->where('class', $class)->orderByDesc('updated_at')->orderByDesc('id')->first();
        $academicYear = (string) $request->get('academic_year', $latest->academic_year ?? self::currentYear());
        $examType = (string) $request->get('exam_type', $latest->exam_type ?? 'Terminal Examination');
        $perSubject = max(1, (float) $request->get('max', 100));

        $students = $this->activeStudents($class);
        $results = DB::table('student_results')->where('class', $class)
            ->where('academic_year', $academicYear)->where('exam_type', $examType)->get();
        $sheet = ResultSheet::build($students, $results, $perSubject);

        $rows = collect($sheet['rows']);
        if ($request->filled('student')) {
            $rows = $rows->filter(fn ($r) => (string) $r['student']->id === (string) $request->get('student'))->values();
        } else {
            // a student with no marks in any subject has nothing to print
            $rows = $rows->filter(fn ($r) => $r['appeared'])->values();
        }
        // only the subjects whose marks were entered
        $cols = [];
        foreach ($sheet['columns'] as $i => $c) {
            if (collect($sheet['rows'])->contains(fn ($r) => $r['cells'][$i] !== '')) {
                $cols[$i] = $c;
            }
        }

        return view('results.cards', [
            'class' => $class, 'academicYear' => $academicYear, 'examType' => $examType, 'perSubject' => $perSubject,
            'rows' => $rows, 'cols' => $cols, 'max' => $sheet['max'], 'classes' => $this->classes, 'examTypes' => $this->examTypes($examType),
            'subjectPass' => ResultSheet::SUBJECT_PASS_PERCENT,
        ]);
    }

    /** Year and exam from the link, otherwise those of the latest marks entered. */
    private function period(Request $request): array
    {
        $latest = DB::table('student_results')->orderByDesc('updated_at')->orderByDesc('id')->first();

        return [
            (string) $request->get('academic_year', $latest->academic_year ?? self::currentYear()),
            (string) $request->get('exam_type', $latest->exam_type ?? 'Terminal Examination'),
        ];
    }

    private function activeStudents(string $class): \Illuminate\Support\Collection
    {
        return ResultSheet::sortStudents(\App\Models\Student::where('class', $class)
            ->where(function ($q) {
                $q->whereNull('passed_out')->orWhere('passed_out', 0);
            })->get());
    }

    /** One entry per class + subject: a teacher's own assignments, or every class subject for admin / no assignment. */
    private function paperList(): array
    {
        $list = [];
        foreach ($this->classes as $class) {
            foreach ($this->mySubjects($class) as $subject) {
                $list[] = ['class' => $class, 'subject' => $subject];
            }
        }
        if ($list) {
            return [$list, true];
        }
        foreach ($this->classes as $class) {
            foreach ($this->classSubjects($class) as $subject) {
                $list[] = ['class' => $class, 'subject' => $subject];
            }
        }

        return [$list, false];
    }

    /** "Mere Results": every class + subject with its progress and its own print button. */
    public function myResults(Request $request)
    {
        [$academicYear, $examType] = $this->period($request);
        [$list, $own] = $this->paperList();

        $done = DB::table('student_results')->where('academic_year', $academicYear)->where('exam_type', $examType)->get()
            ->groupBy('class');
        $roll = [];
        foreach ($list as &$item) {
            $class = $item['class'];
            $roll[$class] ??= $this->activeStudents($class)->pluck('id')->flip();
            $key = ResultSheet::key($item['subject']);
            $item['done'] = ($done[$class] ?? collect())
                ->filter(fn ($r) => ResultSheet::key($r->subject) === $key && $roll[$class]->has($r->student_id))
                ->pluck('student_id')->unique()->count();
            $item['of'] = $roll[$class]->count();
        }
        unset($item);

        $examTypes = $this->examTypes($examType);

        return view('results.mine', compact('list', 'own', 'academicYear', 'examType', 'examTypes'));
    }

    /** Printable result of one class + subject, or (without them) of all the teacher's subjects, one after another. */
    public function printSubject(Request $request)
    {
        [$academicYear, $examType] = $this->period($request);
        $perSubject = max(1, (float) $request->get('max', 100));
        $class = (string) $request->get('class', '');
        $subject = (string) $request->get('subject', '');

        if ($class !== '' && $subject !== '') {
            abort_unless(in_array($class, $this->classes, true) && $this->classSubjects($class)->contains($subject), 404);
            $list = [['class' => $class, 'subject' => $subject]];
        } else {
            [$list] = $this->paperList();
            if ($class !== '') {
                $list = array_values(array_filter($list, fn ($x) => $x['class'] === $class));
            }
        }

        $sheets = [];
        foreach ($list as $item) {
            $key = ResultSheet::key($item['subject']);
            $scores = DB::table('student_results')->where('class', $item['class'])
                ->where('academic_year', $academicYear)->where('exam_type', $examType)->orderBy('updated_at')->get()
                ->filter(fn ($r) => ResultSheet::isReal($r->subject) && ResultSheet::key($r->subject) === $key)
                ->pluck('score', 'student_id');
            $students = $this->activeStudents($item['class']);
            $mine = $students->filter(fn ($s) => $scores->has($s->id));
            // printing everything: leave out subjects that have no marks yet
            if (count($list) > 1 && $mine->isEmpty()) {
                continue;
            }
            $passedMarks = [];
            foreach ($mine as $s) {
                if ((float) $scores[$s->id] / $perSubject * 100 >= ResultSheet::SUBJECT_PASS_PERCENT) {
                    $passedMarks[$s->id] = $scores[$s->id];
                }
            }
            $passed = count($passedMarks);
            $teacher = \App\Models\TeachingAssignment::with('teacher:id,name')->where('class_name', $item['class'])->get()
                ->first(fn ($a) => ResultSheet::key($a->subject) === $key)?->teacher?->name;

            $sheets[] = $item + [
                'students' => $students, 'scores' => $scores, 'teacher' => $teacher,
                'appeared' => $mine->count(), 'passed' => $passed, 'ranks' => ResultSheet::topRanks($passedMarks),
            ];
        }

        return view('results.subject', compact('sheets', 'academicYear', 'examType', 'perSubject'));
    }
}

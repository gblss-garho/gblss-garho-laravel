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
            ->orderByRaw("gr_number LIKE 'P-%'")->orderByRaw('CAST(gr_number AS UNSIGNED)')
            ->orderBy('id')
            ->get();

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
            return back()->withInput()->with('error', 'Ye subject is class ka nahi hai: '.$data['subject'].'. Upar se subject chun kar dobara try karen.');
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
            ->orderByRaw("gr_number LIKE 'P-%'")->orderByRaw('CAST(gr_number AS UNSIGNED)')
            ->orderBy('id')
            ->get();

        $results = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->get();

        $sheet = ResultSheet::build($students, $results, $perSubject);

        $examTypes = $this->examTypes($examType);
        $classes = $this->classes;

        return view('results.gazette', compact('class', 'academicYear', 'examType', 'sheet', 'examTypes', 'classes'));
    }
}

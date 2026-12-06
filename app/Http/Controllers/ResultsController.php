<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResultsController extends Controller
{
    private array $classes = ['VI', 'VII', 'VIII'];

    public function index(Request $request)
    {
        $class = $request->get('class', 'VI');
        $academicYear = $request->get('academic_year', date('Y') . '-' . (date('Y') + 1));
        $examType = $request->get('exam_type', 'Monthly Test');
        $subject = $request->get('subject', '');

        $students = DB::table('students')
            ->where('class', $class)
            ->where(function ($q) {
                $q->whereNull('passed_out')->orWhere('passed_out', 0);
            })
            ->orderBy('gr_number')
            ->orderBy('id')
            ->get();

        $subjects = DB::table('textbooks')
            ->where('class_name', $class)
            ->pluck('subject')
            ->unique()
            ->values();

        if ($subjects->isEmpty()) {
            $subjects = collect([
                'سائنس (Science)',
                'رياضي (Mathematics)',
                'سماجي اڀياس (Social Studies)',
                'اسلاميات (Islamiat)',
                'سنڌي (Sindhi)',
                'اردو (Urdu)',
                'English',
            ]);
        }

        if ($subject === '' && $subjects->isNotEmpty()) {
            $subject = $subjects->first();
        }

        $existingScores = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->where('subject', $subject)
            ->pluck('score', 'student_id');

        $gazetteRows = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->get()
            ->groupBy('student_id');

        return view('results.index', compact(
            'class',
            'academicYear',
            'examType',
            'subject',
            'students',
            'subjects',
            'existingScores',
            'gazetteRows'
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
        $academicYear = $request->get('academic_year', date('Y') . '-' . (date('Y') + 1));
        $examType = $request->get('exam_type', 'Monthly Test');
        $perSubject = max(1, (float) $request->get('max', 100));

        $students = \App\Models\Student::where('class', $class)
            ->where(function ($q) {
                $q->whereNull('passed_out')->orWhere('passed_out', 0);
            })
            ->orderByRaw('CAST(gr_number AS UNSIGNED)')
            ->orderBy('id')
            ->get();

        $results = DB::table('student_results')
            ->where('class', $class)
            ->where('academic_year', $academicYear)
            ->where('exam_type', $examType)
            ->get();

        $sheet = \App\Support\ResultSheet::build($students, $results, $perSubject);

        return view('results.gazette', compact('class', 'academicYear', 'examType', 'sheet'));
    }
}

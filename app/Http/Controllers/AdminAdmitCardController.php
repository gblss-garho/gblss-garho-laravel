<?php

namespace App\Http\Controllers;

use App\Models\SchoolInfo;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAdmitCardController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $students = Student::query()
            ->where('passed_out', false)
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('gr_number', 'like', "%{$q}%");
            }))
            ->orderBy('class')->orderByRaw('CAST(gr_number AS UNSIGNED)')
            ->get();
        $classes = Student::query()->where('passed_out', false)->whereNotNull('class')->distinct()->orderBy('class')->pluck('class');

        $selected = (string) $request->query('class', '');
        $grid = collect();
        if ($selected !== '' && $classes->contains($selected)) {
            $grid = Student::query()->where('passed_out', false)->where('class', $selected)->orderByRaw('CAST(gr_number AS UNSIGNED)')->get();
        }
        $school = \App\Support\CardData::school();

        return view('admin.admit-cards.index', compact('students', 'q', 'classes', 'selected', 'grid', 'school'));
    }

    /** Give seat numbers: only to students without one, or (reset) renumber the class from the start. */
    public function seats(Request $request, \App\Services\SeatNumbers $seats)
    {
        $class = (string) $request->input('class', '');
        $reset = $request->boolean('reset');
        abort_unless(isset(\App\Services\SeatNumbers::BASE[$class]), 422);
        $r = $seats->assign($class, $reset);
        $msg = $r['assigned'].' students ko seat number lag gaya.';
        if ($r['overflow'] > 0) {
            $msg .= ' '.$r['overflow'].' students not numbered because this class has more than 99 students. / شاگردن کي نمبر نه لڳو ڇاڪاڻ ته هن ڪلاس ۾ 99 کان وڌيڪ شاگرد آهن.';
        }

        return redirect(route('admin.admit-cards.index', ['class' => $class], false))->with('status', $msg);
    }

    /** Exam attendance sheets (25 candidates per A4 page) from the active students; seat numbers are given first if missing. */
    public function attendanceSheets(Request $request, \App\Services\SeatNumbers $seats)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);
        $data = $request->validate([
            'class' => ['nullable', 'string', 'max:10'],
            'subject' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date'],
        ]);
        $classes = array_keys(\App\Services\SeatNumbers::BASE);
        $only = (string) ($data['class'] ?? '');
        if ($only !== '' && $only !== 'all') {
            abort_unless(in_array($only, $classes, true), 422);
            $classes = [$only];
        }
        $pages = [];
        foreach ($classes as $class) {
            $seats->assign($class);
            $students = Student::query()->where('passed_out', false)->where('class', $class)
                ->orderBy('seat_no')->orderByRaw('CAST(gr_number AS UNSIGNED)')->get();
            \App\Support\GenderGuess::fill($students);
            foreach ($students->chunk(25) as $chunk) {
                $pages[] = ['class' => $class, 'students' => $chunk->values(), 'start' => count($pages) ? null : 0];
            }
        }
        abort_if(! $pages, 404);
        // serial numbers restart for every class
        $run = [];
        foreach ($pages as $i => $p) {
            $run[$p['class']] = $run[$p['class']] ?? 0;
            $pages[$i]['start'] = $run[$p['class']];
            $run[$p['class']] += $p['students']->count();
        }
        $school = $this->schoolHeader();
        $school['code'] = SchoolInfo::first()?->semis_code ?: '404030082';
        $subject = trim((string) ($data['subject'] ?? ''));
        $date = ! empty($data['date']) ? \Illuminate\Support\Carbon::parse($data['date'])->format('d-m-Y') : '';

        return Pdf::loadView('admin.admit-cards.attendance-sheet', compact('pages', 'school', 'subject', 'date'))
            ->setPaper('a4')
            ->stream('attendance-sheets.pdf')
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    public function pdf(Student $student)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);
        $school = $this->schoolHeader();
        return Pdf::loadView('admin.admit-cards.student', compact('student', 'school'))
            ->setPaper('a4')
            ->stream('admit-card-'.($student->gr_number ?: $student->id).'.pdf')
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /** All admit cards of one class on one PDF (old site: "Print All"). */
    public function classPdf(string $class)
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(180);
        $school = $this->schoolHeader();
        $students = Student::query()
            ->where('passed_out', false)
            ->where('class', $class)
            ->orderByRaw('CAST(gr_number AS UNSIGNED)')
            ->get();
        abort_if($students->isEmpty(), 404);

        return Pdf::loadView('admin.admit-cards.class', compact('students', 'school', 'class'))
            ->setPaper('a4')
            ->stream('admit-cards-class-'.$class.'.pdf')
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    private function schoolHeader(): array
    {
        $info = SchoolInfo::first();
        $name = $info?->name ?: 'Government Boys Lower Secondary School Garho';
        $address = $info?->address ?: 'Taluka Ketibunder, District Thatta, Sindh, Pakistan';
        return ['name' => $name, 'address' => $address, 'exam_title' => $info?->current_exam_title, 'exam_year' => $info?->current_exam_year];
    }
}

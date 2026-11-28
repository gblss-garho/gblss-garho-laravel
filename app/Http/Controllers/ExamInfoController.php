<?php

namespace App\Http\Controllers;

use App\Models\DateSheet;
use App\Models\Syllabus;
use App\Services\TimetableService;
use Illuminate\Http\Request;

/** Public pages: published date sheets and class-wise syllabus. */
class ExamInfoController extends Controller
{
    public function dateSheet(Request $r)
    {
        $class = TimetableService::validClass((string) $r->query('class'));
        $sheets = DateSheet::where('published', true)->with('entries')->orderByDesc('id')->get();

        return view('pages.date-sheet', [
            'sheets' => $sheets, 'class' => $class, 'classes' => TimetableService::CLASSES,
            'today' => now('Asia/Karachi')->toDateString(),
        ]);
    }

    public function syllabus(Request $r)
    {
        $class = TimetableService::validClass((string) $r->query('class')) ?? TimetableService::CLASSES[0];
        $term = in_array((string) $r->query('term'), Syllabus::TERMS, true) ? (string) $r->query('term') : null;

        $items = Syllabus::where('class_name', $class)
            ->when($term, fn ($q) => $q->where('term', $term))
            ->orderBy('subject')->orderBy('term')->get();

        return view('pages.syllabus', ['items' => $items, 'class' => $class, 'term' => $term, 'classes' => TimetableService::CLASSES, 'terms' => Syllabus::TERMS]);
    }
}

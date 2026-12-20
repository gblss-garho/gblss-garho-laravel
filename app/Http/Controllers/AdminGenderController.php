<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\GenderGuess;
use Illuminate\Http\Request;

/** One page to check / correct the boy-girl guess (made from the names) for a whole class. */
class AdminGenderController extends Controller
{
    public function index(Request $request)
    {
        $classes = Student::where('passed_out', false)->distinct()->orderBy('class')->pluck('class')->filter()->values();
        $class = (string) $request->query('class', $classes[0] ?? '');
        $students = $class === '' ? collect() : Student::where('passed_out', false)->where('class', $class)->orderByRaw('CAST(gr_number AS UNSIGNED)')->orderBy('name')->get();
        GenderGuess::fill($students);
        $unknown = $students->filter(fn ($s) => ! $s->gender)->count();

        return view('admin.gender-check', ['classes' => $classes, 'class' => $class, 'students' => $students, 'unknown' => $unknown]);
    }

    public function save(Request $request)
    {
        $d = $request->validate(['class' => 'required|string', 'gender' => 'nullable|array', 'gender.*' => 'nullable|in:M,F']);
        $n = 0;
        foreach (Student::where('passed_out', false)->where('class', $d['class'])->get() as $s) {
            if (! array_key_exists($s->id, $d['gender'] ?? [])) {
                continue;
            }
            $g = $d['gender'][$s->id] ?: null;
            if ($s->gender !== $g) {
                $s->update(['gender' => $g]);
                $n++;
            }
        }

        return redirect(route('admin.gender', ['class' => $d['class']], false))->with('success', $n.' students\' gender saved. / شاگردن جي جنس محفوظ ٿي وئي.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LessonPlanController extends Controller
{
    private function ready(): bool
    {
        return Schema::hasTable('lesson_plans');
    }

    /** class => [subjects] taken from this teacher's teaching assignments. */
    private function subjectMap(): array
    {
        $t = auth()->user()->teacher;
        if (! $t) {
            return [];
        }
        $map = [];
        foreach (TeachingAssignment::where('teacher_id', $t->id)->get() as $a) {
            $map[(string) $a->class_name][] = (string) $a->subject;
        }
        return array_map(fn ($s) => array_values(array_unique($s)), $map);
    }

    private function myClasses(): array
    {
        $t = auth()->user()->teacher;
        $own = $t ? collect($t->assigned_classes_list)->map(fn ($c) => (string) $c)->all() : [];
        return collect($own)
            ->merge(array_map('strval', array_keys($this->subjectMap())))
            ->unique()->sort(SORT_NATURAL)->values()->all();
    }

    private function mine(int|string $id): LessonPlan
    {
        $p = LessonPlan::findOrFail($id);
        abort_unless((int) $p->user_id === (int) auth()->id(), 403);
        return $p;
    }

    private function rules(array $classes): array
    {
        return [
            'class_name' => ['required', Rule::in($classes)],
            'subject' => 'required|string|max:100',
            'plan_date' => 'required|date',
            'topic' => 'required|string|max:200',
            'duration' => 'nullable|string|max:40',
            'slos' => 'nullable|string|max:3000',
            'materials' => 'nullable|string|max:3000',
            'introduction' => 'nullable|string|max:3000',
            'activities' => 'nullable|string|max:3000',
            'assessment' => 'nullable|string|max:3000',
            'homework' => 'nullable|string|max:3000',
            'reflection' => 'nullable|string|max:3000',
        ];
    }

    private function formData(?LessonPlan $plan = null): array
    {
        return [
            'ready' => $this->ready(),
            'plan' => $plan,
            'classes' => $this->myClasses(),
            'subjectMap' => $this->subjectMap(),
            'templates' => config('lesson_templates', []),
            'items' => ($this->ready() && ! $plan)
                ? LessonPlan::where('user_id', auth()->id())->orderByDesc('plan_date')->orderByDesc('id')->limit(60)->get()
                : collect(),
        ];
    }

    public function index()
    {
        return view('teacher.lesson-plans.index', $this->formData());
    }

    public function store(Request $r)
    {
        abort_unless($this->ready(), 503);
        $data = $r->validate($this->rules($this->myClasses()));
        LessonPlan::create($data + ['user_id' => auth()->id(), 'teacher_name' => auth()->user()->name]);
        return redirect()->route('teacher.lessonplans.index')->with('ok', 'Lesson plan saved. / سبق جو منصوبو محفوظ ٿيو.');
    }

    public function edit(string $id)
    {
        return view('teacher.lesson-plans.index', $this->formData($this->mine($id)));
    }

    public function update(Request $r, string $id)
    {
        $plan = $this->mine($id);
        $plan->update($r->validate($this->rules($this->myClasses())));
        return redirect()->route('teacher.lessonplans.index')->with('ok', 'Lesson plan updated. / سبق جو منصوبو تبديل ٿيو.');
    }

    public function destroy(string $id)
    {
        $this->mine($id)->delete();
        return redirect()->route('teacher.lessonplans.index')->with('ok', 'Lesson plan deleted. / سبق جو منصوبو ڊليٽ ٿيو.');
    }

    /** Printable A4 page. Teachers print their own; admin prints any. */
    public function printPlan(string $id)
    {
        $p = LessonPlan::findOrFail($id);
        if ((auth()->user()->role ?? null) !== 'admin') {
            abort_unless((int) $p->user_id === (int) auth()->id(), 403);
        }
        $school = DB::table('school_info')->first();
        return view('teacher.lesson-plans.print', ['p' => $p, 'school' => $school]);
    }

    public function adminIndex(Request $r)
    {
        if (! $this->ready()) {
            return view('admin.lesson-plans', ['ready' => false, 'items' => collect(), 'teachers' => collect(), 'summary' => collect(), 'f' => []]);
        }
        $f = $r->only(['teacher', 'class_name', 'from', 'to']);
        $q = LessonPlan::query();
        if (! empty($f['teacher'])) { $q->where('teacher_name', $f['teacher']); }
        if (! empty($f['class_name'])) { $q->where('class_name', $f['class_name']); }
        if (! empty($f['from'])) { $q->whereDate('plan_date', '>=', $f['from']); }
        if (! empty($f['to'])) { $q->whereDate('plan_date', '<=', $f['to']); }
        $items = $q->orderByDesc('plan_date')->orderByDesc('id')->limit(200)->get();
        $teachers = LessonPlan::query()->whereNotNull('teacher_name')->distinct()->orderBy('teacher_name')->pluck('teacher_name');
        $summary = LessonPlan::query()
            ->whereDate('plan_date', '>=', now()->startOfMonth()->toDateString())
            ->selectRaw('teacher_name, count(*) as n')->groupBy('teacher_name')->orderByDesc('n')->get();
        return view('admin.lesson-plans', ['ready' => true, 'items' => $items, 'teachers' => $teachers, 'summary' => $summary, 'f' => $f]);
    }
}

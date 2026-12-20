<?php

namespace App\Http\Controllers;

use App\Models\Syllabus;
use App\Support\ExamClasses;
use Illuminate\Http\Request;

class AdminSyllabusController extends Controller
{
    private function formData(?Syllabus $s = null): array
    {
        return ['s' => $s, 'classes' => ExamClasses::ALL, 'terms' => Syllabus::TERMS, 'subjects' => AdminBookBankController::SUBJECTS];
    }

    public function index(Request $r)
    {
        $class = (string) $r->query('class', '');
        $items = Syllabus::query()
            ->when(in_array($class, ExamClasses::ALL, true), fn ($q) => $q->where('class_name', $class))
            ->orderBy('class_name')->orderBy('subject')->orderBy('term')->get();

        return view('admin.syllabus.index', ['items' => $items, 'class' => $class] + $this->formData());
    }

    private function rules(?Syllabus $s = null): array
    {
        return [
            'class_name' => ['required', 'in:'.implode(',', ExamClasses::ALL)],
            'subject' => ['required', 'string', 'max:60'],
            'term' => ['required', 'in:'.implode(',', Syllabus::TERMS)],
            'content' => ['required', 'string', 'max:6000'],
        ];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $d['subject'] = trim($d['subject']);
        $s = Syllabus::updateOrCreate(
            ['class_name' => $d['class_name'], 'subject' => $d['subject'], 'term' => $d['term']],
            ['content' => trim($d['content'])]
        );

        return redirect(route('admin.syllabus.index', ['class' => $s->class_name], false))->with('ok', 'Syllabus saved. / سليبس محفوظ ٿيو.');
    }

    public function edit(int $id)
    {
        return view('admin.syllabus.edit', $this->formData(Syllabus::findOrFail($id)));
    }

    public function update(Request $r, int $id)
    {
        $s = Syllabus::findOrFail($id);
        $d = $r->validate($this->rules($s));
        $d['subject'] = trim($d['subject']);

        $clash = Syllabus::where('class_name', $d['class_name'])->where('subject', $d['subject'])
            ->where('term', $d['term'])->where('id', '!=', $s->id)->exists();
        if ($clash) {
            return back()->withInput()->withErrors(['subject' => 'Syllabus for this class, subject and term already exists. / هن ڪلاس، مضمون ۽ ٽرم جو سليبس اڳ ۾ ئي موجود آهي.']);
        }

        $s->update($d);

        return redirect(route('admin.syllabus.index', ['class' => $s->class_name], false))->with('ok', 'Updated. / اپڊيٽ ٿي ويو.');
    }

    public function destroy(int $id)
    {
        Syllabus::findOrFail($id)->delete();

        return redirect(route('admin.syllabus.index', [], false))->with('ok', 'Deleted. / ڊليٽ ٿي ويو.');
    }
}

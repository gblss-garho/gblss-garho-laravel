<?php

namespace App\Http\Controllers;

use App\Models\DateSheet;
use App\Models\DateSheetEntry;
use App\Support\ExamClasses;
use Illuminate\Http\Request;

class AdminDateSheetController extends Controller
{
    public function index()
    {
        return view('admin.datesheets.index', ['sheets' => DateSheet::withCount('entries')->orderByDesc('id')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['title' => ['required', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $s = DateSheet::create(['title' => trim($d['title']), 'notes' => filled($d['notes'] ?? null) ? trim($d['notes']) : null, 'published' => true]);

        return redirect(route('admin.datesheets.show', $s->id, false))->with('ok', 'Date sheet created and live on the website. Now add the papers. / ڊيٽ شيٽ ٺهي وئي ۽ ويب سائيٽ تي لائيو آهي. هاڻي پيپر لکو.');
    }

    public function show(int $id)
    {
        $sheet = DateSheet::with('entries')->findOrFail($id);

        return view('admin.datesheets.show', [
            'sheet' => $sheet,
            'byClass' => $sheet->entries->groupBy('class_name'),
            'classes' => ExamClasses::ALL,
            'subjects' => AdminBookBankController::SUBJECTS,
        ]);
    }

    public function update(Request $r, int $id)
    {
        $s = DateSheet::findOrFail($id);
        $d = $r->validate([
            'title' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'published' => ['nullable', 'boolean'],
        ]);
        $s->update([
            'title' => trim($d['title']),
            'notes' => filled($d['notes'] ?? null) ? trim($d['notes']) : null,
            'published' => $r->boolean('published'),
        ]);

        return redirect(route('admin.datesheets.show', $s->id, false))->with('ok', 'Saved. / محفوظ ٿي ويو.');
    }

    /** One-click show/hide on the website, teacher portal and parent page. */
    public function publish(Request $r, int $id)
    {
        $s = DateSheet::findOrFail($id);
        $s->update(['published' => $r->boolean('publish')]);

        return redirect(route('admin.datesheets.show', $s->id, false))
            ->with('ok', $s->published ? 'Date sheet is now visible to everyone. / ڊيٽ شيٽ هاڻي سڀني کي نظر اچي ٿي.' : 'Date sheet hidden. / ڊيٽ شيٽ لڪائي وئي.');
    }

    public function addEntry(Request $r, int $id)
    {
        $s = DateSheet::findOrFail($id);
        $classes = ExamClasses::ALL;
        $d = $r->validate([
            'class_name' => ['required', 'in:all,'.implode(',', $classes)],
            'paper_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:60'],
            'time_text' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:120'],
        ]);

        foreach ($d['class_name'] === 'all' ? $classes : [$d['class_name']] as $c) {
            DateSheetEntry::create([
                'date_sheet_id' => $s->id, 'class_name' => $c, 'paper_date' => $d['paper_date'],
                'subject' => trim($d['subject']),
                'time_text' => filled($d['time_text'] ?? null) ? trim($d['time_text']) : null,
                'note' => filled($d['note'] ?? null) ? trim($d['note']) : null,
            ]);
        }

        return redirect(route('admin.datesheets.show', $s->id, false))->with('ok', 'Paper added. / پيپر شامل ٿيو.');
    }

    public function destroyEntry(int $id, int $entry)
    {
        DateSheetEntry::where('date_sheet_id', $id)->where('id', $entry)->firstOrFail()->delete();

        return redirect(route('admin.datesheets.show', $id, false))->with('ok', 'Paper hat gaya.');
    }

    public function destroy(int $id)
    {
        DateSheet::findOrFail($id)->delete();

        return redirect(route('admin.datesheets.index', [], false))->with('ok', 'Date sheet deleted. / ڊيٽ شيٽ ڊليٽ ٿي وئي.');
    }
}

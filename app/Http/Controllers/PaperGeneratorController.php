<?php

namespace App\Http\Controllers;

use App\Models\GeneratedPaper;
use App\Models\GeneratedPaperItem;
use App\Models\PaperChapter;
use App\Models\PaperQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaperGeneratorController extends Controller
{
    private array $classes = ['VI', 'VII', 'VIII'];

    private function detectMediumAndDirection(string $subject): array
    {
        $lower = mb_strtolower(trim($subject));
        if (str_contains($lower, 'english')) {
            return ['english', 'ltr'];
        }
        if (str_contains($lower, 'urdu') || str_contains($lower, 'اردو')) {
            return ['urdu', 'rtl'];
        }
        return ['sindhi', 'rtl'];
    }

    public function index(Request $request)
    {
        $classes = $this->classes;
        $textbooks = DB::table('textbooks')->orderBy('class_name')->orderBy('subject')->get();
        $chapters = PaperChapter::orderBy('class_name')->orderBy('subject')->orderBy('chapter_number')->get();
        $questions = PaperQuestion::with('chapter')->latest()->take(50)->get();
        $papers = GeneratedPaper::withCount('items')->latest()->take(25)->get();

        return view('papers.index', compact('classes', 'textbooks', 'chapters', 'questions', 'papers'));
    }

    public function storeChapter(Request $request)
    {
        $data = $request->validate([
            'class_name' => 'required|string|max:20',
            'subject' => 'required|string|max:120',
            'chapter_number' => 'required|integer|min:1',
            'title' => 'required|string|max:255',
        ]);

        [$medium, $direction] = $this->detectMediumAndDirection($data['subject']);
        $data['medium'] = $medium;
        $data['direction'] = $direction;

        PaperChapter::create($data);

        return back()->with('success', 'Chapter added successfully.');
    }

    public function storeQuestion(Request $request)
    {
        $data = $request->validate([
            'class_name' => 'required|string|max:20',
            'subject' => 'required|string|max:120',
            'paper_chapter_id' => 'nullable|exists:paper_chapters,id',
            'type' => 'required|in:mcq,short,long,fill_blank,true_false',
            'difficulty' => 'required|in:easy,medium,hard',
            'source' => 'required|in:exercise,past_paper,additional',
            'question_text' => 'required|string',
            'option_a' => 'nullable|string',
            'option_b' => 'nullable|string',
            'option_c' => 'nullable|string',
            'option_d' => 'nullable|string',
            'correct_answer' => 'nullable|string',
            'default_marks' => 'required|numeric|min:0.5',
        ]);

        $options = null;
        if ($data['type'] === 'mcq') {
            $options = array_filter([
                'a' => $data['option_a'] ?? null,
                'b' => $data['option_b'] ?? null,
                'c' => $data['option_c'] ?? null,
                'd' => $data['option_d'] ?? null,
            ], fn($v) => !is_null($v) && $v !== '');
        }

        PaperQuestion::create([
            'class_name' => $data['class_name'],
            'subject' => $data['subject'],
            'paper_chapter_id' => $data['paper_chapter_id'] ?? null,
            'type' => $data['type'],
            'difficulty' => $data['difficulty'],
            'source' => $data['source'],
            'question_text' => $data['question_text'],
            'options' => $options,
            'correct_answer' => $data['correct_answer'] ?? null,
            'default_marks' => $data['default_marks'],
        ]);

        return back()->with('success', 'Question saved to question bank.');
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'class_name' => 'required|string|max:20',
            'subject' => 'required|string|max:120',
            'exam_title' => 'required|string|max:150',
            'version_label' => 'required|string|max:30',
            'exam_date' => 'nullable|date',
            'duration' => 'required|string|max:50',
            'total_marks' => 'required|numeric|min:1',
            'passing_marks' => 'nullable|numeric|min:0',
            'instructions' => 'nullable|string',
            'chapter_ids' => 'nullable|array',
            'chapter_ids.*' => 'integer|exists:paper_chapters,id',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'source' => 'nullable|in:exercise,past_paper,additional',
            'shuffle' => 'nullable|boolean',
        ]);

        $query = PaperQuestion::where('class_name', $data['class_name'])
            ->where('subject', $data['subject']);

        if (!empty($data['chapter_ids'])) {
            $query->whereIn('paper_chapter_id', $data['chapter_ids']);
        }
        if (!empty($data['difficulty'])) {
            $query->where('difficulty', $data['difficulty']);
        }
        if (!empty($data['source'])) {
            $query->where('source', $data['source']);
        }

        $pool = $query->get();
        if ($pool->isEmpty()) {
            return back()->withErrors(['generate' => 'No matching questions found in bank for selected filters.']);
        }

        if ($request->boolean('shuffle', true)) {
            $pool = $pool->shuffle();
        }

        $selected = collect();
        $runningMarks = 0;
        $targetMarks = (float) $data['total_marks'];

        foreach ($pool as $q) {
            $qMarks = (float) $q->default_marks;
            if ($runningMarks + $qMarks <= $targetMarks || $selected->isEmpty()) {
                $selected->push($q);
                $runningMarks += $qMarks;
            }
            if ($runningMarks >= $targetMarks) {
                break;
            }
        }

        [$medium, $direction] = $this->detectMediumAndDirection($data['subject']);

        $paper = DB::transaction(function () use ($data, $medium, $direction, $selected) {
            $paper = GeneratedPaper::create([
                'class_name' => $data['class_name'],
                'subject' => $data['subject'],
                'medium' => $medium,
                'direction' => $direction,
                'exam_title' => $data['exam_title'],
                'version_label' => $data['version_label'],
                'exam_date' => $data['exam_date'] ?? null,
                'duration' => $data['duration'],
                'total_marks' => $data['total_marks'],
                'passing_marks' => $data['passing_marks'] ?? null,
                'instructions' => $data['instructions'] ?? null,
            ]);

            foreach ($selected->values() as $idx => $q) {
                GeneratedPaperItem::create([
                    'generated_paper_id' => $paper->id,
                    'paper_question_id' => $q->id,
                    'sort_order' => $idx + 1,
                    'marks' => $q->default_marks,
                ]);
            }

            return $paper;
        });

        return redirect()->route('papers.print', $paper->id);
    }

    public function printView(GeneratedPaper $paper, Request $request)
    {
        $paper->load('items.question.chapter');
        $showKey = $request->boolean('key', false);

        return view('papers.print', compact('paper', 'showKey'));
    }
}

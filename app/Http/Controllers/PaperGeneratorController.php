<?php

namespace App\Http\Controllers;

use App\Models\GeneratedPaper;
use App\Models\GeneratedPaperItem;
use App\Models\PaperChapter;
use App\Models\PaperFormat;
use App\Models\PaperQuestion;
use App\Support\PaperFormats;
use App\Support\PaperLayout;
use App\Support\PastPaperReader;
use App\Services\QuestionDrafter;
use App\Support\QuestionImporter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaperGeneratorController extends Controller
{
    private const TYPES = ['mcq', 'fill_blank', 'true_false', 'short', 'long'];

    private array $classes = ['VI', 'VII', 'VIII'];

    /** Set only by quick(): the questions of a saved past paper. */
    private $reference = null;

    /** Set only by quick(): the groups (Q1, Q2 ...) of that past paper, with the question ids of each. */
    private ?array $refLayout = null;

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

        $formats = PaperFormat::orderBy('name')->get();
        $bankSubjects = PaperQuestion::query()->distinct()->orderBy('subject')->pluck('subject');

        return view('papers.index', compact('classes', 'textbooks', 'chapters', 'questions', 'papers', 'bankSubjects', 'formats'));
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

        $data['subject'] = trim($data['subject']);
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
            'subject' => trim($data['subject']),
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
            'sets' => 'nullable|integer|min:1|max:4',
            'medium' => 'nullable|in:auto,english,sindhi,urdu',
            'mcq_count' => 'nullable|integer|min:0|max:60',
            'fill_blank_count' => 'nullable|integer|min:0|max:60',
            'true_false_count' => 'nullable|integer|min:0|max:60',
            'short_count' => 'nullable|integer|min:0|max:60',
            'long_count' => 'nullable|integer|min:0|max:60',
        ]);

        $warnings = [];
        if ($this->reference !== null) {
            // Made from a saved past paper: same questions, same order (changes are made on the print page).
            $selected = $this->reference;
            $data['total_marks'] = (float) $selected->sum(fn ($q) => (float) $q->default_marks);
        } else {
            $query = PaperQuestion::where('class_name', $data['class_name'])
                ->whereRaw('lower(trim(subject)) = ?', [mb_strtolower(trim($data['subject']))]);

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

            $pool = $pool->shuffle();

            $counts = [];
            foreach (self::TYPES as $type) {
                $n = (int) ($data[$type.'_count'] ?? 0);
                if ($n > 0) {
                    $counts[$type] = $n;
                }
            }

            if ($counts) {
                // Count mode: N questions of each type, mixing easy / medium / hard when no level was chosen.
                $selected = collect();
                foreach ($counts as $type => $n) {
                    $picked = $this->pickBalanced($pool->where('type', $type)->values(), $n);
                    if ($picked->count() < $n) {
                        $warnings[] = strtoupper($type).': '.$n.' chahiye the, bank mein sirf '.$picked->count().' mile.';
                    }
                    $selected = $selected->merge($picked);
                }
                if ($selected->isEmpty()) {
                    return back()->withInput()->withErrors(['generate' => 'In ginti ke mutabiq bank mein koi sawal nahi mila.']);
                }
                $data['total_marks'] = (float) $selected->sum(fn ($q) => (float) $q->default_marks);
            } else {
                // Marks mode (original): keep adding random questions until the total marks are reached.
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
            }
        }

        return $this->makePapers($data, $selected, $warnings);
    }

    private function makePapers(array $data, $selected, array $warnings)
    {
        [$medium, $direction] = $this->detectMediumAndDirection($data['subject']);
        if (in_array($data['medium'] ?? 'auto', ['english', 'sindhi', 'urdu'], true)) {
            $medium = $data['medium'];
            $direction = $medium === 'english' ? 'ltr' : 'rtl';
        }

        $sets = (int) ($data['sets'] ?? 1);
        $first = null;

        $refLayout = $this->refLayout;

        DB::transaction(function () use ($data, $medium, $direction, $selected, $sets, $refLayout, &$first) {
            for ($i = 0; $i < $sets; $i++) {
                $label = $sets === 1 ? $data['version_label'] : 'Set '.chr(65 + $i);
                $layout = null;
                if ($refLayout) {
                    $layout = array_filter([
                        'scheme' => $refLayout['scheme'] ?? null, 'fields' => $refLayout['fields'] ?? null, 'banner' => $refLayout['banner'] ?? null,
                        'titles' => $refLayout['titles'] ?? null, 'notes' => $refLayout['notes'] ?? null, 'long_date' => $refLayout['long_date'] ?? null,
                        'answer_lines' => $refLayout['answer_lines'] ?? null,
                        'total_manual' => isset($refLayout['total']) ? true : null,
                        'groups' => PaperLayout::cleanGroups((array) $refLayout['groups'], $i > 0),
                    ], fn ($v) => $v !== null);
                }
                $paper = GeneratedPaper::create([
                    'class_name' => $data['class_name'],
                    'subject' => trim($data['subject']),
                    'medium' => $medium,
                    'direction' => $direction,
                    'exam_title' => $data['exam_title'],
                    'version_label' => $label,
                    'exam_date' => $data['exam_date'] ?? null,
                    'duration' => $data['duration'],
                    'total_marks' => $data['total_marks'],
                    'passing_marks' => $data['passing_marks'] ?? null,
                    'instructions' => $data['instructions'] ?? null,
                    'layout' => $layout,
                ]);
                $first ??= $paper;

                if ($refLayout) {
                    // A saved paper keeps its groups. Set A is exactly the old paper; other sets reshuffle the questions inside each group.
                    $byId = $selected->keyBy('id');
                    $rows = [];
                    $used = [];
                    foreach ((array) $refLayout['groups'] as $g) {
                        $ids = array_values(array_filter((array) ($g['qids'] ?? []), fn ($id) => $byId->has($id)));
                        if ($i > 0) {
                            shuffle($ids);
                        }
                        foreach ($ids as $id) {
                            $rows[] = [$byId[$id], $g['key']];
                        }
                        $used = array_merge($used, $ids);
                    }
                    foreach ($selected as $q) {
                        if (! in_array($q->id, $used, true)) {
                            $rows[] = [$q, null];
                        }
                    }
                    foreach ($rows as $idx => [$q, $key]) {
                        GeneratedPaperItem::create([
                            'generated_paper_id' => $paper->id, 'paper_question_id' => $q->id, 'sort_order' => $idx + 1,
                            'marks' => $q->default_marks, 'group_key' => $key,
                        ]);
                    }
                    $paper->update(['total_marks' => isset($refLayout['total']) ? (float) $refLayout['total'] : PaperLayout::countedTotal($paper)]);

                    continue;
                }

                // Set A keeps the order; the other sets reshuffle the questions inside each type.
                $order = $i === 0 ? $selected->values()
                    : $selected->groupBy('type')->flatMap(fn ($g) => $g->shuffle())->values();

                foreach ($order as $idx => $q) {
                    GeneratedPaperItem::create([
                        'generated_paper_id' => $paper->id,
                        'paper_question_id' => $q->id,
                        'sort_order' => $idx + 1,
                        'marks' => $q->default_marks,
                    ]);
                }
            }
        });

        $back = redirect()->route('papers.print', $first->id);
        if ($sets > 1) {
            $back->with('success', $sets.' sets ban gaye (Set A se Set '.chr(64 + $sets).'). Baqi sets "Recent Generated Papers" mein hain.');
        }

        return $warnings ? $back->with('warnings', $warnings) : $back;
    }

    /** N questions: spread across easy / medium / hard unless the pool is already one level. */
    private function pickBalanced($pool, int $n)
    {
        $by = $pool->groupBy('difficulty')->map->values();
        $out = collect();
        $levels = ['easy', 'medium', 'hard'];
        $i = 0;
        $limit = min($n, $pool->count());
        while ($out->count() < $limit) {
            $lvl = $levels[$i % 3];
            $i++;
            $bucket = $by->get($lvl);
            if ($bucket && $bucket->isNotEmpty()) {
                $out->push($bucket->shift());
            }
        }

        return $out;
    }

    /** One-step paper: class + subject + a layout (ready-made or saved), or a saved past paper used as the reference. */
    public function quick(Request $request)
    {
        $d = $request->validate([
            'reference' => 'nullable|integer',
            'class_name' => 'required_without:reference|nullable|string|max:20',
            'subject' => 'required_without:reference|nullable|string|max:120',
            'format' => ['required_without:reference', 'nullable', 'string', 'max:20'],
            'medium' => 'nullable|in:auto,english,sindhi,urdu',
            'sets' => 'nullable|integer|min:1|max:4',
            'exam_date' => 'nullable|date',
        ]);

        if (filled($d['reference'] ?? null)) {
            $ref = PaperFormat::find((int) $d['reference']);
            $questions = $ref && $ref->hasReference()
                ? PaperQuestion::whereIn('id', $ref->question_ids)->get()->sortBy(fn ($q) => array_search($q->id, $ref->question_ids, true))->values()
                : collect();
            if (! $ref || $questions->isEmpty()) {
                return back()->withInput()->withErrors(['generate' => 'Ye purana paper ya uske sawal nahi mile (shayad hata diye gaye). Dobara upload karen.']);
            }
            $this->reference = $questions;
            $this->refLayout = ! empty($ref->layout['groups']) ? (array) $ref->layout : null;
            $request->merge([
                'class_name' => $questions->first()->class_name, 'subject' => $questions->first()->subject,
                'exam_title' => $ref->exam_title, 'version_label' => 'Set A', 'duration' => $ref->duration, 'total_marks' => 1,
                'instructions' => $ref->instructions,
                'medium' => ($d['medium'] ?? 'auto') !== 'auto' ? $d['medium'] : ($ref->medium ?: 'auto'),
            ]);

            return $this->generate($request);
        }

        $f = PaperFormats::resolve((string) $d['format']);
        if (! $f) {
            return back()->withInput()->withErrors(['generate' => 'Ye format nahi mila. Dobara chunen.']);
        }

        $merge = [
            'exam_title' => $f['exam_title'], 'version_label' => 'Set A', 'duration' => $f['duration'], 'total_marks' => 1,
            'instructions' => $f['instructions'], 'medium' => ($d['medium'] ?? 'auto') !== 'auto' ? $d['medium'] : ($f['medium'] ?: 'auto'),
        ];
        foreach (array_keys(PaperFormats::TYPES) as $t) {
            $merge[$t.'_count'] = (int) ($f['counts'][$t] ?? 0);
        }
        $request->merge($merge);

        return $this->generate($request);
    }

    public function storeFormat(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:100',
            'exam_title' => 'required|string|max:150',
            'duration' => 'required|string|max:50',
            'medium' => 'nullable|in:english,sindhi,urdu',
            'instructions' => 'nullable|string|max:1000',
            'mcq_count' => 'nullable|integer|min:0|max:60',
            'fill_blank_count' => 'nullable|integer|min:0|max:60',
            'true_false_count' => 'nullable|integer|min:0|max:60',
            'short_count' => 'nullable|integer|min:0|max:60',
            'long_count' => 'nullable|integer|min:0|max:60',
        ]);
        $counts = $this->countsFrom($d);
        if (! $counts) {
            return back()->withInput()->withErrors(['format' => 'Kam az kam ek qisam ke sawal ki ginti likhen.']);
        }
        PaperFormat::create([
            'name' => trim($d['name']), 'created_by' => $request->user()->id, 'exam_title' => trim($d['exam_title']),
            'duration' => trim($d['duration']), 'medium' => $d['medium'] ?? null,
            'instructions' => filled($d['instructions'] ?? null) ? trim($d['instructions']) : null, 'counts' => $counts,
        ]);

        return back()->with('success', 'Format save ho gaya. Ab "Aasaan tareeqa" mein ye format dikhega.');
    }

    /** Remember the layout of a paper that was already made (counts per type, time, title, language). */
    public function saveFormatFromPaper(Request $request, GeneratedPaper $paper)
    {
        $d = $request->validate(['name' => 'required|string|max:100']);
        $paper->load('items.question');
        $counts = [];
        foreach ($paper->items as $it) {
            $t = $it->question?->type;
            if ($t) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        }
        if (! $counts) {
            return back()->withErrors(['format' => 'Is paper mein koi sawal nahi.']);
        }
        $lay = (array) $paper->layout;
        $ids = null;
        $saved = null;
        if (! empty($lay['groups'])) {
            $built = PaperLayout::build($paper);
            $ids = [];
            $groups = [];
            foreach ($built['sections'] as $sec) {
                foreach ($sec['blocks'] as $b) {
                    $qids = $b['items']->pluck('paper_question_id')->all();
                    $ids = array_merge($ids, $qids);
                    if (! $b['auto']) {
                        $g = collect($lay['groups'])->firstWhere('key', $b['key']);
                        $g['qids'] = $qids;
                        $groups[] = $g;
                    }
                }
            }
            $saved = array_filter([
                'scheme' => $lay['scheme'] ?? null, 'fields' => $lay['fields'] ?? null, 'banner' => $lay['banner'] ?? null,
                'titles' => $lay['titles'] ?? null, 'notes' => $lay['notes'] ?? null, 'long_date' => $lay['long_date'] ?? null,
                'answer_lines' => $lay['answer_lines'] ?? null, 'total' => ! empty($lay['total_manual']) ? (float) $paper->total_marks : null,
                'groups' => $groups,
            ], fn ($v) => $v !== null);
        }
        PaperFormat::create([
            'name' => trim($d['name']), 'created_by' => $request->user()->id, 'exam_title' => $paper->exam_title,
            'duration' => $paper->duration, 'medium' => $paper->medium, 'instructions' => $paper->instructions, 'counts' => $counts,
            'class_name' => $saved ? $paper->class_name : null, 'subject' => $saved ? $paper->subject : null,
            'question_ids' => $ids, 'layout' => $saved,
        ]);

        return back()->with('success', 'Is paper ka format "'.trim($d['name']).'" naam se save ho gaya.');
    }

    public function destroyFormat(Request $request, PaperFormat $format)
    {
        $u = $request->user();
        abort_unless($u->role === 'admin' || (int) $format->created_by === (int) $u->id, 403, 'Ye format kisi aur ne banaya hai.');
        $format->delete();

        return back()->with('success', 'Format hata diya gaya.');
    }

    /** @return array<string,int> */
    private function countsFrom(array $d): array
    {
        $counts = [];
        foreach (array_keys(PaperFormats::TYPES) as $t) {
            if ((int) ($d[$t.'_count'] ?? 0) > 0) {
                $counts[$t] = (int) $d[$t.'_count'];
            }
        }

        return $counts;
    }

    public function importQuestions(Request $request)
    {
        $meta = $request->validate([
            'class_name' => 'required|in:'.implode(',', $this->classes),
            'subject' => 'required|string|max:120',
            'paper_chapter_id' => 'nullable|exists:paper_chapters,id',
            'difficulty' => 'required|in:easy,medium,hard',
            'source' => 'required|in:exercise,past_paper,additional',
            'written_type' => 'required|in:short,long,fill_blank,true_false',
            'marks' => 'required|numeric|min:0.5|max:50',
            'text' => 'required|string|max:60000',
            'format_name' => 'nullable|string|max:100',
        ]);

        $parsed = QuestionImporter::parse($meta['text']);
        if (count($parsed['items']) > 200) {
            return back()->withInput()->withErrors(['import' => 'Ek baar mein 200 se zyada sawal nahi. Do hisson mein daalen.']);
        }

        foreach ($parsed['items'] as $it) {
            $isMcq = $it['options'] !== null;
            $opts = null;
            $key = $it['answer'] ?? null;
            if ($isMcq) {
                $opts = [];
                foreach (array_values($it['options']) as $i => $o) {
                    $opts[chr(97 + $i)] = $o;
                }
                $key = $it['correct'] !== null ? chr(97 + (int) $it['correct']) : $key;
            }
            PaperQuestion::create([
                'class_name' => $meta['class_name'], 'subject' => trim($meta['subject']),
                'paper_chapter_id' => $meta['paper_chapter_id'] ?? null,
                'type' => $isMcq ? 'mcq' : $meta['written_type'], 'difficulty' => $meta['difficulty'], 'source' => $meta['source'],
                'question_text' => $it['text'], 'options' => $opts, 'correct_answer' => $key,
                'default_marks' => $isMcq ? 1 : $meta['marks'],
            ]);
        }

        $msg = count($parsed['items']).' sawal bank mein save hue.';
        if (filled($meta['format_name'] ?? null) && $parsed['items']) {
            $counts = [];
            foreach ($parsed['items'] as $it) {
                $t = $it['options'] !== null ? 'mcq' : $meta['written_type'];
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
            PaperFormat::create([
                'name' => trim($meta['format_name']), 'created_by' => $request->user()->id, 'exam_title' => trim($meta['format_name']),
                'duration' => '1 Hour', 'counts' => $counts,
            ]);
            $msg .= ' Is purane paper ka format "'.trim($meta['format_name']).'" naam se bhi save ho gaya.';
        }
        $back = back()->with('success', $msg);

        return $parsed['errors'] ? $back->with('import_errors', $parsed['errors']) : $back;
    }

    /** Old paper (file or pasted text) -> questions in the bank + a format of the same shape. */
    public function importPastPaper(Request $request)
    {
        $d = $request->validate([
            'class_name' => 'required|in:'.implode(',', $this->classes),
            'subject' => 'required|string|max:120',
            'format_name' => 'nullable|string|max:100',
            'paper_file' => 'nullable|file|mimes:txt,docx|max:3072',
            'text' => 'nullable|string|max:60000',
        ]);
        $text = (string) ($d['text'] ?? '');
        if ($request->hasFile('paper_file')) {
            $read = PastPaperReader::textFrom($request->file('paper_file'));
            if ($read === null) {
                return back()->withInput()->withErrors(['past' => 'File padhi nahi gayi. Word (.docx) ya .txt file den, ya paper ka matn neeche paste karen.']);
            }
            $text = $read;
        }
        if (trim($text) === '') {
            return back()->withInput()->withErrors(['past' => 'Paper ki file den ya uska matn paste karen.']);
        }

        $parsed = PastPaperReader::parse($text);
        if (! $parsed['items']) {
            return back()->withInput()->withErrors(['past' => $parsed['errors'][0] ?: 'Is paper mein sawal nahi mile.']);
        }
        if (count($parsed['items']) > 200) {
            return back()->withInput()->withErrors(['past' => 'Ek baar mein 200 se zyada sawal nahi.']);
        }

        $subject = trim($d['subject']);
        $counts = [];
        $ids = [];
        $groupIds = [];
        foreach ($parsed['items'] as $it) {
            $isMcq = $it['type'] === 'mcq';
            $opts = null;
            if ($isMcq) {
                $opts = [];
                foreach ($it['options'] as $i => $o) {
                    $opts[chr(97 + $i)] = $o;
                }
            }
            // Uploading the same paper again re-uses its questions (no duplicates in the bank).
            $made = PaperQuestion::updateOrCreate(
                ['class_name' => $d['class_name'], 'subject' => $subject, 'source' => 'past_paper', 'question_text' => $it['text']],
                ['type' => $it['type'], 'difficulty' => 'medium', 'options' => $opts, 'default_marks' => $it['marks']]
            );
            $ids[] = $made->id;
            if (isset($it['group'])) {
                $groupIds[$it['group']][] = $made->id;
            }
            $counts[$it['type']] = ($counts[$it['type']] ?? 0) + 1;
        }

        $name = trim((string) ($d['format_name'] ?? '')) ?: 'Purana paper - '.$subject.' '.$d['class_name'];
        $layout = null;
        if ($parsed['groups']) {
            $meta = $parsed['meta'];
            $groups = [];
            foreach ($parsed['groups'] as $gi => $g) {
                $g['qids'] = $groupIds[$gi] ?? [];
                $groups[] = $g;
            }
            $layout = array_filter([
                'scheme' => $meta['scheme'] ?? 'classic', 'fields' => $meta['fields'] ?? null, 'banner' => $meta['title'] ?? null,
                'long_date' => isset($meta['date']) ? true : null, 'total' => $meta['total'] ?? null, 'groups' => $groups,
            ], fn ($v) => $v !== null);
        }
        $format = PaperFormat::create([
            'name' => $name, 'created_by' => $request->user()->id, 'exam_title' => $parsed['meta']['title'] ?? $name,
            'duration' => PastPaperReader::duration($text) ?? '1 Hour', 'counts' => $counts,
            'class_name' => $d['class_name'], 'subject' => $subject, 'question_ids' => $ids, 'layout' => $layout,
        ]);

        $extra = $parsed['groups'] ? ' ('.count($parsed['groups']).' groups: passage, word box, "any ONE/FOUR" waghera pehchane gaye)' : '';

        return back()->with('success', count($parsed['items']).' sawal bank mein aa gaye'.$extra.' aur format "'.$format->name.'" ('.$format->summary().') ban gaya. Ab upar "Naya paper" mein "Purane paper se shuru karen" chun kar paper banayen, phir print page par sawal badlen/edit karen. MCQ ka sahi jawab edit mein khud likhna hoga.');
    }

    /** Teacher asks the AI for draft questions; the result lands in the import box for review, nothing is saved yet. */
    public function aiDraft(Request $request, QuestionDrafter $drafter)
    {
        $d = $request->validate([
            'class_name' => 'required|in:'.implode(',', $this->classes),
            'subject' => 'required|string|max:120',
            'material' => 'required|string|min:10|max:6000',
            'mcq_count' => 'required|integer|min:0|max:20',
            'written_count' => 'required|integer|min:0|max:20',
            'written_type' => 'required|in:short,long,fill_blank,true_false',
            'difficulty' => 'required|in:easy,medium,hard',
            'language' => 'required|in:English,Sindhi,Urdu',
        ]);
        if ($d['mcq_count'] + $d['written_count'] < 1) {
            return back()->withInput()->withErrors(['ai' => 'Kam az kam ek sawal likhwana hai.']);
        }

        // Each AI call costs money: cap per user per day.
        $key = 'ai-draft:'.$request->user()->id.':'.now()->toDateString();
        $limit = (int) config('ai_tutor.draft_daily_limit');
        if ((int) Cache::get($key, 0) >= $limit) {
            return back()->withInput()->withErrors(['ai' => "Aaj ki $limit AI koshishein poori ho gayin. Kal dobara karein."]);
        }

        try {
            $out = $drafter->draft($d['class_name'], $d['subject'], $d['material'], (int) $d['mcq_count'], (int) $d['written_count'],
                $d['written_type'], $d['difficulty'], $d['language']);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['ai' => $e->getMessage()]);
        }

        Cache::put($key, (int) Cache::get($key, 0) + 1, now()->endOfDay());

        return back()->withInput()->with('draft_text', $out['text'])
            ->with('success', $out['count'].' sawal ka draft neeche "Bohat saare sawal" ke dabbe mein hai'.($out['skipped'] ? " ({$out['skipped']} kharab sawal chhor diye)" : '').'. Parh kar theek karen, phir Import dabayen.');
    }

    public function destroyQuestion(PaperQuestion $question)
    {
        $question->delete();

        return back()->with('success', 'Sawal hata diya gaya.');
    }

    public function destroyPaper(GeneratedPaper $paper)
    {
        $paper->delete();

        return redirect()->route('papers.index')->with('success', 'Paper delete ho gaya.');
    }

    // ---------- change a made paper: swap / edit / remove / add a question ----------

    private function itemOf(GeneratedPaper $paper, int $item): GeneratedPaperItem
    {
        return GeneratedPaperItem::where('generated_paper_id', $paper->id)->where('id', $item)->firstOrFail();
    }

    private function refreshTotal(GeneratedPaper $paper): void
    {
        // A total typed by the teacher stays; the paper then warns when it differs from the questions.
        if (! empty(((array) $paper->layout)['total_manual'])) {
            return;
        }
        $paper->update(['total_marks' => PaperLayout::countedTotal($paper)]);
    }

    /** Other questions of the same class, subject and type that are not already in this paper. */
    private function spare(GeneratedPaper $paper, string $type)
    {
        $used = GeneratedPaperItem::where('generated_paper_id', $paper->id)->pluck('paper_question_id');

        return PaperQuestion::where('class_name', $paper->class_name)
            ->whereRaw('lower(trim(subject)) = ?', [mb_strtolower(trim($paper->subject))])
            ->where('type', $type)->whereNotIn('id', $used)->get();
    }

    public function swapItem(GeneratedPaper $paper, int $item)
    {
        $it = $this->itemOf($paper, $item);
        $type = $it->question?->type;
        $new = $type ? $this->spare($paper, $type)->shuffle()->first() : null;
        if (! $new) {
            return back()->withErrors(['paper' => 'Bank mein is qisam ka koi aur sawal nahi mila. Pehle bank mein naye sawal daalen.']);
        }
        $it->update(['paper_question_id' => $new->id, 'marks' => $new->default_marks]);
        $this->refreshTotal($paper);

        return back()->with('success', 'Sawal badal diya gaya.');
    }

    public function removeItem(GeneratedPaper $paper, int $item)
    {
        $this->itemOf($paper, $item)->delete();
        $this->refreshTotal($paper);

        return back()->with('success', 'Sawal paper se hata diya (bank mein maujood hai).');
    }

    /** Edit the wording / options / key / marks. The bank (and the saved past paper) keep the original; a changed question becomes a new bank copy. */
    public function updateItem(Request $request, GeneratedPaper $paper, int $item)
    {
        $it = $this->itemOf($paper, $item);
        $q = $it->question;
        $d = $request->validate([
            'question_text' => 'required|string|max:3000',
            'marks' => 'required|numeric|min:0|max:100',
            'type' => 'nullable|in:'.implode(',', self::TYPES),
            'options' => 'nullable|array',
            'options.*' => 'nullable|string|max:500',
            'correct_answer' => 'nullable|string|max:1000',
            'group_key' => 'nullable|string|max:20',
        ]);
        $newType = $d['type'] ?? $q->type;
        if ($request->has('group_key')) {
            $it->update(['group_key' => $this->validGroup($paper, $d['group_key'] ?? null)]);
        }

        $opts = null;
        if ($newType === 'mcq') {
            $opts = [];
            foreach (['a', 'b', 'c', 'd'] as $k) {
                $v = trim((string) ($d['options'][$k] ?? ''));
                if ($v !== '') {
                    $opts[$k] = $v;
                }
            }
            if (count($opts) < 2) {
                return back()->withErrors(['paper' => 'MCQ mein kam az kam 2 options chahiye.']);
            }
        }
        $text = trim($d['question_text']);
        $key = filled($d['correct_answer'] ?? null) ? trim($d['correct_answer']) : $q->correct_answer;

        $changed = $text !== $q->question_text || $key !== $q->correct_answer || $newType !== $q->type || ($newType === 'mcq' && $opts !== ($q->options ?: null));
        if ($changed) {
            $copy = PaperQuestion::create([
                'class_name' => $q->class_name, 'subject' => $q->subject, 'paper_chapter_id' => $q->paper_chapter_id, 'type' => $newType,
                'difficulty' => $q->difficulty, 'source' => 'additional', 'question_text' => $text, 'options' => $opts,
                'correct_answer' => $key, 'default_marks' => $d['marks'],
            ]);
            $it->update(['paper_question_id' => $copy->id, 'marks' => $d['marks']]);
        } else {
            $it->update(['marks' => $d['marks']]);
        }
        $this->refreshTotal($paper);

        return back()->with('success', 'Sawal theek ho gaya.');
    }

    public function addItem(Request $request, GeneratedPaper $paper)
    {
        $d = $request->validate(['type' => 'required|in:'.implode(',', self::TYPES), 'group_key' => 'nullable|string|max:20']);
        $new = $this->spare($paper, $d['type'])->shuffle()->first();
        if (! $new) {
            return back()->withErrors(['paper' => 'Bank mein is qisam ka koi aur sawal nahi mila.']);
        }
        GeneratedPaperItem::create([
            'generated_paper_id' => $paper->id, 'paper_question_id' => $new->id,
            'sort_order' => (int) GeneratedPaperItem::where('generated_paper_id', $paper->id)->max('sort_order') + 1, 'marks' => $new->default_marks,
            'group_key' => $this->validGroup($paper, $d['group_key'] ?? null),
        ]);
        $this->refreshTotal($paper);

        return back()->with('success', 'Bank se ek aur sawal shamil ho gaya.');
    }

    /** Edit the paper itself: title, class, subject, time, date, language, instructions, total marks, section headings and notes. */
    public function updatePaper(Request $request, GeneratedPaper $paper)
    {
        $d = $request->validate([
            'exam_title' => 'required|string|max:150',
            'version_label' => 'required|string|max:30',
            'class_name' => 'required|in:'.implode(',', $this->classes),
            'subject' => 'required|string|max:120',
            'duration' => 'required|string|max:50',
            'exam_date' => 'nullable|date',
            'medium' => 'required|in:english,sindhi,urdu',
            'total_marks' => 'nullable|numeric|min:0|max:1000',
            'instructions' => 'nullable|string|max:1500',
            'titles' => 'nullable|array',
            'titles.*' => 'nullable|string|max:100',
            'notes' => 'nullable|array',
            'notes.*' => 'nullable|string|max:400',
            'scheme' => 'nullable|in:classic,board',
            'banner' => 'nullable|string|max:150',
            'fields' => 'nullable|array',
            'fields.*' => 'in:'.implode(',', array_keys(PaperLayout::FIELDS)),
            'long_date' => 'nullable|boolean',
            'answer_lines' => 'nullable|boolean',
        ]);
        $layout = array_merge((array) $paper->layout, ['titles' => [], 'notes' => []]);
        $layout['scheme'] = $d['scheme'] ?? 'classic';
        $layout['banner'] = filled($d['banner'] ?? null) ? trim($d['banner']) : null;
        $layout['fields'] = array_values($d['fields'] ?? []) ?: null;
        $layout['long_date'] = $request->boolean('long_date');
        $layout['answer_lines'] = $request->boolean('answer_lines');
        $layout['total_manual'] = filled($d['total_marks'] ?? null);
        foreach (array_keys(\App\Support\PaperLabels::SECTIONS) as $k) {
            foreach (['titles', 'notes'] as $f) {
                $v = trim((string) ($d[$f][$k] ?? ''));
                if ($v !== '') {
                    $layout[$f][$k] = $v;
                }
            }
        }
        $paper->update([
            'exam_title' => trim($d['exam_title']), 'version_label' => trim($d['version_label']), 'class_name' => $d['class_name'],
            'subject' => trim($d['subject']), 'duration' => trim($d['duration']), 'exam_date' => $d['exam_date'] ?? null,
            'medium' => $d['medium'], 'direction' => $d['medium'] === 'english' ? 'ltr' : 'rtl',
            'instructions' => filled($d['instructions'] ?? null) ? trim($d['instructions']) : null, 'layout' => array_filter($layout, fn ($v) => $v !== null),
        ]);
        if (filled($d['total_marks'] ?? null)) {
            $paper->update(['total_marks' => (float) $d['total_marks']]);
        } else {
            $this->refreshTotal($paper);
        }

        return back()->with('success', 'Paper ki settings save ho gayin.');
    }

    private function validGroup(GeneratedPaper $paper, ?string $key): ?string
    {
        $keys = array_column((array) (((array) $paper->layout)['groups'] ?? []), 'key');

        return $key && in_array($key, $keys, true) ? $key : null;
    }

    private function saveGroups(GeneratedPaper $paper, array $groups): void
    {
        $lay = (array) $paper->layout;
        $lay['groups'] = array_values($groups);
        $paper->update(['layout' => $lay]);
        $this->refreshTotal($paper);
    }

    private function groupRules(): array
    {
        return [
            'heading' => 'nullable|string|max:600',
            'instruction' => 'nullable|string|max:600',
            'passage' => 'nullable|string|max:6000',
            'words' => 'nullable|string|max:600',
            'attempt' => 'nullable|integer|min:1|max:30',
            'marks' => 'nullable|numeric|min:0|max:500',
            'lines' => 'nullable|integer|min:0|max:30',
            'section' => 'required|in:'.implode(',', PaperLayout::SECTION_KEYS),
        ];
    }

    private function groupFrom(array $d, Request $request): array
    {
        return [
            'section' => $d['section'], 'heading' => trim((string) ($d['heading'] ?? '')), 'instruction' => trim((string) ($d['instruction'] ?? '')),
            'passage' => trim((string) ($d['passage'] ?? '')), 'words' => PaperLayout::words($d['words'] ?? ''),
            'attempt' => filled($d['attempt'] ?? null) ? (int) $d['attempt'] : null, 'choice' => $request->boolean('choice'),
            'marks' => filled($d['marks'] ?? null) && (float) $d['marks'] > 0 ? (float) $d['marks'] : null, 'lines' => (int) ($d['lines'] ?? 0),
        ];
    }

    /** New group (Q1, Q2 ...): instruction, passage, word box, "attempt any N", answer lines. */
    public function storeGroup(Request $request, GeneratedPaper $paper)
    {
        $d = $request->validate($this->groupRules());
        $groups = (array) (((array) $paper->layout)['groups'] ?? []);
        $g = ['key' => PaperLayout::newKey($groups), 'type' => 'short'] + $this->groupFrom($d, $request);
        $groups[] = $g;
        $this->saveGroups($paper, $groups);

        return back()->with('success', 'Naya group (sawal ka hissa) ban gaya. Ab sawal ke "Edit" mein usay is group mein daalen.');
    }

    public function updateGroup(Request $request, GeneratedPaper $paper, string $key)
    {
        $d = $request->validate($this->groupRules());
        $groups = (array) (((array) $paper->layout)['groups'] ?? []);
        $found = false;
        foreach ($groups as $i => $g) {
            if (($g['key'] ?? null) === $key) {
                $groups[$i] = array_merge($g, $this->groupFrom($d, $request));
                $found = true;
            }
        }
        abort_unless($found, 404);
        $this->saveGroups($paper, $groups);

        return back()->with('success', 'Group theek ho gaya.');
    }

    public function destroyGroup(GeneratedPaper $paper, string $key)
    {
        $groups = array_values(array_filter((array) (((array) $paper->layout)['groups'] ?? []), fn ($g) => ($g['key'] ?? null) !== $key));
        GeneratedPaperItem::where('generated_paper_id', $paper->id)->where('group_key', $key)->update(['group_key' => null]);
        $this->saveGroups($paper, $groups);

        return back()->with('success', 'Group hata diya gaya (uske sawal paper mein baqi hain).');
    }

    public function moveGroup(Request $request, GeneratedPaper $paper, string $key)
    {
        $dir = $request->validate(['dir' => 'required|in:up,down'])['dir'];
        $groups = array_values((array) (((array) $paper->layout)['groups'] ?? []));
        $pos = array_search($key, array_column($groups, 'key'), true);
        $to = $dir === 'up' ? $pos - 1 : $pos + 1;
        if ($pos === false || ! isset($groups[$to])) {
            return back();
        }
        [$groups[$pos], $groups[$to]] = [$groups[$to], $groups[$pos]];
        $this->saveGroups($paper, $groups);

        return back();
    }

    /** Move a question up or down among the questions of the same group (or the same type when it has no group). */
    public function moveItem(Request $request, GeneratedPaper $paper, int $item)
    {
        $dir = $request->validate(['dir' => 'required|in:up,down'])['dir'];
        $it = $this->itemOf($paper, $item);
        $type = $it->question?->type;
        $same = GeneratedPaperItem::with('question')->where('generated_paper_id', $paper->id)->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($i) => $it->group_key ? $i->group_key === $it->group_key : (! $i->group_key && $i->question?->type === $type))->values();
        $pos = $same->search(fn ($i) => $i->id === $it->id);
        $other = $same->get($dir === 'up' ? $pos - 1 : $pos + 1);
        if ($pos === 0 && $dir === 'up' || ! $other) {
            return back();
        }
        [$a, $b] = [$it->sort_order, $other->sort_order];
        if ($a === $b) {
            $b = $a + ($dir === 'up' ? -1 : 1);
        }
        $it->update(['sort_order' => $b]);
        $other->update(['sort_order' => $a]);

        return back();
    }

    /** Write a brand new question straight into this paper (also kept in the bank). */
    public function addOwnItem(Request $request, GeneratedPaper $paper)
    {
        $d = $request->validate([
            'type' => 'required|in:'.implode(',', self::TYPES),
            'question_text' => 'required|string|max:3000',
            'marks' => 'required|numeric|min:0|max:100',
            'options' => 'nullable|array',
            'options.*' => 'nullable|string|max:500',
            'correct_answer' => 'nullable|string|max:1000',
            'group_key' => 'nullable|string|max:20',
        ]);
        $opts = null;
        if ($d['type'] === 'mcq') {
            $opts = [];
            foreach (['a', 'b', 'c', 'd'] as $k) {
                $v = trim((string) ($d['options'][$k] ?? ''));
                if ($v !== '') {
                    $opts[$k] = $v;
                }
            }
            if (count($opts) < 2) {
                return back()->withInput()->withErrors(['paper' => 'MCQ mein kam az kam 2 options chahiye.']);
            }
        }
        $q = PaperQuestion::create([
            'class_name' => $paper->class_name, 'subject' => $paper->subject, 'type' => $d['type'], 'difficulty' => 'medium',
            'source' => 'additional', 'question_text' => trim($d['question_text']), 'options' => $opts,
            'correct_answer' => filled($d['correct_answer'] ?? null) ? trim($d['correct_answer']) : null, 'default_marks' => $d['marks'],
        ]);
        GeneratedPaperItem::create([
            'generated_paper_id' => $paper->id, 'paper_question_id' => $q->id,
            'sort_order' => (int) GeneratedPaperItem::where('generated_paper_id', $paper->id)->max('sort_order') + 1, 'marks' => $d['marks'],
            'group_key' => $this->validGroup($paper, $d['group_key'] ?? null),
        ]);
        $this->refreshTotal($paper);

        return back()->with('success', 'Aapka sawal paper mein shamil ho gaya.');
    }

    public function printView(GeneratedPaper $paper, Request $request)
    {
        $paper->load('items.question.chapter');
        $showKey = $request->boolean('key', false);
        $built = PaperLayout::build($paper);

        return view('papers.print', compact('paper', 'showKey', 'built'));
    }
}

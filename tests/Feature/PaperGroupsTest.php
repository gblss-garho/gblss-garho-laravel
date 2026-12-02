<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\PaperFormat;
use App\Models\User;
use App\Support\PastPaperReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Monthly Test (Word paper, Q1-Q7: MCQs, passage, word box, "any FOUR", A OR B, dialogue) is the model paper. */
class PaperGroupsTest extends TestCase
{
    use RefreshDatabase;

    private function text(): string
    {
        return file_get_contents(base_path('tests/fixtures/monthly_test_oct.txt'));
    }

    private function teacher(): User
    {
        static $n = 0;

        return User::factory()->create(['role' => 'teacher', 'email' => 'grp'.(++$n).'@example.com']);
    }

    private function paper(User $t, array $extra = []): GeneratedPaper
    {
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => $this->text(), 'format_name' => 'Monthly'])->assertSessionHas('success');
        $this->actingAs($t)->post('/papers/quick', ['reference' => PaperFormat::first()->id] + $extra)->assertRedirect();

        return GeneratedPaper::with('items.question')->orderBy('id')->first();
    }

    private function sheet(User $t, GeneratedPaper $p): string
    {
        $full = $this->actingAs($t)->get("/papers/{$p->id}/print")->assertOk()->getContent();

        return substr($full, strpos($full, 'id="sheet"'));
    }

    public function test_reader_finds_groups_passage_word_box_and_choices(): void
    {
        $r = PastPaperReader::parse($this->text());
        $this->assertCount(7, $r['groups']);
        $this->assertSame(24, count($r['items']));
        $this->assertSame('board', $r['meta']['scheme']);
        $this->assertSame(100.0, $r['meta']['total']);
        $this->assertSame('MONTHLY TEST OCTOBER 2026', $r['meta']['title']);
        $this->assertStringContainsString('Ali jumped out of his bed', $r['groups'][1]['passage']);
        $this->assertSame(15.0, $r['groups'][1]['marks']);
        $this->assertSame(['mine', 'yours', 'his', 'hers', 'ours', 'theirs', 'its'], $r['groups'][2]['words']);
        $this->assertSame(4, $r['groups'][3]['attempt']);
        $this->assertSame(4, $r['groups'][3]['lines']);
        $this->assertSame(1, $r['groups'][4]['attempt']);
        $this->assertTrue($r['groups'][5]['choice']);
        $this->assertSame(0, collect($r['items'])->where('group', 6)->count());
        $this->assertSame('45 Minutes', PastPaperReader::duration($this->text()));
        // plain "1. 2. 3." papers still read the old way
        $this->assertSame([], PastPaperReader::parse("Q.1 Choose.\n1. Cap?\na) A\nb) B\nQ.2 Fill in the blanks.\n1. W ___\n")['groups']);
    }

    public function test_runs_together_paragraphs_are_split(): void
    {
        $r = PastPaperReader::parse("Q4: Write a note. (10 Marks)[40 Marks]Q5: Write a letter. (15 Marks)\nQ6: Define. (5 Marks)");
        $this->assertCount(3, $r['groups']);
        $this->assertSame(15.0, $r['groups'][1]['marks']);
    }

    public function test_word_paper_prints_like_the_original_and_totals_100(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $this->assertSame(100.0, (float) $p->total_marks);
        $h = $this->sheet($t, $p);
        $this->actingAs($t)->get("/papers/{$p->id}/print")->assertSee('MONTHLY TEST OCTOBER 2026');
        $this->assertStringContainsString('Multiple Choice Questions (MCQs)', $h);
        $this->assertStringContainsString('Constructed Response Questions (CRQs)', $h);
        $this->assertStringContainsString('Extended Response Questions (ERQs)', $h);
        $this->assertStringContainsString('20 marks', $h);
        $this->assertSame(1, substr_count($h, '(2 marks Each)'));
        $this->assertStringContainsString('class="passage"', $h);
        $this->assertStringContainsString('mine   ·   yours', $h);
        $this->assertSame(1, substr_count($h, 'class="or-row"'));
        $this->assertSame(4, substr_count($h, 'class="nl"'));
        $this->assertStringContainsString('Surname', $h);
        $this->assertStringContainsString('Q.7: Write a short dialogue', $h);
        // no per-question marks on the MCQs, but 3/4/4/4 shown in the passage group
        $this->assertStringNotContainsString('(2 marks)', $h);
        $this->assertStringContainsString('(4 marks)', $h);
        $this->assertStringNotContainsString('Marks ka hisab', $this->actingAs($t)->get("/papers/{$p->id}/print")->getContent());
    }

    public function test_page_x_of_y_and_long_date_and_header_fields(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $full = $this->actingAs($t)->get("/papers/{$p->id}/print")->getContent();
        $this->assertStringContainsString('counter(page)', $full);
        $this->assertStringContainsString('counter(pages)', $full);

        $this->actingAs($t)->put("/papers/{$p->id}", [
            'exam_title' => 'T', 'version_label' => 'Set A', 'class_name' => 'VII', 'subject' => 'English', 'duration' => '45 Minutes', 'medium' => 'english',
            'exam_date' => '2026-10-19', 'long_date' => 1, 'scheme' => 'classic', 'fields' => ['student', 'roll'], 'banner' => 'MID TEST',
        ])->assertRedirect();
        $full = $this->actingAs($t)->get("/papers/{$p->id}/print")->getContent();
        $this->assertStringContainsString('Monday, 19 October 2026', $full);
        $this->assertStringContainsString('Roll No.', substr($full, strpos($full, 'id="sheet"')));
        $this->assertStringContainsString('MID TEST', $full);
        $h = substr($full, strpos($full, 'id="sheet"'));
        $this->assertStringNotContainsString("Father's Name", $h);
        $this->assertStringContainsString('Objective', $h);
    }

    public function test_total_typed_by_teacher_is_checked_against_the_questions(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $this->actingAs($t)->put("/papers/{$p->id}", [
            'exam_title' => 'T', 'version_label' => 'Set A', 'class_name' => 'VII', 'subject' => 'English', 'duration' => '45 Minutes', 'medium' => 'english', 'total_marks' => 80,
        ])->assertRedirect();
        $this->actingAs($t)->get("/papers/{$p->id}/print")->assertSee('Marks ka hisab')->assertSee('100');
        $this->assertSame(80.0, (float) $p->fresh()->total_marks);

        $this->actingAs($t)->put("/papers/{$p->id}", [
            'exam_title' => 'T', 'version_label' => 'Set A', 'class_name' => 'VII', 'subject' => 'English', 'duration' => '45 Minutes', 'medium' => 'english', 'total_marks' => '',
        ]);
        $this->assertSame(100.0, (float) $p->fresh()->total_marks);
    }

    public function test_group_marks_mismatch_is_flagged(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $item = $p->items->first(fn ($i) => $i->group_key === 'g2');
        $this->actingAs($t)->put("/papers/{$p->id}/items/{$item->id}", ['question_text' => $item->question->question_text, 'marks' => 5, 'type' => 'short'])->assertRedirect();
        $this->actingAs($t)->get("/papers/{$p->id}/print")->assertSee('Q.2: heading mein 15 marks');
    }

    public function test_sets_keep_passage_and_shuffle_word_box(): void
    {
        $t = $this->teacher();
        $this->paper($t, ['sets' => 2]);
        $a = GeneratedPaper::orderBy('id')->first();
        $b = GeneratedPaper::orderBy('id')->skip(1)->first();
        $this->assertSame($a->layout['groups'][1]['passage'], $b->layout['groups'][1]['passage']);
        $this->assertEqualsCanonicalizing($a->layout['groups'][2]['words'], $b->layout['groups'][2]['words']);
        $this->assertSame(100.0, (float) $b->total_marks);
        $this->assertSame($a->items()->count(), $b->items()->count());
        // set A is the old paper's order, questions stay in their own group
        $ga = $a->items->groupBy('group_key')->map->count();
        $gb = $b->items->groupBy('group_key')->map->count();
        $this->assertEquals($ga->all(), $gb->all());
    }

    public function test_group_tools_and_answer_lines(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $this->actingAs($t)->post("/papers/{$p->id}/groups", ['section' => 'short', 'heading' => 'Read and answer', 'passage' => 'A cat sat.', 'words' => 'cat, mat', 'attempt' => 2, 'marks' => 6, 'lines' => 2])->assertRedirect();
        $p->refresh();
        $this->assertSame('g8', last($p->layout['groups'])['key']);
        // the old paper's printed total (100) is kept, and the page warns that the questions now add up to 106
        $this->assertSame(100.0, (float) $p->total_marks);
        $this->actingAs($t)->get("/papers/{$p->id}/print")->assertSee('Marks ka hisab')->assertSee('106');
        $h = $this->sheet($t, $p);
        $this->assertStringContainsString('Read and answer (Attempt any 2)', $h);
        $this->actingAs($t)->post("/papers/{$p->id}/groups/g8/move", ['dir' => 'up'])->assertRedirect();
        $this->actingAs($t)->put("/papers/{$p->id}/groups/g8", ['section' => 'long', 'heading' => 'Changed', 'marks' => 4])->assertRedirect();
        $this->assertSame('long', collect($p->fresh()->layout['groups'])->firstWhere('key', 'g8')['section']);
        $this->actingAs($t)->delete("/papers/{$p->id}/groups/g8")->assertRedirect();
        $this->assertNull(collect($p->fresh()->layout['groups'])->firstWhere('key', 'g8'));

        $this->actingAs($t)->put("/papers/{$p->id}", [
            'exam_title' => 'T', 'version_label' => 'Set A', 'class_name' => 'VII', 'subject' => 'English', 'duration' => '45 Minutes', 'medium' => 'english', 'answer_lines' => 1,
        ]);
        $this->assertGreaterThan(20, substr_count($this->sheet($t, $p), 'class="al-line"'));
    }

    public function test_moving_a_question_into_another_group(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $item = $p->items->first(fn ($i) => $i->group_key === 'g1');
        $this->actingAs($t)->put("/papers/{$p->id}/items/{$item->id}", ['question_text' => $item->question->question_text, 'marks' => 2, 'type' => 'mcq', 'options' => ['a' => 'x', 'b' => 'y'], 'group_key' => 'g3'])->assertRedirect();
        $this->assertSame('g3', $item->fresh()->group_key);
    }

    public function test_saved_paper_keeps_groups_in_new_format(): void
    {
        $t = $this->teacher();
        $p = $this->paper($t);
        $this->actingAs($t)->post("/papers/{$p->id}/format", ['name' => 'Copy of monthly'])->assertRedirect();
        $f = PaperFormat::where('name', 'Copy of monthly')->first();
        $this->assertCount(7, $f->layout['groups']);
        $this->assertTrue($f->hasReference());
        $this->actingAs($t)->post('/papers/quick', ['reference' => $f->id])->assertRedirect();
        $n = GeneratedPaper::orderByDesc('id')->first();
        $this->assertSame(24, $n->items()->count());
        $this->assertStringContainsString('class="passage"', $this->sheet($t, $n));
    }
}

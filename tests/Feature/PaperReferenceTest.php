<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\GeneratedPaperItem;
use App\Models\PaperFormat;
use App\Models\PaperQuestion;
use App\Models\User;
use App\Support\PastPaperReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperReferenceTest extends TestCase
{
    use RefreshDatabase;

    private const PAPER = "Time: 2 Hours\nQ.1 Choose the correct option.\n1. Capital of Pakistan?\na) Karachi\nb) Islamabad\nc) Lahore\nd) Quetta\nQ.2 Answer the following short questions.\n1. What is a noun? (4 Marks)\n2. Define verb.\n";

    private function teacher(): User
    {
        static $n = 0;

        return User::factory()->create(['role' => 'teacher', 'email' => 'ref'.(++$n).'@example.com']);
    }

    private function importAndMake(User $t): GeneratedPaper
    {
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER, 'format_name' => 'Annual VII']);
        $f = PaperFormat::first();
        $this->actingAs($t)->post('/papers/quick', ['reference' => $f->id])->assertRedirect();

        return GeneratedPaper::with('items.question')->latest('id')->first();
    }

    public function test_import_keeps_reference_ids_and_marks_written_in_the_question(): void
    {
        $this->actingAs($this->teacher())->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER]);
        $f = PaperFormat::first();
        $this->assertTrue($f->hasReference());
        $this->assertCount(3, $f->question_ids);
        $this->assertSame('VII', $f->class_name);
        $this->assertSame('English', $f->subject);
        $q = PaperQuestion::where('question_text', 'What is a noun?')->first();
        $this->assertNotNull($q);
        $this->assertEquals(4, $q->default_marks);
        $this->assertEquals(2, PaperQuestion::where('question_text', 'Define verb.')->first()->default_marks);
    }

    public function test_reader_takes_marks_from_text(): void
    {
        $r = PastPaperReader::parse("Q.1 Short questions\n1. Why? Marks: 05\n");
        $this->assertSame('Why?', $r['items'][0]['text']);
        $this->assertEquals(5, $r['items'][0]['marks']);
    }

    public function test_paper_made_from_a_past_paper_has_the_same_questions_in_order(): void
    {
        $paper = $this->importAndMake($this->teacher());
        $this->assertSame(['Capital of Pakistan?', 'What is a noun?', 'Define verb.'], $paper->items->map(fn ($i) => $i->question->question_text)->all());
        $this->assertEquals(7, $paper->total_marks); // 1 + 4 + 2
        $this->assertSame('VII', $paper->class_name);
        $this->assertSame('English', $paper->subject);
    }

    public function test_quick_with_a_missing_reference_shows_an_error(): void
    {
        $this->actingAs($this->teacher())->post('/papers/quick', ['reference' => 999])->assertSessionHasErrors('generate');
        $this->assertSame(0, GeneratedPaper::count());
    }

    public function test_swap_uses_another_bank_question_of_the_same_type_and_needs_a_spare(): void
    {
        $t = $this->teacher();
        $paper = $this->importAndMake($t);
        $item = $paper->items->firstWhere(fn ($i) => $i->question->question_text === 'What is a noun?');

        $this->actingAs($t)->post("/papers/{$paper->id}/items/{$item->id}/swap")->assertSessionHasErrors('paper');

        $spare = PaperQuestion::create(['class_name' => 'VII', 'subject' => 'english ', 'type' => 'short', 'difficulty' => 'easy', 'source' => 'exercise', 'question_text' => 'Spare Q', 'default_marks' => 3]);
        $this->actingAs($t)->post("/papers/{$paper->id}/items/{$item->id}/swap")->assertSessionHasNoErrors();
        $this->assertSame($spare->id, $item->fresh()->paper_question_id);
        $this->assertEquals(3 + 1 + 2, $paper->fresh()->total_marks);
    }

    public function test_remove_and_add_question_keep_the_total_right(): void
    {
        $t = $this->teacher();
        $paper = $this->importAndMake($t);
        $item = $paper->items->firstWhere(fn ($i) => $i->question->question_text === 'What is a noun?');
        $this->actingAs($t)->delete("/papers/{$paper->id}/items/{$item->id}")->assertRedirect();
        $this->assertSame(2, GeneratedPaperItem::where('generated_paper_id', $paper->id)->count());
        $this->assertEquals(3, $paper->fresh()->total_marks);

        $this->actingAs($t)->post("/papers/{$paper->id}/items", ['type' => 'long'])->assertSessionHasErrors('paper');
        PaperQuestion::create(['class_name' => 'VII', 'subject' => 'English', 'type' => 'long', 'difficulty' => 'easy', 'source' => 'exercise', 'question_text' => 'Essay', 'default_marks' => 5]);
        $this->actingAs($t)->post("/papers/{$paper->id}/items", ['type' => 'long'])->assertSessionHasNoErrors();
        $this->assertSame(3, GeneratedPaperItem::where('generated_paper_id', $paper->id)->count());
        $this->assertEquals(8, $paper->fresh()->total_marks);
    }

    public function test_edit_changes_a_copy_and_leaves_the_bank_question_alone(): void
    {
        $t = $this->teacher();
        $paper = $this->importAndMake($t);
        $item = $paper->items->firstWhere(fn ($i) => $i->question->question_text === 'Define verb.');
        $orig = $item->paper_question_id;

        $this->actingAs($t)->put("/papers/{$paper->id}/items/{$item->id}", ['question_text' => 'Define adverb.', 'marks' => 3])->assertSessionHasNoErrors();
        $this->assertNotSame($orig, $item->fresh()->paper_question_id);
        $this->assertSame('Define verb.', PaperQuestion::find($orig)->question_text);
        $this->assertSame('Define adverb.', $item->fresh()->question->question_text);
        $this->assertEquals(1 + 4 + 3, $paper->fresh()->total_marks);

        // only the marks changed -> same question
        $item2 = $paper->fresh()->items->firstWhere(fn ($i) => $i->question->question_text === 'What is a noun?');
        $q = $item2->paper_question_id;
        $this->actingAs($t)->put("/papers/{$paper->id}/items/{$item2->id}", ['question_text' => 'What is a noun?', 'marks' => 2]);
        $this->assertSame($q, $item2->fresh()->paper_question_id);
        $this->assertEquals(2, $item2->fresh()->marks);
    }

    public function test_mcq_edit_needs_two_options(): void
    {
        $t = $this->teacher();
        $paper = $this->importAndMake($t);
        $item = $paper->items->firstWhere(fn ($i) => $i->question->type === 'mcq');
        $this->actingAs($t)->put("/papers/{$paper->id}/items/{$item->id}", ['question_text' => 'X?', 'marks' => 1, 'options' => ['a' => 'only one']])->assertSessionHasErrors('paper');
        $this->actingAs($t)->put("/papers/{$paper->id}/items/{$item->id}", ['question_text' => 'X?', 'marks' => 1, 'options' => ['a' => 'One', 'b' => 'Two'], 'correct_answer' => 'b'])->assertSessionHasNoErrors();
        $this->assertSame('b', $item->fresh()->question->correct_answer);
    }

    public function test_pages_show_the_reference_choice_and_edit_buttons_and_guests_are_blocked(): void
    {
        $t = $this->teacher();
        $paper = $this->importAndMake($t);
        $this->actingAs($t)->get('/papers')->assertOk()->assertSee('Purane paper se shuru karen')->assertSee('Isi jaisa paper banayen');
        $this->actingAs($t)->get("/papers/{$paper->id}/print")->assertOk()->assertSee('Badlen')->assertSee('Save karen')->assertSee('Bank se');

        auth()->logout();
        $item = $paper->items->first();
        $this->post("/papers/{$paper->id}/items/{$item->id}/swap")->assertRedirect();
        $this->assertNotNull($item->fresh());
    }

    public function test_uploading_the_same_paper_again_does_not_duplicate_questions(): void
    {
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER]);
        $first = PaperFormat::first()->question_ids;
        $q = PaperQuestion::find($first[0]);
        $q->update(['correct_answer' => 'b']);

        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER]);
        $this->assertSame(3, PaperQuestion::count());
        $this->assertSame(2, PaperFormat::count());
        $this->assertSame($first, PaperFormat::latest('id')->first()->question_ids);
        $this->assertSame('b', $q->fresh()->correct_answer);
    }
}

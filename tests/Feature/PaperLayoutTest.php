<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\GeneratedPaperItem;
use App\Models\PaperFormat;
use App\Models\PaperQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperLayoutTest extends TestCase
{
    use RefreshDatabase;

    private const PAPER = "Time: 2 Hours\nQ.1 Choose the correct option.\n1. Capital of Pakistan?\na) Karachi\nb) Islamabad\nc) Lahore\nd) Quetta\nQ.2 Fill in the blanks.\n1. Water boils at ____ degrees.\nQ.3 Answer the following short questions.\n1. What is a noun?\n2. Define verb.\nQ.4 Write a detailed answer.\n1. Explain photosynthesis.\n";

    private function teacher(): User
    {
        static $n = 0;

        return User::factory()->create(['role' => 'teacher', 'email' => 'lay'.(++$n).'@example.com']);
    }

    private function paper(User $t): GeneratedPaper
    {
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER, 'format_name' => 'Annual VII']);
        $this->actingAs($t)->post('/papers/quick', ['reference' => PaperFormat::first()->id])->assertRedirect();

        return GeneratedPaper::with('items.question')->latest('id')->first();
    }

    public function test_print_page_has_three_sections_a_b_c_on_a4(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        $full = $this->actingAs($t)->get("/papers/{$paper->id}/print")->assertOk()->getContent();
        $this->assertStringContainsString('size: A4', $full);
        $html = substr($full, strpos($full, 'id="sheet"'));

        $this->assertStringContainsString('Section A', $html);
        $this->assertStringContainsString('Section B', $html);
        $this->assertStringContainsString('Section C', $html);
        $this->assertStringNotContainsString('Section D', $html);
        // objective part holds MCQs and fill-in-the-blanks together
        $a = strpos($html, 'Section A');
        $b = strpos($html, 'Section B');
        $objective = substr($html, $a, $b - $a);
        $this->assertStringContainsString('Capital of Pakistan?', $objective);
        $this->assertStringContainsString('Water boils at', $objective);
        $this->assertStringNotContainsString('What is a noun?', $objective);
    }

    public function test_paper_settings_can_be_edited_including_section_headings(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        $this->actingAs($t)->put("/papers/{$paper->id}", [
            'exam_title' => 'Terminal Examination 2026', 'version_label' => 'Set B', 'class_name' => 'VIII', 'subject' => 'English',
            'duration' => '2 Hours', 'exam_date' => '2026-12-07', 'medium' => 'english', 'total_marks' => '40',
            'instructions' => 'Attempt all questions.', 'titles' => ['objective' => 'Objective Part'], 'notes' => ['long' => 'Attempt any one.'],
        ])->assertSessionHasNoErrors();

        $p = $paper->fresh();
        $this->assertSame('Terminal Examination 2026', $p->exam_title);
        $this->assertSame('VIII', $p->class_name);
        $this->assertEquals(40, $p->total_marks);
        $html = $this->actingAs($t)->get("/papers/{$paper->id}/print")->getContent();
        $this->assertStringContainsString('Objective Part', $html);
        $this->assertStringContainsString('Attempt any one.', $html);
        $this->assertStringContainsString('07-12-2026', $html);

        // blank total = sum of the questions again
        $this->actingAs($t)->put("/papers/{$paper->id}", [
            'exam_title' => 'T', 'version_label' => 'Set A', 'class_name' => 'VIII', 'subject' => 'English', 'duration' => '1 Hour', 'medium' => 'sindhi', 'total_marks' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame('rtl', $paper->fresh()->direction);
        $this->assertEquals(1 + 1 + 2 + 2 + 5, $paper->fresh()->total_marks);
    }

    public function test_changing_a_questions_type_moves_it_to_the_other_section(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        $item = $paper->items->firstWhere(fn ($i) => $i->question->question_text === 'What is a noun?');

        $this->actingAs($t)->put("/papers/{$paper->id}/items/{$item->id}", ['question_text' => 'What is a noun?', 'type' => 'long', 'marks' => 5])->assertSessionHasNoErrors();
        $this->assertSame('long', $item->fresh()->question->type);
        $this->assertSame('short', PaperQuestion::where('question_text', 'What is a noun?')->orderBy('id')->first()->type);

        $html = $this->actingAs($t)->get("/papers/{$paper->id}/print")->getContent();
        $html = substr($html, strpos($html, 'id="sheet"'));
        $c = strpos($html, 'Section C');
        $this->assertNotFalse($c);
        $this->assertStringContainsString('What is a noun?', substr($html, $c));
    }

    public function test_questions_can_be_moved_up_and_down_within_their_type(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        $shorts = fn () => GeneratedPaperItem::with('question')->where('generated_paper_id', $paper->id)->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($i) => $i->question->type === 'short')->map(fn ($i) => $i->question->question_text)->values()->all();
        $this->assertSame(['What is a noun?', 'Define verb.'], $shorts());

        $second = $paper->items->firstWhere(fn ($i) => $i->question->question_text === 'Define verb.');
        $this->actingAs($t)->post("/papers/{$paper->id}/items/{$second->id}/move", ['dir' => 'up'])->assertRedirect();
        $this->assertSame(['Define verb.', 'What is a noun?'], $shorts());
        $this->actingAs($t)->post("/papers/{$paper->id}/items/{$second->id}/move", ['dir' => 'up'])->assertRedirect(); // already first: no change
        $this->assertSame(['Define verb.', 'What is a noun?'], $shorts());
        $this->actingAs($t)->post("/papers/{$paper->id}/items/{$second->id}/move", ['dir' => 'down'])->assertRedirect();
        $this->assertSame(['What is a noun?', 'Define verb.'], $shorts());
    }

    public function test_own_question_can_be_written_into_the_paper(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        $this->actingAs($t)->post("/papers/{$paper->id}/items/own", ['type' => 'mcq', 'question_text' => 'Pick one?', 'marks' => 1, 'options' => ['a' => 'x'], 'correct_answer' => 'a'])->assertSessionHasErrors('paper');
        $this->actingAs($t)->post("/papers/{$paper->id}/items/own", ['type' => 'mcq', 'question_text' => 'Pick one?', 'marks' => 1, 'options' => ['a' => 'x', 'b' => 'y'], 'correct_answer' => 'b'])->assertSessionHasNoErrors();
        $this->assertSame(6, GeneratedPaperItem::where('generated_paper_id', $paper->id)->count());
        $this->assertTrue(PaperQuestion::where('question_text', 'Pick one?')->where('source', 'additional')->exists());
        $this->assertEquals(12, $paper->fresh()->total_marks);
    }

    public function test_guests_cannot_change_papers(): void
    {
        $t = $this->teacher();
        $paper = $this->paper($t);
        auth()->logout();
        $this->put("/papers/{$paper->id}", ['exam_title' => 'X'])->assertRedirect();
        $this->assertNotSame('X', $paper->fresh()->exam_title);
    }
}

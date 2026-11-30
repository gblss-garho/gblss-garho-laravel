<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\PaperQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperToolsTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(): User
    {
        return User::factory()->create(['role' => 'teacher', 'email' => 'pt@example.com']);
    }

    private function bank(): void
    {
        foreach (['easy', 'medium', 'hard'] as $d) {
            for ($i = 1; $i <= 3; $i++) {
                PaperQuestion::create(['class_name' => 'VII', 'subject' => 'English', 'type' => 'mcq', 'difficulty' => $d, 'source' => 'exercise',
                    'question_text' => "MCQ $d $i", 'options' => ['a' => 'x', 'b' => 'y'], 'correct_answer' => 'a', 'default_marks' => 1]);
            }
            PaperQuestion::create(['class_name' => 'VII', 'subject' => 'English', 'type' => 'short', 'difficulty' => $d, 'source' => 'exercise',
                'question_text' => "Short $d", 'default_marks' => 2]);
        }
    }

    private function form(array $over = []): array
    {
        return $over + ['class_name' => 'VII', 'subject' => 'English', 'exam_title' => 'Test', 'version_label' => 'Set A',
            'duration' => '1 Hour', 'total_marks' => 10];
    }

    public function test_count_mode_picks_each_type_and_totals_marks(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->post('/papers/generate', $this->form(['mcq_count' => 5, 'short_count' => 2]))->assertRedirect();

        $paper = GeneratedPaper::with('items.question')->first();
        $this->assertCount(7, $paper->items);
        $this->assertSame(5, $paper->items->where('question.type', 'mcq')->count());
        $this->assertEquals(5 + 2 * 2, (float) $paper->total_marks);
        // Mixed levels: 5 MCQs from 3 / 3 / 3 means every level appears.
        $levels = $paper->items->where('question.type', 'mcq')->pluck('question.difficulty')->unique();
        $this->assertCount(3, $levels);
    }

    public function test_count_mode_warns_when_bank_is_short(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->post('/papers/generate', $this->form(['mcq_count' => 20]))
            ->assertRedirect()->assertSessionHas('warnings');
        $this->assertSame(9, GeneratedPaper::first()->items()->count());
    }

    public function test_sets_create_several_papers_with_same_questions(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->post('/papers/generate', $this->form(['mcq_count' => 4, 'sets' => 3]))->assertRedirect();
        $this->assertSame(3, GeneratedPaper::count());
        $this->assertSame(['Set A', 'Set B', 'Set C'], GeneratedPaper::orderBy('id')->pluck('version_label')->all());
        $ids = GeneratedPaper::with('items')->get()->map(fn ($p) => $p->items->pluck('paper_question_id')->sort()->values()->all());
        $this->assertSame($ids[0], $ids[1]);
        $this->assertSame($ids[0], $ids[2]);
    }

    public function test_marks_mode_still_works(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->post('/papers/generate', $this->form(['total_marks' => 6]))->assertRedirect();
        $this->assertGreaterThan(0, GeneratedPaper::first()->items()->count());
    }

    public function test_print_groups_into_sections(): void
    {
        $this->bank();
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 3, 'short_count' => 1]));
        $p = GeneratedPaper::first();
        $this->actingAs($t)->get("/papers/{$p->id}/print?key=1")->assertOk()
            ->assertSee('Section A')->assertSee('MCQs')->assertSee('Short Questions')->assertSee('Answer: a');
    }

    public function test_bulk_import_saves_mcq_with_letter_key(): void
    {
        $this->actingAs($this->teacher())->post('/papers/import', [
            'class_name' => 'VII', 'subject' => 'English', 'difficulty' => 'easy', 'source' => 'exercise',
            'written_type' => 'short', 'marks' => 2,
            'text' => "Capital of Pakistan?\na) Karachi\nb) Islamabad\nc) Lahore\nd) Quetta\nAns: b\n\nWhat is a noun?\nAns: A naming word",
        ])->assertRedirect();

        $this->assertSame(2, PaperQuestion::count());
        $mcq = PaperQuestion::where('type', 'mcq')->first();
        $this->assertSame('b', $mcq->correct_answer);
        $this->assertSame('Islamabad', $mcq->options['b']);
        $this->assertSame('short', PaperQuestion::where('type', '!=', 'mcq')->first()->type);
    }

    public function test_delete_question_and_paper_staff_only(): void
    {
        $this->bank();
        $q = PaperQuestion::first();
        $this->delete("/papers/questions/{$q->id}")->assertRedirect();
        $this->assertNotNull($q->fresh());

        $t = $this->teacher();
        $this->actingAs($t)->delete("/papers/questions/{$q->id}")->assertRedirect();
        $this->assertNull($q->fresh());

        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 2]));
        $p = GeneratedPaper::first();
        $this->actingAs($t)->delete("/papers/{$p->id}")->assertRedirect();
        $this->assertSame(0, GeneratedPaper::count());
    }

    public function test_papers_page_lists_questions_and_import_form(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->get('/papers')->assertOk()->assertSee('MCQ easy 1')->assertSee('Import karen');
    }

    public function test_subject_match_ignores_case_and_spaces(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())
            ->post('/papers/generate', $this->form(['subject' => '  english ', 'mcq_count' => 2]))->assertRedirect();
        $this->assertSame(2, GeneratedPaper::first()->items()->count());
        $this->assertSame('english', GeneratedPaper::first()->subject);
    }

    public function test_print_header_has_student_detail_boxes(): void
    {
        $this->bank();
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 1]));
        $this->actingAs($t)->get('/papers/'.GeneratedPaper::first()->id.'/print')->assertOk()
            ->assertSee('Student Name:')->assertSee("Father's Name:", false)->assertSee('Section:')
            ->assertSee('GR No.:')->assertSee('Seat No.:')->assertSee('1 mark<', false);
    }

    public function test_page_offers_bank_subjects_to_pick_from(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->get('/papers')->assertOk()
            ->assertSee('<option value="English">', false)->assertSee('Dashboard');
    }

    public function test_sindhi_and_urdu_papers_print_with_their_own_wording(): void
    {
        $this->bank();
        $t = $this->teacher();

        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 2, 'medium' => 'sindhi']));
        $p = GeneratedPaper::orderByDesc('id')->first();
        $this->assertSame('sindhi', $p->medium);
        $this->assertSame('rtl', $p->direction);
        $this->actingAs($t)->get("/papers/{$p->id}/print?key=1")->assertOk()
            ->assertSee('شاگرد جو نالو')->assertSee('پيءُ جو نالو')->assertSee('جي آر نمبر')->assertSee('گھڻ-چونڊ سوال')
            ->assertSee('(الف)', false)->assertSee('CustomSindhi.ttf', false);

        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 1, 'medium' => 'urdu']));
        $u = GeneratedPaper::orderByDesc('id')->first();
        $this->actingAs($t)->get("/papers/{$u->id}/print")->assertOk()
            ->assertSee('طالب علم کا نام')->assertSee('والد کا نام')->assertSee('کثیر الانتخابی سوالات');
    }

    public function test_english_paper_keeps_english_wording_and_class_is_printed_once_in_student_row(): void
    {
        $this->bank();
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/generate', $this->form(['mcq_count' => 1, 'medium' => 'english']));
        $p = GeneratedPaper::first();
        $html = $this->actingAs($t)->get("/papers/{$p->id}/print")->assertOk()->assertSee('Student Name:')->getContent();
        $this->assertSame(1, substr_count($html, '<strong>Class:</strong>'));
    }

    public function test_auto_medium_still_follows_the_subject(): void
    {
        $this->bank();
        $this->actingAs($this->teacher())->post('/papers/generate', $this->form(['mcq_count' => 1, 'medium' => 'auto']));
        $this->assertSame('english', GeneratedPaper::first()->medium);
    }
}

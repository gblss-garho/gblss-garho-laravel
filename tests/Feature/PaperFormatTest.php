<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\PaperFormat;
use App\Models\PaperQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperFormatTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'teacher', ?string $email = null): User
    {
        static $n = 0;

        return User::factory()->create(['role' => $role, 'email' => $email ?? 'pf'.(++$n).'@example.com']);
    }

    private function bank(): void
    {
        foreach (['easy', 'medium', 'hard'] as $d) {
            for ($i = 1; $i <= 4; $i++) {
                PaperQuestion::create(['class_name' => 'VII', 'subject' => 'English', 'type' => 'mcq', 'difficulty' => $d, 'source' => 'exercise',
                    'question_text' => "MCQ $d $i", 'options' => ['a' => 'x', 'b' => 'y'], 'correct_answer' => 'a', 'default_marks' => 1]);
            }
            for ($i = 1; $i <= 3; $i++) {
                PaperQuestion::create(['class_name' => 'VII', 'subject' => 'English', 'type' => 'short', 'difficulty' => $d, 'source' => 'exercise',
                    'question_text' => "Short $d $i", 'default_marks' => 2]);
            }
        }
    }

    public function test_quick_paper_from_a_ready_made_format(): void
    {
        $this->bank();
        $this->actingAs($this->user())->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'p:class_test'])
            ->assertRedirect();

        $p = GeneratedPaper::with('items.question')->first();
        $this->assertNotNull($p);
        $this->assertSame('Class Test', $p->exam_title);
        $this->assertSame('30 Minutes', $p->duration);
        $this->assertSame(10, $p->items->where('question.type', 'mcq')->count());
        $this->assertSame(3, $p->items->where('question.type', 'short')->count());
    }

    public function test_quick_paper_needs_login_and_a_known_format(): void
    {
        $this->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'p:monthly'])->assertRedirect();
        $this->assertSame(0, GeneratedPaper::count());

        $this->actingAs($this->user())->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'p:nope'])
            ->assertSessionHasErrors('generate');
        $this->actingAs($this->user())->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'f:9999'])
            ->assertSessionHasErrors('generate');
    }

    public function test_save_format_from_a_made_paper_and_reuse_it(): void
    {
        $this->bank();
        $t = $this->user();
        $this->actingAs($t)->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'p:class_test']);
        $p = GeneratedPaper::first();

        $this->actingAs($t)->post("/papers/{$p->id}/format", ['name' => 'Mera Test'])->assertRedirect();
        $f = PaperFormat::first();
        $this->assertSame('Mera Test', $f->name);
        $this->assertSame(['mcq' => 10, 'short' => 3], $f->counts);

        $this->actingAs($t)->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'f:'.$f->id])->assertRedirect();
        $this->assertSame(2, GeneratedPaper::count());
    }

    public function test_create_format_by_hand_needs_at_least_one_count(): void
    {
        $t = $this->user();
        $this->actingAs($t)->post('/papers/formats', ['name' => 'Empty', 'exam_title' => 'X', 'duration' => '1 Hour'])
            ->assertSessionHasErrors('format');
        $this->actingAs($t)->post('/papers/formats', ['name' => 'Mid VII', 'exam_title' => 'Mid Term', 'duration' => '2 Hours', 'mcq_count' => 8, 'long_count' => 2])
            ->assertRedirect();
        $this->assertSame(['mcq' => 8, 'long' => 2], PaperFormat::first()->counts);
    }

    public function test_import_old_paper_can_also_save_its_format(): void
    {
        $this->actingAs($this->user())->post('/papers/import', [
            'class_name' => 'VII', 'subject' => 'English', 'difficulty' => 'medium', 'source' => 'past_paper',
            'written_type' => 'short', 'marks' => 2, 'format_name' => 'Purana Annual VII',
            'text' => "Q1?\na) A\nb) B\nc) C\nd) D\nAns: a\n\nQ2?\na) A\nb) B\nc) C\nd) D\nAns: b\n\nDefine noun.\nAns: A name.",
        ])->assertRedirect();

        $this->assertSame(3, PaperQuestion::where('source', 'past_paper')->count());
        $f = PaperFormat::first();
        $this->assertSame('Purana Annual VII', $f->name);
        $this->assertSame(['mcq' => 2, 'short' => 1], $f->counts);
    }

    public function test_only_owner_or_admin_can_delete_a_format(): void
    {
        $a = $this->user('teacher', 'ta@example.com');
        $b = $this->user('teacher', 'tb@example.com');
        $admin = $this->user('admin', 'ad@example.com');
        $f = PaperFormat::create(['name' => 'F', 'created_by' => $a->id, 'counts' => ['mcq' => 5]]);

        $this->actingAs($b)->delete("/papers/formats/{$f->id}")->assertForbidden();
        $this->assertNotNull($f->fresh());
        $this->actingAs($admin)->delete("/papers/formats/{$f->id}")->assertRedirect();
        $this->assertNull($f->fresh());
    }

    public function test_page_shows_quick_form_and_formats(): void
    {
        PaperFormat::create(['name' => 'Mera Format', 'created_by' => 1, 'counts' => ['mcq' => 4, 'short' => 2]]);
        $this->actingAs($this->user())->get('/papers')->assertOk()
            ->assertSee('Naya paper: aasaan tareeqa')->assertSee('Monthly Test')->assertSee('Mera Format')->assertSee('4 MCQ + 2 Short');
    }

    public function test_print_page_has_the_save_format_box(): void
    {
        $this->bank();
        $t = $this->user();
        $this->actingAs($t)->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'p:class_test']);
        $this->actingAs($t)->get('/papers/'.GeneratedPaper::first()->id.'/print')->assertOk()->assertSee('Format save karen');
    }
}

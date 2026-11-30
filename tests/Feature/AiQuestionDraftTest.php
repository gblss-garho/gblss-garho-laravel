<?php

namespace Tests\Feature;

use App\Models\PaperQuestion;
use App\Models\User;
use App\Services\QuestionDrafter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiQuestionDraftTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(): User
    {
        return User::factory()->create(['role' => 'teacher', 'email' => 'ai@example.com']);
    }

    private function form(array $over = []): array
    {
        return $over + ['class_name' => 'VII', 'subject' => 'Science', 'material' => 'Photosynthesis is how plants make food using sunlight.',
            'mcq_count' => 1, 'written_count' => 1, 'written_type' => 'short', 'difficulty' => 'medium', 'language' => 'English'];
    }

    private function fakeReply(string $json): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => $json]]], 200)]);
    }

    public function test_converter_builds_import_text_and_drops_bad_items(): void
    {
        $raw = "Here you go:\n".json_encode([
            ['type' => 'mcq', 'text' => 'What do plants make?', 'options' => ['Food', 'Salt', 'Iron', 'Glass'], 'correct' => 0],
            ['type' => 'mcq', 'text' => 'Bad one', 'options' => ['a', 'b'], 'correct' => 1],
            ['type' => 'written', 'text' => 'Define photosynthesis.', 'answer' => 'Making food using light.'],
            ['type' => 'written', 'text' => ''],
        ]);
        $r = QuestionDrafter::toImportText($raw);

        $this->assertSame(2, $r['count']);
        $this->assertSame(2, $r['skipped']);
        $this->assertStringContainsString("a) Food\nb) Salt\nc) Iron\nd) Glass\nAns: a", $r['text']);
        $this->assertStringContainsString("Define photosynthesis.\nAns: Making food using light.", $r['text']);
    }

    public function test_converter_rejects_non_json(): void
    {
        $this->expectException(\RuntimeException::class);
        QuestionDrafter::toImportText('Sorry I cannot do that');
    }

    public function test_draft_goes_to_the_review_box_and_saves_nothing(): void
    {
        config(['ai_tutor.api_key' => 'test-key']);
        $this->fakeReply(json_encode([
            ['type' => 'mcq', 'text' => 'Q one?', 'options' => ['a1', 'b1', 'c1', 'd1'], 'correct' => 2],
            ['type' => 'written', 'text' => 'Explain X.', 'answer' => 'Because.'],
        ]));

        $this->actingAs($this->teacher())->post('/papers/ai-draft', $this->form())
            ->assertRedirect()->assertSessionHas('draft_text');
        $this->assertSame(0, PaperQuestion::count());
        $this->assertStringContainsString('Ans: c', session('draft_text'));
    }

    public function test_not_configured_shows_a_clear_error(): void
    {
        config(['ai_tutor.api_key' => null]);
        Http::fake();
        $this->actingAs($this->teacher())->post('/papers/ai-draft', $this->form())->assertSessionHasErrors('ai');
        Http::assertNothingSent();
    }

    public function test_daily_limit_stops_calls(): void
    {
        config(['ai_tutor.api_key' => 'test-key', 'ai_tutor.draft_daily_limit' => 1]);
        Cache::flush();
        $this->fakeReply(json_encode([['type' => 'written', 'text' => 'Q?', 'answer' => 'A']]));
        $t = $this->teacher();

        $this->actingAs($t)->post('/papers/ai-draft', $this->form())->assertSessionHas('draft_text');
        $this->actingAs($t)->post('/papers/ai-draft', $this->form())->assertSessionHasErrors('ai');
        Http::assertSentCount(1);
    }

    public function test_guests_and_parents_cannot_use_it(): void
    {
        Http::fake();
        $this->post('/papers/ai-draft', $this->form())->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'parent', 'email' => 'pp@example.com']))
            ->post('/papers/ai-draft', $this->form())->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_page_shows_the_ai_card(): void
    {
        $this->actingAs($this->teacher())->get('/papers')->assertOk()->assertSee('AI se sawal ka draft');
    }
}

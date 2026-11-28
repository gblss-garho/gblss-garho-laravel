<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoticeBoardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x-pass-1'), 'role' => 'admin', 'is_active' => 1]);
    }

    private function notice(string $id, string $text, array $extra = []): void
    {
        DB::table('notices')->insert(array_merge([
            'id' => $id, 'date' => now()->subDay(), 'text' => $text, 'type' => 'info', 'pinned' => false, 'expires_on' => null,
            'created_at' => now(), 'updated_at' => now(),
        ], $extra));
    }

    public function test_public_board_separates_pinned_recent_and_expired(): void
    {
        $this->notice('n1', 'Normal active notice');
        $this->notice('n2', 'Pinned important notice', ['pinned' => true]);
        $this->notice('n3', 'Old finished notice', ['expires_on' => now()->subDays(3)->toDateString()]);
        $this->notice('n4', 'Ends today notice', ['expires_on' => now('Asia/Karachi')->toDateString()]);

        $html = $this->get('/notices')->assertOk()->getContent();
        $this->assertStringContainsString('Normal active notice', $html);
        $this->assertStringContainsString('Ends today notice', $html);
        $this->assertStringContainsString('Old finished notice', $html);
        $this->assertLessThan(strpos($html, 'Normal active notice'), strpos($html, 'Pinned important notice'));
        $this->assertLessThan(strpos($html, 'Old finished notice'), strpos($html, 'Purane notices'));
        $this->assertStringContainsString('Zaroori notices', $html);
    }

    public function test_home_ticker_shows_only_active_notices_pinned_first(): void
    {
        $this->notice('a', 'Active ticker text');
        $this->notice('b', 'Expired ticker text', ['expires_on' => now()->subDays(2)->toDateString()]);
        $this->notice('c', 'Pinned ticker text', ['pinned' => true]);

        $html = $this->get('/')->assertOk()->assertSee('Active ticker text')->assertDontSee('Expired ticker text')->getContent();
        $this->assertLessThan(strpos($html, 'Active ticker text'), strpos($html, 'Pinned ticker text'));
    }

    public function test_notices_link_is_in_the_menu(): void
    {
        $this->get('/')->assertSee('/notices', false);
    }

    public function test_admin_adds_pinned_notice_with_expiry_and_it_is_admin_only(): void
    {
        $this->post('/admin/content/notice', ['text' => 'X'])->assertRedirect();
        $this->actingAs($this->admin());
        $exp = now()->addDays(5)->toDateString();
        $this->post('/admin/content/notice', ['text' => 'Sports day', 'type' => 'info', 'pinned' => 1, 'expires_on' => $exp])->assertRedirect();
        $row = DB::table('notices')->where('text', 'Sports day')->first();
        $this->assertTrue((bool) $row->pinned);
        $this->assertSame($exp, substr($row->expires_on, 0, 10));
        $this->get('/admin/content')->assertOk()->assertSee('Pinned')->assertSee('Sports day');
    }

    public function test_admin_edits_notice_and_toggles_pin(): void
    {
        $this->actingAs($this->admin());
        $this->notice('e1', 'Old wording');
        $this->get('/admin/content/notice/e1/edit')->assertOk()->assertSee('Old wording');
        $this->put('/admin/content/notice/e1', ['text' => 'New wording', 'type' => 'urgent', 'date' => now()->toDateString(), 'pinned' => 1, 'expires_on' => now()->addDay()->toDateString()])
            ->assertRedirect('/admin/content');
        $this->assertDatabaseHas('notices', ['id' => 'e1', 'text' => 'New wording', 'type' => 'urgent', 'pinned' => 1]);
        $this->post('/admin/content/notice/e1/pin')->assertRedirect();
        $this->assertDatabaseHas('notices', ['id' => 'e1', 'pinned' => 0]);
        $this->put('/admin/content/notice/e1', ['text' => 'Bad dates', 'date' => '2026-12-10', 'expires_on' => '2026-12-01'])->assertSessionHasErrors('expires_on');
        $this->get('/admin/content/notice/nope/edit')->assertNotFound();
    }

    public function test_admin_edits_event(): void
    {
        $this->actingAs($this->admin());
        DB::table('calendar_events')->insert(['id' => 'v1', 'date' => '2026-12-06', 'type' => 'event', 'title' => 'Culture Dy', 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/admin/content/event/v1/edit')->assertOk()->assertSee('Culture Dy');
        $this->put('/admin/content/event/v1', ['title' => 'Sindhi Culture Day', 'date' => '2026-12-06', 'type' => 'celebration'])->assertRedirect('/admin/content');
        $this->assertDatabaseHas('calendar_events', ['id' => 'v1', 'title' => 'Sindhi Culture Day', 'type' => 'celebration']);
    }

    public function test_teacher_cannot_manage_notices(): void
    {
        $t = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x-pass-1'), 'role' => 'teacher', 'is_active' => 1]);
        $this->actingAs($t)->get('/admin/content')->assertForbidden();
        $this->post('/admin/content/notice/zz/pin')->assertForbidden();
    }
}

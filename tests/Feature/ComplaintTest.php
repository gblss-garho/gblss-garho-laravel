<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    private ?User $adminUser = null;

    private function admin(): User
    {
        return $this->adminUser ??= User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'kind' => 'complaint', 'category' => 'Safai',
            'message' => 'Washroom ki safai theek nahi hoti, please dekhein.',
        ], $over);
    }

    public function test_form_page_loads(): void
    {
        $this->get('/complaints')->assertOk()->assertSee('Shikayat')->assertSee('Mashwara');
        $this->get('/complaints/track')->assertOk();
    }

    public function test_anyone_can_submit_anonymously_and_gets_a_code(): void
    {
        $r = $this->post('/complaints', $this->payload());

        $c = Complaint::first();
        $this->assertNotNull($c);
        $this->assertMatchesRegularExpression('/^GB-[A-Z2-9]{6}$/', $c->code);
        $this->assertSame('new', $c->status);
        $this->assertNull($c->name);
        $r->assertRedirect('/complaints/track?code='.$c->code);

        $this->get('/complaints/track?code='.$c->code)->assertOk()
            ->assertSee($c->code)->assertSee('Naya')->assertSee('Shukriya');
    }

    public function test_validation_and_honeypot(): void
    {
        $this->post('/complaints', $this->payload(['message' => 'short']))->assertSessionHasErrors('message');
        $this->post('/complaints', $this->payload(['category' => 'Made up']))->assertSessionHasErrors('category');
        $this->post('/complaints', $this->payload(['kind' => 'other']))->assertSessionHasErrors('kind');

        $this->post('/complaints', $this->payload(['website' => 'http://spam']));
        $this->assertSame(0, Complaint::count());
    }

    public function test_track_is_case_insensitive_and_hides_contact_details(): void
    {
        $this->post('/complaints', $this->payload(['name' => 'Ali Khan', 'phone' => '03001234567']));
        $c = Complaint::first();

        $r = $this->get('/complaints/track?code='.strtolower($c->code));
        $r->assertOk()->assertSee('Washroom ki safai')->assertDontSee('Ali Khan')->assertDontSee('03001234567');

        $this->get('/complaints/track?code=GB-ZZZZZZ')->assertOk()->assertSee('Ye code nahi mila');
    }

    public function test_admin_updates_status_and_reply_shown_publicly_but_not_note(): void
    {
        $this->post('/complaints', $this->payload());
        $c = Complaint::first();

        $this->actingAs($this->admin())->put('/admin/complaints/'.$c->id, [
            'status' => 'resolved', 'reply' => 'Safai ka intezam kar diya gaya.', 'internal_note' => 'PRIVATE-NOTE-ABC',
        ])->assertRedirect('/admin/complaints/'.$c->id);

        $c->refresh();
        $this->assertSame('resolved', $c->status);
        $this->assertNotNull($c->resolved_at);

        $this->get('/complaints/track?code='.$c->code)->assertOk()
            ->assertSee('Hal ho gaya')->assertSee('Safai ka intezam kar diya gaya.')->assertDontSee('PRIVATE-NOTE-ABC');

        // Re-opening clears the resolved date.
        $this->actingAs($this->admin())->put('/admin/complaints/'.$c->id, ['status' => 'review'])->assertSessionHasNoErrors();
        $this->assertNull($c->fresh()->resolved_at);
        $this->actingAs($this->admin())->put('/admin/complaints/'.$c->id, ['status' => 'bogus'])->assertSessionHasErrors('status');
    }

    public function test_admin_list_filters_and_is_admin_only(): void
    {
        $this->post('/complaints', $this->payload(['message' => 'Pehli shikayat ka matan yahan hai']));
        $this->post('/complaints', $this->payload(['kind' => 'suggestion', 'message' => 'Library ke liye naye kitaben mangwayen']));
        $teacher = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);

        $this->get('/admin/complaints')->assertRedirect('/login');
        $this->actingAs($teacher)->get('/admin/complaints')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/complaints')->assertOk()->assertSee('Pehli shikayat')->assertSee('Library ke liye');
        $this->actingAs($admin)->get('/admin/complaints?kind=suggestion')->assertOk()
            ->assertSee('Library ke liye')->assertDontSee('Pehli shikayat');
        $this->actingAs($admin)->get('/admin/complaints/'.Complaint::first()->id)->assertOk()->assertSee('nahi diya');
        $this->actingAs($admin)->get('/admin/complaints/99999')->assertNotFound();
    }

    public function test_admin_can_delete(): void
    {
        $this->post('/complaints', $this->payload());
        $c = Complaint::first();

        $this->actingAs($this->admin())->delete('/admin/complaints/'.$c->id)->assertRedirect('/admin/complaints');
        $this->assertSame(0, Complaint::count());
    }

    public function test_menus_link_to_the_pages(): void
    {
        $this->get('/')->assertSee('/complaints', false);
        $this->actingAs($this->admin())->get('/admin/dashboard')->assertSee('/admin/complaints', false);
    }
}

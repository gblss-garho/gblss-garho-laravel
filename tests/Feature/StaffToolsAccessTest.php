<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffToolsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_paper_and_marks_tools_are_not_open_to_the_public(): void
    {
        foreach (['/papers', '/marks-entry', '/marks-entry/gazette'] as $url) {
            $this->get($url)->assertRedirect();
        }
        $this->post('/marks-entry/save', ['class' => 'VI'])->assertRedirect();
        $this->post('/papers/questions', [])->assertRedirect();
        $this->post('/papers/generate', [])->assertRedirect();
    }

    public function test_parents_cannot_open_them_but_staff_can(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'parent', 'email' => 'p@example.com']))
            ->get('/papers')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 't@example.com']))
            ->get('/papers')->assertOk();
    }

    public function test_public_results_page_is_still_the_original(): void
    {
        $this->get('/results')->assertOk();
        $this->assertSame('/results', route('public.results', [], false));
    }
}

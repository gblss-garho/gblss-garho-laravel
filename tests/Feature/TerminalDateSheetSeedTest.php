<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TerminalDateSheetSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_terminal_sheet_is_seeded_and_shown_as_one_vi_viii_grid(): void
    {
        $this->artisan('datesheet:seed-terminal')->assertSuccessful();
        $this->artisan('datesheet:seed-terminal')->assertSuccessful(); // re-run is harmless
        $this->assertSame(33, \App\Models\DateSheetEntry::count());

        $this->get('/date-sheet')->assertOk()
            ->assertSee('Date &amp; Day', false)->assertSee('VI-VIII')
            ->assertSee('07-12-2026')->assertSee('Monday')->assertSee('Drawing')
            ->assertSee('Agriculture / Home Economics')->assertSee('Computer Education')
            ->assertSee('11:30 AM – 1:30 PM')->assertDontSee('Physics');
    }

    public function test_single_class_filter_still_works(): void
    {
        $this->artisan('datesheet:seed-terminal');
        $this->get('/date-sheet?class=VII')->assertOk()->assertSee('Class VII &middot; Date Sheet', false)->assertSee('Arabic');
    }

    public function test_public_grid_lists_morning_paper_before_afternoon_paper(): void
    {
        $this->artisan('datesheet:seed-terminal');
        $html = $this->get('/date-sheet')->assertOk()->getContent();
        $html = substr($html, strpos($html, '<table'));
        $this->assertLessThan(strpos($html, 'Drawing'), strpos($html, 'English'));
        $this->assertLessThan(strpos($html, 'Arabic'), strpos($html, 'Social Studies'));
    }

    public function test_admin_sheet_page_shows_the_combined_vi_viii_table(): void
    {
        $this->artisan('datesheet:seed-terminal');
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $id = \App\Models\DateSheet::first()->id;
        $this->actingAs($admin)->get("/admin/date-sheets/{$id}")->assertOk()
            ->assertSee('Class VI to VIII &middot; Date Sheet', false)->assertSee('<th>Class VI-VIII</th>', false)->assertSee('Computer Education');
    }

    public function test_fresh_replaces_a_hand_made_sheet_with_the_official_papers(): void
    {
        $id = \DB::table('date_sheets')->insertGetId(['title' => 'Terminal Examination 2026-2027', 'published' => true, 'created_at' => now(), 'updated_at' => now()]);
        \DB::table('date_sheet_entries')->insert(['date_sheet_id' => $id, 'class_name' => 'VI', 'paper_date' => '2026-12-10', 'subject' => 'Mathematics', 'time_text' => '09:00am', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('datesheet:seed-terminal')->assertSuccessful();
        $this->assertSame(1, \App\Models\DateSheetEntry::count());

        $this->artisan('datesheet:seed-terminal --fresh')->assertSuccessful();
        $this->assertSame(1, \App\Models\DateSheet::count());
        $this->assertSame(33, \App\Models\DateSheetEntry::count());
        $this->get('/date-sheet')->assertOk()->assertSee('<th>Class VI-VIII</th>', false)->assertDontSee('Mathematics');
    }
}

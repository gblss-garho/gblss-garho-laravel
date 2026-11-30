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
            ->assertSee('11:30 AM to 1:30 PM')->assertDontSee('Physics');
    }

    public function test_single_class_filter_still_works(): void
    {
        $this->artisan('datesheet:seed-terminal');
        $this->get('/date-sheet?class=VII')->assertOk()->assertSee('CLASS - VII')->assertSee('Arabic');
    }
}

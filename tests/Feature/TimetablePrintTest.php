<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetablePrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_timetable_has_one_page_print_block_with_all_classes(): void
    {
        $h = $this->get('/timetable')->assertOk()->getContent();
        $this->assertStringContainsString('School Time Table', $h);
        foreach (['VI', 'VII', 'VIII'] as $c) {
            $this->assertStringContainsString('Class '.$c, $h);
        }
        $this->assertStringContainsString('tt-printall', $h);
    }
}

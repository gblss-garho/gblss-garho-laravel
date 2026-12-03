<?php

namespace Tests\Feature;

use App\Console\Commands\SeedTimetable2026;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Timetable2026Test extends TestCase
{
    use RefreshDatabase;

    private function teachers(): void
    {
        foreach (['t1' => 'Abdul Rasheed Khaskheli', 't2' => 'Rasheed Gulri', 't3' => 'Ahmed Ali Memon', 't4' => 'Hyder Bux Janiaro',
            't5' => 'Shakeel Ahmed Memon', 't6' => 'Imtiaz Ali Memon', 't7' => 'Muhammad Waris'] as $id => $name) {
            Teacher::forceCreate(['id' => $id, 'name' => $name]);
        }
    }

    public function test_new_grid_has_no_teacher_clash_and_friday_has_four_periods(): void
    {
        $this->teachers();
        $this->artisan('timetable:seed-2026')->assertExitCode(0);
        $this->assertSame(32 * 3, TimetableEntry::count());
        $this->assertSame(0, TimetableEntry::where('day', 5)->where('period', '>', 4)->count());
        $dup = TimetableEntry::selectRaw('day, period, teacher_id, count(*) c')->groupBy('day', 'period', 'teacher_id')->havingRaw('count(*) > 1')->get();
        $this->assertCount(0, $dup);
        // the extra Islamiat subject
        $this->assertSame('t1', TimetableEntry::where(['class_name' => 'VI', 'subject' => 'Islamiat'])->value('teacher_id'));
        $this->assertSame('t2', TimetableEntry::where(['class_name' => 'VII', 'subject' => 'Islamiat'])->value('teacher_id'));
        $this->assertSame('t3', TimetableEntry::where(['class_name' => 'VIII', 'subject' => 'Islamiat'])->value('teacher_id'));
        $this->assertSame('t6', TimetableEntry::where(['class_name' => 'VI', 'subject' => 'English'])->value('teacher_id'));
        $this->assertSame('t7', TimetableEntry::where(['class_name' => 'VII', 'subject' => 'English'])->value('teacher_id'));
        $this->artisan('timetable:seed-2026')->assertExitCode(0);           // safe to re-run
        $this->assertSame(32 * 3, TimetableEntry::count());
    }

    public function test_missing_teacher_changes_nothing(): void
    {
        $this->teachers();
        Teacher::where('id', 't7')->delete();
        $this->artisan('timetable:seed-2026')->assertExitCode(1);
        $this->assertSame(0, TimetableEntry::count());
    }

    public function test_public_page_shows_break_and_friday_sports(): void
    {
        $this->teachers();
        $this->artisan('timetable:seed-2026');
        $this->get('/timetable?class=VI')->assertOk()->assertSee('Friday off 12:30 PM')->assertSee('Break')->assertSee('Social Studies');
    }

    public function test_grid_in_the_command_is_complete(): void
    {
        foreach (SeedTimetable2026::GRID as $days) {
            $this->assertSame([7, 7, 7, 7, 4], array_map('count', $days));
        }
    }
}

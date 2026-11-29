<?php

namespace Tests\Feature;

use App\Models\DateSheet;
use App\Models\DateSheetEntry;
use App\Models\Student;
use App\Models\User;
use App\Support\ExamClasses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DateSheetVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function sheet(bool $published = true): DateSheet
    {
        $s = DateSheet::create(['title' => 'Annual Exam Test', 'published' => $published]);
        $future = now('Asia/Karachi')->addDays(5)->toDateString();
        $past = now('Asia/Karachi')->subDays(5)->toDateString();
        DateSheetEntry::create(['date_sheet_id' => $s->id, 'class_name' => 'VII', 'paper_date' => $future, 'subject' => 'Mathematics-VII', 'time_text' => '9:00 AM']);
        DateSheetEntry::create(['date_sheet_id' => $s->id, 'class_name' => 'VIII', 'paper_date' => $future, 'subject' => 'Science-VIII']);
        DateSheetEntry::create(['date_sheet_id' => $s->id, 'class_name' => 'VII', 'paper_date' => $past, 'subject' => 'Old-Paper-VII']);

        return $s;
    }

    public function test_class_name_normaliser(): void
    {
        $this->assertSame('VII', ExamClasses::from('VII'));
        $this->assertSame('VII', ExamClasses::from('Class VII'));
        $this->assertSame('VII', ExamClasses::from(' class 7 '));
        $this->assertSame('VIII', ExamClasses::from('viii'));
        $this->assertNull(ExamClasses::from('IX'));
        $this->assertNull(ExamClasses::from(null));
    }

    public function test_upcoming_skips_drafts_and_past_papers_and_filters_class(): void
    {
        $this->sheet(false);
        $this->assertCount(0, DateSheet::upcoming());

        DateSheet::query()->update(['published' => true]);
        $this->assertCount(2, DateSheet::upcoming());
        $this->assertSame(['VII'], DateSheet::upcoming(['VII'])->pluck('class_name')->all());
        $this->assertCount(1, DateSheet::upcoming(null, 1));
    }

    public function test_home_shows_upcoming_papers_only_when_published(): void
    {
        $s = $this->sheet(false);
        $this->get('/')->assertOk()->assertDontSee('Mathematics-VII')->assertDontSee('Aane wale papers');

        $s->update(['published' => true]);
        $this->get('/')->assertOk()->assertSee('Aane wale papers')->assertSee('Mathematics-VII')->assertSee('Science-VIII')
            ->assertDontSee('Old-Paper-VII');
    }

    public function test_parent_page_shows_only_own_class_papers(): void
    {
        $this->sheet();
        Student::forceCreate(['id' => 's1', 'gr_number' => '55', 'name' => 'Ali', 'father_name' => 'Aslam', 'dob' => '2012-01-02', 'class' => 'VII']);

        $this->post('/parent-lookup', ['gr_number' => '55', 'dob' => '2012-01-02'])->assertOk()
            ->assertSee('Mathematics-VII')->assertDontSee('Science-VIII')->assertDontSee('Old-Paper-VII');
    }

    public function test_parent_page_with_odd_class_label_still_matches(): void
    {
        $this->sheet();
        Student::forceCreate(['id' => 's2', 'gr_number' => '56', 'name' => 'Bilal', 'father_name' => 'Aslam', 'dob' => '2012-01-02', 'class' => 'Class VIII']);

        $this->post('/parent-lookup', ['gr_number' => '56', 'dob' => '2012-01-02'])->assertOk()
            ->assertSee('Science-VIII')->assertDontSee('Mathematics-VII');
    }

    public function test_teacher_dashboard_shows_upcoming_papers(): void
    {
        $this->sheet();
        $t = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);

        $this->actingAs($t)->get('/teacher/dashboard')->assertOk()
            ->assertSee('Aane wale papers')->assertSee('Mathematics-VII')->assertSee('Science-VIII')->assertDontSee('Old-Paper-VII');
    }

    public function test_new_sheet_is_public_by_default_and_publish_toggle_works(): void
    {
        $a = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);

        $this->actingAs($a)->post('/admin/date-sheets', ['title' => 'Mid Term'])->assertRedirect();
        $s = DateSheet::first();
        $this->assertTrue($s->published);

        $this->actingAs($a)->put("/admin/date-sheets/{$s->id}/publish", ['publish' => 0])->assertRedirect("/admin/date-sheets/{$s->id}");
        $this->assertFalse($s->fresh()->published);
        $this->actingAs($a)->get("/admin/date-sheets/{$s->id}")->assertSee('chhupi hui hai')->assertSee('Abhi public karein');

        $this->actingAs($a)->put("/admin/date-sheets/{$s->id}/publish", ['publish' => 1]);
        $this->assertTrue($s->fresh()->published);
        $this->actingAs($a)->get("/admin/date-sheets/{$s->id}")->assertSee('public hai');
    }

    public function test_publish_is_admin_only(): void
    {
        $s = $this->sheet(false);
        $t = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);

        $this->put("/admin/date-sheets/{$s->id}/publish", ['publish' => 1])->assertRedirect('/login');
        $this->actingAs($t)->put("/admin/date-sheets/{$s->id}/publish", ['publish' => 1])->assertForbidden();
        $this->assertFalse($s->fresh()->published);
    }
}

<?php

namespace Tests\Feature;

use App\Models\DateSheet;
use App\Models\Syllabus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DateSheetSyllabusTest extends TestCase
{
    use RefreshDatabase;

    private ?User $adminUser = null;

    private function admin(): User
    {
        return $this->adminUser ??= User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
    }

    public function test_admin_builds_and_publishes_a_date_sheet(): void
    {
        $a = $this->admin();

        $this->actingAs($a)->post('/admin/date-sheets', ['title' => 'Annual Exam 2027', 'notes' => 'Waqt par aayen'])
            ->assertRedirect();
        $sheet = DateSheet::first();
        $this->assertTrue($sheet->published); // new sheets are public by default
        $this->actingAs($a)->put("/admin/date-sheets/{$sheet->id}/publish", ['publish' => 0]);
        $this->assertFalse($sheet->fresh()->published);

        // "Sab classes" expands to VI, VII and VIII.
        $this->actingAs($a)->post("/admin/date-sheets/{$sheet->id}/entries", [
            'class_name' => 'all', 'paper_date' => '2027-03-10', 'subject' => 'English', 'time_text' => '9:00 AM',
        ])->assertRedirect("/admin/date-sheets/{$sheet->id}");
        $this->actingAs($a)->post("/admin/date-sheets/{$sheet->id}/entries", [
            'class_name' => 'VII', 'paper_date' => '2027-03-11', 'subject' => 'Mathematics',
        ]);
        $this->assertSame(4, $sheet->entries()->count());

        // Draft is not public.
        $this->get('/date-sheet')->assertOk()->assertDontSee('Annual Exam 2027')->assertSee('اڃا ڪا ڊيٽ شيٽ جاري نه ٿي آهي');

        $this->actingAs($a)->put("/admin/date-sheets/{$sheet->id}", ['title' => 'Annual Exam 2027', 'published' => '1'])
            ->assertRedirect();
        $this->assertTrue($sheet->fresh()->published);

        $this->get('/date-sheet')->assertOk()->assertSee('Annual Exam 2027')->assertSee('English')->assertSee('Mathematics')
            ->assertSee('Wednesday'); // 10 Mar 2027 is a Wednesday
        $this->get('/date-sheet?class=VII')->assertOk()->assertSee('Mathematics');
        $this->get('/date-sheet?class=VI')->assertOk()->assertDontSee('Mathematics');
    }

    public function test_entry_validation_delete_and_cascade(): void
    {
        $a = $this->admin();
        $sheet = DateSheet::create(['title' => 'Mid Term']);

        $this->actingAs($a)->post("/admin/date-sheets/{$sheet->id}/entries", ['class_name' => 'IX', 'paper_date' => '2027-03-10', 'subject' => 'X'])
            ->assertSessionHasErrors('class_name');
        $this->actingAs($a)->post("/admin/date-sheets/{$sheet->id}/entries", ['class_name' => 'VI', 'paper_date' => 'not-a-date', 'subject' => 'X'])
            ->assertSessionHasErrors('paper_date');

        $this->actingAs($a)->post("/admin/date-sheets/{$sheet->id}/entries", ['class_name' => 'VI', 'paper_date' => '2027-03-10', 'subject' => 'Urdu']);
        $e = $sheet->entries()->first();
        $this->actingAs($a)->delete("/admin/date-sheets/{$sheet->id}/entries/{$e->id}")->assertRedirect();
        $this->assertSame(0, $sheet->entries()->count());

        // An entry id of another sheet cannot be deleted through this sheet.
        $other = DateSheet::create(['title' => 'Other']);
        $this->actingAs($a)->post("/admin/date-sheets/{$other->id}/entries", ['class_name' => 'VI', 'paper_date' => '2027-03-10', 'subject' => 'Urdu']);
        $oe = $other->entries()->first();
        $this->actingAs($a)->delete("/admin/date-sheets/{$sheet->id}/entries/{$oe->id}")->assertNotFound();

        $this->actingAs($a)->delete("/admin/date-sheets/{$other->id}")->assertRedirect('/admin/date-sheets');
        $this->assertDatabaseMissing('date_sheet_entries', ['id' => $oe->id]);
    }

    public function test_admin_pages_are_admin_only(): void
    {
        $t = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);

        $urls = ['/admin/date-sheets', '/admin/syllabus'];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach ($urls as $url) {
            $this->actingAs($t)->get($url)->assertForbidden();
        }
        foreach ($urls as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }

    public function test_syllabus_crud_and_public_view(): void
    {
        $a = $this->admin();

        $this->actingAs($a)->post('/admin/syllabus', [
            'class_name' => 'VII', 'subject' => 'General Science', 'term' => 'Annual', 'content' => "Chapter 1: Cells\nChapter 2: Energy",
        ])->assertRedirect();
        $this->assertSame(1, Syllabus::count());

        // Same class+subject+term replaces instead of duplicating.
        $this->actingAs($a)->post('/admin/syllabus', [
            'class_name' => 'VII', 'subject' => 'General Science', 'term' => 'Annual', 'content' => 'Naya syllabus yahan hai',
        ]);
        $this->assertSame(1, Syllabus::count());

        $s = Syllabus::first();
        $this->actingAs($a)->get("/admin/syllabus/{$s->id}/edit")->assertOk()->assertSee('Naya syllabus yahan hai');

        $this->get('/syllabus?class=VII')->assertOk()->assertSee('General Science')->assertSee('Naya syllabus yahan hai');
        $this->get('/syllabus?class=VII&term=Mid+Term')->assertOk()->assertDontSee('Naya syllabus yahan hai');
        $this->get('/syllabus?class=VI')->assertOk()->assertDontSee('General Science');
        $this->get('/syllabus?class=ZZ')->assertOk(); // falls back to the first class

        $this->actingAs($a)->post('/admin/syllabus', ['class_name' => 'IX', 'subject' => 'X', 'term' => 'Annual', 'content' => 'x'])
            ->assertSessionHasErrors('class_name');
        $this->actingAs($a)->post('/admin/syllabus', ['class_name' => 'VI', 'subject' => 'Urdu', 'term' => 'Bogus', 'content' => 'x'])
            ->assertSessionHasErrors('term');

        $this->actingAs($a)->delete("/admin/syllabus/{$s->id}")->assertRedirect('/admin/syllabus');
        $this->assertSame(0, Syllabus::count());
    }

    public function test_edit_cannot_collide_with_another_syllabus(): void
    {
        $a = $this->admin();
        Syllabus::create(['class_name' => 'VI', 'subject' => 'Urdu', 'term' => 'Annual', 'content' => 'a']);
        $b = Syllabus::create(['class_name' => 'VI', 'subject' => 'Sindhi', 'term' => 'Annual', 'content' => 'b']);

        $this->actingAs($a)->put("/admin/syllabus/{$b->id}", ['class_name' => 'VI', 'subject' => 'Urdu', 'term' => 'Annual', 'content' => 'c'])
            ->assertSessionHasErrors('subject');
        $this->assertSame('Sindhi', $b->fresh()->subject);
    }

    public function test_menus_link_to_the_pages(): void
    {
        $this->get('/')->assertSee('/date-sheet', false)->assertSee('/syllabus', false);
        $this->actingAs($this->admin())->get('/admin/dashboard')->assertSee('/admin/date-sheets', false)->assertSee('/admin/syllabus', false);
    }
}

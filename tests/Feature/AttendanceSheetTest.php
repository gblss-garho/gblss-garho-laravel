<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
    }

    public function test_pdf_renders_gives_seat_numbers_and_needs_admin(): void
    {
        foreach (range(1, 30) as $i) {
            Student::create(['id' => "s$i", 'name' => $i === 2 ? 'Fatima' : "Boy $i", 'father_name' => 'Father', 'gr_number' => (string) (100 + $i), 'class' => 'VI', 'dob' => '2013-01-01', 'passed_out' => false]);
        }
        Student::create(['id' => 'gone', 'name' => 'Left', 'gr_number' => '1', 'class' => 'VI', 'dob' => '2013-01-01', 'passed_out' => true]);
        $url = '/admin/attendance-sheets/pdf?class=VI&subject=Maths&date=2026-12-14';
        $this->get($url)->assertRedirect();                          // not logged in
        $this->actingAs($this->admin());
        $r = $this->get($url)->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
        $this->assertSame(601, Student::find('s1')->seat_no);
        $this->assertSame(630, Student::find('s30')->seat_no);
        $this->assertNull(Student::find('gone')->seat_no);
        $this->get('/admin/attendance-sheets/pdf?class=IX')->assertStatus(422);
        $this->get('/admin/attendance-sheets/pdf?class=VIII')->assertNotFound();   // no students in that class
    }

    public function test_semis_code_migration_and_girl_names(): void
    {
        \Illuminate\Support\Facades\DB::table('school_info')->updateOrInsert(['id' => 1], ['name' => 'GBLSS Garho', 'semis_code' => '404030092']);
        (require base_path('database/migrations/2026_12_05_100000_restore_semis_code.php'))->up();
        $this->assertSame('404030082', \Illuminate\Support\Facades\DB::table('school_info')->where('id', 1)->value('semis_code'));
        $this->assertSame('F', \App\Support\GenderGuess::guess('Muqdas'));
        $this->assertSame('F', \App\Support\GenderGuess::guess('Mehar un Nisa'));
        $this->assertNotSame('F', \App\Support\GenderGuess::guess('Gulzar Ahmed'));
    }
}

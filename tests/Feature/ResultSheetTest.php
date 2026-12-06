<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Support\ResultSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResultSheetTest extends TestCase
{
    use RefreshDatabase;

    private function st(string $id, string $name, int $gr, string $gender = 'M', bool $gone = false): void
    {
        Student::create(['id' => $id, 'name' => $name, 'father_name' => 'Father '.$id, 'gr_number' => $gr, 'class' => 'VI',
            'dob' => '2012-01-01', 'gender' => $gender, 'passed_out' => $gone, 'seat_no' => 600 + $gr]);
    }

    private function mark(string $id, string $subject, $score): void
    {
        DB::table('student_results')->insert(['student_id' => $id, 'academic_year' => '2026-2027', 'class' => 'VI',
            'exam_type' => 'Monthly Test', 'subject' => $subject, 'score' => $score, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_subject_labels_and_order(): void
    {
        $this->assertSame('English', ResultSheet::label('English')[1]);
        $this->assertSame('G. Science', ResultSheet::label('سائنس (Science)')[1]);
        $this->assertSame('M.T', ResultSheet::label('سنڌي (Sindhi)')[1]);
        $this->assertSame('N.M.T', ResultSheet::label('اردو (Urdu)')[1]);
        $this->assertSame('06', ResultSheet::fmt(6));
        $this->assertSame('032', ResultSheet::fmt(32, 3));
        $this->assertSame('42', ResultSheet::fmt(42));
    }

    public function test_sheet_totals_pass_fail_rank_and_page(): void
    {
        $this->st('a', 'Ali', 1);
        $this->st('b', 'Bilal', 2);
        $this->st('c', 'Chand', 3);
        $this->st('d', 'Dilnaz', 4, 'F');
        $this->st('e', 'Left', 5, 'M', true);
        foreach (['English' => [80, 60, 20, null], 'اردو (Urdu)' => [70, 50, 10, null]] as $sub => $m) {
            foreach (['a', 'b', 'c'] as $i => $id) {
                $this->mark($id, $sub, $m[$i]);
            }
        }
        $this->mark('a', 'سائنس (Science)', 90);              // Bilal / Chand have no science marks -> absent
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);

        $r = $this->actingAs($admin)->get('/marks-entry/gazette?class=VI&academic_year=2026-2027&exam_type=Monthly+Test')->assertOk();
        $r->assertSee('Consolidated Result Sheet of Class VI')->assertSee('404030082')->assertSee('Ali S/o Father a')->assertSee('Dilnaz D/o Father d');
        $r->assertSee('Total on Roll: 4')->assertSee('Total Appeared: 3')->assertSee('No. of Passed: 2')->assertSee('No. of Failed: 2');
        $r->assertSee('Rank: 01')->assertSee('Rank: 02')->assertDontSee('Left S/o');
        $r->assertSee('Marks poore nahi hain');                  // science only entered for one student

        $sheet = ResultSheet::build(Student::where('passed_out', false)->orderBy('gr_number')->get(), DB::table('student_results')->get());
        $this->assertSame(['English', 'G. Science', 'N.M.T'], array_column($sheet['columns'], 'label'));
        $this->assertSame(240.0, $sheet['rows'][0]['total']);    // 80 + 90 + 70
        $this->assertSame(300.0, $sheet['max']);
        $this->assertFalse($sheet['rows'][2]['pass']);            // 30 / 300 = 10%
        $this->assertFalse($sheet['rows'][3]['appeared']);
        $this->assertNull($sheet['rows'][1]['cells'][1]);         // absent in science
    }

    public function test_marks_entry_never_saves_all_and_teacher_sees_own_subjects_first(): void
    {
        $this->st('a', 'Ali', 1);
        DB::table('textbooks')->insert([
            ['id' => 'tb0', 'class_name' => 'VI', 'subject' => 'All', 'book_name' => 'b', 'book_url' => 'u', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'tb1', 'class_name' => 'VI', 'subject' => 'Urdu', 'book_name' => 'b', 'book_url' => 'u', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'tb2', 'class_name' => 'VI', 'subject' => 'English', 'book_name' => 'b', 'book_url' => 'u', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $u = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);
        \App\Models\Teacher::forceCreate(['id' => 't1', 'user_id' => $u->id, 'name' => 'Rasheed']);
        \App\Models\TeachingAssignment::create(['class_name' => 'VI', 'subject' => 'Urdu', 'teacher_id' => 't1']);

        // the page opens on the teacher's subject, never "All"
        $this->actingAs($u)->get('/marks-entry?class=VI&subject=All')->assertOk()->assertSee('value="Urdu" selected', false)->assertDontSee('>All<', false)
            ->assertSee('Mere subjects')->assertSee('Baqi subjects')->assertSee('English</option>', false);   // other subjects stay available

        $post = ['class' => 'VI', 'academic_year' => '2026-2027', 'exam_type' => 'Terminal Examination', 'scores' => ['a' => 54]];
        $this->actingAs($u)->post('/marks-entry/save', $post + ['subject' => 'All'])->assertSessionHas('error');
        $this->assertSame(0, DB::table('student_results')->count());
        $this->actingAs($u)->post('/marks-entry/save', $post + ['subject' => 'Drawing'])->assertSessionHas('error');   // not a subject of the class
        $this->actingAs($u)->post('/marks-entry/save', $post + ['subject' => 'Urdu'])->assertSessionHas('success');
        $this->assertSame('Urdu', DB::table('student_results')->value('subject'));

        // the admin's gazette (no year / exam in the link) shows that teacher's entry
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->actingAs($admin)->get('/marks-entry/gazette?class=VI')->assertOk()->assertSee('Terminal Examination 2026 - 2027')->assertSee('N.M.T')->assertSee('054');
    }

    public function test_all_rows_are_ignored_and_two_spellings_share_a_column(): void
    {
        $this->st('a', 'Ali', 1);
        $this->mark('a', 'All', 99);
        $this->mark('a', 'Science', 40);
        $sheet = ResultSheet::build(Student::all(), DB::table('student_results')->get());
        $this->assertSame(['G. Science'], array_column($sheet['columns'], 'label'));
        $this->assertSame(40.0, $sheet['rows'][0]['total']);
    }
}

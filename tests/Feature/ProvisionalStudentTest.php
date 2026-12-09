<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProvisionalStudentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x-pass-1'), 'role' => 'admin', 'is_active' => 1]);
    }

    public function test_provisional_student_gets_a_temporary_number_stays_out_of_gr_register_and_can_be_enrolled_later(): void
    {
        $admin = $this->admin();
        Student::create(['id' => 's1', 'gr_number' => '10', 'name' => 'Regular', 'class' => 'VI', 'passed_out' => 0]);

        $this->actingAs($admin)->post('/admin/students', ['provisional' => 1, 'name' => 'Waiting Boy', 'class' => 'VI'])->assertRedirect();
        $s = Student::where('name', 'Waiting Boy')->firstOrFail();
        $this->assertSame('P-601', $s->gr_number);   // P- + exam seat number
        $this->assertSame(601, (int) $s->seat_no);
        $this->assertTrue($s->isProvisional());
        $this->assertFalse(DB::table('gr_register')->where('name', 'Waiting Boy')->exists());

        // a second one takes the next seat
        $this->actingAs($admin)->post('/admin/students', ['provisional' => 1, 'name' => 'Second', 'class' => 'VI']);
        $this->assertSame('P-602', Student::where('name', 'Second')->value('gr_number'));

        // appears in the students list with the badge, and the edit page offers enrolment
        $this->actingAs($admin)->get('/admin/students')->assertOk()->assertSee('P-601')->assertSee('عارضي');
        $this->actingAs($admin)->get('/admin/students/'.$s->id.'/edit')->assertOk()->assertSee('GR ڏيو');

        // a result recorded while provisional
        DB::table('student_results')->insert([
            'student_id' => $s->id, 'academic_year' => '2026-27', 'exam_type' => 'Terminal', 'subject' => 'Sindhi',
            'class' => 'VI', 'score' => 40, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post('/admin/students/'.$s->id.'/enroll', [])->assertSessionHasNoErrors()->assertRedirect();
        $s->refresh();
        $this->assertSame('11', $s->gr_number);
        $this->assertFalse($s->isProvisional());
        $this->assertTrue(DB::table('gr_register')->where('reg_no', 11)->exists());
        $this->assertSame(1, DB::table('student_results')->where('student_id', $s->id)->count());
    }

    public function test_bulk_add_continues_after_the_last_seat_and_refuses_when_seats_are_missing(): void
    {
        $admin = $this->admin();
        foreach (range(1, 3) as $i) {
            Student::create(['id' => 'a'.$i, 'gr_number' => (string) $i, 'name' => 'S'.$i, 'class' => 'VI', 'passed_out' => 0, 'seat_no' => 600 + $i]);
        }
        $this->actingAs($admin)->get('/admin/students/provisional?class=VI')->assertOk()->assertSee('604');
        $this->actingAs($admin)->post('/admin/students/provisional', ['class' => 'VI', 'lines' => "Rehan | M. Jumman\nRiaz\nNiaz"])->assertRedirect();
        $this->assertSame(['P-604', 'P-605', 'P-606'], Student::where('gr_number', 'like', 'P-%')->orderBy('seat_no')->pluck('gr_number')->all());
        $this->assertSame('M. Jumman', Student::where('name', 'Rehan')->value('father_name'));

        Student::create(['id' => 'z', 'gr_number' => '9', 'name' => 'No Seat', 'class' => 'VI', 'passed_out' => 0]);
        $this->actingAs($admin)->post('/admin/students/provisional', ['class' => 'VI', 'lines' => 'Extra'])->assertSessionHasErrors('lines');
        $this->assertSame(0, Student::where('name', 'Extra')->count());
    }
}

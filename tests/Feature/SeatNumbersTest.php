<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\SeatNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatNumbersTest extends TestCase
{
    use RefreshDatabase;

    private function add(string $id, string $gr, string $class, bool $passed = false): Student
    {
        return Student::create(['id' => $id, 'name' => 'S'.$id, 'gr_number' => $gr, 'class' => $class, 'dob' => '2012-01-01', 'passed_out' => $passed]);
    }

    public function test_seat_numbers_follow_gr_order_per_class(): void
    {
        $this->add('a', '30', 'VI'); $this->add('b', '4', 'VI'); $this->add('c', '100', 'VI');
        $this->add('d', '9', 'VII'); $this->add('e', '2', 'VIII'); $this->add('x', '1', 'VI', true);
        app(SeatNumbers::class)->assignAll();
        $this->assertSame(601, Student::find('b')->seat_no);   // GR 4
        $this->assertSame(602, Student::find('a')->seat_no);   // GR 30
        $this->assertSame(603, Student::find('c')->seat_no);   // GR 100 (numeric, not text, order)
        $this->assertSame(701, Student::find('d')->seat_no);
        $this->assertSame(801, Student::find('e')->seat_no);
        $this->assertNull(Student::find('x')->seat_no);        // passed out: no seat
    }

    public function test_new_student_continues_and_existing_numbers_do_not_change(): void
    {
        $this->add('a', '1', 'VI'); $this->add('b', '2', 'VI');
        app(SeatNumbers::class)->assign('VI');
        $this->add('n', '0', 'VI');                              // lower GR, but admitted later
        app(SeatNumbers::class)->assign('VI');
        $this->assertSame(601, Student::find('a')->seat_no);
        $this->assertSame(602, Student::find('b')->seat_no);
        $this->assertSame(603, Student::find('n')->seat_no);
        app(SeatNumbers::class)->assign('VI', true);             // reset renumbers in order
        $this->assertSame(601, Student::find('n')->seat_no);
    }

    public function test_class_stops_at_99_and_reports_overflow(): void
    {
        for ($i = 1; $i <= 101; $i++) {
            $this->add('s'.$i, (string) $i, 'VIII');
        }
        $r = app(SeatNumbers::class)->assign('VIII');
        $this->assertSame(['assigned' => 99, 'overflow' => 2], $r);
        $this->assertSame(899, Student::where('class', 'VIII')->max('seat_no'));
    }

    public function test_button_route_and_slip_show_seat_no(): void
    {
        $this->add('a', '5', 'VII');
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->actingAs($admin)->post('/admin/admit-cards/seats', ['class' => 'VII'])->assertRedirect();
        $this->assertSame(701, Student::find('a')->seat_no);
        $this->get('/admin/admit-cards?class=VII')->assertOk()->assertSee('Seat No')->assertSee('701');
        $this->post('/admin/admit-cards/seats', ['class' => 'IX'])->assertStatus(422);
    }
}

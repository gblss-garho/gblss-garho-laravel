<?php

namespace Tests\Feature;

use App\Models\AttendanceMark;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\MonthlyAwards;
use App\Support\WordOfTheDay;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenderAwardsWordTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role, string $email): User
    {
        return User::forceCreate(['name' => ucfirst($role), 'email' => $email, 'password' => bcrypt('x-pass-1'), 'role' => $role, 'is_active' => 1]);
    }

    public function test_gender_is_guessed_from_names_and_shown_inside_the_attendance_chart(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 10:00'));
        $u = $this->user('teacher', 't@example.test');
        Teacher::forceCreate(['id' => 'tch0000009', 'user_id' => $u->id, 'name' => 'T', 'auth_email' => 't@example.test', 'assigned_class' => 'Five', 'created_at' => now()]);
        foreach ([['s1', 'Muhammad Ali'], ['s2', 'Sana Bibi'], ['s3', 'Sanaullah'], ['s4', 'Kainat'], ['s5', 'Xyzabc']] as $i => [$id, $name]) {
            Student::create(['id' => $id, 'gr_number' => (string) ($i + 1), 'name' => $name, 'class' => 'Five', 'passed_out' => 0, 'admission_date' => '2024-04-01']);
        }
        $html = $this->actingAs($u)->get('/teacher/daily-attendance')->assertOk()->getContent();
        $this->assertSame(['M', 'F', 'M', 'F', null], Student::orderBy('gr_number')->pluck('gender')->all());
        $this->assertStringContainsString('id="gP_M"', $html);                  // boys / girls sit inside the chart boxes
        $this->assertStringNotContainsString('data-gset', $html);               // no per-student Boy/Girl buttons
        $this->assertStringNotContainsString('da-gen', $html);                  // no separate breakdown table
    }

    public function test_name_guess_examples(): void
    {
        $g = fn ($n) => \App\Support\GenderGuess::guess($n);
        $this->assertSame('F', $g('Aisha Ali'));
        $this->assertSame('M', $g('Ali Hassan'));
        $this->assertSame('M', $g('Noor Muhammad'));
        $this->assertSame('F', $g('Noor Fatima'));
        $this->assertSame('F', $g('Rekha Kumari'));
        $this->assertSame('M', $g('Abdul Rehman'));
        $this->assertNull($g('Qwerty Zxc'));
        $this->assertNull($g(''));
    }

    public function test_admin_can_correct_gender_on_gender_check(): void
    {
        $s = Student::create(['id' => 's9', 'gr_number' => '9', 'name' => 'Qwerty', 'class' => 'Five', 'passed_out' => 0, 'admission_date' => '2024-04-01']);
        $admin = $this->user('admin', 'a@example.test');
        $this->actingAs($this->user('teacher', 'tx@example.test'))->get('/admin/gender-check')->assertForbidden();
        $this->actingAs($admin)->get('/admin/gender-check?class=Five')->assertOk()->assertSee('Qwerty')->assertSee('pehchana nahi gaya');
        $this->post('/admin/gender-check', ['class' => 'Five', 'gender' => ['s9' => 'F']])->assertRedirect();
        $this->assertSame('F', $s->fresh()->gender);
        $this->actingAs($admin)->post('/admin/students/s9', ['_method' => 'PUT', 'gr_number' => '9', 'name' => 'Qwerty', 'class' => 'Five', 'gender' => 'M', 'status_choice' => 'active'])->assertRedirect(route('admin.students.index'));
        $this->assertSame('M', $s->fresh()->gender);
    }

    private function monthData(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00'));
        foreach ([['sa', '1', 'Aqsa', 0], ['sb', '2', 'Bilal', 1], ['sc', '3', 'Chand', 0]] as [$id, $gr, $name]) {
            Student::create(['id' => $id, 'gr_number' => $gr, 'name' => $name, 'class' => 'Five', 'passed_out' => 0, 'admission_date' => '2024-04-01']);
        }
        $n = 0;
        for ($d = Carbon::parse('2026-11-02'); $d->lte(Carbon::parse('2026-11-13')); $d->addDay()) {
            if ($d->isWeekend()) {
                continue;
            }
            $n++;
            $rid = 'rec'.$n;
            AttendanceRecord::create(['id' => $rid, 'date' => $d->toDateString(), 'class_name' => 'Five']);
            AttendanceMark::create(['attendance_record_id' => $rid, 'student_id' => 'sa', 'status' => 'P', 'marked_via' => 'qr_code']);
            DB::table('attendance_marks')->where('attendance_record_id', $rid)->where('student_id', 'sa')->update(['updated_at' => $d->copy()->setTime(8, 40)]);
            AttendanceMark::create(['attendance_record_id' => $rid, 'student_id' => 'sb', 'status' => $n === 3 ? 'A' : 'P', 'marked_via' => 'manual']);
            // Chand is present every day but scans late on 4 days
            AttendanceMark::create(['attendance_record_id' => $rid, 'student_id' => 'sc', 'status' => 'P', 'marked_via' => 'qr_code']);
            DB::table('attendance_marks')->where('attendance_record_id', $rid)->where('student_id', 'sc')->update(['updated_at' => $d->copy()->setTime($n <= 4 ? 9 : 8, $n <= 4 ? 30 : 40)]);
        }
        foreach (['t1' => 'Mr One', 't2' => 'Mr Two'] as $tid => $tn) {
            Teacher::forceCreate(['id' => $tid, 'name' => $tn, 'designation' => 'JEST', 'created_at' => '2026-01-01']);
        }
        $k = 0;
        for ($d = Carbon::parse('2026-11-02'); $d->lte(Carbon::parse('2026-11-30')); $d->addDay()) {
            if ($d->isWeekend()) {
                continue;
            }
            $k++;
            TeacherAttendance::create(['teacher_id' => 't1', 'date' => $d->toDateString(), 'check_in_at' => $d->copy()->setTime(8, 20), 'late_minutes' => 0]);
            TeacherAttendance::create(['teacher_id' => 't2', 'date' => $d->toDateString(), 'check_in_at' => $d->copy()->setTime($k <= 3 ? 9 : 8, $k <= 3 ? 30 : 25), 'late_minutes' => $k <= 3 ? 30 : 0]);
        }
    }

    public function test_most_regular_and_punctual_become_stars_of_the_month_on_home(): void
    {
        $this->monthData();
        $svc = app(MonthlyAwards::class);
        $s = $svc->studentCandidates('2026-11');
        $this->assertSame(['Aqsa', 'Chand', 'Bilal'], array_column($s, 'name'));      // 100 / 100 minus lates / one absence
        $this->assertSame(4, $s[1]['late']);
        $this->assertSame(['Mr One', 'Mr Two'], array_column($svc->teacherCandidates('2026-11'), 'name'));

        $html = $this->get('/')->assertOk()->assertSee('STUDENT OF THE MONTH', false)->assertSee('Aqsa')->assertSee('Class Five')->assertSee('TEACHER OF THE MONTH', false)->assertSee('Mr One')->assertSee('NOVEMBER 2026')->getContent();
        $from = strpos($html, 'Star of the Month');
        $this->assertStringNotContainsString('Mr Two', substr($html, $from, strpos($html, 'WORD OF THE DAY') - $from));
    }

    public function test_too_little_attendance_gives_no_award_and_admin_can_pick_and_hide(): void
    {
        $this->monthData();
        $this->assertSame([], app(MonthlyAwards::class)->studentCandidates('2026-09'));
        $this->get('/')->assertOk();

        $this->actingAs($this->user('teacher', 'tt@example.test'))->get('/admin/awards')->assertForbidden();
        $admin = $this->user('admin', 'aa@example.test');
        $this->actingAs($admin)->get('/admin/awards')->assertOk()->assertSee('Aqsa')->assertSee('Mr One');
        $this->actingAs($admin)->post('/admin/awards/pick', ['month' => '2026-11', 'kind' => 'student', 'id' => 'sb'])->assertRedirect();
        $this->assertSame('sb', DB::table('monthly_awards')->where('kind', 'student')->value('subject_id'));
        $this->assertSame(1, (int) DB::table('monthly_awards')->where('kind', 'student')->value('manual'));
        app(MonthlyAwards::class)->compute('2026-11', true);                      // a picked winner is never overwritten
        $this->assertSame('sb', DB::table('monthly_awards')->where('kind', 'student')->value('subject_id'));
        $this->get('/')->assertSee('Bilal');
        $this->actingAs($admin)->post('/admin/awards/hide', ['month' => '2026-11', 'kind' => 'student'])->assertRedirect();
        $this->get('/')->assertDontSee('STUDENT OF THE MONTH', false);
    }

    public function test_word_of_the_day_is_one_word_per_day_with_working_examples(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00'));
        $a = WordOfTheDay::today();
        $this->assertSame($a['word'], WordOfTheDay::today(Carbon::parse('2026-12-05 23:00'))['word']);
        $this->assertNotSame($a['word'], WordOfTheDay::today(Carbon::parse('2026-12-06'))['word']);
        foreach (WordOfTheDay::all() as $w) {
            $this->assertNotSame('', $w['urdu']);
            $this->assertMatchesRegularExpression('/'.preg_quote(substr($w['word'], 0, max(3, strlen($w['word']) - 2)), '/').'/i', $w['example'], $w['word']);
        }
        $this->get('/word-of-the-day')->assertOk()->assertSee($a['word'])->assertSee($a['meaning'])->assertSee('Apna sentence banayen');
        $this->get('/')->assertOk()->assertSee('WORD OF THE DAY', false)->assertSee($a['word']);
        $this->get('/kids-corner')->assertOk()->assertSee('Word of the Day');
    }
}

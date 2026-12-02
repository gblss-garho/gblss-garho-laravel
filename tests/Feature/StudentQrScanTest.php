<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentQrScanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function setup2(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 09:30')); // Wednesday, school hours
        $u = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);
        Teacher::forceCreate(['id' => 'tch0000002', 'user_id' => $u->id, 'name' => 'T', 'auth_email' => 't@example.test', 'assigned_class' => 'Five', 'created_at' => now()]);
        $s = Student::create(['id' => 's1', 'gr_number' => '12', 'name' => 'Ali', 'class' => 'five ', 'passed_out' => 0, 'admission_date' => '2024-04-01']);

        return [$u, $s];
    }

    public function test_scan_by_qr_code_and_by_legacy_id_text(): void
    {
        [$u, $s] = $this->setup2();
        $this->actingAs($u);
        $code = $s->ensureQrCode();

        $this->postJson('/teacher/qr-scan', ['qr_code' => strtolower($code)])->assertOk()->assertJsonPath('status', 'marked');
        $this->postJson('/teacher/qr-scan', ['qr_code' => 'GBLSS-GARHO-2024-012'])->assertOk()->assertJsonPath('status', 'already_present');
    }

    public function test_scan_shows_card_details_time_and_late(): void
    {
        [$u, $s] = $this->setup2();
        $s->update(['father_name' => 'Aslam', 'section' => 'A', 'photo_url' => 'https://example.test/p.jpg']);
        $this->actingAs($u);
        $r = $this->postJson('/teacher/qr-scan', ['qr_code' => $s->ensureQrCode()])->assertOk();
        $r->assertJsonPath('student.name', 'Ali')->assertJsonPath('student.class', 'five ')->assertJsonPath('student.gr_number', '12')
            ->assertJsonPath('time', '9:30 AM')->assertJsonPath('late', true)->assertJsonPath('late_minutes', 30)->assertJsonPath('via', 'qr_code');
        $this->assertNotEmpty($r->json('student.photo'));
        // second scan: already marked, still told when and that it was late
        $this->postJson('/teacher/qr-scan', ['qr_code' => $s->qr_code])->assertOk()->assertJsonPath('status', 'already_present')->assertJsonPath('late', true)
            ->assertJsonPath('message', 'Ali ki hazri pehle se lagi hui hai (QR, 9:30 AM).');
    }

    public function test_on_time_scan_is_not_late(): void
    {
        [$u, $s] = $this->setup2();
        Carbon::setTestNow(Carbon::parse('2026-11-18 08:45'));
        $this->actingAs($u)->postJson('/teacher/qr-scan', ['qr_code' => $s->ensureQrCode()])->assertOk()->assertJsonPath('late', false)->assertJsonPath('late_minutes', 0);
    }

    public function test_manual_attendance_is_reported_as_already_present(): void
    {
        [$u, $s] = $this->setup2();
        $rec = \App\Models\AttendanceRecord::create(['id' => 'r1', 'date' => '2026-11-18', 'class_name' => 'five ']);
        \App\Models\AttendanceMark::create(['attendance_record_id' => 'r1', 'student_id' => $s->id, 'status' => 'P', 'marked_via' => 'manual']);
        $this->actingAs($u)->postJson('/teacher/qr-scan', ['qr_code' => $s->ensureQrCode()])->assertOk()
            ->assertJsonPath('status', 'already_present')->assertJsonPath('via', 'manual')->assertJsonPath('late', false);
    }

    public function test_admin_can_scan_any_class(): void
    {
        [$u, $s] = $this->setup2();
        $s->update(['class' => 'Seven']);
        $a = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->actingAs($a)->get('/teacher/qr-scan')->assertOk();
        $this->actingAs($a)->postJson('/teacher/qr-scan', ['qr_code' => $s->ensureQrCode()])->assertOk()->assertJsonPath('status', 'marked');
    }
}

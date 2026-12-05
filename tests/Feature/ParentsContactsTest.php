<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ParentsContactsTest extends TestCase
{
    use RefreshDatabase;

    private function add(string $id, string $name, string $gr, ?string $phone, bool $gone = false, string $father = 'Father A'): void
    {
        Student::create(['id' => $id, 'name' => $name, 'father_name' => $father, 'gr_number' => $gr, 'class' => 'VII', 'dob' => '2012-01-01', 'passed_out' => $gone, 'guardian_phone' => $phone]);
    }

    public function test_excel_has_active_students_with_numbers_only_and_flags_shared_numbers(): void
    {
        $this->add('a', 'Ali', '10', '0322 8108786');
        $this->add('b', 'Bilal', '11', '03228108786');
        $this->add('c', 'Chand', '12', '03001234567', false, 'Father C');
        $this->add('d', 'Dawood', '13', null);
        $this->add('e', 'Left', '14', '03111111111', true);
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->get('/admin/students-contacts')->assertRedirect();
        $res = $this->actingAs($admin)->get('/admin/students-contacts')->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file));
        $s1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $s2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $this->assertStringContainsString('03228108786', $s1);        // normalised, leading 0 kept as text
        $this->assertStringContainsString('03001234567', $s1);
        $this->assertStringNotContainsString('03111111111', $s1);     // passed out is left out
        $this->assertStringContainsString('same father', $s1);
        $this->assertStringContainsString('Dawood', $s2);              // no number: listed on the "missing" sheet
        $this->assertStringNotContainsString('Dawood', $s1);
    }
}

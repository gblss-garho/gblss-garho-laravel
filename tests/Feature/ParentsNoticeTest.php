<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminParentsNoticeController as C;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentsNoticeTest extends TestCase
{
    use RefreshDatabase;

    private function add(string $id, string $name, ?string $phone, bool $gone = false): void
    {
        Student::create(['id' => $id, 'name' => $name, 'father_name' => 'F', 'gr_number' => $id === 'a' ? '1' : '2'.ord($id), 'class' => 'VII', 'dob' => '2012-01-01', 'passed_out' => $gone, 'guardian_phone' => $phone]);
    }

    public function test_number_formats(): void
    {
        $this->assertSame('923228108786', C::wa('03228108786'));
        $this->assertSame('923243049209', C::wa('0324 3049209'));
        $this->assertSame('923001234567', C::wa('+92 300 1234567'));
        $this->assertNull(C::wa('12345'));
        $this->assertNull(C::wa(''));
    }

    public function test_page_lists_each_number_once_and_skips_passed_out(): void
    {
        $this->add('a', 'Ali', '03228108786');
        $this->add('b', 'Bilal', '0322-8108786');          // brother: same number
        $this->add('c', 'Chand', '03001234567');
        $this->add('d', 'Dawood', null);
        $this->add('e', 'Left', '03111111111', true);
        $this->add('f', 'Faulty', '555');
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->get('/admin/parents-notice')->assertRedirect();
        $r = $this->actingAs($admin)->get('/admin/parents-notice')->assertOk();
        $r->assertSee('ٽرمينل امتحان')->assertSee('فيل قرار ڏنو ويندو');
        $html = $r->getContent();
        $this->assertSame(1, substr_count($html, 'data-p="923228108786"'));     // one row for both brothers
        $this->assertStringContainsString('Ali', $html);
        $this->assertStringContainsString('Bilal', $html);
        $this->assertStringContainsString('data-p="923001234567"', $html);
        $this->assertStringNotContainsString('03111111111', $html);              // passed out left out
        $this->assertStringContainsString('Student: Ali (GR ', $html);            // name + GR + class go in the message
        $this->assertStringContainsString(', Class ', $html);
        $r->assertSee('Number theek nahi')->assertSee('Faulty');
    }
}

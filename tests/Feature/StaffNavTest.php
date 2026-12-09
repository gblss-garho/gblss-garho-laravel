<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffNavTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_see_only_their_own_tabs(): void
    {
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x-pass-1'), 'role' => 'admin', 'is_active' => 1]);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('GR Register')->assertSee('Book Bank')->assertSee('شڪايت / صلاح')->assertSee('Kids Corner')->assertSee('E-Library')
            ->assertDontSee('Alumni')
            ->assertDontSee('Parents Corner')->assertDontSee('Toppers')
            ->assertDontSee('Password badlein');

        $teacher = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x-pass-1'), 'role' => 'teacher', 'is_active' => 1]);
        $this->actingAs($teacher)->get('/teacher/dashboard')->assertOk()
            ->assertSee('موڪل')->assertSee('Time Table')->assertSee('Date Sheet')
            ->assertSee('Kids Corner')->assertSee('E-Library')->assertSee('Admit Card')->assertSee('ID Card')
            ->assertDontSee('Alumni')
            ->assertDontSee('Leaving Cert.')->assertDontSee('Password badlein');
    }

    public function test_visitors_see_public_tabs_without_staff_shortcuts(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Alumni')->assertSee('Kids Corner')->assertSee('Date Sheet')->assertSee('Staff Login')
            ->assertDontSee('GR Register')->assertDontSee('Security Logs');
    }
}

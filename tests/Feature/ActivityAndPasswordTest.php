<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin', string $email = 'a@example.test', bool $active = true): User
    {
        return User::forceCreate([
            'name' => ucfirst($role).' Test', 'email' => $email, 'password' => bcrypt('old-pass-123'),
            'role' => $role, 'is_active' => $active ? 1 : 0,
        ]);
    }

    public function test_user_can_change_own_password(): void
    {
        $u = $this->user('teacher', 't@example.test');

        $this->actingAs($u)->get('/account/password')->assertOk()->assertSee('Password badlein');

        $this->actingAs($u)->put('/account/password', [
            'current_password' => 'old-pass-123', 'password' => 'new-pass-456', 'password_confirmation' => 'new-pass-456',
        ])->assertRedirect('/account/password');

        $this->assertTrue(\Hash::check('new-pass-456', $u->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_changed', 'user_id' => $u->id]);
    }

    public function test_wrong_current_or_weak_password_is_refused(): void
    {
        $u = $this->user();

        $this->actingAs($u)->put('/account/password', [
            'current_password' => 'nope', 'password' => 'new-pass-456', 'password_confirmation' => 'new-pass-456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($u)->put('/account/password', [
            'current_password' => 'old-pass-123', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($u)->put('/account/password', [
            'current_password' => 'old-pass-123', 'password' => 'old-pass-123', 'password_confirmation' => 'old-pass-123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(\Hash::check('old-pass-123', $u->fresh()->password));
    }

    public function test_password_page_needs_login(): void
    {
        $this->get('/account/password')->assertRedirect('/login');
    }

    public function test_reset_command_sets_password_and_reactivates(): void
    {
        $u = $this->user('admin', 'boss@example.test', false);

        $this->artisan('user:reset-password', ['email' => 'BOSS@example.test', '--password' => 'fresh-pass-1'])
            ->expectsOutputToContain('fresh-pass-1')->assertExitCode(0);

        $u->refresh();
        $this->assertTrue(\Hash::check('fresh-pass-1', $u->password));
        $this->assertTrue($u->is_active);

        $this->artisan('user:reset-password', ['email' => 'missing@example.test'])->assertExitCode(1);
        $this->artisan('user:reset-password', ['email' => 'boss@example.test', '--password' => 'short'])->assertExitCode(1);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->user('teacher', 'off@example.test', false);

        $this->post('/login', ['email' => 'off@example.test', 'password' => 'old-pass-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_and_logout_are_logged(): void
    {
        $u = $this->user();

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'wrong']);
        $this->post('/login', ['email' => 'a@example.test', 'password' => 'old-pass-123']);
        $this->post('/logout');

        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $u->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout', 'user_id' => $u->id]);
    }

    public function test_admin_changes_are_logged_without_values(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)->post('/admin/content/notice', [
            'text' => 'SECRET-TEXT-XYZ', 'date' => '2026-11-29', 'type' => 'info',
        ]);

        $log = ActivityLog::where('action', 'change')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString('text', (string) $log->detail);
        $this->assertStringNotContainsString('SECRET-TEXT-XYZ', (string) $log->detail);
    }

    public function test_password_values_never_logged_and_gets_are_not_logged(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)->get('/admin/dashboard');
        $this->assertSame(0, ActivityLog::where('action', 'change')->count());

        $this->actingAs($admin)->put('/account/password', [
            'current_password' => 'old-pass-123', 'password' => 'brand-new-777', 'password_confirmation' => 'brand-new-777',
        ]);
        $this->assertSame(0, ActivityLog::where('detail', 'like', '%brand-new-777%')->count());
        $this->assertSame(0, ActivityLog::where('detail', 'like', '%old-pass-123%')->count());
    }

    public function test_activity_page_is_admin_only_and_filters(): void
    {
        $admin = $this->user();
        $teacher = $this->user('teacher', 't@example.test');
        ActivityLog::record('login', $admin);
        ActivityLog::record('change', $admin, null, ['route' => 'admin.teachers.update', 'method' => 'PUT', 'path' => '/admin/teachers/1']);

        $this->actingAs($teacher)->get('/admin/activity')->assertForbidden();

        $this->actingAs($admin)->get('/admin/activity')->assertOk()
            ->assertSee('admin.teachers.update')->assertSee('Login');
        $this->actingAs($admin)->get('/admin/activity?type=logins')->assertOk()
            ->assertDontSee('admin.teachers.update');
    }

    public function test_prune_removes_old_rows(): void
    {
        ActivityLog::create(['action' => 'login', 'created_at' => now()->subDays(400)]);
        ActivityLog::create(['action' => 'login', 'created_at' => now()->subDays(5)]);

        $this->artisan('activity:prune')->assertExitCode(0);

        $this->assertSame(1, ActivityLog::count());
    }
}

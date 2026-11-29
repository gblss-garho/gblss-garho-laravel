<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function user(bool $active = true): User
    {
        return User::forceCreate(['name' => 'T', 'email' => 'teach@example.test', 'password' => bcrypt('old-pass-123'), 'role' => 'teacher', 'is_active' => $active ? 1 : 0]);
    }

    private function requestCode(string $email = 'teach@example.test'): ?string
    {
        $code = null;
        $this->post('/password/forgot', ['email' => $email])->assertRedirect();
        Mail::assertSent(PasswordResetCode::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });

        return $code;
    }

    public function test_login_page_links_to_change_and_forgot(): void
    {
        $this->get('/login')->assertOk()->assertSee('/password/change', false)->assertSee('/password/forgot', false)
            ->assertSee('Password bhool gaye');
        $this->get('/password/forgot')->assertOk();
        $this->get('/password/reset')->assertOk();
        $this->get('/password/change')->assertOk();
    }

    public function test_full_forgot_flow_with_emailed_code(): void
    {
        Mail::fake();
        $u = $this->user();
        $code = $this->requestCode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        // The code is stored only as a hash.
        $this->assertDatabaseMissing('password_reset_codes', ['code_hash' => $code]);
        $this->assertDatabaseCount('password_reset_codes', 1);

        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertRedirect('/login');

        $this->assertTrue(Hash::check('brand-new-99', $u->fresh()->password));
        $this->assertDatabaseCount('password_reset_codes', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_changed', 'user_id' => $u->id]);

        // Code cannot be used twice.
        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'another-one-1', 'password_confirmation' => 'another-one-1'])
            ->assertSessionHasErrors('code');

        $this->post('/login', ['email' => 'teach@example.test', 'password' => 'brand-new-99'])->assertRedirect('/teacher/dashboard');
    }

    public function test_unknown_or_inactive_email_gets_same_answer_but_no_mail(): void
    {
        Mail::fake();
        $this->user(false);

        $this->post('/password/forgot', ['email' => 'nobody@example.test'])->assertRedirect()->assertSessionHas('ok');
        $this->post('/password/forgot', ['email' => 'teach@example.test'])->assertRedirect()->assertSessionHas('ok');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_wrong_code_is_refused_and_five_misses_kill_the_code(): void
    {
        Mail::fake();
        $u = $this->user();
        $code = $this->requestCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $wrong, 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
                ->assertSessionHasErrors('code');
        }

        // Even the right code is dead now.
        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('old-pass-123', $u->fresh()->password));
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_expired_code_is_refused(): void
    {
        Mail::fake();
        $u = $this->user();
        $code = $this->requestCode();
        DB::table('password_reset_codes')->update(['expires_at' => now()->subMinute()]);

        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('old-pass-123', $u->fresh()->password));
    }

    public function test_weak_or_unconfirmed_new_password_is_refused(): void
    {
        Mail::fake();
        $u = $this->user();
        $code = $this->requestCode();

        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => $code, 'password' => 'brand-new-99', 'password_confirmation' => 'different-99'])
            ->assertSessionHasErrors('password');
        $this->post('/password/reset', ['email' => 'teach@example.test', 'code' => 'abc', 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('old-pass-123', $u->fresh()->password));
    }

    public function test_requesting_again_within_a_minute_sends_only_one_mail(): void
    {
        Mail::fake();
        $this->user();

        $this->post('/password/forgot', ['email' => 'teach@example.test']);
        $this->post('/password/forgot', ['email' => 'teach@example.test']);

        Mail::assertSent(PasswordResetCode::class, 1);
        $this->assertDatabaseCount('password_reset_codes', 1);
    }

    public function test_mail_failure_does_not_break_the_page(): void
    {
        $this->user();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));

        $this->post('/password/forgot', ['email' => 'teach@example.test'])->assertRedirect()->assertSessionHas('ok');
    }

    public function test_change_password_from_login_page(): void
    {
        $u = $this->user();

        $this->post('/password/change', ['email' => 'teach@example.test', 'current_password' => 'old-pass-123', 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('brand-new-99', $u->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_changed', 'user_id' => $u->id]);
    }

    public function test_change_password_checks_current_password_and_locks_after_five_misses(): void
    {
        $u = $this->user();
        $bad = ['email' => 'teach@example.test', 'current_password' => 'wrong', 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/password/change', $bad)->assertSessionHasErrors('email');
        }
        // Locked: even the right current password is refused for now.
        $this->post('/password/change', ['current_password' => 'old-pass-123'] + $bad)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('old-pass-123', $u->fresh()->password));
    }

    public function test_change_rejects_same_password_and_inactive_account(): void
    {
        $this->user();
        $this->post('/password/change', ['email' => 'teach@example.test', 'current_password' => 'old-pass-123', 'password' => 'old-pass-123', 'password_confirmation' => 'old-pass-123'])
            ->assertSessionHasErrors('password');

        User::where('email', 'teach@example.test')->update(['is_active' => 0]);
        $this->post('/password/change', ['email' => 'teach@example.test', 'current_password' => 'old-pass-123', 'password' => 'brand-new-99', 'password_confirmation' => 'brand-new-99'])
            ->assertSessionHasErrors('email');
    }
}

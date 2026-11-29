<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCode;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Logged-out password tools:
 *  - forgot password: a 6-digit code is e-mailed, entering it lets the user set a new password
 *  - change password: email + current password + new password
 */
class PasswordController extends Controller
{
    private const CODE_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;
    private const RESEND_SECONDS = 60;

    // ---- forgot password -------------------------------------------------

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = Str::lower(trim($data['email']));

        $user = User::where('email', $email)->where('is_active', 1)->first();
        if ($user) {
            $recent = DB::table('password_reset_codes')->where('email', $email)
                ->where('created_at', '>', now()->subSeconds(self::RESEND_SECONDS))->exists();

            if (! $recent) {
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                DB::table('password_reset_codes')->where('email', $email)->delete();
                DB::table('password_reset_codes')->insert([
                    'email' => $email, 'code_hash' => $this->hash($email, $code), 'attempts' => 0,
                    'expires_at' => now()->addMinutes(self::CODE_MINUTES), 'created_at' => now(),
                ]);

                try {
                    Mail::to($email)->send(new PasswordResetCode($code, self::CODE_MINUTES));
                } catch (\Throwable $e) {
                    report($e); // e.g. mail not configured: same answer to the visitor, details in the log
                }
            }
        }

        // Same answer whether or not the e-mail exists (no account enumeration).
        return redirect(route('password.reset', ['email' => $email], false))
            ->with('ok', 'Agar ye email registered hai to 6 ankon ka code bhej diya gaya hai. Apna inbox (aur spam) dekhein.');
    }

    // ---- reset with code -------------------------------------------------

    public function resetForm(Request $request)
    {
        return view('auth.reset', ['email' => (string) $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['code.digits' => 'Code 6 ankon ka hona chahiye.']);
        $email = Str::lower(trim($data['email']));

        $fail = fn (string $m) => back()->withInput($request->only('email'))->withErrors(['code' => $m]);

        $row = DB::table('password_reset_codes')->where('email', $email)->first();
        if (! $row || now()->gt($row->expires_at)) {
            if ($row) {
                DB::table('password_reset_codes')->where('id', $row->id)->delete();
            }

            return $fail('Code galat ya purana hai. Naya code mangwayein.');
        }

        if ($row->attempts >= self::MAX_ATTEMPTS) {
            DB::table('password_reset_codes')->where('id', $row->id)->delete();

            return $fail('Bohat zyada galat koshishen. Naya code mangwayein.');
        }

        if (! hash_equals($row->code_hash, $this->hash($email, $data['code']))) {
            DB::table('password_reset_codes')->where('id', $row->id)->increment('attempts');

            return $fail('Code galat hai.');
        }

        $user = User::where('email', $email)->where('is_active', 1)->first();
        if (! $user) {
            return $fail('Code galat ya purana hai. Naya code mangwayein.');
        }

        $user->forceFill(['password' => $data['password']])->setRememberToken(Str::random(60));
        $user->save();
        DB::table('password_reset_codes')->where('email', $email)->delete();
        RateLimiter::clear('login:'.$email.'|'.$request->ip());
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Forgot password code se naya password']);

        return redirect(route('login', [], false))->with('ok', 'Password badal gaya. Ab naye password se login karein.');
    }

    // ---- change password (email + current password) ---------------------

    public function changeForm()
    {
        return view('auth.change');
    }

    public function change(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], ['password.different' => 'Naya password purane se alag hona chahiye.']);
        $email = Str::lower(trim($data['email']));

        // Shares the login lock: 5 wrong tries lock this email+IP for 15 minutes.
        $key = 'login:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Bohat zyada galat koshishen. '.$minutes.' minute baad dobara koshish karein.']);
        }

        if (! Auth::validate(['email' => $email, 'password' => $data['current_password'], 'is_active' => 1])) {
            RateLimiter::hit($key, 900);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email ya maujooda password galat hai.']);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['password' => $data['password']])->setRememberToken(Str::random(60));
        $user->save();
        RateLimiter::clear($key);
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Login page se password badla']);

        return redirect(route('login', [], false))->with('ok', 'Password badal diya gaya. Ab naye password se login karein.');
    }

    private function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }
}

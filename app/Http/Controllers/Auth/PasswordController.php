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
            ->with('ok', 'If this email is registered, a 6-digit code has been sent. Check your inbox (and spam). / جيڪڏهن هي اي ميل رجسٽر ٿيل آهي ته 6 انگن وارو ڪوڊ موڪليو ويو آهي. پنهنجو ان باڪس (۽ اسپام) ڏسو.');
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
        ], ['code.digits' => 'Code must be 6 digits. / ڪوڊ 6 انگن جو هجڻ گهرجي.']);
        $email = Str::lower(trim($data['email']));

        $fail = fn (string $m) => back()->withInput($request->only('email'))->withErrors(['code' => $m]);

        $row = DB::table('password_reset_codes')->where('email', $email)->first();
        if (! $row || now()->gt($row->expires_at)) {
            if ($row) {
                DB::table('password_reset_codes')->where('id', $row->id)->delete();
            }

            return $fail('Code is wrong or expired. Request a new code. / ڪوڊ غلط يا پراڻو آهي. نئون ڪوڊ گهرايو.');
        }

        if ($row->attempts >= self::MAX_ATTEMPTS) {
            DB::table('password_reset_codes')->where('id', $row->id)->delete();

            return $fail('Too many wrong attempts. Request a new code. / تمام گهڻيون غلط ڪوششون. نئون ڪوڊ گهرايو.');
        }

        if (! hash_equals($row->code_hash, $this->hash($email, $data['code']))) {
            DB::table('password_reset_codes')->where('id', $row->id)->increment('attempts');

            return $fail('Code is wrong. / ڪوڊ غلط آهي.');
        }

        $user = User::where('email', $email)->where('is_active', 1)->first();
        if (! $user) {
            return $fail('Code is wrong or expired. Request a new code. / ڪوڊ غلط يا پراڻو آهي. نئون ڪوڊ گهرايو.');
        }

        $user->forceFill(['password' => $data['password']])->setRememberToken(Str::random(60));
        $user->save();
        DB::table('password_reset_codes')->where('email', $email)->delete();
        RateLimiter::clear('login:'.$email.'|'.$request->ip());
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Forgot password code se naya password']);

        return redirect(route('login', [], false))->with('ok', 'Password changed. Now log in with the new password. / پاسورڊ بدلجي ويو. هاڻي نئين پاسورڊ سان لاگ ان ڪريو.');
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
        ], ['password.different' => 'New password must differ from the old one. / نئون پاسورڊ پراڻي کان مختلف هجڻ گهرجي.']);
        $email = Str::lower(trim($data['email']));

        // Shares the login lock: 5 wrong tries lock this email+IP for 15 minutes.
        $key = 'login:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Too many wrong attempts. Try again after '.$minutes.' minutes. / تمام گهڻيون غلط ڪوششون. '.$minutes.' منٽن کان پوءِ ٻيهر ڪوشش ڪريو.']);
        }

        if (! Auth::validate(['email' => $email, 'password' => $data['current_password'], 'is_active' => 1])) {
            RateLimiter::hit($key, 900);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or current password is wrong. / اي ميل يا موجوده پاسورڊ غلط آهي.']);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['password' => $data['password']])->setRememberToken(Str::random(60));
        $user->save();
        RateLimiter::clear($key);
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Login page se password badla']);

        return redirect(route('login', [], false))->with('ok', 'Password changed. Now log in with the new password. / پاسورڊ بدلجي ويو. هاڻي نئين پاسورڊ سان لاگ ان ڪريو.');
    }

    private function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }
}

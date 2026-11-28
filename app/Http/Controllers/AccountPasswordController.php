<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Any logged-in user (admin or teacher) can change their own password. */
class AccountPasswordController extends Controller
{
    public function edit()
    {
        return view('account.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Maujooda password galat hai.',
            'password.different' => 'Naya password purane se alag hona chahiye.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save(); // 'hashed' cast hashes it
        $request->session()->regenerate();
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Apna password badla']);

        return redirect()->route('account.password')->with('ok', 'Password badal diya gaya.');
    }
}

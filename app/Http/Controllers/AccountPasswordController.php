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
            'current_password.current_password' => 'Current password is wrong. / موجوده پاسورڊ غلط آهي.',
            'password.different' => 'New password must differ from the old one. / نئون پاسورڊ پراڻي کان مختلف هجڻ گهرجي.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save(); // 'hashed' cast hashes it
        $request->session()->regenerate();
        ActivityLog::record('password_changed', $user, $request, ['detail' => 'Changed own password / پنهنجو پاسورڊ بدلايو']);

        return redirect()->route('account.password')->with('ok', 'Password badal diya gaya.');
    }
}

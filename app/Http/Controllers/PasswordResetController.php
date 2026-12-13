<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

// Forgotten passwords: the owner of the mailbox sets a new one; staff never see or set it.
class PasswordResetController extends Controller
{
    public function send(Request $r)
    {
        Password::sendResetLink($r->validate(['email' => 'required|email']));

        // Same answer whether or not the account exists, so addresses cannot be probed.
        return back()->with('sent', true);
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $status = Password::reset($data, function ($user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save(); // hashed by the cast
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('invest.reset.invalid')]);
        }

        return redirect('/portal/login')->with('ok', __('invest.reset.done'));
    }
}

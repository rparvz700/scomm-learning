<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Forgot / reset password using Laravel's password broker (hashed, expiring, single use tokens). */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view(theme('auth.forgot_password'), ['title' => __t('forgot_password')]);
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Same answer whether or not the address exists, so accounts cannot be enumerated.
        Password::sendResetLink($request->only('email'));

        return back()->with('success', __t('password_reset_link_sent'));
    }

    public function reset(Request $request, string $token)
    {
        return view(theme('auth.reset_form'), [
            'title' => __t('reset_your_password'),
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password = $password;
                $user->first_login_success = true;
                $user->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __t('password_reset_success'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}

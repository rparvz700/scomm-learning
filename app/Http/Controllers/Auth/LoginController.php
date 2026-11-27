<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view(theme('auth.login'), ['title' => __t('login')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }

        // Blocked accounts (active_status = 2) can never sign in.
        $attempt = Auth::attempt(
            $credentials + [fn ($query) => $query->where(fn ($q) => $q->whereNull('active_status')->orWhere('active_status', '!=', User::STATUS_BLOCKED))],
            $request->boolean('remember'),
        );

        if (! $attempt) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        UserLog::create(['email' => $credentials['email'], 'ip_address' => $request->ip()]);

        if ($request->user()->mustChangePassword()) {
            return redirect()->route('profile_reset_password');
        }

        return redirect()->intended($request->user()->isAdmin() ? route('manage', 'admin') : route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

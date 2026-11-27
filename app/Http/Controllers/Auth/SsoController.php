<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserLog;
use App\Services\Sso\OidcClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/** "Sign in with the company identity provider". The password form stays available. */
class SsoController extends Controller
{
    public function redirect(Request $request, OidcClient $oidc): RedirectResponse
    {
        abort_unless(config('sso.enabled'), 404);

        try {
            $flow = $oidc->begin(route('sso.callback'));
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', __('ui.sso.unavailable'));
        }

        $request->session()->put('sso', ['state' => $flow['state'], 'verifier' => $flow['verifier']]);

        return redirect()->away($flow['url']);
    }

    public function callback(Request $request, OidcClient $oidc): RedirectResponse
    {
        abort_unless(config('sso.enabled'), 404);

        $flow = $request->session()->pull('sso');

        if ($request->filled('error') || ! $flow || ! $request->filled('code') || ! hash_equals($flow['state'], (string) $request->query('state'))) {
            return $this->fail();
        }

        try {
            $claims = $oidc->claims((string) $request->query('code'), route('sso.callback'), $flow['verifier']);
        } catch (Throwable $e) {
            report($e);

            return $this->fail();
        }

        $email = Str::lower(trim((string) ($claims[config('sso.email_claim')] ?? '')));
        if ($email === '' || (config('sso.require_verified_email') && ! ($claims['email_verified'] ?? false))) {
            return $this->fail();
        }

        $user = User::where('email', $email)->first();

        if (! $user && config('sso.auto_create') && $this->domainAllowed($email)) {
            $user = new User(['name' => (string) ($claims['name'] ?? Str::before($email, '@')), 'email' => $email]);
            $user->password = Str::random(40);   // unusable: this person signs in through SSO
            $user->user_type = User::ROLE_STUDENT;
            $user->active_status = User::STATUS_ACTIVE;
            $user->first_login_success = true;
            $user->save();
        }

        if (! $user || $user->active_status === User::STATUS_BLOCKED) {
            return $this->fail();
        }

        if (! empty($claims['sub']) && ! $user->getAttribute('external_ref')) {
            $user->forceFill(['external_ref' => (string) $claims['sub']])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();
        UserLog::create(['email' => $user->email, 'ip_address' => $request->ip()]);

        return redirect()->intended($user->isAdmin() ? route('manage', 'admin') : route('home'));
    }

    private function domainAllowed(string $email): bool
    {
        $domains = array_map('strtolower', (array) config('lms.registration_domains'));

        return $domains !== [] && in_array(Str::after($email, '@'), $domains, true);
    }

    private function fail(): RedirectResponse
    {
        return redirect()->route('login')->with('error', __('ui.sso.failed'));
    }
}

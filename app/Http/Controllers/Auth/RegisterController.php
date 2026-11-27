<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Self registration. Disabled unless LMS_ALLOW_REGISTRATION=true, and limited to the
 * configured e-mail domains. Self registered users are always students.
 */
class RegisterController extends Controller
{
    public function create()
    {
        abort_unless(config('lms.allow_registration'), 404);

        return view(theme('register'), ['title' => __t('signup')]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('lms.allow_registration'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $domains = config('lms.registration_domains');
        if ($domains && ! in_array(strtolower(substr(strrchr($data['email'], '@'), 1)), array_map('strtolower', $domains), true)) {
            return back()->withInput($request->only('name', 'email'))
                ->withErrors(['email' => __t('registration_domain_not_allowed')]);
        }

        $user = new User(['name' => $data['name'], 'email' => $data['email']]);
        $user->password = $data['password'];
        $user->user_type = User::ROLE_STUDENT;
        $user->active_status = User::STATUS_ACTIVE;
        $user->first_login_success = true;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts created by the HR integration start with a temporary password; until the
 * user has chosen their own, the only page they can use is "change password".
 */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustChangePassword() && ! $request->routeIs('profile_reset_password', 'logout')
            && ! ($request->isMethod('POST') && $request->routeIs('profile_reset_password_post'))) {
            return redirect()->route('profile_reset_password')->with('error', __t('change_temporary_password'));
        }

        return $next($request);
    }
}

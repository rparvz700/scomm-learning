<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the interface language: the signed-in user's saved language, otherwise the one picked in
 * this browser session, otherwise the application default. Only configured locales are accepted.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = array_keys(config('lms.locales'));

        $locale = $request->user()?->locale ?: $request->session()->get('locale');

        if (! in_array($locale, $allowed, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the few site options (stored in the `options` table) that override framework
 * configuration. Runs per request, but the options themselves are cached (see App\Support\Options).
 */
class ApplySiteSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = get_option('default_timezone');
        if ($timezone && in_array($timezone, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        if ($siteTitle = get_option('site_title')) {
            config(['app.name' => $siteTitle]);
        }

        if ($email = get_option('email_address')) {
            config(['mail.from.address' => $email, 'mail.from.name' => get_option('site_name') ?: config('app.name')]);
        }

        return $next($request);
    }
}

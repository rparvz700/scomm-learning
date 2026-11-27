<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shared-secret bearer token for machine-to-machine calls (HR integration). */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('lms.api_token');
        $given = (string) $request->bearerToken();

        // An empty configured token disables the API completely instead of leaving it open.
        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}

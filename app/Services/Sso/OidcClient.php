<?php

namespace App\Services\Sso;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Minimal OpenID Connect relying party: authorization code flow with PKCE, user data from the userinfo endpoint (fetched server to server
 * with the access token, so no token signature handling is needed in the browser path).
 */
class OidcClient
{
    /** @return array<string, mixed> */
    public function discovery(): array
    {
        $issuer = rtrim((string) config('sso.issuer'), '/');
        if ($issuer === '') {
            throw new RuntimeException('SSO_ISSUER is not set.');
        }

        return Cache::remember('sso.discovery.'.md5($issuer), 3600, function () use ($issuer) {
            $doc = Http::timeout(config('sso.timeout'))->acceptJson()->get($issuer.'/.well-known/openid-configuration')->throw()->json();
            foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $key) {
                if (empty($doc[$key])) {
                    throw new RuntimeException("The identity provider's discovery document has no {$key}.");
                }
            }

            return $doc;
        });
    }

    /** @return array{url: string, state: string, nonce: string, verifier: string} */
    public function begin(string $redirectUri): array
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $url = $this->discovery()['authorization_endpoint'].'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('sso.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => implode(' ', config('sso.scopes')),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return compact('url', 'state', 'nonce', 'verifier');
    }

    /**
     * Exchange the code and return the user's claims.
     *
     * @return array<string, mixed>
     */
    public function claims(string $code, string $redirectUri, string $verifier): array
    {
        $discovery = $this->discovery();

        $token = Http::timeout(config('sso.timeout'))->asForm()->acceptJson()->post($discovery['token_endpoint'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => config('sso.client_id'),
            'client_secret' => config('sso.client_secret'),
            'code_verifier' => $verifier,
        ])->throw()->json();

        if (empty($token['access_token'])) {
            throw new RuntimeException('The identity provider returned no access token.');
        }

        return Http::timeout(config('sso.timeout'))->withToken($token['access_token'])->acceptJson()->get($discovery['userinfo_endpoint'])->throw()->json();
    }
}

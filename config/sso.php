<?php

/*
|--------------------------------------------------------------------------
| Single sign-on (OpenID Connect, tested against the Keycloak flow)
|--------------------------------------------------------------------------
| Off by default. When enabled, the sign-in pages show a "Sign in with ..." button beside the e-mail/password form (which stays,
| so a broken IdP never locks everyone out). The account is matched by e-mail; nobody is created unless `auto_create` is on.
*/
return [
    'enabled' => (bool) env('SSO_ENABLED', false),

    // e.g. https://sso.example.com/realms/summit  (the discovery document is read from <issuer>/.well-known/openid-configuration)
    'issuer' => env('SSO_ISSUER'),
    'client_id' => env('SSO_CLIENT_ID'),
    'client_secret' => env('SSO_CLIENT_SECRET'),
    'scopes' => explode(' ', (string) env('SSO_SCOPES', 'openid email profile')),
    'button_label' => env('SSO_BUTTON_LABEL', 'Summit single sign-on'),

    // Claim that carries the e-mail address, and whether the IdP must say it is verified.
    'email_claim' => env('SSO_EMAIL_CLAIM', 'email'),
    'require_verified_email' => (bool) env('SSO_REQUIRE_VERIFIED_EMAIL', true),

    // Create a learner account on first sign-in (only for e-mail domains in lms.registration_domains).
    'auto_create' => (bool) env('SSO_AUTO_CREATE', false),

    'timeout' => 10,
];

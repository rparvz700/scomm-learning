<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> what the fake identity provider answers on /userinfo */
    private array $claims = [];

    private function enable(array $extra = []): void
    {
        Cache::flush();
        config(['sso.enabled' => true, 'sso.issuer' => 'https://idp.test/realms/summit', 'sso.client_id' => 'lms', 'sso.client_secret' => 's3cret'] + $extra);
        Http::fake([
            'idp.test/realms/summit/.well-known/openid-configuration' => Http::response([
                'authorization_endpoint' => 'https://idp.test/auth', 'token_endpoint' => 'https://idp.test/token', 'userinfo_endpoint' => 'https://idp.test/userinfo',
            ]),
            'idp.test/token' => Http::response(['access_token' => 'at-123']),
            'idp.test/userinfo' => fn () => Http::response($this->claims),
        ]);
    }

    private function begin(): string
    {
        $response = $this->get(route('sso.redirect'));
        $response->assertRedirectContains('https://idp.test/auth');
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame('lms', $q['client_id']);

        return $q['state'];
    }

    public function test_it_is_off_by_default_and_the_password_form_stays(): void
    {
        $this->get(route('sso.redirect'))->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee(route('sso.redirect'));

        $this->enable();
        $this->get(route('login'))->assertOk()->assertSee(route('sso.redirect'))->assertSee('name="password"', false);
    }

    public function test_a_known_active_user_is_signed_in_and_linked_to_the_identity(): void
    {
        $this->enable();
        $user = User::factory()->create(['email' => 'rina@example.com']);
        $this->claims = ['sub' => 'kc-77', 'email' => 'Rina@Example.com', 'email_verified' => true, 'name' => 'Rina'];

        $state = $this->begin();
        $this->get(route('sso.callback', ['code' => 'abc', 'state' => $state]))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('kc-77', $user->fresh()->getAttribute('external_ref'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/token') && $r['code_verifier'] !== '' && $r['code'] === 'abc');
    }

    public function test_wrong_state_unverified_email_unknown_and_blocked_users_are_refused(): void
    {
        $this->enable();
        User::factory()->create(['email' => 'blocked@example.com', 'active_status' => User::STATUS_BLOCKED]);

        $this->begin();
        $this->get(route('sso.callback', ['code' => 'abc', 'state' => 'forged']))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->get(route('sso.callback', ['code' => 'abc', 'state' => 'x']))->assertRedirect(route('login'));   // flow already consumed

        foreach ([['email' => 'blocked@example.com', 'email_verified' => true], ['email' => 'nobody@example.com', 'email_verified' => true], ['email' => 'unverified@example.com', 'email_verified' => false]] as $claims) {
            User::where('email', 'unverified@example.com')->exists() || User::factory()->create(['email' => 'unverified@example.com']);
            $this->claims = $claims + ['sub' => 'x'];
            $state = $this->begin();
            $this->get(route('sso.callback', ['code' => 'abc', 'state' => $state]))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_auto_create_only_for_allowed_domains(): void
    {
        $this->enable(['sso.auto_create' => true, 'lms.registration_domains' => ['summit.test']]);
        $this->claims = ['sub' => 'n1', 'email' => 'new.hire@summit.test', 'email_verified' => true, 'name' => 'New Hire'];

        $this->get(route('sso.callback', ['code' => 'abc', 'state' => $this->begin()]))->assertRedirect(route('home'));
        $created = User::where('email', 'new.hire@summit.test')->firstOrFail();
        $this->assertSame('student', $created->user_type);
        $this->assertAuthenticatedAs($created);

        auth()->logout();
        $this->claims = ['sub' => 'n2', 'email' => 'someone@elsewhere.test', 'email_verified' => true];
        $this->get(route('sso.callback', ['code' => 'abc', 'state' => $this->begin()]))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'someone@elsewhere.test']);
    }

    public function test_an_unreachable_provider_falls_back_to_the_login_page(): void
    {
        Cache::flush();
        config(['sso.enabled' => true, 'sso.issuer' => 'https://down.test/realms/x']);
        Http::fake(['down.test/*' => Http::response('', 503)]);

        $this->get(route('sso.redirect'))->assertRedirect(route('login'))->assertSessionHas('error');
    }
}

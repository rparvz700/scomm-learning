<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('home'));   // the old dashboard page is retired
    }

    public function test_login_page_renders_without_external_resources(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $this->assertStringNotContainsString('colorlib.com', $response->getContent());
        $this->assertStringNotContainsString('googletagmanager', $response->getContent());
    }

    public function test_user_can_log_in_with_email_and_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('user_access_logs', ['email' => $user->email]);
    }

    public function test_admin_lands_on_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-pass']);

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('manage', 'admin'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_blocked_users_cannot_log_in(): void
    {
        $user = User::factory()->blocked()->create(['password' => 'secret-pass']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_session_of_a_user_blocked_afterwards_is_ended(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->forceFill(['active_status' => User::STATUS_BLOCKED])->save();

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        foreach (range(1, 5) as $ignored) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        // Even the right password is refused while the limit is active.
        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_with_a_temporary_password_must_change_it_first(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'temp-pass']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'temp-pass'])
            ->assertRedirect(route('profile_reset_password'));

        $this->get(route('courses'))->assertRedirect(route('profile_reset_password'));
        $this->get(route('profile_reset_password'))->assertOk();

        $this->post(route('profile_reset_password_post'), [
            'old_password' => 'temp-pass',
            'new_password' => 'a-better-pass',
            'new_password_confirmation' => 'a-better-pass',
        ])->assertRedirect(route('home'));

        $this->assertTrue(Hash::check('a-better-pass', $user->fresh()->password));
        $this->get(route('courses'))->assertOk();
    }

    public function test_logout_requires_post_and_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout')->assertNotFound(); // logging out is POST only, a GET must not log anybody out
        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_registration_is_disabled_by_default(): void
    {
        $this->get(route('register'))->assertNotFound();
        $this->post(route('register'), [])->assertNotFound();
    }

    public function test_registration_when_enabled_creates_students_only_for_allowed_domains(): void
    {
        config(['lms.allow_registration' => true, 'lms.registration_domains' => ['example.com']]);

        $payload = ['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'];

        // A hostile client trying to pick its own role gets a student anyway.
        $this->post(route('register'), $payload + ['user_type' => 'admin'])->assertRedirect(route('home'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_STUDENT, $user->user_type);
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->post(route('register'), ['email' => 'out@elsewhere.org'] + $payload)->assertSessionHasErrors('email');
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPassword::class);

        // Unknown addresses get the same answer (no account enumeration) and no mail.
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('success');
        Notification::assertSentTimes(ResetPassword::class, 1);

        $token = Password::createToken($user);
        $this->get(route('password.reset', $token).'?email='.urlencode($user->email))->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));

        // The token is single use.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'another-pass-1',
            'password_confirmation' => 'another-pass-1',
        ])->assertSessionHasErrors('email');
    }
}

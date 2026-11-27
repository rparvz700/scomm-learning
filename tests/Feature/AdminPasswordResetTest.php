<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Access::seed();
        User::factory()->create();   // the first account is the locked one; the admin under test is another

        return User::factory()->create(['user_type' => 'admin']);
    }

    public function test_an_admin_can_generate_a_temporary_password_that_works_once_and_must_be_changed(): void
    {
        $admin = $this->admin();
        $person = User::factory()->create(['email' => 'stuck@example.com', 'active_status' => 1, 'first_login_success' => true]);

        $response = $this->actingAs($admin)->post(route('people.password', $person), ['mode' => 'generate', 'must_change' => 1])->assertRedirect(route('people.edit', $person))->assertSessionHas('success');
        $temp = session('temp_password');

        $this->assertNotEmpty($temp);
        $this->assertGreaterThanOrEqual(12, strlen($temp));
        $this->assertTrue(Hash::check($temp, $person->fresh()->getAuthPassword()));
        $this->assertTrue($person->fresh()->mustChangePassword());
        $this->actingAs($admin)->get(route('people.edit', $person))->assertSee($temp);   // shown on the next page

        auth()->logout();
        $this->post(route('login'), ['email' => 'stuck@example.com', 'password' => $temp])->assertRedirect(route('profile_reset_password'));
        $this->assertAuthenticatedAs($person);
    }

    public function test_an_admin_can_type_the_password_and_skip_the_forced_change(): void
    {
        $admin = $this->admin();
        $person = User::factory()->create(['first_login_success' => false]);

        $this->actingAs($admin)->post(route('people.password', $person), ['mode' => 'set', 'password' => 'a-new-pass-1'])->assertSessionHas('success')->assertSessionMissing('temp_password');

        $this->assertTrue(Hash::check('a-new-pass-1', $person->fresh()->getAuthPassword()));
        $this->assertFalse($person->fresh()->mustChangePassword());   // the box was not ticked
    }

    public function test_a_short_password_is_refused_and_your_own_is_changed_on_your_profile(): void
    {
        $admin = $this->admin();
        $person = User::factory()->create();
        $before = $person->getAuthPassword();

        $this->actingAs($admin)->post(route('people.password', $person), ['mode' => 'set', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->assertSame($before, $person->fresh()->getAuthPassword());

        $this->actingAs($admin)->post(route('people.password', $admin), ['mode' => 'generate'])->assertSessionHas('error');
        $this->actingAs($admin)->get(route('people.edit', $admin))->assertOk()->assertSee('use your profile');
    }

    public function test_only_admins_can_reset_a_password(): void
    {
        Access::seed();
        $person = User::factory()->create();
        $before = $person->getAuthPassword();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);

        $this->actingAs(User::factory()->create())->post(route('people.password', $person), ['mode' => 'generate'])->assertRedirect();
        $this->actingAs($lnd->fresh())->post(route('people.password', $person), ['mode' => 'generate'])->assertRedirect();
        $this->assertSame($before, $person->fresh()->getAuthPassword());
    }
}

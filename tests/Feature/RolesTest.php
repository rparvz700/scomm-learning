<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_role_follows_user_type(): void
    {
        $user = User::factory()->create();
        $this->assertTrue($user->hasRole(Access::LEARNER));

        $user->forceFill(['user_type' => User::ROLE_INSTRUCTOR])->save();
        $user->refresh();
        $this->assertTrue($user->hasRole(Access::INSTRUCTOR));
        $this->assertFalse($user->hasRole(Access::LEARNER));
    }

    public function test_extra_roles_survive_base_role_changes_and_carry_permissions(): void
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        $user->forceFill(['user_type' => User::ROLE_INSTRUCTOR])->save();

        $this->assertTrue($user->fresh()->hasRole(Access::LND_ADMIN));
        $this->assertTrue($user->fresh()->can('courses.approve'));
        $this->assertFalse($user->fresh()->can('users.manage'));
    }

    public function test_admins_hold_every_portal_permission(): void
    {
        Access::seed();
        $admin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('courses.approve'));
        $this->assertTrue(Gate::forUser($admin)->allows('audit.view'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('courses.approve'));
    }

    public function test_admin_gives_several_roles_to_one_person_and_takes_them_back(): void
    {
        Access::seed();
        $admin = User::factory()->admin()->create();   // id 1 is the protected first account
        $person = User::factory()->create();
        $form = ['active_status' => 1];

        $this->actingAs($admin)->post(route('people.update', $person), $form + ['roles' => ['instructor', 'lnd_admin', 'manager']])->assertSessionHasNoErrors();
        $person = $person->fresh();
        $this->assertEqualsCanonicalizing(['instructor', 'lnd_admin', 'manager'], Access::held($person));
        $this->assertTrue($person->hasRole(Access::LND_ADMIN) && $person->hasRole(Access::MANAGER) && $person->isInstructor());

        // an administrator also counts as instructor; the others stay
        $this->post(route('people.update', $person), $form + ['roles' => ['administrator', 'manager']]);
        $person = $person->fresh();
        $this->assertTrue($person->isAdmin());
        $this->assertEqualsCanonicalizing(['administrator', 'instructor', 'manager'], Access::held($person));
        $this->assertFalse($person->hasRole(Access::LND_ADMIN));

        // none ticked: back to learner
        $this->post(route('people.update', $person), $form);
        $this->assertSame([], Access::held($person->fresh()));
        $this->assertSame(User::ROLE_STUDENT, $person->fresh()->user_type);

        $this->post(route('people.update', $person), $form + ['roles' => ['superuser']])->assertSessionHasErrors('roles.*');
    }

    public function test_the_person_page_is_for_admins_and_protects_the_first_and_own_account(): void
    {
        Access::seed();
        $admin = User::factory()->admin()->create();
        $person = User::factory()->create(['name' => 'Pat Person']);

        $this->actingAs($admin)->get(route('people.edit', $person))->assertOk()->assertSee('Pat Person')->assertSee('Team manager')->assertSee('L&amp;D admin', false);
        $this->get(route('people'))->assertOk()->assertSee(route('people.edit', $person), false);

        // your own account cannot lose administrator or be blocked
        $this->post(route('people.update', $admin), ['active_status' => 2, 'roles' => []]);
        $admin = $admin->fresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame(1, (int) $admin->active_status);

        // others cannot open it
        $this->actingAs($person)->get(route('people.edit', $admin))->assertRedirect(route('home'));
    }

    public function test_people_can_be_filtered_by_any_of_their_roles(): void
    {
        Access::seed();
        $lnd = User::factory()->create(['name' => 'Lena Lnd']);
        $lnd->assignRole(Access::LND_ADMIN);
        $plain = User::factory()->create(['name' => 'Pia Plain']);

        $this->actingAs(User::factory()->admin()->create())->get(route('people', ['role' => 'lnd_admin']))->assertSee('Lena Lnd')->assertDontSee('Pia Plain');
        $this->get(route('people', ['role' => 'learner']))->assertSee('Pia Plain')->assertDontSee('Lena Lnd');
    }

    public function test_admin_edits_what_a_role_may_do_and_seeding_keeps_the_change(): void
    {
        Access::seed();
        $admin = User::factory()->admin()->create();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);

        $this->actingAs($admin)->get(route('roles.index'))->assertOk()->assertSee('Approve enrolment requests')->assertSee('Learner')->assertSee('Team manager');
        $this->assertTrue($lnd->fresh()->can('content.manage'));

        // take portal content away from L&D, keep the rest
        $this->post(route('roles.update', Access::LND_ADMIN), ['permissions' => ['courses.approve', 'assignments.manage']])->assertSessionHasNoErrors();
        $this->assertFalse($lnd->fresh()->can('content.manage'));
        $this->assertTrue($lnd->fresh()->can('assignments.manage'));
        $this->actingAs($lnd)->get(route('posts'))->assertForbidden();

        // running the seeder again (every deploy) must not undo it
        Access::seed();
        $this->assertFalse($lnd->fresh()->can('content.manage'));

        // reset puts the defaults back
        $this->actingAs($admin)->post(route('roles.reset', Access::LND_ADMIN));
        $this->assertTrue($lnd->fresh()->can('content.manage'));
    }

    public function test_only_editable_roles_with_known_permissions_can_be_changed_and_only_by_admins(): void
    {
        Access::seed();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('roles.update', Access::ADMIN), ['permissions' => []])->assertNotFound();
        $this->post(route('roles.update', Access::LEARNER), ['permissions' => ['courses.create']])->assertNotFound();
        $this->post(route('roles.update', Access::MANAGER), ['permissions' => ['users.manage']])->assertSessionHasErrors('permissions.*');

        $this->actingAs(User::factory()->create())->get(route('roles.index'))->assertRedirect(route('home'));
    }
}

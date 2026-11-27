<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_organisation_screen(): void
    {
        $this->actingAs(User::factory()->create())->get(route('org.index'))->assertRedirect();
        $this->actingAs(User::factory()->admin()->create())->get(route('org.index'))->assertOk()->assertSee(__('ui.org.title'));
    }

    public function test_admin_builds_the_structure_and_places_a_person(): void
    {
        $admin = User::factory()->admin()->create();
        $boss = User::factory()->create(['email' => 'boss@example.com']);
        $person = User::factory()->create(['email' => 'person@example.com']);

        $this->actingAs($admin)->post(route('org.companies.store'), ['slug' => 'acme', 'name' => 'Acme'])->assertSessionHasNoErrors();
        $company = Company::where('slug', 'acme')->firstOrFail();
        $this->post(route('org.departments.store'), ['company_id' => $company->id, 'name' => 'Network'])->assertSessionHasNoErrors();
        $this->post(route('org.designations.store'), ['name' => 'Engineer'])->assertSessionHasNoErrors();

        $this->post(route('org.assign'), [
            'email' => 'person@example.com',
            'company_name' => 'acme',
            'department_id' => Department::first()->id,
            'designation_id' => Designation::first()->id,
            'manager_email' => 'boss@example.com',
            'joined_at' => '2024-03-01',
        ])->assertSessionHasNoErrors();

        $person->refresh();
        $this->assertSame('Network', $person->department->name);
        $this->assertSame('Engineer', $person->designation->name);
        $this->assertSame($boss->id, $person->manager->id);
        $this->assertSame('Acme', $person->company->name);
        $this->assertTrue($boss->reports->contains($person));
    }

    public function test_a_person_cannot_be_their_own_manager_and_codes_are_unique(): void
    {
        $this->actingAs($admin = User::factory()->admin()->create());
        $this->post(route('org.assign'), ['email' => $admin->email, 'manager_email' => $admin->email])->assertSessionHasErrors('manager_email');

        Company::create(['slug' => 'dup', 'name' => 'Dup']);
        $this->post(route('org.companies.store'), ['slug' => 'dup', 'name' => 'Again'])->assertSessionHasErrors('slug');
    }

    public function test_deleting_a_department_unassigns_its_people(): void
    {
        $dept = Department::create(['name' => 'Sales']);
        $user = User::factory()->create(['department_id' => $dept->id]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('org.departments.destroy', $dept))->assertRedirect();

        $this->assertNull($user->fresh()->department_id);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeopleAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_filters_the_people_list_and_exports_csv_safely(): void
    {
        $dept = Department::create(['name' => 'Sales']);
        User::factory()->create(['name' => 'Rina Sales', 'email' => 'rina@example.com', 'department_id' => $dept->id, 'company_name' => 'scomm']);
        User::factory()->create(['name' => '=HYPERLINK("x")', 'email' => 'evil@example.com', 'company_name' => 'stl']);
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->create())->get(route('people'))->assertRedirect();

        $this->actingAs($admin)->get(route('people', ['department' => $dept->id]))->assertOk()->assertSee('Rina Sales')->assertDontSee('evil@example.com');
        $this->get(route('people', ['q' => 'evil', 'company' => 'stl']))->assertOk()->assertSee('evil@example.com')->assertDontSee('rina@example.com');
        $this->get(route('people', ['role' => 'hacker']))->assertSessionHasErrors('role');

        $csv = $this->get(route('people', ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
        $this->assertStringContainsString('employee_id,name,email', $csv);
    }
}

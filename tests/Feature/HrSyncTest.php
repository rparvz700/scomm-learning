<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Services\HrSync;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HrSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.hr' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'hr.company_map' => ['Summit Communications Limited' => 'scomm']]);
        DB::purge('hr');
        Schema::connection('hr')->create('employees', function (Blueprint $t) {
            foreach (['employee_id', 'name', 'email', 'company', 'department', 'designation', 'manager_employee_id', 'joined_at', 'status'] as $c) {
                $t->string($c)->nullable();
            }
        });
    }

    private function hr(array $row): void
    {
        DB::connection('hr')->table('employees')->insert($row + ['status' => 'active']);
    }

    public function test_it_updates_people_builds_the_organisation_links_managers_and_blocks_leavers(): void
    {
        $boss = User::factory()->create(['email' => 'boss@example.com']);
        $rina = User::factory()->create(['email' => 'rina@example.com', 'emp_id' => null]);
        $gone = User::factory()->create(['email' => 'gone@example.com']);
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->hr(['employee_id' => 'E1', 'name' => 'Boss', 'email' => 'boss@example.com', 'company' => 'Summit Communications Limited', 'department' => 'Network', 'designation' => 'Director', 'joined_at' => '2015-02-01']);
        $this->hr(['employee_id' => 'E2', 'name' => 'Rina', 'email' => 'RINA@example.com', 'company' => 'Summit Communications Limited', 'department' => 'Network', 'designation' => 'Engineer', 'manager_employee_id' => 'E1', 'joined_at' => '2022-06-15']);
        $this->hr(['employee_id' => 'E3', 'email' => 'gone@example.com', 'company' => 'Summit Communications Limited', 'status' => 'Resigned']);
        $this->hr(['employee_id' => 'E4', 'email' => 'admin@example.com', 'status' => 'terminated']);
        $this->hr(['employee_id' => 'E9', 'email' => 'stranger@example.com']);

        $report = app(HrSync::class)->run();

        $this->assertTrue($report['ok'], (string) $report['error']);
        $this->assertContains('stranger@example.com', $report['unmatched']);
        $rina->refresh();
        $this->assertSame('E2', $rina->emp_id);
        $this->assertSame('E2', $rina->getAttribute('external_ref'));
        $this->assertSame('scomm', $rina->company_name);
        $this->assertSame('Network', $rina->department->name);
        $this->assertSame('Engineer', $rina->designation->name);
        $this->assertSame('2022-06-15', $rina->joined_at->toDateString());
        $this->assertSame($boss->id, $rina->manager->id);
        $this->assertSame(1, Department::where('name', 'Network')->count());   // not duplicated for the second person
        $this->assertSame(User::STATUS_BLOCKED, $gone->fresh()->active_status);
        $this->assertNotSame(User::STATUS_BLOCKED, $admin->fresh()->active_status);   // admins are never blocked by HR
        $this->assertSame(1, $report['counts']['blocked']);

        $again = app(HrSync::class)->run();
        $this->assertSame(0, $again['counts']['blocked']);
        $this->assertSame(1, Department::where('name', 'Network')->count());
    }

    public function test_a_dry_run_reports_but_saves_nothing_and_a_broken_connection_is_reported(): void
    {
        User::factory()->create(['email' => 'rina@example.com']);
        $this->hr(['employee_id' => 'E2', 'email' => 'rina@example.com', 'company' => 'New Co', 'department' => 'Sales']);

        $report = app(HrSync::class)->run(true);

        $this->assertTrue($report['ok']);
        $this->assertSame(1, $report['counts']['companies']);
        $this->assertDatabaseMissing('departments', ['name' => 'Sales']);
        $this->assertNull(Company::where('slug', 'new-co')->first());

        config(['hr.table' => 'missing_table']);
        $broken = app(HrSync::class)->run();
        $this->assertFalse($broken['ok']);
        $this->assertNotEmpty($broken['error']);
    }

    public function test_missing_people_are_only_created_when_allowed(): void
    {
        $this->hr(['employee_id' => 'E7', 'name' => 'New Joiner', 'email' => 'new@example.com', 'company' => 'Summit Communications Limited']);

        app(HrSync::class)->run();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);

        config(['hr.create_missing' => true]);
        $report = app(HrSync::class)->run();
        $this->assertSame(1, $report['counts']['created']);
        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('student', $user->user_type);
        $this->assertTrue($user->mustChangePassword());

        $this->artisan('hr:sync', ['--dry-run' => true])->assertSuccessful();
    }
}

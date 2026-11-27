<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\LearningItem;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\ComplianceReport;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplianceTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user;
    }

    public function test_only_lnd_and_admins_can_assign(): void
    {
        $this->actingAs(User::factory()->create())->get(route('learning.assignments'))->assertForbidden();
        $this->actingAs($this->lnd())->get(route('learning.assignments'))->assertOk()->assertSee(__('ui.learning.assignments_title'));
        $this->actingAs(User::factory()->admin()->create())->get(route('learning.assignments'))->assertOk();
    }

    public function test_assign_a_department_and_a_csv_list(): void
    {
        $course = Course::factory()->create(['status' => 1]);
        $item = LearningItem::forCourse($course);
        $dept = Department::create(['name' => 'Sales']);
        $in = User::factory()->create(['department_id' => $dept->id]);
        $a = User::factory()->create(['email' => 'a@example.com']);

        $this->actingAs($this->lnd());
        $this->post(route('learning.assignments.store'), ['learning_item_id' => $item->id, 'target_type' => 'department', 'target_id' => (string) $dept->id, 'due_at' => now()->addWeek()->toDateString(), 'reminder_days' => '7,1'])->assertSessionHasNoErrors();
        $this->assertNotNull($in->isEnrolled($course->id));

        $this->post(route('learning.assignments.import'), ['learning_item_id' => $item->id, 'emails' => "a@example.com\nnobody@example.com, junk"])->assertSessionHas('error');
        $this->assertNotNull($a->isEnrolled($course->id));

        $this->post(route('learning.assignments.store'), ['learning_item_id' => $item->id, 'target_type' => 'user', 'target_id' => 'missing@example.com'])->assertSessionHasErrors('target_id');
        $this->post(route('learning.assignments.store'), ['learning_item_id' => $item->id, 'target_type' => 'department', 'target_id' => '9999'])->assertSessionHasErrors('target_id');
        $this->post(route('learning.assignments.store'), ['learning_item_id' => $item->id, 'target_type' => 'user', 'target_id' => 'a@example.com', 'due_at' => '2001-01-01'])->assertSessionHasErrors('due_at');
    }

    public function test_compliance_counts_and_csv_export(): void
    {
        $course = Course::factory()->create(['status' => 1, 'title' => 'Code of Conduct']);
        $item = LearningItem::forCourse($course);
        $service = app(AssignmentService::class);
        $done = User::factory()->create(['name' => '=cmd|calc']);
        $late = User::factory()->create();
        $ok = User::factory()->create();
        $service->assign($item, 'user', (string) $done->id, now()->addDays(5));
        $service->assign($item, 'user', (string) $late->id, now()->subDay());
        $service->assign($item, 'user', (string) $ok->id, now()->addDays(5));
        $done->complete_course($course->id);

        $this->actingAs($this->lnd());
        $row = app(ComplianceReport::class)->summary()->first();
        $this->assertSame([3, 1, 1, 33], [$row['assigned'], $row['completed'], $row['overdue'], $row['percent']]);

        $this->get(route('learning.compliance'))->assertOk()->assertSee('Code of Conduct');
        $csv = $this->get(route('learning.compliance', ['item' => $item->id, 'format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);   // formula injection neutralised
        $this->assertStringContainsString('employee_id,name,email', $csv);
    }

    public function test_managers_see_only_their_own_team(): void
    {
        Access::seed();
        $manager = User::factory()->create();
        $manager->assignRole(Access::MANAGER);
        $mine = User::factory()->create(['manager_id' => $manager->id, 'name' => 'Team Member']);
        $other = User::factory()->create(['name' => 'Stranger Danger']);
        $item = LearningItem::forCourse(Course::factory()->create(['status' => 1, 'title' => 'Induction']));
        $service = app(AssignmentService::class);
        $service->assign($item, 'user', (string) $mine->id);
        $service->assign($item, 'user', (string) $other->id);

        $this->actingAs($manager)->get(route('learning.team'))->assertOk()->assertSee('Team Member')->assertDontSee('Stranger Danger');
        $this->get(route('learning.assignments'))->assertForbidden();

        $summary = app(ComplianceReport::class)->summary(app(ComplianceReport::class)->scopeFor($manager));
        $this->assertSame(1, $summary->first()['assigned']);
    }
}

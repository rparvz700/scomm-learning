<?php

namespace Tests\Feature;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnrollmentApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
    }

    private function pending(): array
    {
        $course = Course::factory()->requiresApproval()->create();
        $student = User::factory()->create();
        $this->actingAs($student)->post(route('course_enroll'), ['course_id' => $course->id]);
        auth()->logout();

        return [$course, $student, Enroll::where('user_id', $student->id)->firstOrFail()];
    }

    private function lnd(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    public function test_lnd_sees_and_approves_pending_requests_for_any_course(): void
    {
        Mail::fake();
        [, $student, $enroll] = $this->pending();
        $lnd = $this->lnd();

        $this->actingAs($lnd)->get(route('enrollment_requests'))->assertOk()->assertSee($student->email);

        $this->actingAs($lnd)->post(route('enrollment_decide', $enroll->id), ['decision' => 'approve'])->assertRedirect();

        $this->assertSame('success', $enroll->fresh()->status);
        Mail::assertQueued(EnrollmentDecision::class, fn ($m) => $m->approved && $m->hasTo($student->email));
    }

    public function test_rejecting_removes_the_request(): void
    {
        Mail::fake();
        [, , $enroll] = $this->pending();

        $this->actingAs($this->lnd())->post(route('enrollment_decide', $enroll->id), ['decision' => 'reject'])->assertRedirect();

        $this->assertDatabaseMissing('enrolls', ['id' => $enroll->id]);
        Mail::assertQueued(EnrollmentDecision::class, fn ($m) => ! $m->approved);
    }

    public function test_instructors_and_learners_cannot_decide_or_see_requests(): void
    {
        [$course, , $enroll] = $this->pending();

        foreach ([$course->author, User::factory()->instructor()->create(), User::factory()->create()] as $person) {
            $this->actingAs($person)->get(route('enrollment_requests'))->assertForbidden();
            $this->actingAs($person)->post(route('enrollment_decide', $enroll->id), ['decision' => 'approve'])->assertForbidden();
        }
        $this->assertSame('pending', $enroll->fresh()->status);
    }
}

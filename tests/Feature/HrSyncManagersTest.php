<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HrSyncManagersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_previews_then_links_people_to_their_supervisor(): void
    {
        config(['hr.api.url' => 'http://hr.test/api', 'hr.api.token' => 'secret']);
        $boss = User::factory()->create(['email' => 'Boss@example.com']);
        $a = User::factory()->create(['email' => 'a@example.com']);
        $b = User::factory()->create(['email' => 'b@example.com']);
        Http::fake(['hr.test/*' => Http::response(['data' => [
            ['employee' => ['email' => 'a@example.com', 'supervisor_email' => 'boss@example.com']],
            ['employee' => ['email' => 'b@example.com', 'supervisor_email' => 'nobody@example.com']],
            ['employee' => ['email' => 'ghost@example.com', 'supervisor_email' => 'boss@example.com']],
            ['employee' => ['email' => 'boss@example.com', 'supervisor_email' => '']],
        ]])]);

        $this->artisan('hr:sync-managers')->assertSuccessful();
        $this->assertNull($a->fresh()->manager_id);   // preview saves nothing

        $this->artisan('hr:sync-managers', ['--apply' => true])->assertSuccessful();
        $this->assertSame($boss->id, $a->fresh()->manager_id);
        $this->assertNull($b->fresh()->manager_id);   // the supervisor has no portal account
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_it_needs_the_settings(): void
    {
        config(['hr.api.url' => null, 'hr.api.token' => null]);
        $this->artisan('hr:sync-managers')->assertFailed();
    }
}

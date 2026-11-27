<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
    }

    public function test_every_page_carries_the_loader_and_its_screen_reader_label(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()->assertSee('id="page-loader"', false)->assertSee('data-label="Loading page"', false);
    }

    public function test_guest_pages_have_the_loader_too(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('id="page-loader"', false);
    }

    public function test_the_profile_switch_turns_animations_off_for_that_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))->assertDontSee('data-motion="off"', false);

        $this->actingAs($user)->post(route('profile_settings'), ['name' => $user->name, 'reduce_motion' => 1])->assertRedirect();
        $this->actingAs($user->fresh())->get(route('home'))->assertSee('data-motion="off"', false);

        $this->actingAs($user->fresh())->post(route('profile_settings'), ['name' => $user->name])->assertRedirect();
        $this->actingAs($user->fresh())->get(route('home'))->assertDontSee('data-motion="off"', false);
    }

    public function test_dialogs_share_the_blurred_backdrop(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('home'))->getContent();
        $this->assertStringContainsString('dialog-backdrop', $html);
        $this->assertStringNotContainsString('bg-navy-950/70', $html);
    }
}

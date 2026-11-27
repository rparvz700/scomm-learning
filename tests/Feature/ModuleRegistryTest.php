<?php

namespace Tests\Feature;

use App\Contracts\LearningModule;
use App\Models\User;
use App\Modules\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function surveys(): LearningModule
    {
        return new class implements LearningModule
        {
            public function key(): string
            {
                return 'surveys';
            }

            public function name(): string
            {
                return 'Surveys';
            }

            public function navigation(User $user): array
            {
                return [['label' => 'My surveys', 'href' => '/surveys', 'active' => false]];
            }

            public function manageItems(User $user): array
            {
                return [];
            }

            public function itemTypes(): array
            {
                return ['assessment'];
            }
        };
    }

    public function test_courses_is_built_in_and_a_new_module_adds_itself_to_the_shell(): void
    {
        $registry = app(ModuleRegistry::class);
        $this->assertNotNull($registry->get('courses'));
        $this->assertSame('courses', $registry->forItemType('path')->key());
        $this->assertNull($registry->forItemType('assessment'));

        $registry->register($this->surveys());
        $this->assertSame('surveys', $registry->forItemType('assessment')->key());

        $user = User::factory()->create();
        $this->assertContains('My surveys', array_column($registry->navigation($user), 'label'));
        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('My surveys')->assertSee('/surveys');
    }
}

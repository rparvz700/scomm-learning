<?php

namespace App\Modules;

use App\Contracts\LearningModule;
use App\Models\User;

/** The modules installed in this portal. Modules register themselves in their service provider: app(ModuleRegistry::class)->register(new SurveysModule). */
class ModuleRegistry
{
    /** @var array<string, LearningModule> */
    private array $modules = [];

    public function register(LearningModule $module): void
    {
        $this->modules[$module->key()] = $module;
    }

    /** @return array<string, LearningModule> */
    public function all(): array
    {
        return $this->modules;
    }

    public function get(string $key): ?LearningModule
    {
        return $this->modules[$key] ?? null;
    }

    /** Entries every installed module wants in the header for this user. @return list<array{label: string, href: string, active: bool, icon?: string|null}> */
    public function navigation(User $user): array
    {
        $entries = [];
        foreach ($this->modules as $module) {
            foreach ($module->navigation($user) as $entry) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /** Which module owns a learning item type. */
    public function forItemType(string $type): ?LearningModule
    {
        foreach ($this->modules as $module) {
            if (in_array($type, $module->itemTypes(), true)) {
                return $module;
            }
        }

        return null;
    }
}

<?php

namespace App\Contracts;

use App\Models\User;

/**
 * What a learning module (Courses, Surveys, Session attendance, ...) tells the portal shell. A module owns its tables, routes, policies,
 * language files and tests; it talks to the rest of the portal only through the Core: learning_items, learning_assignments,
 * learning_records, notifications and the LearningActivityCompleted event.
 */
interface LearningModule
{
    /** Short stable key, e.g. "courses" (also the value of learning_items.module). */
    public function key(): string;

    /** Translated display name. */
    public function name(): string;

    /**
     * Header navigation entries for this user: [['label' => string, 'href' => string, 'active' => bool, 'icon' => string|null], ...].
     * Return an empty list when the user may not use the module.
     *
     * @return list<array{label: string, href: string, active: bool, icon?: string|null}>
     */
    public function navigation(User $user): array;

    /**
     * Staff tools of this module for the Manage menu and its landing pages (see App\Support\Navigation): items with group (teach | lnd | admin), section,
     * label (translated), route, icon, gate, panel (order in the small panel or null) and badge (counter key or null). Return [] when there are none.
     *
     * @return list<array<string, mixed>>
     */
    public function manageItems(User $user): array;

    /** Learning item types this module writes to the registry (e.g. ["course", "path"]). @return list<string> */
    public function itemTypes(): array;
}

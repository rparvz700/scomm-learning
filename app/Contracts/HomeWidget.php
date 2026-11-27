<?php

namespace App\Contracts;

use App\Models\User;

/**
 * One section of the Home page. The view is themes.summit.home.<key>; it receives what data() returns as $d.
 * Return null when there is nothing worth showing: the section then simply does not appear.
 */
interface HomeWidget
{
    public function key(): string;

    /** @return array<string, mixed>|null */
    public function data(User $user): ?array;
}

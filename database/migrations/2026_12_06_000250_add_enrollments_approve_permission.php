<?php

use App\Support\Access;
use Illuminate\Database\Migrations\Migration;

/** Enrolment requests are approved by L&D: adds enrollments.approve to the L&D administrator role. */
return new class extends Migration
{
    public function up(): void
    {
        Access::seed();
    }

    public function down(): void
    {
        // Permissions are data; nothing to undo.
    }
};

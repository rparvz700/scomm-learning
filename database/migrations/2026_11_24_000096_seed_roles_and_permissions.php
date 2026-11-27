<?php

use App\Support\Access;
use Illuminate\Database\Migrations\Migration;

/** Creates the portal roles/permissions and gives every existing user the role that matches users.user_type. */
return new class extends Migration
{
    public function up(): void
    {
        Access::seed();
        Access::backfill();
    }

    public function down(): void
    {
        // Roles are data; dropping the permission tables (previous migration) removes them.
    }
};

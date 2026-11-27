<?php

use App\Support\Access;
use Illuminate\Database\Migrations\Migration;

/** L&D administrators manage the portal's content (news, pages, media, categories, course catalogue): adds content.manage to their role. */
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

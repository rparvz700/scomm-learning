<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LegacyPasswordTest extends TestCase
{
    use RefreshDatabase;

    /** A password hashed by the original app: bcrypt, but with the "$2a$" prefix and cost 8. */
    private function legacyHash(string $plain): string
    {
        return '$2a$'.substr(password_hash($plain, PASSWORD_BCRYPT, ['cost' => 8]), 4);
    }

    public function test_a_legacy_bcrypt_password_can_sign_in_and_is_upgraded(): void
    {
        $legacy = $this->legacyHash('secret-pass');
        $user = User::factory()->create(['email' => 'old@example.com', 'active_status' => 1]);
        DB::table('users')->where('id', $user->id)->update(['password' => $legacy]);   // straight into the table, as the imported data is

        $this->assertTrue(Hash::check('secret-pass', $legacy));
        $this->post(route('login'), ['email' => 'old@example.com', 'password' => 'secret-pass'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->assertStringStartsWith('$2y$', $user->fresh()->getAuthPassword());   // upgraded on login
        $this->assertTrue(Hash::check('secret-pass', $user->fresh()->getAuthPassword()));
    }

    public function test_a_wrong_password_is_refused_without_an_error_page(): void
    {
        $user = User::factory()->create(['email' => 'old2@example.com', 'active_status' => 1]);
        DB::table('users')->where('id', $user->id)->update(['password' => $this->legacyHash('right')]);

        $this->post(route('login'), ['email' => 'old2@example.com', 'password' => 'wrong'])->assertSessionHasErrors();
        $this->assertGuest();
    }
}

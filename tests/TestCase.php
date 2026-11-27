<?php

namespace Tests;

use App\Support\Options;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // site options are memoised in a static: never let one test's settings leak into the next
        Options::flush();
    }

    /**
     * Switching user inside one test keeps the previous user's password hash in the test session,
     * which AuthenticateSession would (correctly) treat as a hijacked session. Start clean instead.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->app->bound('session.store')) {
            $this->app['session.store']->forget('password_hash_web');
        }

        return parent::actingAs($user, $guard);
    }
}

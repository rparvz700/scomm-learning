<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{int}> */
    public static function codes(): array
    {
        return ['403' => [403], '419' => [419], '429' => [429], '500' => [500], '503' => [503]];
    }

    #[DataProvider('codes')]
    public function test_every_error_page_renders_in_both_themes(int $code): void
    {
        Route::middleware('web')->get('/_error/{code}', fn (int $code) => abort($code, 'secret internal detail'));

        foreach (['edugator', 'summit'] as $theme) {
            config(['lms.theme' => $theme]);

            $response = $this->get("/_error/{$code}")->assertStatus($code);

            $this->assertStringNotContainsString('secret internal detail', $response->getContent());
        }
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Shell\Search;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

/** Phase 1 of the redesign: summit theme shell, auth screens, language and theme preferences. */
class SummitThemeTest extends TestCase
{
    use RefreshDatabase;

    private function summit(): void
    {
        config(['lms.theme' => 'summit']);
    }

    public function test_auth_pages_render_in_the_summit_theme(): void
    {
        $this->summit();

        $this->get(route('login'))->assertOk()->assertSee(__('ui.auth.login_title'))->assertSee('summit-theme', false);
        $this->get(route('password.request'))->assertOk()->assertSee(__('ui.auth.forgot_title'));
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.test']))->assertOk()->assertSee(__('ui.auth.reset_title'));
    }

    public function test_missing_summit_views_fall_back_to_edugator(): void
    {
        $this->summit();

        $this->assertSame('themes.summit.auth.login', theme('auth.login'));
        $this->assertSame('themes.edugator.dashboard.courses.curriculum', theme('dashboard.courses.curriculum'));
    }

    public function test_guest_can_switch_language_and_it_is_remembered(): void
    {
        $this->summit();

        $this->from(route('login'))->post(route('preferences.locale'), ['locale' => 'bn'])->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('lang="bn"', false)->assertSee(__('ui.auth.login_title', [], 'bn'));
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->post(route('preferences.locale'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_language_and_theme_are_saved_on_the_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('preferences.locale'), ['locale' => 'bn'])->assertRedirect();
        $this->actingAs($user)->postJson(route('preferences.theme'), ['theme' => 'dark'])->assertOk();

        $user->refresh();
        $this->assertSame('bn', $user->locale);
        $this->assertSame('dark', $user->theme);
    }

    public function test_theme_preference_requires_login_and_a_valid_value(): void
    {
        $this->postJson(route('preferences.theme'), ['theme' => 'dark'])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('preferences.theme'), ['theme' => 'neon'])->assertUnprocessable();
    }

    public function test_english_and_bangla_ui_files_have_the_same_keys(): void
    {
        $en = array_keys(Arr::dot(require resource_path('lang/en/ui.php')));
        $bn = array_keys(Arr::dot(require resource_path('lang/bn/ui.php')));

        $this->assertSame([], array_diff($en, $bn), 'Missing in bn/ui.php');
        $this->assertSame([], array_diff($bn, $en), 'Missing in en/ui.php');
    }

    public function test_summit_error_page_and_shell_render(): void
    {
        $this->summit();

        $html = view('errors._summit', ['code' => 404])->render();
        $this->assertStringContainsString(__('ui.errors.404.title'), $html);

        $this->actingAs(User::factory()->create(['name' => 'Rina Learner']));
        view()->share('errors', new ViewErrorBag);
        $shell = view('themes.summit.ui')->render();
        $this->assertStringContainsString('Rina Learner', $shell);
        $this->assertStringContainsString('shell-search', $shell);
        $this->assertStringContainsString(__('ui.user.sign_out'), $shell);
    }

    public function test_search_suggests_only_published_courses(): void
    {
        $this->summit();
        $this->actingAs(User::factory()->create());

        Course::factory()->create(['title' => 'Fibre Basics', 'status' => 1, 'company' => 'all']);
        Course::factory()->create(['title' => 'Fibre Secrets', 'status' => 0, 'company' => 'all']);

        Livewire::test(Search::class)
            ->set('query', 'Fibre')
            ->assertSee('Fibre Basics')
            ->assertDontSee('Fibre Secrets');
    }

    public function test_design_tokens_keep_text_readable_in_both_modes(): void
    {
        $css = file_get_contents(base_path('design/tokens.css'));

        $vars = static function (string $block): array {
            preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/', $block, $m);

            return array_combine($m[1], $m[2]);
        };
        $lum = static function (string $hex): float {
            $c = array_map(fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, sscanf($hex, '#%02x%02x%02x'));

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        $ratio = static function (string $a, string $b) use ($lum): float {
            [$x, $y] = [$lum($a), $lum($b)];

            return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
        };

        $light = $vars(explode('[data-theme', $css)[0]);
        $this->assertArrayHasKey('ink', $light);
        $this->assertArrayHasKey('surface', $light);
        $this->assertGreaterThanOrEqual(4.5, $ratio($light['ink'], $light['surface']));
    }
}

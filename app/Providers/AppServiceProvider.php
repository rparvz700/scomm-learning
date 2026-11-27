<?php

namespace App\Providers;

use App\Models\Course;
use App\Modules\CoursesModule;
use App\Modules\ModuleRegistry;
use App\Modules\TrainingModule;
use App\Policies\CoursePolicy;
use App\Services\Home\HomeWidgets;
use App\Services\Home\Widgets\CareerWidget;
use App\Services\Home\Widgets\LeaderboardWidget;
use App\Services\Home\Widgets\NewsWidget;
use App\Services\Home\Widgets\OpenSessionsWidget;
use App\Services\Home\Widgets\PulseWidget;
use App\Services\Home\Widgets\ReviewsWidget;
use App\Services\Home\Widgets\SessionsWidget;
use App\Services\Home\Widgets\SquizWidget;
use App\Services\Home\Widgets\TrendingWidget;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class, function () {
            $registry = new ModuleRegistry;
            $registry->register(new CoursesModule);
            $registry->register(new TrainingModule);

            return $registry;
        });
        $this->app->singleton(HomeWidgets::class, function () {
            $widgets = new HomeWidgets;
            foreach ([PulseWidget::class, LeaderboardWidget::class, SessionsWidget::class, TrendingWidget::class, ReviewsWidget::class, SquizWidget::class, NewsWidget::class, OpenSessionsWidget::class, CareerWidget::class] as $class) {
                $widgets->register(new $class);
            }

            return $widgets;
        });
    }

    public function boot(): void
    {
        // one switch for every e-mail the portal would send (mailables, notifications, password resets): returning false cancels the message
        Event::listen(MessageSending::class, function (MessageSending $event) {
            if (config('mail.enabled')) {
                return null;
            }
            Log::info('E-mail not sent because MAIL_ENABLED is off.', ['subject' => $event->message->getSubject()]);

            return false;
        });
        Schema::defaultStringLength(191);
        // The redesigned theme needs its built CSS/JS (npm run build). Without it, quietly keep the classic theme running.
        if (config('lms.theme') === 'summit' && ! vite_ready()) {
            Log::warning('LMS_THEME=summit but public/build is missing; using '.config('lms.fallback_theme').'. Run npm run build.');
            config(['lms.theme' => config('lms.fallback_theme')]);
        }

        if (config('lms.theme') === 'summit') {
            Paginator::defaultView('pagination.summit');
            Paginator::defaultSimpleView('pagination.summit');
        } else {
            Paginator::useBootstrap();
        }

        Gate::policy(Course::class, CoursePolicy::class);

        // Admins hold every portal permission (names with a dot, e.g. courses.approve); policies keep their own rules.
        Gate::before(fn ($user, string $ability) => str_contains($ability, '.') && $user->isAdmin() ? true : null);

        // The signed in user is available to every view as $auth_user (used by the theme templates).
        View::composer('*', fn (\Illuminate\View\View $view) => $view->with('auth_user', Auth::user()));
    }
}

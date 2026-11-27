<?php

namespace App\Services\Home;

use App\Contracts\HomeWidget;
use App\Models\User;
use Throwable;

/** The sections of the Home page. Core ones are registered by the service provider; a module adds its own the same way. */
class HomeWidgets
{
    /** @var array<string, HomeWidget> */
    private array $widgets = [];

    public function register(HomeWidget $widget): void
    {
        $this->widgets[$widget->key()] = $widget;
    }

    /**
     * The sections to draw for this person, in the configured order. A section that fails or has nothing to show is left out, so one
     * broken widget never breaks Home.
     *
     * @return list<array{key: string, data: array<string, mixed>}>
     */
    public function for(User $user): array
    {
        $order = array_merge((array) config('home.order', []), array_diff(array_keys($this->widgets), (array) config('home.order', [])));
        $out = [];
        foreach ($order as $key) {
            $widget = $this->widgets[$key] ?? null;
            if (! $widget) {
                continue;
            }
            try {
                $data = $widget->data($user);
            } catch (Throwable $e) {
                report($e);

                continue;
            }
            if ($data !== null) {
                $out[] = ['key' => $key, 'data' => $data];
            }
        }

        return $out;
    }
}

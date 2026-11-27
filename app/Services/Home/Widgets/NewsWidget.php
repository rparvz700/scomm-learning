<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;

/** The latest posts from L&D. */
class NewsWidget implements HomeWidget
{
    public function key(): string
    {
        return 'news';
    }

    public function data(User $user): ?array
    {
        $posts = Post::post()->publish()->latest('id')->limit((int) config('home.news_count', 3))->get();

        return $posts->isEmpty() ? null : ['posts' => $posts->map(fn (Post $p) => ['post' => $p, 'excerpt' => Str::limit(trim(strip_tags((string) $p->post_content)), 150)])->all()];
    }
}

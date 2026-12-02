<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\Post;
use App\Services\Home\HomeBanner;
use App\Services\Home\HomeScope;
use App\Services\Home\HomeWidgets;
use App\Services\LearnerFeed;
use App\Services\LearnerOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $title = __t('home_page_title');
        $new_courses = $featured_courses = $popular_courses = $posts = collect();

        // The classic home page needs these lists; the redesigned one builds its own personal feed below.
        if (config('lms.theme') !== 'summit') {
            $forUser = fn ($query) => $this->visibleToUserCompany($query);

            $new_courses = $forUser(Course::publish())->orderByDesc('created_at')->take(12)->get();
            $featured_courses = $forUser(Course::publish())->whereIsFeatured(1)->orderByDesc('featured_at')->take(6)->get();
            $popular_courses = $forUser(Course::publish())->whereIsPopular(1)->orderByDesc('popular_added_at')->take(8)->get();
            $posts = Post::post()->publish()->take(3)->get();
        }

        if (config('lms.theme') !== 'summit') {
            return view(theme('index'), compact('title', 'new_courses', 'featured_courses', 'popular_courses', 'posts'));
        }

        // The redesigned home page: a calm showcase of how learning is going (sections come from the HomeWidgets registry), plus one line about me
        $user = Auth::user();
        $overview = app(LearnerOverview::class)->for($user);
        $due = app(LearnerFeed::class)->due($user, 20)->filter(fn ($r) => $r->overdue || ($r->days_left !== null && $r->days_left <= 3))->count();
        $ribbon = ['streak' => $overview['achievements'] ? (int) $overview['streak']['current'] : 0, 'due' => $due];
        $widgets = app(HomeWidgets::class)->for($user);

        $slides = app(HomeBanner::class)->slides($user, $widgets, $ribbon);

        return view(theme('index'), compact('title', 'widgets', 'slides'));
    }

    /** Join or leave the Home leaderboard (a personal choice, off by default). */
    public function leaderboard(Request $request, bool $join): RedirectResponse
    {
        $user = Auth::user();
        abort_if($join && ($user->isAdmin() || $user->hasAnyRole(['lnd_admin', 'admin'])), 403);
        $user->forceFill(['show_on_leaderboard' => $join, 'show_achievements' => $join ? true : $user->show_achievements])->save();
        Cache::forget('home-board:'.HomeScope::key($user));

        return redirect()->route('home')->with('success', __($join ? 'ui.hm.board_joined' : 'ui.hm.board_left'));
    }

    public function courses(Request $r)
    {
        $request = $r->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'topic' => ['nullable', 'integer'],
            'level' => ['nullable', 'array'],
            'level.*' => ['integer'],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'video_duration' => ['nullable', 'in:0_2,3_5,6_10,11_20,21'],
            'sort' => ['nullable', 'in:most-reviewed,highest-rated,newest'],
            'perpage' => ['nullable', 'integer', 'between:1,100'],
            'mandatory' => ['nullable', 'boolean'],
        ]);

        $title = __t('courses');
        $categories = Category::parent()->with('sub_categories')->get();
        $topics = Category::whereCategoryId($r->category)->get();

        $courses = $this->visibleToUserCompany(Course::publish());

        if ($r->path() === 'featured-courses') {
            $title = __t('featured_courses');
            $courses->where('is_featured', 1);
        } elseif ($r->path() === 'popular-courses') {
            $title = __t('popular_courses');
            $courses->where('is_popular', 1);
        }

        $mandatory_ids = LearningItem::where('mandatory', true)->where('type', 'course')->pluck('source_id')->all();

        $courses
            ->when($r->boolean('mandatory'), fn ($q) => $q->whereIn('id', $mandatory_ids ?: [0]))
            ->when($r->q, fn ($q, $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($r->category, fn ($q, $id) => $q->where(fn ($w) => $w->where('second_category_id', $id)->orWhere('parent_category_id', $id)))
            ->when($r->topic, fn ($q, $id) => $q->where('category_id', $id))
            ->when($r->level && ! in_array(0, $r->level), fn ($q) => $q->whereIn('level', $r->level))
            ->when($r->rating, fn ($q, $rating) => $q->where('rating_value', '>=', $rating));

        // Video length buckets, in hours: [from, to) ; null = open ended.
        $buckets = ['0_2' => [null, 3], '3_5' => [3, 6], '6_10' => [6, 11], '11_20' => [11, 21], '21' => [21, null]];
        if ($bucket = $buckets[$request['video_duration'] ?? ''] ?? null) {
            [$from, $to] = $bucket;
            $courses->when($from !== null, fn ($q) => $q->where('total_video_time', '>=', $from * 3600))
                ->when($to !== null, fn ($q) => $q->where('total_video_time', '<', $to * 3600));
        }

        match ($r->sort) {
            'most-reviewed' => $courses->orderByDesc('rating_count'),
            'highest-rated' => $courses->orderByDesc('rating_value'),
            'newest' => $courses->orderByDesc('published_at'),
            default => match ($r->path()) {
                'featured-courses' => $courses->orderByDesc('featured_at'),
                'popular-courses' => $courses->orderByDesc('popular_added_at'),
                default => $courses->orderByDesc('created_at'),
            },
        };

        // the carousel view has no pages: it shows up to 30 matching courses in the same order
        $flowCourses = (clone $courses)->with(['author', 'category'])->limit(30)->get();
        $courses = $courses->paginate($r->perpage ?: 9)->withQueryString();

        return view(theme('courses'), compact('title', 'courses', 'flowCourses', 'categories', 'topics', 'mandatory_ids'));
    }

    /** Employees see courses for their own company plus those open to everyone. */
    private function visibleToUserCompany($query)
    {
        $company = Auth::user()?->company_name;

        return $query->whereIn('company', array_filter([$company, 'all']));
    }
}

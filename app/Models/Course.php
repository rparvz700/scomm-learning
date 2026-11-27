<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Course extends Model
{
    use HasFactory, HasUid;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'last_updated_at' => 'datetime',
            'est_completion_date' => 'datetime',
            'published_at' => 'datetime',
            'featured_at' => 'datetime',
            'popular_added_at' => 'datetime',
            'publish_at' => 'datetime',
            'unpublish_at' => 'datetime',
            'review_due_at' => 'datetime',
            'require_enroll' => 'boolean',
            'require_login' => 'boolean',
            'require_approval' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // keep the learning registry (learning_items) in step with the catalogue
        static::saved(fn (self $course) => LearningItem::forCourse($course));
        static::deleted(function (self $course) {
            $ids = LearningItem::where('type', LearningItem::TYPE_COURSE)->where('source_id', $course->id)->pluck('id');
            LearningRecord::whereIn('learning_item_id', $ids)->delete();
            LearningAssignment::whereIn('learning_item_id', $ids)->delete();
            LearningItem::whereIn('id', $ids)->delete();
        });
    }

    public function scopePublish($query)
    {
        return $query->where('status', 1)->with('media', 'author', 'category');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('added_at');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrolls')->where('status', 'success')->withPivot('enrolled_at');
    }

    /** Skill-area tags the career finder matches against. @return BelongsToMany<SkillArea, $this> */
    public function skillAreas(): BelongsToMany
    {
        return $this->belongsToMany(SkillArea::class, 'course_skill_areas', 'course_id', 'skill_area_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order', 'asc');
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Content::class)->whereItemType('lecture');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Content::class)->whereItemType('assignment');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Content::class)->whereItemType('quiz');
    }

    public function quiz_attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function assignment_submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function assignment_submissions_waiting(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class)->where('is_evaluated', '<', 1);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function contents_attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'belongs_course_id', 'id');
    }

    /**
     * Sync anytime With Contents
     */
    public function sync_everything()
    {
        // Fresh queries (not the cached relations) so counts are right right after an insert/delete.
        $this->total_video_time = (int) $this->lectures()->sum('video_time');
        $this->total_lectures = $this->lectures()->count();
        $this->total_assignments = $this->assignments()->count();
        $this->total_quiz = $this->quizzes()->count();
        $this->last_updated_at = Carbon::now();
        $this->save();
    }

    /**
     * Delete the course together with everything that belongs to it (curriculum, enrolments,
     * progress, reviews, discussions, quiz data, wishlist entries). Used by the admin bulk delete.
     */
    public function delete_and_sync()
    {
        DB::transaction(function () {
            $this->contents()->get()->each->deleteWithDependencies();

            $this->sections()->delete();
            DB::table('completes')->where('course_id', $this->id)->orWhere('completed_course_id', $this->id)->delete();
            DB::table('enrolls')->where('course_id', $this->id)->delete();
            DB::table('reviews')->where('course_id', $this->id)->delete();
            DB::table('wishlists')->where('course_id', $this->id)->delete();
            DB::table('discussions')->where('course_id', $this->id)->delete();
            DB::table('course_user')->where('course_id', $this->id)->delete();

            $this->delete();
        });

        return $this;
    }

    /**
     * Sections/lectures that are still locked for the signed in user by the drip settings:
     * ['sections' => [ids], 'contents' => [ids]].
     */
    public function getDripItemsAttribute()
    {
        $locked = ['sections' => [], 'contents' => []];

        if (! Auth::check()) {
            return $locked;
        }

        $enrolledAt = optional(Auth::user()->isEnrolled($this->id))->enrolled_at;
        $now = Carbon::now();

        $isLocked = function ($item) use ($enrolledAt, $now) {
            if ($item->unlock_date && Carbon::parse($item->unlock_date)->gt($now)) {
                return true;
            }
            if ($item->unlock_days > 0 && $enrolledAt) {
                return Carbon::parse($enrolledAt)->addDays($item->unlock_days)->gt($now);
            }

            return false;
        };

        $dripFilter = fn ($q) => $q->whereNotNull('unlock_date')->orWhere('unlock_days', '>', 0);

        foreach ($this->sections()->where($dripFilter)->get() as $section) {
            if ($isLocked($section)) {
                $locked['sections'][] = $section->id;
            }
        }
        foreach ($this->contents()->where($dripFilter)->get() as $content) {
            if ($isLocked($content)) {
                $locked['contents'][] = $content->id;
            }
        }

        return $locked;
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_id');
    }

    public function getUrlAttribute()
    {
        return route('course', $this->slug);
    }

    public function getThumbnailUrlAttribute()
    {
        return media_image_uri($this->media)->image_sm;
    }

    public function getIAmInstructorAttribute()
    {
        if (! Auth::check()) {
            return false;
        }
        $user_id = Auth::user()->id;

        return $this->instructors->contains($user_id);
    }

    public function getLevelAttribute($value)
    {
        return (int) $value;
    }

    /**
     * Progress (0-100) of a user in this course, computed from the completion rows of the lectures,
     * assignments and quizzes that exist right now. (The old value cached inside users.options went
     * stale when lessons were added or removed and could exceed 100.)
     */
    public function completed_percent($user = null): int
    {
        $user = $user instanceof User ? $user : User::find($user ?: Auth::id());

        if (! $user) {
            return 0;
        }

        $total = $this->contents()->count();

        if ($total === 0) {
            return 0;
        }

        $done = Complete::where('user_id', $user->id)
            ->whereIn('content_id', $this->contents()->select('id'))
            ->distinct()
            ->count('content_id');

        return min(100, (int) floor($done * 100 / $total));
    }

    public function completed_date()
    {
        $user_id = Auth::user()->id;
        $completed = Complete::whereUserId($user_id)->whereCourseId($this->id)->orderBy('id', 'desc')->first();

        if ($completed) {
            return $completed->completed_at;
        } else {
            return '';
        }

    }

    public function getBenefitsArrAttribute()
    {
        if (! $this->benefits) {
            return null;
        }
        $newArr = [];
        if ($this->benefits) {
            $newArr = explode("\n", $this->benefits);
        }
        $Arr = array_filter(array_map('trim', $newArr));

        return $Arr;
    }

    public function getRequirementsArrAttribute()
    {
        if (! $this->requirements) {
            return null;
        }
        $newArr = [];
        if ($this->requirements) {
            $newArr = explode("\n", $this->requirements);
        }
        $Arr = array_filter(array_map('trim', $newArr));

        return $Arr;
    }

    public function getContinueUrlAttribute()
    {
        if (! Auth::check()) {
            return null;
        }

        $user_id = Auth::user()->id;
        $completed_ids = Complete::whereUserId($user_id)->whereCourseId($this->id)->pluck('content_id')->toArray();

        $content = Content::whereCourseId($this->id)->whereNotIn('id', $completed_ids)->orderBy('sort_order', 'asc')->first();

        if (! $content) {
            $content = Content::whereCourseId($this->id)->orderBy('sort_order', 'asc')->first();
        }
        if (! $content) {
            return null;
        }

        return route('single_'.$content->item_type, [$this->slug, $content->id]);
    }

    public function status_html($badge = true)
    {
        $status = $this->status;

        $class = $badge ? 'badge badge' : 'status-text text';

        $html = "<span class='{$class}-dark'> <i class='la la-pencil-square-o'></i> ".__t('draft').'</span>';

        switch ($status) {
            case 1:
                $html = "<span class='{$class}-success'> <i class='la la-check-circle'></i> ".__t('published').'</span>';
                break;
            case 2:
                $html = "<span class='{$class}-info'> <i class='la la-clock-o'></i> ".__t('pending').'</span>';
                break;
            case 3:
                $html = "<span class='{$class}-danger'> <i class='la la-ban'></i> ".__t('blocked').'</span>';

                break;
            case 4:
                $html = "<span class='{$class}-warning'> <i class='la la-exclamation-circle'></i> ".__t('unpublished').'</span>';
                break;
        }

        if ($this->is_popular) {
            $html .= "<span class='badge badge-primary mx-2' data-toggle='tooltip' title='Popular'> <i class='la la-bolt'></i></span>";
        }
        if ($this->is_featured) {
            $html .= "<span class='badge badge-info mx-2'  data-toggle='tooltip' title='Featured'> <i class='la la-bookmark'></i></span>";
        }

        return $html;
    }

    /**
     * @param  null  $key
     * @return mixed|null
     *
     * Get Attached Video Info
     */
    public function video_info($key = null)
    {
        $video_info = null;
        if ($this->video_src) {
            $video_info = json_decode($this->video_src, true);
        }
        if ($key && is_array($video_info)) {
            return Arr::get($video_info, $key);
        }

        return $video_info;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->whereStatus(1)->with('user')->orderBy('id', 'desc');
    }

    public function get_ratings($key = null)
    {

        $ratingCount = $this->rating_count;

        $five_percent = 0;
        if ($this->five_star_count > 0) {
            $five_percent = ($this->five_star_count * 100) / $ratingCount;
        }
        $four_percent = 0;
        if ($this->four_star_count > 0) {
            $four_percent = ($this->four_star_count * 100) / $ratingCount;
        }
        $three_percent = 0;
        if ($this->three_star_count > 0) {
            $three_percent = ($this->three_star_count * 100) / $ratingCount;
        }
        $two_percent = 0;
        if ($this->two_star_count > 0) {
            $two_percent = ($this->two_star_count * 100) / $ratingCount;
        }
        $one_percent = 0;
        if ($this->one_star_count > 0) {
            $one_percent = ($this->one_star_count * 100) / $ratingCount;
        }

        $ratings = [
            'rating_count' => $ratingCount,
            'rating_avg' => $this->rating_value,
            'stats' => [
                5 => [
                    'count' => $this->five_star_count,
                    'percent' => number_format($five_percent),
                ],
                4 => ['count' => $this->four_star_count,
                    'percent' => number_format($four_percent),
                ],
                3 => ['count' => $this->three_star_count,
                    'percent' => number_format($three_percent),
                ],
                2 => ['count' => $this->two_star_count,
                    'percent' => number_format($two_percent),
                ],
                1 => ['one_count' => $this->one_star_count,
                    'percent' => number_format($one_percent),
                ],
            ],
        ];

        if ($key) {
            return Arr::get($ratings, $key);
        }

        return $ratings;
    }

    /** The slug of a course by id: the lesson routes are addressed by slug, not by id. */
    public static function slugFor(int|string|null $id): ?string
    {
        return $id === null ? null : static::whereKey($id)->value('slug');
    }
}

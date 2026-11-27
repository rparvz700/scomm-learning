<?php

namespace App\Models;

use App\Services\LearningRecorder;
use App\Support\Access;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_INSTRUCTOR = 'instructor';

    public const ROLE_STUDENT = 'student';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR, self::ROLE_STUDENT];

    /** Placeholder shown where the real user no longer exists (relations use withDefault). */
    public const DELETED = ['id' => 0, 'name' => 'Deleted user'];

    public const STATUS_PENDING = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_BLOCKED = 2;

    /**
     * Fields a user may change about themselves (profile form) or that registration and
     * the HR integration may set. Role, status and credentials are NOT in this list:
     * they are assigned explicitly so mass assignment can never escalate privileges.
     */
    protected $fillable = [
        'name', 'email', 'emp_id', 'gender', 'company_name', 'country_id', 'address', 'address_2',
        'city', 'zip_code', 'postcode', 'website', 'phone', 'about_me', 'date_of_birth', 'photo',
        'job_title',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'options' => 'array',
            'first_login_success' => 'boolean',
            'show_achievements' => 'boolean',
            'show_on_leaderboard' => 'boolean',
            'active_status' => 'integer',
            'date_of_birth' => 'date',
            'joined_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // keep the matching base role (admin / instructor / learner) in step with users.user_type
        static::saved(function (self $user) {
            if ($user->wasRecentlyCreated || $user->wasChanged('user_type')) {
                Access::syncBaseRole($user);
            }
        });
    }

    /* ------------------------------------------------------------------ roles */

    public function scopeActive($query)
    {
        return $query->where('active_status', self::STATUS_ACTIVE)->with('photo_query');
    }

    public function scopeInstructor($query)
    {
        return $query->where('user_type', self::ROLE_INSTRUCTOR);
    }

    public function isAdmin(): bool
    {
        return $this->user_type === self::ROLE_ADMIN;
    }

    public function isInstructor(): bool
    {
        return $this->user_type === self::ROLE_INSTRUCTOR || $this->isAdmin();
    }

    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    public function getIsInstructorAttribute(): bool
    {
        return $this->isInstructor();
    }

    /** True while the account still uses the temporary password issued by the HR integration. */
    public function mustChangePassword(): bool
    {
        return $this->first_login_success === false;
    }

    /* -------------------------------------------------------------- relations */

    public function medias(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    /** Courses this user teaches. */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)->orderBy('courses.created_at', 'desc');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function get_reviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class, 'course_user', 'user_id', 'course_id', 'id', 'course_id');
    }

    public function instructor_discussions(): BelongsToMany
    {
        return $this->belongsToMany(Discussion::class, 'course_user', 'user_id', 'course_id', 'id', 'course_id')
            ->with('user', 'user.photo_query')
            ->where('discussion_id', 0);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'wishlists');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_name', 'slug');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    /** People who report to this user (used by the manager views in phase 4). */
    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function my_quiz_attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function photo_query(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo');
    }

    /** Courses the user is successfully enrolled in. */
    public function enrolls(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrolls')->wherePivot('status', '=', 'success');
    }

    public function student_enrolls(): BelongsToMany
    {
        return $this->belongsToMany(Enroll::class, 'course_user', 'user_id', 'course_id', 'id', 'course_id')
            ->where('enrolls.status', 'success');
    }

    /* ----------------------------------------------------------------- helpers */

    /** Average rating over the courses this user teaches. */
    public function getGetRatingAttribute(): object
    {
        $rating = DB::table('reviews')
            ->join('course_user', 'reviews.course_id', '=', 'course_user.course_id')
            ->where('course_user.user_id', $this->id)
            ->where('reviews.status', 1)
            ->selectRaw('count(reviews.id) as rating_count, avg(reviews.rating) as rating_avg')
            ->first();

        $rating->rating_avg = number_format((float) $rating->rating_avg, 2);

        return $rating;
    }

    public function getGetPhotoAttribute(): string
    {
        if ($this->photo) {
            $url = e(media_image_uri($this->photo_query)->thumbnail);

            return "<img src='{$url}' class='profile-photo' alt='".e($this->name)."' /> ";
        }

        $parts = explode(' ', trim($this->name));
        $initials = count($parts) > 1
            ? mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1)
            : mb_substr($parts[0], 0, 2);

        $initials = e(mb_strtoupper($initials));
        $bg = '#'.substr(md5($initials), 0, 6);

        return "<span class='profile-text-photo' style='background-color: {$bg}; color: #fff8e5'>{$initials}</span>";
    }

    /** Enrollment row (object) or null. */
    public function isEnrolled(int|string $course_id = 0): ?object
    {
        if (! $course_id) {
            return null;
        }

        return DB::table('enrolls')
            ->where('user_id', $this->id)->where('course_id', $course_id)->where('status', 'success')
            ->orderByDesc('enrolled_at')->first();
    }

    public function isEnrollPending(int|string $course_id = 0): ?object
    {
        if (! $course_id) {
            return null;
        }

        return DB::table('enrolls')
            ->where('user_id', $this->id)->where('course_id', $course_id)->where('status', 'pending')
            ->orderByDesc('enrolled_at')->first();
    }

    public function isInstructorInCourse(int|string $course_id): ?Course
    {
        return $this->courses()->where('courses.id', $course_id)->first();
    }

    /** Enrol in a course. Returns the resulting status ("success" or "pending"), or null if already enrolled. */
    public function enrollIn(Course $course): ?string
    {
        if ($this->isEnrolled($course->id) || $this->isEnrollPending($course->id)) {
            return null;
        }

        $status = $course->require_approval ? 'pending' : 'success';

        try {
            $this->enrolls()->attach($course->id, ['status' => $status, 'enrolled_at' => Carbon::now()]);
        } catch (UniqueConstraintViolationException) {
            return null; // double click / parallel request: the other one won
        }
        $this->enroll_sync();

        return $status;
    }

    public function complete_course(?int $course_id = null): Complete|false
    {
        if (! $course_id) {
            return false;
        }

        $complete = Complete::firstOrCreate(
            ['completed_course_id' => $course_id, 'user_id' => $this->id],
            ['completed_at' => Carbon::now()],
        );
        app(LearningRecorder::class)->refreshCourse($this, $course_id);

        return $complete;
    }

    public function is_completed_course(int|string $course_id): ?Complete
    {
        return Complete::where('completed_course_id', $course_id)->where('user_id', $this->id)->first();
    }

    /** Per user key/value store kept in the `options` JSON column (progress cache, social links ...). */
    public function get_option(?string $key = null, mixed $default = null): mixed
    {
        $value = Arr::get((array) $this->options, (string) $key);

        return $value ?: $default;
    }

    public function update_option(?string $key = null, mixed $value = ''): void
    {
        if ($key) {
            $options = (array) $this->options;
            $options[$key] = $value;
            $this->forceFill(['options' => $options])->save();
        }
    }

    public function enroll_sync(): static
    {
        $courseIds = array_values(array_unique($this->enrolls()->pluck('courses.id')->all()));
        $this->update_option('enrolled_courses', $courseIds);
        app(LearningRecorder::class)->ensureForEnrolments($this, $courseIds);

        return $this;
    }

    public function get_attempt(int|string $quiz_id): ?Attempt
    {
        return Attempt::where('user_id', $this->id)->where('quiz_id', $quiz_id)->latest('id')->first();
    }

    /**
     * Delete the account and everything that is personal to it (progress, enrolments, reviews, quiz
     * attempts, submissions, wishlist, Q&A, uploads' records). Courses and lectures the user authored
     * are NOT removed: a user who still authors courses cannot be deleted (see authoredCoursesCount()).
     */
    public function deleteWithDependencies(): void
    {
        DB::transaction(function () {
            $submissionIds = AssignmentSubmission::where('user_id', $this->id)->pluck('id');
            Attachment::whereIn('assignment_submission_id', $submissionIds)->delete();
            AssignmentSubmission::whereIn('id', $submissionIds)->delete();

            Answer::where('user_id', $this->id)->delete();
            Attempt::where('user_id', $this->id)->delete();

            foreach (['enrolls', 'completes', 'wishlists', 'course_user'] as $table) {
                DB::table($table)->where('user_id', $this->id)->delete();
            }

            Course::whereIn('id', Review::where('user_id', $this->id)->pluck('course_id'))->get()->each(function (Course $course) {
                Review::where('user_id', $this->id)->where('course_id', $course->id)->delete();
                Review::where('course_id', $course->id)->first()?->save_and_sync();
            });
            Review::where('user_id', $this->id)->delete();
            Discussion::where('user_id', $this->id)->delete();

            $this->delete();
        });
    }

    public function authoredCoursesCount(): int
    {
        return Course::where('user_id', $this->id)->count();
    }
}

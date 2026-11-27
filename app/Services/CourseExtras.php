<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\LearningReminder;
use App\Models\LectureBookmark;
use App\Models\LectureNote;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

/** Everything the course page tabs need besides the curriculum: reviews, announcements, study reminder, bookmarks, my notes. */
class CourseExtras
{
    /** @return array<string, mixed> */
    public function for(Course $course, User $user, ?int $stars = null): array
    {
        $team = $user->isAdmin() || $course->instructors->contains('id', $user->id);

        $reviewQuery = Review::where('course_id', $course->id)->where('review_id', 0)->where('status', 1)->when($stars, fn ($q) => $q->where('rating', $stars))->latest('id');
        $reviews = $reviewQuery->limit(30)->get();
        $replies = Review::where('course_id', $course->id)->whereIn('review_id', $reviews->pluck('id'))->get()->keyBy('review_id');
        $people = User::whereIn('id', $reviews->pluck('user_id')->merge($replies->pluck('user_id')))->pluck('name', 'id');

        // the curriculum is already loaded on the course page: no extra query for lesson titles
        $lessons = $course->relationLoaded('sections')
            ? $course->sections->flatMap(fn ($s) => $s->getRelation('items'))->pluck('title', 'id')
            : Content::where('course_id', $course->id)->pluck('title', 'id');

        return [
            'team' => $team,
            'reviews' => $reviews,
            'replies' => $replies,
            'people' => $people,
            'myReview' => $reviews->firstWhere('user_id', $user->id)
                ?? Review::where('course_id', $course->id)->where('user_id', $user->id)->where('review_id', 0)->first(),
            'stars' => $stars,
            'announcements' => CourseAnnouncement::where('course_id', $course->id)->latest('id')->limit(20)->get(),
            'reminder' => LearningReminder::where('user_id', $user->id)->where('course_id', $course->id)->first(),
            'bookmarks' => $this->lessons(LectureBookmark::where('user_id', $user->id)->where('course_id', $course->id)->pluck('content_id'), $lessons),
            'notes' => LectureNote::where('user_id', $user->id)->whereIn('content_id', $lessons->keys())->orderBy('content_id')->orderBy('position')->get()->groupBy('content_id'),
            'lessonTitles' => $lessons,
        ];
    }

    /**
     * @param  Collection<int, int>  $ids
     * @param  Collection<int, string|null>  $titles
     * @return Collection<int, array{id: int, title: string}>
     */
    private function lessons(Collection $ids, Collection $titles): Collection
    {
        return $ids->map(fn ($id) => ['id' => (int) $id, 'title' => (string) ($titles[$id] ?? '')])->values();
    }
}

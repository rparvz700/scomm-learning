<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Course moderation (the admin home itself is the Manage > Admin landing). */
class AdminController extends Controller
{
    public function adminCourses(Request $request)
    {
        $ids = array_filter((array) $request->bulk_ids);
        $now = now();

        if ($request->isMethod('post') && $request->bulk_action_btn && $ids) {
            $request->validate(['bulk_action_btn' => ['in:update_status,mark_as_popular,mark_as_feature,remove_from_popular,remove_from_feature,delete']]);

            $query = Course::whereIn('id', $ids);

            switch ($request->bulk_action_btn) {
                case 'update_status':
                    $request->validate(['status' => ['required', 'integer', 'between:0,4']]);
                    $query->update(['status' => $request->status] + ($request->status == 1 ? ['published_at' => $now] : []));
                    break;
                case 'mark_as_popular':
                    $query->update(['is_popular' => 1, 'popular_added_at' => $now]);
                    break;
                case 'mark_as_feature':
                    $query->update(['is_featured' => 1, 'featured_at' => $now]);
                    break;
                case 'remove_from_popular':
                    $query->update(['is_popular' => null, 'popular_added_at' => null]);
                    break;
                case 'remove_from_feature':
                    $query->update(['is_featured' => null, 'featured_at' => null]);
                    break;
                case 'delete':
                    DB::transaction(fn () => $query->get()->each->delete_and_sync());
                    break;
            }

            return back()->with('success', __a('bulk_action_success'));
        }

        $title = __a('courses');
        $courses = Course::query()->where('status', '>', 0)->with('author', 'media')
            ->when($request->filter_status, fn ($q, $status) => $q->whereStatus($status))
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_\\').'%'));

        if ($request->filter_by === 'popular') {
            $courses->where('is_popular', 1)->orderByDesc('popular_added_at');
        } elseif ($request->filter_by === 'featured') {
            $courses->where('is_featured', 1)->orderByDesc('featured_at');
        } else {
            $courses->orderByDesc('last_updated_at');
        }

        $courses = $courses->paginate(20)->withQueryString();

        return admin_view('courses.courses', compact('title', 'courses'));
    }
}

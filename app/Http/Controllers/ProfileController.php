<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Public (signed in) profile pages and the wishlist. */
class ProfileController extends Controller
{
    public function profile(int $id)
    {
        $user = User::findOrFail($id);

        return view(theme('profile'), ['user' => $user, 'title' => $user->name]);
    }

    public function review(int $id)
    {
        $review = Review::with('user')->findOrFail($id);

        return view(theme('review'), ['review' => $review, 'title' => 'Review by '.$review->user?->name]);
    }

    public function updateWishlist(Request $request): array
    {
        $request->validate(['course_id' => ['required', 'integer']]);

        $course = Course::findOrFail($request->course_id);
        $this->authorize('view', $course);

        $user = Auth::user();
        $result = $user->wishlist()->toggle($course->id);
        $state = $result['attached'] ? 'added' : 'removed';

        $user->update_option('wishlists', DB::table('wishlists')->where('user_id', $user->id)->pluck('course_id')->all());

        return ['success' => 1, 'state' => $state];
    }
}

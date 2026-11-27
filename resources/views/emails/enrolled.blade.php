<x-mail::message>
# Dear {{ $user->name }},

You have been enrolled in the online course **{{ $course->title }}**. Welcome aboard!

To start learning, sign in to the portal and open **Enrolled Courses** to find your course.

<x-mail::button :url="route('course', $course->slug)">
Open the course
</x-mail::button>

Happy learning!<br>
{{ config('app.name') }}
</x-mail::message>

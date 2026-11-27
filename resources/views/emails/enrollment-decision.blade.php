<x-mail::message>
# Dear {{ $user->name }},

@if($approved)
Your enrollment in **{{ $course->title }}** has been approved. You can start learning now.

<x-mail::button :url="route('course', $course->slug)">
Open the course
</x-mail::button>
@else
Your enrollment request for **{{ $course->title }}** was not approved. If you think this is a mistake, please contact the course instructor.
@endif

Regards,<br>
{{ config('app.name') }}
</x-mail::message>

<x-mail::message>
# Dear {{ $user->name }},

This is a reminder that you have not yet completed the required course **{{ $course->title }}**.
@if($course->est_completion_date)

The deadline is **{{ $course->est_completion_date->format('F j, Y') }}**.
@endif

<x-mail::button :url="route('course', $course->slug)">
Continue the course
</x-mail::button>

@if(config('lms.support_email'))
Questions or technical problems? Write to {{ config('lms.support_email') }}.
@endif

Regards,<br>
Learning &amp; Development Team
</x-mail::message>

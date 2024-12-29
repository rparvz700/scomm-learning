@php
    $previous = $content->previous;
    $next = $content->next;
    $is_completed = false;
    if ($auth_user && $content->is_completed){
        $is_completed = true;
    }
@endphp
<div class="lecture-header d-flex">
    <div class="lecture-header-left d-flex">
        <a href="{{route('course', $course->slug)}}" class="back-to-curriculum text-info ml-3" data-toggle="tooltip" title="{{__t('go_to_course')}}">
            <i class="la la-angle-left"></i>
        </a>

        <a href="javascript:;" class="nav-icon-list d-sm-block d-md-none d-lg-none"><i class="la la-list"></i> </a>
        
        @if(auth()->user()->isEnrolled($course->id))
        @if($auth_user && ! $auth_user->is_completed_course($course->id))
            <form action="{{route('course_complete', $course->id)}}" method="post" class="ml-auto">
                @csrf
                <button type="submit" href="javascript:;" class="nav-icon-complete-course btn btn-success ml-auto ml-3" data-toggle="tooltip" title="{{__t('complete_course')}}" >
                    <i class="la la-check-circle"></i>
                </button>
            </form>
        @endif
        @endif
    </div>
    <div class="lecture-header-right d-flex">

        @if($previous)
            <a class="nav-btn text-info ml-3" href="{{route('single_'.$previous->item_type, [$course->slug, $previous->id ] )}}" id="lecture_previous_button">

                <span class="nav-text">
                    <i class="la la-arrow-left"></i>
                    {{__t('previous')}} {{__t($previous->item_type)}}
                </span>
            </a>
        @else
            <a class="nav-btn disabled text-info ml-3" id="lecture_previous_button">
                <span class="nav-text"><i class="la la-arrow-left"></i>{{__t('previous')}}</span>
            </a>
        @endif

    </div>
</div>


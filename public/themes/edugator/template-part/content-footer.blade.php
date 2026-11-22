@php
    $previous = $content->previous;
    $next = $content->getNextContent();
    $is_completed = false;
    if ($auth_user && $content->is_completed){
        $is_completed = true;
    }
@endphp


<div class="mt-5 footer">

    @if($next)
        @if($content->item_type === 'lecture')
            @if($is_completed)
                <a class="nav-btn btn btn-lecture-nav-bg fs-20" href="{{route('single_'.$next->item_type, [$course->slug, $next->id ] )}}" id="lecture_complete_button">
                    <span class="nav-text">{{__t('next')}} {{$next ? __t($next->item_type) : ''}} <i class="la la-arrow-right"></i></span>

                </a>
            @else
                <a class="nav-btn btn btn-lecture-nav-bg fs-20" href="{{route('content_complete', $content->id )}}" id="lecture_complete_button">
                    <span class="nav-text">
                        @if($is_completed)
                            {{__t('next')}} {{$next ? __t($next->item_type) : ''}}
                        @else
                            {{__t('complete_continue')}}
                        @endif

                        <i class="la la-arrow-right"></i>
                    </span>
                </a>

            @endif
        @else
            <a class="nav-btn btn btn-lecture-nav-bg fs-20" href="{{route('single_'.$next->item_type, [$course->slug, $next->id ] )}}" id="lecture_complete_button">
                <span class="nav-text">{{__t('next')}} {{$next ? __t($next->item_type) : ''}} <i class="la la-arrow-right"></i></span>

            </a>
        @endif
    @else
    
        @if($content->item_type === 'lecture')
            @if($is_completed)
                <a class="nav-btn btn btn-lecture-nav-bg fs-20 disabled" id="lecture_complete_button">
                    <span class="nav-text">{{__t('complete')}} </span>
                </a>
            @else
                <a class="nav-btn btn btn-lecture-nav-bg fs-20" href="{{route('content_complete', $content->id)}}" id="lecture_complete_button">
                    <span class="nav-text"> <i class="la la-check-circle"></i> {{__t('complete')}} </span>
                </a>
            @endif
        @else
            <a class="nav-btn btn btn-lecture-nav-bg fs-20 disabled" id="lecture_complete_button">
                <span class="nav-text">{{__t('next')}} <i class="la la-arrow-right"></i></span>
            </a>
        @endif

    @endif

</div>

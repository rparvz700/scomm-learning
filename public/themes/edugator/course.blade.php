@extends('layouts.theme')

@section('content')

    @php
        $contine_url = $course->continue_url;
        if(auth()->check()){
            $isEnrollPending = auth()->user()->isEnrollPending($course->id);
        } else {
            $isEnrollPending = false;
        }
        
    @endphp


    <div class="course-body-wrapper">


        <div class="page-header-jumborton py-5 bg-opacity">

            <div class="container">
                <div class="row">
                    <div class="col-md-8">
                        <div class="page-header-left">
                            <h1>{{clean_html($course->title)}}</h1>


                            <p>
                                <span class="created-by mr-5 bg-light">
                                    <span>{!! star_rating_generator(4) !!}</span>
                                </span>

                                <span class="created-by mr-3 ml-3">
                                     <i><img src="{{ asset('assets/images/icons/user-infront-pc.png') }}" alt=""></i> {{ $course->lectures->count() }} Lectures
                                </span>

                                <span class="created-by mr-3">
                                    <span><i><img src="{{ asset('assets/images/icons/people.png') }}" alt=""></i> {{course_levels($course->level)}} </span>
                                </span>



{{--                                <span class="last-updated-at">--}}
{{--                                    <i class="la la-clock"></i>--}}
{{--                                    {{__t('last_updated')}} {{$course->last_updated_at->format(date_time_format())}}--}}
{{--                                </span>--}}


                            </p>


                            @if($course->short_description)
                                <p class="page-header-subtitle m-0 pb-2">{{clean_html($course->short_description)}}</p>
                            @endif

                            <p class="mt-4 fs-20">
                                <span class="created-by mr-3">
                                    <i><img src="{{ asset('assets/images/icons/user.png') }}" alt=""></i>  {{__t('created_by')}} {{$course->author->name}}
                                </span>
                            </p>



                            @if( $isEnrolled)
{{--                                <p class="text-light"><strong>Enrolled At</strong> : {{date('F d, Y', strtotime($isEnrolled->enrolled_at))}} </p>--}}

                                <a href="{{$contine_url}}" class="btn btn-light rounded-border-6 mt-5">Continue course <i class="fa fa-caret-right"></i></a>

                            @elseif($isEnrollPending)
                                <a href="" class="btn btn-light rounded-border-6 mt-5" style="pointer-events: none">Pending <i class="fa fa-caret-right"></i></a>
                            @else
                                @if($course->paid)

                                    <div class="course-landing-page-price-wrap">
                                        {!! $course->price_html(false, true) !!}
                                    </div>

                                    <form action="{{route('add_to_cart')}}" class="add_to_cart_form" method="post">
                                        @csrf

                                        <input type="hidden" name="course_id" value="{{$course->id}}">

                                        <div class="enroll-box-btn-group mt-3">

                                            <?php
                                            $in_cart = cart($course->id)

                                            ?>
                                            <button type="button" class="btn btn-lg btn-theme-primary btn-block mb-3 add-to-cart-btn" data-course-id="{{$course->id}}" name="cart_btn" value="add_to_cart" {{$in_cart? 'disabled="disabled"' : ''}} >
                                                @if($in_cart)
                                                    <i class='fa fa-caret-right'></i> Added to cart
                                                @else
                                                    <i class="fa fa-caret-right"></i> Add to cart
                                                @endif
                                            </button>
                                            <button type="submit" class="btn btn-lg btn-outline-dark btn-block" name="cart_btn" value="buy_now">Buy now</button>
                                        </div>
                                    </form>

                                @elseif($course->free)
                                    <div class="course-landing-page-price-wrap">
                                        {!! $course->price_html(false, true) !!}
                                    </div>
                                    <form action="{{route('free_enroll')}}" class="course-free-enroll" method="post">
                                        @csrf
                                        <input type="hidden" name="course_id" value="{{$course->id}}">
                                        <button type="submit" class="btn btn-light rounded-border-10">{{__t('Enroll')}} <i class="fa fa-caret-right"></i></button>
                                    </form>
                                @endif
                            @endif

                        </div>
                    </div>
                    <div class="col-md-4">

                        @if($course->video_info())
                            @include(theme('video-player'), ['model' => $course, 'video_caption' => __t('preview')])
                        @else
                            <img src="{{media_image_uri($course->thumbnail_id)->original}}" class="img-fluid" />
                        @endif


                    </div>


                    {{--<div class="col-md-4">

                        <div class="page-header-right-enroll-box p-3 mt-sm-4 mt-md-0 bg-white shadow">

                            @if( $isEnrolled)
                                <p class="text-muted"><strong>Enrolled At</strong> : {{date('F d, Y', strtotime($isEnrolled->enrolled_at))}} </p>

                                <a href="{{$contine_url}}" class="btn btn-info btn-lg btn-block"><i class="la la-play-circle"></i> Continue course</a>

                            @else
                                @if($course->paid)

                                    <div class="course-landing-page-price-wrap">
                                        {!! $course->price_html(false, true) !!}
                                    </div>

                                    <form action="{{route('add_to_cart')}}" class="add_to_cart_form" method="post">
                                        @csrf

                                        <input type="hidden" name="course_id" value="{{$course->id}}">

                                        <div class="enroll-box-btn-group mt-3">

                                            <?php
                                            $in_cart = cart($course->id)

                                            ?>
                                            <button type="button" class="btn btn-lg btn-theme-primary btn-block mb-3 add-to-cart-btn" data-course-id="{{$course->id}}" name="cart_btn" value="add_to_cart" {{$in_cart? 'disabled="disabled"' : ''}} >
                                                @if($in_cart)
                                                    <i class='la la-check-circle'></i> Added to cart
                                                @else
                                                    <i class="la la-shopping-cart"></i> Add to cart
                                                @endif
                                            </button>
                                            <button type="submit" class="btn btn-lg btn-outline-dark btn-block" name="cart_btn" value="buy_now">Buy now</button>
                                        </div>
                                    </form>

                                @elseif($course->free)
                                    <div class="course-landing-page-price-wrap">
                                        {!! $course->price_html(false, true) !!}
                                    </div>
                                    <form action="{{route('free_enroll')}}" class="course-free-enroll" method="post">
                                        @csrf
                                        <input type="hidden" name="course_id" value="{{$course->id}}">
                                        <button type="submit" class="btn btn-warning btn-lg btn-block">{{__t('enroll_now')}}</button>
                                    </form>
                                @endif
                            @endif

                        </div>

                    </div>--}}

                </div>
            </div>

        </div>


        <div class="container my-4">

        <div class="row">
            <div class="col-md-12">


                <div class="course-details-wrap">


                    <div class="course-intro-stats-wrapper mb-4 mt-5">

                        <div class="row">
                            <div class="col-md-6">

                                <div class="course-whats-included-box text-light">
                                    <h3 class="p-2 mb-4 fs-30">About this Course</h3>
                                    <h4 class="mb-4 bg-theme p-3 fs-30 opacity-50" style="display: inline-block">{{__t('whats_included')}}</h4>

                                    @php
                                        $lectures_count = $course->lectures->count();
                                        $assignments_count = $course->assignments->count();
                                        $quiz_count = $course->quizzes->count();
                                        $attachments_count = $course->contents_attachments->count();
                                    @endphp

                                    <ul>
                                        @if($course->total_video_time)
                                            <li> <li> <i class="mr-2"><img src="{{ asset('assets/images/icons/quiz.png') }}" alt=""></i> {{$attachments_count}} downloadable resources </li> {{seconds_to_time_format($course->total_video_time)}} {{__t('on_demand_video')}} </li>
                                        @endif


                                        <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/user-infront-pc.png') }}" alt=""></i> {{$lectures_count}} {{__t('lectures')}} </li>
                                        <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/quiz.png') }}" alt=""></i> {{ $quiz_count }} @if($quiz_count > 1) Quizes @else Quiz @endif </li>
                                        <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/acknowledge.png') }}" alt=""></i> Acknowledgement </li>
                                        <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/keynote.png') }}" alt=""></i>  Certification </li>
                                        <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/people.png') }}" alt=""></i> {{course_levels($course->level)}} </li>
                                        @if($assignments_count)
                                            <li> <i class="mr-2 mb-3"><img src="{{ asset('assets/images/icons/quiz.png') }}" alt=""></i> {{$assignments_count}} {{__t('assignments')}}</li>
                                        @endif
                                        @if($attachments_count)
                                            <li> <i class="mr-2 mb-3 fa-solid fa-paperclip"></i> {{$attachments_count}} downloadable resources </li>
                                        @endif
                                    </ul>
                                </div>

                            </div>

                            <div class="col-md-6">
                                <div class="course-whats-included-box text-light vertical-center">
                                    <ul class="mt-5">
                                        <li class="fs-25 d-flex align-items-center mb-5"> <i class="mr-5"><img src="{{ asset('assets/images/icons/timeline.png') }}" alt=""></i> Approx. @if($course->hours_to_complete) {{ $course->hours_to_complete }} @else 1 @endif hour to complete </li>
                                        <li class="fs-25 d-flex align-items-center mb-5"> <i class="mr-5"><img src="{{ asset('assets/images/icons/english.png') }}" alt=""></i> English </li>
                                        <li class="fs-25 d-flex align-items-center mb-5"> <i class="mr-5"><img src="{{ asset('assets/images/icons/must-do.png') }}" alt=""></i> Must Do for @if($course->level) {{ course_levels($course->level) }} @else All @endif </li>
                                    </ul>
                                </div>


                                {{--@if($course->video_info())
                                    @include(theme('video-player'), ['model' => $course, 'video_caption' => __t('preview')])
                                @else
                                    <img src="{{media_image_uri($course->thumbnail_id)->original}}" class="img-fluid" />
                                @endif--}}


                            </div>
                        </div>

                    </div>



                    @if($course->benefits_arr)
                        <div class="mb-4  text-light mt-5">
                            <h4 class="mb-4 bg-theme p-3 fs-30 opacity-50" style="display: inline-block">{{__t('what_learn')}}</h4>
                            @if($course->title == "Summit Communications Ltd. Code of Conduct (CoC)" || $course->title == "Summit Towers Ltd. Code of Conduct (CoC)")
                            <div class="content-expand-wrap">
                                <div class="content-expand-inner">
                                    <ul class="benefits-items row">

                                        <li class="col-4 benefit-item d-flex mb-2 fs-28 d-flex align-items-center">
                                            <i class="mr-2"><img src="{{ asset('assets/images/icons/peoples.png') }}" alt=""></i>
                                            <span class="benefit-item-text ml-2">Human Resources</span>
                                        </li>
                                        <li class="col-4 benefit-item d-flex mb-2 fs-28 d-flex align-items-center">
                                            <i class="mr-2"><img src="{{ asset('assets/images/icons/hammer.png') }}" alt=""></i>
                                            <span class="benefit-item-text ml-2">Code of Conduct</span>
                                        </li>
                                        <li class="col-4 benefit-item d-flex mb-2 fs-28 d-flex align-items-center">
                                            <i class="mr-2"><img src="{{ asset('assets/images/icons/justice.png') }}" alt=""></i>
                                            <span class="benefit-item-text ml-2">Ethics</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            @else 
                            <div class="content-expand-wrap">
                                <div class="content-expand-inner">
                                    <ul class="benefits-items row">
                                        @foreach($course->benefits_arr as $benefit)
                                            <li class="col-6 benefit-item d-flex mb-2 fs-20">
                                                <i class="la la-check-square"></i>
                                                <span class="benefit-item-text ml-2">{{$benefit}}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            @endif
                        </div>
                    @endif

                    @if($course->sections->count())

                        <div class="course-curriculum-header d-flex mt-5">
                            <h4 class="bg-theme p-3 fs-30 opacity-50 text-light" style="display: inline-block">{{__t('course_curriculum')}}</h4>
                        </div>

                        <div class="course-curriculum-wrap mb-4">

                            @foreach($course->sections as $section)

                                <div id="course-section-{{$section->id}}" class="course-section mb-2 text-light">

                                    <div class="course-section-header course-header-wrapper  p-3 border-bottom d-flex text-light">
                                        <span class="course-section-name flex-grow-1 ml-2 text-light">
                                            <strong>
                                                <i class="la la-{{$loop->first ? 'minus' : 'plus'}}"></i>
                                                {{$section->section_name}}
                                            </strong>
                                        </span>

                                        <span class="course-section-lecture-count text-light">
                                            {{$section->items->count()}} {{__t('lectures')}}
                                        </span>
                                    </div>

                                    <div class="course-section-body text-light" style="display: {{$loop->first ? 'block' : 'none'}};">

                                        @if($section->items->count())
                                            @foreach($section->items as $item)
                                                <div class="course-curriculum-item border-top pl-4 d-flex">
                                                    <p class="curriculum-item-title m-0 flex-grow-1 text-light">

                                                        <!-- <a href="{{route('single_'.$item->item_type, [$course->slug, $item->id ] )}}"> -->
                                                            <span class="curriculum-item-icon mr-2 text-light">
                                                                {!! $item->icon_html !!}
                                                            </span>
                                                            <span class="curriculum-item-title text-light">
                                                                {{clean_html($item->title)}}
                                                            </span>
                                                        <!-- </a> -->
                                                    </p>

                                                    <p class="course-section-item-details d-flex m-0">
                                                        <span class="section-item-preview flex-grow-1">
                                                            @if($item->is_preview)
                                                                <a href="{{route('single_lecture', [$course->slug, $item->id ] )}}">
                                                                 <i class="la la-eye"></i> {{__t('preview')}}
                                                             </a>
                                                            @endif
                                                        </span>

                                                        @if($item->attachments->count())
                                                            <span class="section-item-attachments mr-3" data-toggle="tooltip" title="{{__t('dl_resource_available')}}">
                                                                <i class="la la-paperclip"></i>
                                                            </span>
                                                        @endif

                                                        <span class="section-item-duration ml-auto">
                                                            {{$item->runtime}}
                                                        </span>
                                                    </p>

                                                </div>
                                            @endforeach
                                        @endif

                                    </div>

                                </div>
                            @endforeach

                        </div>
                    @endif

                    @if($course->requirements_arr)
                        <h4 class="bg-theme p-3 fs-30 opacity-50 text-light" style="display: inline-block">{{__t('requirements')}}</h4>

                        <div class="mb-4 p-4">
                            <ul class="benefits-items row">
                                @foreach($course->requirements_arr as $requirement)
                                    <li class="col-6 benefit-item d-flex mb-2 text-light">
                                        <i class="la la-info-circle"></i>
                                        <span class="benefit-item-text ml-2">{{$requirement}}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{--@if($course->description)
                        <div class="course-description mt-4 mb-5">
                            <h4 class="mb-4 course-description-title">{{__t('description')}}</h4>

                            <div class="content-expand-wrap">
                                <div class="content-expand-inner">
                                    {!! $course->description !!}
                                </div>
                            </div>
                        </div>
                    @endif--}}

                    <div class="course-description mt-4 mb-5">
                        <div class="row text-light">
                            <div class="offset-2"></div>
                            <div class="col-md-1 d-flex align-items-center">
                                <div class="vertical-center" style="font-size: 40px;">
                                    <i class="mr-2"><img src="{{ asset('assets/images/icons/embrace.png') }}" alt=""></i>
                                </div>
                            </div>
                            <div class="col-md-7 d-flex align-items-center">
                                <h4>Embrace the power of continuous learning and <b>unlock <br>your true potential</b> with Summit Communications
                                    <br> Learning Management System</h4>

                            </div>
                        </div>
                    </div>


                    {{--<div id="course-instructors-wrap" class="my-5">

                        <h4 class="mb-4">{{__t('instructors')}}</h4>

                        @foreach($course->instructors as $instructor)
                            @php
                                $courses_count = $instructor->courses()->publish()->count();
                                $students_count = $instructor->student_enrolls->count();
                                $instructor_rating = $instructor->get_rating;
                            @endphp

                            <div class="course-single-instructor-wrap mb-4 d-flex">

                                <div class="instructor-stats">
                                    <div class="profile-image mb-4">
                                        <a href="{{route('profile', $instructor->id)}}">
                                            {!! $instructor->get_photo !!}
                                        </a>

                                    </div>



                                </div>

                                <div class="instructor-details">
                                    <a href="{{route('profile', $instructor->id)}}">
                                        <h4 class="instructor-name">{{$instructor->name}}</h4>
                                    </a>

                                    @if($instructor->job_title)
                                        <h5 class="instructor-designation">{{$instructor->job_title}}</h5>
                                    @endif

                                    @if($instructor->about_me)
                                        <div class="profle-about-me-text mt-4">
                                            <div class="content-expand-wrap">
                                                <div class="content-expand-inner">
                                                    {!! nl2br($instructor->about_me) !!}
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                    @if($instructor_rating->rating_count)
                                        <div class="profile-rating-wrap d-flex">
                                            {!! star_rating_generator($instructor_rating->rating_avg) !!}
                                            <p class="m-0 ml-2">({{$instructor_rating->rating_avg}})</p>
                                        </div>
                                    @endif

                                    <p class="instructor-stat-value mb-1">
                                        <i class="la la-play-circle"></i>
                                        <strong>{{$courses_count}}</strong> {{__t('courses')}}
                                    </p>
                                    <p class="instructor-stat-value mb-1">
                                        <i class="la la-user-circle"></i>
                                        <strong>{{$students_count}}</strong> {{__t('students')}}
                                    </p>
                                    <p class="instructor-stat-value mb-1">
                                        <i class="la la-comments"></i>
                                        <strong>{{$instructor_rating->rating_count}} </strong> {{__t('reviews')}}
                                    </p>
                                </div>


                            </div>

                        @endforeach
                    </div>


                    @if($course->reviews->count())
                        <div id="course-ratings-wrap">
                            <h4 class="mb-4">{{__t('student_feedback')}}</h4>

                            <div id="course-rating-stats-wrap" class="my-4 d-flex">
                                <div class="rating-stats-avg mr-5">
                                    <p class="rating-avg-big m-0">{{$course->rating_value}}</p>
                                    {!! star_rating_generator($course->rating_value) !!}
                                    <p class="number-of-reviews mt-3">
                                        {{sprintf(__t('from_amount_reviews'), $course->rating_count)}}
                                    </p>
                                </div>

                                <div class="star-rating-reviews-bar-wrap flex-grow-1">
                                    @foreach($course->get_ratings('stats') as $rateKey => $rating)
                                        <div class="rating-percent-wrap d-flex">
                                            <div class="star-rating-bar-bg">
                                                <div class="star-rating-bar-fill" style="width: {{array_get($rating, 'percent')}}%"></div>
                                            </div>

                                            <div class="star-rating-percent-wrap">
                                                {!! star_rating_generator($rateKey) !!}
                                            </div>
                                            <p class="rating-percent-text m-0">{{array_get($rating, 'percent')}}%</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="reviews-list-wrap">
                                @foreach($course->reviews as $review)
                                    <div class="single-review border-top d-flex my-3 py-3">
                                        <div class="reviewed-user d-flex">
                                            <div class="reviewed-user-photo">
                                                <a href="{{route('profile', $review->user->id)}}">
                                                    {!! $review->user->get_photo !!}
                                                </a>
                                            </div>
                                            <div class="reviewed-user-name">
                                                <p class="mb-1">
                                                    <a href="{{route('review', $review->id)}}" class="text-muted " >{{$review->created_at->diffForHumans()}}</a>
                                                </p>
                                                <a href="{{route('profile', $review->user->id)}}">{!! $review->user->name !!}</a>
                                            </div>
                                        </div>

                                        <div class="review-details">
                                            {!! star_rating_generator($review->rating) !!}
                                            @if($review->review)
                                                <div class="review-desc mt-3">
                                                    {!! nl2br($review->review) !!}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif--}}

                </div>

            </div>

        </div>

    </div>


    </div>

@endsection

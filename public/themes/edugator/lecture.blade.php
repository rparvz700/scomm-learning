@extends(theme('layout-full'))

@section('content')

    <div class="main-navbar-wrap">


        <nav class="navbar navbar-expand-lg navbar-light">

            <div class="container">
                <a class="navbar-brand site-main-logo mr-5" href="{{route('home')}}">
                    @php
                        $logoUrl = media_file_uri(get_option('site_logo'));
                    @endphp
                    <img src="{{asset('assets/images/img-scl-logo.png')}}" alt="{{get_option('site_title')}}" />

                    @if($logoUrl)
                        <img src="{{media_file_uri(get_option('site_logo'))}}" alt="{{get_option('site_title')}}" />
                    @else
                        <img src="{{asset('assets/images/teachify-lms-logo.svg')}}" alt="{{get_option('site_title')}}" />
                    @endif
                </a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbarContent" aria-controls="mainNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbarContent">
                    <ul class="navbar-nav categories-nav-item-wrapper">{{--
                    <li class="nav-item nav-categories-item">
                        <a class="nav-link browse-categories-nav-link" href="{{route('categories')}}"> <i class="la la-th-large"></i> {{__t('categories')}}</a>

                        <div class="categories-menu">
                            <ul class="categories-ul-first">
                                <li>
                                    <a href="{{route('categories')}}">
                                        <i class="la la-th-list"></i> {{__t('all_categories')}}
                                    </a>
                                </li>
                                @foreach($categories as $category)
                                    <li>
                                        <a href="{{route('category_view', $category->slug)}}">
                                            <i class="la {{$category->icon_class}}"></i> {{$category->category_name}}

                                            @if($category->sub_categories->count())
                                                <i class="la la-angle-right"></i>
                                            @endif
                                        </a>
                                        @if($category->sub_categories->count())
                                            <ul class="level-sub">
                                                @foreach($category->sub_categories as $subCategory)
                                                    <li><a href="{{route('category_view', $subCategory->slug)}}">{{$subCategory->category_name}}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                    </li>--}}

                    </ul>

                    <div class="header-search-wrap ml-2">
                        <form action="{{route('courses')}}" class="form-inline " method="get">
                            <input class="form-control" type="search" name="q" value="{{request('q')}}" placeholder="Search">
                            <button class="btn my-2 my-sm-0 header-search-btn" type="submit"><i class="la la-search"></i></button>
                        </form>
                    </div>

                    <ul class="navbar-nav main-nav-auth-profile-wrap">

                        @if (Auth::guest())
                            <li class="nav-item mr-2 ml-2">
                                <a class="nav-link btn btn-login-outline" href="{{route('login')}}"> <i class="la la-user"></i> {{__t('login')}}</a>
                            </li>
                        @else
                            <li class="nav-item main-nav-right-menu nav-item-user-profile">
                                <a class="nav-link profile-dropdown-toogle" href="javascript:;">
                                <span class="top-nav-user-name">
                                    {!! $auth_user->get_photo !!}
                                </span>
                                </a>
                                <div class="profile-dropdown-menu pt-0">

                                    <div class="profile-dropdown-userinfo bg-light p-3">
                                        <p class="m-0">{{ $auth_user->name }}</p>
                                        <small>{{$auth_user->email}}</small>
                                    </div>

                                    @include(theme('dashboard.sidebar-menu'))
                                </div>
                            </li>
                        @endif

                    </ul>

                </div>
            </div>

        </nav>

    </div>

    <div class="course-body-wrapper">

        <div class="page-header-jumborton py-5 bg-opacity" style="margin-bottom: -53px">

            <div class="container">
                <div class="row">
                    <div class="col-md-4">

                        @if($course->video_info())
                            @include(theme('video-player'), ['model' => $course, 'video_caption' => __t('preview')])
                        @else
                            <img src="{{media_image_uri($course->thumbnail_id)->image_md}}" class="img-fluid" />
                        @endif

                    </div>
                    <div class="col-md-8">
                        <div class="page-header-left">
                            <h1>{{clean_html($course->title)}} </h1>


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


                            </p>


                            @if($course->short_description)
                                <p class="page-header-subtitle m-0 pb-2">{{clean_html($course->short_description)}}</p>
                            @endif

                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
    @include(theme('template-part.content-navigation'), ['content' => $lecture])

    <div class="d-flex">

        @include(theme('template-part.curriculum_item_sidebar'), ['content' => $lecture])

        <div class="lecture-container">

            <h2 class="lecture-title mb-4">{{$title}}</h2>

            @if($isOpen)
                @if($lecture->video_info())
                    @include(theme('video-player'), ['model' => $lecture])
                @endif

                <div class="lecture-content-article mt-4">
                    {!! clean_html($lecture->text) !!}
                </div>

                @if($lecture->attachments->count())
                    <div class="lecture-attachments border p-3 mt-5">

                        @foreach($lecture->attachments as $attachment)
                            {{--                            {{ dd($attachment->media) }}--}}
                        
                            @if($attachment->media->mime_type == "application/pdf" && strpos($attachment->media->slug_ext, "no-preview") === false)
                                @include(theme('template-part.pdf-frame'), ['content' => $attachment->media])
                            @endif
                            <h5 class="lecture-attachments-title mb-3">{{__t('downloadable_materials')}}</h5>
                            @if($attachment->media)
                                <a href="{{route('attachment_download', $attachment->hash_id)}}" class="lecture-attachment mb-2 d-block">
                                    <i class="la la-cloud-download mr-2"></i>
                                    {{$attachment->media->slug_ext}} <small class="text-muted">({{$attachment->media->readable_size}})</small>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if(get_option('lms_settings.enable_discussion'))
                    @include(theme('template-part.discussion'), ['content' => $lecture])
                @endif

            @else

                <div class="lecture-contents-locked text-center mt-5">
                    <div class="lecture-lock-icon mb-4">
                        <i class="la la-lock"></i>
                    </div>
                    <h4 class="lecture-lock-title mb-4">{{__t('lecture_content_locked')}}</h4>

                    @if( ! auth()->check())
                        <p class="lecture-lock-desc mb-4">
                            {!! sprintf(__t('if_enrolled_login_text'), '<a href="'.route('login').'" class="open_login_modal">', '</a>') !!}
                        </p>
                    @endif

                    @if( auth()->check() && $lecture->drip->is_lock)
                        <p>{!! clean_html($lecture->drip->message) !!}</p>
                    @else
                        <a href="{{route('course', $course->slug)}}" class="btn btn-theme-primary btn-lg">Enroll in Course to Unlock</a>
                    @endif



                </div>

            @endif
            @if(auth()->user()->isEnrolled($course->id))
            @include(theme('template-part.content-footer'), ['content' => $lecture])
            @endif
        </div>



    </div>



    <!-- Swiper JS -->
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
        function onYouTubeIframeAPIReady() {
            var player = new YT.Player('player', {
            events: {
                'onStateChange': onPlayerStateChange
            }
            });
        }

        function onPlayerStateChange(event) {
            if (event.data == YT.PlayerState.ENDED) {
            // Video has ended, take action (e.g., redirect or hide toolbar)
            }
        }
    </script>

    @include(theme('footer'))


@endsection


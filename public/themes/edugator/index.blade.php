@extends('layouts.theme')


@section('content')
    @if(auth()->check())
        <div id="carouselExampleIndicators" class="carousel slide col-md-12" style="padding: 0px;" data-ride="carousel">
            <ol class="carousel-indicators">
                <li data-target="#carouselExampleIndicators" data-slide-to="0" class="active"></li>
            </ol>
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <div class="hero-banner"
                         <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Home-Page-Banner-LMS-01.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                        <div class="container">
                            <div class="row">
                                <div class="col-md-12 col-lg-9">
                                    <div class="hero-left-wrap">
                                        {{--<h1 class="hero-title mb-4"
                                            <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                        <p class="hero-subtitle  mb-4"
                                           <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                            {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                        </p>
                                        <a href="{{route('login')}}" class="btn get-started-btn"></a>--}}
                                    </div>

                                </div>

                                <div class="col-md-12 col-lg-3 hero-right-col">
                                    <div class="hero-right-wrap">
                                        {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
                </div>


                <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="sr-only">Previous</span>
                </a>
                <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="sr-only">Next</span>
                </a>
            </div>

        </div>
    @else

    <div id="carouselExampleIndicators" class="carousel slide col-md-12" style="padding: 0px;" data-ride="carousel">
        <ol class="carousel-indicators">
            <li data-target="#carouselExampleIndicators" data-slide-to="0" class="active"></li>
            <li data-target="#carouselExampleIndicators" data-slide-to="1" class=""></li>
            <li data-target="#carouselExampleIndicators" data-slide-to="2" class=""></li>
            <li data-target="#carouselExampleIndicators" data-slide-to="3" class=""></li>
            <!-- <li data-target="#carouselExampleIndicators" data-slide-to="4" class=""></li> -->
        </ol>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="hero-banner hero-banner2"
                     <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Interior-01.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                    <div class="container">
                        <div class="row">
                            <div class="col-md-12 col-lg-9">
                                <div class="hero-left-wrap">
                                    <h1 class="hero-title mb-4"
                                        <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                    <p class="hero-subtitle  mb-4"
                                       <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                        {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                    </p>
                                    <a href="{{route('login')}}" class="btn get-started-btn"></a>
                                </div>

                            </div>

                            <div class="col-md-12 col-lg-3 hero-right-col">
                                <div class="hero-right-wrap">
                                    {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
            <div class="carousel-item">
                <div class="hero-banner hero-banner2"
                     <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Interior-06.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                    <div class="container">
                        <div class="row">
                            <div class="col-md-12 col-lg-9">
                                <div class="hero-left-wrap">
                                    <h1 class="hero-title mb-4"
                                        <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                    <p class="hero-subtitle  mb-4"
                                       <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                        {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                    </p>
                                    <a href="{{route('login')}}" class="btn get-started-btn"></a>
                                </div>

                            </div>

                            <div class="col-md-12 col-lg-3 hero-right-col">
                                <div class="hero-right-wrap">
                                    {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
            <div class="carousel-item">
                <div class="hero-banner hero-banner2"
                     <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Interior-03.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                    <div class="container">
                        <div class="row">
                            <div class="col-md-12 col-lg-9">
                                <div class="hero-left-wrap">
                                    <h1 class="hero-title mb-4"
                                        <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                    <p class="hero-subtitle  mb-4"
                                       <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                        {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                    </p>
                                    <a href="{{route('login')}}" class="btn get-started-btn"></a>
                                </div>

                            </div>

                            <div class="col-md-12 col-lg-3 hero-right-col">
                                <div class="hero-right-wrap">
                                    {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            
            <div class="carousel-item">
                <div class="hero-banner hero-banner2"
                     <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Interior-04.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                    <div class="container">
                        <div class="row">
                            <div class="col-md-12 col-lg-9">
                                <div class="hero-left-wrap">
                                    <h1 class="hero-title mb-4"
                                        <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                    <p class="hero-subtitle  mb-4"
                                       <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                        {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                    </p>
                                    <a href="{{route('login')}}" class="btn get-started-btn"></a>
                                </div>

                            </div>

                            <div class="col-md-12 col-lg-3 hero-right-col">
                                <div class="hero-right-wrap">
                                    {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            
            <div class="carousel-item">
                <div class="hero-banner hero-banner2"
                     <?php if(media_file_uri(get_option('site_banner'))){ ?>style="background: #d1d1d1 url('{{ asset('uploads/images/Interior-05.png') }}') no-repeat scroll center center / cover;" <?php } ?>>

                    <div class="container">
                        <div class="row">
                            <div class="col-md-12 col-lg-9">
                                <div class="hero-left-wrap">
                                    <h1 class="hero-title mb-4"
                                        <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>{{__t('hero_title')}}</h1>
                                    <p class="hero-subtitle  mb-4"
                                       <?php if(media_file_uri(get_option('site_banner'))){ ?>style="color: white" <?php } ?>>
                                        {!! __t('Learn your favorite course, build your skills.<br>Enroll course online from industry expert instructor') !!}
                                    </p>
                                    <a href="{{route('login')}}" class="btn get-started-btn"></a>
                                </div>

                            </div>

                            <div class="col-md-12 col-lg-3 hero-right-col">
                                <div class="hero-right-wrap">
                                    {{--                        <img src="{{theme_url('images/hero-image.png')}}" class="img-fluid" />--}}
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>


            <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Previous</span>
            </a>
            <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Next</span>
            </a>
        </div>

    </div>


    @endif


    <div class="home-body-wrapper">

        @if(auth()->check())
            @if($featured_courses->count())
                <div style="margin-left: -55px !important; margin-right: -55px !important;" class="bg-opacity featured-course-section">
                    <div class="container">
                        <div class="row p-5">
                            <div id="course-carousel" class="carousel slide" data-ride="carousel">
                                <div class="row mb-3">
                                    <div class="col-md-6 offset-md-3 text-center">
                                        <div class="first-div">
                                            <!-- Content of the first div -->
                                            <h3 class="section-title text-light">
                                                {{__t('Must Do Courses')}}
                                            </h3>
                                            <p class="section-subtitle">{{__t('Every course is designed by an expert instructor')}}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-1 offset-md-1 text-right">
                                        <div class="second-div">
                                            <a class="carousel-control-prev" href="#course-carousel" role="button" data-slide="prev">
                                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Previous</span>
                                            </a>
                                            <a class="carousel-control-next" href="#course-carousel" role="button" data-slide="next">
                                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Next</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="carousel-inner">
                                    @foreach ($featured_courses->chunk(2) as $chunk)
                                        <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                            <div class="row">
                                                @foreach ($chunk as $course)
                                                    @if($course->company == auth()->user()->company_name || $course->company == 'all')
                                                    <div class="col-md-6">
                                                        <!-- Product details -->
                                                        {!! course_card($course, 'col-md-12') !!}
                                                    </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Button at the bottom of the carousel -->
                                <div class="text-center mt-4">
                                </div>
                            </div>
                        </div>

                        <div class="row p-5">
                            <!-- Additional content below the carousel -->
                            <div class="col-12 text-center mt-5">
                                <div class="d-inline-block">
                                    <a href="{{route('courses')}}" class="btn bg-theme rounded-border-10 text-light">Start Learning <i class="la la-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="text-light text-center py-5">
                <div class="container py-3">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="row justify-content-center">
                                <div class="col-6 text-right">
                                    <h3 class="mb-3" style="font-size: 30px;"><b>Welcome to a Learning Culture <br>that Empowers Growth</b></h3>
                                    <p>
                                        Embrace the power of continuous learning and unlock your true potential with Summit Communications' Learning Management System
                                    </p>
                                </div>
                                <div class="col-6 text-left">
                                    <img class="rounded-border-6" src="{{ asset('assets/images/joinus.jpg') }}" height="250" width="280" alt="">
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            {{--        Recommmended courses    --}}
            @if($featured_courses->count())
                <div style="margin-left: -55px !important; margin-right: -55px !important;" class="ml-0 mr-0 bg-opacity featured-course-section">
                    <div class="container">
                        <div class="row p-5">
                            <div id="recommended-course-carousel" class="carousel slide" data-ride="carousel">
                                <div class="row mb-3">
                                    <div class="col-md-6 offset-md-3 text-center">
                                        <div class="first-div">
                                            <!-- Content of the first div -->
                                            <h3 class="section-title text-light">
                                                {{__t('Recommended Courses')}}

                                            </h3>

                                            <p class="section-subtitle">{{__t('Every course is designed by an expert instructor')}}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-1 offset-md-1 text-right">
                                        <div class="second-div">
                                            <a class="carousel-control-prev" href="#recommended-course-carousel" role="button" data-slide="prev">
                                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Previous</span>
                                            </a>
                                            <a class="carousel-control-next" href="#recommended-course-carousel" role="button" data-slide="next">
                                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Next</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="carousel-inner">

                                    @foreach ($featured_courses->chunk(2) as $chunk)
                                        <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                            <div class="row">
                                                @foreach ($chunk as $course)
                                                    @if($course->company == auth()->user()->company_name || $course->company == 'all')
                                                        <div class="col-md-6">
                                                            <!-- Product details -->
                                                            {!! course_card($course, 'col-md-12') !!}
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="row p-5">
                            <!-- Additional content below the carousel -->
                            <div class="col-12 text-center mt-5">
                                <div class="d-inline-block">
                                    <a href="{{route('courses')}}" class="btn bg-theme rounded-border-10 text-light">Start Learning <i class="la la-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @endif

            <div class="text-light text-center py-5">
                <div class="container py-3">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="row justify-content-center">
                                <div class="col-6 text-right">
                                    <h3 class="mb-3" style="font-size: 30px;"><b>Immerse yourself in a <br>culture of learning</b></h3>
                                    <p>
                                        Discover a diverse range of courses designed to expand your knowledge, enhance your skills and ignite your passion for lifelong learning
                                    </p>
                                </div>
                                <div class="col-6 text-left">
                                    <img class="rounded-border-6" src="{{ asset('assets/images/dive.jpg') }}" height="250" width="250" alt="">
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>


            {{--        Trending courses    --}}
            @if($featured_courses->count())
                <div style="margin-left: -55px !important; margin-right: -55px !important;" class="ml-0 mr-0 bg-opacity featured-course-section">
                    <div class="container">
                        <div class="row p-5">
                            <div id="trending-course-carousel" class="carousel slide" data-ride="carousel">
                                <div class="row mb-3">
                                    <div class="col-md-6 offset-md-3 text-center">
                                        <div class="first-div">
                                            <!-- Content of the first div -->
                                            <h3 class="section-title text-light">
                                                {{__t('Trending Courses')}}

                                            </h3>

                                            <p class="section-subtitle">{{__t('Every course is designed by an expert instructor')}}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-1 offset-md-1 text-right">
                                        <div class="second-div">
                                            <a class="carousel-control-prev" href="#trending-course-carousel" role="button" data-slide="prev">
                                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Previous</span>
                                            </a>
                                            <a class="carousel-control-next" href="#trending-course-carousel" role="button" data-slide="next">
                                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                <span class="sr-only">Next</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="carousel-inner">

                                    @foreach ($featured_courses->chunk(2) as $chunk)
                                        <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                            <div class="row">
                                                @foreach ($chunk as $course)
                                                     @if($course->company == auth()->user()->company_name || $course->company == 'all')
                                                        <div class="col-md-6">
                                                            <!-- Product details -->
                                                            {!! course_card($course, 'col-md-12') !!}
                                                        </div>
                                                     @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="row p-5">
                            <!-- Additional content below the carousel -->
                            <div class="col-12 text-center mt-5">
                                <div class="d-inline-block">
                                    <a href="{{route('courses')}}" class="btn bg-theme rounded-border-10 text-light">Start Learning <i class="la la-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @endif
        @endif


        @if(!auth()->check())
                <div class="text-light text-center py-5">
                    <div class="container py-3">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="row justify-content-center">
                                    <div class="col-2">
                                        <i><img src="{{ asset('assets/images/icons/handshake.png') }}" alt=""></i>
                                    </div>
                                    <div class="col-6 text-left">
                                        <h4 class="mb-3 mid-callto-action-subtitle">Join us on this exciting journey of
                                        </h4>
                                        <h3 class="mb-3" style="font-size: 40px;"><b>knowledge and growth</b></h3>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            <div class="featured-course-section bg-opacity" style="margin-left: -55px !important; margin-right: -55px !important; min-height: 500px;">
                <div class="row">
                    <div class="col-md-5 col-sm-12" style="min-height: 500px;">
                        <div id="myDiv" class="overlap-container  d-flex align-items-center">
                            <img class="image3" src="{{ asset('uploads/images/NOC- 01.jpg') }}" alt="Image 2">
                            <img class="image2" src="{{ asset('uploads/images/NOC-02.jpg') }}" alt="Image 3">
                            <img class="image1" src="{{ asset('uploads/images/Landing-page-01.png') }}" alt="Image 1">
                        </div>
                    </div>

                    {{--<div class="col-md-5 col-sm-12">
                        @if($featured_courses->count())
                            <div id="carouselCouresIndicators" class="p-5 carousel slide col-md-12" style="padding: 0px;" data-ride="carousel">
                                <ol class="carousel-indicators">
                                    @foreach($featured_courses as $key => $course)
                                        <li data-target="#carouselCouresIndicators" data-slide-to="{{$key}}" class="@if($key == 0) active @endif"></li>
                                    @endforeach
                                    --}}{{--<li data-target="#carouselExampleIndicators" data-slide-to="1" class=""></li>
                                    <li data-target="#carouselExampleIndicators" data-slide-to="2" class=""></li>
                                    <li data-target="#carouselExampleIndicators" data-slide-to="3" class=""></li>--}}{{--
                                </ol>
                                <div class="carousel-inner">
                                    @foreach($featured_courses as $key => $course)
                                        @if($course->company_name == auth->user->company_name)
                                            <div class="carousel-item @if($key == 0) active @endif">
                                                <div class="hero-banner" @if($course->thumbnail_url)  style="background: #d1d1d1 url('{{$course->thumbnail_url}}') no-repeat scroll center center / cover;"@endif >

                                                    <div class="container">
                                                        <div class="row">
                                                            <div class="col-md-12 col-lg-9">
                                                                <div class="hero-left-wrap">
                                                                    <h4 class="course-card-title mb-3">{{$course->title}}</h4>
                                                                    <p class="course-card-short-info mb-2 d-flex justify-content-between">
                                                                        <span><i class="la la-play-circle"></i> {{$course->total_lectures}} {{__t('lectures')}}</span>
                                                                        <span><i class="la la-signal"></i> {{course_levels($course->level)}}</span>
                                                                    </p>
                                                                </div>

                                                            </div>


                                                        </div>
                                                    </div>

                                                </div>

                                            </div>
                                        @endif
                                    @endforeach

                                    <a class="carousel-control-prev" href="#carouselCouresIndicators" role="button" data-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                        <span class="sr-only">Previous</span>
                                    </a>
                                    <a class="carousel-control-next" href="#carouselCouresIndicators" role="button" data-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                        <span class="sr-only">Next</span>
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>--}}
                    <div class="col-md-7 col-sm-12   d-flex align-items-center my-auto" style="min-height: 500px;">
                        <div class="pl-3">
                            <h2 class="mb-3 text-light">Find the perfect course for you</h2>
                            <p class="mb-3 mid-callto-action-subtitle">Discover a world of knowledge at your fingertips. Explore our vast collection of
                                <br> courses and embark on a transformative learning journey tailored just for you.
                            </p>
                            <h6>Be the ambassador of our learning culture.</h6>

                            <a href="{{route('courses')}}" class="btn btn-primary rounded-border-10 mt-3"><b>Start Learning</b></a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>


@endsection

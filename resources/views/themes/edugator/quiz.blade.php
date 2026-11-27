@extends(theme('layout-full'))

@section('content')

    @include(theme('template-part.content-navigation'), ['content' => $quiz])
    <div class="lecture-container-wrap d-flex">
        @include(theme('template-part.curriculum_item_sidebar'), ['content' => $quiz])
        <div class="lecture-container">
            <h2 class="lecture-title mb-4"> {!! $quiz->icon_html !!} {{ $title }}</h2>
            @if($isEnrolled)

                <div class="quiz-instruction-wrapper">

                    @php
                        $attempt = $auth_user->get_attempt($quiz->id);
                    @endphp

                    @if(! $attempt || $attempt->status !== 'finished')
                        <div class="assignment-header-info mb-4 p-3">
                            <h4 class="mb-4">Instructions</h4>

                            <p class="assignment-basic-info mb-2">
                                <span class="mr-4"> <i class="la la-clock"></i> <strong> Duration : </strong> {{$quiz->option('time_limit')}} Minutes </span>

                                <span class="mr-4"><i class="la la-chart-pie"></i> <strong> Total Questions : </strong> {{$quiz->option('questions_limit')}}</span>
                                <span class="mr-4"><i class="la la-check-circle"></i> <strong> Minimum Pass Score : </strong> {{$quiz->option('passing_score')}}%</span>
                            </p>

                            <p class="font-italic text-muted m-0">
                                The system will not let you finish with any questions unattempted.
                            </p>
                        </div>
                    @endif



                    @if($attempt)
                        @if($attempt->status == 'started')
                            <div class="alert alert-warning">
                                Already started
                            </div>
                            <div id="start-quiz-btn-wrapper" class="mt-5">
                                <button id="btn-start-quiz" class="btn btn-success btn-lg" data-quiz-id="{{$quiz->id}}">
                                    <i class="la la-play-circle"></i> Continue
                                </button>
                            </div>
                        @endif

                        @if($attempt->status === 'in_review')
                            <div class="bg-light-sky p-4 border d-flex quiz-submitted-alert">
                                <h1 class="mr-3">
                                    <i class="la la-info-circle"></i>
                                </h1>
                                <div>
                                    <h3>Result is in review</h3>
                                    <p>You've submitted this and result is in review, and instructor will review your result soon, after that, you can see your result.</p>
                                </div>
                            </div>
                        @endif

                        @if($attempt->status === 'finished')

                            <div class="quiz-attempt-time-wrap bg-white p-2 border mb-3">
                                <p class="mb-0">
                                    <strong><i class="la la-clock"></i> Start time:</strong> {{$attempt->created_at->format(date_time_format())}},
                                    <strong><i class="la la-clock"></i> End time:</strong> {{$attempt->ended_at?->format(date_time_format())}},
                                    <span class="text-info">
                    <strong><i class="la la-clock"></i> Time Required:</strong>
                    {{ $attempt->ended_at ? (int) $attempt->created_at->diffInMinutes($attempt->ended_at) : 0 }} {{__t('minutes')}}
                </span>
                                </p>
                            </div>

                            <div class="quiz-attempt-stats mb-3">
                                <ul class="list-group list-group-horizontal">
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Total Question</strong></p>
                                        <p class="mb-1">{{$attempt->questions_limit}}</p>
                                    </li>
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Total Score</strong></p>
                                        <p class="mb-1">{{$attempt->total_scores}}</p>
                                    </li>
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Total Answered</strong></p>
                                        <p class="mb-1">{{$attempt->total_answered}}</p>
                                    </li>
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Count on grade?</strong></p>

                                        @if($attempt->quiz_gradable)
                                            <p class="mb-1 text-success">Yes</p>
                                        @else
                                            <p class="mb-1 text-muted">No</p>
                                        @endif
                                    </li>
                                </ul>
                                <ul class="list-group list-group-horizontal">

                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Passing Score</strong></p>
                                        <p class="mb-1">
                                            @php
                                                $passing_percent = (int) $attempt->quiz->option('passing_score');

                                                $passing_score = 0;
                                                if ($passing_percent){
                                                    $passing_score = ($attempt->total_scores * $attempt->quiz->option('passing_score')) / 100;
                                                }
                                            @endphp
                                            {{$passing_score}} ({{$passing_percent}}%)
                                        </p>
                                    </li>

                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Earned Score</strong></p>
                                        <p class="mb-1">{{$attempt->earned_scores}} ({{$attempt->earned_percent}}%)</p>
                                    </li>
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Result</strong></p>
                                        @if($attempt->earned_percent >= $passing_percent)
                                            <p class="mb-1 text-success"> <strong> <i class="la la-check-circle"></i> Passed</strong> </p>
                                        @else
                                            <p class="mb-1 text-danger"> <strong> <i class="la la-exclamation-circle"></i> Failed</strong> </p>
                                        @endif
                                    </li>
                                    <li class="list-group-item">
                                        <p class="mb-2"><strong>Status</strong></p>
                                        <p class="mb-1">
                                            {!! $attempt->status_html !!}
                                        </p>
                                    </li>
                                </ul>

                            </div>


                            @php
                                $max_attempts = max(1, (int) $quiz->option('max_attempts', 1));
                                $used_attempts = \App\Models\Attempt::where('user_id', $auth_user->id)->where('quiz_id', $quiz->id)->count();
                            @endphp
                            @if($used_attempts < $max_attempts)
                                <div class="mb-3 text-center">
                                    <button id="btn-start-quiz" class="btn btn-success btn-lg" data-quiz-id="{{ $quiz->id }}"><i class="la la-redo"></i> Retake quiz ({{ $max_attempts - $used_attempts }} left)</button>
                                </div>
                            @endif

                            <div class="quiz-result-gretings">
                                @if($attempt->passed)
                                    <div class="bg-success text-white p-3 border text-center">
                                        <span class="greetings-icon"><i class="la la-trophy"></i> </span>
                                        <h2>Congratulations</h2>
                                        <h3 class="mb-3">You passed with <strong>{{$attempt->earned_scores}} ({{$attempt->earned_percent}}%)</strong> Score</h3>
                                    </div>
                                @else
                                    <div class="bg-scl-1 p-3 border text-center">
                                        <span class="greetings-icon"><i class="la la-exclamation-circle"></i> </span>
                                        <h2>Failed</h2>
                                        <h3 class="mb-3">Unfortunately, you could not pass at this time.</h3>
                                    </div>
                                @endif
                            </div>


                            @php
                                $answers = $attempt->answers()->with('question', 'question.options')->get();
                            @endphp

                            @if($answers->count())

                                <div class="attempt-given-answers-wrap">
                                    <div class="row">

                                        @foreach($answers as $answer)
                                            @php
                                                $qtype = $answer->question->type;
                                            @endphp


                                            <div class="col-md-6">
                                                <div class="view-attempted-answer border p-3 mb-3">

                                                    <p class="text-success mb-0">
                                                        <span class="badge badge-info mr-3"> <i class="la la-question-{{$qtype}}"></i> {{$qtype}}</span>

                                                        @if($answer->is_correct)
                                                            <span class="text-success"><i class="la la-check-circle"></i> Correct</span>
                                                        @endif

                                                    </p>

                                                    <p class="mt-3">
                                                        {{ $answer->question->title }}
                                                    </p>

                                                    <h4 class="text-muted">Answer</h4>

                                                    @if($qtype === 'text' || $qtype === 'textarea')
                                                        <p>{!! nl2br(e($answer->answer)) !!}</p>
                                                    @elseif($qtype === 'radio' || $qtype === 'checkbox')
                                                        @php
                                                            $options = $answer->question->options->pluck('title', 'id')->toArray()
                                                        @endphp

                                                        @if($qtype === 'radio' &&  $answer->answer)
                                                            <p class="mb-0"> <i class="la la-question-{{$qtype}}"></i>
                                                                {{\Illuminate\Support\Arr::get($options, $answer->answer)}}
                                                            </p>
                                                        @elseif($qtype === 'checkbox' &&  $answer->answer)
                                                            @foreach(json_decode($answer->answer, true) as $answeredKey)
                                                                <p class="mb-0"> <i class="la la-question-{{$qtype}}"></i> {{\Illuminate\Support\Arr::get($options, $answeredKey)}}</p>
                                                            @endforeach
                                                        @endif
                                                    @endif

                                                </div>
                                            </div>

                                        @endforeach

                                    </div>
                                </div>

                            @endif

                        @endif

                    @else
                        <div id="start-quiz-btn-wrapper" class="mt-5">
                            <button id="btn-start-quiz" class="btn btn-success btn-lg" data-quiz-id="{{$quiz->id}}">
                                <i class="la la-play-circle"></i> Start
                            </button>
                        </div>
                    @endif

                </div>

            @else
                <div class="lecture-contents-locked text-center mt-5">
                    <div class="lecture-lock-icon mb-4">
                        <i class="la la-lock"></i>
                    </div>
                    <h4 class="lecture-lock-title mb-4">{{__t('content_locked')}}</h4>
                    @if( ! auth()->check())
                        <p class="lecture-lock-desc mb-4">
                            {!! sprintf(__t('if_enrolled_login_text'), '<a href="'.route('login').'" class="open_login_modal">', '</a>') !!}
                        </p>
                    @endif
                    <a href="{{route('course', $course->slug)}}" class="btn btn-theme-primary btn-lg">Enroll in Course to Unlock</a>
                </div>
            @endif
        </div>
    </div>


@endsection


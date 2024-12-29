@extends(theme('layout-full'))

@section('content')

    @php
        $q_number = $answered->count() + 1;
        $q_limit = $attempt->questions_limit;
    @endphp

    <div class="question-top-nav py-3 px-4 bg-dark-blue text-white">
        <h4 class="m-0"><i class="la la-clipboard-list"></i> {!! $quiz->title !!}</h4>
    </div>
    <script>
        // $(document).ready(function() {
        //     var n = $('.count').html() - 1;
        //     alert(n);
        //     setInterval(function() {
        //         if (n >= 0) { $('.count').html(n--); }
        //     }, 1000);
        // });

        function mySubmitFunction(e) {
            e.preventDefault();
            var n = $('.count').html();
            // alert(n);
            // return false;
        }

    </script>

    <div class="quiz-wrap mt-4">

        <div class="container">

            <div class="row">
                <div class="col-md-2 d-flex align-items-center ">

{{--                    <iframe src="{{ route('single_quiz_timer', [$quiz->course()->slug, 50]) }}" title="description"></iframe>--}}

                    <div class="circle bg-scl-1 d-flex align-items-center " id="circle">
                        <div class="count" id="time_remaining">{{ $attempt->time_remaining }}</div>
                        <div class="l-half"></div>
                        <div class="r-half"></div>
                    </div>
                </div>
                <div class="col-md-10">

                    <div class="question-wrap">

                        <form action="{{route('quiz_attempt_url', $quiz->id)}}" onsubmit="mySubmitFunction()" method="post" class="quiz-question-submit">
                            @csrf

                            <input type="hidden" name="question_type" value="{{$question->type}}">
                            <input type="hidden" name="raihan" value="{{json_encode($question->options)}}">
                            @if($question->image_id)
                                <div class="quiz-image mb-3">
                                    <img src="{{$question->image_url->original}}" />
                                </div>
                            @endif

                            <h2 class="question-title d-flex mb-3">
                                <span><i class="la la-question-circle mr-3"></i></span>
                                <span style="display: inline-block;">{!! nl2br($question->title) !!}</span>
                            </h2>

                            <div class="question-single-wrap">
                                @if( $question->type === 'radio' || $question->type === 'checkbox')
                                    <div class="attempt-options-wrap d-flex mb-4">
                                        @foreach($question->options as $option)
                                            <div class="question-option" id="options-{{$option->id}}">
                                                <label class="{{$question->type}} m-0">
                                                    <input type="{{$question->type}}" name="questions[{{$question->id}}]{{$question->type === 'checkbox' ? '[]' : ''}}" value="{{$option->id}}"><span></span>
                                                    {{$option->title}}
                                                </label>
                                            </div>

                                        @endforeach
                                    </div>
                                @elseif($question->type === 'text' )
                                    <div class="form-group">
                                        <input type="text" class="form-control" name="questions[{{$question->id}}]" placeholder="Write your answer">
                                    </div>
                                @elseif($question->type === 'textarea')
                                    <div class="form-group">
                                        <textarea class="form-control" rows="4" name="questions[{{$question->id}}]" ></textarea>
                                        <p class="text-muted my-3"><small>Write your answer in details, you can write in multiple line</small></p>
                                    </div>
                                @endif
                            </div>


                            <button type="submit" name="question-submit-btn" class="btn btn-dark-blue btn-lg question-submit-btn">
                                @if($q_number == $q_limit)
                                    Finish <i class="la la-angle-right"></i>
                                @else
                                    Next <i class="la la-angle-right"></i>
                                @endif
                            </button>

                        </form>
                    </div>


                </div>
            </div>


        </div>
    </div>

    <!-- Animation keyframes here since JSF's SCSS ignores @keyframes -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>

    <style type="text/css">

        .center {
            position: absolute;
            top: 50%;
            left: 50%;
            margin-top: -(100 / 2)px;
            margin-left: -(100 / 2)px;
        }

        /* -- CIRCLE -- */

        .circle {
            width: 135px;
            height: 135px;
            position: relative;
            border-radius: 999px;
            box-shadow: inset 0 0 0 20px rgba(255,255,255,0.5);
        }

        .l-half, .r-half {
            float: left;
            width: 50%;
            height: 100%;
            overflow: hidden;
        }

        .l-half:before, .r-half:before {
             content: "";
             display: block;
             width: 100%;
             height: 100%;
             box-sizing: border-box;
             border: 20px solid #fff;
             -webkit-animation-duration: {{ $attempt->time_remaining }}s;
             -webkit-animation-iteration-count: 1;
             -webkit-animation-timing-function: linear;
             -webkit-animation-fill-mode: forwards;
         }



        .l-half:before {
            border-right: none;
            border-top-left-radius: 999px;
            border-bottom-left-radius: 999px;
            -webkit-transform-origin: center right;
            -webkit-animation-name: l-rotate;
        }

        .r-half:before {
            border-left: none;
            border-top-right-radius: 999px;
            border-bottom-right-radius: 999px;
            -webkit-transform-origin: center left;
            -webkit-animation-name: r-rotate;
        }

        /* -- TIMER -- */

        .count {
            position: absolute;
            width: 100%;
            line-height: 100px;
            text-align: center;
            font-weight: 800;
            font-size: ((100 - ({{ $attempt->time_remaining }} * 2)) / 2)px;
            font-family: Helvetica;
            color: #fff;
            z-index: 2;
            -webkit-animation: fadeout .5s ({{ $attempt->time_remaining }} + 1)+s 1 linear;
            -webkit-animation-fill-mode: forwards;
        }
        @-webkit-keyframes l-rotate {
            0% {
                -webkit-transform: rotate(0deg);
            }

            50% {
                -webkit-transform: rotate(-180deg);
            }

            100% {
                -webkit-transform: rotate(-180deg);
            }
        }

        @-webkit-keyframes r-rotate {
            0% {
                -webkit-transform: rotate(0deg);
            }

            50% {
                -webkit-transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(-180deg);
            }
        }

        @-webkit-keyframes fadeout {
            0% {
                opacity: 1;
            }

            100% {
                opacity: 0.5;
            }
        }

    </style>

    <script>

    </script>

    <!-- Animation keyframes here since JSF's SCSS ignores @keyframes -->

    <style type="text/css">

        @-webkit-keyframes l-rotate {
            0% { -webkit-transform: rotate(0deg); }
            50% { -webkit-transform: rotate(-180deg); }
            100% { -webkit-transform: rotate(-180deg); }
        }

        @-webkit-keyframes r-rotate {
            0% { -webkit-transform: rotate(0deg); }
            50% { -webkit-transform: rotate(0deg); }
            100% { -webkit-transform: rotate(-180deg); }
        }

        @-webkit-keyframes fadeout {
            0% { opacity: 1; }
            100% { opacity: 0.5; }
        }
    </style>

    <script>
        // $(document).ready(function() {
        //     var n = $('.count').html() - 1;
        //     setInterval(function() {
        //         if (n >= 0) { $('.count').html(n--); }
        //     }, 1000);
        // });

        const remainingTimeElement = document.getElementById('time_remaining');

        // Set the initial time in minutes
        //let minutes = ""; // Example: 5 minutes

        var timeString = "{{ $attempt->time_remaining }}";
        var timeParts = timeString.split(':');
        var minutes = parseInt(timeParts[0], 10);
        var seconds = parseInt(timeParts[1], 10);

        function updateRemainingTime() {
            if (minutes === 0 && seconds === 0) {
                clearInterval(interval);
                remainingTimeElement.textContent = "00:00";
                // Additional actions to perform when time is up
            } else {
                if (seconds === 0) {
                    minutes--;
                    seconds = 59;
                } else {
                    seconds--;
                }

                const displayMinutes = minutes.toString().padStart(2, '0');
                const displaySeconds = seconds.toString().padStart(2, '0');
                remainingTimeElement.textContent = `${displayMinutes}:${displaySeconds}`;
            }
        }

        updateRemainingTime();
        const interval = setInterval(updateRemainingTime, 1000);
    </script>



    <div id="quiz-progress">
        @for($progress = 1; $progress <= $q_limit; $progress++)
            <span class="quiz-progress-number {{$progress == $q_number ? 'active' : ''}}">{{$progress}}</span>
       @endfor
    </div>

    <div id="questionRequiredAlertModal" class="modal" role="dialog">
        <div class="modal-dialog modal-alert">
            <div class="modal-content">
                <div class="modal-body text-center">
                    <h4>You must answer the question:</h4>
                    <p>{{$question->title}}</p>
                    <button type="button" class="btn btn-info btn-wide" data-dismiss="modal">Ok</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('page-js')
    <script>
        function fetchApiData() {
            // Make an AJAX request to your API endpoint
            $.ajax({
                url: '{{ route('quiz_attempt_timer', $attempt->id) }}', // Replace with your actual API endpoint
                method: 'GET',
                success: function(data) {
                    // Update the 'api-data' element with the API response
                    console.log(data);
                    //$('#api-data').html(data);
                },
                error: function(error) {
                    console.error('API request failed:', error);
                }
            });
        }

        // Fetch data immediately on page load
        fetchApiData();

        // Set an interval to fetch data every 4 seconds
        setInterval(fetchApiData, 4000); // 4000 milliseconds = 4 seconds
    </script>
@endsection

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
        $(document).ready(function() {
            var n = $('.count').html() - 1;
            setInterval(function() {
                if (n >= 0) { $('.count').html(n--); }
            }, 1000);
        });

        function mySubmitFunction(e) {
            e.preventDefault();
            var n = $('.count').html();
            alert(n);
            return false;
        }

    </script>

    <div class="quiz-wrap mt-4">

        <div class="container">

            <div class="row">
                <div class="col-md-2 d-flex align-items-center ">
                    <div class="circle bg-scl-1">
                        <div class="count">60</div>
                        <div class="l-half"></div>
                        <div class="r-half"></div>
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
            width: 100px;
            height: 100px;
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
             -webkit-animation-duration: 60s;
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
            font-size: ((100 - (20 * 2)) / 2)px;
            font-family: Helvetica;
            color: #fff;
            z-index: 2;
            -webkit-animation: fadeout .5s (20 + 1)+s 1 linear;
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
        $(document).ready(function() {
            var n = $('.count').html() - 1;
            setInterval(function() {
                if (n >= 0) { $('.count').html(n--); }
            }, 1000);
        });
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

@extends(theme('dashboard.layout'))


@section('content')
    <style>
        .bulb {
            width: 20px;
            height: 20px;
            background-color: #06be2b;
            border-radius: 50%;
            /*margin: 50px auto;*/
            /*position: relative;*/
        }

        /* Animation */
        @keyframes blink {
            0% {
                opacity: 1;
            }
            50% {
                opacity: 0;
            }
            100% {
                opacity: 1;
            }
        }

        .blinking {
            animation: blink 1s ease-in-out infinite;
        }
    </style>

    @if( $trainingSessions->count())

        <table class="table table-bordered bg-white table-striped">

            <tr>
                <th>#</th>
                <th>{{__t('details')}}</th>
                <th>{{__t('Session Time')}}</th>
                <th>{{__t('Action')}}</th>
            </tr>


            @foreach($trainingSessions as $key => $t)
                @if(!isset($t->training_session))
                @else

                <tr>
                    <td>#</td>


                    <td>
                        <p class="mb-3">Title: <b>{{ $t->training_session->title }}</b></p>

                        <p class="mb-0 text-muted">
                            <strong>{{__t('Status')}} : </strong> <b>{{$t->status == "success"? "Attended": "pending"}}</b>
                        </p>
                        <p class="mb-0 text-muted">
{{--                            <strong>{{__t('course')}} : </strong> <a href="{{$attempt->course->url}}">{{$attempt->course->title}}</a>--}}
                        </p>
                    </td>
                    <td>
                        <p class="mb-0 text-muted">
                            <strong>{{__t('Start Time')}} : </strong> <a href="">{{$t->training_session->session_start_time}}</a>
                        </p>
                        <p class="mb-0 text-muted">
                            <strong>{{__t('End Time')}} : </strong> <a href="">{{$t->training_session->session_end_time}}</a>
                        </p>
                    </td>
                    <td class="text-center">
                        @if($t->training_session->session_start_time && $t->training_session->session_start_time)
                            @if($t->training_session->session_start_time <= now() && $t->training_session->session_end_time >= now())
                                @if($t->status != "success")
                                    <button data-attendance-id="{{ $t->id }}" class="changeAttendanceStatus btn btn-sm btn-outline-success" title="Mark As Attended">
                                        <i class="la la-lightbulb bulb blinking"></i>
                                    </button>
                                @else
                                    <p class="mb-0 text-muted">Session Attended at {{ $t->attended_at  }}</p>
                                @endif

                            @else
                                {{--                                <p class="mb-0 text-muted">Session Status: End Test2</p>--}}
                            @endif

                        @endif
                            @if($t->evaluation_status != "success")
                                <button class="btn btn-sm btn-outline-primary show-evaluation-form" title="Evaluate Session" data-session-id="{{ $t->training_session->id }}"><i class="las la-signal"></i></button>
                            @else
                                <p>Evaluation Status: {{$t->evaluation_status == "success"? "Done": "pending"}}</p>
                            @endif

                    </td>
                </tr>

                @endif

            @endforeach

        </table>

        <div id="evaluation-form-modal" class="modal">
            <div class="modal-content">
                <span id="attendance-modal-close" class="close">&times;</span>
                <div id="attendance-modal-content"></div>
            </div>
        </div>

    @else
        {!! no_data() !!}
    @endif



    <style>
        @media (min-width: 992px){
            .modal-lg, .modal-xl {
                max-width: 1017px !important;
            }
        }

    </style>



@endsection

@section('page-js')
    <script>

        // Show evaluation form
        $(document).on('click', '.show-evaluation-form', function(e) {
            //e.preventDefault();

            var $that = $(this);
            var trainingId = $that.attr('data-session-id');

            $.ajax({
                url : "{{ route('show_evaluation_form') }}?training_session_id=" + trainingId,
                type : 'GET',
                beforeSend: function () {
                    $('#evaluation-form-modal').remove();
                    $that.find('.la').addClass('loader');
                },
                success: function (response) {
                    if (response.success){
                        $('body').append(response.html);
                        // sortable_options();

                        $('#evaluation-form-modal').modal('show');
                    }
                },
                complete: function () {
                    $that.find('.la').removeClass('loader');
                }
            });
        });
        $(document).on('click', '.changeAttendanceStatus', function(e) {
            var $that = $(this);


            var attendanceId = $that.attr('data-attendance-id');

            $.ajax({
                url : "{{ route('change_attendance_status') }}?training_attendance_id=" + attendanceId,
                type : 'GET',
                success: function (response) {
                    if (response.success){
                        // $('body').append(response.html);
                        // sortable_options();
                        if(response.status == 'pending'){
                           alert("Now pending at your end!");
                        } else {
                            alert("Marked as attended!");
                            location.reload();
                        }
                    }
                },
                complete: function () {
                    // $that.find('.la').removeClass('loader');
                }
            });
        });

    </script>
@endsection

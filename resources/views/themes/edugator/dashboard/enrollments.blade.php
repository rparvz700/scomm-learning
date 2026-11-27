@extends(theme('dashboard.layout'))

@section('content')

    <div class="curriculum-top-nav d-flex bg-white mb-4 p-2 border">
        <h4 class="flex-grow-1">{{ __t('enrollment_requests') }}</h4>
    </div>

    @if($pending->count())
        <table class="table table-bordered bg-white">
            <tr>
                <th>{{ __t('student') }}</th>
                <th>{{ __t('course') }}</th>
                <th>{{ __t('requested_at') }}</th>
                <th style="width: 200px"></th>
            </tr>
            @foreach($pending as $enroll)
                <tr>
                    <td>
                        <strong>{{ $enroll->student?->name }}</strong><br>
                        <small class="text-muted">{{ $enroll->student?->email }} @if($enroll->student?->emp_id) · {{ $enroll->student->emp_id }} @endif</small>
                    </td>
                    <td>{{ $enroll->course?->title }}</td>
                    <td>{{ $enroll->enrolled_at?->format(date_time_format()) }}</td>
                    <td>
                        <form method="post" action="{{ route('enrollment_decide', $enroll->id) }}" class="d-flex">
                            @csrf
                            <button name="decision" value="approve" class="btn btn-success btn-sm mr-2"><i class="la la-check"></i> {{ __t('approve') }}</button>
                            <button name="decision" value="reject" class="btn btn-outline-danger btn-sm" onclick="return confirm('{{ __t('are_you_sure') }}')"><i class="la la-times"></i> {{ __t('reject') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>

        {{ $pending->links() }}
    @else
        {!! no_data(__t('no_pending_requests'), ' ') !!}
    @endif

@endsection

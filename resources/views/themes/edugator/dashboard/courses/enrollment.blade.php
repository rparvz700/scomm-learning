@extends(theme('dashboard.layout'))

@section('content')

    @include(theme('dashboard.courses.course_nav'))

    <form action="" method="post">
        @csrf

        <div class="row">
            <div class="col-md-8 offset-md-2 mt-4">
                <p class="text-muted mb-4">{{ __t('enrollment_help') }}</p>

                <div class="form-group row">
                    <label class="col-sm-4 col-form-label text-md-right">{{ __t('require_login') }}</label>
                    <div class="col-md-6">
                        <label class="switch">
                            <input type="checkbox" name="require_login" value="1" {{ checked(1, $course->require_login) }}>
                            <span></span>
                        </label>
                    </div>
                </div>

                <div class="form-group row">
                    <label class="col-sm-4 col-form-label text-md-right">{{ __t('require_enroll') }}</label>
                    <div class="col-md-6">
                        <label class="switch">
                            <input type="checkbox" name="require_enroll" value="1" {{ checked(1, $course->require_enroll) }}>
                            <span></span>
                        </label>
                    </div>
                </div>

                <div class="form-group row">
                    <label class="col-sm-4 col-form-label text-md-right">{{ __t('Require Approval') }}</label>
                    <div class="col-md-6">
                        <label class="switch">
                            <input type="checkbox" name="require_approval" value="1" {{ checked(1, $course->require_approval) }}>
                            <span></span>
                        </label>
                    </div>
                </div>

                <div class="form-group row">
                    <div class="col-md-6 offset-md-4">
                        <button type="submit" class="btn btn-success btn-lg">{{ __t('save') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

@endsection

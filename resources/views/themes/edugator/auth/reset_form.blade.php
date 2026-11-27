@extends('layouts.theme')

<!-- Main Content -->
@section('content')

<div class="container my-5" style="min-height: 700px">
    <div class="row">
        <div class="col-md-6 offset-md-3">
            <div class="card">

                <div class="card-body p-5">

                    <h3 class="mb-4">{{__t('reset_your_password')}}</h3>

                    @include('inc.flash_msg')

                    <form action="{{ route('password.update') }}" class="form-horizontal" method="post">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                            <label class="control-label">E-Mail Address</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required>
                            @error('email')<p class="help-block">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-group {{ $errors->has('password')? 'has-error':'' }} ">
                            <label class="control-label">{{__t('password')}}</label>

                            <input type="password" name="password" id="password" class="form-control"  placeholder="{{__t('password')}}">
                            {!! $errors->has('password')? '<p class="help-block">'.$errors->first('password').'</p>':'' !!}
                        </div>

                        <div class="form-group {{ $errors->has('password_confirmation')? 'has-error':'' }} ">
                            <label class="control-label">{{__t('confirm_password')}}</label>

                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"  placeholder="{{__t('confirm_password')}}">
                            {!! $errors->has('password_confirmation')? '<p class="help-block">'.$errors->first('password_confirmation').'</p>':'' !!}
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="la la-unlock"></i> {{__t('reset_password')}}</button>
                        </div>
                    </form>


                </div>


            </div>
        </div>
    </div>
</div>

@endsection

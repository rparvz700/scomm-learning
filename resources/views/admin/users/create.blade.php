@extends('layouts.admin')

@section('content')

    <div class="row">
        <div class="col-md-6">
            @include('inc.flash_msg')

            <form action="{{ route('add_user') }}" method="post">
                @csrf

                <div class="form-group">
                    <label for="name">{{ __a('name') }}</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>

                <div class="form-group">
                    <label for="email">E-Mail</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>

                <div class="form-group">
                    <label for="emp_id">Employee ID</label>
                    <input type="text" id="emp_id" name="emp_id" class="form-control" value="{{ old('emp_id') }}">
                </div>

                <div class="form-group">
                    <label for="company_name">Company</label>
                    <select id="company_name" name="company_name" class="form-control">
                        @foreach($companies as $key => $company)
                            <option value="{{ $key }}" {{ selected($key, old('company_name', 'scomm')) }}>{{ $company['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="user_type">Role</label>
                    <select id="user_type" name="user_type" class="form-control">
                        @foreach(\App\Models\User::ROLES as $role)
                            <option value="{{ $role }}" {{ selected($role, old('user_type', 'student')) }}>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="password">Temporary password</label>
                    <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password">
                    <small class="text-muted">The user must choose their own password at first sign in.</small>
                </div>

                <button type="submit" class="btn btn-primary">{{ __a('save') }}</button>
                <a href="{{ route('users') }}" class="btn btn-link">{{ __a('cancel') }}</a>
            </form>
        </div>
    </div>

@endsection

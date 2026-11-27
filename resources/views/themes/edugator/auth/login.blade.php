<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __t('login') }} | {{ get_option('site_title', config('app.name')) }}</title>
    <link rel="icon" type="image/png" href="{{ theme_url('favicon.png') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: linear-gradient(135deg, #26A9E0, #2B388F); }
        .login-card { width: 100%; max-width: 440px; border: 0; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
        .login-card .card-body { padding: 2.5rem; }
        .login-title { font-weight: 600; color: #2B388F; }
    </style>
</head>
<body>
<div class="container">
    <div class="card login-card mx-auto">
        <div class="card-body">
            <h3 class="login-title text-center mb-1">{{ get_option('site_title', config('app.name')) }}</h3>
            <p class="text-center text-muted mb-4">{{ __t('login') }}</p>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label for="email">{{ __t('email_address') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="form-control @error('email') is-invalid @enderror">
                    @error('email')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">{{ __t('password') }}</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="form-control @error('password') is-invalid @enderror">
                    @error('password')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <label class="form-check-label" for="remember">{{ __t('remember_me') }}</label>
                    </div>
                    <a href="{{ route('password.request') }}">{{ __t('forgot_password') }}</a>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">{{ __t('login') }}</button>

                @if(config('lms.allow_registration'))
                    <p class="text-center mt-3 mb-0">{{ __t('not_a_member') }} <a href="{{ route('register') }}">{{ __t('signup') }}</a></p>
                @endif
            </form>
        </div>
    </div>
</div>
</body>
</html>

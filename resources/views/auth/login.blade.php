@extends('layouts.frontend')

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp
@endsection

@section('content')
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5 col-lg-4">
                <div class="text-center mb-4">
                    <h2 class="fw-bold">{{ App\Models\Setting::get('site_title', 'ValPress') }}</h2>
                    <p class="text-muted">{{ __('Sign in to your account') }}</p>
                </div>
                <div class="card shadow border-0 p-3">
                    <div class="card-body">
                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">{{ __('Email Address') }}</label>
                                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="name@example.com">

                                @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label for="password" class="form-label">{{ __('Password') }}</label>
                                    @if (Route::has('password.request'))
                                        <a class="small text-decoration-none" href="{{ route('password.request') }}">
                                            {{ __('Forgot Password?') }}
                                        </a>
                                    @endif
                                </div>
                                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password" placeholder="{{ __('Enter your password') }}">

                                @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>

                                    <label class="form-check-label" for="remember">
                                        {{ __('Remember Me') }}
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary py-2 fw-bold">
                                    {{ __('Login') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if (Route::has('register') && App\Models\Setting::get('registration_enabled') == '1')
                    <div class="text-center mt-4">
                        <p class="text-muted small">
                            {{ __("Don't have an account?") }}
                            <a href="{{ route('register') }}" class="text-decoration-none fw-bold">{{ __('Register here') }}</a>
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

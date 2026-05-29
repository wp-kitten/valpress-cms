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
                    <p class="text-muted">{{ __('Reset your password') }}</p>
                </div>
                <div class="card shadow border-0 p-3">
                    <div class="card-body">
                        @if (session('status'))
                            <div class="alert alert-success small" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('password.email') }}">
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

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary py-2 fw-bold">
                                    {{ __('Send Reset Link') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="{{ route('login') }}" class="text-decoration-none small fw-bold">
                        <i class="bi bi-arrow-left me-1"></i> {{ __('Back to Login') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.frontend')

@section('title', __('403 - Forbidden') . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp
@endsection

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center py-5">
            <div class="col-md-8 text-center py-5">
                <div class="display-1 fw-bold text-danger mb-4">403</div>
                <h1 class="fw-bold mb-3">{{ __('Access Denied') }}</h1>
                <p class="lead text-muted mb-5">
                    {{ __('Sorry, you do not have permission to access this page. Please contact the site administrator if you believe this is an error.') }}
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-primary px-4 py-2">
                        <i class="bi bi-house-door me-2"></i>{{ __('Back to Home') }}
                    </a>
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-outline-primary px-4 py-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i>{{ __('Login') }}
                        </a>
                    @endguest
                    <button onclick="history.back()" class="btn btn-outline-secondary px-4 py-2">
                        <i class="bi bi-arrow-left me-2"></i>{{ __('Go Back') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

@extends('layouts.frontend')

@section('title', __('404 - Page Not Found') . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp
@endsection

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center py-5">
            <div class="col-md-8 text-center py-5">
                <div class="display-1 fw-bold text-primary mb-4">404</div>
                <h1 class="fw-bold mb-3">{{ __('Oops! Page Not Found') }}</h1>
                <p class="lead text-muted mb-5">
                    {{ __('The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.') }}
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-primary px-4 py-2">
                        <i class="bi bi-house-door me-2"></i>{{ __('Back to Home') }}
                    </a>
                    <button onclick="history.back()" class="btn btn-outline-secondary px-4 py-2">
                        <i class="bi bi-arrow-left me-2"></i>{{ __('Go Back') }}
                    </button>
                </div>

                <div class="mt-5 pt-5">
                    <h5 class="mb-3">{{ __('Try searching for something else') }}</h5>
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            @php
                                do_action('valpress_search_form', [
                                    'input_group_class' => 'input-group input-group-lg',
                                    'button_class' => 'btn-primary px-4',
                                    'placeholder' => __('Search site...')
                                ]);
                            @endphp
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

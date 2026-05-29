@extends('layouts.frontend')

@section('title', 'Home - ' . App\Models\Setting::get('site_title', 'ValPress'))

@section('valpress_head')
    {!! valpress_favicon() !!}
@endsection

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp

    <header class="home-hero">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <span class="badge rounded-pill bg-primary px-3 py-2 mb-4 text-uppercase tracking-wider small fw-bold">{{ __('Welcome to ValPress') }}</span>
                    <h1 class="display-3 hero-title text-white">
                        {{ App\Models\Setting::get('site_title', 'ValPress') }}
                    </h1>
                    <p class="lead text-light mb-5 fs-4 px-lg-5">
                        {{ App\Models\Setting::get('site_description', 'ValPress CMS — The next generation of content management. Fast, simple, and powerful.') }}
                    </p>
                    <div class="d-grid gap-3 d-sm-flex justify-content-sm-center">
                        <a href="#features" class="btn btn-primary btn-lg px-5 py-3 fw-bold shadow">{{ __('Get Started') }}</a>
                        <a href="{{ route('blog') }}" class="btn btn-outline-light btn-lg px-5 py-3 fw-bold">{{ __('Read Blog') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
@endsection

@section('content')
    <div class="container py-5" id="features">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">{{ __('Why choose ValPress?') }}</h2>
                <p class="lead text-muted">{{ __('ValPress is built for creators, by creators. We focus on performance, SEO, and an unparalleled user experience.') }}</p>
            </div>
        </div>

        <div class="row g-4 py-5">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <div class="feature-icon">
                        <i class="bi bi-lightning-charge"></i>
                    </div>
                    <h3 class="h4 fw-bold">{{ __('Blazing Performance') }}</h3>
                    <p class="text-muted">{{ __('Experience lightning-fast load times. ValPress is optimized for core web vitals and speed right out of the box.') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <div class="feature-icon text-success bg-success-subtle">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h3 class="h4 fw-bold">{{ __('Modern & Secure') }}</h3>
                    <p class="text-muted">{{ __('Built on Laravel, ValPress inherits world-class security features and the latest web technologies to keep your site safe.') }}</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <div class="feature-icon text-danger bg-danger-subtle">
                        <i class="bi bi-search"></i>
                    </div>
                    <h3 class="h4 fw-bold">{{ __('SEO Optimized') }}</h3>
                    <p class="text-muted">{{ __('Rank higher on search engines with built-in SEO tools, clean code architecture, and automated metadata management.') }}</p>
                </div>
            </div>
        </div>

        <div class="row align-items-center py-5">
            <div class="col-lg-6">
                <h2 class="display-6 fw-bold mb-4">{{ __('Manage your content with ease') }}</h2>
                <p class="mb-4">{{ __('Our intuitive dashboard and block-based editor make content creation a breeze. No more fighting with complex interfaces.') }}</p>
                <ul class="list-unstyled mb-4">
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> {{ __('Intuitive Block-based Editor') }}</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> {{ __('Powerful Media Management') }}</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> {{ __('Advanced Plugin Architecture') }}</li>
                </ul>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-dark btn-lg px-4">{{ __('Explore Admin Area') }}</a>
            </div>
            <div class="col-lg-6 mt-5 mt-lg-0">
                <img src="https://images.unsplash.com/photo-1498050108023-c5249f4df085?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80" alt="CMS Dashboard" class="img-fluid rounded-4 shadow-lg">
            </div>
        </div>
    </div>

    @if(!empty(get_the_content($post)))
        <section class="bg-light py-5">
            <div class="container">
                <div class="row">
                    <div class="col-md-10 mx-auto">
                        <div class="content card border-0 shadow-sm p-5">
                            {!! apply_filters('the_content', $post->post_content) !!}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection

@section('valpress_footer_content')
    <footer class="py-5 bg-dark text-light">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5 class="fw-bold mb-3">{{ App\Models\Setting::get('site_title', 'ValPress') }}</h5>
                    <p class="text-white-50 small">{{ App\Models\Setting::get('site_description', 'ValPress CMS — The next generation of content management. Fast, simple, and powerful.') }}</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5 class="fw-bold mb-3">{{ __('Quick Links') }}</h5>
                    <ul class="list-unstyled small">
                        <li><a href="{{ route('home') }}" class="text-white-50 text-decoration-none hover-white">{{ __('Home') }}</a></li>
                        <li><a href="{{ route('blog') }}" class="text-white-50 text-decoration-none hover-white">{{ __('Blog') }}</a></li>
                        <li><a href="{{ route('admin.dashboard') }}" class="text-white-50 text-decoration-none hover-white">{{ __('Admin') }}</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4 mb-md-0">
                    <h5 class="fw-bold mb-3">{{ __('Categories') }}</h5>
                    <ul class="list-unstyled small">
                        @php
                            $locale = app()->getLocale();
                            $footer_categories = App\Models\Category::query();
                            $footer_categories = apply_filters('valpress_filter_by_locale', $footer_categories, 'category', $locale);
                            $footer_categories = $footer_categories->get()->filter(function($cat) use ($locale) {
                                $count_query = $cat->posts()->where('post_type', 'post')->where('post_status', 'publish');
                                $count_query = apply_filters('valpress_filter_by_locale', $count_query, 'post', $locale);
                                return $count_query->count() > 0;
                            })->take(4);
                        @endphp
                        @foreach($footer_categories as $cat)
                            <li><a href="{{ route('category.show', $cat->slug) }}" class="text-white-50 text-decoration-none hover-white">{{ $cat->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-md-2">
                    <h5 class="fw-bold mb-3">{{ __('Connect') }}</h5>
                    <div class="d-flex gap-3 fs-5">
                        <a href="#" class="text-white-50 hover-white"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="text-white-50 hover-white"><i class="bi bi-github"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4 border-secondary">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start small text-white-50">
                    &copy; {{ date('Y') }} {{ App\Models\Setting::get('site_title', 'ValPress') }}. {{ __('All rights reserved.') }}
                </div>
                <div class="col-md-6 text-center text-md-end small text-white-50">
                    {{ __('Built with') }} <i class="bi bi-heart-fill text-danger"></i> {{ __('and Laravel') }}
                </div>
            </div>
        </div>
    </footer>
@endsection

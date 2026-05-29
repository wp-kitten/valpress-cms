@php
    use Illuminate\Support\Str;
    use App\Models\Setting;
@endphp
@extends('layouts.frontend')

@section('title', ($cpt->name ?? ucfirst($postType)) . ' - ' . Setting::get('site_title', 'ValPress'))

@section('valpress_head')
    {!! valpress_favicon() !!}
@endsection

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp

    <header class="blog-hero">
        <div class="container py-4">
            <div class="row align-items-center">
                <div class="col-lg-6 text-center text-lg-start">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb justify-content-center justify-content-lg-start mb-2">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-light text-decoration-none opacity-75">{{ __('Home') }}</a>
                            </li>
                            <li class="breadcrumb-item active text-white" aria-current="page">{{ $cpt->name ?? ucfirst($postType) }}</li>
                        </ol>
                    </nav>
                    <h1 class="display-4 fw-bold text-white mb-3">{{ $cpt->name ?? ucfirst($postType) }}</h1>
                    <p class="lead text-light opacity-75 mb-0">
                        {{ $cpt->description ?? __('Explore our collection of :type.', ['type' => strtolower($cpt->name ?? $postType)]) }}
                    </p>
                </div>
                @if(Setting::get($postType . '_show_newsletter', Setting::get('blog_show_newsletter', '1')) == '1')
                    <div class="col-lg-5 offset-lg-1 mt-5 mt-lg-0 d-none d-lg-block">
                        @php do_action('blog_header:newsletter'); @endphp
                    </div>
                @endif
            </div>
        </div>
    </header>
@endsection

@section('content')
    @php
        $sidebar_pos = Setting::get($postType . '_sidebar_position', Setting::get('blog_sidebar_position', 'right'));
        $archive_layout = Setting::get($postType . '_layout', Setting::get('blog_layout', 'grid'));
    @endphp
    <div class="container py-5">
        <div class="row {{ $sidebar_pos == 'left' ? 'flex-row-reverse' : '' }}">
            <div class="col-lg-8">
                <div class="row g-4">
                    @forelse($posts as $post)
                        <div class="{{ $archive_layout == 'grid' ? 'col-md-6' : 'col-12' }}">
                            <article class="card h-100 post-card shadow-sm {{ $archive_layout == 'list' ? 'flex-md-row' : '' }}">
                                <a href="{{ valpress_get_permalink($post) }}" class="{{ $archive_layout == 'list' ? 'col-md-4' : '' }}">
                                    {!! get_the_featured_image($post, 'full', [
                                        'class' => 'card-img-top ' . ($archive_layout == 'list' ? 'h-100 rounded-start' : ''),
                                        'style' => 'object-fit: cover;',
                                        'alt' => $post->post_title
                                    ]) !!}
                                </a>
                                <div class="card-body p-4 {{ $archive_layout == 'list' ? 'col-md-8' : '' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="post-categories d-flex flex-wrap gap-2">
                                            @php
                                                $locale = app()->getLocale();
                                                $cpt_categories = $post->categories()->where('post_type_id', $cpt->id);
                                                $cpt_categories = apply_filters('valpress_filter_by_locale', $cpt_categories, 'category', $locale)->get();
                                            @endphp
                                            @forelse($cpt_categories as $category)
                                                <a href="{{ route('category.show', $category->slug) }}" class="post-category">{{ $category->name }}</a>
                                            @empty
                                                {{-- <span class="post-category text-muted">{{ __('Uncategorized') }}</span> --}}
                                            @endforelse
                                        </div>
                                        <span class="post-meta"><i class="bi bi-clock me-1"></i>{{ valpress_format_date($post->created_at) }}</span>
                                    </div>
                                    <h2 class="h4 post-title">
                                        <a href="{{ valpress_get_permalink($post) }}">{{ $post->post_title }}</a>
                                    </h2>
                                    <div class="mb-3 d-flex flex-wrap gap-1">
                                        @php
                                            $cpt_tags = $post->tags()->where('post_type_id', $cpt->id);
                                            $cpt_tags = apply_filters('valpress_filter_by_locale', $cpt_tags, 'tag', $locale)->take(3)->get();
                                        @endphp
                                        @foreach($cpt_tags as $tag)
                                            <a href="{{ route('tag.show', $tag->slug) }}" class="badge bg-light text-muted text-decoration-none x-small border fw-normal">
                                                <i class="bi bi-tag me-1"></i>{{ $tag->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                    <p class="card-text text-muted mb-4 small">
                                        {{ valpress_get_post_excerpt($post, 120) }}
                                    </p>
                                    <div class="d-flex align-items-center mt-auto pt-3 border-top">
                                        <div class="flex-shrink-0">
                                            {!! valpress_get_user_avatar($post->author, 32, 'me-2') !!}
                                        </div>
                                        <div class="flex-grow-1">
                                            <span class="small fw-bold text-dark">{{ $post->author->name ?? __('Admin') }}</span>
                                        </div>
                                        <a href="{{ valpress_get_permalink($post) }}" class="btn btn-link p-0 text-primary text-decoration-none small fw-bold">
                                            {{ __('Read More') }} <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12 text-center py-5">
                            <div class="mb-4">
                                <i class="bi bi-journal-x display-1 text-muted"></i>
                            </div>
                            <h3>{{ __('No :type found', ['type' => strtolower($cpt->name ?? $postType)]) }}</h3>
                            <p class="text-muted">{{ __('We haven\'t published anything here yet. Check back soon!') }}</p>
                            <a href="{{ route('home') }}" class="btn btn-primary mt-3">{{ __('Back to Home') }}</a>
                        </div>
                    @endforelse
                </div>

                @if($posts->hasPages())
                    <nav class="mt-5 pt-4 d-flex justify-content-center">
                        {{ $posts->links() }}
                    </nav>
                @endif
            </div>

            <aside class="col-lg-4 mt-5 mt-lg-0">
                @include('partials.blog-sidebar', ['post_type' => $postType])
            </aside>
        </div>
    </div>

    @include('partials.blog-settings-modal', ['post_type' => $postType])
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

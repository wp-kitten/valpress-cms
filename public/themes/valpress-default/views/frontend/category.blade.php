@php use Illuminate\Support\Str; @endphp
@extends('layouts.frontend')

@section('title', __('Category: :name', ['name' => $category->name]) . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))

@section('valpress_head')
    {!! valpress_favicon() !!}
@endsection

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp

    <div class="category-hero">
        <div class="container text-center">
            <nav aria-label="breadcrumb" class="d-flex justify-content-center mb-3">
                <ol class="breadcrumb bg-transparent p-0 m-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white-50 text-decoration-none">{{ __('Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('blog') }}" class="text-white-50 text-decoration-none">{{ __('Blog') }}</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">{{ __('Category') }}</li>
                </ol>
            </nav>
            <h1 class="display-4 fw-bold text-white mb-3">
                {{ $category->name }}
            </h1>
            @if($category->description)
                <p class="lead text-white-50 mx-auto" style="max-width: 700px;">
                    {{ $category->description }}
                </p>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $sidebar_pos = App\Models\Setting::get('blog_sidebar_position', 'right');
        $blog_layout = App\Models\Setting::get('blog_layout', 'grid');
    @endphp
    <div class="container py-5">
        <div class="row {{ $sidebar_pos == 'left' ? 'flex-row-reverse' : '' }}">
            <div class="col-lg-8">
                @if($posts->count() > 0)
                    <div class="row g-4">
                        @foreach($posts as $post)
                            <div class="{{ $blog_layout == 'grid' ? 'col-md-6' : 'col-12' }}">
                                <article class="card h-100 post-card shadow-sm {{ $blog_layout == 'list' ? 'flex-md-row' : '' }}">
                                    <a href="{{ route('post.show', $post->post_slug) }}" class="{{ $blog_layout == 'list' ? 'col-md-4' : '' }}">
                                        {!! get_the_featured_image($post, 'full', [
                                            'class' => 'card-img-top ' . ($blog_layout == 'list' ? 'h-100 rounded-start' : ''),
                                            'style' => 'object-fit: cover;',
                                            'alt' => $post->post_title
                                        ]) !!}
                                    </a>
                                    <div class="card-body p-4 {{ $blog_layout == 'list' ? 'col-md-8' : '' }}">
                                        <div class="mb-2">
                                            <div class="post-categories d-flex flex-wrap gap-2">
                                                @forelse($post->categories as $postCat)
                                                    <a href="{{ route('category.show', $postCat->slug) }}" class="category-badge {{ $postCat->id == $category->id ? 'active-cat' : '' }}">
                                                        {{ $postCat->name }}
                                                    </a>
                                                @empty
                                                    <span class="category-badge text-muted">{{ __('Uncategorized') }}</span>
                                                @endforelse
                                            </div>
                                        </div>
                                        <h3 class="h5 card-title fw-bold mb-3">
                                            <a href="{{ route('post.show', $post->post_slug) }}" class="text-dark text-decoration-none hover-primary">
                                                {{ $post->post_title }}
                                            </a>
                                        </h3>
                                        <div class="mb-3 d-flex flex-wrap gap-1">
                                            @foreach($post->tags->take(3) as $tag_item)
                                                <a href="{{ route('tag.show', $tag_item->slug) }}" class="badge bg-light text-muted text-decoration-none x-small border fw-normal">
                                                    <i class="bi bi-tag me-1"></i>{{ $tag_item->name }}
                                                </a>
                                            @endforeach
                                        </div>
                                        <p class="card-text text-muted small mb-4">
                                            {{ valpress_get_post_excerpt($post, 120) }}
                                        </p>
                                        <div class="d-flex align-items-center mt-auto pt-3 border-top">
                                            <div class="ms-0">
                                                <p class="mb-0 small fw-bold text-dark">{{ $post->author->name ?? __('Admin') }}</p>
                                                <p class="mb-0 x-small text-muted" style="font-size: 0.75rem;">{{ valpress_format_date($post->created_at) }}</p>
                                            </div>
                                            <a href="{{ route('post.show', $post->post_slug) }}" class="ms-auto btn btn-link btn-sm p-0 text-decoration-none fw-bold hover-primary">
                                                {{ __('Read More') }} <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 d-flex justify-content-center">
                        {{ $posts->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="bi bi-folder2-open display-1 text-muted opacity-25 mb-4"></i>
                        <h2 class="fw-bold">{{ __('No posts found') }}</h2>
                        <p class="text-muted">{{ __('There are no posts in this category yet.') }}</p>
                        <a href="{{ route('blog') }}" class="btn btn-primary mt-3 px-4 py-2 fw-bold shadow-sm">
                            <i class="bi bi-arrow-left me-2"></i> {{ __('Back to Blog') }}
                        </a>
                    </div>
                @endif
            </div>

            <aside class="col-lg-4 mt-5 mt-lg-0">
                @include('partials.blog-sidebar')
            </aside>
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

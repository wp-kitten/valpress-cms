@php use Illuminate\Support\Str; @endphp
@extends('layouts.frontend')

@section('title', __('Search Results for ":query"', ['query' => $query]) . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))

@section('valpress_head')
    {!! valpress_favicon() !!}

    {{--// Add x-small class if it's missing but used in this view --}}
    <style>
        .x-small {
            font-size: 0.7rem;
        }
    </style>
@endsection

@section('valpress_header')
    @php get_navbar('inc.navbar', ['query' => $query]); @endphp

    <header class="search-hero text-white">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white-50 text-decoration-none">{{ __('Home') }}</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">{{ __('Search') }}</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">{{ __('Search Results') }}</h1>
            <p class="lead text-white-50">
                @if($posts->total() > 0)
                    {{ trans_choice('{1} Found :count result for ":query"|[2,*] Found :count results for ":query"', $posts->total(), ['count' => $posts->total(), 'query' => $query]) }}
                @else
                    {{ __('No results found for ":query"', ['query' => $query]) }}
                @endif
            </p>
        </div>
    </header>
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
                                            'style' => ($blog_layout == 'list' ? 'object-fit: cover;' : ''),
                                            'alt' => $post->post_title
                                        ]) !!}
                                    </a>
                                    <div class="card-body p-4 {{ $blog_layout == 'list' ? 'col-md-8' : '' }}">
                                        <div class="mb-2">
                                            <div class="post-categories d-flex flex-wrap gap-2 d-inline-block">
                                                @forelse($post->categories as $cat)
                                                    <a href="{{ route('category.show', $cat->slug) }}" class="badge bg-primary-subtle text-primary text-uppercase x-small fw-bold px-2 py-1 text-decoration-none hover-primary">{{ $cat->name }}</a>
                                                @empty
                                                    <span class="badge bg-light text-muted text-uppercase x-small fw-bold px-2 py-1">{{ __('Uncategorized') }}</span>
                                                @endforelse
                                            </div>
                                            <span class="text-muted small ms-2"><i class="bi bi-clock me-1"></i>{{ valpress_format_date($post->created_at) }}</span>
                                        </div>
                                        <h4 class="card-title fw-bold mb-3">
                                            <a href="{{ route('post.show', $post->post_slug) }}" class="text-dark text-decoration-none hover-primary">{{ $post->post_title }}</a>
                                        </h4>
                                        <div class="mb-3 d-flex flex-wrap gap-1">
                                            @foreach($post->tags->take(3) as $tag)
                                                <a href="{{ route('tag.show', $tag->slug) }}" class="badge bg-light text-muted text-decoration-none x-small border fw-normal">
                                                    <i class="bi bi-tag me-1"></i>{{ $tag->name }}
                                                </a>
                                            @endforeach
                                        </div>
                                        <p class="card-text text-muted small mb-4">
                                            {{ valpress_get_post_excerpt($post, 120) }}
                                        </p>
                                        <div class="d-flex align-items-center mt-auto pt-3 border-top">
                                            <div class="flex-grow-1">
                                                <small class="text-muted">{{ __('By') }}
                                                    <span class="text-dark fw-semibold">{{ $post->author->name ?? __('Admin') }}</span></small>
                                            </div>
                                            <a href="{{ route('post.show', $post->post_slug) }}" class="btn btn-link text-primary p-0 text-decoration-none fw-bold small">
                                                {{ __('Read More') }} <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="mt-5 d-flex justify-content-center">
                        {{ $posts->appends(['s' => $query])->links('pagination::bootstrap-5') }}
                    </div>
                @else
                    <div class="empty-state card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="empty-state-icon">
                                <i class="bi bi-search"></i>
                            </div>
                            <h2 class="fw-bold">{{ __('Oops! No results found') }}</h2>
                            <p class="text-muted mb-5">{{ __('We couldn\'t find anything matching your search criteria. Please try again with different keywords.') }}</p>

                            <div class="row justify-content-center">
                                <div class="col-md-8">
                                        <?php
                                        do_action( 'valpress_search_form', [
                                            'input_group_class' => 'input-group input-group-lg',
                                            'input_class' => 'border-end-0',
                                            'button_class' => 'btn-primary px-4',
                                            'icon_class' => 'me-2',
                                            'placeholder' => __( 'Search again...' ),
                                            'query' => $query,
                                            'button_text' => __( 'Search' )
                                        ] );
                                        ?>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <aside class="col-lg-4 mt-5 mt-lg-0">
                @include('partials.blog-sidebar')
            </aside>
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

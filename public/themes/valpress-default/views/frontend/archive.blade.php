@php
    use App\Core\PostType;
    use App\Models\Post;
    use App\Models\Setting;
    use Illuminate\Support\Str;

    $archive_type = $post->getMeta('_archive_post_type') ?: 'post';
    $post_type_obj = PostType::get($archive_type);
    $archive_name = $post_type_obj ? __($post_type_obj['labels']['name']) : ucfirst($archive_type);

    $postsPerPage = (int)Setting::get( 'posts_per_page', 10 );
    $locale = App::getLocale();

    $query = Post::with( ['author', 'categories', 'tags'] )
        ->where( 'post_type', $archive_type )
        ->where( 'post_status', 'publish' )
        ->where( function ( $q ) {
            $q->whereNull( 'published_at' )
                ->orWhere( 'published_at', '<=', now() );
        } );

    $query = apply_filters( 'valpress_filter_by_locale', $query, $archive_type, $locale );
    $posts = $query->latest()->paginate( $postsPerPage );
@endphp

@extends('layouts.frontend')

@section('title', $post->post_title . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))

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
                    <li class="breadcrumb-item active text-white" aria-current="page">{{ $post->post_title }}</li>
                </ol>
            </nav>
            <h1 class="display-4 fw-bold text-white mb-3">
                {{ $post->post_title }}
            </h1>
            <p class="lead text-white-50 mx-auto" style="max-width: 700px;">
                {{ __('Archive for :type', ['type' => $archive_name]) }}
            </p>
        </div>
    </div>
@endsection

@section('content')
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="row g-4">
                    @forelse($posts as $archive_item)
                        <div class="col-12">
                            <article class="card h-100 post-card shadow-sm flex-md-row">
                                @if(has_featured_image($archive_item))
                                    <a href="{{ valpress_get_permalink($archive_item) }}" class="col-md-4">
                                        {!! get_the_featured_image($archive_item, 'full', ['class' => 'card-img-top h-100 rounded-start', 'style' => 'object-fit: cover;']) !!}
                                    </a>
                                @endif
                                <div class="card-body p-4 {{ has_featured_image($archive_item) ? 'col-md-8' : 'col-12' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="post-categories d-flex flex-wrap gap-2">
                                            @forelse($archive_item->categories as $category)
                                                <a href="{{ route('category.show', $category->slug) }}" class="post-category text-decoration-none small text-primary">{{ $category->name }}</a>
                                            @empty
                                                <span class="post-category text-muted small">{{ __('Uncategorized') }}</span>
                                            @endforelse
                                        </div>
                                        <span class="post-meta small text-muted"><i class="bi bi-clock me-1"></i>{{ valpress_format_date($archive_item->created_at) }}</span>
                                    </div>
                                    <h2 class="h4 post-title">
                                        <a href="{{ valpress_get_permalink($archive_item) }}" class="text-dark text-decoration-none">{{ $archive_item->post_title }}</a>
                                    </h2>
                                    <div class="mb-3 d-flex flex-wrap gap-1">
                                        @foreach($archive_item->tags->take(3) as $tag)
                                            <a href="{{ route('tag.show', $tag->slug) }}" class="badge bg-light text-muted text-decoration-none x-small border fw-normal">
                                                <i class="bi bi-tag me-1"></i>{{ $tag->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                    <p class="card-text text-muted mb-4 small">
                                        {{ valpress_get_post_excerpt($archive_item, 160) }}
                                    </p>
                                    <div class="d-flex align-items-center mt-auto pt-3 border-top">
                                        <div class="flex-shrink-0">
                                            {!! valpress_get_user_avatar($archive_item->author, 24, 'me-2') !!}
                                        </div>
                                        <div class="flex-grow-1">
                                            <span class="small fw-bold text-dark">{{ $archive_item->author->name ?? __('Admin') }}</span>
                                        </div>
                                        <a href="{{ valpress_get_permalink($archive_item) }}" class="btn btn-sm btn-link text-primary p-0 text-decoration-none fw-bold">
                                            {{ __('Read More') }} <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12 text-center py-5">
                            <i class="bi bi-folder2-open display-1 text-muted opacity-25 mb-4"></i>
                            <h2 class="fw-bold">{{ __('No items found') }}</h2>
                            <p class="text-muted">{{ __('There are no items in this archive yet.') }}</p>
                        </div>
                    @endforelse
                </div>

                <div class="mt-5 d-flex justify-content-center">
                    {{ $posts->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

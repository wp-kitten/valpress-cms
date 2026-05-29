@php
    use App\Models\PostType as CustomPostType;
@endphp
@extends('layouts.frontend')

@section('title', $post->post_title . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))
@section('meta_description', $post->getMeta('_seo_description') ?: Str::limit(strip_tags($post->post_content), 160))

@section('valpress_head')
    {!! valpress_favicon() !!}
@endsection

@section('valpress_header')
    @php get_navbar('inc.navbar'); @endphp

    <header class="single-hero">
        <div class="container py-4">
            <div class="row">
                <div class="col-lg-10 mx-auto text-center">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb justify-content-center mb-3">
                            <li class="breadcrumb-item">
                                <a href="{{ route('home') }}" class="text-light text-decoration-none opacity-75">{{ __('Home') }}</a>
                            </li>
                            @php
                                $post_type = valpress_get_post_type($post);
                            @endphp
                            <li class="breadcrumb-item active text-white" aria-current="page">
                                @if($post_type === 'post')
                                    <a href="{{ route('blog') }}" class="text-light text-decoration-none opacity-75">{{ __('Blog') }}</a>
                                @else
                                    @php
                                        $cpt = CustomPostType::query()->where('slug', $post_type)->first();
                                        $cpt_name = $cpt ? $cpt->plural_name : ucfirst($post_type);
                                    @endphp
                                    <span class="text-light opacity-75">{{ $cpt_name }}</span>
                                @endif
                            </li>
                        </ol>
                    </nav>
                    <h1 class="display-4 fw-bold text-white mb-4">{{ $post->post_title }}</h1>

                    <div class="d-flex align-items-center justify-content-center text-white-50 gap-3 flex-wrap">
                        <div class="d-flex align-items-center">
                            {!! valpress_get_user_avatar($post->author, 32, 'me-2') !!}
                            <span>{{ $post->author->name ?? __('Admin') }}</span>
                        </div>
                        <span><i class="bi bi-calendar3 me-1"></i> {{ valpress_format_date($post->created_at) }}</span>
                        @if($post->post_views > 0)
                            <span><i class="bi bi-eye me-1"></i> {{ number_format($post->post_views) }} {{ __('views') }}</span>
                        @endif

                        @php
                            $user = auth()->user();
                            $canEdit = $user && ($user->hasRole('administrator') || ($user->hasRole('author') && $user->id === $post->author_id));
                        @endphp
                        @if($canEdit)
                            @php
                                $edit_url = valpress_get_edit_route($post->post_type, $post->id);
                            @endphp
                            <a href="{{ $edit_url }}" class="btn btn-sm btn-outline-light ms-2">
                                <i class="bi bi-pencil me-1"></i> {{ __('Edit') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </header>
@endsection

@section('content')
    <div class="container pb-5">
        <div class="row {{ $sidebar_pos == 'left' ? 'flex-row-reverse' : '' }}">
            <div class="{{ $sidebar_pos == 'none' ? 'col-lg-10 mx-auto' : 'col-lg-8' }}">
                <article class="post-content-container p-4 p-md-5 mb-5" style="word-wrap: break-word; overflow-wrap: break-word; word-break: break-word;">
                    @if(has_featured_image($post))
                        <div class="featured-image-wrapper mb-5 text-center">
                            {!! get_the_featured_image($post, 'full', ['class' => 'img-fluid rounded-4 shadow', 'alt' => $post->post_title]) !!}
                        </div>
                    @endif
                    <div class="content-body">
                        @php
                            $blocks = json_decode($post->post_content, true) ?: [];
                        @endphp

                        @if(!empty($blocks))
                            <div class="row">
                                @php
                                    $currentRowWidth = 0;
                                @endphp
                                @foreach($blocks as $block)
                                    @php
                                        $width = (int)($block['width'] ?? 12);

                                        $blockHtml = apply_filters('valpress_post_content_block_html', '', $block);
                                    @endphp
                                    @if(!empty($blockHtml))
                                        <div class="col-md-{{ $width }} mb-4 block-type-{{ $block['type'] ?? 'unknown' }}">
                                            {!! $blockHtml !!}
                                        </div>
                                    @elseif(($block['type'] ?? '') == 'heading')
                                        <div class="col-md-{{ $width }} mb-4 block-type-heading">
                                            @php
                                                $settings = $block['settings'] ?? [];
                                                $level = $settings['level'] ?? ($block['level'] ?? '3');
                                                $level = strtolower((string)$level);
                                                if (!str_starts_with($level, 'h')) { $level = 'h' . $level; }
                                                $textAlign = $settings['textAlign'] ?? 'left';
                                                $color = $settings['color'] ?? 'inherit';
                                                $style = "text-align: {$textAlign}; color: {$color};";
                                            @endphp
                                            @php
                                                echo "<{$level} class=\"mb-3\" style=\"{$style}\">" . e($block['content'] ?? '') . "</{$level}>";
                                            @endphp
                                        </div>
                                    @elseif(($block['type'] ?? '') == 'text')
                                        <div class="col-md-{{ $width }} mb-4 block-type-text">
                                            @php
                                                $settings = $block['settings'] ?? [];
                                                $textAlign = $settings['textAlign'] ?? 'left';
                                                $color = $settings['color'] ?? 'inherit';
                                                $fontSize = $settings['fontSize'] ?? 'inherit';
                                                $style = "text-align: {$textAlign}; color: {$color}; font-size: {$fontSize};";
                                            @endphp
                                            <div style="{{ $style }}">{!! nl2br(e($block['content'] ?? '')) !!}</div>
                                        </div>
                                    @elseif(($block['type'] ?? '') == 'image')
                                        <div class="col-md-{{ $width }} mb-4 block-type-image">
                                            @php
                                                $imageUrl = $block['content'] ?? '';
                                                if ($imageUrl && !str_starts_with($imageUrl, 'http')) {
                                                    $imageUrl = asset('uploads/' . ltrim($imageUrl, '/'));
                                                }
                                            @endphp
                                            <figure class="mb-4">
                                                <img src="{{ $imageUrl }}" class="img-fluid rounded shadow-sm" alt="{{ $post->post_title }}" loading="lazy">
                                                @if(!empty($block['caption']))
                                                    <figcaption class="text-center text-muted small mt-2">{{ $block['caption'] }}</figcaption>
                                                @endif
                                            </figure>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                            {!! apply_filters('the_content', '') !!}

                        @elseif($post->post_content !== '[]')
                            {!! apply_filters('the_content', $post->post_content) !!}

                        @elseif($post->post_content == '[]')
                            {!! apply_filters('the_content', '') !!}
                        @endif
                    </div>

                    @php do_action('valpress_post_single_after_content', $post); @endphp

                    @if($post->categories->count() > 0)
                        <div class="mt-5 pt-4 border-top">
                            <h5 class="fw-bold mb-3 small text-uppercase tracking-wider text-muted">{{ __('Categories') }}</h5>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($post->categories as $category)
                                    <a href="{{ route('category.show', $category->slug) }}" class="tag-badge">
                                        <i class="bi bi-folder me-1"></i>{{ $category->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($post->tags->count() > 0)
                        <div class="mt-5 pt-4 border-top">
                            <h5 class="fw-bold mb-3 small text-uppercase tracking-wider text-muted">{{ __('Tags') }}</h5>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($post->tags as $tag)
                                    <a href="{{ route('tag.show', $tag->slug) }}" class="tag-badge">
                                        <i class="bi bi-tag me-1"></i>{{ $tag->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div id="comments" class="mt-5 pt-4 border-top">
                        @php do_action('valpress_post_single_comments', $post); @endphp
                    </div>
                </article>

                <!-- Post Navigation -->
                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        @php
                            $prevQuery = App\Models\Post::query()->where('post_type', $post->post_type)->where('post_status', 'publish')->where('created_at', '<', $post->created_at);
                            $prevQuery = apply_filters('valpress_filter_by_locale', $prevQuery, 'post', App::getLocale());
                            $prevPost = $prevQuery->latest()->first();
                        @endphp
                        @if($prevPost)
                            <a href="{{ valpress_get_permalink($prevPost) }}" class="card h-100 border-0 shadow-sm text-decoration-none p-3 hover-primary">
                                <span class="text-muted small mb-1 d-block"><i class="bi bi-arrow-left me-1"></i> {{ __('Previous Post') }}</span>
                                <span class="fw-bold text-dark">{{ Str::limit($prevPost->post_title, 50) }}</span>
                            </a>
                        @endif
                    </div>
                    <div class="col-md-6 text-md-end">
                        @php
                            $nextQuery = App\Models\Post::query()->where('post_type', $post->post_type)->where('post_status', 'publish')->where('created_at', '>', $post->created_at);
                            $nextQuery = apply_filters('valpress_filter_by_locale', $nextQuery, 'post', App::getLocale());
                            $nextPost = $nextQuery->oldest()->first();
                        @endphp
                        @if($nextPost)
                            <a href="{{ valpress_get_permalink($nextPost) }}" class="card h-100 border-0 shadow-sm text-decoration-none p-3 hover-primary">
                                <span class="text-muted small mb-1 d-block">{{ __('Next Post') }} <i class="bi bi-arrow-right ms-1"></i></span>
                                <span class="fw-bold text-dark">{{ Str::limit($nextPost->post_title, 50) }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            @if($sidebar_pos !== 'none')
                <aside class="col-lg-4 mt-5 mt-lg-0">
                    @include('partials.blog-sidebar', ['post_type' => $post->post_type === 'page' ? 'blog' : $post->post_type])
                </aside>
            @endif
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

@php
    use App\Models\PostType as CustomPostType;
@endphp
@extends('layouts.frontend')

@section('title', $post->post_title . ' - ' . App\Models\Setting::get('site_title', 'ValPress'))
@section('meta_description', $post->getMeta('_seo_description') ?: Str::limit(strip_tags($post->post_content), 160))

@section('valpress_head')
    {!! valpress_favicon() !!}

    <style>
        .hover-white:hover {
            color: white !important;
        }
    </style>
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
                            <li class="breadcrumb-item active text-white" aria-current="page">{{ Str::limit($post->post_title, 30) }}</li>
                        </ol>
                    </nav>
                    <h1 class="display-4 fw-bold text-white mb-4">{{ $post->post_title }}</h1>

                    @php
                        $user = auth()->user();
                        $canEdit = $user && ($user->hasRole('administrator') || ($user->hasRole('author') && $user->id === $post->author_id));
                    @endphp
                    @if($canEdit)
                        <div class="d-flex align-items-center justify-content-center text-white-50 gap-3 flex-wrap">
                            @php
                                $edit_url = valpress_get_edit_route($post->post_type, $post->id);
                            @endphp
                            <a href="{{ $edit_url }}" class="btn btn-sm btn-outline-light ms-2">
                                <i class="bi bi-pencil me-1"></i> {{ __('Edit') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </header>
@endsection

@section('content')
    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <article class="post-content-container p-4 p-md-5 mb-5">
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
                                @foreach($blocks as $block)
                                    @php
                                        $width = (int)($block['width'] ?? 12);
                                        $blockHtml = apply_filters('valpress_post_content_block_html', '', $block);
                                    @endphp
                                    <div class="col-md-{{ $width }} mb-4 block-type-{{ $block['type'] ?? 'unknown' }}">
                                        @if(!empty($blockHtml))
                                            {!! $blockHtml !!}
                                        @elseif(($block['type'] ?? '') == 'heading')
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
                                        @elseif(($block['type'] ?? '') == 'text')
                                            @php
                                                $settings = $block['settings'] ?? [];
                                                $textAlign = $settings['textAlign'] ?? 'left';
                                                $color = $settings['color'] ?? 'inherit';
                                                $fontSize = $settings['fontSize'] ?? 'inherit';
                                                $style = "text-align: {$textAlign}; color: {$color}; font-size: {$fontSize};";
                                            @endphp
                                            <div style="{{ $style }}">{!! nl2br(e($block['content'] ?? '')) !!}</div>
                                        @elseif(($block['type'] ?? '') == 'image')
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
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif($post->post_content !== '[]')
                            {!! $post->post_content !!}
                        @endif
                    </div>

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
                </article>
            </div>
        </div>
    </div>
@endsection

@section('valpress_footer_content')
    @php do_action('valpress_footer'); @endphp
@endsection

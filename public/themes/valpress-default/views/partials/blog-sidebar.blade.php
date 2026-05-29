@section('valpress_head')
    @parent
    <style>
        .category-list li a.active {
            color: var(--bs-primary) !important;
            font-weight: 700;
        }
    </style>
@endsection

@php
    $pt = $post_type ?? 'post';
    if ($pt === 'blog') { $pt = 'post'; }

    $cpt = $cpt ?? null;
    if (!$cpt && $pt !== 'post') {
        $cpt = App\Models\PostType::where('slug', $pt)->first();
    }

    $show_search = App\Models\Setting::get($pt . '_show_search', App\Models\Setting::get('blog_show_search', '1'));
    $show_categories = App\Models\Setting::get($pt . '_show_categories', App\Models\Setting::get('blog_show_categories', '1'));
    $show_latest_posts = App\Models\Setting::get($pt . '_show_latest_posts', App\Models\Setting::get('blog_show_latest_posts', '1'));
    $show_tags = App\Models\Setting::get($pt . '_show_tags', App\Models\Setting::get('blog_show_tags', '1'));
    $show_newsletter = App\Models\Setting::get($pt . '_show_newsletter', App\Models\Setting::get('blog_show_newsletter', '1'));
@endphp

<?php do_action( 'blog_sidebar:before_content' ); ?>

    <!-- Search Widget -->
@if($show_search == '1')
    <div class="sidebar-widget">
        <h5 class="widget-title">{{ __('Search Articles') }}</h5>
            <?php
            do_action( 'valpress_search_form', [
                'input_class' => 'border-end-0 bg-light',
                'button_class' => 'btn-light border border-start-0 bg-light',
                'icon_class' => 'text-primary',
                'placeholder' => __( 'Keywords...' ),
                'query' => $query ?? ''
            ] );
            ?>
    </div>
@endif

<!-- Categories Widget -->
@if($show_categories == '1')
    <div class="sidebar-widget">
        <h5 class="widget-title">{{ __('Categories') }}</h5>
        <ul class="category-list">
            @php
                $locale = app()->getLocale();
                $pt_id = ($pt === 'post') ? 1 : ($cpt->id ?? -1);

                $category_query = App\Models\Category::query()->where('post_type_id', $pt_id);
                $category_query = apply_filters('valpress_filter_by_locale', $category_query, 'category', $locale);
                $all_categories = $category_query->get();
                $current_cat_id = isset($category) ? $category->id : null;
            @endphp
            @foreach($all_categories as $cat)
                @php
                    $count_query = $cat->posts()->where('post_type', $pt)->where('post_status', 'publish');
                    $count_query = apply_filters('valpress_filter_by_locale', $count_query, 'post', $locale);
                    $cat_posts_count = $count_query->count();
                @endphp
                @if($cat_posts_count > 0)
                    <li>
                        <a href="{{ route('category.show', $cat->slug) }}" class="{{ $current_cat_id == $cat->id ? 'text-primary fw-bold' : '' }}">
                            <span>{{ $cat->name }}</span>
                            <span class="category-count">{{ $cat_posts_count }}</span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
@endif

<!-- Recent Posts Widget -->
@if($show_latest_posts == '1')
    <div class="sidebar-widget">
        <h5 class="widget-title">{{ __('Latest Posts') }}</h5>
        @php
            $recent_posts_query = App\Models\Post::query()->where('post_type', $pt)->where('post_status', 'publish');
            if (isset($post) && $post->id) {
                $recent_posts_query->where('id', '!=', $post->id);
            }
            $recent_posts_query = apply_filters('valpress_filter_by_locale', $recent_posts_query, 'post', $locale);
            $recent_posts = $recent_posts_query->latest()->take(3)->get();
        @endphp
        @foreach($recent_posts as $recent)
            <div class="d-flex mb-3 align-items-center">
                <a href="{{ valpress_get_permalink($recent) }}" class="flex-shrink-0">
                    {!! get_the_featured_image($recent, 'thumbnail', [
                        'class' => 'rounded',
                        'width' => '64',
                        'height' => '64',
                        'style' => 'object-fit: cover;',
                        'alt' => $recent->post_title
                    ]) !!}
                </a>
                <div class="flex-grow-1 ms-3">
                    <h6 class="mb-1 small fw-bold">
                        <a href="{{ valpress_get_permalink($recent) }}" class="text-dark text-decoration-none hover-primary">{{ $recent->post_title }}</a>
                    </h6>
                    <span class="text-muted x-small d-block" style="font-size: 0.75rem;">{{ valpress_format_date($recent->created_at) }}</span>
                </div>
            </div>
        @endforeach
    </div>
@endif

<!-- Tags Cloud Widget -->
@if($show_tags == '1')
    <div class="sidebar-widget">
        <h5 class="widget-title">{{ __('Popular Tags') }}</h5>
        <div class="d-flex flex-wrap gap-2">
            @php
                $pt_id = ($pt === 'post') ? 1 : ($cpt->id ?? -1);
                $tag_query = App\Models\Tag::query()->where('post_type_id', $pt_id);
                $tag_query = apply_filters('valpress_filter_by_locale', $tag_query, 'tag', $locale);
                $all_sidebar_tags = $tag_query->get();
                $current_tag_id = isset($tag) ? $tag->id : null;
            @endphp
            @foreach($all_sidebar_tags as $t)
                @php
                    $t_count_query = $t->posts()->where('post_type', $pt)->where('post_status', 'publish');
                    $t_count_query = apply_filters('valpress_filter_by_locale', $t_count_query, 'post', $locale);
                    $tag_posts_count = $t_count_query->count();
                @endphp
                @if($tag_posts_count > 0)
                    <a href="{{ route('tag.show', $t->slug) }}" class="tag-badge {{ $current_tag_id == $t->id ? 'active-tag' : '' }}">
                        {{ $t->name }} <span class="ms-1 opacity-75">({{ $tag_posts_count }})</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
@endif

<!-- Newsletter Widget -->
@if($show_newsletter == '1')
    @php do_action('blog_sidebar:after_newsletter'); @endphp
@endif

<?php do_action( 'blog_sidebar:after_content' ); ?>

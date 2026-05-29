@php
    use App\Core\PostType;
    use App\Models\Setting;

    $post_type_obj = PostType::get($post_type ?? $post->post_type);
    $post_type_labels = $post_type_obj['labels'] ?? [];
    $singular_label = $post_type_labels['singular_name'] ?? ucfirst($post_type ?? $post->post_type);
@endphp
@extends('layouts.admin')

@section('title', ($post->exists ? __('Edit ') : __('Create ')) . __( $singular_label ) . ' - ValPress')
@section('page_title', ($post->exists ? __('Edit ') : __('Create ')) . __( $singular_label ))

@section('admin_head')
    <script>
        window.POST_LOCALE = {
            post_content_blocks: {!! !empty($post->post_content) ? json_encode(json_decode($post->post_content)) : '[]' !!},
            max_upload_size: {{ $max_upload_size = valpress_max_upload_size() }},
        };
        window.ValPressTranslations = {
            "Write your content here...": "{{ __( 'Write your content here...' ) }}",
            "Enter heading text...": "{{ __( 'Enter heading text...' ) }}",
            "Image URL or select from media library": "{{ __( 'Image URL or select from media library' ) }}",
            "Upload failed": "{{ __( 'Upload failed' ) }}",
            "Unknown error": "{{ __( 'Unknown error' ) }}",
            "Upload": "{{ __( 'Upload' ) }}",
            "File too large (max :size)": "{{ __( 'File too large (max :size)', ['size' => valpress_format_size($max_upload_size, 0)] ) }}",
            "Are you sure you want to delete this category?": "{{ __( 'Are you sure you want to delete this category?' ) }}",
            "Are you sure you want to delete this tag?": "{{ __( 'Are you sure you want to delete this tag?' ) }}",
            "Search blocks...": "{{ __( 'Search blocks...' ) }}",
            "No blocks found.": "{{ __( 'No blocks found.' ) }}",
            "Block Settings": "{{ __( 'Block Settings' ) }}",
            "Desktop": "{{ __('Desktop') }}",
            "Tablet": "{{ __('Tablet') }}",
            "Mobile": "{{ __('Mobile') }}",
            "Small Mobile": "{{ __('Small Mobile') }}",
            "Autosaved as draft.": "{{ __('Autosaved as draft.') }}",
            "Autosaved.": "{{ __('Autosaved.') }}",
            "Category Name": "{{ __('Category Name') }}",
            "Add": "{{ __('Add') }}",
            "Tag Name": "{{ __('Tag Name') }}",
            "Heading Level": "{{ __('Heading Level') }}",
            "Text Alignment": "{{ __('Text Alignment') }}",
            "Left": "{{ __('Left') }}",
            "Center": "{{ __('Center') }}",
            "Right": "{{ __('Right') }}",
            "Justify": "{{ __('Justify') }}",
            "Font Size": "{{ __('Font Size') }}",
            "Small": "{{ __('Small') }}",
            "Normal": "{{ __('Normal') }}",
            "Large": "{{ __('Large') }}",
            "Extra Large": "{{ __('Extra Large') }}",
            "Text Color": "{{ __('Text Color') }}",
            "Typography": "{{ __('Typography') }}",
            "Color": "{{ __('Color') }}",
            "Basic Content": "{{ __('Basic Content') }}",
            "Media": "{{ __('Media') }}",
            "Content Enhancement": "{{ __('Content Enhancement') }}",
            "Text": "{{ __('Text') }}",
            "Heading": "{{ __('Heading') }}",
            "Image": "{{ __('Image') }}",
            "Rich Text Block": "{{ __('Rich Text Block') }}",
            "Archive Mode Active": "{{ __('Archive Mode Active') }}",
            "This page is used as an archive. The content editor is disabled and its content will not be displayed on the frontend.": "{{ __('This page is used as an archive. The content editor is disabled and its content will not be displayed on the frontend.') }}",
        };
        window.POST_ROUTES = {
            autosave: "{{ route('admin.posts.autosave') }}",
            media_list: "{{ route('admin.media.list') }}",
            media_upload: "{{ route('admin.media.upload') }}",
            suggest_tags: "{{ route('admin.tags.suggest') }}",
            tag_ajax_store: "{{ route('admin.tags.ajaxStore') }}",
            tag_ajax_update: "/admin/tags/ajax", // Base URL for PUT/DELETE
            category_ajax_store: "{{ route('admin.categories.ajaxStore') }}",
            category_ajax_update: "/admin/categories/ajax", // Base URL for PUT/DELETE
            post_type: "{{ $post_type ?? $post->post_type }}",
        };

        document.addEventListener( 'DOMContentLoaded', function () {
            const statusSelect = document.querySelector( 'select[name="post_status"]' );
            const publishDateContainer = document.getElementById( 'published_at_container' );

            function togglePublishDate() {
                if ( statusSelect.value === 'future' ) {
                    publishDateContainer.style.display = 'block';
                }
                else {
                    publishDateContainer.style.display = 'none';
                    if ( statusSelect.value === 'publish' ) {
                        // Reset to the current time if "Published" is selected to avoid auto-scheduling in backend
                        const now = new Date();
                        now.setMinutes( now.getMinutes() - now.getTimezoneOffset() );
                        document.querySelector( 'input[name="published_at"]' ).value = now.toISOString().slice( 0, 16 );
                    }
                }
            }

            if ( statusSelect && publishDateContainer ) {
                statusSelect.addEventListener( 'change', togglePublishDate );
                togglePublishDate(); // Initial state
            }
        } );
    </script>
@endsection

@section('content')
    <form action="{{ route('admin.posts.store') }}" method="POST" id="post-editor-form">
        @csrf
        @if($post->id)
            <input type="hidden" name="id" value="{{ $post->id }}" class="js-post-id">
        @endif
        @if(request()->has('source'))
            <input type="hidden" name="source_id" value="{{ request('source') }}">
            <input type="hidden" name="lang" value="{{ request('lang') }}">
        @endif
        <input type="hidden" name="post_type" value="{{ $post_type ?? $post->post_type }}">
        <input type="hidden" name="post_content_blocks" id="post_content_blocks_hidden">

        <div class="row">
            <div class="col-md-9">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <input type="text" name="post_title" class="form-control form-control-lg me-2" placeholder="{{ __('Enter title here') }}" value="{{ $post->post_title ?? '' }}" required>
                        <div class="btn-group">
                            @php
                                $user = auth()->user();
                                $canView = $post->exists && ($post->post_status === 'publish' || ($user && (is_in_role($user, ['administrator','editor']))) || is_post_author($post, $user));
                            @endphp
                            @if($canView && $post->post_slug && $post->exists)
                                @php
                                    $viewUrl = valpress_get_permalink($post);
                                @endphp
                                <a href="{{ $viewUrl }}" class="btn btn-outline-primary" target="_blank">
                                    <i class="bi bi-box-arrow-up-right"></i> {{ __('View') }}
                                </a>
                            @endif
                            <button type="button" class="btn btn-outline-secondary" id="preview-btn">
                                <i class="bi bi-eye"></i> {{ __('Preview') }}
                            </button>
                        </div>
                    </div>
                    <div class="post-url-preview small text-muted ms-1">
                        <strong>{{ __('Permalink:') }}</strong>
                        <span id="sample-permalink">
                            {{ valpress_get_permalink($post) }}
                        </span>
                    </div>
                </div>

                @php do_action('valpress_admin_post_editor', $post->post_content) @endphp
            </div>

            <div class="col-md-3">
                <div class="card mb-3">
                    <div class="card-header">{{ __('Publish') }}</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Status') }}</label>
                            <select name="post_status" class="form-select">
                                <option value="publish" {{ ( ( $post->exists ? $post->post_status : ( old('post_status') ?? $post->post_status ) ) == 'publish' ) ? 'selected' : '' }}>
                                    {{ __('Published') }}
                                </option>
                                <option value="draft" {{ ( ( $post->exists ? $post->post_status : ( old('post_status') ?? $post->post_status ) ) == 'draft' ) ? 'selected' : '' }}>
                                    {{ __('Draft') }}
                                </option>
                                <option value="future" {{ ( ( $post->exists ? $post->post_status : ( old('post_status') ?? $post->post_status ) ) == 'future' ) ? 'selected' : '' }}>
                                    {{ __('Scheduled') }}
                                </option>
                            </select>
                        </div>
                        <div class="mb-3" id="published_at_container">
                            <label class="form-label">{{ __('Publish Date') }}</label>
                            @php
                                $default_publish_date = $post->exists ? ($post->published_at ? $post->published_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) : now()->addDay()->format('Y-m-d\TH:i');
                            @endphp
                            <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $default_publish_date) }}">
                            <div class="form-text small">{{ __('Leave as current time to publish immediately, or set a future date to schedule.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Comments') }}</label>
                            <select name="comment_status" class="form-select">
                                <option value="open" {{ ( ( $post->exists ? $post->comment_status : ( old('comment_status') ?? $post->comment_status ) ) == 'open' ) ? 'selected' : '' }}>
                                    {{ __('Open') }}
                                </option>
                                <option value="closed" {{ ( ( $post->exists ? $post->comment_status : ( old('comment_status') ?? $post->comment_status ) ) == 'closed' ) ? 'selected' : '' }}>
                                    {{ __('Closed') }}
                                </option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">{{ __('Save') }}</button>
                            @if($post->exists)
                                <button type="button" class="btn btn-outline-danger js-delete-post-edit" data-id="{{ $post->id }}" data-title="{{ addslashes($post->post_title) }}">
                                    <i class="bi bi-trash"></i></button>
                            @endif
                            @php do_action('valpress_post_editor_publish_box_actions', $post); @endphp
                        </div>
                    </div>
                </div>

                @if(($post_type ?? $post->post_type) === 'page')
                    @php
                        $is_page = true;
                    @endphp
                    <div class="card mb-3">
                        <div class="card-header">{{ __('Archive Settings') }}</div>
                        <div class="card-body">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input js-is-archive-switch" type="checkbox" name="is_archive" id="is_archive" value="1" {{ $post->getMeta('_is_archive') ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_archive">
                                    {{ __('Enable Archive Page') }}
                                </label>
                            </div>

                            <div class="archive-options {{ $post->getMeta('_is_archive') ? '' : 'd-none' }}">
                                <label class="form-label small">{{ __('Archive Post Type') }}</label>
                                <select name="archive_post_type" class="form-select form-select-sm">
                                    <option value="post" {{ $post->getMeta('_archive_post_type') === 'post' || ($is_page && !$post->getMeta('_archive_post_type')) ? 'selected' : '' }}>
                                        {{ __('Posts') }}
                                    </option>
                                    @foreach(PostType::all(true) as $type => $args)
                                        @if($type !== 'page' && $type !== 'post')
                                            <option value="{{ $type }}" {{ $post->getMeta('_archive_post_type') === $type ? 'selected' : '' }}>
                                                {{ __($args['labels']['name']) }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                <div class="form-text small mt-2">
                                    {{ __('The content of this page will be replaced by a list of posts from the selected post type.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="card mb-3">
                    <div class="card-header">{{ __('Slug') }}</div>
                    <div class="card-body">
                        <input type="text" name="post_slug" class="form-control" placeholder="{{ __('post-slug') }}" value="{{ $post->post_slug ?? '' }}">
                    </div>
                </div>

                @if(apply_filters('valpress_categories_enabled', true, $post_type ?? $post->post_type))
                    @include('admin/posts/inc/categories', [
                        'post_type' => $post_type ?? $post->post_type,
                        'categories' => $categories,
                        'post' => $post ?? null,
                    ])
                @endif
                @if(apply_filters('valpress_tags_enabled', true, $post_type ?? $post->post_type))
                    @include('admin/posts/inc/tags', [
                        'post_type' => $post_type ?? $post->post_type,
                        'tags' => $tags,
                        'post' => $post ?? null,
                    ])
                @endif

                {{--// Post Excerpt --}}
                <div class="card mb-3">
                    <div class="card-header">{{ __('Excerpt') }}</div>
                    <div class="card-body">
                        <textarea name="post_excerpt"
                                  class="form-control"
                                  rows="3"
                                  placeholder="{{ __('Provide a short description...') }}">{{ trim(apply_filters('post_excerpt', $post->post_excerpt ?? '')) }}</textarea>
                    </div>
                </div>

                {{--// SEO Settings --}}
                <div class="card mb-3">
                    <div class="card-header">{{ __('SEO Settings') }}</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('SEO Title') }}</label>
                            <input type="text" name="seo_title" class="form-control" value="{{ $post->exists ? $post->getMeta('_seo_title') : '' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('SEO Description') }}</label>
                            <textarea name="seo_description" class="form-control" rows="3">{{ $post->exists ? $post->getMeta('_seo_description') : '' }}</textarea>
                        </div>
                    </div>
                </div>

                @php do_action('valpress_post_editor_sidebar', $post->exists ? $post : (object)['post_type' => $post_type, 'id' => null]); @endphp

                @if($post->exists && $post->revisions->count() > 0)
                    <div class="card mb-3">
                        <div class="card-header">{{ __('Revisions') }}</div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                @foreach($post->revisions as $revision)
                                    <li class="list-group-item small">
                                        <i class="bi bi-clock-history"></i> {{ $revision->created_at->diffForHumans() }}
                                        <br>
                                        <span class="text-muted">{{ __('by') }} {{ $revision->author->name ?? __('Unknown') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </form>

    {{--// Autosave notification --}}
    @include('admin.posts.components.autosave-notification')

    {{--// Add Block Modal --}}
    @include('admin.posts.components.add-block-modal')

    {{--// Media Selector Modal--}}
    @include('admin.posts.components.media-selector-modal')

    {{--// Preview Modal--}}
    @include('admin.posts.components.live-preview-modal')

    @if($post->exists)
        <form id="single-delete-form" action="{{ route('admin.posts.destroy', $post->id) }}" method="POST" style="display:none;">
            @csrf
            @method('DELETE')
        </form>

        <script>
            document.querySelector( '.js-delete-post-edit' )?.addEventListener( 'click', function (e) {
                e.preventDefault();
                const title = this.getAttribute( 'data-title' );
                if ( confirm( '{{ __("Are you sure you want to delete: :title?") }}'.replace( ':title', title ) ) ) {
                    document.getElementById( 'single-delete-form' ).submit();
                }
            } );
        </script>
    @endif
@endsection

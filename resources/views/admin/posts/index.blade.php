@php
    use App\Core\PostType;
    $post_type_obj = PostType::get($post_type);
    $post_type_labels = $post_type_obj['labels'] ?? [];
@endphp
@extends('layouts.admin')

@section('title', ( $post_type_labels['name'] ?? (ucfirst($post_type) . 's') ) . ' - ValPress')
@section('page_title', $post_type_labels['name'] ?? (ucfirst($post_type) . 's'))

@section('page_actions')
    <a href="{{ route('admin.posts.create', ['post_type' => $post_type]) }}" class="btn btn-sm btn-outline-primary">{{ __('Add New') }} {{ $post_type_labels['singular_name'] ?? ucfirst($post_type) }}</a>
@endsection

@section('content')
    <form action="{{ route('admin.posts.bulk') }}" method="POST" id="bulk-actions-form">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center">
                <select name="action" class="form-select form-select-sm me-2" style="width: auto;" {{ count($posts) < 2 ? 'disabled' : '' }}>
                    <option value="">{{ __('Bulk Actions') }}</option>
                    @php
                        $bulk_actions = [];
                        if (apply_filters('valpress_post_bulk_action_delete_enabled', true, $post_type)) {
                            $bulk_actions['delete'] = __('Delete');
                        }
                        $bulk_actions = apply_filters('valpress_post_bulk_actions_dropdown_items', $bulk_actions, $post_type);
                    @endphp
                    @foreach($bulk_actions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                    @php do_action('valpress_post_bulk_actions', $post_type); @endphp
                </select>
                <button type="submit" class="btn btn-sm btn-outline-secondary me-3" {{ count($posts) < 2 ? 'disabled' : '' }}>{{ __('Apply') }}</button>

                @php
                    $locales = get_option('valpress_i18n_locales', []);
                @endphp
                @if(!empty($locales))
                    <div class="d-flex align-items-center ms-3 border-start ps-3">
                        <label class="small me-2 mb-0">{{ __('Filter by Language:') }}</label>
                        <select name="lang" class="form-select form-select-sm" style="width: auto;" onchange="this.form.action='{{ route('admin.posts.index') }}'; this.form.method='GET'; this.form.submit();">
                            @foreach($locales as $code => $name)
                                <option value="{{ $code }}" {{ request('lang', get_option('site_language', config('app.locale'))) == $code ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                            <option value="all" {{ request('lang') == 'all' ? 'selected' : '' }}>{{ __('All Languages') }}</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="d-flex align-items-center">
                @if($post_type)
                    <input type="hidden" name="post_type" value="{{ $post_type }}">
                @endif
                <div class="input-group input-group-sm">
                    <input type="text" name="s" class="form-control" placeholder="{{ __('Search...') }}" value="{{ request('s') }}" onkeypress="if(event.key === 'Enter') { event.preventDefault(); this.form.action='{{ route('admin.posts.index') }}'; this.form.method='GET'; this.form.submit(); }">
                    <button class="btn btn-outline-secondary" type="button" onclick="this.form.action='{{ route('admin.posts.index') }}'; this.form.method='GET'; this.form.submit();">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
                @if(request('s'))
                    <a href="{{ route('admin.posts.index', ['post_type' => $post_type]) }}" class="btn btn-sm btn-link text-decoration-none ms-2">{{ __('Clear') }}</a>
                @endif
            </div>
        </div>

        <div class="table-responsive bg-white p-3 border rounded shadow-sm">
            <style>
                .row-actions {
                    visibility: hidden;
                }

                .post-row:hover .row-actions {
                    visibility: visible;
                }

                .post-row td {
                    vertical-align: middle;
                    padding: 8px 8px;
                }
            </style>
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr>
                        <th scope="col" style="width: 40px;">
                            <input class="form-check-input" type="checkbox" id="select-all">
                        </th>
                        <th scope="col" style="min-width: 250px;">{{ __('Title') }}</th>
                        <th scope="col" style="width: 15%;">{{ __('Categories') }}</th>
                        <th scope="col" style="width: 15%;">{{ __('Tags') }}</th>
                        <th scope="col" style="width: 80px;" class="text-center"><i class="bi bi-chat-left-text" title="{{ __('Comments') }}"></i></th>
                        @php do_action('valpress_post_index_table_header', $post_type); @endphp
                        <th scope="col" style="width: 100px;">{{ __('Status') }}</th>
                        <th scope="col" style="width: 120px;">{{ __('Author') }}</th>
                        <th scope="col" style="width: 110px;">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($posts as $post)
                        <tr class="post-row">
                            <td>
                                <input class="form-check-input post-checkbox" type="checkbox" name="ids[]" value="{{ $post->id }}">
                            </td>
                            <td>
                                <div class="fw-bold">
                                    <a href="{{ route('admin.posts.edit', $post->id) }}" class="text-decoration-none text-dark">{{ $post->post_title }}</a>
                                </div>
                                <div class="row-actions mt-1 small">
                                    @php
                                        $user = auth()->user();
                                        $canView = $post->post_status === 'publish' ||
                                                   ($user && ($user->hasRole('administrator') || $user->hasRole('editor') || ($user->hasRole('author') && $user->id === $post->author_id)));

                                        $actions = [
                                            'edit' => sprintf('<a href="%s" class="text-secondary text-decoration-none me-2" style="font-size: 0.875rem;">%s</a>', route('admin.posts.edit', $post->id), __('Edit')),
                                        ];

                                        if ($canView && $post->post_slug) {
                                            $viewUrl = valpress_get_permalink($post);
                                            $actions['view'] = sprintf('<a href="%s" class="text-info text-decoration-none mx-2" target="_blank" style="font-size: 0.875rem;">%s</a>', $viewUrl, __('View'));
                                        }

                                        $actions['delete'] = sprintf(
                                            '<a href="#" class="text-danger text-decoration-none ms-2 js-delete-post" data-id="%d" data-title="%s" style="font-size: 0.875rem;">%s</a>',
                                            $post->id,
                                            addslashes($post->post_title),
                                            __('Delete')
                                        );

                                        $actions = apply_filters('valpress_post_row_actions', $actions, $post);
                                    @endphp

                                    @foreach($actions as $action => $link)
                                        {!! $link !!}
                                        @if(!$loop->last)
                                            <span class="text-muted">|</span>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @foreach($post->categories as $category)
                                    <a href="{{ route('admin.categories.edit', ['category' => $category->id, 'for' => $post_type]) }}" class="text-decoration-none">{{ $category->name }}</a>@if(!$loop->last)
                                        ,
                                    @endif
                                @endforeach
                                @if($post->categories->isEmpty())
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($post->tags as $tag)
                                        <a href="{{ route('admin.tags.edit', ['tag' => $tag->id, 'for' => $post_type]) }}" class="text-decoration-none small badge bg-light text-dark border">{{ $tag->name }}</a>
                                    @endforeach
                                    @if($post->tags->isEmpty())
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary rounded-pill">{{ $post->approved_comments_count ?? 0 }}</span>
                            </td>
                            @php do_action('valpress_post_index_table_row', $post); @endphp
                            <td>
                                @php
                                    $statusBadgeClass = match($post->post_status) {
                                        'publish' => 'bg-success',
                                        'draft' => 'bg-warning text-dark',
                                        'future' => 'bg-info',
                                        'private' => 'bg-secondary',
                                        default => 'bg-light text-dark'
                                    };
                                @endphp
                                <span class="badge {{ $statusBadgeClass }}">{{ ucfirst(__($post->post_status)) }}</span>
                            </td>
                            <td>{{ $post->author->name ?? __('Unknown') }}</td>
                            <td>{{ $post->created_at->format('Y/m/d') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ apply_filters('valpress_post_index_table_colspan', 8, $post_type) }}" class="text-center">{{ __('No :type found.', ['type' => $post_type_labels['name'] ?? (ucfirst($post_type) . 's')]) }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{ $posts->appends(request()->except('page'))->links() }}
    <form id="single-delete-form" action="" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    <script>
        window.VALPRESS_POST_INDEX = {
            delete_route: "{{ route('admin.posts.destroy', ':id') }}",
            lang: {
                delete_confirm: "{{ __('Are you sure you want to delete \":title\"?') }}",
                bulk_confirm: "{{ __('Are you sure you want to execute this bulk action?') }}",
                no_selection: "{{ __('Please select at least one item.') }}",
                no_action: "{{ __('Please select an action.') }}"
            }
        };
    </script>
@endsection

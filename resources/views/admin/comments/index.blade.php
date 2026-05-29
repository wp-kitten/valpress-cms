@extends('layouts.admin')

@section('title', __('Comments') . ' - ValPress')
@section('page_title', __('Comments'))

@section('content')
    <div class="row mb-3">
        <div class="col-12">
            <ul class="nav nav-pills small">
                <li class="nav-item">
                    <a class="nav-link {{ !request('status') ? 'active' : '' }}" href="{{ route('admin.comments.index') }}">
                        {{ __('All') }} <span>({{ $counts['all'] }})</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') == 'pending' ? 'active' : '' }}" href="{{ route('admin.comments.index', ['status' => 'pending']) }}">
                        {{ __('Pending') }} <span>({{ $counts['pending'] }})</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') == 'approved' ? 'active' : '' }}" href="{{ route('admin.comments.index', ['status' => 'approved']) }}">
                        {{ __('Approved') }} <span>({{ $counts['approved'] }})</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') == 'spam' ? 'active' : '' }}" href="{{ route('admin.comments.index', ['status' => 'spam']) }}">
                        {{ __('Spam') }} <span>({{ $counts['spam'] }})</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') == 'trash' ? 'active' : '' }}" href="{{ route('admin.comments.index', ['status' => 'trash']) }}">
                        {{ __('Trash') }} <span>({{ $counts['trash'] }})</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <form action="{{ route('admin.comments.bulk') }}" method="POST" id="bulk-actions-form" class="d-flex align-items-center">
            @csrf
            <select name="action" class="form-select form-select-sm me-2" style="width: auto;" {{ count($comments) < 2 ? 'disabled' : '' }}>
                <option value="">{{ __('Bulk Actions') }}</option>
                <option value="approve">{{ __('Approve') }}</option>
                <option value="unapprove">{{ __('Unapprove') }}</option>
                <option value="spam">{{ __('Mark as Spam') }}</option>
                <option value="trash">{{ __('Move to Trash') }}</option>
                @if(request('status') == 'trash')
                    <option value="restore">{{ __('Restore') }}</option>
                @endif
                @if(request('status') == 'trash' || request('status') == 'spam')
                    <option value="delete">{{ __('Delete Permanently') }}</option>
                @endif
            </select>
            <button type="submit" class="btn btn-sm btn-outline-secondary me-3" {{ count($comments) < 2 ? 'disabled' : '' }}>{{ __('Apply') }}</button>
        </form>

        <div class="d-flex align-items-center">
            <select name="post_type" class="form-select form-select-sm me-3" style="width: auto;" onchange="window.location.href='{{ route('admin.comments.index') }}?post_type=' + this.value + '{{ request('status') ? '&status=' . request('status') : '' }}'">
                <option value="">{{ __('All Post Types') }}</option>
                @foreach($postTypes as $pt)
                    <option value="{{ $pt->slug }}" {{ request('post_type') == $pt->slug ? 'selected' : '' }}>{{ $pt->name }}</option>
                @endforeach
            </select>

            <form action="{{ route('admin.comments.index') }}" method="GET" class="input-group input-group-sm">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                @if(request('post_type'))
                    <input type="hidden" name="post_type" value="{{ request('post_type') }}">
                @endif
                <input type="text" name="s" class="form-control" placeholder="{{ __('Search...') }}" value="{{ request('s') }}">
                <button class="btn btn-outline-secondary" type="submit">
                    <i class="bi bi-search"></i>
                </button>
            </form>
            @if(request('s') || request('post_type') || request('status'))
                <a href="{{ route('admin.comments.index') }}" class="btn btn-sm btn-link text-decoration-none ms-2">{{ __('Clear') }}</a>
            @endif
        </div>
    </div>

    <div class="table-responsive bg-white p-3 border rounded shadow-sm">
        <style>
            .row-actions {
                visibility: hidden;
            }

            .comment-row:hover .row-actions {
                visibility: visible;
            }

            .comment-row td {
                vertical-align: top;
                padding: 12px 8px;
            }

            .comment-avatar {
                width: 32px;
                height: 32px;
                border-radius: 50%;
                background: #eee;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                color: #666;
            }

            .status-pending {
                border-left: 4px solid #ffc107;
                background-color: #fffbef;
            }
        </style>
        <table class="table table-hover table-sm mb-0">
            <thead>
                <tr>
                    <th scope="col" style="width: 40px;">
                        <input class="form-check-input" type="checkbox" id="select-all">
                    </th>
                    <th scope="col" style="width: 20%;">{{ __('Author') }}</th>
                    <th scope="col">{{ __('Comment') }}</th>
                    <th scope="col" style="width: 15%;">{{ __('In Response To') }}</th>
                    <th scope="col" style="width: 110px;">{{ __('Submitted On') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($comments as $comment)
                    <tr class="comment-row {{ $comment->status == 'pending' ? 'status-pending' : '' }}">
                        <td>
                            <input class="form-check-input comment-checkbox" type="checkbox" name="ids[]" value="{{ $comment->id }}">
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <div class="comment-avatar">
                                    {{ strtoupper(substr($comment->author_name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $comment->author_name }}</div>
                                    @if($comment->author_url)
                                        <div class="small"><a href="{{ $comment->author_url }}" target="_blank">{{ $comment->author_url }}</a></div>
                                    @endif
                                    <div class="small text-muted">{{ $comment->author_email }}</div>
                                    <div class="small text-muted">{{ $comment->author_ip }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="comment-content mb-2">
                                {{ Str::limit($comment->content, 200) }}
                            </div>
                            <div class="row-actions">
                                <a href="{{ route('admin.comments.edit', $comment->id) }}" class="text-primary text-decoration-none btn btn-link btn-sm p-0">{{
                                __('Edit') }}</a>
                                |
                                @if($comment->status != 'approved')
                                    <form action="{{ route('admin.comments.bulk') }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Approve this comment?') }}">
                                        @csrf
                                        <input type="hidden" name="ids[]" value="{{ $comment->id }}">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-link p-0 text-success text-decoration-none btn-sm">{{ __('Approve') }}</button>
                                    </form> |
                                @else
                                    <form action="{{ route('admin.comments.bulk') }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Unapprove this comment?') }}">
                                        @csrf
                                        <input type="hidden" name="ids[]" value="{{ $comment->id }}">
                                        <input type="hidden" name="action" value="unapprove">
                                        <button type="submit" class="btn btn-link p-0 text-warning text-decoration-none btn-sm">{{ __('Unapprove') }}</button>
                                    </form> |
                                @endif

                                @if($comment->status != 'spam')
                                    <form action="{{ route('admin.comments.bulk') }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Mark this comment as spam?') }}">
                                        @csrf
                                        <input type="hidden" name="ids[]" value="{{ $comment->id }}">
                                        <input type="hidden" name="action" value="spam">
                                        <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none btn-sm">{{ __('Spam') }}</button>
                                    </form> |
                                @endif

                                @if($comment->status != 'trash')
                                    <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Move this comment to trash?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none btn-sm">{{ __('Trash') }}</button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.comments.bulk') }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Restore this comment?') }}">
                                        @csrf
                                        <input type="hidden" name="ids[]" value="{{ $comment->id }}">
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="btn btn-link p-0 text-success text-decoration-none btn-sm">{{ __('Restore')
                                        }}</button>
                                    </form> |
                                    <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="d-inline js-confirm-action" data-confirm="{{ __('Permanently delete this comment?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none btn-sm">{{ __('Delete
                                        Permanently')
                                        }}</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($comment->post)
                                <div>
                                    <a href="{{ valpress_get_permalink($comment->post) }}" target="_blank" class="text-decoration-none">{{ $comment->post->post_title }}</a>
                                </div>
                                <div class="small"><a href="{{ route('admin.posts.edit', $comment->post_id) }}">{{ __('Edit Post') }}</a></div>
                            @else
                                <span class="text-muted small">{{ __('Post not found') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="small">{{ $comment->created_at->format('Y/m/d') }}</div>
                            <div class="small text-muted">{{ $comment->created_at->format('g:i a') }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            {{ __('No comments found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $comments->withQueryString()->links() }}
    </div>

    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            const selectAll = document.getElementById( 'select-all' );
            const checkboxes = document.querySelectorAll( '.comment-checkbox' );
            const bulkForm = document.getElementById( 'bulk-actions-form' );

            if ( selectAll ) {
                selectAll.addEventListener( 'change', function () {
                    checkboxes.forEach( cb => cb.checked = selectAll.checked );
                } );
            }

            checkboxes.forEach( cb => {
                cb.addEventListener( 'change', function () {
                    const checkedCount = document.querySelectorAll( '.comment-checkbox:checked' ).length;
                    selectAll.checked = checkedCount === checkboxes.length;
                    selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                } );
            } );

            if ( bulkForm ) {
                bulkForm.addEventListener( 'submit', function (e) {
                    const action = bulkForm.querySelector( 'select[name="action"]' ).value;
                    const checkboxes = document.querySelectorAll( '.comment-checkbox:checked' );
                    const checkedCount = checkboxes.length;

                    if ( !action ) {
                        e.preventDefault();
                        alert( '{{ __("Please select an action.") }}' );
                        return;
                    }

                    if ( checkedCount === 0 ) {
                        e.preventDefault();
                        alert( '{{ __("Please select at least one comment.") }}' );
                        return;
                    }

                    // Append checked IDs to the bulk form since they are now outside
                    checkboxes.forEach( cb => {
                        const input = document.createElement( 'input' );
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = cb.value;
                        bulkForm.appendChild( input );
                    } );

                    if ( !confirm( '{{ __("Are you sure you want to execute this bulk action?") }}' ) ) {
                        e.preventDefault();
                        // Remove the added hidden inputs if cancelled
                        bulkForm.querySelectorAll( 'input[type="hidden"][name="ids[]"]' ).forEach( el => el.remove() );
                    }
                } );
            }

            document.querySelectorAll( '.js-confirm-action' ).forEach( form => {
                form.addEventListener( 'submit', function (e) {
                    const message = this.getAttribute( 'data-confirm' ) || '{{ __("Are you sure?") }}';
                    if ( !confirm( message ) ) {
                        e.preventDefault();
                    }
                } );
            } );
        } );
    </script>
@endsection

@php use App\Models\Setting; @endphp
<div class="comment-item mb-4" id="comment-{{ $comment->id }}">
    <div class="d-flex">
        <div class="flex-shrink-0">
            {!! valpress_get_user_avatar($comment, 48, 'shadow-sm') !!}
        </div>
        <div class="flex-grow-1 ms-3">
            <div class="comment-content-wrapper p-3 rounded-4 bg-light border-0 shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">{{ $comment->author_name }}</h6>
                    <span class="text-muted x-small">{{ valpress_format_datetime($comment->created_at) }}</span>
                </div>
                <div class="comment-body text-dark-50">
                    {!! nl2br(e($comment->content)) !!}
                </div>
            </div>

            <div class="comment-actions mt-2 ms-2 d-flex gap-3 align-items-center">
                @php
                    $depth = $depth ?? 1;
                    $maxDepth = (int) Setting::get('max_reply_depth', 5);
                @endphp

                @if($post->comment_status === 'open' && $depth < $maxDepth)
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary small fw-bold js-reply-comment" data-id="{{ $comment->id }}" data-author="{{ $comment->author_name }}">
                        <i class="bi bi-reply-fill me-1"></i>{{ __('Reply') }}
                    </button>
                @endif

                @php
                    $user = auth()->user();
                    $canManage = $user && ($user->hasRole('administrator') || ($user->hasRole('author') && $user->id === $post->author_id));
                @endphp

                @if($canManage)
                    <a href="{{ route('admin.comments.edit', $comment->id) }}" class="btn btn-link btn-sm p-0 text-decoration-none text-muted small">
                        <i class="bi bi-pencil me-1"></i>{{ __('Edit') }}
                    </a>
                    <form action="{{ route('admin.comments.destroy', $comment->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this comment?') }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none text-danger small">
                            <i class="bi bi-trash me-1"></i>{{ __('Delete') }}
                        </button>
                    </form>
                @endif
            </div>

            @php
                $replies = $comment->children()->where('status', 'approved')->oldest()->get();
            @endphp

            @if($replies->count() > 0)
                <div class="replies-list mt-3">
                    @foreach($replies as $reply)
                        @include('partials.comment-item', ['comment' => $reply, 'depth' => $depth + 1])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $recent_posts = $data['recent_posts'] ??[];
    $recent_comments = $data['recent_comments'] ?? [];
    $recent_pages = $data['recent_pages'] ?? [];
@endphp
<div id="activity-widget">
    @if($recent_posts->isNotEmpty())
        <div id="published-posts" class="activity-block mb-4">
            <h3>{{ __('Recently Published Posts') }}</h3>
            <ul class="activity-list">
                @foreach($recent_posts as $post)
                    <li class="activity-item">
                        <a href="{{ route('admin.posts.edit', $post->id) }}">{{ $post->post_title }}</a>
                        <span class="date">{{ ($post->published_at ?? $post->created_at)->format('M jS, g:i a') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($recent_pages->isNotEmpty())
        <div id="published-pages" class="activity-block mb-4">
            <h3>{{ __('Recently Published Pages') }}</h3>
            <ul class="activity-list">
                @foreach($recent_pages as $page)
                    <li class="activity-item">
                        <a href="{{ route('admin.posts.edit', $page->id) }}">{{ $page->post_title }}</a>
                        <span class="date">{{ ($page->published_at ?? $page->created_at)->format('M jS, g:i a') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($recent_comments->isNotEmpty())
        <div id="recent-comments" class="activity-block">
            <h3>{{ __('Recent Comments') }}</h3>
            <ul class="activity-list">
                @foreach($recent_comments as $comment)
                    <li class="activity-item flex-column align-items-start">
                        <div class="d-flex w-100 justify-content-between">
                            <span class="fw-bold">{{ $comment->author_name }}</span>
                            <span class="date">{{ $comment->created_at->format('M jS, g:i a') }}</span>
                        </div>
                        <div class="small text-muted text-truncate w-100">
                            {{ __('on') }}
                            <a href="{{ route('admin.posts.edit', $comment->post_id) }}">{{ $comment->post->post_title }}</a>
                        </div>
                        <div class="mt-1 small">
                            {{ Str::limit($comment->content, 100) }}
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($recent_posts->isEmpty() && $recent_pages->isEmpty() && $recent_comments->isEmpty())
        <p class="text-muted mb-0">{{ __('No recent activity.') }}</p>
    @endif
</div>

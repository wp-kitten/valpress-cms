@php $counts = $data['counts'] ?? []; @endphp
<ul class="at-a-glance-list">
    <li class="at-a-glance-item">
        <i class="bi bi-pin-angle"></i>
        <a href="{{ route('admin.posts.index', ['post_type' => 'post']) }}">
            {{ trans_choice(':count Post|:count Posts', $counts['post'], ['count' => $counts['post']]) }}
        </a>
    </li>
    <li class="at-a-glance-item">
        <i class="bi bi-file-earmark-text"></i>
        <a href="{{ route('admin.posts.index', ['post_type' => 'page']) }}">
            {{ trans_choice(':count Page|:count Pages', $counts['page'], ['count' => $counts['page']]) }}
        </a>
    </li>
    <li class="at-a-glance-item">
        <i class="bi bi-collection"></i>
        <a href="{{ route('admin.categories.index', ['for' => 'post']) }}">
            {{ trans_choice(':count Category|:count Categories', $counts['category'], ['count' => $counts['category']]) }}
        </a>
    </li>
    <li class="at-a-glance-item">
        <i class="bi bi-tags"></i>
        <a href="{{ route('admin.tags.index', ['for' => 'post']) }}">
            {{ trans_choice(':count Tag|:count Tags', $counts['tag'], ['count' => $counts['tag']]) }}
        </a>
    </li>
    <li class="at-a-glance-item">
        <i class="bi bi-people"></i>
        <span>
            {{ trans_choice(':count Subscriber|:count Subscribers', $counts['subscriber'], ['count' => $counts['subscriber']]) }}
        </span>
    </li>
    <li class="at-a-glance-item">
        <i class="bi bi-chat-left-dots"></i>
        <a href="{{ route('admin.settings.index', ['tab' => 'writing']) }}">
            {{ trans_choice(':count Comment Awaiting Moderation|:count Comments Awaiting Moderation', $counts['comment_pending'], ['count' => $counts['comment_pending']]) }}
        </a>
    </li>
</ul>
<p class="text-muted small mb-0">
    <i class="bi bi-info-circle me-1"></i> {{ __('ValPress is running a modern PHP stack.') }}</p>

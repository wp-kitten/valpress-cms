@php
    $comments = $post->comments()
        ->where('status', 'approved')
        ->whereNull('parent_id')
        ->latest()
        ->paginate(10);

    $totalComments = $post->comments()->where('status', 'approved')->count();
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm border-0 rounded-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm border-0 rounded-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('success') || session('error'))
    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            const commentsSection = document.getElementById( 'comments' );
            if ( commentsSection ) {
                commentsSection.scrollIntoView( { behavior: 'smooth' } );
            }
        } );
    </script>
@endif

<div class="comments-section" id="comments">
    <h4 class="fw-bold mb-4">
        {{ $totalComments }} {{ trans_choice('Comment|Comments', $totalComments) }}
    </h4>

    @if($comments->count() > 0)
        <div class="comments-list mb-5">
            @foreach($comments as $comment)
                @include('partials.comment-item', ['comment' => $comment])
            @endforeach

            <div class="d-flex justify-content-center mt-4">
                {{ $comments->links() }}
            </div>
        </div>
    @else
        <div class="alert alert-light border mb-5">
            {{ __('No comments yet. Be the first to share your thoughts!') }}
        </div>
    @endif
</div>

@if($post->comment_status === 'open')
    <div class="comment-form-container mt-5" id="respond">
        <h4 class="fw-bold mb-4">{{ __('Leave a Reply') }}</h4>

        <div id="reply-title-container" class="alert alert-info py-2 px-3 mb-3 d-none align-items-center justify-content-between">
            <span id="reply-to-text"></span>
            <button type="button" class="btn-close small" id="cancel-reply-btn"></button>
        </div>

        <form action="{{ route('comments.store', $post->id) }}" method="POST" class="comment-form">
            @csrf
            <input type="hidden" name="parent_id" id="comment-parent-id" value="">

            @if(!auth()->check())
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="author_name" class="form-label small fw-bold">{{ __('Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="author_name" id="author_name" class="form-control" required placeholder="{{ __('Your Name') }}">
                    </div>
                    <div class="col-md-6">
                        <label for="author_email" class="form-label small fw-bold">{{ __('Email') }} <span class="text-danger">*</span></label>
                        <input type="email" name="author_email" id="author_email" class="form-control" required placeholder="{{ __('Email address') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="author_url" class="form-label small fw-bold">{{ __('Website') }}</label>
                    <input type="url" name="author_url" id="author_url" class="form-control" placeholder="{{ __('https://your-website.com (optional)') }}">
                </div>
            @else
                <div class="alert alert-light border py-2 px-3 mb-3 small d-flex align-items-center gap-2">
                    <i class="bi bi-person-check text-success"></i>
                    <span>{{ __('Logged in as') }} <strong>{{ auth()->user()->name }}</strong>.</span>
                </div>
            @endif

            <div class="mb-4">
                <label for="comment-content" class="form-label small fw-bold">{{ __('Comment') }} <span class="text-danger">*</span></label>
                <textarea name="content" id="comment-content" rows="5" class="form-control" required placeholder="{{ __('Type your comment here...') }}"></textarea>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-primary px-4 rounded-pill fw-bold">
                    <i class="bi bi-send me-2"></i>{{ __('Post Comment') }}
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            const replyBtns = document.querySelectorAll( '.js-reply-comment' );
            const parentIdInput = document.getElementById( 'comment-parent-id' );
            const replyTitleContainer = document.getElementById( 'reply-title-container' );
            const replyToText = document.getElementById( 'reply-to-text' );
            const cancelReplyBtn = document.getElementById( 'cancel-reply-btn' );
            const respondSection = document.getElementById( 'respond' );

            replyBtns.forEach( btn => {
                btn.addEventListener( 'click', function () {
                    const id = this.getAttribute( 'data-id' );
                    const author = this.getAttribute( 'data-author' );

                    parentIdInput.value = id;
                    replyToText.innerHTML = `{{ __('Replying to') }} <strong>${author}</strong>`;
                    replyTitleContainer.classList.remove( 'd-none' );
                    replyTitleContainer.classList.add( 'd-flex' );

                    respondSection.scrollIntoView( { behavior: 'smooth' } );
                } );
            } );

            cancelReplyBtn.addEventListener( 'click', function () {
                parentIdInput.value = '';
                replyTitleContainer.classList.add( 'd-none' );
                replyTitleContainer.classList.remove( 'd-flex' );
            } );
        } );
    </script>
@else
    <div class="alert alert-warning mt-5 shadow-sm border-0 rounded-4">
        <i class="bi bi-info-circle me-2"></i>{{ __('Comments are closed.') }}
    </div>
@endif

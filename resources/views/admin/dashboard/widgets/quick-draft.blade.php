@php $post_types = $data['post_types'] ?? []; @endphp
<form name="post" action="{{ route('admin.posts.store') }}" method="post" id="quick-press" class="quick-draft-form">
    @csrf
    <input type="hidden" name="post_status" value="draft">
    <input type="hidden" name="comment_status" value="open">
    <div class="mb-2">
        <label for="post_type" class="form-label">{{ __('Post Type') }}</label>
        <select name="post_type" id="post_type" class="form-select">
            @foreach($post_types as $type => $args)
                <option value="{{ $type }}">{{ __($args['labels']['singular_name'] ?? $args['labels']['name']) }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-2">
        <label for="post_title" class="form-label">{{ __('ui.title') }}</label>
        <input type="text" name="post_title" class="form-control" id="post_title" autocomplete="off" placeholder="{{ __('Enter title here') }}">
    </div>
    <div class="mb-2">
        <label for="post_content_blocks" class="form-label">{{ __('Content') }}</label>
        <textarea name="post_content_blocks" id="post_content_blocks" class="form-control" rows="3" placeholder="{{ __('What’s on your mind?') }}"></textarea>
    </div>
    <div class="submit mt-4">
        <input type="submit" name="save" id="save-post" class="btn btn-primary w-100" value="{{ __('Save Draft') }}">
    </div>
</form>

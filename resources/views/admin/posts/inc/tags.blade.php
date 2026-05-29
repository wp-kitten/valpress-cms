@php
    use App\Core\PostType;$tags_enabled = apply_filters('valpress_tags_enabled', true, $post_type);
    $is_core = PostType::get($post_type)['is_core'] ?? false;
@endphp
@if($tags_enabled)
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            {{ __('Tags') }}
            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary me-1 js-suggest-tags-btn" id="suggest-tags-btn" title="{{ __('Suggest Tags') }}">
                    <i class="bi bi-magic"></i>
                </button>
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" data-bs-toggle="collapse" data-bs-target="#add-tag-form">
                    <i class="bi bi-plus-lg"></i> {{ __('Add New') }}
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="collapse mb-3" id="add-tag-form">
                <div class="input-group input-group-sm">
                    <input type="text" id="new-tag-name" class="form-control" placeholder="{{ __('Tag Name') }}">
                    <button class="btn btn-outline-primary js-add-tag-btn" type="button" id="add-tag-btn">{{ __('Add') }}</button>
                </div>
            </div>

            <div id="tag-suggestions" class="mb-3" style="display: none;">
                <label class="form-label small text-muted">{{ __('Suggestions:') }}</label>
                <div class="suggestions-list d-flex flex-wrap gap-1"></div>
            </div>

            <div id="tags-list" class="d-flex flex-wrap gap-2">
                @foreach($tags as $tag)
                    @php $selected = $post->exists && $post->tags->contains($tag->id); @endphp
                    <div class="badge {{ $selected ? 'bg-primary' : 'bg-light text-dark border' }} tag-badge d-flex align-items-center gap-1 p-2" data-id="{{ $tag->id }}" data-name="{{ $tag->name }}">
                        <span class="tag-name js-tag-select" style="cursor: default;">{{ $tag->name }}</span>
                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" class="tag-checkbox d-none" {{ $selected ? 'checked' : '' }}>
                        <div class="tag-edit-container d-none flex-grow-1 d-flex gap-1 align-items-center">
                            <input type="text" class="form-control form-control-sm tag-edit-input" value="{{ $tag->name }}" style="width: 80px; height: 22px; font-size: 0.7rem; padding: 0 4px;">
                            <button type="button" class="btn btn-success p-0 px-1 js-save-tag-edit" style="height: 22px; cursor: pointer;">
                                <i class="bi bi-check" style="font-size: 0.8rem;"></i></button>
                        </div>
                        <span class="tag-controls d-flex gap-1 ms-1">
                            <i class="bi bi-pencil js-edit-tag-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                            <i class="bi bi-x-lg js-delete-tag-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="form-text mt-2">{{ __('Click a tag to select/deselect it.') }}</div>
        </div>
    </div>
@endif

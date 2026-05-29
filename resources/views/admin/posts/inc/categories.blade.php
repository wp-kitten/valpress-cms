@php
    use App\Core\PostType;$categories_enabled = apply_filters('valpress_categories_enabled', true, $post_type);
    $is_core = PostType::get($post_type)['is_core'] ?? false;
@endphp
@if($categories_enabled)
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            {{ __('Categories') }}
            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" data-bs-toggle="collapse" data-bs-target="#add-category-form">
                <i class="bi bi-plus-lg"></i> {{ __('Add New') }}
            </button>
        </div>
        <div class="card-body">
            <div class="collapse mb-3" id="add-category-form">
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="new-category-name" class="form-control" placeholder="{{ __('Category Name') }}">
                    <button class="btn btn-outline-primary js-add-category-btn" type="button" id="add-category-btn">{{ __('Add') }}</button>
                </div>
                <select id="new-category-parent" class="form-select form-select-sm">
                    <option value="">{{ __('— Parent Category —') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div id="categories-list" class="d-flex flex-wrap gap-2">
                @foreach($categories as $category)
                    @php
                        $selected = $post->exists && $post->categories->contains($category->id);
                        if (!$post->exists && isset($default_category) && $default_category == $category->id) {
                            $selected = true;
                        }
                    @endphp
                    <div class="badge {{ $selected ? 'bg-primary' : 'bg-light text-dark border' }} category-badge d-flex align-items-center gap-1 p-2" data-id="{{ $category->id }}" data-name="{{ $category->name }}">
                        <span class="category-name js-category-select" style="cursor: default;">{{ $category->name }}</span>
                        <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="category-checkbox d-none" {{ $selected ? 'checked' : '' }}>
                        <div class="category-edit-container d-none flex-grow-1 d-flex gap-1 align-items-center">
                            <input type="text" class="form-control form-control-sm category-edit-input" value="{{ $category->name }}" style="width: 80px; height: 22px; font-size: 0.7rem; padding: 0 4px;">
                            <button type="button" class="btn btn-success p-0 px-1 js-save-category-edit" style="height: 22px; cursor: pointer;">
                                <i class="bi bi-check" style="font-size: 0.8rem;"></i></button>
                        </div>
                        <span class="category-controls d-flex gap-1 ms-1">
                            <i class="bi bi-pencil js-edit-category-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                            <i class="bi bi-x-lg js-delete-category-btn" style="font-size: 0.75rem; cursor: pointer;"></i>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="form-text mt-2">{{ __('Click a category to select/deselect it.') }}</div>
        </div>
    </div>
@endif

@php
    use App\Core\PostType;
    use App\Models\Media;

    $featuredImage = null;
    if ($post->id) {
        if (is_callable([$post, 'getMeta'])) {
            $featuredImage = $post->getMeta('_featured_image');
        } elseif (isset($post->getMeta) && is_callable($post->getMeta)) {
            $featuredImage = ($post->getMeta)('_featured_image');
        }
    }

    $displayUrl = valpress_get_featured_image_url($post);

    $post_type = valpress_get_post_type($post);
    $post_type_obj = PostType::get($post_type);
    $supports_thumbnail = in_array('thumbnail', $post_type_obj['supports'] ?? []);
    $enabled = apply_filters('valpress_featured_image_enabled', $supports_thumbnail, $post_type, $post);
@endphp

@if($enabled)
    <div class="card mb-3 featured-image-box">
        <div class="card-header d-flex justify-content-between align-items-center">
            {{ __('Featured Image') }}
            @if(has_featured_image($post))
                <button type="button" class="btn btn-sm btn-link text-danger p-0 js-remove-featured-image" title="{{ __('Remove featured image') }}">
                    <i class="bi bi-x-circle"></i>
                </button>
            @endif
        </div>
        <div class="card-body text-center">
            <input type="hidden" name="{{ $featured_image_name ?? '_featured_image' }}" id="{{ $featured_image_input_id ?? 'featured_image_input' }}" value="{{ $featuredImage }}" class="js-featured-image-input">
            <div id="featured-image-preview" class="mb-2 {{ !has_featured_image($post) ? 'd-none' : '' }}">
                @if(has_featured_image($post))
                    {!! get_the_featured_image($post, 'full', ['class' => 'img-fluid rounded shadow-sm', 'alt' => __('Featured Image Preview')]) !!}
                @endif
            </div>
            <div id="featured-image-placeholder" class="py-4 border rounded bg-light mb-2 {{ has_featured_image($post) ? 'd-none' : '' }}">
                <i class="bi bi-image text-muted display-6"></i>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm w-100 js-select-featured-image">
                {{ has_featured_image($post) ? __('Change Image') : __('Set Featured Image') }}
            </button>
        </div>
    </div>
@endif

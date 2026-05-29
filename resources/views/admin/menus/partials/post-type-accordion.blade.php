<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $slug }}">
            {{ $title }}
        </button>
    </h2>
    <div id="collapse-{{ $slug }}" class="accordion-collapse collapse" data-bs-parent="#addMenuItemsAccordion">
        <div class="accordion-body">
            <div class="list-group list-group-flush mb-3" style="max-height: 200px; overflow-y: auto;">
                @foreach($items as $item)
                    <label class="list-group-item">
                        <input class="form-check-input me-1 {{ $slug }}-checkbox" type="checkbox" data-title="{{ $item->post_title }}" data-url="{{ valpress_get_permalink($item, true) }}">
                        <span>{{ $item->post_title }}</span>
                    </label>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary add-to-menu" data-type="{{ $slug }}">{{ __('Add to Menu') }}</button>
        </div>
    </div>
</div>

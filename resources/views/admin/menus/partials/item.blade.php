<div class="menu-item-wrapper" data-id="{{ $item->id }}" data-is-custom="{{ str_starts_with($item->url, 'http') || $item->url === '#' ? '1' : '0' }}">
    <div class="menu-item-handle">
        <div class="d-flex align-items-center">
            <i class="bi bi-grip-vertical drag-handle me-2 fs-5 text-muted"></i>
            <span class="fw-bold display-title">{{ $item->title }}</span>
            <span class="badge bg-info ms-2 item-type-badge {{ $item->type === array_key_first(valpress_menu_types()) ? 'd-none' : '' }}">{{ valpress_menu_types()[$item->type] ?? ucfirst($item->type) }}</span>
        </div>
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary edit-item"><i class="bi bi-pencil"></i></button>
            <button type="button" class="btn btn-outline-danger remove-item"><i class="bi bi-trash"></i></button>
        </div>
    </div>
    <div class="item-settings card mb-3 d-none">
        <div class="card-body">
            <div class="mb-2">
                <label class="small">{{ __('Navigation Label') }}</label>
                <input type="text" class="form-control form-control-sm item-title" value="{{ $item->title }}">
            </div>
            <div class="mb-2 item-url-wrapper {{ (str_starts_with($item->url, 'http') || $item->url === '#') ? '' : 'd-none' }}">
                <label class="small">{{ __('URL') }}</label>
                <input type="text" class="form-control form-control-sm item-url" value="{{ $item->url }}">
            </div>
            <div class="mb-2">
                <label class="small">{{ __('Menu Type') }}</label>
                <select class="form-select form-select-sm item-type">
                    @foreach(valpress_menu_types() as $type => $label)
                        <option value="{{ $type }}" {{ $item->type === $type ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="menu-item-children nested-sortable">
        @if($item->children->count() > 0)
            @foreach($item->children as $child)
                @include('admin.menus.partials.item', ['item' => $child])
            @endforeach
        @endif
    </div>
</div>

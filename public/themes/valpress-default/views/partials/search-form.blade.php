<form action="{{ route('search') }}" method="GET" class="{{ $class ?? '' }}">
    <div class="{{ $input_group_class ?? 'input-group' }}">
        <input type="{{ $input_type ?? 'text' }}" name="s" class="form-control {{ $input_class ?? '' }}" placeholder="{{ $placeholder ?? __('Search...') }}"
               value="{{ $query ?? '' }}" maxlength="125" required>
        <button class="btn {{ $button_class ?? 'btn-primary' }}" type="submit">
            <i class="bi bi-search {{ $icon_class ?? '' }}"></i>{!! !empty($button_text) ? ' ' . $button_text : '' !!}
        </button>
    </div>
</form>

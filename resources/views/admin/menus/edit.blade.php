@extends('layouts.admin')

@section('title', __('Edit Menu: :name', ['name' => $menu->name]) . ' - ValPress')
@section('page_title', __('Edit Menu: :name', ['name' => $menu->name]))

@section('admin_head')
    <link rel="stylesheet" href="{{ asset('admin-resources/menus/css/menu-builder.css') }}"/>
    <script>
        window.VALPRESS_MENU_EDIT = {
            lang: {
                nav_label: "{{ __( 'Navigation Label' ) }}",
                url_label: "{{ __( 'URL' ) }}",
                menu_type: "{{ __( 'Menu Type' ) }}",
                remove_confirm: "{{ __('Are you sure you want to remove this item and all its children?') }}",
                unsaved_changes: "{{ __('You have unsaved changes to the menu items. Are you sure you want to leave?') }}",
                save_error: "{{ __('Error saving menu items.') }}"
            },
            menu_types: {!! json_encode(valpress_menu_types()) !!},
            update_url: "{{ route('admin.menus.updateItems', $menu) }}",
            csrf_token: "{{ csrf_token() }}"
        };
    </script>
@endsection


@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-white">{{ __('Menu Settings') }}</div>
                <div class="card-body">
                    <form action="{{ route('admin.menus.update', $menu) }}" method="POST" id="menu-settings-form">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">{{ __('Menu Name') }}</label>
                            <input type="text" name="name" class="form-control" value="{{ $menu->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Display Location') }}</label>
                            <select name="location" class="form-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach($locations as $loc => $details)
                                    <option value="{{ $loc }}" {{ $menu->location === $loc ? 'selected' : '' }}>{{ __($details['description']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Menu Type') }}</label>
                            <select name="type" class="form-select">
                                @foreach(valpress_menu_types() as $type => $label)
                                    <option value="{{ $type }}" {{ $menu->type === $type ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">{{ __('Save Settings') }}</button>
                    </form>
                </div>
            </div>

            <div class="accordion" id="addMenuItemsAccordion">
                {!! do_action('valpress_edit_menu_post_types') !!}

                <!-- Custom Links -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCustom">
                            {{ __('Custom Links') }}
                        </button>
                    </h2>
                    <div id="collapseCustom" class="accordion-collapse collapse show" data-bs-parent="#addMenuItemsAccordion">
                        <div class="accordion-body">
                            <div class="mb-3">
                                <label class="form-label small">{{ __('URL') }}</label>
                                <input type="text" id="custom-link-url" class="form-control form-control-sm" placeholder="https://">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">{{ __('Link Text') }}</label>
                                <input type="text" id="custom-link-title" class="form-control form-control-sm">
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="add-custom-link">{{ __('Add to Menu') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span>{{ __('Menu Structure') }}</span>
                        <small class="text-muted d-block">{{ __('Drag items to reorder and nest') }}</small>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="save-menu-items">
                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        {{ __('Save Menu Items') }}
                    </button>
                </div>
                <div class="card-body bg-light">
                    <form id="menu-items-form">
                        <input type="hidden" name="menu_structure" id="menu_structure">
                        <div id="menu-editor" class="nested-sortable">
                            @foreach($menu->items as $item)
                                @include('admin.menus.partials.item', ['item' => $item])
                            @endforeach
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="menu-toast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <span id="toast-message"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
@endsection

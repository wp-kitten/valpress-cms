<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0">{{ __('Registered Post Types') }}</h5>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addPostTypeModal">
            <i class="bi bi-plus-lg"></i> {{ __('Add New') }}
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">{{ __('ID') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Singular Name') }}</th>
                        <th>{{ __('Icon') }}</th>
                        <th>{{ __('Order') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end pe-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(App\Core\PostType::all() as $id => $args)
                        @if(!empty($args['is_core']))
                            @continue
                        @endif
                        <tr>
                            <td class="ps-4"><code>{{ $id }}</code></td>
                            <td>
                                <strong>{{ $args['labels']['name'] }}</strong>
                                @if(!empty($args['is_core']))
                                    <span class="badge bg-secondary ms-1">{{ __( 'Core' ) }}</span>
                                @endif
                            </td>
                            <td>{{ $args['labels']['singular_name'] }}</td>
                            <td><i class="bi {{ $args['menu_icon'] }}"></i>
                                <code>{{ $args['menu_icon'] }}</code></td>
                            <td>{{ $args['menu_order'] }}</td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input toggle-post-type-status" type="checkbox" data-id="{{ $id }}" {{ ($args['enabled'] ?? true) ? 'checked' : '' }}>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                @if(empty($args['is_core']))
                                    <button type="button" class="btn btn-sm btn-outline-primary edit-post-type"
                                            data-id="{{ $id }}"
                                            data-name="{{ $args['labels']['name'] }}"
                                            data-singular="{{ $args['labels']['singular_name'] }}"
                                            data-icon="{{ $args['menu_icon'] }}"
                                            data-order="{{ $args['menu_order'] }}"
                                            data-enabled="{{ ($args['enabled'] ?? true) ? '1' : '0' }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.post_types.destroy', $id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Are you sure you want to unregister this post type?') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

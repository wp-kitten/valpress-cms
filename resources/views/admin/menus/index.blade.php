@extends('layouts.admin')

@section('title', __('Menus') . ' - ValPress')
@section('page_title', __('Menus'))

@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-white">{{ __('Create Menu') }}</div>
                <div class="card-body">
                    <form action="{{ route('admin.menus.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">{{ __('Name') }}</label>
                            <input type="text" name="name" class="form-control" placeholder="{{ __('Primary Menu') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Location') }}</label>
                            <select name="location" class="form-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach($locations as $loc => $details)
                                    <option value="{{ $loc }}">{{ __($details['description']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Menu Type') }}</label>
                            <select name="type" class="form-select">
                                @foreach(valpress_menu_types() as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">{{ __('Create Menu') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white">{{ __('Manage Menus') }}</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th class="text-end pe-3">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($menus as $menu)
                                    <tr>
                                        <td class="fw-bold">{{ $menu->name }}</td>
                                        <td>
                                            @if($menu->location)
                                                <span class="badge bg-info text-dark">{{ __($locations[$menu->location]['description'] ?? $menu->location) }}</span>
                                            @else
                                                <span class="text-muted">{{ __('None') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3">
                                            <div class="btn-group">
                                                <a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil-square"></i> {{ __( 'Edit' ) }}
                                                </a>
                                                <form action="{{ route('admin.menus.destroy', $menu) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('{{ __( 'Are you sure you want to delete this menu?' ) }}')">
                                                        <i class="bi bi-trash"></i> {{ __( 'Delete' ) }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">{{ __('No menus created yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

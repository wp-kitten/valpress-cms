@extends('layouts.admin')

@section('title', __('ui.edit_role') . ' - ValPress')
@section('page_title', __('ui.edit_role'))

@section('content')
    <form action="{{ route('admin.roles.update', $role->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">{{ __('ui.name') }}</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $role->name) }}" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">{{ __('ui.role_description_help') }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">{{ __('ui.description') }}</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $role->description) }}</textarea>
                            @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 fw-bold">{{ __('ui.permissions') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @php
                                $groupedPermissions = $permissions->groupBy(function($p) {
                                    return explode('_', $p->slug)[0];
                                });
                                $rolePermissions = $role->permissions->pluck('id')->toArray();
                            @endphp

                            @foreach($groupedPermissions as $group => $perms)
                                <div class="col-md-6 mb-4">
                                    <div class="p-3 border rounded bg-light-subtle h-100">
                                        <h6 class="text-uppercase small fw-bold border-bottom pb-2 mb-3">{{ ucfirst($group) }}</h6>
                                        @foreach($perms as $permission)
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="perm_{{ $permission->id }}" {{ in_array($permission->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="perm_{{ $permission->id }}">
                                                    <span class="d-block fw-semibold">{{ $permission->name }}</span>
                                                    <small class="text-muted font-monospace">{{ $permission->slug }}</small>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-check-lg me-1"></i> {{ __('ui.update_role') }}
                        </button>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary w-100">
                            {{ __('ui.cancel') }}
                        </a>

                        @if($is_protected)
                            <div class="alert alert-info mt-3 mb-0 small border-0 shadow-sm">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                {{ __('ui.protected_role_info') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

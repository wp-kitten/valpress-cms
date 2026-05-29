@extends('layouts.admin')

@section('title', __('ui.roles') . ' - ValPress')
@section('page_title', __('ui.roles'))

@section('page_actions')
    <a href="{{ route('admin.roles.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i> {{ __('ui.add_new_role') }}
    </a>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <style>
                    .row-actions {
                        opacity: 0;
                        transition: opacity 0.2s ease-in-out;
                    }

                    tr:hover .row-actions {
                        opacity: 1;
                    }
                </style>
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3 text-uppercase small fw-bold text-muted" style="width: 30%">{{ __('ui.name') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted" style="width: 20%">{{ __('ui.slug') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted" style="width: 10%">{{ __('Users') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted" style="width: 40%">{{ __('ui.description') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles as $role)
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold mb-1">
                                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="text-decoration-none text-dark">{{ $role->name }}</a>
                                        @if(in_array($role->id, $protected_role_ids))
                                            <i class="bi bi-shield-lock-fill text-muted ms-1" title="{{ __('ui.protected_role_info') }}"></i>
                                        @endif
                                    </div>
                                    <div class="row-actions small">
                                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="text-primary text-decoration-none me-2">
                                            <i class="bi bi-pencil me-1"></i>{{ __('ui.edit') }}
                                        </a>
                                        @if(!in_array($role->id, $protected_role_ids))
                                            <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('ui.delete_role_confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link p-0 m-0 align-baseline text-danger small text-decoration-none">
                                                    <i class="bi bi-trash me-1"></i>{{ __('ui.delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="badge bg-light text-dark font-monospace border">{{ $role->slug }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="badge rounded-pill bg-info fw-normal px-3">{{ $role->users_count }}</span>
                                </td>
                                <td class="py-3 text-muted">
                                    {{ $role->description ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-people fs-1 d-block mb-3"></i>
                                        {{ __('No roles found.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

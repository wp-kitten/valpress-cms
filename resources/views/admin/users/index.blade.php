@extends('layouts.admin')

@section('title', __('ui.users') . ' - ValPress')
@section('page_title', __('ui.users'))

@section('page_actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-person-plus me-1"></i> {{ __('ui.add_new_user') }}
    </a>
@endsection

@section('content')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form action="{{ route('admin.users.index') }}" method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('ui.all_roles') }}</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->slug }}" {{ request('role') == $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm">
                        <input type="text" name="s" class="form-control" placeholder="{{ __('ui.search_users') }}" value="{{ request('s') }}">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
                @if(request('s') || request('role'))
                    <div class="col-auto">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-lg me-1"></i> {{ __('ui.clear') }}
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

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
                            <th class="ps-4 py-3 text-uppercase small fw-bold text-muted">{{ __('ui.name') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted">{{ __('ui.email_address') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted">{{ __('ui.roles') }}</th>
                            <th class="py-3 text-uppercase small fw-bold text-muted">{{ __('ui.joined') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="ps-4 py-1">
                                    <div class="fw-bold mb-1">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="text-decoration-none text-dark">{{ $user->name }}</a>
                                        @if($user->id === auth()->id())
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1 fw-normal" style="font-size: 0.7rem;">{{ __('ui.you') }}</span>
                                        @endif
                                    </div>
                                    <div class="row-actions small">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="text-primary text-decoration-none me-2">
                                            <i class="bi bi-pencil me-1"></i>{{ __('ui.edit') }}
                                        </a>
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('ui.delete_user_confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link p-0 m-0 align-baseline text-danger small text-decoration-none">
                                                    <i class="bi bi-trash me-1"></i>{{ __('ui.delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-1">{{ $user->email }}</td>
                                <td class="py-1">
                                    @foreach($user->roles as $role)
                                        <span class="badge rounded-pill bg-primary fw-normal">
                                            {{ $role->name }}
                                        </span>
                                    @endforeach
                                </td>
                                <td class="py-1 text-muted">
                                    {{ $user->created_at->format('M d, Y') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-people fs-1 d-block mb-3"></i>
                                        {{ __('No users found.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $users->appends(request()->query())->links() }}
    </div>
@endsection

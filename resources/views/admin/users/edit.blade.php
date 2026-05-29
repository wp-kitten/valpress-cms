@extends('layouts.admin')

@section('title', __('ui.edit_user') . ' - ValPress')
@section('page_title', __('ui.edit_user'))

@section('content')
    <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
        @csrf
        <div class="row">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 fw-bold">{{ __('ui.user_information') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">{{ __('ui.name') }}</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">{{ __('ui.email_address') }}</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-0">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label fw-bold">{{ __('ui.new_password') }}</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password">
                                @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text small">{{ __('ui.password_help') }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password_confirmation" class="form-label fw-bold">{{ __('ui.confirm_new_password') }}</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 fw-bold">{{ __('ui.roles') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($roles as $role)
                                <div class="col-md-4 mb-3">
                                    <div class="form-check p-2 border rounded hover-bg-light">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="roles[]" value="{{ $role->id }}" id="role_{{ $role->id }}" {{ (is_array(old('roles')) && in_array($role->id, old('roles'))) || ($user->roles->contains($role->id)) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="role_{{ $role->id }}">
                                            {{ $role->name }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('roles')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-person-check me-1"></i> {{ __('ui.update_user') }}
                        </button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100">
                            {{ __('ui.cancel') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

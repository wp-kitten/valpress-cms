@extends('layouts.admin')

@section('page_title', __('Security Settings'))

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <form action="{{ route('admin.settings.security.save') }}" method="POST">
                    @csrf
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">{{ __('Security Configuration') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <div class="d-flex align-items-center">
                                    <label for="heartbeat_logout_time" class="form-label mb-0 me-3">{{ __('Heartbeat Logout Time (minutes)') }}</label>
                                    <input type="number" name="heartbeat_logout_time" id="heartbeat_logout_time" class="form-control w-auto" style="width:
                                    80px;" value="{{ $settings['heartbeat_logout_time'] }}" min="30" max="90" required>
                                </div>
                                <div class="form-text mt-2">
                                    {{ __('Specify the inactivity time in minutes after which the user will be automatically logged out. Minimum 30, maximum
                                    90.') }}
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <label for="limit_login_attempts" class="form-label mb-0">{{ __('Limit Login Attempts') }}</label>
                                    <input type="number" name="limit_login_attempts" id="limit_login_attempts" class="form-control w-auto" value="{{ $settings['limit_login_attempts'] }}" min="3" max="20" required style="width: 80px;">
                                </div>
                                <div class="form-text mt-2">
                                    {{ __('Maximum number of failed login attempts before a temporary lockout. Minimum 3, maximum 20.') }}
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="force_https" id="force_https" value="1" {{ !empty($settings['force_https']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="force_https">{{ __('Force HTTPS') }}</label>
                                </div>
                                <div class="form-text">
                                    {{ __('Redirect all HTTP traffic to HTTPS. Ensure you have an active SSL certificate before enabling this.') }}
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="login_notification_admin" id="login_notification_admin" value="1" {{ !empty($settings['login_notification_admin']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="login_notification_admin">{{ __('Login Notification for Administrators') }}</label>
                                </div>
                                <div class="form-text">
                                    {{ __('Send an email notification to the site administrator whenever someone logs into an administrator account.') }}
                                </div>
                            </div>

                            @php do_action('admin_settings_security_fields', $settings); @endphp
                        </div>
                        <div class="card-footer bg-white py-3 text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-2"></i>{{ __('Save Settings') }}
                            </button>
                        </div>
                    </div>
                </form>

                @php do_action('admin_settings_security_after_form', $settings); @endphp
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5>{{ __('Help & Documentation') }}</h5>
                        <p class="text-muted small">
                            {{ __('These settings help keep your site secure.') }}
                        </p>
                        <hr>
                        <p class="mb-0 small text-primary">
                            <i class="bi bi-info-circle me-1"></i>
                            {{ __('As a developer, you can hook into the "admin_settings_security_fields" action to add more settings here.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

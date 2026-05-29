<!-- Administration Section -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center cursor-pointer" data-bs-toggle="collapse" data-bs-target="#section-admin">
        <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>{{ __('Administration') }}</h5>
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-outline-secondary me-2 reset-section" data-section="admin">{{ __('Reset to Default') }}</button>
            <i class="bi bi-chevron-down transition-icon"></i>
        </div>
    </div>
    <div id="section-admin" class="collapse show">
        <div class="card-body">
            <div class="mb-3 row" data-setting="admin_email">
                <label for="admin_email" class="col-sm-3 col-form-label fw-bold">
                    {{ __('Admin Email Address') }}
                    <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('This address is used for admin purposes, like notifications.') }}"></i>
                </label>
                <div class="col-sm-9">
                    <input type="email" class="form-control" id="admin_email" name="admin_email" value="{{ $settings['admin_email'] }}" data-default="admin@example.com">
                    <small class="text-muted">{{ __('This address is used for admin purposes.') }}</small>
                </div>
            </div>

            <div class="mb-3 row">
                <label for="enable_maintenance_mode" class="col-sm-3 col-form-label fw-bold">{{ __('Enable Maintenance Mode') }}</label>
                <div class="col-sm-9">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="enable_maintenance_mode" id="enable_maintenance_mode" value="1" {{ ($settings['enable_maintenance_mode'] ?? '0') == '1' ? 'checked' : '' }} data-bs-toggle="collapse" data-bs-target="#maintenance-config">
                    </div>
                    <small class="text-muted">{{ __('When enabled, visitors will see a maintenance message.') }}</small>
                </div>
            </div>

            <div id="maintenance-config" class="collapse {{ ($settings['enable_maintenance_mode'] ?? '0') == '1' ? 'show' : '' }}">
                <div class="mb-3 row" data-setting="maintenance_title">
                    <label for="maintenance_title" class="col-sm-3 col-form-label fw-bold">
                        {{ __('Maintenance Page Title') }}
                    </label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="maintenance_title" name="maintenance_title" value="{{ $settings['maintenance_title'] ?? __('Under Maintenance') }}" data-default="{{ __('Under Maintenance') }}">
                    </div>
                </div>

                <div class="mb-3 row" data-setting="maintenance_content">
                    <label for="maintenance_content" class="col-sm-3 col-form-label fw-bold">
                        {{ __('Maintenance Page Content') }}
                    </label>
                    <div class="col-sm-9">
                        <textarea class="form-control" id="maintenance_content" name="maintenance_content" rows="4" data-default="{{ __('We are currently performing maintenance. Please check back later.') }}">{{ $settings['maintenance_content'] ?? __('We are currently performing maintenance. Please check back later.') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="mb-3 row">
                <label for="enable_automatic_updates" class="col-sm-3 col-form-label fw-bold">{{ __('Enable Automatic Update Checks') }}</label>
                <div class="col-sm-9">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="enable_automatic_updates" id="enable_automatic_updates" value="1" {{ ($settings['enable_automatic_updates'] ?? '1') == '1' ? 'checked' : '' }}>
                    </div>
                    <small class="text-muted">{{ __('When enabled, ValPress will check for updates once a day in the background.') }}</small>
                </div>
            </div>

            @php do_action('valpress_admin_settings_administration', $settings); @endphp
        </div>
    </div>
</div>

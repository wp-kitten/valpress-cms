<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="bi bi-people me-2"></i>{{ __('Membership Settings') }}</h5>
    </div>
    <div class="card-body">
        <div class="mb-3 row">
            <label for="registration_enabled" class="col-sm-3 col-form-label fw-bold">{{ __('Anyone can register') }}</label>
            <div class="col-sm-9">
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="registration_enabled" name="registration_enabled" value="1" {{ ($settings['registration_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                </div>
            </div>
        </div>
        <div class="mb-3 row">
            <label for="require_email_confirmation" class="col-sm-3 col-form-label fw-bold">{{ __('Require Email Confirmation') }}</label>
            <div class="col-sm-9">
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" name="require_email_confirmation" id="require_email_confirmation" value="1" {{ ($settings['require_email_confirmation'] ?? '0') == '1' ? 'checked' : '' }}>
                </div>
            </div>
        </div>
        <div class="mb-3 row">
            <label for="default_role" class="col-sm-3 col-form-label fw-bold">{{ __('New User Default Role') }}</label>
            <div class="col-sm-9">
                <select name="default_role" id="default_role" class="form-select">
                    <option value="subscriber" {{ ($settings['default_role'] ?? 'subscriber') == 'subscriber' ? 'selected' : '' }}>{{ __('Subscriber') }}</option>
                    <option value="contributor" {{ ($settings['default_role'] ?? 'contributor') == 'contributor' ? 'selected' : '' }}>{{ __('Contributor') }}</option>
                    <option value="author" {{ ($settings['default_role'] ?? 'author') == 'author' ? 'selected' : '' }}>{{ __('Author') }}</option>
                    <option value="editor" {{ ($settings['default_role'] ?? 'editor') == 'editor' ? 'selected' : '' }}>{{ __('Editor') }}</option>
                    <option value="administrator" {{ ($settings['default_role'] ?? 'administrator') == 'administrator' ? 'selected' : '' }}>{{ __('Administrator') }}</option>
                </select>
            </div>
        </div>

        @php do_action('valpress_admin_settings_membership', $settings); @endphp
    </div>
</div>

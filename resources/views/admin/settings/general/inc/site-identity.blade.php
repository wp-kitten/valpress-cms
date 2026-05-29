<!-- Site Identity Section -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center cursor-pointer" data-bs-toggle="collapse" data-bs-target="#section-site-identity">
        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>{{ __('Site Identity') }}</h5>
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-outline-secondary me-2 reset-section" data-section="site-identity">{{ __('Reset to Default') }}</button>
            <i class="bi bi-chevron-down transition-icon"></i>
        </div>
    </div>
    <div id="section-site-identity" class="collapse show">
        <div class="card-body">
            <div class="mb-3 row" data-setting="site_title">
                <label for="site_title" class="col-sm-3 col-form-label fw-bold">
                    {{ __('Site Title') }}
                    <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('The name of your website, displayed in the browser tab and search results.') }}"></i>
                </label>
                <div class="col-sm-9">
                    <input type="text" class="form-control" id="site_title" name="site_title" value="{{ $settings['site_title'] }}" data-default="{{ config('app.name', 'ValPress') }}">
                    <div class="mt-2 small text-muted preview-text">
                        {{ __('Preview:') }}
                        <span class="site-title-preview">{{ $settings['site_title'] }}</span>
                    </div>
                </div>
            </div>
            <div class="mb-3 row" data-setting="site_description">
                <label for="site_description" class="col-sm-3 col-form-label fw-bold">
                    {{ __('Site Description') }}
                    <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('A short tagline or description of your site.') }}"></i>
                </label>
                <div class="col-sm-9">
                    <input type="text" class="form-control" id="site_description" name="site_description" value="{{ $settings['site_description'] }}" data-default="ValPress CMS — The next generation of content management. Fast, simple, and powerful.">
                </div>
            </div>

            @php do_action('valpress_admin_settings_site_identity', $settings); @endphp

            <div class="mb-3 row" data-setting="favicon">
                <label for="favicon_file" class="col-sm-3 col-form-label fw-bold">
                    {{ __('Favicon') }}
                    <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('The icon displayed in browser tabs. Accepted formats: .ico, .png, .svg.') }}"></i>
                </label>
                <div class="col-sm-9">
                    <div class="d-flex align-items-center mb-2">
                        @php
                            $favicon = get_option('favicon', 'favicon.svg');
                            $favicon_url = asset($favicon) . '?v=' . (file_exists(public_path($favicon)) ? filemtime(public_path($favicon)) : time());
                        @endphp
                        <div class="favicon-preview me-3 border p-2 bg-light" style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;">
                            <img src="{{ $favicon_url }}" alt="Favicon" class="img-fluid" id="favicon-img">
                        </div>
                        <div class="input-group">
                            <input type="file" class="form-control" id="favicon_file" name="favicon_file" accept=".ico,.png,.svg">
                        </div>
                    </div>
                    <small class="text-muted">{{ __('Upload a favicon.ico, favicon.png or favicon.svg file.') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>

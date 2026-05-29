<!-- Regional Settings Section -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center cursor-pointer" data-bs-toggle="collapse" data-bs-target="#section-regional">
        <h5 class="mb-0"><i class="bi bi-globe me-2"></i>{{ __('Regional Settings') }}</h5>
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-outline-secondary me-2 reset-section" data-section="regional">{{ __('Reset to Default') }}</button>
            <i class="bi bi-chevron-down transition-icon"></i>
        </div>
    </div>
    <div id="section-regional" class="collapse show">
        <div class="card-body">
            <div class="mb-4 order-controls d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="sort-asc">
                    <i class="bi bi-sort-alpha-down me-1"></i>{{ __('Sort A-Z') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="sort-desc">
                    <i class="bi bi-sort-alpha-up me-1"></i>{{ __('Sort Z-A') }}</button>
            </div>
            <div class="settings-list" id="regional-settings-list">
                <div class="mb-3 row setting-item" data-setting="timezone" data-name="{{ __('Timezone') }}">
                    <label for="timezone" class="col-sm-3 col-form-label fw-bold">
                        {{ __('Timezone') }}
                        <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('Choose a city in your same timezone or a UTC timezone offset.') }}"></i>
                    </label>
                    <div class="col-sm-9">
                        <select name="timezone" id="timezone" class="form-select" data-default="UTC" aria-label="{{ __('Timezone') }}">
                            @foreach(timezone_identifiers_list() as $tz)
                                <option value="{{ $tz }}" {{ ($settings['timezone'] ?? 'UTC') == $tz ? 'selected' : '' }}>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @php do_action('valpress_admin_settings_regional', $settings); @endphp
                @php do_action('valpress_admin_settings_after_regional', $settings); @endphp

                <div class="mb-3 row setting-item" data-setting="date_format" data-name="{{ __('Date Format') }}">
                    <label class="col-sm-3 col-form-label fw-bold">
                        {{ __('Date Format') }}
                        <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('How dates should be displayed across the site.') }}"></i>
                    </label>
                    <div class="col-sm-9">
                        @php
                            $date_formats = [
                                'F j, Y' => date('F j, Y'),
                                'Y-m-d' => date('Y-m-d'),
                                'm/d/Y' => date('m/d/Y'),
                                'd/m/Y' => date('d/m/Y'),
                            ];
                            $current_date_format = $settings['date_format'] ?? 'F j, Y';
                            $is_custom_date = !isset($date_formats[$current_date_format]);
                        @endphp
                        <div class="date-format-options" role="radiogroup" aria-label="{{ __('Date Format Options') }}">
                            @foreach($date_formats as $format => $example)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="date_format_radio" id="df_{{ $format }}" value="{{ $format }}" {{ $current_date_format == $format ? 'checked' : '' }} aria-label="{{ $format }} ({{ $example }})">
                                    <label class="form-check-label" for="df_{{ $format }}">
                                        <code>{{ $format }}</code> <span class="ms-2 text-muted">({{ $example }})</span>
                                    </label>
                                </div>
                            @endforeach
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="date_format_radio" id="df_custom" value="custom" {{ $is_custom_date ? 'checked' : '' }} aria-label="{{ __('Custom Date Format') }}">
                                <label class="form-check-label d-flex align-items-center" for="df_custom">
                                    {{ __('Custom:') }}
                                    <input type="text" name="date_format_custom" id="date_format_custom" class="form-control form-control-sm ms-2 w-25" value="{{ $is_custom_date ? $current_date_format : '' }}" placeholder="F j, Y" aria-label="{{ __('Custom Date Format Input') }}">
                                    <span class="ms-2 small text-muted custom-example" id="date_custom_preview"></span>
                                </label>
                            </div>
                            <input type="hidden" name="date_format" id="date_format" value="{{ $current_date_format }}" data-default="F j, Y">
                        </div>
                    </div>
                </div>

                <div class="mb-3 row setting-item" data-setting="time_format" data-name="{{ __('Time Format') }}">
                    <label class="col-sm-3 col-form-label fw-bold">
                        {{ __('Time Format') }}
                        <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('How times should be displayed across the site.') }}"></i>
                    </label>
                    <div class="col-sm-9">
                        @php
                            $time_formats = [
                                'g:i a' => date('g:i a'),
                                'g:i A' => date('g:i A'),
                                'H:i' => date('H:i'),
                            ];
                            $current_time_format = $settings['time_format'] ?? 'g:i a';
                            $is_custom_time = !isset($time_formats[$current_time_format]);
                        @endphp
                        <div class="time-format-options" role="radiogroup" aria-label="{{ __('Time Format Options') }}">
                            @foreach($time_formats as $format => $example)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="time_format_radio" id="tf_{{ $format }}" value="{{ $format }}" {{ $current_time_format == $format ? 'checked' : '' }} aria-label="{{ $format }} ({{ $example }})">
                                    <label class="form-check-label" for="tf_{{ $format }}">
                                        <code>{{ $format }}</code> <span class="ms-2 text-muted">({{ $example }})</span>
                                    </label>
                                </div>
                            @endforeach
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="time_format_radio" id="tf_custom" value="custom" {{ $is_custom_time ? 'checked' : '' }} aria-label="{{ __('Custom Time Format') }}">
                                <label class="form-check-label d-flex align-items-center" for="tf_custom">
                                    {{ __('Custom:') }}
                                    <input type="text" name="time_format_custom" id="time_format_custom" class="form-control form-control-sm ms-2 w-25" value="{{ $is_custom_time ? $current_time_format : '' }}" placeholder="g:i a" aria-label="{{ __('Custom Time Format Input') }}">
                                    <span class="ms-2 small text-muted custom-example" id="time_custom_preview"></span>
                                </label>
                            </div>
                            <input type="hidden" name="time_format" id="time_format" value="{{ $current_time_format }}" data-default="g:i a">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

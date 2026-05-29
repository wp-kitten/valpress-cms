@php use App\Core\ValPress;use Illuminate\Support\Carbon; @endphp
@extends('layouts.admin')

@section('title', __('Updates'))
@section('page_title', __('Updates'))

@section('admin_head')
    <script>
        window.UPDATES_PAGE_LOCALE = {
            checkingForUpdates: "{{ __('Checking for updates...') }}",
            checkForUpdates: "{{ __('Check for updates') }}",
            errorCheckingUpdates: "{{ __('An error occurred while checking for updates.') }}",
            coreError: "{{ __('Core Update Error') }}",
            breakingChanges: "{{ __('Breaking Changes') }}",
            none: "{{ __('None') }}",
            phpVersion: "{{ __('PHP Version') }}",
            extension: "{{ __('Extension') }}",
            installed: "{{ __('Installed') }}",
            yes: "{{ __('Yes') }}",
            no: "{{ __('No') }}",
            library: "{{ __('Library') }}",
            diskSpace: "{{ __('Disk Space') }}",
            shellExecutionSupported: "{{ __('Shell Execution Supported') }}",
            available: "{{ __('Available') }}",
            command: "{{ __('Command') }}",
            writable: "{{ __('Writable') }}",
            database: "{{ __('Database') }}",
            checkUpdateProcess: "{{ __('Verify update') }}",
            confirmUpdate: "{{ __('Are you sure you want to update ValPress? This will overwrite current files.') }}",
            manualCheckUpdate: "{{ __('Check for updates') }}",
            updating: "{{ __('Updating...') }}",
            updateFailed: "{{ __('Update failed. Please check logs for details.') }}",
            incompatibleVersionTitle: "{{ __('Incompatible System') }}",
            //
            updateCheckUrl: "{{ route('admin.updates.check') }}",
            updateRunUrl: "{{ route('admin.updates.run') }}",
            csrfToken: "{{ csrf_token() }}",
            currentVersion: "{{ $currentVersion }}",
            dismissUpdatesUrl: "{{ route('admin.updates.dismiss') }}",
            updateDirectlyWarning: "{{ __('Choosing this action might result in data loss.') }}",
            pluginsUrl: "{{ route('admin.plugins.index') }}",
            themesUrl: "{{ route('admin.themes.index') }}",
            extensionsUpdates: "{{ __('Extensions Updates') }}",
            extensionsUpdatesDescription: "{{ __('The following plugins and themes have updates available. You can update them from their respective pages.') }}",
            plugins: "{{ __('Plugins') }}",
            themes: "{{ __('Themes') }}",
            managePlugins: "{{ __('Manage') }}",
            manageThemes: "{{ __('Manage') }}",
            confirmUpdatePlugin: "{{ __('Are you sure you want to update this plugin?') }}",
            confirmUpdateTheme: "{{ __('Are you sure you want to update this theme?') }}",
            verifying: "{{ __('Verifying...') }}",
            updatingValPress: "{{ __('Updating ValPress...') }}",
            verificationSuccessful: "{{ __('Verification successful!') }}",
            verificationFailed: "{{ __('Verification failed.') }}",
            coreModificationsDetected: "{{ __('Core modifications detected.') }}",
            updateNow: "{{ __('Update Now') }}",
            updateDirectlyWarningMessage: "{{ __('WARNING: You are about to perform the update directly on the live site without verifying it in the test environment. This may lead to unforeseen issues. Are you sure you want to proceed at your own risk?') }}",
            doNotLeavePage: "{{ __('Do not leave this page until the process is complete.') }}",
            lastVerified: @json($lastVerified),
        };
    </script>
    <style>
        #update-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            backdrop-filter: blur(5px);
        }

        #update-overlay .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
    <script src="{{ asset('admin-resources/dashboard/updates/js/check.js') }}" defer></script>
@endsection

@section('content')
    <div id="update-overlay" class="d-none">
        <div class="spinner-border text-primary mb-3" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h4 id="overlay-message" class="mb-2"></h4>
        <p class="text-light opacity-75">{{ __('Do not leave this page until the process is complete.') }}</p>
    </div>

    <div class="row" id="updates-page">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    @if(!$testDbConfig)
                        <div class="alert alert-info border-0 shadow-sm mb-4">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="bi bi-info-circle-fill fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="alert-heading fw-bold">{{ __('Verify Updates') }}</h6>
                                    <p class="mb-0">
                                        {{ __('We recommend setting up a test database to verify the update before applying it to your live site. This helps prevent potential issues caused by the updates or misconfigurations.') }}
                                        <a href="{{ route('admin.settings.index', ['tab' => 'test-database']) }}" class="alert-link ms-1">{{ __('Set up your test database here.') }}</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-success border-0 shadow-sm mb-4">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="alert-heading fw-bold">{{ __('Verify Updates') }}</h6>
                                    <p class="mb-0">
                                        {{ __('Verified Updates are enabled and functioning properly. You can verify updates in your test environment before applying them to your live site.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-primary text-white rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                            <i class="bi bi-arrow-clockwise fs-3"></i>
                        </div>
                        <div>
                            <h5 class="mb-1">{{ __('ValPress CMS') }}</h5>
                            <p class="text-muted mb-0">{{ __('Current version:') }}
                                <strong>{{ $currentVersion }}</strong></p>
                        </div>
                    </div>

                    <div id="update-status-container">
                        <p>{{ __('Check for updates') }}</p>
                        <div class="mb-3 small text-muted">
                            {{ __('Last checked:') }}
                            <span id="last-checked-date">{{ $lastCheck ? Carbon::createFromTimestamp($lastCheck)->diffForHumans() : __('Never') }}</span>
                        </div>
                        <button type="button" class="btn btn-primary" id="btn-check-updates">
                            <i class="bi bi-search me-2"></i>{{ __('Check for Updates') }}
                        </button>
                    </div>

                    <div id="update-info-container" class="{{ $updateInfo ? '' : 'd-none' }} mt-4">
                        <hr>
                        @php
                            $hasUpdate = !empty($updateInfo['latest_info']['update_available']);
                        @endphp
                        <div id="update-available" class="{{ $hasUpdate ? '' : 'd-none' }}">
                            <div class="alert alert-info border-0 shadow-sm {{ !empty($updateInfo['latest_info']['update_available']) ? '' : 'd-none' }}" id="core-update-available-alert">
                                <h6 class="alert-heading">
                                    <i class="bi bi-info-circle me-2"></i>{{ __('New Core Update Available') }}</h6>
                                <p class="mb-0">ValPress CMS version
                                    <strong id="latest-version">{{ $updateInfo['latest_version'] ?? $updateInfo['latest_info']['latest_version'] ?? '' }}</strong>
                                                is available for download.
                                    <span id="release-notes-container" class="{{ !empty($updateInfo['latest_info']['release_notes_url']) ? '' : 'd-none' }}">
                                        View the <a href="{{ $updateInfo['latest_info']['release_notes_url'] ?? '#' }}" target="_blank" id="release-notes-url">{{ __('release notes') }}</a>
                                    </span>
                                </p>
                                <div class="mt-2 small text-warning {{ (isset($updateInfo['latest_info']['has_tests']) && $updateInfo['latest_info']['has_tests'] === false) ? '' : 'd-none' }}" id="core-update-tests-warning">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    {{ __('Note: This update does not contain automated tests. Please proceed with caution.') }}
                                </div>
                            </div>

                            <div id="changelog-container" class="mb-4 {{ !empty($updateInfo['latest_info']['changelog']) ? '' : 'd-none' }}">
                                <div class="accordion" id="changelogAccordion">
                                    <div class="accordion-item border-0 shadow-sm">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#changelogContent">
                                                {{ __('Changelog') }}
                                            </button>
                                        </h2>
                                        <div id="changelogContent" class="accordion-collapse collapse" data-bs-parent="#changelogAccordion">
                                            <div class="accordion-body small" id="changelog-content">
                                                {!! $updateInfo['latest_info']['changelog'] ?? '' !!}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h6>{{ __('Compatibility Check') }}</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle">
                                        <thead>
                                            <tr>
                                                <th>{{ __('Requirement') }}</th>
                                                <th>{{ __('Required') }}</th>
                                                <th>{{ __('Current') }}</th>
                                                <th class="text-center">{{ __('Status') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody id="compatibility-results">
                                            @if(!empty($updateInfo['compatibility']['details']))
                                                @php
                                                    $details = $updateInfo['compatibility']['details'];
                                                    $pageLocale = [
                                                        'breakingChanges' => __('Breaking Changes'),
                                                        'none' => __('None'),
                                                        'phpVersion' => __('PHP Version'),
                                                        'extension' => __('Extension'),
                                                        'installed' => __('Installed'),
                                                        'yes' => __('Yes'),
                                                        'no' => __('No'),
                                                        'library' => __('Library'),
                                                        'diskSpace' => __('Disk Space'),
                                                        'shellExecutionSupported' => __('Shell Execution Supported'),
                                                        'available' => __('Available'),
                                                        'command' => __('Command'),
                                                        'writable' => __('Writable'),
                                                        'database' => __('Database'),
                                                    ];
                                                @endphp

                                                {{-- PHP Version --}}
                                                @if(isset($details['php']))
                                                    <tr>
                                                        <td>{{ $pageLocale['phpVersion'] }}</td>
                                                        <td>{{ $details['php']['required'] ?: '—' }}</td>
                                                        <td>{{ $details['php']['current'] ?: '—' }}</td>
                                                        <td class="text-center">
                                                            <i class="bi {{ $details['php']['status'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                        </td>
                                                    </tr>
                                                @endif

                                                {{-- Extensions --}}
                                                @if(!empty($details['extensions']))
                                                    @foreach($details['extensions'] as $ext => $status)
                                                        <tr>
                                                            <td>{{ $pageLocale['extension'] }}: {{ $ext }}</td>
                                                            <td>{{ $pageLocale['installed'] }}</td>
                                                            <td>{{ $status ? $pageLocale['yes'] : $pageLocale['no'] }}</td>
                                                            <td class="text-center">
                                                                <i class="bi {{ $status ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endif

                                                {{-- Libraries --}}
                                                @if(!empty($details['libraries']))
                                                    @foreach($details['libraries'] as $lib => $status)
                                                        <tr>
                                                            <td>{{ $pageLocale['library'] }}: {{ $lib }}</td>
                                                            <td>{{ $pageLocale['installed'] }}</td>
                                                            <td>{{ $status ? $pageLocale['yes'] : $pageLocale['no'] }}</td>
                                                            <td class="text-center">
                                                                <i class="bi {{ $status ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endif

                                                {{-- Disk Space --}}
                                                @if(isset($details['disk_space']))
                                                    <tr>
                                                        <td>{{ $pageLocale['diskSpace'] }}</td>
                                                        <td>{{ $details['disk_space']['required'] ?: '—' }}</td>
                                                        <td>{{ $details['disk_space']['current'] ?: '—' }}</td>
                                                        <td class="text-center">
                                                            <i class="bi {{ $details['disk_space']['status'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                        </td>
                                                    </tr>
                                                @endif

                                                {{-- Shell --}}
                                                @if(isset($details['shell']))
                                                    <tr>
                                                        <td>{{ $pageLocale['shellExecutionSupported'] }}</td>
                                                        <td>{{ $pageLocale['available'] }}</td>
                                                        <td>{{ $details['shell']['shell_execution_supported'] ? $pageLocale['yes'] : $pageLocale['no'] }}</td>
                                                        <td class="text-center">
                                                            <i class="bi {{ $details['shell']['shell_execution_supported'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                        </td>
                                                    </tr>

                                                    @if(!empty($details['shell']['commands']))
                                                        @foreach($details['shell']['commands'] as $cmd => $status)
                                                            <tr>
                                                                <td>{{ $pageLocale['command'] }}: {{ $cmd }}</td>
                                                                <td>{{ $pageLocale['available'] }}</td>
                                                                <td>{{ $status ? $pageLocale['yes'] : $pageLocale['no'] }}</td>
                                                                <td class="text-center">
                                                                    <i class="bi {{ $status ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endif
                                                @endif

                                                {{-- Writable --}}
                                                @if(!empty($details['writable']))
                                                    @foreach($details['writable'] as $dir => $status)
                                                        <tr>
                                                            <td>{{ $pageLocale['writable'] }}: {{ $dir }}</td>
                                                            <td>{{ $pageLocale['writable'] }}</td>
                                                            <td>{{ $status ? $pageLocale['yes'] : $pageLocale['no'] }}</td>
                                                            <td class="text-center">
                                                                <i class="bi {{ $status ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @endif

                                                {{-- Database --}}
                                                @if(!empty($details['database']))
                                                    <tr>
                                                        <td>{{ $pageLocale['database'] }}: {{ $details['database']['driver'] ?? '' }}</td>
                                                        <td>{{ $details['database']['required'] ?? '—' }}</td>
                                                        <td>{{ $details['database']['current'] ?? '—' }}</td>
                                                        <td class="text-center">
                                                            <i class="bi {{ $details['database']['status'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div id="update-action-container">
                                @if(!empty($updateInfo['latest_info']) && ($updateInfo['latest_info']['latest_version'] ?? '') !== $currentVersion)
                                    @php
                                        $details = $updateInfo['compatibility']['details'] ?? [];
                                        $shellSupported = $details['shell']['shell_execution_supported'] ?? false;
                                        $isCompatible = ($updateInfo['compatibility']['compatible'] ?? false) && $shellSupported;
                                        $version = $updateInfo['latest_info']['latest_version'] ?? '';
                                        $testDbConfig = $testDbConfig ?? null;
                                    @endphp

                                    @if($isCompatible)
                                        <div class="d-flex justify-content-between align-items-center">
                                            @if($testDbConfig)
                                                <div>
                                                    <button type="button" class="btn btn-primary btn-lg px-5" id="btn-verify-update" data-version="{{ $version }}">
                                                        <i class="bi bi-play-circle me-2"></i>{{ __('Verify update') }}
                                                    </button>
                                                    <p class="small text-muted mt-2 mb-0">{{ __('Verify the update process in a safe environment.') }}</p>
                                                </div>
                                            @else
                                                <div class="text-end" style="width: 100%; max-width: none;">
                                                    <button type="button" class="btn btn-outline-danger btn-run-actual-update" data-version="{{ $version }}" data-manual="true">
                                                        <i class="bi bi-exclamation-triangle me-2"></i>{{ __('Update Directly') }}
                                                    </button>
                                                    <p class="small text-danger mt-1 mb-0" style="font-size: 0.75rem;">
                                                        {{ __('Choosing this action might result in data loss.') }}
                                                    </p>
                                                </div>
                                            @endif
                                        </div>
                                        <div id="verification-results" class="mt-3 d-none">
                                            <div class="alert alert-danger d-none" id="verification-error">
                                                <i class="bi bi-exclamation-octagon me-2"></i><span id="verification-error-message"></span>
                                            </div>
                                            <div class="alert alert-success d-none" id="verification-success">
                                                <i class="bi bi-check-circle me-2"></i>{{ __('Verification successful!') }}
                                            </div>
                                            <div class="alert alert-warning d-none" id="verification-warning">
                                                <i class="bi bi-exclamation-triangle me-2"></i>{{ __('Modifications detected.') }}
                                                <ul class="mt-2 mb-0 small" id="modified-files-list"></ul>
                                            </div>
                                            <button type="button" class="btn btn-success btn-lg px-5 mt-2 btn-run-actual-update" data-version="{{ $version }}">
                                                <i class="bi bi-download me-2"></i>{{ __('Update Now') }}
                                            </button>
                                        </div>
                                    @else
                                        <div class="alert alert-danger border-0 shadow-sm">
                                            <h6 class="alert-heading fw-bold"><i class="bi bi-exclamation-octagon-fill me-2"></i>{{ __('Incompatible System') }}
                                            </h6>
                                            <p class="mb-0">{{ __('Your system does not meet the requirements for this update.') }}</p>
                                        </div>
                                    @endif
                                @endif
                            </div>

                            @if(!empty($updateInfo['plugin_updates']) || !empty($updateInfo['theme_updates']))
                                <div id="extensions-updates-container" class="mt-5">
                                    <h5>{{ __('Extensions Updates') }}</h5>
                                    <p class="text-muted small">{{ __('The following plugins and themes have updates available. You can update them from their respective pages.') }}</p>

                                    @if(!empty($updateInfo['plugin_updates']))
                                        <h6 class="mt-3">{{ __('Plugins') }}</h6>
                                        <ul class="list-group list-group-flush shadow-sm">
                                            @foreach($updateInfo['plugin_updates'] as $plugin)
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="fw-bold">{{ $plugin['name'] ?? $plugin['slug'] }}</span>
                                                            <span class="badge bg-light text-dark ms-2">v{{ $plugin['version'] ?? $plugin['latest_version'] ?? $plugin['new_version'] ?? '???' }}</span>
                                                        </div>
                                                        @if(!empty($plugin['requires']))
                                                            <div class="small text-muted mt-1">
                                                                {{ __('Requires PHP:') }} {{ $plugin['requires']['php'] ?? '—' }}
                                                            </div>
                                                        @endif
                                                        @if(!empty($plugin['warning']))
                                                            <div class="alert alert-warning py-1 px-2 small mt-2 mb-0">
                                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                                {{ $plugin['warning'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="ms-3">
                                                        <a href="{{ route('admin.plugins.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Manage') }}</a>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if(!empty($updateInfo['theme_updates']))
                                        <h6 class="mt-4">{{ __('Themes') }}</h6>
                                        <ul class="list-group list-group-flush shadow-sm">
                                            @foreach($updateInfo['theme_updates'] as $theme)
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="fw-bold">{{ $theme['name'] ?? $theme['slug'] }}</span>
                                                            <span class="badge bg-light text-dark ms-2">v{{ $theme['version'] ?? $theme['latest_version'] ?? $theme['new_version'] ?? '???' }}</span>
                                                        </div>
                                                        @if(!empty($theme['requires']))
                                                            <div class="small text-muted mt-1">
                                                                {{ __('Requires PHP:') }} {{ $theme['requires']['php'] ?? '—' }}
                                                            </div>
                                                        @endif
                                                        @if(!empty($theme['warning']))
                                                            <div class="alert alert-warning py-1 px-2 small mt-2 mb-0">
                                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                                {{ $theme['warning'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="ms-3">
                                                        <a href="{{ route('admin.themes.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Manage') }}</a>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div id="no-update-available" class="{{ !$hasUpdate ? '' : 'd-none' }}">
                            <div class="alert alert-light border shadow-sm">
                                <i class="bi bi-check-circle-fill text-success me-2"></i>
                                {{ __('You are running the latest version of ValPress CMS.') }}
                            </div>
                        </div>

                        @if(!empty($updateInfo['plugin_updates']) || !empty($updateInfo['theme_updates']))
                            <div id="extensions-updates-list-container" class="mt-4 {{ $hasUpdate ? 'd-none' : '' }}">
                                <h5>{{ __('Extensions Updates Available') }}</h5>
                                <p class="text-muted small">{{ __('The following plugins and themes have updates available. You can update them from their respective pages.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 d-none" id="release-notes-card">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0">{{ __('Release Notes') }}</h6>
                </div>
                <div class="card-body">
                    <p id="release-notes-text"></p>
                    <a href="#" id="release-notes-link" target="_blank" class="btn btn-sm btn-outline-secondary">{{ __('View Full Release Notes') }}</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0">{{ __('Help & Documentation') }}</h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted">{{ __('Before updating, we strongly recommend backing up your database and files.') }}</p>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-2">
                            <i class="bi bi-book me-2"></i><a href="#" class="text-decoration-none">{{ __('How to update ValPress') }}</a>
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-shield-check me-2"></i><a href="#" class="text-decoration-none">{{ __('Best practices for updates') }}</a>
                        </li>
                        <li>
                            <i class="bi bi-life-preserver me-2"></i><a href="#" class="text-decoration-none">{{ __('Troubleshooting update issues') }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

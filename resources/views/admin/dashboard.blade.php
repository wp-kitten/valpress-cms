@extends('layouts.admin')

@section('title', __('Home') . ' - ValPress')
@section('page_title', __('Home'))

@section('content')
    @php
        $updateInfo = get_option('valpress_update_info');
        $totalUpdates = $updateInfo['total_updates'] ?? 0;
        $lastCheck = get_option('valpress_last_update_check');

        // Trigger update check via AJAX if not checked in the last 24 hours
        $needsCheck = !$lastCheck || (time() - $lastCheck) > 86400;
    @endphp

    @if($totalUpdates > 0)
        <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <i class="bi bi-arrow-clockwise fs-4 me-3"></i>
                <div>
                    <strong>{{ __('New Update Available!') }}</strong>
                    @if($totalUpdates === 1)
                        {{ __('There is 1 update available for ValPress.') }}
                    @else
                        {{ __('There are :count updates available for ValPress.', ['count' => $totalUpdates]) }}
                    @endif
                    <a href="{{ route('admin.updates.index') }}" class="ms-2 fw-bold text-decoration-none">{{ __('Please update now.') }}</a>
                </div>
            </div>
            <button type="button" class="btn-close" id="btn-dismiss-update-notification" aria-label="Close"></button>
        </div>
    @endif

    <script>
        document.addEventListener( 'DOMContentLoaded', function () {
            const btnDismiss = document.getElementById( 'btn-dismiss-update-notification' );
            if ( btnDismiss ) {
                btnDismiss.addEventListener( 'click', function () {
                    fetch( "{{ route('admin.updates.dismiss') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    } ).then( response => {
                        if ( response.ok ) {
                            btnDismiss.closest( '.alert' ).remove();
                        }
                    } );
                } );
            }
        } );
    </script>

    @if($needsCheck && get_option('enable_automatic_updates', '1') === '1')
        <script>
            document.addEventListener( 'DOMContentLoaded', function () {
                fetch( "{{ route('admin.updates.check') }}" )
                    .then( response => response.json() )
                    .then( data => {
                        if ( data.total_updates > 0 ) {
                            location.reload(); // Simple way to show the alert
                        }
                    } );
            } );
        </script>
    @endif

    @php
        $config = config('valpress');
    @endphp
    <div id="welcome-panel" class="welcome-panel">
        <div class="welcome-panel-content">
            <div class="welcome-panel-header">
                <h2>{{ __('Welcome to ValPress!') }}</h2>
                <p class="about-description">{{ __('We’ve assembled some links to get you started:') }}</p>
            </div>
            <div class="welcome-panel-column-container">
                <div class="welcome-panel-column">
                    <h3><i class="bi bi-rocket-takeoff"></i> {{ __('Get Started') }}</h3>
                    <a class="btn btn-primary btn-lg px-4" href="{{ route('admin.themes.index') }}">{{ __('Customize Your Site') }}</a>
                    <p class="mt-3 text-muted">{{ __('or,') }}
                        <a href="{{ route('admin.settings.index') }}" class="text-decoration-none fw-bold">{{ __('edit your settings') }}</a>
                    </p>
                </div>
                <div class="welcome-panel-column">
                    <h3><i class="bi bi-lightning-charge"></i> {{ __('Next Steps') }}</h3>
                    <ul>
                        <li><i class="bi bi-file-earmark-plus"></i>
                            <a href="{{ route('admin.posts.create', ['post_type' => 'post']) }}">{{ __('Write your first blog post') }}</a>
                        </li>
                        <li><i class="bi bi-plus-circle"></i>
                            <a href="{{ route('admin.posts.create', ['post_type' => 'page']) }}">{{ __('Add an About page') }}</a>
                        </li>
                        <li><i class="bi bi-house"></i>
                            <a href="{{ route('home') }}" target="_blank">{{ __('View your site') }}</a>
                        </li>
                    </ul>
                </div>
                <div class="welcome-panel-column">
                    <h3><i class="bi bi-three-dots"></i> {{ __('More Actions') }}</h3>
                    <ul>
                        <li>
                            <i class="bi bi-list-task"></i>
                            <a href="{{ route('admin.menus.index') }}">{{ __('Manage menus') }}</a>
                        </li>
                        <li>
                            <i class="bi bi-chat-left-text"></i>
                            <a href="{{ $config['market_url'] }}">{{ __('ValPress Marketplace') }}</a>
                        </li>
                        <li>
                            <i class="bi bi-book"></i>
                            <a href="{{$config['docs_url'] ?? '#'}}" target="_blank">{{ __('Learn more about ValPress') }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div id="dashboard-widgets-container">
        @include('admin.dashboard.widgets-container', ['widgets' => $widgets, 'data' => $widgetData])
    </div>
@endsection

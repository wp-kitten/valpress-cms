@php use App\Core\ValPress; @endphp
@php do_action('admin_init') @endphp
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ValPress Admin')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $favicon = get_option('favicon', 'favicon.svg');
    @endphp
    <link rel="icon" href="{{ asset($favicon) }}?v={{ file_exists(public_path($favicon)) ? filemtime(public_path($favicon)) : time() }}" type="{{ str_ends_with($favicon, '.svg') ? 'image/svg+xml' : (str_ends_with($favicon, '.png') ? 'image/png' : 'image/x-icon') }}">

    @php
        App\Core\ScriptManager::enqueueStyle('bootstrap5', asset('3rd-party/bootstrap/css/bootstrap.min.css'), [], '5.3.3');
        App\Core\ScriptManager::enqueueStyle('sidebar-css', asset('admin-resources/sidebar/css/sidebar.css'), [], '1.0');
        App\Core\ScriptManager::enqueueScript('jquery', asset('3rd-party/jquery/jquery-3.7.1.min.js'), [], '3.7.1', false);
        App\Core\ScriptManager::enqueueScript('bootstrap5', asset('3rd-party/bootstrap/js/bootstrap.bundle.min.js'), ['jquery'], '5.3.3', false);
        App\Core\ScriptManager::enqueueScript('sidebar-js', asset('admin-resources/sidebar/js/sidebar.js'), [], '1.0', true);

        do_action('admin_enqueue_scripts');
    @endphp

    {!! App\Core\ScriptManager::renderStyles() !!}
    {!! App\Core\ScriptManager::renderScripts(false) !!}

    <link rel="stylesheet" href="{{ valpress_asset('app.css') }}">
    <script src="{{ valpress_asset('app.js') }}" type="module" defer></script>

    <link rel="stylesheet" href="{{ asset('admin-resources/admin/css/globals.css') }}"/>

    @yield('admin_head')
    @php do_action('admin_head'); @endphp

</head>
<body>
    <header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="{{ route('admin.dashboard') }}">ValPress</a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav w-100 flex-row justify-content-end">
            <div class="nav-item text-nowrap px-3">
                <a class="nav-link px-3 text-white" href="/" target="_blank">{{ __('View Site') }}</a>
            </div>
            <div class="nav-item text-nowrap px-3">
                <a class="nav-link px-3 text-white" href="{{ route('logout') }}"
                   onclick="event.preventDefault();
                                 document.getElementById('admin-logout-form').submit();">
                    {{ __('Logout (:name)', ['name' => Auth::user()->name]) }}
                </a>
                <form id="admin-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="sidebar-sticky pt-3 d-flex flex-column">
                    <div class="flex-grow-1">
                        {!! App\Core\AdminMenu::render() !!}
                    </div>
                    <div id="collapse-menu" class="nav-link py-3 mt-auto border-top">
                        <i class="bi bi-arrow-bar-left me-2"></i> <span>{{ __('Collapse Menu') }}</span>
                    </div>
                    <div class="px-3 py-2 text-muted small border-top sidebar-version">
                        ValPress v{{ App\Core\ValPress::VERSION }}
                    </div>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-2">
                <div class="vp-admin-notifications-center m-0 p-0">
                    @php do_action('valpress-admin-notifications') @endphp
                </div>

                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">@yield('page_title')</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        @yield('page_actions')
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {!! App\Core\ScriptManager::renderScripts(true) !!}

    @yield('admin_footer')
    @php do_action('admin_footer'); @endphp

    @if(auth()->check() && request()->route() && request()->route()->getName() !== 'admin.updates')
        <script>
            window.ADMIN_LOCALE = window.ADMIN_LOCALE || {};
            window.ADMIN_LOCALE.heartbeatLogoutTime = {{ (int)get_setting('heartbeat_logout_time', 30) }};
        </script>
        <script src="{{ asset('admin-resources/admin/js/heartbeat.js') }}" defer></script>
    @endif
</body>
</html>

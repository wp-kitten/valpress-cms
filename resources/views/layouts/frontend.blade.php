<!DOCTYPE html>
<html lang="{{app()->getLocale()}}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', App\Models\Setting::get('site_description', __('ValPress CMS — Modern publishing made simple on Laravel')))">

    <title>@yield('title', App\Models\Setting::get('site_title', 'ValPress'))</title>

    <link rel="stylesheet" href="{{ valpress_asset('app.css') }}">
    <script src="{{ valpress_asset('app.js') }}" type="module" defer></script>
    @php do_action('valpress_enqueue_scripts'); @endphp

    {!! App\Core\ScriptManager::renderStyles() !!}
    {!! App\Core\ScriptManager::renderScripts(false) !!}

    @php do_action('valpress_head'); @endphp
    @yield('valpress_head')
</head>
<body class="{!! body_class() !!}">
    @php do_action('valpress_before_content'); @endphp

    @yield('valpress_header')

    @yield('content')

    @php valpress_get_footer(); @endphp
    @yield('valpress_footer_content')

    {!! App\Core\ScriptManager::renderScripts(true) !!}

    @yield('valpress_footer')

    @php do_action('valpress_after_content'); @endphp
</body>
</html>

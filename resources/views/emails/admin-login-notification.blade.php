<!DOCTYPE html>
<html>
<head>
    <title>{{ __('Admin Login Notification') }}</title>
</head>
<body>
    <h1>{{ __('Admin Login Notification') }}</h1>
    <p>{{ __('Hello,') }}</p>
    <p>{{ __('This is a notification to inform you that an administrator account has just logged into the site.') }}</p>
    <ul>
        <li><strong>{{ __('User:') }}</strong> {{ $user->name }} ({{ $user->email }})</li>
        <li><strong>{{ __('IP Address:') }}</strong> {{ $ipAddress }}</li>
        <li><strong>{{ __('Date/Time:') }}</strong> {{ now()->toDateTimeString() }}</li>
    </ul>
    <p>{{ __('Regards,') }}<br>{{ config('app.name') }}</p>
</body>
</html>

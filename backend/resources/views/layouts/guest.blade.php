<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', __('admin.auth.title')) — {{ \App\Models\Setting::value('farm_name', config('app.name')) }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    </head>
    <body class="guest-shell">
        <main class="guest-card">
            @yield('content')
        </main>
        <script src="{{ asset('js/admin.js') }}" defer></script>
    </body>
</html>

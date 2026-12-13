<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Unified HRM'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <main class="w-100" style="max-width: 420px; padding: 1rem;">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>

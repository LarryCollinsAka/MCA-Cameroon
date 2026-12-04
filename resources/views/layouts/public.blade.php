<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'MCA Cameroon — Institutional information and resources.')">

    <title>@yield('title', 'MCA Cameroon')</title>

    @vite('resources/css/public.css')

    @stack('styles')
</head>
<body>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-4 focus:text-black"
    >
        Skip to main content
    </a>

    <main id="main-content">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction(app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', $chrome['settings']['site.description'] ?? '')">

    <title>@yield('title', $chrome['settings']['site.name'] ?? config('app.name'))</title>

    {{-- Language alternates: only languages in which this resource is published. --}}
    @foreach (($alternates ?? []) as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach

    @vite('resources/css/public.css')
    @vite('resources/js/public.js')

    @stack('styles')
</head>
<body class="min-w-80 bg-surface font-sans text-ink antialiased">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-4 focus:text-black">
        {{ __('public.skip_to_content') }}
    </a>

    @include('partials.public.header')

    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>

    @include('partials.public.footer')

    {{-- Close open menus on outside click or Escape. No framework needed. --}}
    <script>
        document.addEventListener('click', function (event) {
            document.querySelectorAll('header details[open]').forEach(function (menu) {
                if (! menu.contains(event.target)) { menu.removeAttribute('open'); }
            });
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('header details[open]').forEach(function (menu) { menu.removeAttribute('open'); });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>

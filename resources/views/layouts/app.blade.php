<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'SiteSnap'))</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
    <header class="site-header">
        <div class="container site-header-inner">
            <a href="{{ url('/') }}" class="brand-mark">
                <span>SiteSnap</span>
            </a>

            <nav class="site-nav" aria-label="Primary navigation">
                @yield('nav')
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container site-footer-inner">
            <span>SiteSnap — Fact-grounded website builder</span>
            <span>Stage 1 &middot; Base Foundation</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

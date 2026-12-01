<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}">
    @stack('styles')
    <title>@yield('title', 'Dashboard') — EVENTRA</title>
</head>
<body class="ds-body" data-ds-dashboard-url="{{ route(auth()->user()->homeRoute()) }}">
    @include('partials.flash')
    <a class="ds-skip-link" href="#ds-main">Lewati ke konten utama</a>
    <div class="ds-shell">
        @include('partials.sidebar')
        <div class="ds-workspace">
            @include('partials.dashboard-command')
            <main class="ds-main" id="ds-main" tabindex="-1">
                <div class="ds-content">@yield('content')</div>
            </main>
        </div>
    </div>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <script type="module" src="{{ asset('assets/js/dashboard.js') }}"></script>
    @stack('scripts')
</body>
</html>

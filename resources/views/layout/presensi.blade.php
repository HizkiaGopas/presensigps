<!doctype html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#1e3a8a">
    <title>@yield('title', 'E-Presensi GPS')</title>
    <meta name="description" content="Aplikasi Presensi Berbasis GPS dan Foto Selfie">
    <link rel="icon" type="image/png" href="{{asset('assets/img/favicon.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" sizes="180x180" href="{{asset('assets/img/icon/192x192.png') }}">
    <link rel="stylesheet" href="{{asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{asset('assets/css/mobile-ux.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: {
                preflight: false
            }
        };
    </script>
    <link rel="manifest" href="{{asset('assets/manifest.json') }}">
    {{-- CSS tambahan dari child views (misal: Leaflet.js) --}}
    @stack('styles')
</head>

<body class="bg-slate-100">

    <!-- Responsive App Shell: Sidebar (Desktop) + Bottom Bar (Mobile) -->
    <div class="ux-app-shell w-full min-h-screen bg-slate-100 flex flex-col md:flex-row">
        @include('layout.sidebar')

        <div class="ux-main-column flex-1 flex flex-col min-w-0 md:pl-64">
            <div class="ux-mobile-header md:hidden">
                @yield('header')
            </div>

            <!-- App Capsule -->
            <main id="appCapsule" class="flex-1 w-full p-6 lg:p-8 max-w-6xl mx-auto pb-24 md:pb-8">
                @yield('content')
            </main>
            <!-- * App Capsule -->

            @if (!request()->routeIs('presensi.index') && !View::hasSection('hide_bottom_nav'))
                @include('layout.bottomNav')
            @endif
        </div>
    </div>
    <!-- * Responsive App Shell -->

    @include('layout.script')

    {{-- Script tambahan dari child views (misal: Webcam.js, Leaflet.js) --}}
    @stack('scripts')

</body>

</html>
